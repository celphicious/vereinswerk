<?php

namespace App\Http\Controllers;

use App\Services\BrandingService;
use App\Services\ThemeService;
use App\Support\Branding;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Erscheinungsbild: Farbschema (ThemeService) und Branding (Name, Logo, Favicon).
 */
class AppearanceController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(ThemeService $themes)
    {
        return view('pages.appearance', [
            'current' => $themes->current(),
            'branding' => [
                'club_name' => Branding::clubName(),
                'club_short_name' => \App\Setting::value('club_short_name', ''),
                'club_tagline' => \App\Setting::value('club_tagline', ''),
                'logo_tile' => Branding::logoTile(),
                'has_logo' => Branding::hasCustomLogo(),
                'has_favicon' => \App\Setting::value('club_favicon_path') !== null,
                'has_raster' => \App\Setting::value('club_logo_raster_path') !== null,
                'logo_url' => Branding::logoUrl(),
                'logo_is_svg' => str_ends_with(strtolower((string) \App\Setting::value('club_logo_path')), '.svg'),
            ],
        ]);
    }

    /** Palette aus Primär-/Akzentfarbe ableiten (für die Live-Vorschau). */
    public function derive(Request $request, ThemeService $themes): JsonResponse
    {
        $data = $request->validate([
            'primary' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'accent' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        $colors = $themes->fromBaseColors($data['primary'], $data['accent'] ?? null);

        return response()->json(['colors' => $colors, 'checks' => $themes->contrastChecks($colors)]);
    }

    public function saveTheme(Request $request, ThemeService $themes): RedirectResponse
    {
        $hex = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $data = $request->validate([
            'preset' => ['required', 'string', 'max:40'],
            'sidebar_style' => ['required', 'in:'.implode(',', array_keys(ThemeService::SIDEBAR_STYLES))],
            'radius' => ['required', 'in:'.implode(',', array_keys(ThemeService::RADII))],
            'primary' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'accent' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'colors' => ['nullable', 'array'],
            'colors.*' => $hex,
        ]);

        try {
            $themes->save($data);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('appearance')->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('appearance')->with('success', 'Farbschema gespeichert.');
    }

    public function resetTheme(ThemeService $themes): RedirectResponse
    {
        $themes->reset();

        return redirect()->route('appearance')->with('success', 'Erscheinungsbild auf „Ozean“ zurückgesetzt.');
    }

    public function saveBranding(Request $request, BrandingService $branding): RedirectResponse
    {
        $request->validate([
            'club_name' => ['required', 'string', 'max:120'],
            'club_short_name' => ['nullable', 'string', 'max:40'],
            'club_tagline' => ['nullable', 'string', 'max:80'],
            'club_logo_tile' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'file', 'max:'.BrandingService::MAX_KB],
            'logo_raster' => ['nullable', 'file', 'max:'.BrandingService::MAX_KB],
            'favicon' => ['nullable', 'file', 'max:'.BrandingService::MAX_KB],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_favicon' => ['nullable', 'boolean'],
        ], [
            'logo.max' => 'Das Logo darf höchstens 2 MB groß sein.',
            'logo_raster.max' => 'Die PNG-Version darf höchstens 2 MB groß sein.',
            'favicon.max' => 'Das Favicon darf höchstens 2 MB groß sein.',
        ]);

        try {
            $branding->saveTexts([
                'club_name' => $request->input('club_name'),
                'club_short_name' => $request->input('club_short_name', ''),
                'club_tagline' => $request->input('club_tagline', ''),
                'club_logo_tile' => $request->boolean('club_logo_tile'),
            ]);

            if ($request->boolean('remove_logo')) {
                $branding->remove('logo');
            }
            if ($request->boolean('remove_favicon')) {
                $branding->remove('favicon');
            }
            if ($request->hasFile('logo')) {
                $branding->storeLogo($request->file('logo'));
            }
            if ($request->hasFile('logo_raster')) {
                $branding->storeLogoRaster($request->file('logo_raster'));
            }
            if ($request->hasFile('favicon')) {
                $branding->storeFavicon($request->file('favicon'));
            }
        } catch (InvalidArgumentException $e) {
            return redirect()->route('appearance', ['tab' => 'branding'])->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('appearance', ['tab' => 'branding'])->with('success', 'Logo & Name gespeichert.');
    }
}
