@extends('layouts.app')
@section('title', __('ui.pages.seo_title'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('ui.pages.seo_title') }}</h1>
        <p class="sub">Generate reach-focused hashtags and SEO text in English or Bangla, then save reusable hashtag templates.</p>
    </div>
    <span class="badge badge-blue">{{ $cost }} credit / generation · <span data-seo-credits>{{ $credits }}</span> left</span>
</div>

<div class="grid grid-main">
    <div class="card" data-seo-generator data-url="{{ route('seo.generate') }}">
        <h2>✨ AI hashtag &amp; SEO generator</h2>
        @if ($activeKit)
            <p class="small muted">Tailoring copy for active brand kit <strong>{{ $activeKit->business_name }}</strong>.</p>
        @endif
        <div class="form-grid">
            <div class="field">
                <label for="seo_topic">Product, campaign or topic</label>
                <input id="seo_topic" type="text" name="topic" placeholder="Eid cotton panjabi collection">
            </div>
            <div class="field">
                <label for="seo_industry">Category / Industry</label>
                <select id="seo_industry" name="industry">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}" @selected(($activeKit?->industry ?? '') === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="seo_platform">Target platform</label>
                <select id="seo_platform" name="platform">
                    <option value="facebook">Facebook Page / Shop</option>
                    <option value="instagram">Instagram</option>
                    <option value="website">Website / Google SEO</option>
                </select>
            </div>
            <div class="field">
                <label for="seo_language">Language</label>
                <select id="seo_language" name="language">
                    <option value="en" @selected(app()->getLocale() === 'en')>English</option>
                    <option value="bn" @selected(app()->getLocale() === 'bn')>বাংলা (Bangla)</option>
                </select>
            </div>
            <div class="field full">
                <label for="seo_keywords">Focus keywords <span class="muted">(optional, comma separated)</span></label>
                <input id="seo_keywords" type="text" name="keywords" placeholder="handloom, Dhaka delivery, Eid gift">
            </div>
        </div>
        <div class="actions">
            <button type="button" class="btn" data-seo-run><x-icon name="sparkles"/> Generate hashtags &amp; SEO</button>
        </div>
        <div class="mt" data-seo-results></div>
    </div>

    <div class="card">
        <h2>Save hashtag template</h2>
        <form method="POST" action="{{ route('seo.templates.store') }}" data-seo-save-form>
            @csrf
            <div class="field">
                <label for="tpl_name">Template name</label>
                <input id="tpl_name" type="text" name="name" value="{{ old('name') }}" required placeholder="Eid Panjabi Tags">
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="tpl_category">Category</label>
                    <input id="tpl_category" type="text" name="category" value="{{ old('category') }}" placeholder="Fashion & Clothing">
                </div>
                <div class="field">
                    <label for="tpl_language">Language</label>
                    <select id="tpl_language" name="language">
                        <option value="en" @selected(old('language', 'en') === 'en')>English</option>
                        <option value="bn" @selected(old('language') === 'bn')>বাংলা (Bangla)</option>
                    </select>
                </div>
            </div>
            <div class="field">
                <label for="tpl_hashtags">Hashtags</label>
                <textarea id="tpl_hashtags" name="hashtags" required placeholder="#EidCollection #OnlineShoppingBD">{{ old('hashtags') }}</textarea>
            </div>
            <div class="field">
                <label for="tpl_seo_title">SEO title <span class="muted">(optional)</span></label>
                <input id="tpl_seo_title" type="text" name="seo_title" value="{{ old('seo_title') }}">
            </div>
            <div class="field">
                <label for="tpl_seo_description">SEO description <span class="muted">(optional)</span></label>
                <textarea id="tpl_seo_description" name="seo_description" style="min-height:70px">{{ old('seo_description') }}</textarea>
            </div>
            <div class="field">
                <label for="tpl_seo_keywords">SEO keywords <span class="muted">(optional)</span></label>
                <input id="tpl_seo_keywords" type="text" name="seo_keywords" value="{{ old('seo_keywords') }}">
            </div>
            <div class="actions">
                <button class="btn" type="submit">Save template</button>
            </div>
        </form>
    </div>
