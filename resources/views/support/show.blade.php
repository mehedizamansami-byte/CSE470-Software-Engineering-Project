@extends('layouts.app')
@section('title', 'Ticket #'.$ticket->id)

@section('content')
<div class="page-head">
    <div>
        <h1>#{{ $ticket->id }} · {{ $ticket->subject }}</h1>
        <p class="sub">
            <span class="badge badge-{{ $ticket->statusColor() }}">{{ $ticket->statusLabel() }}</span>
            · <span class="chip">{{ \App\Models\SupportTicket::CATEGORIES[$ticket->category] ?? ucfirst($ticket->category) }}</span>
            · Priority: <strong>{{ ucfirst($ticket->priority) }}</strong>
            · Opened by {{ $ticket->user->name }}
        </p>
    </div>
    <a class="btn btn-ghost" href="{{ $isAdmin ? route('admin.tickets') : route('support.index') }}">Back</a>
</div>

<div class="grid grid-main">
    <div class="card">
        <h2>Conversation ({{ $ticket->replies->count() }})</h2>
        <div class="chat-box">
            @foreach ($ticket->replies as $r)
                <div class="chat-msg {{ $r->is_admin ? '' : 'mine' }}">
                    <div class="small">
                        <strong>{{ $r->user?->name ?? 'User' }}</strong>
                        @if ($r->is_admin) <span class="badge badge-blue">Support team</span> @endif
                        · <span class="muted">{{ $r->created_at->format('d M Y, h:i A') }}</span>
                    </div>
                    <div style="white-space:pre-wrap;margin-top:4px">{{ $r->body }}</div>
                </div>
            @endforeach
        </div>
        <form method="POST" action="{{ route('support.tickets.reply', $ticket) }}" class="mt">
            @csrf
            <div class="field"><label for="reply_body">Add a response</label><textarea id="reply_body" name="body" required placeholder="Type your reply..."></textarea></div>
            <div class="actions"><button class="btn" type="submit">Post reply</button></div>
        </form>
    </div>

    <div class="stack">
        @if ($isAdmin)
            <div class="card">
                <h2>Update ticket status</h2>
                <form method="POST" action="{{ route('admin.tickets.status', $ticket) }}">
                    @csrf @method('PUT')
                    <div class="field">
                        <label for="adm_status">Status</label>
                        <select id="adm_status" name="status">
                            @foreach (\App\Models\SupportTicket::STATUSES as $k => $label)
                                <option value="{{ $k }}" @selected($ticket->status === $k)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="actions"><button class="btn" type="submit" style="width:100%">Save status</button></div>
                </form>
            </div>
        @endif

        @if ($ticket->rating)
            <div class="card">
                <h2>Customer satisfaction rating</h2>
                <span class="badge badge-amber">★ {{ $ticket->rating }} / 5</span>
                @if ($ticket->rating_feedback)
                    <p class="small mt">{{ $ticket->rating_feedback }}</p>
                @endif
            </div>
        @elseif ($isOwner && in_array($ticket->status, [\App\Models\SupportTicket::STATUS_RESOLVED, \App\Models\SupportTicket::STATUS_CLOSED], true))
            <div class="card">
                <h2>Rate our support</h2>
                <form method="POST" action="{{ route('support.tickets.rate', $ticket) }}">
                    @csrf
                    <div class="field">
                        <label for="rate_val">Rating</label>
                        <select id="rate_val" name="rating" required>
                            <option value="5">★★★★★ (5 — Very helpful)</option>
                            <option value="4">★★★★☆ (4 — Good)</option>
                            <option value="3">★★★☆☆ (3 — Okay)</option>
                            <option value="2">★★☆☆☆ (2 — Slow)</option>
                            <option value="1">★☆☆☆☆ (1 — Unresolved)</option>
                        </select>
                    </div>
                    <div class="field"><label for="rate_fb">Feedback <span class="muted">(optional)</span></label><textarea id="rate_fb" name="rating_feedback" style="min-height:70px"></textarea></div>
                    <div class="actions"><button class="btn" type="submit" style="width:100%">Submit rating</button></div>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
