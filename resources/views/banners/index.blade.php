@extends('layouts.app')
@section('title', __('ui.pages.banners_title'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('ui.pages.banners_title') }}</h1>
        <p class="sub">Pick a ready-made template or design a custom social media banner for your shop.</p>
    </div>
    <a class="btn" href="{{ route('banners.create') }}"><x-icon name="plus"/> New custom banner</a>
</div>

<div class="tabs">
    <a class="tab {{ ! $category ? 'active' : '' }}" href="{{ route('banners.index') }}">All sizes</a>
    @foreach ($categories as $key => $meta)
        <a class="tab {{ $category === $key ? 'active' : '' }}" href="{{ route('banners.index', ['category' => $key]) }}">{{ $meta['label'] }}</a>
    @endforeach
</div>

<div class="card">
    <h2>My custom banners ({{ $custom->count() }})</h2>
    @if ($custom->isEmpty())
        <div class="empty">
            <h3>No custom banners yet</h3>
            <p>Start from any preset below or create one from scratch using your active brand kit.</p>
            <a class="btn" href="{{ route('banners.create') }}">Create custom banner</a>
        </div>
    @else
        <div class="grid grid-3">
            @foreach ($custom as $b)
                <div class="banner-card">
                    <div class="banner-thumb banner-layout-{{ $b->cfg('layout', 'centered') }}"
                         style="background-color:{{ $b->cfg('bg_color', '#4F46E5') }};color:{{ $b->cfg('text_color', '#FFFFFF') }};@if($b->bgImageUrl()) background-image:linear-gradient(rgba(0,0,0,.45),rgba(0,0,0,.45)),url('{{ $b->bgImageUrl() }}');background-size:cover;background-position:center; @endif">
                        @if ($b->cfg('badge_text'))
                            <span class="banner-badge" style="background:{{ $b->cfg('accent_color', '#F59E0B') }};color:#111827">{{ $b->cfg('badge_text') }}</span>
                        @endif
                        <div class="banner-hl">{{ $b->cfg('headline') }}</div>
                        @if ($b->cfg('subheadline')) <div class="banner-sub">{{ $b->cfg('subheadline') }}</div> @endif
                        @if ($b->cfg('cta')) <span class="banner-cta" style="background:{{ $b->cfg('accent_color', '#F59E0B') }};color:#111827">{{ $b->cfg('cta') }}</span> @endif
                    </div>
                    <div class="banner-meta">
                        <div>
                            <strong>{{ $b->name }}</strong>
                            <div class="small muted">{{ $b->categoryLabel() }} · {{ $b->width }}×{{ $b->height }}</div>
                        </div>
                        <div class="row mt">
                            <a class="btn btn-secondary btn-sm" href="{{ route('banners.edit', $b) }}">Edit</a>
                            <form method="POST" action="{{ route('banners.destroy', $b) }}" class="inline" data-confirm="Delete banner &quot;{{ $b->name }}&quot;?">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<div class="card mt">
    <h2>Browse preset templates ({{ $presets->count() }})</h2>
    <div class="grid grid-3">
        @foreach ($presets as $p)
            <div class="banner-card">
                <div class="banner-thumb banner-layout-{{ $p->cfg('layout', 'centered') }}"
                     style="background-color:{{ $p->cfg('bg_color', '#4F46E5') }};color:{{ $p->cfg('text_color', '#FFFFFF') }};">
                    @if ($p->cfg('badge_text'))
                        <span class="banner-badge" style="background:{{ $p->cfg('accent_color', '#F59E0B') }};color:#111827">{{ $p->cfg('badge_text') }}</span>
                    @endif
                    <div class="banner-hl">{{ $p->cfg('headline') }}</div>
                    @if ($p->cfg('subheadline')) <div class="banner-sub">{{ $p->cfg('subheadline') }}</div> @endif
                    @if ($p->cfg('cta')) <span class="banner-cta" style="background:{{ $p->cfg('accent_color', '#F59E0B') }};color:#111827">{{ $p->cfg('cta') }}</span> @endif
                </div>
                <div class="banner-meta">
                    <div>
                        <strong>{{ $p->name }}</strong>
                        <div class="small muted">{{ $p->categoryLabel() }} · {{ $p->width }}×{{ $p->height }}</div>
                    </div>
                    <div class="row mt">
                        <a class="btn btn-sm" href="{{ route('banners.create', ['preset' => $p->id]) }}">Use template</a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
