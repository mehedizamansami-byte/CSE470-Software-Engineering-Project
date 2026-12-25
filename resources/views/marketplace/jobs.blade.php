@extends('layouts.app')
@section('title', 'Design jobs')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $isDesigner ? 'Design job board & assignments' : 'Your marketplace jobs' }}</h1>
        <p class="sub">{{ $isDesigner ? 'Accept open briefs, deliver work, and collaborate with Bangladeshi sellers.' : 'Post briefs, track deliveries, request revisions, approve work, and leave reviews.' }}</p>
    </div>
    <div class="row">
        <a class="btn btn-secondary" href="{{ route('marketplace.designers') }}">Browse designers</a>
        @if (! $isDesigner)
            <a class="btn" href="{{ route('marketplace.jobs.create') }}"><x-icon name="plus"/> Post a job</a>
        @endif
    </div>
</div>

@if ($isDesigner && $openJobs->isNotEmpty())
    <div class="card mb">
        <h2>Open jobs available to accept ({{ $openJobs->count() }})</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Job title</th><th>Client</th><th>Category</th><th>Budget</th><th>Deadline</th><th></th></tr></thead>
                <tbody>
                @foreach ($openJobs as $j)
                    <tr>
                        <td><strong><a href="{{ route('marketplace.jobs.show', $j) }}">{{ $j->title }}</a></strong></td>
                        <td>{{ $j->seller->shop?->name ?? $j->seller->name }}</td>
                        <td><span class="chip">{{ $j->category }}</span></td>
                        <td class="nowrap"><strong>৳{{ number_format($j->budget) }}</strong></td>
                        <td class="small muted">{{ $j->deadline ? $j->deadline->format('d M Y') : 'Flexible' }}</td>
                        <td class="nowrap">
                            <a class="btn btn-secondary btn-sm" href="{{ route('marketplace.jobs.show', $j) }}">View</a>
                            <form method="POST" action="{{ route('marketplace.jobs.accept', $j) }}" class="inline">
                                @csrf
                                <button class="btn btn-sm" type="submit">Accept</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="card">
    <div class="tabs">
        <a class="tab {{ ! $status ? 'active' : '' }}" href="{{ route('marketplace.jobs.index') }}">All</a>
        @foreach (\App\Models\MarketplaceJob::STATUSES as $k => $label)
            <a class="tab {{ $status === $k ? 'active' : '' }}" href="{{ route('marketplace.jobs.index', ['status' => $k]) }}">{{ $label }}</a>
        @endforeach
    </div>

    @if ($jobs->isEmpty())
        <div class="empty">
            <h3>{{ $isDesigner ? 'No assigned jobs yet' : 'No design jobs posted yet' }}</h3>
            <p>{{ $isDesigner ? 'Accept an open job above or wait for sellers to hire you from your portfolio.' : 'Post a design brief to hire a freelance designer.' }}</p>
            @if (! $isDesigner) <a class="btn" href="{{ route('marketplace.jobs.create') }}">Post your first job</a> @endif
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Title</th><th>{{ $isDesigner ? 'Client' : 'Designer' }}</th><th>Category</th><th>Budget</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @foreach ($jobs as $j)
                    <tr>
                        <td><strong><a href="{{ route('marketplace.jobs.show', $j) }}">{{ $j->title }}</a></strong></td>
                        <td>
                            @if ($isDesigner)
                                {{ $j->seller->shop?->name ?? $j->seller->name }}
                            @else
                                {{ $j->designer?->name ?? 'Open to all designers' }}
                            @endif
                        </td>
                        <td><span class="chip">{{ $j->category }}</span></td>
                        <td class="nowrap"><strong>৳{{ number_format($j->budget) }}</strong></td>
                        <td><span class="badge badge-{{ $j->statusColor() }}">{{ $j->statusLabel() }}</span></td>
                        <td class="nowrap">
                            @if ($isDesigner && $j->status === \App\Models\MarketplaceJob::STATUS_OPEN)
                                <form method="POST" action="{{ route('marketplace.jobs.accept', $j) }}" class="inline">
                                    @csrf
                                    <button class="btn btn-sm" type="submit">Accept</button>
                                </form>
                            @endif
                            <a class="btn btn-secondary btn-sm" href="{{ route('marketplace.jobs.show', $j) }}">Open</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
