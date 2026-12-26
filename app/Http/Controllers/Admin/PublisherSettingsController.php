<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PublisherSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublisherSettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.publisher-settings', [
            'settings' => PublisherSetting::current(),
            'licenseOptions' => config('rasa_publishing.license_options'),
            'citationStyleOptions' => config('rasa_publishing.citation_style_options'),
            'exportFormatOptions' => config('rasa_publishing.export_format_options'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $normalized = [];
        foreach (['publisher_website', 'ebook_portal'] as $field) {
            $value = trim((string) $request->input($field, ''));
            $normalized[$field] = $value !== '' && ! preg_match('#^https?://#i', $value)
                ? 'https://'.$value
                : $value;
        }
        $request->merge($normalized);

        $validated = $request->validate([
            'publisher_name' => ['required', 'string', 'max:255'],
            'imprint_name' => ['required', 'string', 'max:255'],
            'publisher_website' => ['required', 'url', 'max:255'],
            'ebook_portal' => ['required', 'url', 'max:255'],
            'publisher_ringgold' => ['nullable', 'regex:/^\d+$/', 'max:32'],
            'publisher_isni' => ['nullable', 'regex:/^\d{4}\s?\d{4}\s?\d{4}\s?\d{3}[\dX]$/i', 'max:23'],
            'country' => ['required', 'string', 'max:100'],
            'doi_prefix' => ['required', 'regex:/^10\.\d{4,9}$/', 'max:32'],
            'default_license' => ['required', Rule::in(config('rasa_publishing.license_options'))],
            'citation_styles' => ['required', 'array', 'min:1'],
            'citation_styles.*' => ['required', Rule::in(config('rasa_publishing.citation_style_options'))],
            'export_formats' => ['required', 'array', 'min:1'],
            'export_formats.*' => ['required', Rule::in(config('rasa_publishing.export_format_options'))],
        ]);

        PublisherSetting::current()->update($validated);

        return back()->with('status', 'Publisher settings saved. New books will use these defaults.');
    }
}
