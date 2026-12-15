<?php

namespace App\Services;

class UnlayerDesignHelper
{
    private static function accent(): string
    {
        return app(ThemeService::class)->mailColors()['deep'];
    }

    /**
     * @return array<string, mixed>
     */
    public static function textDesign(string $text): array
    {
        return self::fromParagraphs([$text]);
    }

    /**
     * Legacy Block-Builder → Unlayer-Design.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<string, mixed>
     */
    public static function fromBlocks(array $blocks): array
    {
        $paragraphs = [];
        foreach ($blocks as $block) {
            $type = (string) ($block['type'] ?? 'text');
            if ($type === 'spacer') {
                $paragraphs[] = '';
                continue;
            }
            $text = trim((string) ($block['text'] ?? ''));
            if ($text !== '') {
                $paragraphs[] = nl2br(e($text), false);
            }
        }

        return self::fromParagraphs($paragraphs ?: ['']);
    }

    /**
     * HTML (auch vollständige E-Mail-Dokumente) → Unlayer-Design mit lesbarem Text.
     *
     * @return array<string, mixed>
     */
    public static function fromHtml(string $html): array
    {
        $html = trim($html);
        if ($html === '') {
            return self::textDesign('');
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $wrapped = '<?xml encoding="UTF-8"><div id="vw-root">'.$html.'</div>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        foreach (['script', 'style', 'head', 'title', 'meta', 'link'] as $tag) {
            $nodes = $dom->getElementsByTagName($tag);
            for ($i = $nodes->length - 1; $i >= 0; $i--) {
                $node = $nodes->item($i);
                $node?->parentNode?->removeChild($node);
            }
        }

        $root = $dom->getElementById('vw-root') ?: $dom->documentElement;
        $body = $dom->getElementsByTagName('body')->item(0);
        $source = $body ?: $root;
        $plain = trim(preg_replace("/[ \t]+/u", ' ', preg_replace("/\n{3,}/u", "\n\n", $source?->textContent ?? '')) ?? '');

        if ($plain === '') {
            return self::textDesign('');
        }

        $parts = preg_split("/\n{2,}|\r\n{2,}/u", $plain) ?: [$plain];
        $paragraphs = array_values(array_filter(array_map(
            fn ($part) => nl2br(e(trim($part)), false),
            $parts
        )));

        return self::fromParagraphs($paragraphs ?: [e($plain)]);
    }

    /**
     * @param  array<int, string>  $paragraphs
     * @return array<string, mixed>
     */
    public static function fromParagraphs(array $paragraphs): array
    {
        $rows = [];
        foreach ($paragraphs as $paragraph) {
            $rows[] = $paragraph === ''
                ? self::spacerRow()
                : self::textRow($paragraph);
        }

        return self::design($rows);
    }

    /**
     * @param  array<int, string>  $paragraphs
     * @return array<string, mixed>
     */
    public static function headingAndParagraphs(string $heading, array $paragraphs): array
    {
        $rows = [self::headingRow($heading, 'h1')];
        foreach ($paragraphs as $paragraph) {
            $rows[] = self::textRow($paragraph);
        }

        return self::design($rows);
    }

