@php
    $cfg = $banner->config ?? [];
@endphp
<div class="grid grid-main" data-banner-editor>
    <div class="card">
        <h2>Banner settings</h2>
        @if ($activeKit)
            <div class="row between mb" style="background:var(--brand-soft);padding:10px 12px;border-radius:10px">
                <span class="small">Apply colours from active kit <strong>{{ $activeKit->name }}</strong></span>
                <button type="button" class="btn btn-secondary btn-sm"
                    data-apply-brand-kit
                    data-bg="{{ $activeKit->color('primary') }}"
                    data-accent="{{ $activeKit->color('accent') }}"
                    data-text="#FFFFFF"
                    data-headline="{{ $activeKit->business_name }}"
                    data-subheadline="{{ $activeKit->tagline }}">
                    Apply brand kit
                </button>
            </div>
        @endif

        <div class="form-grid">
            <div class="field">
                <label for="b_name">Template name</label>
                <input id="b_name" type="text" name="name" value="{{ old('name', $banner->name) }}" required>
            </div>
            <div class="field">
                <label for="b_category">Size preset</label>
                <select id="b_category" name="category" data-banner-category>
                    @foreach ($categories as $key => $meta)
                        <option value="{{ $key }}" data-w="{{ $meta['width'] }}" data-h="{{ $meta['height'] }}" @selected(old('category', $banner->category) === $key)>
                            {{ $meta['label'] }} ({{ $meta['width'] }}×{{ $meta['height'] }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="b_width">Width (px)</label>
                <input id="b_width" type="number" name="width" min="300" max="2400" value="{{ old('width', $banner->width) }}" data-be="width">
            </div>
            <div class="field">
                <label for="b_height">Height (px)</label>
                <input id="b_height" type="number" name="height" min="300" max="2400" value="{{ old('height', $banner->height) }}" data-be="height">
            </div>
            <div class="field full">
                <label for="b_headline">Headline</label>
                <input id="b_headline" type="text" name="headline" value="{{ old('headline', $cfg['headline'] ?? '') }}" required data-be="headline">
            </div>
            <div class="field full">
                <label for="b_subheadline">Subheadline</label>
                <input id="b_subheadline" type="text" name="subheadline" value="{{ old('subheadline', $cfg['subheadline'] ?? '') }}" data-be="subheadline">
            </div>
            <div class="field">
                <label for="b_badge">Top badge <span class="muted">(optional)</span></label>
                <input id="b_badge" type="text" name="badge_text" value="{{ old('badge_text', $cfg['badge_text'] ?? '') }}" placeholder="LIMITED OFFER" data-be="badge">
            </div>
            <div class="field">
                <label for="b_cta">Call-to-action button</label>
                <input id="b_cta" type="text" name="cta" value="{{ old('cta', $cfg['cta'] ?? '') }}" placeholder="Inbox to Order" data-be="cta">
            </div>
            <div class="field">
                <label for="b_layout">Layout style</label>
                <select id="b_layout" name="layout" data-be="layout">
                    @foreach ($layouts as $key => $label)
                        <option value="{{ $key }}" @selected(old('layout', $cfg['layout'] ?? 'centered') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="b_font">Font family</label>
                <select id="b_font" name="font_family" data-be="font">
                    @foreach ($fonts as $font)
                        <option value="{{ $font }}" @selected(old('font_family', $cfg['font_family'] ?? 'Poppins') === $font)>{{ $font }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-3 mt">
            <div class="field">
                <label for="b_bg_color">Background</label>
                <input id="b_bg_color" type="color" name="bg_color" value="{{ old('bg_color', $cfg['bg_color'] ?? '#4F46E5') }}" data-be="bg_color">
            </div>
            <div class="field">
                <label for="b_accent_color">Accent</label>
                <input id="b_accent_color" type="color" name="accent_color" value="{{ old('accent_color', $cfg['accent_color'] ?? '#F59E0B') }}" data-be="accent_color">
            </div>
            <div class="field">
                <label for="b_text_color">Text</label>
                <input id="b_text_color" type="color" name="text_color" value="{{ old('text_color', $cfg['text_color'] ?? '#FFFFFF') }}" data-be="text_color">
            </div>
        </div>

        <div class="field mt">
            <label for="b_bg_image">Background photo <span class="muted">(optional)</span></label>
            <input id="b_bg_image" type="file" name="bg_image" accept="image/png,image/jpeg,image/webp">
            @if ($banner->bgImageUrl())
                <label class="check"><input type="checkbox" name="remove_bg_image" value="1"> Remove current background image</label>
            @endif
        </div>

        <div class="actions">
            <button class="btn" type="submit">{{ $banner->exists ? 'Save banner changes' : 'Save custom banner' }}</button>
            <button type="button" class="btn btn-secondary" data-banner-download><x-icon name="download"/> Download PNG</button>
            <a class="btn btn-ghost" href="{{ route('banners.index') }}">Back</a>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2>Live preview</h2>
            <span class="badge" data-preview-dims>{{ $banner->width }}×{{ $banner->height }}</span>
        </div>
        <div class="banner-stage">
            <div class="banner-preview banner-layout-{{ old('layout', $cfg['layout'] ?? 'centered') }}"
                 data-banner-preview
                 data-bg-url="{{ $banner->bgImageUrl() ?? '' }}"
                 style="background-color:{{ old('bg_color', $cfg['bg_color'] ?? '#4F46E5') }};color:{{ old('text_color', $cfg['text_color'] ?? '#FFFFFF') }};font-family:'{{ old('font_family', $cfg['font_family'] ?? 'Poppins') }}',system-ui,sans-serif;@if($banner->bgImageUrl()) background-image:linear-gradient(rgba(0,0,0,.45),rgba(0,0,0,.45)),url('{{ $banner->bgImageUrl() }}');background-size:cover;background-position:center; @endif">
                <span class="banner-badge" data-pv-badge style="background:{{ old('accent_color', $cfg['accent_color'] ?? '#F59E0B') }};color:#111827">{{ old('badge_text', $cfg['badge_text'] ?? '') }}</span>
                <div class="banner-hl" data-pv-headline>{{ old('headline', $cfg['headline'] ?? '') }}</div>
                <div class="banner-sub" data-pv-subheadline>{{ old('subheadline', $cfg['subheadline'] ?? '') }}</div>
                <span class="banner-cta" data-pv-cta style="background:{{ old('accent_color', $cfg['accent_color'] ?? '#F59E0B') }};color:#111827">{{ old('cta', $cfg['cta'] ?? '') }}</span>
            </div>
        </div>
        <p class="help mt">Edits update immediately. Click <strong>Download PNG</strong> to export ready for Facebook or Instagram.</p>
    </div>
</div>
