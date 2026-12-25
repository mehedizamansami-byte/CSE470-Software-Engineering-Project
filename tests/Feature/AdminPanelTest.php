<?php

namespace Tests\Feature;

use App\Models\Dispute;
use App\Models\MarketplaceJob;
use App\Models\Plan;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Feature 17: Admin panel (suspend/unsuspend/delete users, dispute resolution, platform analytics, plan pricing editor). */
class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_suspend_unsuspend_and_delete_users(): void
    {
        $admin = User::factory()->role('admin')->create();
        $seller = User::factory()->create();
        $staff = User::factory()->role('collaborator')->create();
        TeamMember::create([
            'seller_id' => $seller->id,
            'user_id' => $staff->id,
            'email' => $staff->email,
            'permissions' => ['content'],
            'status' => 'active',
        ]);

        // Cannot self-suspend or self-delete.
        $this->actingAs($admin)->post("/admin/users/{$admin->id}/suspend")->assertSessionHas('error');
        $this->actingAs($admin)->delete("/admin/users/{$admin->id}")->assertSessionHas('error');

        // Suspend blocks web login, active session, and JWT API.
        $this->actingAs($admin)->post("/admin/users/{$seller->id}/suspend")->assertSessionHas('success');
        $this->assertFalse($seller->fresh()->is_active);

        $token = app(JwtService::class)->issue($seller);
        $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/me')->assertStatus(401);

        $this->actingAs($seller->fresh())->get('/dashboard')->assertRedirect(route('login'));

        // Unsuspend restores access.
        $this->actingAs($admin)->post("/admin/users/{$seller->id}/unsuspend")->assertSessionHas('success');
        $this->assertTrue($seller->fresh()->is_active);
        $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/me')->assertOk();

        // Deleting a seller cleanly deletes the seller and their collaborator account.
        $this->actingAs($admin)->delete("/admin/users/{$seller->id}")->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $seller->id]);
        $this->assertDatabaseMissing('users', ['id' => $staff->id]);
    }

    public function test_admin_resolves_dispute_edits_plan_pricing_and_views_analytics(): void
    {
        $admin = User::factory()->role('admin')->create();
        $seller = User::factory()->create();
        $designer = User::factory()->role('designer')->create();

        // Non-admins blocked from admin endpoints.
        $this->actingAs($seller)->get('/admin/analytics')->assertForbidden();
        $this->actingAs($seller)->get('/admin/plans')->assertForbidden();
        $this->actingAs($seller)->get('/admin/disputes')->assertForbidden();

        // Dispute resolution flow.
        $job = $seller->postedJobs()->create([
            'designer_id' => $designer->id,
            'title' => 'Logo Redesign',
            'category' => 'Logo & Identity',
            'description' => 'Refresh logo.',
            'budget' => 2000,
            'status' => MarketplaceJob::STATUS_DISPUTED,
        ]);

        $dispute = $job->disputes()->create([
            'opened_by' => $seller->id,
            'reason' => 'Late delivery',
            'details' => 'Need resolution.',
            'status' => Dispute::STATUS_OPEN,
        ]);

        $this->actingAs($admin)->get('/admin/disputes')->assertOk()->assertSee('Late delivery');
        // Admin can inspect disputed job detail (with "Back to disputes" link) & post mediation message without 403.
        $this->actingAs($admin)->get("/marketplace/jobs/{$job->id}")
            ->assertOk()
            ->assertSee('Logo Redesign')
            ->assertSee('Back to disputes')
            ->assertDontSee('Back to jobs');
        $this->actingAs($admin)->post("/marketplace/jobs/{$job->id}/messages", ['body' => 'Admin mediating dispute.'])->assertSessionHas('success');

        $this->actingAs($admin)->put("/admin/disputes/{$dispute->id}", [
            'status' => Dispute::STATUS_RESOLVED,
            'job_status' => MarketplaceJob::STATUS_IN_PROGRESS,
            'resolution_note' => 'Extended deadline by 48 hours after reviewing chat.',
        ])->assertSessionHas('success');

        $this->assertSame(Dispute::STATUS_RESOLVED, $dispute->fresh()->status);
        $this->assertSame(MarketplaceJob::STATUS_IN_PROGRESS, $job->fresh()->status);
        // Both seller and designer receive 2 notifications: 1 admin mediation message + 1 dispute resolution.
        $this->assertSame(2, $seller->unreadNotifications()->count());
        $this->assertSame(2, $designer->unreadNotifications()->count());

        // Subscription pricing-tier editing reflects on /billing.
        $basic = Plan::where('slug', 'basic')->firstOrFail();
        $this->actingAs($admin)->put("/admin/plans/{$basic->id}", [
            'name' => 'Basic Plus',
            'price' => 599,
            'monthly_credits' => 200,
            'team_limit' => 3,
            'brand_kit_limit' => 5,
            'features_text' => "200 AI credits per month\nUp to 5 brand kits",
        ])->assertRedirect(route('admin.plans'));

        $this->assertSame(599, $basic->fresh()->price);
        $this->actingAs($seller)->get('/billing')->assertOk()->assertSee('Basic Plus')->assertSee('599');

        // Platform analytics renders cleanly.
        $this->actingAs($admin)->get('/admin/analytics')->assertOk()->assertSee('Platform analytics')->assertSee('Basic Plus');
    }
}
