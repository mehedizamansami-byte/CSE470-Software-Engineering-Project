@extends('layouts.app')
@section('title', $designer->name.' · Designer')

@section('content')
<div class="card">
    <div class="row" style="gap:18px;align-items:flex-start">
        <span class="avatar lg">
            @if ($profile->avatarUrl()) <img src="{{ $profile->avatarUrl() }}" alt="{{ $designer->name }}"> @else {{ $designer->initials() }} @endif
        </span>
        <div style="flex:1;min-width:220px">
            <h1>{{ $designer->name }}</h1>
            <p class="muted" style="font-size:16px">{{ $profile->headline }}</p>
            <div class="row">
                @if ($profile->is_available) <span class="badge badge-green">Available for work</span> @else <span class="badge badge-gray">Not available</span> @endif
                @if ($profile->location) <span class="chip">📍 {{ $profile->location }}</span> @endif
                @if ($profile->experience_years !== null) <span class="chip">{{ $profile->experience_years }} years experience</span> @endif
                @if ($profile->starting_price) <span class="chip">From ৳{{ number_format($profile->starting_price) }}</span> @endif
                @if (isset($avgRating) && $avgRating !== null) <span class="badge badge-amber">★ {{ number_format($avgRating, 1) }} ({{ $reviews->count() }})</span> @endif
            </div>
        </div>
        <div class="row">
            @if (auth()->user()->workspaceOwner() && auth()->user()->hasPermission('marketplace'))
                <a class="btn" href="{{ route('marketplace.jobs.create', ['designer' => $designer->id]) }}">Hire / Post job</a>
            @endif
            @if ($profile->portfolio_url)
                <a class="btn btn-secondary" href="{{ $profile->portfolio_url }}" target="_blank" rel="noopener">External portfolio</a>
            @endif
        </div>
    </div>
    @if ($profile->bio)
        <hr>
        <p>{{ $profile->bio }}</p>
    @endif
    @if (! empty($profile->skills))
        <div class="chips mt">
            @foreach ($profile->skills as $skill) <span class="chip">{{ $skill }}</span> @endforeach
        </div>
    @endif
</div>

<div class="card mt">
    <h2>Portfolio</h2>
    @if ($items->isEmpty())
        <p class="muted">This designer has not added work yet.</p>
    @else
        <div class="portfolio-grid">
            @foreach ($items as $item)
                <div class="portfolio-item">
                    <div class="thumb">@if ($item->imageUrl()) <img src="{{ $item->imageUrl() }}" alt="{{ $item->title }}"> @else {{ $item->category ?: 'Design' }} @endif</div>
                    <div class="body">
                        <strong>{{ $item->title }}</strong>
                        @if ($item->category) <div class="small muted">{{ $item->category }}</div> @endif
                        <p class="small">{{ $item->description }}</p>
                        @if ($item->link) <a class="small" href="{{ $item->link }}" target="_blank" rel="noopener">Open link</a> @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<div class="card mt">
    <h2>Client reviews ({{ isset($reviews) ? $reviews->count() : 0 }})</h2>
    @if (! isset($reviews) || $reviews->isEmpty())
        <p class="muted">No marketplace reviews yet.</p>
    @else
        <ul class="list">
            @foreach ($reviews as $rev)
                <li>
                    <div>
                        <strong>{{ $rev->seller?->name ?? 'Client' }}</strong>
                        <span class="badge badge-amber">★ {{ $rev->rating }}/5</span>
                        @if ($rev->job) <span class="small muted">· {{ $rev->job->title }}</span> @endif
                        @if ($rev->comment) <p class="small mt" style="margin-bottom:0">{{ $rev->comment }}</p> @endif
                    </div>
                    <span class="small muted nowrap">{{ $rev->created_at->format('d M Y') }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</div>
@endsection
