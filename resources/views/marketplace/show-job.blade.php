@extends('layouts.app')
@section('title', $job->title)

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $job->title }}</h1>
        <p class="sub">
            <span class="badge badge-{{ $job->statusColor() }}">{{ $job->statusLabel() }}</span>
            · <span class="chip">{{ $job->category }}</span>
            · Budget <strong>৳{{ number_format($job->budget) }}</strong>
            @if ($job->deadline) · Due {{ $job->deadline->format('d M Y') }} @endif
        </p>
    </div>
    <div class="row">
        @if ($canAccept)
            <form method="POST" action="{{ route('marketplace.jobs.accept', $job) }}" class="inline">
                @csrf
                <button class="btn" type="submit">Accept this job</button>
            </form>
        @endif
        @if ($isClient && $job->status === \App\Models\MarketplaceJob::STATUS_OPEN)
            <form method="POST" action="{{ route('marketplace.jobs.cancel', $job) }}" class="inline" data-confirm="Cancel this open job?">
                @csrf
                <button class="btn btn-danger btn-sm" type="submit">Cancel job</button>
            </form>
        @endif
        @if (auth()->user()->hasRole('admin'))
            <a class="btn btn-ghost" href="{{ route('admin.disputes') }}">Back to disputes</a>
        @else
            <a class="btn btn-ghost" href="{{ route('marketplace.jobs.index') }}">Back to jobs</a>
        @endif
    </div>
</div>

