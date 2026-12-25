<?php

namespace App\Http\Controllers;

use App\Models\Competitor;
use App\Models\Shop;
use App\Services\Ai\AiService;
use App\Services\AnalyticsService;
use App\Services\AuditLogger;
use App\Services\CreditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CONTROLLER layer: seller analytics dashboard, comment sentiment analysis (simulated sync)
 * and competitor tracking (Feature 15).
 */
class AnalyticsController extends Controller
{
    public function index(Request $request, AnalyticsService $analytics): View
    {
        $owner = $this->owner($request);
        $range = in_array($request->query('range'), ['7d', '30d', 'all'], true) ? $request->query('range') : '30d';

        return view('analytics.index', [
            'stats' => $analytics->sellerStats($owner, $range),
            'comments' => $owner->socialComments()->latest('commented_at')->latest('id')->limit(20)->get(),
            'competitors' => $owner->competitors()->latest('id')->get(),
            'categories' => Shop::CATEGORIES,
            'priceTiers' => Competitor::PRICE_TIERS,
            'sentimentCost' => config('brandbondhu.credit_costs.sentiment'),
            'credits' => $owner->ai_credits,
        ]);
    }

    /** Trigger simulated comment sync + AI sentiment classification. */
    public function syncSentiment(Request $request, AnalyticsService $analytics, CreditService $credits): RedirectResponse
    {
        $owner = $this->owner($request);
        $credits->ensure($owner, 'sentiment');
        $count = $analytics->syncSimulatedComments($owner);
        $credits->charge($owner, 'sentiment', 'Synced & analyzed social comment sentiment');

        AuditLogger::log($owner, 'analytics.sentiment_sync', "Synced and analyzed {$count} new social comment(s)");

        return redirect()->route('analytics.index')->with('success', $count > 0
            ? "Synced and analyzed {$count} new comment(s)."
            : 'All demo comments are already synced. Sentiment summary refreshed.');
    }

    /** Analyze a custom comment directly for live testing. */
    public function analyzeComment(Request $request, AiService $ai): RedirectResponse
    {
        $owner = $this->owner($request);
        $data = $request->validate([
            'author_name' => ['required', 'string', 'max:100'],
            'platform' => ['required', Rule::in(['facebook', 'instagram'])],
            'body' => ['required', 'string', 'max:600'],
        ]);

        $scored = $ai->sentiment($data['body']);
        $owner->socialComments()->create([
            'author_name' => $data['author_name'],
            'platform' => $data['platform'],
            'body' => $data['body'],
            'sentiment' => $scored['sentiment'],
            'confidence' => $scored['confidence'],
            'commented_at' => now(),
        ]);

        return redirect()->route('analytics.index')->with('success', 'Comment analyzed as '.ucfirst($scored['sentiment'])." ({$scored['confidence']}% confidence).");
    }

    public function storeCompetitor(Request $request): RedirectResponse
    {
        $owner = $this->owner($request);
        $comp = $owner->competitors()->create($this->validatedCompetitor($request));

        AuditLogger::log($owner, 'analytics.competitor_added', "Added tracked competitor \"{$comp->name}\"");

        return redirect()->route('analytics.index')->with('success', "Competitor \"{$comp->name}\" added.");
    }

    public function updateCompetitor(Request $request, Competitor $competitor): RedirectResponse
    {
        $this->ensureWorkspace($request, $competitor);
        $competitor->update($this->validatedCompetitor($request));

        AuditLogger::log($this->owner($request), 'analytics.competitor_updated', "Updated competitor \"{$competitor->name}\"");

        return redirect()->route('analytics.index')->with('success', "Competitor \"{$competitor->name}\" updated.");
    }

    public function destroyCompetitor(Request $request, Competitor $competitor): RedirectResponse
    {
        $this->ensureWorkspace($request, $competitor);
        $name = $competitor->name;
        $competitor->delete();

        AuditLogger::log($this->owner($request), 'analytics.competitor_deleted', "Removed competitor \"{$name}\"");

        return redirect()->route('analytics.index')->with('success', "Competitor \"{$name}\" removed.");
    }

    private function validatedCompetitor(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'page_url' => ['nullable', 'url', 'max:255'],
            'category' => ['nullable', 'string', 'max:80'],
            'followers' => ['required', 'integer', 'min:0', 'max:50000000'],
            'avg_engagement_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'posts_per_week' => ['required', 'integer', 'min:0', 'max:100'],
            'price_tier' => ['required', Rule::in(Competitor::PRICE_TIERS)],
            'notes' => ['nullable', 'string', 'max:600'],
        ]);

        return [
            'name' => $data['name'],
            'page_url' => ($data['page_url'] ?? null) ?: null,
            'category' => ($data['category'] ?? null) ?: null,
            'followers' => (int) $data['followers'],
            'avg_engagement_rate' => (float) $data['avg_engagement_rate'],
            'posts_per_week' => (int) $data['posts_per_week'],
            'price_tier' => $data['price_tier'],
            'notes' => ($data['notes'] ?? null) ?: null,
        ];
    }
}
