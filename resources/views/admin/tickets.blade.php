@extends('layouts.app')
@section('title', 'Admin — Support tickets')

@section('content')
<div class="page-head">
    <div>
        <h1>Support tickets &amp; stats</h1>
        <p class="sub">Respond to user tickets, update resolution status, and monitor support satisfaction ratings.</p>
    </div>
    <a class="btn btn-secondary" href="{{ route('admin.faqs') }}">FAQ manager</a>
</div>

<div class="grid grid-4 mb">
    <div class="card stat"><span class="label">Total tickets</span><span class="value">{{ $stats['total'] }}</span><span class="hint">{{ $stats['open'] }} open · {{ $stats['in_progress'] }} in progress</span></div>
    <div class="card stat"><span class="label">Resolved</span><span class="value">{{ $stats['resolved'] }}</span><span class="hint">{{ $stats['closed'] }} closed</span></div>
    <div class="card stat"><span class="label">Average rating</span><span class="value">{{ $stats['avg_rating'] !== null ? '★ '.$stats['avg_rating'] : '—' }}</span><span class="hint">{{ $stats['rated'] }} rated ticket(s)</span></div>
    <div class="card stat"><span class="label">Resolution rate</span><span class="value">{{ $stats['total'] ? round(($stats['resolved'] + $stats['closed']) / $stats['total'] * 100) : 0 }}%</span></div>
</div>

<div class="card">
    <div class="tabs">
        <a class="tab {{ ! $status ? 'active' : '' }}" href="{{ route('admin.tickets') }}">All <span class="n">{{ $stats['total'] }}</span></a>
        @foreach (\App\Models\SupportTicket::STATUSES as $k => $label)
            <a class="tab {{ $status === $k ? 'active' : '' }}" href="{{ route('admin.tickets', ['status' => $k]) }}">{{ $label }} <span class="n">{{ $stats[$k] }}</span></a>
        @endforeach
    </div>

    @if ($tickets->isEmpty())
        <div class="empty"><h3>No support tickets in this queue</h3></div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>#</th><th>Subject</th><th>User</th><th>Priority</th><th>Status</th><th>Rating</th><th></th></tr></thead>
                <tbody>
                @foreach ($tickets as $t)
                    <tr>
                        <td>#{{ $t->id }}</td>
                        <td><strong><a href="{{ route('support.tickets.show', $t) }}">{{ $t->subject }}</a></strong><div class="small muted">{{ $t->replies_count }} {{ \Illuminate\Support\Str::plural('message', $t->replies_count) }}</div></td>
                        <td>{{ $t->user->name }}<div class="small muted">{{ ucfirst($t->user->role) }}</div></td>
                        <td><span class="badge {{ $t->priority === 'high' ? 'badge-red' : 'badge-gray' }}">{{ ucfirst($t->priority) }}</span></td>
                        <td><span class="badge badge-{{ $t->statusColor() }}">{{ $t->statusLabel() }}</span></td>
                        <td>{{ $t->rating ? '★ '.$t->rating.'/5' : '—' }}</td>
                        <td><a class="btn btn-secondary btn-sm" href="{{ route('support.tickets.show', $t) }}">Respond</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt">{{ $tickets->links('partials.pagination') }}</div>
    @endif
</div>
@endsection
