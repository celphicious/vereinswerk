<?php

namespace App\Services;

use App\Setting;
use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Verwaltung von Vereinsname, Logo und Favicon (Uploads auf die public-Disk,
 * storage/app/public/branding/…). Die Dateien werden über `storage:link` ausgeliefert.
 *
 * SVG-Dateien werden vor dem Speichern bereinigt (keine Skripte, keine fremden Referenzen).
 */
class BrandingService
{
    public const DIR = 'branding';

    public const MAX_KB = 2048;

    /** Erlaubte Dateiendungen je Upload-Art. */
    public const EXTENSIONS = [
        'logo' => ['svg', 'png', 'jpg', 'jpeg', 'webp'],
        'logo_raster' => ['png', 'jpg', 'jpeg'],
        'favicon' => ['svg', 'png', 'ico'],
    ];

    /** Textfelder speichern (leere Werte entfernen den Eintrag → Fallback). */
    public function saveTexts(array $data): void
    {
        foreach (['club_name', 'club_short_name', 'club_tagline'] as $key) {
            if (array_key_exists($key, $data)) {
                $this->put($key, trim((string) $data[$key]));
            }
        }
        if (array_key_exists('club_logo_tile', $data)) {
            $this->put('club_logo_tile', $data['club_logo_tile'] ? '1' : '0');
        }
    }

    /**
     * Logo speichern (SVG/PNG/JPG/WebP). WebP erhält zusätzlich eine PNG-Version für PDF/E-Mail.
     *
     * @throws InvalidArgumentException bei ungültigen Dateien
     */
    public function storeLogo(UploadedFile $file): string
    {
        $ext = $this->extension($file, 'logo');
        $contents = $this->contentsFor($file, $ext);
        $this->removeFile('club_logo_path');
        $path = $this->write('logo', $ext, $contents);
        $this->put('club_logo_path', $path);

        if ($ext === 'webp') {
            $this->removeFile('club_logo_raster_path');
            if (($png = $this->webpToPng($contents)) !== null) {
                $this->put('club_logo_raster_path', $this->write('logo-raster', 'png', $png));
            }
        } elseif ($ext !== 'svg') {
            // Rasterlogo ersetzt eine ältere PNG-Ersatzdatei
            $this->removeFile('club_logo_raster_path');
        }

        return $path;
    }

    /** PNG/JPG-Version des Logos für PDF-Rechnungen, Etiketten und E-Mails (bei SVG-Logo). */
    public function storeLogoRaster(UploadedFile $file): string
    {
        $ext = $this->extension($file, 'logo_raster');
        $contents = $this->contentsFor($file, $ext);
        $this->removeFile('club_logo_raster_path');
        $path = $this->write('logo-raster', $ext, $contents);
        $this->put('club_logo_raster_path', $path);

        return $path;
    }

    public function storeFavicon(UploadedFile $file): string
    {
        $ext = $this->extension($file, 'favicon');
        $contents = $this->contentsFor($file, $ext);
        $this->removeFile('club_favicon_path');
        $path = $this->write('favicon', $ext, $contents);
        $this->put('club_favicon_path', $path);

        return $path;
    }

    /** @param 'logo'|'favicon' $kind */
    public function remove(string $kind): void
    {
        match ($kind) {
            'logo' => [$this->removeFile('club_logo_path'), $this->removeFile('club_logo_raster_path')],
            'favicon' => $this->removeFile('club_favicon_path'),
            default => throw new InvalidArgumentException('Unbekannte Art: '.$kind),
        };
    }

    // ------------------------------------------------------------------
    // SVG
    // ------------------------------------------------------------------

    /**
     * SVG bereinigen: Skripte, foreignObject, Animationen, Ereignis-Attribute, externe
     * Referenzen und gefährliche Styles werden entfernt.
     *
     * @throws InvalidArgumentException wenn die Datei kein gültiges SVG ist
     */
    public function sanitizeSvg(string $svg): string
    {
        $svg = trim($svg);
        // Entities/DOCTYPE (XXE, Billion-Laughs) sind in Logos nie nötig
        if ($svg === '' || stripos($svg, '<!ENTITY') !== false) {
            throw new InvalidArgumentException('Ungültige SVG-Datei.');
        }
        $svg = preg_replace('/<!DOCTYPE[^>]*>/is', '', $svg) ?? $svg;
        $svg = preg_replace('/^\xEF\xBB\xBF/', '', $svg) ?? $svg;

        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $loaded ? $dom->documentElement : null;
        if (!$root instanceof DOMElement || strtolower($root->localName) !== 'svg') {
            throw new InvalidArgumentException('Die Datei ist kein gültiges SVG.');
        }

        $this->cleanNode($root);

        // Processing Instructions (z. B. xml-stylesheet) und Kommentare auf Dokumentebene entfernen
        foreach (iterator_to_array($dom->childNodes) as $child) {
            if ($child !== $root) {
                $dom->removeChild($child);
            }
        }

        $out = $dom->saveXML($root);
        if ($out === false || $out === '') {
            throw new InvalidArgumentException('Die SVG-Datei konnte nicht verarbeitet werden.');
        }

        return $out;
    }

