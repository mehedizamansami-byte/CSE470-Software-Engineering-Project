@extends('layouts.app')
@section('title', __('ui.pages.designers_title'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('ui.pages.designers_title') }}</h1>
        <p class="sub">Discover verified Bangladeshi freelance designers for logos, banners, packaging, and brand guidelines.</p>
    </div>
    <div class="row">
        <a class="btn btn-secondary" href="{{ route('marketplace.jobs.index') }}">Design jobs</a>
        @if (auth()->user()->workspaceOwner())
            <a class="btn" href="{{ route('marketplace.jobs.create') }}"><x-icon name="plus"/> Post a job</a>
        @endif
    </div>
</div>

<div class="card mb">
    <form method="GET" action="{{ route('marketplace.designers') }}" class="row">
        <input type="text" name="q" value="{{ $search }}" placeholder="Search skill, name, bio..." style="flex:2;min-width:180px">
        <input type="text" name="location" value="{{ $location }}" placeholder="Location (Dhaka, Chattogram...)" style="flex:1;min-width:140px">
        <input type="number" name="max_budget" value="{{ $maxBudget }}" min="0" placeholder="Max starting ৳" style="width:150px">
        <label class="check" style="margin:0"><input type="checkbox" name="available" value="1" @checked($onlyAvailable)> Available only</label>
        <button class="btn btn-secondary btn-sm" type="submit">Filter</button>
    </form>
</div>

@if ($designers->isEmpty())
    <div class="card"><div class="empty"><h3>No designers matched your filter</h3><p>Try clearing filters or posting an open job for all designers to see.</p></div></div>
@else
    <div class="grid grid-3">
        @foreach ($designers as $d)
            @php($p = $d->designerProfile)
            <div class="card" style="display:flex;flex-direction:column;gap:12px">
                <div class="row" style="align-items:flex-start">
                    <span class="avatar">
                        @if ($p->avatarUrl()) <img src="{{ $p->avatarUrl() }}" alt="{{ $d->name }}"> @else {{ $d->initials() }} @endif
                    </span>
                    <div style="flex:1;min-width:0">
                        <strong><a href="{{ route('designers.show', $d) }}">{{ $d->name }}</a></strong>
                        <div class="small muted">{{ $p->headline }}</div>
                    </div>
                </div>
                <div class="row small">
                    <span class="badge {{ $p->is_available ? 'badge-green' : 'badge-gray' }}">{{ $p->is_available ? 'Available' : 'Busy' }}</span>
                    @if ($p->starting_price) <span class="chip">From ৳{{ number_format($p->starting_price) }}</span> @endif
                    @if ($p->location) <span class="chip">{{ $p->location }}</span> @endif
                    <span class="chip">{{ $p->items_count }} works</span>
                    @if ($d->received_reviews_count > 0)
                        <span class="badge badge-amber">★ {{ number_format((float) $d->received_reviews_avg_rating, 1) }} ({{ $d->received_reviews_count }})</span>
                    @endif
                </div>
                @if (! empty($p->skills))
                    <div class="chips">
                        @foreach (array_slice($p->skills, 0, 4) as $s) <span class="chip">{{ $s }}</span> @endforeach
                    </div>
                @endif
                <div class="row mt" style="margin-top:auto">
                    <a class="btn btn-secondary btn-sm" href="{{ route('designers.show', $d) }}">View profile</a>
                    @if (auth()->user()->workspaceOwner())
                        <a class="btn btn-sm" href="{{ route('marketplace.jobs.create', ['designer' => $d->id]) }}">Hire</a>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt">{{ $designers->links('partials.pagination') }}</div>
@endif
@endsection
