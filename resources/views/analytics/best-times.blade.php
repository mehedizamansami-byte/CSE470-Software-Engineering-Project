@extends('layouts.app')
@section('title', __('ui.pages.best_times_title'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('ui.pages.best_times_title') }}</h1>
        <p class="sub">Analyzes past post engagement by day and hour (Bangladesh time), plots a heatmap, and recommends your top three posting slots.</p>
    </div>
    <form method="POST" action="{{ route('best-times.sync') }}" class="inline">
        @csrf
        <button class="btn" type="submit"><x-icon name="refresh"/> Sync engagement data</button>
    </form>
</div>

@if (empty($topTimes))
    <div class="card">
        <div class="empty">
            <h3>No engagement history yet</h3>
            <p>Click <strong>Sync engagement data</strong> above to analyze simulated post performance across the week.</p>
        </div>
    </div>
@else
    <div class="grid grid-3 mb">
        @foreach ($topTimes as $idx => $slot)
            <div class="card">
                <div class="row between">
                    <span class="badge badge-green">#{{ $idx + 1 }} Best slot</span>
                    <span class="small muted">Score: <strong>{{ $slot['score'] }}</strong></span>
                </div>
                <h2 class="mt" style="margin-bottom:4px">{{ $slot['day_name'] }} · {{ $slot['hour_label'] }}</h2>
                <p class="small muted">Avg reach {{ number_format($slot['reach']) }} across {{ $slot['samples'] }} post(s)</p>
                @can('content')
                    <div class="actions">
                        <a class="btn btn-sm" href="{{ route('posts.create', ['scheduled_at' => $slot['next_iso']]) }}">
                            <x-icon name="calendar"/> Use this time
                        </a>
                    </div>
                @endcan
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-head">
            <h2>Engagement heatmap (Day × Hour)</h2>
            <div class="row small muted">
                <span>Low</span>
                <span class="hm-legend hm-0"></span>
                <span class="hm-legend hm-1"></span>
                <span class="hm-legend hm-2"></span>
                <span class="hm-legend hm-3"></span>
                <span class="hm-legend hm-4"></span>
                <span>Peak ({{ $totalSamples }} records)</span>
            </div>
        </div>
        <div class="table-wrap">
            <div class="heatmap-grid">
                <div class="hm-head"></div>
                @for ($h = 0; $h < 24; $h++)
                    <div class="hm-head">{{ $h === 0 ? '12a' : ($h < 12 ? $h.'a' : ($h === 12 ? '12p' : ($h - 12).'p')) }}</div>
                @endfor

                @foreach ($days as $d => $dayLabel)
                    <div class="hm-day">{{ $dayLabel }}</div>
                    @for ($h = 0; $h < 24; $h++)
                        @php($cell = $heatmap[$d][$h])
                        <div class="hm-cell hm-{{ $cell['level'] }}"
                             title="{{ $fullDays[$d] }} {{ \Illuminate\Support\Carbon::createFromTime($h, 0)->format('g:i A') }} — Score: {{ $cell['score'] }}, Avg reach: {{ number_format($cell['reach']) }}">
                            {{ $cell['score'] > 0 ? $cell['score'] : '' }}
                        </div>
                    @endfor
                @endforeach
            </div>
        </div>
    </div>
@endif
@endsection
