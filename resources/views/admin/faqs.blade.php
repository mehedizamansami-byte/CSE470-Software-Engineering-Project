@extends('layouts.app')
@section('title', 'Admin — FAQ manager')

@section('content')
<div class="page-head">
    <div>
        <h1>FAQ manager</h1>
        <p class="sub">Publish, edit, reorder, or hide frequently asked questions shown on the Support page.</p>
    </div>
    <a class="btn btn-secondary" href="{{ route('admin.tickets') }}">Support tickets</a>
</div>

<div class="grid grid-main">
    <div class="card">
        <h2>All FAQs ({{ $faqs->count() }})</h2>
        @forelse ($faqs as $faq)
            <div class="seo-template-card">
                <div class="row between">
                    <div>
                        <strong>{{ $faq->question }}</strong>
                        <span class="chip">{{ $faq->category }}</span>
                        <span class="badge {{ $faq->is_published ? 'badge-green' : 'badge-gray' }}">{{ $faq->is_published ? 'Published' : 'Draft' }}</span>
                    </div>
                    <form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}" class="inline" data-confirm="Delete this FAQ?">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                    </form>
                </div>
                <p class="small muted mt" style="white-space:pre-wrap">{{ $faq->answer }}</p>
                <details class="mt">
                    <summary class="small" style="cursor:pointer;color:var(--brand);font-weight:600">Edit FAQ</summary>
                    <form method="POST" action="{{ route('admin.faqs.update', $faq) }}" class="mt">
                        @csrf @method('PUT')
                        <div class="form-grid">
                            <div class="field full"><label>Question</label><input type="text" name="question" value="{{ $faq->question }}" required></div>
                            <div class="field">
                                <label>Category</label>
                                <select name="category">
                                    @foreach ($categories as $cat) <option value="{{ $cat }}" @selected($faq->category === $cat)>{{ $cat }}</option> @endforeach
                                </select>
                            </div>
                            <div class="field"><label>Sort order</label><input type="number" name="sort_order" min="0" value="{{ $faq->sort_order }}"></div>
                            <div class="field full"><label>Answer</label><textarea name="answer" required>{{ $faq->answer }}</textarea></div>
                        </div>
                        <label class="check"><input type="hidden" name="is_published" value="0"><input type="checkbox" name="is_published" value="1" @checked($faq->is_published)> Published</label>
                        <div class="actions"><button class="btn btn-sm" type="submit">Save FAQ</button></div>
                    </form>
                </details>
            </div>
        @empty
            <p class="muted">No FAQs yet. Add one on the right.</p>
        @endforelse
    </div>

    <div class="card" style="height:fit-content">
        <h2>Add new FAQ</h2>
        <form method="POST" action="{{ route('admin.faqs.store') }}">
            @csrf
            <div class="field"><label for="fq_q">Question</label><input id="fq_q" type="text" name="question" required placeholder="How do AI credits work?"></div>
            <div class="form-grid">
                <div class="field">
                    <label for="fq_cat">Category</label>
                    <select id="fq_cat" name="category">
                        @foreach ($categories as $cat) <option value="{{ $cat }}">{{ $cat }}</option> @endforeach
                    </select>
                </div>
                <div class="field"><label for="fq_ord">Order</label><input id="fq_ord" type="number" name="sort_order" min="0" value="0"></div>
            </div>
            <div class="field"><label for="fq_a">Answer</label><textarea id="fq_a" name="answer" required style="min-height:100px"></textarea></div>
            <label class="check"><input type="hidden" name="is_published" value="0"><input type="checkbox" name="is_published" value="1" checked> Published</label>
            <div class="actions"><button class="btn" type="submit" style="width:100%">Create FAQ</button></div>
        </form>
    </div>
</div>
@endsection
