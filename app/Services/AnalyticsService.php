<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Post;
use App\Models\PostEngagement;
use App\Models\SocialComment;
use App\Models\User;
use App\Services\Ai\AiService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * SERVICE layer: seller analytics KPIs, simulated comment sentiment sync,
 * and 7x24 best-time-to-post heatmap + top-3 recommendations (Features 15 & 22).
 */
class AnalyticsService
{
    public function __construct(private AiService $ai) {}

    public function sellerStats(User $owner, string $range = '30d'): array
    {
        $since = match ($range) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            default => null,
        };

        $ordersQ = $owner->orders()->when($since, fn ($q) => $q->where('created_at', '>=', $since));
        $nonCancelled = (clone $ordersQ)->where('status', '!=', Order::STATUS_CANCELLED);

        $orderCount = (clone $ordersQ)->count();
        $revenue = (int) (clone $nonCancelled)->sum('total');
        $validOrders = (clone $nonCancelled)->count();
        $avgOrder = $validOrders > 0 ? (int) round($revenue / $validOrders) : 0;

        $statusBreakdown = (clone $ordersQ)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $topProducts = OrderItem::whereHas('order', function ($q) use ($owner, $since) {
            $q->where('seller_id', $owner->id)
                ->where('status', '!=', Order::STATUS_CANCELLED)
                ->when($since, fn ($sq) => $sq->where('created_at', '>=', $since));
        })
            ->select('product_name', DB::raw('SUM(quantity) as qty'), DB::raw('SUM(line_total) as revenue'))
            ->groupBy('product_name')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();

        $comments = $owner->socialComments()->get();
        $sentimentCounts = [
            'positive' => $comments->where('sentiment', SocialComment::SENTIMENT_POSITIVE)->count(),
            'neutral' => $comments->where('sentiment', SocialComment::SENTIMENT_NEUTRAL)->count(),
            'negative' => $comments->where('sentiment', SocialComment::SENTIMENT_NEGATIVE)->count(),
        ];

        $postsPublished = $owner->posts()->where('status', Post::STATUS_PUBLISHED)->count();
        $postsScheduled = $owner->posts()->where('status', Post::STATUS_SCHEDULED)->count();
        $creditsSpent = (int) abs($owner->creditTransactions()->where('amount', '<', 0)->sum('amount'));