</div>

<div class="card mt">
    <div class="card-head">
        <h2>Saved hashtag templates ({{ $templates->count() }})</h2>
        <form method="GET" action="{{ route('seo.index') }}" class="row">
            <input type="text" name="q" value="{{ $search }}" placeholder="Search templates..." style="width:190px;padding:7px 10px">
            <select name="language" style="width:auto;padding:7px 10px">
                <option value="">All languages</option>
                <option value="en" @selected($lang === 'en')>English</option>
                <option value="bn" @selected($lang === 'bn')>Bangla</option>
            </select>
            <button class="btn btn-secondary btn-sm" type="submit">Filter</button>
        </form>
    </div>

    @forelse ($templates as $tpl)
        <div class="seo-template-card">
            <div class="row between">
                <div>
                    <strong>{{ $tpl->name }}</strong>
                    @if ($tpl->category) <span class="chip">{{ $tpl->category }}</span> @endif
                    <span class="badge {{ $tpl->language === 'bn' ? 'badge-green' : 'badge-blue' }}">{{ $tpl->language === 'bn' ? 'বাংলা' : 'EN' }}</span>
                </div>
                <div class="row">
                    @can('content')
                        <a class="btn btn-sm" href="{{ route('posts.create', ['hashtags' => $tpl->hashtags]) }}">Use in post</a>
                    @endcan
                    <button type="button" class="btn btn-secondary btn-sm" data-copy="{{ $tpl->hashtags }}">Copy hashtags</button>
                    <form method="POST" action="{{ route('seo.templates.destroy', $tpl) }}" class="inline" data-confirm="Delete template &quot;{{ $tpl->name }}&quot;?">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                </div>
            </div>
            <p class="mt" style="margin-bottom:6px;word-break:break-word">{{ $tpl->hashtags }}</p>
            @if ($tpl->seo_title)
                <div class="small"><strong>SEO title:</strong> {{ $tpl->seo_title }}</div>
            @endif
            @if ($tpl->seo_description)
                <div class="small muted">{{ $tpl->seo_description }}</div>
            @endif
            @if ($tpl->seo_keywords)
                <div class="small muted"><strong>Keywords:</strong> {{ $tpl->seo_keywords }}</div>
            @endif

            <details class="mt">
                <summary class="small" style="cursor:pointer;color:var(--brand);font-weight:600">Edit template</summary>
                <form method="POST" action="{{ route('seo.templates.update', $tpl) }}" class="mt">
                    @csrf @method('PUT')
                    <div class="form-grid">
                        <div class="field"><label>Name</label><input type="text" name="name" value="{{ $tpl->name }}" required></div>
                        <div class="field"><label>Category</label><input type="text" name="category" value="{{ $tpl->category }}"></div>
                        <div class="field">
                            <label>Language</label>
                            <select name="language">
                                <option value="en" @selected($tpl->language === 'en')>English</option>
                                <option value="bn" @selected($tpl->language === 'bn')>বাংলা (Bangla)</option>
                            </select>
                        </div>
                        <div class="field"><label>SEO title</label><input type="text" name="seo_title" value="{{ $tpl->seo_title }}"></div>
                        <div class="field full"><label>Hashtags</label><textarea name="hashtags" required>{{ $tpl->hashtags }}</textarea></div>
                        <div class="field full"><label>SEO description</label><textarea name="seo_description" style="min-height:60px">{{ $tpl->seo_description }}</textarea></div>
                        <div class="field full"><label>SEO keywords</label><input type="text" name="seo_keywords" value="{{ $tpl->seo_keywords }}"></div>
                    </div>
                    <div class="actions"><button class="btn btn-sm" type="submit">Update template</button></div>
                </form>
            </details>
        </div>
    @empty
        <div class="empty">
            <h3>No hashtag templates saved yet</h3>
            <p>Generate hashtags above and click "Copy to template form", or write your own set.</p>
        </div>
    @endforelse
</div>
@endsection
