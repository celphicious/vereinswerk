<?php

namespace App\Services;

class MailBlockRenderer
{
    /** Markenfarbe (Dunkelton des Themes) für Überschriften, Buttons und Kopfzeile. */
    private function brand(): string
    {
        return app(ThemeService::class)->mailColors()['ink'];
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     */
    public function render(array $blocks): string
    {
        $content = '';
        foreach ($blocks as $block) {
            if (!is_array($block) || empty($block['type'])) {
                continue;
            }
            $content .= $this->renderBlock($block);
        }

        return $this->wrap($content);
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function renderBlock(array $block): string
    {
        return match ($block['type']) {
            'heading' => $this->renderHeading($block),
            'text' => $this->renderText($block),
            'image' => $this->renderImage($block),
            'button' => $this->renderButton($block),
            'divider' => $this->renderDivider(),
            'spacer' => $this->renderSpacer($block),
            default => '',
        };
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function renderHeading(array $block): string
    {
        $text = $this->escape((string) ($block['text'] ?? ''));
        if ($text === '') {
            return '';
        }

        $level = (int) ($block['level'] ?? 2);
        $size = $level <= 1 ? '22px' : '18px';

        return '<h'.$level.' style="margin:0 0 16px;font-family:Arial,Helvetica,sans-serif;font-size:'.$size.';font-weight:700;line-height:1.3;color:'.$this->brand().';">'
            .$text
            .'</h'.$level.'>';
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function renderText(array $block): string
    {
        $text = trim((string) ($block['text'] ?? ''));
        if ($text === '') {
            return '';
        }

        $paragraphs = preg_split("/\r\n|\r|\n/", $text) ?: [];
        $html = '';
        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }
            $html .= '<p style="margin:0 0 14px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.6;color:#333333;">'
                .$this->escape($paragraph)
                .'</p>';
        }

        return $html;
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function renderImage(array $block): string
    {
        $url = trim((string) ($block['url'] ?? ''));
        if ($url === '') {
            return '';
        }

        $alt = $this->escape((string) ($block['alt'] ?? ''));
        $safeUrl = $this->escape($url);

        return '<p style="margin:0 0 16px;text-align:center;">'
            .'<img src="'.$safeUrl.'" alt="'.$alt.'" style="display:block;max-width:100%;height:auto;margin:0 auto;border:0;">'
            .'</p>';
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function renderButton(array $block): string
    {
        $label = trim((string) ($block['text'] ?? ''));
        $url = trim((string) ($block['url'] ?? ''));
        if ($label === '' || $url === '') {
            return '';
        }

        $safeLabel = $this->escape($label);
        $safeUrl = $this->escape($url);

        return '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 20px;">'
            .'<tr><td align="left">'
            .'<a href="'.$safeUrl.'" style="display:inline-block;padding:12px 24px;background:'.$this->brand().';color:#ffffff;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:600;text-decoration:none;border-radius:6px;">'
            .$safeLabel
            .'</a></td></tr></table>';
    }

    private function renderDivider(): string
    {
        return '<hr style="border:none;border-top:1px solid #e2e8f0;margin:20px 0;">';
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function renderSpacer(array $block): string
    {
        $height = match ($block['height'] ?? 'md') {
            'sm' => '12px',
            'lg' => '36px',
            default => '24px',
        };

        return '<div style="height:'.$height.';line-height:'.$height.';font-size:1px;">&nbsp;</div>';
    }

    private function wrap(string $content): string
    {
        $year = date('Y');
        $club = $this->escape(\App\Support\Branding::clubName());

        return '<!DOCTYPE html>'
            .'<html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">'
            .'<title>'.$club.'</title></head>'
            .'<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;">'
            .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f1f5f9;">'
            .'<tr><td align="center" style="padding:24px 12px;">'
            .'<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:10px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.08);">'
            .'<tr><td style="background:'.$this->brand().';padding:20px 24px;text-align:center;">'
            .'<span style="color:#ffffff;font-size:18px;font-weight:700;letter-spacing:0.02em;">'.$club.'</span>'
            .'</td></tr>'
            .'<tr><td style="padding:32px 28px;">'
            .$content
            .'</td></tr>'
            .'<tr><td style="background:#f8fafc;padding:16px 24px;text-align:center;border-top:1px solid #e2e8f0;">'
            .'<p style="margin:0;font-size:12px;line-height:1.5;color:#64748b;">'
            .$club.' · © '.$year
            .'</p></td></tr>'
            .'</table></td></tr></table>'
            .'</body></html>';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
