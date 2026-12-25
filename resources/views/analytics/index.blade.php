@extends('layouts.app')
@section('title', __('ui.pages.analytics_title'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('ui.pages.analytics_title') }}</h1>
        <p class="sub">Track sales, order status mix, AI comment sentiment (simulated sync), and competitor pages.</p>
    </div>
    <div class="row">
        <a class="btn btn-secondary" href="{{ route('best-times.index') }}"><x-icon name="clock"/> Best-time heatmap</a>
        <form method="POST" action="{{ route('analytics.sentiment.sync') }}" class="inline">
            @csrf
            <button class="btn" type="submit"><x-icon name="refresh"/> Sync sentiment ({{ $sentimentCost }} credit)</button>
        </form>
    </div>
</div>

<div class="tabs">
    <a class="tab {{ $stats['range'] === '7d' ? 'active' : '' }}" href="{{ route('analytics.index', ['range' => '7d']) }}">Last 7 days</a>
    <a class="tab {{ $stats['range'] === '30d' ? 'active' : '' }}" href="{{ route('analytics.index', ['range' => '30d']) }}">Last 30 days</a>
    <a class="tab {{ $stats['range'] === 'all' ? 'active' : '' }}" href="{{ route('analytics.index', ['range' => 'all']) }}">All time</a>
</div>

<div class="grid grid-4">
    <div class="card stat">
        <span class="label">Sales revenue</span>
        <span class="value">৳{{ number_format($stats['revenue']) }}</span>
        <span class="hint">{{ $stats['orders'] }} order(s) · Avg ৳{{ number_format($stats['avgOrder']) }}</span>
    </div>
    <div class="card stat">
        <span class="label">Catalog &amp; customers</span>
        <span class="value">{{ $stats['products'] }}</span>
        <span class="hint">{{ $stats['customers'] }} customer(s)</span>
    </div>
    <div class="card stat">
        <span class="label">Content output</span>
        <span class="value">{{ $stats['postsPublished'] }}</span>
        <span class="hint">{{ $stats['postsScheduled'] }} scheduled</span>
    </div>
    <div class="card stat">
        <span class="label">AI credits spent</span>
        <span class="value">{{ $stats['creditsSpent'] }}</span>
        <span class="hint">{{ $credits }} credit(s) left</span>
    </div>
</div>

<div class="grid grid-2 mt">
    <div class="card">
        <h2>Top selling products</h2>
        @if ($stats['topProducts']->isEmpty())
            <p class="muted">No product sales recorded in this period yet.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Product</th><th class="right">Qty sold</th><th class="right">Revenue</th></tr></thead>
                    <tbody>
                    @foreach ($stats['topProducts'] as $tp)
                        <tr>
                            <td><strong>{{ $tp->product_name }}</strong></td>
                            <td class="right">{{ $tp->qty }}</td>
                            <td class="right"><strong>৳{{ number_format((int) $tp->revenue) }}</strong></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card">
        <div class="card-head">
            <h2>Comment sentiment analysis</h2>
            <span class="badge">{{ $stats['totalComments'] }} comments</span>
        </div>
        @php
            $totC = max(1, $stats['totalComments']);
            $posPct = (int) round($stats['sentimentCounts']['positive'] / $totC * 100);
            $neuPct = (int) round($stats['sentimentCounts']['neutral'] / $totC * 100);
            $negPct = (int) round($stats['sentimentCounts']['negative'] / $totC * 100);
        @endphp
        <div class="sentiment-bar">
            <span style="width:{{ $posPct }}%;background:#12b76a" title="Positive {{ $posPct }}%"></span>
            <span style="width:{{ $neuPct }}%;background:#f79009" title="Neutral {{ $neuPct }}%"></span>
            <span style="width:{{ $negPct }}%;background:#f04438" title="Negative {{ $negPct }}%"></span>
        </div>
        <div class="row between mt small">
            <span class="badge badge-green">Positive: {{ $stats['sentimentCounts']['positive'] }} ({{ $posPct }}%)</span>
            <span class="badge badge-amber">Neutral: {{ $stats['sentimentCounts']['neutral'] }} ({{ $neuPct }}%)</span>
            <span class="badge badge-red">Negative: {{ $stats['sentimentCounts']['negative'] }} ({{ $negPct }}%)</span>
        </div>

        <details class="mt">
            <summary class="small" style="cursor:pointer;color:var(--brand);font-weight:600">+ Test custom comment sentiment</summary>
            <form method="POST" action="{{ route('analytics.sentiment.comment') }}" class="mt">
                @csrf
                <div class="form-grid">
                    <div class="field"><label>Author</label><input type="text" name="author_name" required placeholder="Customer name"></div>
                    <div class="field">
                        <label>Platform</label>
                        <select name="platform"><option value="facebook">Facebook</option><option value="instagram">Instagram</option></select>
                    </div>
                    <div class="field full"><label>Comment text (English or Bangla)</label><input type="text" name="body" required placeholder="খুব সুন্দর পাঞ্জাবি, দ্রুত ডেলিভারি পেয়েছি!"></div>
                </div>
                <div class="actions"><button class="btn btn-sm" type="submit">Analyze</button></div>
            </form>
        </details>
    </div>
