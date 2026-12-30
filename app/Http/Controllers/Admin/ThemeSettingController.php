<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ThemeSettingController extends Controller
{
    /**
     * Daftar tema yang tersedia.
     *
     * @var list<string>
     */
    private const THEMES = ['glass', 'copper', 'neural', 'topic', 'ceria'];

    public function edit(): View
    {
        return view('admin.settings.theme');
    }

    public function reactEdit(): View
    {
        return view('react.admin-theme', [
            'reactAdminThemeProps' => [
                'csrfToken' => csrf_token(),
                'currentTheme' => old('theme', session('theme', 'ceria')),
                'statusMessage' => session('status'),
                'updateUrl' => route('admin.settings.theme.update'),
                'themes' => [
                    ['value' => 'glass', 'label' => 'Glass', 'description' => 'Panel transparan, warna hijau zamrud. Untuk suasana terang.', 'preview' => 'theme-preview-glass'],
                    ['value' => 'copper', 'label' => 'Tembaga', 'description' => 'Panel gelap, aksen tembaga, sudut organik.', 'preview' => 'theme-preview-copper'],
                    ['value' => 'neural', 'label' => 'Neural Glass', 'description' => 'Efek kaca neon ungu—biru terinspirasi TemplateMo Neural Glass.', 'preview' => 'theme-preview-neural'],
                    ['value' => 'topic', 'label' => 'Topic Listing', 'description' => 'Nuansa profesional biru—mint terinspirasi TemplateMo Topic Listing.', 'preview' => 'theme-preview-topic'],
                    ['value' => 'ceria', 'label' => 'Ceria', 'description' => 'Tema ramah anak & tampilan bawaan Inlinesia: lemon, coral, dan grape. Berlaku di publik dan panel admin.', 'preview' => 'theme-preview-ceria'],
                ],
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'theme' => ['required', 'string', Rule::in(self::THEMES)],
        ]);

        return back()
            ->with('status', 'Tema '.$validated['theme'].' tersimpan. Pilihan berlaku di peramban ini.')
            ->with('theme', $validated['theme']);
    }
}
