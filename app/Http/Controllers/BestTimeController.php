<?php

namespace App\Http\Controllers;

use App\Models\PostEngagement;
use App\Services\AnalyticsService;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * CONTROLLER layer: best-time-to-post heatmap and Top-3 posting recommendations (Feature 22).
 */
class BestTimeController extends Controller
{
    public function index(Request $request, AnalyticsService $analytics): View
    {
        $owner = $this->owner($request);
        $data = $analytics->buildBestTimeHeatmap($owner);

        return view('analytics.best-times', [
            'heatmap' => $data['heatmap'],
            'maxScore' => $data['maxScore'],
            'topTimes' => $data['topTimes'],
            'totalSamples' => $data['totalSamples'],
            'days' => PostEngagement::DAYS,
            'fullDays' => PostEngagement::FULL_DAYS,
        ]);
    }

    /** Sync simulated historical engagement data into the heatmap. */
    public function sync(Request $request, AnalyticsService $analytics): RedirectResponse
    {
        $owner = $this->owner($request);
        $created = $analytics->syncSimulatedEngagements($owner);

        AuditLogger::log($owner, 'analytics.engagement_sync', "Synced {$created} post engagement record(s)");

        return redirect()->route('best-times.index')->with('success', $created > 0
            ? "Synced {$created} historical engagement snapshots and updated recommendations."
            : 'Engagement heatmap is already up to date.');
    }
}
