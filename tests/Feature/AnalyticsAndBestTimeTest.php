<?php

namespace Tests\Feature;

use App\Models\Competitor;
use App\Models\PostEngagement;
use App\Models\SocialComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Feature 15 (Analytics dashboard) and Feature 22 (Best-time-to-post recommender). */
class AnalyticsAndBestTimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_analytics_dashboard_sentiment_sync_and_competitor_crud(): void
    {
        $seller = User::factory()->credits(3)->create();
        $other = User::factory()->create();

        $this->actingAs($seller)->get('/analytics')->assertOk();

        // Sync simulated comments and verify positive/neutral/negative classification.
        $this->actingAs($seller)->post('/analytics/sentiment/sync')->assertRedirect(route('analytics.index'));
        $this->assertGreaterThanOrEqual(6, SocialComment::where('seller_id', $seller->id)->count());
        $this->assertSame(2, $seller->fresh()->ai_credits);

        // Analyze a custom Bangla negative comment.
        $this->actingAs($seller)->post('/analytics/sentiment/comment', [
            'author_name' => 'Rana',
            'platform' => 'facebook',
            'body' => 'ডেলিভারি খুব দেরি হয়েছে, পণ্য খারাপ।',
        ])->assertRedirect(route('analytics.index'));
        $this->assertDatabaseHas('social_comments', ['author_name' => 'Rana', 'sentiment' => 'negative']);

        // Competitor CRUD + isolation.
        $this->actingAs($seller)->post('/analytics/competitors', [
            'name' => 'Deshi Loom Studio',
            'page_url' => 'https://facebook.com/deshiloom',
            'followers' => 25000,
            'avg_engagement_rate' => 4.8,
            'posts_per_week' => 6,
            'price_tier' => 'Premium',
            'notes' => 'Strong Eid campaign',
        ])->assertRedirect(route('analytics.index'));

        $comp = Competitor::firstOrFail();
        $this->actingAs($other)->delete("/analytics/competitors/{$comp->id}")->assertNotFound();

        $this->actingAs($seller)->delete("/analytics/competitors/{$comp->id}")->assertRedirect(route('analytics.index'));
        $this->assertSame(0, Competitor::count());
    }

    public function test_best_time_heatmap_recommends_top_three_and_prefills_content_manager(): void
    {
        $seller = User::factory()->create();

        // Seed 4 engagement slots so Top 3 order is deterministic.
        $seller->postEngagements()->createMany([
            ['day_of_week' => 5, 'hour' => 20, 'likes' => 200, 'comments' => 40, 'shares' => 20, 'reach' => 4000, 'engagement_score' => PostEngagement::scoreFromMetrics(200, 40, 20)],
            ['day_of_week' => 6, 'hour' => 21, 'likes' => 150, 'comments' => 30, 'shares' => 10, 'reach' => 3000, 'engagement_score' => PostEngagement::scoreFromMetrics(150, 30, 10)],
            ['day_of_week' => 4, 'hour' => 19, 'likes' => 120, 'comments' => 20, 'shares' => 8, 'reach' => 2500, 'engagement_score' => PostEngagement::scoreFromMetrics(120, 20, 8)],
            ['day_of_week' => 1, 'hour' => 9, 'likes' => 10, 'comments' => 1, 'shares' => 0, 'reach' => 300, 'engagement_score' => PostEngagement::scoreFromMetrics(10, 1, 0)],
        ]);

        $this->actingAs($seller)->get('/best-times')
            ->assertOk()
            ->assertSee('Friday · 8:00 PM')
            ->assertSee('Saturday · 9:00 PM')
            ->assertSee('Thursday · 7:00 PM')
            ->assertSee('Use this time');

        // Simulated sync adds further records safely.
        $this->actingAs($seller)->post('/best-times/sync')->assertRedirect(route('best-times.index'));
        $this->assertGreaterThan(4, $seller->postEngagements()->count());

        // "Use this time" query parameter pre-fills the schedule input in Content Manager.
        $future = now()->addDays(2)->setTime(20, 0)->format('Y-m-d\TH:i');
        $this->actingAs($seller)->get('/posts/create?scheduled_at='.urlencode($future))
            ->assertOk()
            ->assertSee($future);
    }
}
