@extends('layouts.app')
@section('title', 'Post a design job')

@section('content')
<div class="page-head">
    <div>
        <h1>Post a design job</h1>
        <p class="sub">Describe your brief, budget, and deadline. Leave designer blank to publish to all designers, or invite one directly.</p>
    </div>
    <a class="btn btn-ghost" href="{{ route('marketplace.jobs.index') }}">Back to jobs</a>
</div>

<div class="card" style="max-width:720px">
    <form method="POST" action="{{ route('marketplace.jobs.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="form-grid">
            <div class="field full">
                <label for="j_title">Job title</label>
                <input id="j_title" type="text" name="title" value="{{ old('title') }}" required placeholder="Eid Campaign 6 Facebook Banners">
            </div>
            <div class="field">
                <label for="j_cat">Category</label>
                <select id="j_cat" name="category">
                    @foreach ($categories as $cat) <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option> @endforeach
                </select>
            </div>
            <div class="field">
                <label for="j_budget">Budget (BDT ৳)</label>
                <input id="j_budget" type="number" name="budget" min="100" value="{{ old('budget', 2000) }}" required>
            </div>
            <div class="field">
                <label for="j_deadline">Target deadline <span class="muted">(optional)</span></label>
                <input id="j_deadline" type="date" name="deadline" value="{{ old('deadline') }}">
            </div>
            <div class="field">
                <label for="j_designer">Invite specific designer <span class="muted">(optional)</span></label>
                <select id="j_designer" name="designer_id">
                    <option value="">Open to all designers</option>
                    @foreach ($designers as $d)
                        <option value="{{ $d->id }}" @selected((string) old('designer_id', $selectedDesignerId) === (string) $d->id)>
                            {{ $d->name }} @if($d->designerProfile?->starting_price) (From ৳{{ number_format($d->designerProfile->starting_price) }}) @endif
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="field full">
                <label for="j_desc">Project brief &amp; requirements</label>
                <textarea id="j_desc" name="description" style="min-height:140px" required placeholder="Share colours, sizes, copy, references, and any brand guidelines...">{{ old('description') }}</textarea>
            </div>
            <div class="field full">
                <label for="j_ref">Reference attachment <span class="muted">(optional: image or PDF)</span></label>
                <input id="j_ref" type="file" name="reference" accept=".jpg,.jpeg,.png,.webp,.pdf">
            </div>
        </div>
        <div class="actions">
            <button class="btn" type="submit">Post job</button>
            <a class="btn btn-ghost" href="{{ route('marketplace.jobs.index') }}">Cancel</a>
        </div>
    </form>
</div>
@endsection