</div>

<div class="card mt">
    <h2>Recent synced comments</h2>
    @if ($comments->isEmpty())
        <div class="empty">
            <h3>No comments synced yet</h3>
            <p>Click <strong>Sync sentiment</strong> above to pull simulated Facebook &amp; Instagram comments and score their sentiment.</p>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Author</th><th>Platform</th><th>Comment</th><th>Sentiment</th><th>Confidence</th></tr></thead>
                <tbody>
                @foreach ($comments as $c)
                    <tr>
                        <td><strong>{{ $c->author_name }}</strong></td>
                        <td><span class="chip">{{ ucfirst($c->platform) }}</span></td>
                        <td>{{ $c->body }}</td>
                        <td><span class="badge badge-{{ $c->sentimentColor() }}">{{ ucfirst($c->sentiment) }}</span></td>
                        <td class="small muted">{{ $c->confidence }}%</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="grid grid-main mt">
    <div class="card">
        <h2>Tracked competitors ({{ $competitors->count() }})</h2>
        @if ($competitors->isEmpty())
            <p class="muted">Add rival Facebook/Instagram shops on the right to benchmark followers, posting cadence, and engagement.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Competitor</th><th>Followers</th><th>Engagement</th><th>Posts/wk</th><th>Price tier</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($competitors as $comp)
                        <tr>
                            <td>
                                <strong>{{ $comp->name }}</strong>
                                @if ($comp->page_url) <div class="small"><a href="{{ $comp->page_url }}" target="_blank" rel="noopener">Visit page</a></div> @endif
                                @if ($comp->notes) <div class="small muted">{{ $comp->notes }}</div> @endif
                            </td>
                            <td>{{ number_format($comp->followers) }}</td>
                            <td><strong>{{ number_format($comp->avg_engagement_rate, 1) }}%</strong></td>
                            <td>{{ $comp->posts_per_week }}</td>
                            <td><span class="chip">{{ $comp->price_tier }}</span></td>
                            <td>
                                <form method="POST" action="{{ route('analytics.competitors.destroy', $comp) }}" class="inline" data-confirm="Remove competitor &quot;{{ $comp->name }}&quot;?">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-sm" type="submit">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card" style="height:fit-content">
        <h2>Track a competitor</h2>
        <form method="POST" action="{{ route('analytics.competitors.store') }}">
            @csrf
            <div class="field"><label for="cmp_name">Shop / Page name</label><input id="cmp_name" type="text" name="name" required placeholder="Deshi Loom Studio"></div>
            <div class="field"><label for="cmp_url">Page URL <span class="muted">(optional)</span></label><input id="cmp_url" type="url" name="page_url" placeholder="https://facebook.com/..."></div>
            <div class="form-grid">
                <div class="field"><label for="cmp_fol">Followers</label><input id="cmp_fol" type="number" name="followers" min="0" value="12000" required></div>
                <div class="field"><label for="cmp_eng">Engagement (%)</label><input id="cmp_eng" type="number" step="0.1" name="avg_engagement_rate" min="0" max="100" value="4.2" required></div>
                <div class="field"><label for="cmp_ppw">Posts / week</label><input id="cmp_ppw" type="number" name="posts_per_week" min="0" value="5" required></div>
                <div class="field">
                    <label for="cmp_tier">Price tier</label>
                    <select id="cmp_tier" name="price_tier">
                        @foreach ($priceTiers as $tier) <option value="{{ $tier }}">{{ $tier }}</option> @endforeach
                    </select>
                </div>
            </div>
            <div class="field"><label for="cmp_notes">Notes</label><textarea id="cmp_notes" name="notes" style="min-height:60px" placeholder="Strong reel hooks, weekend discounts"></textarea></div>
            <div class="actions"><button class="btn" type="submit" style="width:100%">Add competitor</button></div>
        </form>
    </div>
</div>
@endsection
