<?php

namespace App\Http\Controllers;

use App\Models\BannerTemplate;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CONTROLLER layer: browse preset banners and create/edit/delete custom templates (Feature 12).
 */
class BannerController extends Controller
{
    public function index(Request $request): View
    {
        $owner = $this->owner($request);
        $category = array_key_exists((string) $request->query('category'), BannerTemplate::CATEGORIES)
            ? $request->query('category')
            : null;

        $presets = BannerTemplate::where('is_preset', true)
            ->when($category, fn ($q) => $q->where('category', $category))
            ->orderBy('id')
            ->get();

        $custom = $owner->bannerTemplates()
            ->where('is_preset', false)
            ->when($category, fn ($q) => $q->where('category', $category))
            ->latest('id')
            ->get();

        return view('banners.index', [
            'presets' => $presets,
            'custom' => $custom,
            'category' => $category,
            'categories' => BannerTemplate::CATEGORIES,
        ]);
    }

    public function create(Request $request): View
    {
        $owner = $this->owner($request);
        $activeKit = $owner->brandKits()->where('is_active', true)->first();

        $preset = null;
        if ($presetId = $request->query('preset')) {
            $preset = BannerTemplate::where('id', $presetId)
                ->where(fn ($q) => $q->where('is_preset', true)->orWhere('seller_id', $owner->id))
                ->first();
        }

        $banner = new BannerTemplate([
            'name' => $preset ? $preset->name.' (Copy)' : ($owner->shop?->name ? $owner->shop->name.' Banner' : 'New Promo Banner'),
            'category' => $preset?->category ?? 'facebook_post',
            'width' => $preset?->width ?? 1080,
            'height' => $preset?->height ?? 1080,
            'config' => $preset?->config ?? [
                'headline' => $activeKit?->business_name ?? $owner->shop?->name ?? 'NEW ARRIVAL',
                'subheadline' => $activeKit?->tagline ?? 'Fresh collection with nationwide home delivery',
                'cta' => 'Inbox to Order',
                'badge_text' => 'FEATURED',
                'bg_color' => $activeKit ? $activeKit->color('primary') : '#4F46E5',
                'accent_color' => $activeKit ? $activeKit->color('accent') : '#F59E0B',
                'text_color' => '#FFFFFF',
                'font_family' => $activeKit?->typography['heading'] ?? 'Poppins',
                'layout' => 'centered',
                'bg_image_path' => null,
            ],
        ]);

        return view('banners.create', [
            'banner' => $banner,
            'activeKit' => $activeKit,
            'categories' => BannerTemplate::CATEGORIES,
            'layouts' => BannerTemplate::LAYOUTS,
            'fonts' => BannerTemplate::FONTS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $owner = $this->owner($request);
        $payload = $this->validatedPayload($request);

        $banner = $owner->bannerTemplates()->create($payload + [
            'created_by' => $request->user()->id,
            'is_preset' => false,
        ]);

        AuditLogger::log($owner, 'banner.created', "Created banner template \"{$banner->name}\"");

        return redirect()->route('banners.edit', $banner)->with('success', "Banner \"{$banner->name}\" saved.");
    }

    public function edit(Request $request, BannerTemplate $banner): View
    {
        abort_if($banner->is_preset, 403, 'System presets cannot be modified directly. Clone it to create your own.');
        $this->ensureWorkspace($request, $banner);

        return view('banners.edit', [
            'banner' => $banner,
            'activeKit' => $this->owner($request)->brandKits()->where('is_active', true)->first(),
            'categories' => BannerTemplate::CATEGORIES,
            'layouts' => BannerTemplate::LAYOUTS,
            'fonts' => BannerTemplate::FONTS,
        ]);
    }

    public function update(Request $request, BannerTemplate $banner): RedirectResponse
    {
        abort_if($banner->is_preset, 403, 'System presets cannot be modified directly.');
        $this->ensureWorkspace($request, $banner);

        $banner->update($this->validatedPayload($request, $banner));
        AuditLogger::log($this->owner($request), 'banner.updated', "Updated banner template \"{$banner->name}\"");

        return redirect()->route('banners.edit', $banner)->with('success', 'Banner template updated.');
    }

    public function destroy(Request $request, BannerTemplate $banner): RedirectResponse
    {
        abort_if($banner->is_preset, 403, 'System presets cannot be deleted.');
        $this->ensureWorkspace($request, $banner);

        $name = $banner->name;
        $banner->delete();

        AuditLogger::log($this->owner($request), 'banner.deleted', "Deleted banner template \"{$name}\"");

        return redirect()->route('banners.index')->with('success', "Banner \"{$name}\" deleted.");
    }

    private function validatedPayload(Request $request, ?BannerTemplate $existing = null): array
    {
        $hex = ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::in(array_keys(BannerTemplate::CATEGORIES))],
            'width' => ['nullable', 'integer', 'min:300', 'max:2400'],
            'height' => ['nullable', 'integer', 'min:300', 'max:2400'],
            'headline' => ['required', 'string', 'max:120'],
            'subheadline' => ['nullable', 'string', 'max:200'],
            'cta' => ['nullable', 'string', 'max:60'],
            'badge_text' => ['nullable', 'string', 'max:40'],
            'bg_color' => $hex,
            'accent_color' => $hex,
            'text_color' => $hex,
            'font_family' => ['required', Rule::in(BannerTemplate::FONTS)],
            'layout' => ['required', Rule::in(array_keys(BannerTemplate::LAYOUTS))],
            'bg_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_bg_image' => ['nullable', 'boolean'],
        ]);

        $dims = BannerTemplate::CATEGORIES[$data['category']];
        $bgPath = $existing?->cfg('bg_image_path');

        if ($request->hasFile('bg_image')) {
            $bgPath = $request->file('bg_image')->store('banners', 'uploads');
        } elseif ($request->boolean('remove_bg_image')) {
            $bgPath = null;
        }

        return [
            'name' => $data['name'],
            'category' => $data['category'],
            'width' => (int) ($data['width'] ?: $dims['width']),
            'height' => (int) ($data['height'] ?: $dims['height']),
            'config' => [
                'headline' => $data['headline'],
                'subheadline' => $data['subheadline'] ?? '',
                'cta' => $data['cta'] ?? '',
                'badge_text' => $data['badge_text'] ?? '',
                'bg_color' => strtoupper($data['bg_color']),
                'accent_color' => strtoupper($data['accent_color']),
                'text_color' => strtoupper($data['text_color']),
                'font_family' => $data['font_family'],
                'layout' => $data['layout'],
                'bg_image_path' => $bgPath,
            ],
        ];
    }
}
