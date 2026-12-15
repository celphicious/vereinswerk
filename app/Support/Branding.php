<?php

namespace App\Support;

use App\Setting;
use Illuminate\Support\Facades\Storage;

/**
 * Zentrale Stelle für Vereins-Branding (Name, Logo, Rechnungsserie).
 *
 * Alle Werte kommen aus der settings-Tabelle (club_*); es gibt keine hart
 * kodierten Vereinsdaten. Fallbacks sind neutral ("Vereinswerk").
 */
class Branding
{
    public const DEFAULT_CLUB_NAME = 'Mein Verein e.V.';

    public const DEFAULT_LOGO_PNG = 'images/vereinswerk-mark.png';

    public const DEFAULT_LOGO_SVG = 'images/vereinswerk-mark.svg';

    public static function clubName(): string
    {
        return Setting::value('club_name', self::DEFAULT_CLUB_NAME);
    }

    /**
     * Antwortadresse für Vereins-Mails (Settings club_email / club_name) oder null, wenn keine E-Mail hinterlegt ist.
     *
     * @return array{address: string, name: string}|null
     */
    public static function replyTo(): ?array
    {
        $email = Setting::value('club_email');
        if ($email === null || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return ['address' => $email, 'name' => self::clubName()];
    }

    /** Präfix der Rechnungsnummern (Setting invoice_series, Fallback "RE"). */
    public static function invoiceSeries(): string
    {
        return Setting::value('invoice_series', 'RE');
    }

    /** Wurzelverzeichnis der public-Disk (storage/app/public) mit abschließendem Slash. */
    private static function diskRoot(): string
    {
        return rtrim(Storage::disk('public')->path(''), '/').'/';
    }

    public const DEFAULT_TAGLINE = 'Mitglieder & Finanzen';

    /** Kurzname für enge Stellen (Fallback: voller Vereinsname). */
    public static function shortName(): string
    {
        return Setting::value('club_short_name') ?? self::clubName();
    }

    /** Untertitel unter dem Vereinsnamen in der Sidebar. */
    public static function tagline(): string
    {
        $row = Setting::value('club_tagline');

        return $row ?? self::DEFAULT_TAGLINE;
    }

    /** Logo in der Sidebar auf weißer Kachel darstellen (Standard: ja). */
    public static function logoTile(): bool
    {
        return Setting::value('club_logo_tile', '1') !== '0';
    }

    /**
     * Relativen Pfad (Setting) in einen absoluten Dateipfad auflösen: zuerst die public-Disk
     * (storage/app/public), danach – für ältere Installationen – public/.
     */
    public static function resolve(?string $rel): ?string
    {
        if ($rel === null || trim($rel) === '') {
            return null;
        }
        $rel = ltrim(str_replace('..', '', $rel), '/');

        $storage = self::diskRoot().$rel;
        if (is_file($storage)) {
            return $storage;
        }
        $public = public_path($rel);

        return is_file($public) ? $public : null;
    }

    /** Öffentliche URL einer Datei, die per resolve() gefunden wurde (mit Cache-Buster). */
    public static function urlFor(string $absolute): string
    {
        $storageRoot = self::diskRoot();
        if (str_starts_with($absolute, $storageRoot)) {
            $rel = 'storage/'.substr($absolute, strlen($storageRoot));
        } else {
            $rel = ltrim(str_replace(public_path(), '', $absolute), '/');
        }

        return asset($rel).'?v='.(@filemtime($absolute) ?: 1);
    }

    /** Pfad relativ zu public/ (für asset() / Mail-Einbettung). */
    public static function publicRelative(string $absolute): string
    {
        $storageRoot = self::diskRoot();
        if (str_starts_with($absolute, $storageRoot)) {
            return 'storage/'.substr($absolute, strlen($storageRoot));
        }

        return ltrim(str_replace(public_path(), '', $absolute), '/');
    }

    private static function customLogoFile(): ?string
    {
        return self::resolve(Setting::value('club_logo_path'));
    }

    /**
     * Rasterlogo (PNG/JPG) als absoluter Pfad für PDFs, Etiketten und E-Mails:
     * hochgeladenes Rasterlogo, sonst die PNG-Version eines SVG-/WebP-Logos,
     * sonst das mitgelieferte Vereinswerk-Logo.
     */
    public static function logoPath(): string
    {
        $custom = self::customLogoFile();
        if ($custom !== null && preg_match('/\.(png|jpe?g|gif)$/i', $custom)) {
            return $custom;
        }

        $raster = self::resolve(Setting::value('club_logo_raster_path'));
        if ($raster !== null) {
            return $raster;
        }

        return public_path(self::DEFAULT_LOGO_PNG);
    }

    /** Pfad des Rasterlogos relativ zu public/ (für asset()). */
    public static function logoPublicPath(): string
    {
        return self::publicRelative(self::logoPath());
    }

    /** URL für die Web-Oberfläche (hochgeladenes Logo, sonst Vereinswerk-Standard). */
    public static function logoUrl(): string
    {
        $custom = self::customLogoFile();
        if ($custom !== null) {
            return self::urlFor($custom);
        }

        return asset(self::DEFAULT_LOGO_SVG);
    }

    public static function hasCustomLogo(): bool
    {
        return self::customLogoFile() !== null;
    }

    /** Datei des Favicons: eigenes Favicon, sonst das Logo (nur svg/png/ico), sonst null (Standard). */
    private static function faviconFile(): ?string
    {
        $fav = self::resolve(Setting::value('club_favicon_path'));
        if ($fav !== null) {
            return $fav;
        }
        $logo = self::customLogoFile();

        return ($logo !== null && preg_match('/\.(svg|png|ico)$/i', $logo)) ? $logo : null;
    }

    public static function faviconUrl(): string
    {
        $file = self::faviconFile();

        return $file !== null ? self::urlFor($file) : asset('favicon.svg');
    }

    public static function faviconMime(): string
    {
        $file = self::faviconFile();
        $ext = $file !== null ? strtolower(pathinfo($file, PATHINFO_EXTENSION)) : 'svg';

        return match ($ext) {
            'png' => 'image/png',
            'ico' => 'image/x-icon',
            default => 'image/svg+xml',
        };
    }
}
