<?php

namespace App\Http\Controllers;

use App\Models\HashtagTemplate;
use App\Models\Shop;
use App\Services\Ai\AiService;
use App\Services\AuditLogger;
use App\Services\CreditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CONTROLLER layer: AI hashtag & SEO generator with saved hashtag templates (Feature 11).
 */
class SeoController extends Controller
{
    public function index(Request $request): View
    {
        $owner = $this->owner($request);
        $lang = in_array($request->query('language'), ['en', 'bn'], true) ? $request->query('language') : null;
        $search = trim((string) $request->query('q', ''));

        $templates = $owner->hashtagTemplates()
            ->with('creator')
            ->when($lang, fn ($q) => $q->where('language', $lang))
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                $w->where('name', 'like', "%{$search}%")
                    ->orWhere('hashtags', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            }))
            ->latest('id')
            ->get();

        $activeKit = $owner->brandKits()->where('is_active', true)->first();

        return view('seo.index', [
            'templates' => $templates,
            'activeKit' => $activeKit,
            'categories' => Shop::CATEGORIES,
            'cost' => config('brandbondhu.credit_costs.seo'),
            'credits' => $owner->ai_credits,
            'lang' => $lang,
            'search' => $search,
        ]);
    }

    /** Generate hashtags and SEO copy using AI credits. */
    public function generate(Request $request, AiService $ai, CreditService $credits): JsonResponse
    {
        $owner = $this->owner($request);

        $data = $request->validate([
            'topic' => ['required', 'string', 'max:200'],
            'keywords' => ['nullable', 'string', 'max:300'],
            'industry' => ['nullable', 'string', 'max:80'],
            'platform' => ['required', Rule::in(['facebook', 'instagram', 'website'])],
            'language' => ['required', Rule::in(['en', 'bn'])],
        ]);

        $kit = $owner->brandKits()->where('is_active', true)->first();
        $data['brand'] = $kit?->business_name ?? $owner->shop?->name ?? $owner->name;
        $data['industry'] = ($data['industry'] ?? null) ?: ($kit?->industry ?? $owner->shop?->category ?? 'Fashion & Clothing');

        $credits->ensure($owner, 'seo');
        $result = $ai->hashtagsAndSeo($data);
        $credits->charge($owner, 'seo', 'Hashtags & SEO for "'.Str::limit($data['topic'], 60).'"');

        AuditLogger::log($owner, 'seo.generated', 'Generated hashtags & SEO copy for "'.Str::limit($data['topic'], 60).'"');

        return response()->json([
            'hashtags' => $result['hashtags'],
            'seo_title' => $result['seo_title'],
            'seo_description' => $result['seo_description'],
            'seo_keywords' => $result['seo_keywords'],
            'credits' => $owner->ai_credits,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $owner = $this->owner($request);
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;

        $template = $owner->hashtagTemplates()->create($data);
        AuditLogger::log($owner, 'seo.template_created', "Saved hashtag template \"{$template->name}\"");

        return redirect()->route('seo.index')->with('success', "Hashtag template \"{$template->name}\" saved.");
    }

    public function update(Request $request, HashtagTemplate $template): RedirectResponse
    {
        $this->ensureWorkspace($request, $template);
        $template->update($this->validated($request));

        AuditLogger::log($this->owner($request), 'seo.template_updated', "Updated hashtag template \"{$template->name}\"");

        return redirect()->route('seo.index')->with('success', "Hashtag template \"{$template->name}\" updated.");
    }

    public function destroy(Request $request, HashtagTemplate $template): RedirectResponse
    {
        $this->ensureWorkspace($request, $template);
        $name = $template->name;
        $template->delete();

        AuditLogger::log($this->owner($request), 'seo.template_deleted', "Deleted hashtag template \"{$name}\"");

        return redirect()->route('seo.index')->with('success', "Hashtag template \"{$name}\" deleted.");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:60'],
            'language' => ['required', Rule::in(['en', 'bn'])],
            'hashtags' => ['required', 'string', 'max:1500'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'seo_description' => ['nullable', 'string', 'max:600'],
            'seo_keywords' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