        return [
            'range' => $range,
            'revenue' => $revenue,
            'orders' => $orderCount,
            'avgOrder' => $avgOrder,
            'customers' => $owner->customers()->count(),
            'products' => $owner->products()->count(),
            'postsPublished' => $postsPublished,
            'postsScheduled' => $postsScheduled,
            'creditsSpent' => $creditsSpent,
            'statusBreakdown' => $statusBreakdown,
            'topProducts' => $topProducts,
            'sentimentCounts' => $sentimentCounts,
            'totalComments' => $comments->count(),
        ];
    }

    /** Simulate syncing comments from Facebook/Instagram and run sentiment scoring. */
    public function syncSimulatedComments(User $owner): int
    {
        $postId = $owner->posts()->latest('id')->value('id');

        $samples = [
            ['Nusrat Jahan', 'facebook', 'Kaporer quality darun chilo! Fast Dhaka delivery, totally love it.'],
            ['Tanvir Ahmed', 'facebook', 'অসাধারণ কালেকশন, পাঞ্জাবির ফিনিশিং খুব সুন্দর হয়েছে।'],
            ['Maliha Rahman', 'instagram', 'Price koto? Sylhet e delivery charge koto porbe?'],
            ['Farhan Kabir', 'facebook', 'Delivery was 2 days late and box was slightly damaged, disappointed.'],
            ['Sadia Afrin', 'instagram', 'Ordered twice already, best local boutique page! Highly recommend.'],
            ['Rafiul Islam', 'facebook', 'Size chart ta inbox e dite parben? M size available ache?'],
            ['Tahmina Akter', 'facebook', 'দাম বেশি মনে হলো, তবে প্যাকেজিং ভালো ছিল।'],
            ['Mehedi Hasan', 'instagram', 'একদম ছবির মতোই সুন্দর! আবার অর্ডার করবো।'],
        ];

        $created = 0;
        foreach ($samples as $i => [$author, $platform, $body]) {
            if ($owner->socialComments()->where('author_name', $author)->where('body', $body)->exists()) {
                continue;
            }
            $scored = $this->ai->sentiment($body);
            $owner->socialComments()->create([
                'post_id' => $postId,
                'author_name' => $author,
                'platform' => $platform,
                'body' => $body,
                'sentiment' => $scored['sentiment'],
                'confidence' => $scored['confidence'],
                'commented_at' => now()->subHours(($i + 1) * 5),
            ]);
            $created++;
        }

        return $created;
    }

    /** Simulate syncing historical post engagement snapshots by day and hour. */
    public function syncSimulatedEngagements(User $owner): int
    {
        $postId = $owner->posts()->latest('id')->value('id');

        // Realistic Bangladesh Facebook/Instagram engagement peaks: Thu/Fri/Sat evenings 7-10 PM.
        $slots = [
            [5, 20, 148, 34, 19, 3200], // Fri 8 PM (Top peak)
            [6, 21, 132, 29, 16, 2950], // Sat 9 PM
            [4, 20, 118, 25, 14, 2600], // Thu 8 PM
            [5, 19, 96, 18, 10, 2150],  // Fri 7 PM
            [0, 20, 92, 17, 9, 2050],   // Sun 8 PM
            [2, 21, 84, 15, 8, 1850],   // Tue 9 PM
            [3, 19, 76, 14, 7, 1650],   // Wed 7 PM
            [1, 13, 52, 8, 4, 1100],    // Mon 1 PM
            [6, 12, 68, 11, 5, 1450],   // Sat 12 PM
            [0, 15, 44, 6, 3, 980],     // Sun 3 PM
            [2, 10, 28, 3, 1, 640],     // Tue 10 AM
            [3, 9, 22, 2, 1, 520],      // Wed 9 AM
            [4, 15, 58, 9, 4, 1250],    // Thu 3 PM
            [1, 21, 79, 13, 6, 1720],   // Mon 9 PM
        ];

        $created = 0;
        foreach ($slots as $i => [$day, $hour, $likes, $comments, $shares, $reach]) {
            if ($owner->postEngagements()->where('day_of_week', $day)->where('hour', $hour)->exists()) {
                continue;
            }
            $owner->postEngagements()->create([
                'post_id' => $postId,
                'platform' => $i % 3 === 0 ? 'instagram' : 'facebook',
                'day_of_week' => $day,
                'hour' => $hour,
                'likes' => $likes,
                'comments' => $comments,
                'shares' => $shares,
                'reach' => $reach,
                'engagement_score' => PostEngagement::scoreFromMetrics($likes, $comments, $shares),
                'recorded_at' => now()->subDays(14 - $i),
            ]);
            $created++;
        }

        return $created;
    }

    /**
     * Build a 7x24 engagement heatmap and recommend the Top 3 best posting times.
     *
     * @return array{heatmap: array, maxScore: int, topTimes: list<array>, totalSamples: int}
     */
    public function buildBestTimeHeatmap(User $owner): array
    {
        $rows = $owner->postEngagements()
            ->select(
                'day_of_week',
                'hour',
                DB::raw('AVG(engagement_score) as avg_score'),
                DB::raw('COUNT(*) as samples'),
                DB::raw('AVG(reach) as avg_reach'),
            )
            ->groupBy('day_of_week', 'hour')
            ->get();

        $heatmap = [];
        for ($d = 0; $d < 7; $d++) {
            for ($h = 0; $h < 24; $h++) {
                $heatmap[$d][$h] = ['score' => 0, 'samples' => 0, 'reach' => 0, 'level' => 0];
            }
        }

        $maxScore = 0;
        $candidates = [];

        foreach ($rows as $r) {
            $d = (int) $r->day_of_week;
            $h = (int) $r->hour;
            $score = (int) round((float) $r->avg_score);
            $maxScore = max($maxScore, $score);

            $heatmap[$d][$h] = [
                'score' => $score,
                'samples' => (int) $r->samples,
                'reach' => (int) round((float) $r->avg_reach),
                'level' => 0,
            ];

            $candidates[] = [
                'day' => $d,
                'day_name' => PostEngagement::FULL_DAYS[$d],
                'hour' => $h,
                'hour_label' => Carbon::createFromTime($h, 0)->format('g:i A'),
                'score' => $score,
                'samples' => (int) $r->samples,
                'reach' => (int) round((float) $r->avg_reach),
                'next_iso' => $this->nextOccurrenceIso($d, $h),
            ];
        }

        if ($maxScore > 0) {
            for ($d = 0; $d < 7; $d++) {
                for ($h = 0; $h < 24; $h++) {
                    $s = $heatmap[$d][$h]['score'];
                    if ($s > 0) {
                        $ratio = $s / $maxScore;
                        $heatmap[$d][$h]['level'] = $ratio >= 0.8 ? 4 : ($ratio >= 0.55 ? 3 : ($ratio >= 0.3 ? 2 : 1));
                    }
                }
            }
        }

        usort($candidates, fn ($a, $b) => $b['score'] <=> $a['score']);

        return [
            'heatmap' => $heatmap,
            'maxScore' => $maxScore,
            'topTimes' => array_slice($candidates, 0, 3),
            'totalSamples' => $owner->postEngagements()->count(),
        ];
    }

    /** Compute the next future Asia/Dhaka occurrence of a (day_of_week, hour) slot for datetime-local input. */
    private function nextOccurrenceIso(int $dayOfWeek, int $hour): string
    {
        $now = now();
        $candidate = $now->copy()->setTime($hour, 0, 0);
        $diff = ($dayOfWeek - $now->dayOfWeek + 7) % 7;
        $candidate->addDays($diff);

        if ($candidate->lte($now->copy()->addMinutes(5))) {
            $candidate->addWeek();
        }

        return $candidate->format('Y-m-d\TH:i');
    }
}
