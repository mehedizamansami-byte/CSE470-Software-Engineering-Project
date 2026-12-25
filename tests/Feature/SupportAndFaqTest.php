<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Feature 16: Support tickets, responses, status changes, ratings, FAQ manager, and admin ticket stats. */
class SupportAndFaqTest extends TestCase
{
    use RefreshDatabase;

    public function test_ticket_lifecycle_responses_status_rating_and_admin_stats(): void
    {
        $seller = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->role('admin')->create();

        // Seller opens ticket.
        $this->actingAs($seller)->post('/support/tickets', [
            'subject' => 'Invoice PDF question',
            'category' => 'billing',
            'priority' => 'high',
            'message' => 'How do I download my bKash invoice PDF?',
        ])->assertRedirect();

        $ticket = SupportTicket::firstOrFail();
        $this->assertSame(1, $admin->unreadNotifications()->count());

        // Outsider cannot view or reply.
        $this->actingAs($other)->get("/support/tickets/{$ticket->id}")->assertForbidden();
        $this->actingAs($other)->post("/support/tickets/{$ticket->id}/replies", ['body' => 'Nope'])->assertForbidden();

        // Admin replies (auto-transitions open -> in_progress) and marks resolved.
        $this->actingAs($admin)->post("/support/tickets/{$ticket->id}/replies", [
            'body' => 'Open Billing > Transactions and click PDF.',
        ])->assertSessionHas('success');
        $this->assertSame(SupportTicket::STATUS_IN_PROGRESS, $ticket->fresh()->status);

        $this->actingAs($admin)->put("/admin/tickets/{$ticket->id}/status", [
            'status' => SupportTicket::STATUS_RESOLVED,
        ])->assertSessionHas('success');
        $this->assertSame(SupportTicket::STATUS_RESOLVED, $ticket->fresh()->status);

        // Seller rates resolved ticket.
        $this->actingAs($seller)->post("/support/tickets/{$ticket->id}/rate", [
            'rating' => 5,
            'rating_feedback' => 'Super quick answer!',
        ])->assertSessionHas('success');

        $this->assertSame(5, $ticket->fresh()->rating);

        // Admin tickets dashboard shows stats & average rating.
        $this->actingAs($admin)->get('/admin/tickets')
            ->assertOk()
            ->assertSee('Invoice PDF question')
            ->assertSee('5');
    }

    public function test_faq_manager_crud_and_visibility(): void
    {
        $admin = User::factory()->role('admin')->create();
        $seller = User::factory()->create();

        $this->actingAs($seller)->get('/admin/faqs')->assertForbidden();

        $this->actingAs($admin)->post('/admin/faqs', [
            'question' => 'How does simulated bKash work?',
            'answer' => 'Use any 11-digit number and the demo OTP shown on screen.',
            'category' => 'Billing & Payments',
            'sort_order' => 1,
            'is_published' => 1,
        ])->assertRedirect(route('admin.faqs'));

        $this->actingAs($admin)->post('/admin/faqs', [
            'question' => 'Internal draft FAQ',
            'answer' => 'Hidden draft.',
            'category' => 'General',
            'is_published' => 0,
        ])->assertRedirect(route('admin.faqs'));

        $this->flushSession();

        $this->actingAs($seller)->get('/support')
            ->assertOk()
            ->assertSee('How does simulated bKash work?')
            ->assertDontSee('Internal draft FAQ');

        $faq = Faq::where('question', 'How does simulated bKash work?')->firstOrFail();
        $this->actingAs($admin)->put("/admin/faqs/{$faq->id}", [
            'question' => 'How do simulated payments work?',
            'answer' => 'Updated answer.',
            'category' => 'Billing & Payments',
            'sort_order' => 2,
            'is_published' => 1,
        ])->assertRedirect(route('admin.faqs'));
        $this->assertSame('How do simulated payments work?', $faq->fresh()->question);

        $this->actingAs($admin)->delete("/admin/faqs/{$faq->id}")->assertRedirect(route('admin.faqs'));
        $this->assertSame(1, Faq::count());
    }
}
