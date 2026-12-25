<?php

namespace Tests\Feature;

use App\Models\MarketplaceJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Feature 14 (part 1): Designer marketplace directory and job lifecycle. */
class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_browse_and_filter_designers_directory(): void
    {
        $seller = User::factory()->create();
        $designer = User::factory()->role('designer')->create(['name' => 'Farhana Designer']);
        $designer->designerProfile()->create([
            'headline' => 'Packaging and logo specialist',
            'skills' => ['Logo design', 'Packaging'],
            'starting_price' => 1200,
            'location' => 'Dhaka',
            'is_available' => true,
        ]);

        $this->actingAs($seller)->get('/marketplace/designers?q=Packaging&location=Dhaka&available=1')
            ->assertOk()
            ->assertSee('Farhana Designer')
            ->assertSee('From ৳1,200');
    }

    public function test_full_job_lifecycle_post_accept_deliver_revision_approve(): void
    {
        Storage::fake('uploads');
        $seller = User::factory()->create();
        $otherSeller = User::factory()->create();
        $designer = User::factory()->role('designer')->create();
        $designer->designerProfile()->create(['headline' => 'Banner Designer', 'is_available' => true]);

        // Seller posts an open job.
        $this->actingAs($seller)->post('/marketplace/jobs', [
            'title' => 'Eid Facebook Banner Set',
            'category' => 'Social Media Banners',
            'description' => 'Need 5 cohesive banners matching our brand kit.',
            'budget' => 2500,
            'deadline' => now()->addDays(5)->format('Y-m-d'),
        ])->assertRedirect();

        $job = MarketplaceJob::firstOrFail();
        $this->assertSame(MarketplaceJob::STATUS_OPEN, $job->status);

        // Role guards: designer cannot post, seller cannot accept, unrelated seller cannot open.
        $this->actingAs($designer)->post('/marketplace/jobs', [
            'title' => 'Nope', 'category' => 'Logo & Identity', 'description' => 'No', 'budget' => 500,
        ])->assertForbidden();
        $this->actingAs($seller)->post("/marketplace/jobs/{$job->id}/accept")->assertForbidden();
        $this->actingAs($otherSeller)->get("/marketplace/jobs/{$job->id}")->assertForbidden();

        // Designer accepts job.
        $this->actingAs($designer)->post("/marketplace/jobs/{$job->id}/accept")->assertRedirect();
        $this->assertSame(MarketplaceJob::STATUS_IN_PROGRESS, $job->fresh()->status);
        $this->assertSame($designer->id, $job->fresh()->designer_id);

        // Designer delivers work with attachment.
        $file = UploadedFile::fake()->create('eid-banner-v1.pdf', 100, 'application/pdf');
        $this->actingAs($designer)->post("/marketplace/jobs/{$job->id}/deliver", [
            'message' => 'First draft attached.',
            'file' => $file,
        ])->assertSessionHas('success');
        $this->assertSame(MarketplaceJob::STATUS_DELIVERED, $job->fresh()->status);

        // Seller requests a revision.
        $this->actingAs($seller)->post("/marketplace/jobs/{$job->id}/revision", [
            'revision_note' => 'Please make the CTA button warmer gold.',
        ])->assertSessionHas('success');
        $this->assertSame(MarketplaceJob::STATUS_REVISION, $job->fresh()->status);

        // Designer delivers v2 and seller approves.
        $this->actingAs($designer)->post("/marketplace/jobs/{$job->id}/deliver", [
            'message' => 'Updated CTA to warm gold.',
        ])->assertSessionHas('success');

        $this->actingAs($seller)->post("/marketplace/jobs/{$job->id}/approve")->assertSessionHas('success');
        $this->assertSame(MarketplaceJob::STATUS_APPROVED, $job->fresh()->status);
        $this->assertNotNull($job->fresh()->approved_at);

        // Client reviews the designer; duplicate review rejected; rating shows on designer profile & directory.
        $this->actingAs($seller)->post("/marketplace/jobs/{$job->id}/review", [
            'rating' => 5,
            'comment' => 'Fast turnaround and super clean design!',
        ])->assertSessionHas('success');

        $this->actingAs($seller)->post("/marketplace/jobs/{$job->id}/review", [
            'rating' => 4,
        ])->assertSessionHas('error');

        $this->actingAs($seller)->get("/designers/{$designer->id}")
            ->assertOk()
            ->assertSee('5.0')
            ->assertSee('Fast turnaround and super clean design!');

        $this->actingAs($seller)->get('/marketplace/designers')
            ->assertOk()
            ->assertSee('5.0');
    }

    public function test_job_chat_and_dispute_flow_with_access_control(): void
    {
        $seller = User::factory()->create();
        $outsider = User::factory()->create();
        $designer = User::factory()->role('designer')->create();
        $admin = User::factory()->role('admin')->create();

        $job = $seller->postedJobs()->create([
            'designer_id' => $designer->id,
            'title' => 'Packaging Box Layout',
            'category' => 'Product Packaging',
            'description' => 'Die-cut box artwork.',
            'budget' => 3000,
            'status' => MarketplaceJob::STATUS_IN_PROGRESS,
        ]);

        // Outsider cannot post chat messages.
        $this->actingAs($outsider)->post("/marketplace/jobs/{$job->id}/messages", ['body' => 'Sneaking in'])->assertForbidden();

        // Seller and designer exchange chat messages.
        $this->actingAs($seller)->post("/marketplace/jobs/{$job->id}/messages", ['body' => 'Please use #006A4E green.'])->assertSessionHas('success');
        $this->actingAs($designer)->post("/marketplace/jobs/{$job->id}/messages", ['body' => 'Got it, uploading shortly!'])->assertSessionHas('success');

        $this->actingAs($seller)->get("/marketplace/jobs/{$job->id}")
            ->assertOk()
            ->assertSee('Please use #006A4E green.')
            ->assertSee('Got it, uploading shortly!');

        // Opening a dispute marks the job disputed and notifies admin.
        $this->actingAs($seller)->post("/marketplace/jobs/{$job->id}/disputes", [
            'reason' => 'Missed agreed deadline',
            'details' => 'No delivery after 5 days past deadline.',
        ])->assertSessionHas('success');

        $this->assertSame(MarketplaceJob::STATUS_DISPUTED, $job->fresh()->status);
        $this->assertDatabaseHas('disputes', ['job_id' => $job->id, 'status' => 'open']);
        $this->assertSame(1, $admin->unreadNotifications()->count());
    }
}