    /**
     * @return array<int, array{name: string, category: string, subject: string, design: array<string, mixed>}>
     */
    public static function exampleTemplates(): array
    {
        return [
            [
                'name' => 'Willkommen',
                'category' => 'mitglied',
                'subject' => 'Willkommen im Verein',
                'design' => self::design([
                    self::headingRow('Willkommen im Verein', 'h1'),
                    self::textRow('Sehr geehrte/r {{anrede}} {{nachname}},'),
                    self::textRow('herzlich willkommen in unserem Verein. Wir freuen uns, {{firma}} bei uns begrüßen zu dürfen.'),
                    self::textRow('Als Mitglied profitieren Sie von Veranstaltungen, Gruppenangeboten und dem Austausch mit anderen Mitgliedern.'),
                    self::buttonRow('Mehr über unseren Verein', 'https://www.example.org/'),
                    self::signOffRow(),
                ]),
            ],
            [
                'name' => 'Jahresbeiträge',
                'category' => 'rechnung',
                'subject' => 'Ihre Beitragsrechnung {{jahr}}',
                'design' => self::design([
                    self::headingRow('Beitragsrechnung {{jahr}}', 'h2'),
                    self::textRow('Sehr geehrte/r {{anrede}} {{nachname}},'),
                    self::textRow('anbei erhalten Sie die Beitragsrechnung für <strong>{{firma}}</strong> für das Jahr <strong>{{jahr}}</strong>.'),
                    self::textRow('Bitte überweisen Sie den Betrag unter Angabe der Rechnungsnummer. Bei Fragen erreichen Sie uns unter kontakt@example.org.'),
                    self::textRow('<em>Hinweis: Die PDF-Rechnung ist dieser E-Mail als Anhang beigefügt.</em>'),
                    self::signOffRow(),
                ]),
            ],
            [
                'name' => 'Newsletter',
                'category' => 'newsletter',
                'subject' => 'Newsletter {{jahr}}',
                'design' => self::design([
                    self::headingRow('Vereins-Newsletter', 'h1'),
                    self::textRow('Sehr geehrte/r {{anrede}} {{nachname}},'),
                    self::textRow('hier die aktuellen Neuigkeiten aus unserem Verein – kompakt zusammengefasst.'),
                    self::dividerRow(),
                    self::headingRow('Aus dem Verein', 'h3'),
                    self::textRow('Neues aus den Gruppen, Projekte und Einblicke – wir halten Sie auf dem Laufenden.'),
                    self::headingRow('Termine & Formate', 'h3'),
                    self::textRow('Vereinsabende, Workshops und Mitgliedertreffen: Die nächsten Termine finden Sie auf unserer Website.'),
                    self::buttonRow('Termine ansehen', 'https://www.example.org/'),
                    self::signOffRow(),
                ]),
            ],
            [
                'name' => 'Event-Einladung',
                'category' => 'newsletter',
                'subject' => 'Einladung | Veranstaltung',
                'design' => self::design([
                    self::headingRow('Einladung zur Veranstaltung', 'h1'),
                    self::textRow('Sehr geehrte/r {{anrede}} {{nachname}},'),
                    self::textRow('wir laden Sie herzlich zu unserer nächsten Veranstaltung ein.'),
                    self::dividerRow(),
                    self::headingRow('Thema des Tages', 'h3'),
                    self::textRow('<strong>„[Thema der Veranstaltung]“</strong>'),
                    self::textRow('Kurze Beschreibung: Worum geht es, wer spricht und was nehmen die Teilnehmenden mit? Mit Raum für Austausch und Fragen.'),
                    self::textRow(
                        '<strong>Wann:</strong> Datum und Uhrzeit ergänzen<br>'.
                        '<strong>Wo:</strong> Gastgeber & Adresse ergänzen<br>'.
                        '<strong>Anmeldung:</strong> Bitte bis [Frist] formlos per Antwort-Mail'
                    ),
                    self::buttonRow('Jetzt anmelden', 'mailto:kontakt@example.org?subject=Anmeldung%20Veranstaltung'),
                    self::signOffRow(),
                ]),
            ],
            [
                'name' => 'Zahlungserinnerung (Vorlage)',
                'category' => 'mahnung',
                'subject' => 'Erinnerung: offene Beitragsrechnung',
                'design' => self::design([
                    self::headingRow('Freundliche Zahlungserinnerung', 'h2'),
                    self::textRow('Sehr geehrte/r {{anrede}} {{nachname}},'),
                    self::textRow('bei der Durchsicht unserer Unterlagen ist uns aufgefallen, dass die Beitragsrechnung für <strong>{{firma}}</strong> noch offen ist.'),
                    self::textRow('Falls die Zahlung bereits veranlasst wurde, betrachten Sie diese Nachricht bitte als gegenstandslos. Andernfalls bitten wir um zeitnahe Überweisung unter Angabe der Rechnungsnummer.'),
                    self::textRow('Für Rückfragen stehen wir Ihnen gerne zur Verfügung.'),
                    self::signOffRow(),
                ]),
            ],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private static function design(array $rows): array
    {
        return [
            'counters' => ['u_row' => count($rows), 'u_column' => count($rows), 'u_content_text' => count($rows)],
            'body' => [
                'rows' => $rows,
                'values' => [
                    'backgroundColor' => '#ffffff',
                    'contentWidth' => '600px',
                    'fontFamily' => [
                        'label' => 'Helvetica',
                        'value' => 'helvetica,sans-serif',
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function textRow(string $html): array
    {
        return [
            'cells' => [1],
            'columns' => [[
                'contents' => [[
                    'type' => 'text',
                    'values' => [
                        'text' => '<p style="font-size:14px; line-height:1.55; color:#37302d; margin:0;">'.$html.'</p>',
                        'containerPadding' => '8px 0px',
                    ],
                ]],
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function headingRow(string $text, string $level = 'h2'): array
    {
        $sizes = ['h1' => '26px', 'h2' => '20px', 'h3' => '17px'];
        $size = $sizes[$level] ?? '20px';

        return [
            'cells' => [1],
            'columns' => [[
                'contents' => [[
                    'type' => 'heading',
                    'values' => [
                        'text' => $text,
                        'headingType' => $level,
                        'fontSize' => $size,
                        'color' => self::accent(),
                        'containerPadding' => '12px 0px 6px',
                    ],
                ]],
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function buttonRow(string $label, string $url): array
    {
        return [
            'cells' => [1],
            'columns' => [[
                'contents' => [[
                    'type' => 'button',
                    'values' => [
                        'text' => $label,
                        'href' => [
                            'name' => 'web',
                            'values' => [
                                'href' => $url,
                                'target' => '_blank',
                            ],
                        ],
                        'buttonColors' => [
                            'color' => '#ffffff',
                            'backgroundColor' => self::accent(),
                            'hoverColor' => '#ffffff',
                            'hoverBackgroundColor' => app(ThemeService::class)->mailColors()['ink'],
                        ],
                        'borderRadius' => '4px',
                        'containerPadding' => '16px 0px',
                    ],
                ]],
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function dividerRow(): array
    {
        return [
            'cells' => [1],
            'columns' => [[
                'contents' => [[
                    'type' => 'divider',
                    'values' => [
                        'border' => [
                            'borderTopWidth' => '1px',
                            'borderTopStyle' => 'solid',
                            'borderTopColor' => '#e7e7e7',
                        ],
                        'containerPadding' => '12px 0px',
                    ],
                ]],
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function spacerRow(): array
    {
        return [
            'cells' => [1],
            'columns' => [[
                'contents' => [[
                    'type' => 'divider',
                    'values' => [
                        'border' => [
                            'borderTopWidth' => '0px',
                            'borderTopStyle' => 'solid',
                            'borderTopColor' => 'transparent',
                        ],
                        'containerPadding' => '10px',
                    ],
                ]],
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function signOffRow(): array
    {
        return self::textRow(
            'Mit freundlichen Grüßen<br><br>'.
            '<strong>[Vorname Nachname]</strong><br>'.
            '[Funktion, z. B. Geschäftsstelle]<br><br>'.
            '<strong>[Vereinsname]</strong><br>'.
            '[Straße Nr.]<br>[PLZ Ort]<br>'.
            'Tel: [Telefon]<br>'.
            '<a href="https://www.example.org/" target="_blank" rel="noopener">www.example.org</a>'
        );
    }
}
