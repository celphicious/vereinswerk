<?php

namespace App\Services;

use App\Setting;
use App\Support\Branding;
use Illuminate\Support\Facades\View;
use Symfony\Component\Mime\Email;

class MailLayoutService
{
    public const SETTING_HEADER = 'mail_layout_header';

    public const SETTING_FOOTER = 'mail_layout_footer';

    public function headerHtml(): string
    {
        return $this->setting(self::SETTING_HEADER, $this->defaultHeaderHtml());
    }

    public function footerHtml(): string
    {
        return $this->setting(self::SETTING_FOOTER, $this->defaultFooterHtml());
    }

    public function saveHeader(string $html): void
    {
        $this->put(self::SETTING_HEADER, $html);
    }

    public function saveFooter(string $html): void
    {
        $this->put(self::SETTING_FOOTER, $html);
    }

    public function resetDefaults(): void
    {
        $this->put(self::SETTING_HEADER, $this->defaultHeaderHtml());
        $this->put(self::SETTING_FOOTER, $this->defaultFooterHtml());
    }

    /**
     * Inhalt (Fragment oder Unlayer-Voll-HTML) in die Mail-Shell mit Header/Footer packen.
     */
    public function compose(string $contentHtml): string
    {
        $contentHtml = trim($contentHtml);
        if ($contentHtml !== '' && str_contains($contentHtml, '<!-- vw-mail-shell -->')) {
            return $contentHtml;
        }

        $fragment = $this->toContentFragment($contentHtml);

        return View::make('emails.shell', [
            'headerHtml' => $this->headerHtml(),
            'bodyHtml' => $fragment,
            'footerHtml' => $this->footerHtml(),
        ])->render();
    }

    /**
     * Lokale Bilder (public/images, public/storage – z. B. Logo im Header) als Inline-Anhang (CID) einbetten.
     *
     * Viele Mailprogramme blockieren externe Bilder und die gespeicherte URL kann eine alte
     * APP_URL (localhost, Testserver) enthalten; darum zählt nur der Pfad unterhalb von
     * images/ bzw. storage/.
     */
    public function embedLocalImages(Email $message): void
    {
        $html = $message->getHtmlBody();
        if (!is_string($html) || $html === '') {
            return;
        }

        $embedded = [];
        $html = preg_replace_callback(
            '~(<img\b[^>]*?\bsrc\s*=\s*)(["\'])(?:https?:)?//[^"\']*?/((?:images|storage)/[A-Za-z0-9._/-]+\.(?:png|jpe?g|gif))\2~i',
            function (array $m) use ($message, &$embedded) {
                $rel = $m[3];
                if (str_contains($rel, '..')) {
                    return $m[0];
                }
                $path = public_path($rel);
                // Uploads liegen auf der public-Disk; der storage:link muss dafür nicht existieren
                if (!is_file($path) && str_starts_with($rel, 'storage/')) {
                    $path = \Illuminate\Support\Facades\Storage::disk('public')->path(substr($rel, strlen('storage/')));
                }
                if (!is_file($path)) {
                    return $m[0];
                }
                $cid = md5($rel).'-'.basename($rel);
                if (!isset($embedded[$cid])) {
                    $message->embedFromPath($path, $cid);
                    $embedded[$cid] = true;
                }

                return $m[1].$m[2].'cid:'.$cid.$m[2];
            },
            $html
        );

        if ($embedded !== []) {
            $message->html($html);
        }
    }