<div class="grid grid-main">
    <div class="stack">
        <div class="card">
            <h2>Project brief</h2>
            <p style="white-space:pre-wrap">{{ $job->description }}</p>
            @if ($job->referenceUrl())
                <a class="btn btn-secondary btn-sm mt" href="{{ $job->referenceUrl() }}" target="_blank" rel="noopener">Open reference attachment</a>
            @endif
        </div>

        {{-- Designer submission form --}}
        @if ($isAssignedDesigner && in_array($job->status, [\App\Models\MarketplaceJob::STATUS_IN_PROGRESS, \App\Models\MarketplaceJob::STATUS_REVISION], true))
            <div class="card">
                <h2>{{ $job->status === \App\Models\MarketplaceJob::STATUS_REVISION ? 'Submit revised delivery' : 'Submit delivery' }}</h2>
                <form method="POST" action="{{ route('marketplace.jobs.deliver', $job) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="field">
                        <label for="del_msg">Delivery notes</label>
                        <textarea id="del_msg" name="message" required placeholder="Describe what you delivered and any notes for the client..."></textarea>
                    </div>
                    <div class="field">
                        <label for="del_file">Deliverable file <span class="muted">(image, PDF or ZIP, optional)</span></label>
                        <input id="del_file" type="file" name="file" accept=".jpg,.jpeg,.png,.webp,.pdf,.zip">
                    </div>
                    <div class="actions"><button class="btn" type="submit">Submit delivery</button></div>
                </form>
            </div>
        @endif

        {{-- Client approval / revision actions --}}
        @if ($isClient && $job->status === \App\Models\MarketplaceJob::STATUS_DELIVERED)
            <div class="card">
                <h2>Review delivery</h2>
                <p class="muted">Approve the work if you are satisfied, or request a revision with clear feedback.</p>
                <div class="actions">
                    <form method="POST" action="{{ route('marketplace.jobs.approve', $job) }}" class="inline">
                        @csrf
                        <button class="btn" type="submit"><x-icon name="check"/> Approve delivery</button>
                    </form>
                </div>
                <hr>
                <form method="POST" action="{{ route('marketplace.jobs.revision', $job) }}">
                    @csrf
                    <div class="field">
                        <label for="rev_note">Request a revision</label>
                        <textarea id="rev_note" name="revision_note" required placeholder="Specify exact changes needed (colours, fonts, layout, copy)..."></textarea>
                    </div>
                    <div class="actions"><button class="btn btn-secondary" type="submit">Request revision</button></div>
                </form>
            </div>
        @endif

        {{-- Delivery history --}}
        <div class="card">
            <h2>Deliveries ({{ $job->deliveries->count() }})</h2>
            @forelse ($job->deliveries as $del)
                <div class="seo-template-card">
                    <div class="row between">
                        <strong>{{ $del->designer?->name ?? 'Designer' }}</strong>
                        <span class="badge {{ $del->status === 'approved' ? 'badge-green' : ($del->status === 'revision_requested' ? 'badge-amber' : 'badge-blue') }}">
                            {{ ucfirst(str_replace('_', ' ', $del->status)) }}
                        </span>
                    </div>
                    <p class="mt" style="white-space:pre-wrap">{{ $del->message }}</p>
                    @if ($del->fileUrl())
                        <a class="btn btn-secondary btn-sm" href="{{ $del->fileUrl() }}" target="_blank" rel="noopener"><x-icon name="download"/> View deliverable</a>
                    @endif
                    @if ($del->revision_note)
                        <div class="alert alert-warn mt" style="margin-bottom:0"><strong>Revision feedback:</strong> {{ $del->revision_note }}</div>
                    @endif
                    <div class="small muted mt">{{ $del->created_at->format('d M Y, h:i A') }}</div>
                </div>
            @empty
                <p class="muted">No deliveries submitted yet.</p>
            @endforelse
        </div>

        {{-- Job chat --}}
        @if ($canChat)
            <div class="card">
                <h2>Job chat ({{ $job->messages->count() }})</h2>
                <div class="chat-box">
                    @forelse ($job->messages as $msg)
                        @php($mine = (int) $msg->sender_id === (int) auth()->id())
                        <div class="chat-msg {{ $mine ? 'mine' : '' }}">
                            <div class="small"><strong>{{ $msg->sender?->name ?? 'User' }}</strong> · <span class="muted">{{ $msg->created_at->format('d M, h:i A') }}</span></div>
                            <div style="white-space:pre-wrap;margin-top:4px">{{ $msg->body }}</div>
                            @if ($msg->attachmentUrl())
                                <div class="mt"><a class="small" href="{{ $msg->attachmentUrl() }}" target="_blank" rel="noopener">📎 View attachment</a></div>
                            @endif
                        </div>
                    @empty
                        <p class="muted small">No messages yet. Start the conversation below.</p>
                    @endforelse
                </div>
                <form method="POST" action="{{ route('marketplace.jobs.messages', $job) }}" enctype="multipart/form-data" class="mt">
                    @csrf
                    <div class="field"><label for="chat_body">Message</label><textarea id="chat_body" name="body" required style="min-height:70px" placeholder="Write a message about this job..."></textarea></div>
                    <div class="row between mt">
                        <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf" style="max-width:260px">
                        <button class="btn btn-sm" type="submit"><x-icon name="message"/> Send message</button>
                    </div>
                </form>
            </div>
        @endif
    </div>

    <div class="stack">
        <div class="card">
            <h2>Job parties</h2>
            <ul class="list">
                <li><span>Client</span><strong>{{ $job->seller->shop?->name ?? $job->seller->name }}</strong></li>
                <li>
                    <span>Designer</span>
                    @if ($job->designer)
                        <strong><a href="{{ route('designers.show', $job->designer) }}">{{ $job->designer->name }}</a></strong>
                    @else
                        <span class="muted">Unassigned (Open)</span>
                    @endif
                </li>
                <li><span>Budget</span><strong>৳{{ number_format($job->budget) }}</strong></li>
                <li><span>Posted</span><span class="small muted">{{ $job->created_at->format('d M Y') }}</span></li>
            </ul>
        </div>

        {{-- Review card --}}
        @if ($job->review)
            <div class="card">
                <h2>Client review</h2>
                <div class="badge badge-amber">★ {{ $job->review->rating }} / 5</div>
                @if ($job->review->comment)
                    <p class="small mt">{{ $job->review->comment }}</p>
                @endif
            </div>
        @elseif ($isClient && $job->status === \App\Models\MarketplaceJob::STATUS_APPROVED && $job->designer_id)
            <div class="card">
                <h2>Leave a review</h2>
                <form method="POST" action="{{ route('marketplace.jobs.review', $job) }}">
                    @csrf
                    <div class="field">
                        <label for="rev_rating">Rating</label>
                        <select id="rev_rating" name="rating" required>
                            <option value="5">★★★★★ (5 — Excellent)</option>
                            <option value="4">★★★★☆ (4 — Good)</option>
                            <option value="3">★★★☆☆ (3 — Average)</option>
                            <option value="2">★★☆☆☆ (2 — Fair)</option>
                            <option value="1">★☆☆☆☆ (1 — Poor)</option>
                        </select>
                    </div>
                    <div class="field"><label for="rev_comment">Feedback</label><textarea id="rev_comment" name="comment" style="min-height:70px" placeholder="Share your experience with this designer..."></textarea></div>
                    <div class="actions"><button class="btn btn-sm" type="submit" style="width:100%">Publish review</button></div>
                </form>
            </div>
        @endif

        {{-- Disputes card --}}
        @if ($job->disputes->isNotEmpty() || $canDispute)
            <div class="card">
                <h2>Disputes</h2>
                @foreach ($job->disputes as $disp)
                    <div class="seo-template-card">
                        <div class="row between">
                            <strong>{{ $disp->reason }}</strong>
                            <span class="badge badge-{{ $disp->statusColor() }}">{{ $disp->statusLabel() }}</span>
                        </div>
                        <p class="small mt">{{ $disp->details }}</p>
                        <div class="small muted">Opened by {{ $disp->opener?->name ?? 'User' }} · {{ $disp->created_at->format('d M Y') }}</div>
                        @if ($disp->resolution_note)
                            <div class="alert alert-info mt" style="margin-bottom:0"><strong>Admin resolution:</strong> {{ $disp->resolution_note }}</div>
                        @endif
                    </div>
                @endforeach

                @if ($canDispute)
                    <details class="mt">
                        <summary class="small" style="cursor:pointer;color:var(--err);font-weight:600">Report a dispute</summary>
                        <form method="POST" action="{{ route('marketplace.jobs.disputes', $job) }}" class="mt" data-confirm="Open a dispute for admin review?">
                            @csrf
                            <div class="field"><label for="disp_reason">Reason</label><input id="disp_reason" type="text" name="reason" required placeholder="Missed deadline / deliverable mismatch"></div>
                            <div class="field"><label for="disp_details">Details</label><textarea id="disp_details" name="details" required style="min-height:75px" placeholder="Explain what happened so an admin can resolve it fairly."></textarea></div>
                            <div class="actions"><button class="btn btn-danger btn-sm" type="submit">Open dispute</button></div>
                        </form>
                    </details>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