    private const FORBIDDEN_ELEMENTS = [
        'script', 'foreignobject', 'iframe', 'object', 'embed', 'audio', 'video', 'canvas',
        'set', 'animate', 'animatetransform', 'animatemotion', 'animatecolor', 'handler', 'listener',
    ];

    private function cleanNode(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                $name = strtolower($child->localName);
                if (in_array($name, self::FORBIDDEN_ELEMENTS, true)
                    || ($name === 'style' && $this->unsafeCss($child->textContent))) {
                    $node->removeChild($child);

                    continue;
                }
                $this->cleanAttributes($child);
                $this->cleanNode($child);
            } elseif ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $node->removeChild($child);
            }
        }
        if ($node instanceof DOMElement && $node->parentNode instanceof DOMDocument) {
            $this->cleanAttributes($node);
        }
    }

    private function cleanAttributes(DOMElement $el): void
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->nodeName);
            $local = strtolower($attr->localName ?? $name);
            $value = (string) $attr->value;

            $remove = str_starts_with($local, 'on')
                || ($local === 'href' && !$this->safeReference($value))
                || ($local === 'style' && $this->unsafeCss($value))
                || preg_match('/javascript\s*:|data\s*:\s*text\/html|vbscript\s*:/i', $value) === 1;

            if ($remove) {
                $el->removeAttributeNode($attr);
            }
        }
    }

    /** Erlaubt: lokale Referenzen (#id) und eingebettete Rasterbilder. */
    private function safeReference(string $value): bool
    {
        $value = trim($value);

        return str_starts_with($value, '#')
            || preg_match('#^data:image/(png|jpe?g|gif|webp);base64,[A-Za-z0-9+/=\s]+$#i', $value) === 1;
    }

    private function unsafeCss(string $css): bool
    {
        if (preg_match('/@import|expression\s*\(|behavior\s*:|-moz-binding|javascript\s*:/i', $css)) {
            return true;
        }
        // url() nur auf lokale Referenzen (#id) und data:image
        if (preg_match_all('/url\(\s*([\'"]?)(.*?)\1\s*\)/is', $css, $m)) {
            foreach ($m[2] as $u) {
                if (!$this->safeReference($u)) {
                    return true;
                }
            }
        }

        return false;
    }

    // ------------------------------------------------------------------
    // Hilfsfunktionen
    // ------------------------------------------------------------------

    private function extension(UploadedFile $file, string $kind): string
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, self::EXTENSIONS[$kind], true)) {
            throw new InvalidArgumentException('Dateityp nicht erlaubt (erlaubt: '.implode(', ', self::EXTENSIONS[$kind]).').');
        }
        if ($file->getSize() > self::MAX_KB * 1024) {
            throw new InvalidArgumentException('Die Datei ist größer als 2 MB.');
        }

        return $ext === 'jpeg' ? 'jpg' : $ext;
    }

    /** Dateiinhalt prüfen (SVG bereinigen, Rasterbilder per getimagesize validieren). */
    private function contentsFor(UploadedFile $file, string $ext): string
    {
        $raw = (string) file_get_contents($file->getRealPath());

        if ($ext === 'svg') {
            return $this->sanitizeSvg($raw);
        }
        if ($ext === 'ico') {
            if (!str_starts_with($raw, "\x00\x00\x01\x00")) {
                throw new InvalidArgumentException('Die Datei ist kein gültiges Icon.');
            }

            return $raw;
        }

        $info = @getimagesizefromstring($raw);
        $allowed = match ($ext) {
            'png' => [IMAGETYPE_PNG],
            'jpg' => [IMAGETYPE_JPEG],
            'webp' => [IMAGETYPE_WEBP],
            default => [],
        };
        if ($info === false || !in_array($info[2], $allowed, true)) {
            throw new InvalidArgumentException('Die Datei ist kein gültiges Bild ('.strtoupper($ext).').');
        }

        return $raw;
    }

    private function write(string $prefix, string $ext, string $contents): string
    {
        $path = self::DIR.'/'.$prefix.'-'.Str::lower(Str::random(10)).'.'.$ext;
        Storage::disk('public')->put($path, $contents);

        return $path;
    }

    private function removeFile(string $settingKey): void
    {
        $rel = Setting::value($settingKey);
        if ($rel !== null && str_starts_with($rel, self::DIR.'/') && !str_contains($rel, '..')) {
            Storage::disk('public')->delete($rel);
        }
        Setting::where('attribut', $settingKey)->delete();
    }

    private function webpToPng(string $webp): ?string
    {
        if (!function_exists('imagecreatefromstring')) {
            return null;
        }
        $img = @imagecreatefromstring($webp);
        if ($img === false) {
            return null;
        }
        imagealphablending($img, false);
        imagesavealpha($img, true);
        ob_start();
        imagepng($img);
        $png = (string) ob_get_clean();
        imagedestroy($img);

        return $png !== '' ? $png : null;
    }

    private function put(string $key, string $value): void
    {
        if ($value === '' && in_array($key, ['club_short_name', 'club_tagline'], true)) {
            Setting::where('attribut', $key)->delete();

            return;
        }
        $row = Setting::where('attribut', $key)->first() ?? new Setting();
        $row->attribut = $key;
        $row->wert = $value;
        $row->save();
    }
}