    /**
     * Unlayer-Voll-HTML oder Fragment → nur Content-Teil für die Shell.
     */
    public function toContentFragment(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        // Bereits zusammengesetzte Mail nicht erneut wrappen
        if (str_contains($html, '<!-- vw-mail-shell -->')) {
            return $html;
        }

        if (!$this->looksLikeFullDocument($html)) {
            return $html;
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $dom->getElementsByTagName('body')->item(0);
        if (!$body) {
            return $html;
        }

        $inner = '';
        foreach ($body->childNodes as $child) {
            $inner .= $dom->saveHTML($child);
        }

        return trim($inner) !== '' ? $inner : $html;
    }

    public function defaultHeaderHtml(): string
    {
        $src = e(asset(Branding::logoPublicPath()));
        $alt = e(Branding::clubName());
        $website = trim((string) Setting::value('club_website', ''));
        $href = e($website !== '' ? $website : url('/'));
        $ink = e(app(ThemeService::class)->mailColors()['ink']);

        return <<<HTML
<table class="w320" width="600" cellspacing="0" cellpadding="0">
<tbody>
<tr>
<td class="mobile-block mobile-no-padding-bottom mobile-center" style="background:#ffffff; padding:10px 10px 10px 0; width:240px;" valign="top" width="240">
<a style="text-decoration:none;" href="{$href}">
<img src="{$src}" alt="{$alt}" width="64" style="display:block; border:0; outline:none; text-decoration:none; width:64px; max-width:64px; height:auto;" />
</a>
</td>
<td class="mobile-block mobile-center" style="background:#ffffff; padding:10px 15px 10px 10px;" valign="middle"><span style="font-size:18px; font-weight:700; color:{$ink};">{$alt}</span></td>
</tr>
</tbody>
</table>
HTML;
    }

    /**
     * Standard-Footer inkl. Impressum, aufgebaut aus den Vereinsstammdaten (Settings club_*).
     */
    public function defaultFooterHtml(): string
    {
        $v = fn (string $key): string => e(trim((string) Setting::value($key, '')));

        $name = e(Branding::clubName());
        $gericht = $v('club_gericht');
        $board = collect(['club_vorstand1', 'club_vorstand2', 'club_vorstand3', 'club_vorstand4', 'club_vorstand5'])
            ->map($v)->filter()->implode(', ');
        $address = collect([$v('club_address'), $v('club_code')])->filter()->implode(', ');
        $phone = $v('club_phone');
        $email = $v('club_email');
        $website = $v('club_website');

        $primary = e(app(ThemeService::class)->mailColors()['deep']);
        $links = [];
        if ($email !== '') {
            $links[] = '<a style="color:'.$primary.';" href="mailto:'.$email.'">Kontakt</a>';
        }
        if ($website !== '') {
            $links[] = '<a style="color:'.$primary.';" href="'.$website.'">Webseite</a>';
        }
        $linkRow = $links !== [] ? implode('&nbsp;&nbsp;|&nbsp;&nbsp;', $links) : '';

        $lines = ['Anbieter:<br>'.$name.($gericht !== '' ? ' ('.$gericht.')' : '')];
        if ($board !== '') {
            $lines[] = 'Vorstand: '.$board;
        }
        if ($address !== '') {
            $lines[] = 'Anschrift: '.$name.',<br>'.$address;
        }
        $contact = [];
        if ($phone !== '') {
            $contact[] = 'Tel.: '.$phone;
        }
        if ($email !== '') {
            $contact[] = 'eMail: '.$email;
        }
        if ($contact !== []) {
            $lines[] = implode('<br>', $contact);
        }
        $impressum = implode("<br><br>\n", $lines);

        return <<<HTML
<table class="w320" style="height:100%;" border="0" width="600" cellspacing="0" cellpadding="0" bgcolor="#ffffff">
<tbody>
<tr>
<td class="mobile-padding" style="font-size:14px; padding-top:20px; background-color:#ffffff; text-align:left;" align="left" valign="middle">
{$linkRow}
<p style="color:slategray; margin:16px 0 0 0;">IMPRESSUM</p>
<p style="color:slategray; margin:8px 0 0 0; line-height:1.45;">
{$impressum}
</p>
</td>
</tr>
</tbody>
</table>
HTML;
    }

    private function setting(string $key, string $default): string
    {
        $row = Setting::where('attribut', $key)->first();
        if (!$row || trim((string) $row->wert) === '') {
            return $default;
        }

        return (string) $row->wert;
    }

    private function put(string $key, string $value): void
    {
        $row = Setting::where('attribut', $key)->first();
        if (!$row) {
            $row = new Setting();
            $row->attribut = $key;
        }
        $row->wert = $value;
        $row->save();
    }

    private function looksLikeFullDocument(string $html): bool
    {
        $snippet = strtolower(ltrim($html));

        return str_starts_with($snippet, '<!doctype') || str_starts_with($snippet, '<html');
    }
}
