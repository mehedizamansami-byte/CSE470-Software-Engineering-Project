@extends('layouts.app')
@section('title', 'Admin — Dispute resolution')

@section('content')
<div class="page-head">
    <div>
        <h1>Marketplace dispute resolution</h1>
        <p class="sub">Review escalated marketplace jobs, record resolution notes, and notify both parties.</p>
    </div>
    <span class="badge {{ $openCount ? 'badge-red' : 'badge-green' }}">{{ $openCount }} open dispute(s)</span>
</div>

<div class="card">
    <div class="tabs">
        <a class="tab {{ ! $status ? 'active' : '' }}" href="{{ route('admin.disputes') }}">All</a>
        @foreach (\App\Models\Dispute::STATUSES as $k => $label)
            <a class="tab {{ $status === $k ? 'active' : '' }}" href="{{ route('admin.disputes', ['status' => $k]) }}">{{ $label }}</a>
        @endforeach
    </div>

    @forelse ($disputes as $disp)
        <div class="seo-template-card">
            <div class="row between">
                <div>
                    <strong>Dispute #{{ $disp->id }} — {{ $disp->reason }}</strong>
                    <span class="badge badge-{{ $disp->statusColor() }}">{{ $disp->statusLabel() }}</span>
                </div>
                @if ($disp->job)
                    <a class="btn btn-secondary btn-sm" href="{{ route('marketplace.jobs.show', $disp->job) }}">Inspect job &amp; chat</a>
                @endif
            </div>
            <p class="small mt">{{ $disp->details }}</p>
            <div class="small muted">
                Job: <strong>{{ $disp->job?->title ?? 'Deleted' }}</strong> (৳{{ number_format($disp->job?->budget ?? 0) }})
                · Client: {{ $disp->job?->seller?->name ?? '—' }}
                · Designer: {{ $disp->job?->designer?->name ?? '—' }}
                · Opened by {{ $disp->opener?->name ?? 'User' }} on {{ $disp->created_at->format('d M Y') }}
            </div>
            @if ($disp->resolution_note)
                <div class="alert alert-info mt"><strong>Resolution note:</strong> {{ $disp->resolution_note }} @if($disp->resolver)<span class="small"> — by {{ $disp->resolver->name }}</span>@endif</div>
            @endif

            <form method="POST" action="{{ route('admin.disputes.resolve', $disp) }}" class="mt">
                @csrf @method('PUT')
                <div class="form-grid">
                    <div class="field">
                        <label>Dispute status</label>
                        <select name="status" required>
                            <option value="under_review" @selected($disp->status === 'under_review')>Under review</option>
                            <option value="resolved" @selected($disp->status === 'resolved')>Resolved</option>
                            <option value="dismissed" @selected($disp->status === 'dismissed')>Dismissed</option>
                        </select>
                    </div>
                    <div class="field">
                        <label>Set job status to</label>
                        <select name="job_status">
                            <option value="in_progress">In progress (resume work)</option>
                            <option value="approved">Approved (release to designer)</option>
                            <option value="cancelled">Cancelled (close job)</option>
                            <option value="disputed" @selected($disp->job?->status === 'disputed')>Keep disputed</option>
                        </select>
                    </div>
                    <div class="field full">
                        <label>Resolution decision &amp; notes</label>
                        <textarea name="resolution_note" required style="min-height:70px" placeholder="Explain the resolution clearly to both the seller and designer...">{{ $disp->resolution_note }}</textarea>
                    </div>
                </div>
                <div class="actions"><button class="btn btn-sm" type="submit">Save decision</button></div>
            </form>
        </div>
    @empty
        <div class="empty"><h3>No disputes in this queue</h3><p>All marketplace jobs are running smoothly.</p></div>
    @endforelse

    <div class="mt">{{ $disputes->links('partials.pagination') }}</div>
</div>
@endsection
