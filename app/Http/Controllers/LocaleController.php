<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CONTROLLER layer: switches and persists English / Bangla UI language (Feature 19).
 */
class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $locale = $request->validate([
            'locale' => ['required', Rule::in(['en', 'bn'])],
        ])['locale'];

        $request->session()->put('locale', $locale);

        if ($user = $request->user()) {
            $user->forceFill(['locale' => $locale])->save();
        }

        return back()->with('success', $locale === 'bn' ? 'ভাষা বাংলায় পরিবর্তন করা হয়েছে।' : 'Language switched to English.');
    }
}
