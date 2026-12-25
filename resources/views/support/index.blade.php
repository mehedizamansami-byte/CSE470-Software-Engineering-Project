@extends('layouts.app')
@section('title', __('ui.pages.support_title'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('ui.pages.support_title') }}</h1>
        <p class="sub">Search frequently asked questions or open a support ticket with the BrandBondhu team.</p>
    </div>
    @if (auth()->user()->hasRole('admin'))
        <div class="row">
            <a class="btn btn-secondary" href="{{ route('admin.tickets') }}">Admin tickets</a>
            <a class="btn btn-secondary" href="{{ route('admin.faqs') }}">Manage FAQs</a>
        </div>
    @endif
</div>

<div class="grid grid-main">
    <div class="stack">
        <div class="card">
            <div class="card-head">
                <h2>Frequently asked questions</h2>
                <form method="GET" action="{{ route('support.index') }}" class="row">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Search FAQs..." style="width:170px;padding:7px 10px">
                    <select name="category" style="width:auto;padding:7px 10px">
                        <option value="">All topics</option>
                        @foreach ($faqCategories as $cat)
                            <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-secondary btn-sm" type="submit">Filter</button>
                </form>
            </div>
            @forelse ($faqs as $faq)
                <details class="seo-template-card">
                    <summary style="cursor:pointer;font-weight:700">{{ $faq->question }} <span class="chip" style="margin-left:6px">{{ $faq->category }}</span></summary>
                    <p class="small muted mt" style="white-space:pre-wrap;margin-bottom:0">{{ $faq->answer }}</p>
                </details>
            @empty
                <p class="muted">No FAQs matched your search.</p>
            @endforelse
        </div>

        <div class="card">
            <h2>My support tickets ({{ $tickets->count() }})</h2>
            @if ($tickets->isEmpty())
                <p class="muted">You haven't opened any support tickets yet.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Subject</th><th>Category</th><th>Priority</th><th>Status</th><th>Rating</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($tickets as $t)
                            <tr>
                                <td><strong><a href="{{ route('support.tickets.show', $t) }}">{{ $t->subject }}</a></strong><div class="small muted">{{ $t->replies_count }} message(s)</div></td>
                                <td><span class="chip">{{ \App\Models\SupportTicket::CATEGORIES[$t->category] ?? ucfirst($t->category) }}</span></td>
                                <td><span class="badge {{ $t->priority === 'high' ? 'badge-red' : 'badge-gray' }}">{{ ucfirst($t->priority) }}</span></td>
                                <td><span class="badge badge-{{ $t->statusColor() }}">{{ $t->statusLabel() }}</span></td>
                                <td>{{ $t->rating ? '★ '.$t->rating.'/5' : '—' }}</td>
                                <td><a class="btn btn-secondary btn-sm" href="{{ route('support.tickets.show', $t) }}">Open</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card" style="height:fit-content">
        <h2>Open a support ticket</h2>
        <form method="POST" action="{{ route('support.tickets.store') }}">
            @csrf
            <div class="field"><label for="t_sub">Subject</label><input id="t_sub" type="text" name="subject" required placeholder="Need help with credit top-up"></div>
            <div class="form-grid">
                <div class="field">
                    <label for="t_cat">Category</label>
                    <select id="t_cat" name="category">
                        @foreach (\App\Models\SupportTicket::CATEGORIES as $k => $label) <option value="{{ $k }}">{{ $label }}</option> @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="t_pri">Priority</label>
                    <select id="t_pri" name="priority">
                        @foreach (\App\Models\SupportTicket::PRIORITIES as $k => $label) <option value="{{ $k }}" @selected($k === 'normal')>{{ $label }}</option> @endforeach
                    </select>
                </div>
            </div>
            <div class="field"><label for="t_msg">Describe your issue</label><textarea id="t_msg" name="message" required style="min-height:110px" placeholder="Tell us what happened and how we can help..."></textarea></div>
            <div class="actions"><button class="btn" type="submit" style="width:100%">Submit ticket</button></div>
        </form>
    </div>
</div>
@endsection
