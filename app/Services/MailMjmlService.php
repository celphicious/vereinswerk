<?php

namespace App\Services;

use Spatie\Mjml\Mjml;

class MailMjmlService
{
    public function __construct()
    {
        $mjmlBin = base_path('node_modules/.bin/mjml');
        if (file_exists($mjmlBin)) {
            putenv('MJML_NODE_PATH='.dirname(dirname($mjmlBin)));
        }
    }

    public function finalizeHtml(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        if ($this->isFullHtmlDocument($html)) {
            return $html;
        }

        return $this->compile($this->wrapFragment($html));
    }

    public function compile(string $mjml): string
    {
        return Mjml::new()->minify()->convert($mjml)->html();
    }

    private function isFullHtmlDocument(string $html): bool
    {
        $snippet = strtolower(ltrim($html));

        return str_starts_with($snippet, '<!doctype') || str_starts_with($snippet, '<html');
    }

    private function wrapFragment(string $html): string
    {
        return '<mjml><mj-body><mj-section><mj-column><mj-raw>'.$html.'</mj-raw></mj-column></mj-section></mj-body></mjml>';
    }
}
