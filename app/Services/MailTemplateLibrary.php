<?php

namespace App\Services;

/**
 * Gestaltete Standardvorlagen für den Mailversand.
 *
 * Jede Vorlage wird aus Bausteinen zusammengesetzt. Ein Baustein liefert gleichzeitig
 * die Unlayer-Zeile (für den Editor und den Versand über "Mail schreiben") und ein
 * tabellenbasiertes HTML-Fragment (für den direkten Versand ohne Editor, z. B. die
 * Lifecycle-Mails Willkommen/Austritt). Header (Logo) und Footer (Impressum) kommen
 * beim Versand aus den Mail-Layout-Einstellungen, siehe MailLayoutService.
 *
 * Inhalte in eckigen Klammern [ … ] sind Stellen, die vor dem Versand ausgefüllt werden.
 */
class MailTemplateLibrary
{
    /** Themefarbe (ink, deep, bright, mist, line, …) als Hex – E-Mails brauchen feste Werte. */
    private static function c(string $token): string
    {
        return app(ThemeService::class)->mailColors()[$token];
    }

    private static function tint(): string
    {
        return app(ThemeService::class)->tint(self::c('soft'), 0.28);
    }

    private const TEXT = '#37302d';

    private const MUTED = '#6b7280';

    private const WARN_BG = '#fff7e8';

    private const WARN_LINE = '#e8a33d';

    private const FONT = 'Helvetica, Arial, sans-serif';

    /** Platzhalter-Adresse (Beispieldomain) – in den Vorlagen durch die eigene Vereinsadresse ersetzen. */
    private const OFFICE = 'kontakt@example.org';

    /**
     * Frühere Beispielvorlagen, die beim Installieren durch die neue Vorlage ersetzt werden.
     *
     * @var array<string, string> alter Name => neuer Name
     */
    public const REPLACES = [
        'Jahresbeiträge' => 'Beitragsrechnung',
        'Zahlungserinnerung (Vorlage)' => 'Zahlungserinnerung Mitgliedsbeitrag',
        'Event-Einladung' => 'Einladung Präsenzveranstaltung',
    ];

    /**
     * @return array<int, array{name: string, category: string, subject: string, design: array<string, mixed>, body: string}>
     */
    public static function templates(): array
    {
        $templates = [];
        foreach (self::definitions() as $definition) {
            $rows = [];
            $html = [];
            foreach ($definition['blocks'] as $block) {
                $rows[] = $block['row'];
                $html[] = $block['html'];
            }

            $templates[] = [
                'name' => $definition['name'],
                'category' => $definition['category'],
                'subject' => $definition['subject'],
                'design' => self::design($rows),
                'body' => self::wrapHtml(implode("\n", $html)),
            ];
        }

        return $templates;
    }

    /**
     * @return array<int, array{name: string, category: string, subject: string, blocks: array<int, array{row: array<string, mixed>, html: string}>}>
     */
    private static function definitions(): array
    {
        $office = self::OFFICE;

        return [
            // ---------------------------------------------------------------- Mitgliedschaft
            [
                'name' => 'Willkommen',
                'category' => 'mitglied',
                'subject' => 'Willkommen im Verein',
                'blocks' => [
                    self::kicker('Mitgliedschaft'),
                    self::title('Herzlich willkommen im Verein'),
                    self::text('Guten Tag {{name}},'),
                    self::text('wir freuen uns sehr, <strong>{{firma}}</strong> als neues Mitglied bei uns begrüßen zu dürfen. Gemeinsam gestalten wir das Vereinsleben und bringen unsere Anliegen voran – wir freuen uns auf den Austausch mit Ihnen.'),
                    self::subheading('Was Sie als Mitglied erwartet'),
                    self::bullets([
                        '<strong>Veranstaltungen und Treffen</strong> für Mitglieder, Freunde und Gäste',
                        '<strong>Arbeits- und Projektgruppen</strong> zum Mitmachen',
                        '<strong>Mitgliederversammlung</strong> mit Mitsprache bei allen wichtigen Entscheidungen',
                        '<strong>Austausch</strong> mit anderen Mitgliedern und dem Vorstand',
                    ]),
                    self::callout('<strong>Ihre Stammdaten</strong><br>Über Ihren persönlichen Link können Sie Ihre Stamm- und Kontaktdaten jederzeit einsehen und Änderungen mitteilen.'),
                    self::button('Stammdaten ansehen', '{{selbstauskunft_url}}'),
                    self::text('Bei Fragen erreichen Sie uns jederzeit unter <a href="mailto:'.$office.'" style="color:'.self::c('deep').';">'.$office.'</a>. Wir freuen uns auf die Zusammenarbeit!'),
                    self::signature('team'),
                ],
            ],
            [
                'name' => 'Austritt',
                'category' => 'mitglied',
                'subject' => 'Bestätigung: Beendigung Ihrer Mitgliedschaft',
                'blocks' => [
                    self::kicker('Mitgliedschaft'),
                    self::title('Bestätigung Ihres Austritts'),
                    self::text('Guten Tag {{name}},'),
                    self::text('hiermit bestätigen wir die Beendigung der Mitgliedschaft von <strong>{{firma}}</strong> in unserem Verein.'),
                    self::facts([
                        ['Mitglied', '{{firma}}'],
                        ['Mitgliedsnummer', '{{mitgliedsnummer}}'],
                        ['Mitgliedschaft endet zum', '<strong>{{kuendigung}}</strong>'],
                    ]),
                    self::text('Bis zu diesem Datum laden wir Sie weiterhin herzlich zu unseren Veranstaltungen ein. Wir bedanken uns für die gemeinsame Zeit, Ihr Engagement und die gute Zusammenarbeit.'),
                    self::text('Sollten Sie es sich anders überlegen oder später wieder Teil des Vereins werden wollen, freuen wir uns jederzeit über eine Nachricht an <a href="mailto:'.$office.'" style="color:'.self::c('deep').';">'.$office.'</a>.'),
                    self::signature('team'),
                ],
            ],
            [
                'name' => 'Bitte um Unterlagen / Daten',
                'category' => 'mitglied',
                'subject' => 'Ihre Mithilfe: [Anliegen, z. B. Foto und Kurztext für die Vereins-Webseite]',
                'blocks' => [
                    self::kicker('Bitte um Mithilfe'),
                    self::title('[Anliegen in einem Satz]'),
                    self::text('Liebe Mitglieder,'),
                    self::text('[Kurzer Anlass, z. B.: Unsere neue Vereins-Webseite nimmt Gestalt an. Damit wir unsere Mitglieder dort ansprechend vorstellen können, bitten wir Sie um folgende Unterlagen:]'),
                    self::checklist([
                        '[Unterlage 1, z. B. kurzer Text zu Ihnen oder Ihrer Gruppe (3–5 Sätze)]',
                        '[Unterlage 2, z. B. Foto oder Bildmaterial mit Nutzungsrecht]',
                    ]),
                    self::facts([
                        ['Bitte senden an', '<a href="mailto:'.$office.'" style="color:'.self::c('deep').';">'.$office.'</a>'],
                        ['Bis zum', '[TT.MM.JJJJ]'],
                    ]),
                    self::button('Unterlagen senden', 'mailto:'.$office.'?subject=Unterlagen'),
                    self::text('Vielen Dank für Ihre Unterstützung!'),
                    self::signature('team'),
                ],
            ],

            // ---------------------------------------------------------------- Rechnung / Mahnung
            [
                'name' => 'Beitragsrechnung',
                'category' => 'rechnung',
                'subject' => 'Beitragsrechnung {{jahr}}',
                'blocks' => [
                    self::kicker('Mitgliedsbeitrag {{jahr}}'),
                    self::title('Ihre Beitragsrechnung {{jahr}}'),
                    self::text('Sehr geehrte Damen und Herren,'),
                    self::text('im Anhang senden wir Ihnen die Beitragsrechnung von <strong>{{firma}}</strong> für die Mitgliedschaft in unserem Verein für das Jahr {{jahr}}.'),
                    self::facts([
                        ['Mitglied', '{{firma}}'],
                        ['Mitgliedsnummer', '{{mitgliedsnummer}}'],
                        ['Beitragsjahr', '{{jahr}}'],
                        ['Rechnung', 'als PDF im Anhang'],
                    ]),
                    self::text('Bitte überweisen Sie den Rechnungsbetrag unter Angabe der Rechnungsnummer innerhalb der auf der Rechnung genannten Frist.'),
                    self::callout('<strong>Neue Anschrift oder Ansprechperson?</strong><br>Bitte teilen Sie uns mit, falls sich Ihre Kontaktdaten oder die Rechnungsadresse geändert haben.'),
                    self::text('Vielen Dank für Ihre Unterstützung und Ihr Engagement im Verein.'),
                    self::signature('team'),
                ],
            ],
            [
                'name' => 'Zahlungserinnerung Mitgliedsbeitrag',
                'category' => 'mahnung',
                'subject' => 'Erinnerung | Mitgliedsbeitrag {{jahr}}',
                'blocks' => [
                    self::kicker('Zahlungserinnerung'),
                    self::title('Freundliche Erinnerung an Ihren Mitgliedsbeitrag {{jahr}}'),
                    self::text('Sehr geehrte Damen und Herren,'),
                    self::text('leider konnten wir für den Mitgliedsbeitrag {{jahr}} von <strong>{{firma}}</strong> bislang keinen Zahlungseingang verbuchen. Die Rechnung finden Sie zur Sicherheit noch einmal im Anhang.'),
                    self::text('Für eine reibungslose Vereinsarbeit und unsere Planungssicherheit bitten wir Sie, den offenen Betrag möglichst umgehend unter Angabe der Rechnungsnummer zu überweisen.'),
                    self::callout('Falls Sie die Zahlung bereits veranlasst haben, betrachten Sie diese Nachricht bitte als gegenstandslos.', 'warn'),
                    self::text('Bei Fragen zur Rechnung stehen wir Ihnen gerne zur Verfügung. Wir danken Ihnen für Ihre Mithilfe und freuen uns auf die weitere Zusammenarbeit.'),
                    self::signature('team'),
                ],
            ],

            // ---------------------------------------------------------------- Veranstaltungen
            [
                'name' => 'Save the Date',
                'category' => 'veranstaltung',
                'subject' => 'Save the Date | [Titel der Veranstaltung] | [TT.MM.JJJJ]',
                'blocks' => [
                    self::kicker('Save the Date'),
                    self::title('[Titel der Veranstaltung]'),
                    self::dateBadge('[Wochentag], [TT. Monat JJJJ]', '[10:00 – 11:00 Uhr] · [Online / Ort]'),
                    self::text('Liebe Mitglieder und Freunde des Vereins,'),
                    self::text('wir möchten Sie bereits heute herzlich zu unserer Veranstaltung <strong>„[Titel der Veranstaltung]“</strong> einladen. Bitte merken Sie sich den Termin vor.'),
                    self::subheading('Geplante Themen'),
                    self::bullets([
                        '[Thema 1]',
                        '[Thema 2]',
                        '[Thema 3]',
                    ]),
                    self::callout('Eine ausführliche Einladung mit Agenda und Anmeldemöglichkeit erhalten Sie rechtzeitig vor der Veranstaltung.'),
                    self::text('Wir freuen uns auf Sie!'),
                    self::signature('team'),
                ],
            ],
            [
                'name' => 'Einladung Präsenzveranstaltung',
                'category' => 'veranstaltung',
                'subject' => 'Einladung | [Veranstaltung bei Gastgeber] | [TT.MM.JJJJ]',
                'blocks' => [
                    self::kicker('Einladung · [Vereinsabend / Workshop / Arbeitsgruppe]'),
                    self::title('[Titel der Veranstaltung]'),
                    self::text('Liebe Mitglieder,'),
                    self::text('[Gastgeber] lädt Sie herzlich zu [Format] ein. [Ein bis zwei Sätze zum Gastgeber oder Standort.]'),
                    self::facts([
                        ['Wann', '[Wochentag], [TT. Monat JJJJ] · [09:30 – 11:30 Uhr]'],
                        ['Wo', '[Gastgeber]<br>[Straße Nr.], [PLZ Ort]'],
                        ['Teilnahme', '[kostenfrei / Teilnahmebeitrag] · begrenzt auf [20] Personen'],
                        ['Anmeldung', 'bis [TT.MM.JJJJ] an <a href="mailto:'.$office.'" style="color:'.self::c('deep').';">'.$office.'</a>'],
                    ]),
                    self::subheading('Thema des Tages'),
                    self::text('<strong>„[Thema / Impulstitel]“</strong><br>[Kurze Beschreibung: Worum geht es, wer spricht, was nehmen die Teilnehmenden mit?]'),
                    self::subheading('Agenda'),
                    self::agenda([
                        ['09:30', 'Eintreffen &amp; Begrüßungskaffee', ''],
                        ['09:35', 'Begrüßung durch [Gastgeber] &amp; den Vorstand', ''],
                        ['09:45', 'Impuls: „[Titel]“', '[Name]'],
                        ['10:15', 'Fragen &amp; Diskussion', ''],
                        ['10:40', 'Rundgang [Standort]', ''],
                        ['11:00', 'Gemeinsamer Ausklang &amp; Austausch', ''],
                    ]),
                    self::callout('Die Plätze werden in der Reihenfolge der Anmeldungen vergeben. Bitte melden Sie sich bei Verhinderung kurz ab, damit wir den Platz weitergeben können.'),
                    self::button('Jetzt anmelden', 'mailto:'.$office.'?subject=Anmeldung%20Veranstaltung'),
                    self::text('Wir freuen uns auf Ihre Teilnahme und den gemeinsamen Austausch.'),
                    self::signature('team'),
                ],
            ],
            [
                'name' => 'Einladung digitale Veranstaltung',
                'category' => 'veranstaltung',
                'subject' => 'Einladung zur Online-Veranstaltung: „[Titel]“ | [TT.MM.JJJJ]',
                'blocks' => [
                    self::kicker('Einladung · Digitale Veranstaltung'),
                    self::title('„[Titel der Veranstaltung]“'),
                    self::text('Liebe Mitglieder und Freunde des Vereins,'),
                    self::text('[Einstieg ins Thema: Welche Herausforderung, welche Fragen stehen im Mittelpunkt?] Diesen Fragen widmet sich unsere Online-Veranstaltung [der Gruppe …].'),
                    self::facts([
                        ['Termin', '[Wochentag], [TT. Monat JJJJ]'],
                        ['Uhrzeit', '[10:00 – 11:00 Uhr]'],
                        ['Format', 'Online per Videokonferenz'],
                    ]),
                    self::subheading('Agenda'),
                    self::agenda([
                        ['', '[Programmpunkt 1]', '[Name]'],
                        ['', '[Programmpunkt 2]', '[Name]'],
                        ['', '[Programmpunkt 3]', '[Name]'],
                    ]),
                    self::accessBox('[Link zur Videokonferenz einfügen]', '[Besprechungs-ID]', '[Passcode]'),
                    self::text('Bitte melden Sie sich kurz per E-Mail an <a href="mailto:'.$office.'" style="color:'.self::c('deep').';">'.$office.'</a> an. Wir freuen uns auf Ihre Teilnahme!'),
                    self::signature('team'),
                ],
            ],
            [
                'name' => 'Erinnerung Veranstaltung',
                'category' => 'veranstaltung',
                'subject' => 'Erinnerung | [Titel der Veranstaltung] | [TT.MM.JJJJ / HEUTE]',
                'blocks' => [
                    self::kicker('Erinnerung'),
                    self::title('[Titel der Veranstaltung]'),
                    self::dateBadge('[Wochentag], [TT. Monat JJJJ]', '[Uhrzeit] · [Ort / Online]'),
                    self::text('Liebe Mitglieder,'),
                    self::text('wir möchten Sie noch einmal an unsere Veranstaltung <strong>„[Titel]“</strong> erinnern. [Ein Satz zum Mehrwert, z. B. Impuls, Rundgang, Austausch.]'),
                    self::callout('<strong>Es sind noch Plätze frei!</strong> Melden Sie sich gerne noch bis [TT.MM.JJJJ] an.'),
                    self::button('Jetzt noch anmelden', 'mailto:'.$office.'?subject=Anmeldung%20Veranstaltung'),
                    self::text('Sie haben sich bereits angemeldet? Dann freuen wir uns, Sie bald begrüßen zu dürfen.'),
                    self::signature('team'),
                ],
            ],
            [
                'name' => 'Absage / Terminänderung',
                'category' => 'veranstaltung',
                'subject' => 'ACHTUNG: [Absage / Neuer Termin] – [Titel der Veranstaltung] am [TT.MM.JJJJ]',
                'blocks' => [
                    self::kicker('Wichtige Änderung'),
                    self::title('[Absage / Terminänderung]: [Titel der Veranstaltung]'),
                    self::text('Liebe Mitglieder,'),
                    self::callout('Die für <strong>[Wochentag], [TT. Monat JJJJ]</strong> geplante Veranstaltung <strong>„[Titel]“</strong> muss leider [abgesagt / verschoben] werden.', 'warn'),
                    self::text('[Grund in einem Satz, z. B. Aufgrund eines krankheitsbedingten Ausfalls unseres Referenten können wir das Programm nicht wie geplant umsetzen.]'),
                    self::text('Wir bedauern die kurzfristige Änderung sehr und bitten um Ihr Verständnis. [Über den neuen Termin informieren wir Sie rechtzeitig. / Der neue Termin ist am TT.MM.JJJJ.]'),
                    self::text('Unser herzlicher Dank gilt [Partner] für die Unterstützung und die gute Zusammenarbeit.'),
                    self::signature('team'),
                ],
            ],
            [
                'name' => 'Einladung Mitgliederversammlung',
                'category' => 'veranstaltung',
                'subject' => 'Einladung zur ordentlichen Mitgliederversammlung | [TT.MM.JJJJ]',
                'blocks' => [
                    self::kicker('Mitgliederversammlung {{jahr}}'),
                    self::title('Einladung zur [Nr.]. ordentlichen Mitgliederversammlung'),
                    self::text('Liebe Mitglieder,'),
                    self::text('hiermit lade ich Sie herzlich zur [Nr.]. ordentlichen Mitgliederversammlung (MV) unseres Vereins ein.'),
                    self::facts([
                        ['Zeit', '[Wochentag], [TT. Monat JJJJ] · [15:00 – 18:00 Uhr]'],
                        ['Ort', '[Veranstaltungsort]<br>[Straße Nr.]<br>[PLZ Ort]'],
                        ['Online', 'Zugangslink siehe unten'],
                        ['Anmeldung', 'per E-Mail mit Betreff „MV Anmeldung“, Präsenz oder online'],
                    ]),
                    self::text('Neben dem Rückblick auf das vergangene Geschäftsjahr und den erforderlichen Beschlüssen stehen aktuelle Entwicklungen im Verein sowie ein Ausblick auf die Aktivitäten und Schwerpunkte für [JJJJ] auf der Tagesordnung.'),
                    self::subheading('Hinweise für stimmberechtigte Mitglieder'),
                    self::bullets([
                        'Alle Beschlüsse werden durch die stimmberechtigten Mitglieder gefasst.',
                        'Gemäß Satzung [§ …] können zusätzliche Tagesordnungspunkte bis 14 Tage vor der Versammlung eingebracht werden.',
                        'Wer nicht persönlich teilnehmen kann, überträgt seine Stimme bitte rechtzeitig per schriftlicher Vollmacht auf ein anderes stimmberechtigtes Mitglied.',
                    ]),
                    self::subheading('Anlagen'),
                    self::bullets([
                        'A1 Tagesordnung MV [JJJJ]',
                        'A2 Protokoll MV [Vorjahr]',
                        'A3 Formular Vertretungsvollmacht',
                    ]),
                    self::button('Zur MV anmelden', 'mailto:'.$office.'?subject=MV%20Anmeldung'),
                    self::accessBox('[Link zur Videokonferenz einfügen]', '[Besprechungs-ID]', '[Passcode]'),
                    self::text('Wir freuen uns auf Ihre Teilnahme. Für Rückfragen stehen wir Ihnen gerne zur Verfügung.'),
                    self::signature('vorstand'),
                ],
            ],
            [
                'name' => 'Protokoll / Nachbereitung',
                'category' => 'veranstaltung',
                'subject' => 'Protokoll und Präsentation | [Veranstaltung] vom [TT.MM.JJJJ]',
                'blocks' => [
                    self::kicker('Nachbereitung'),
                    self::title('Unterlagen zur [Veranstaltung] vom [TT. Monat JJJJ]'),
                    self::text('Liebe Mitglieder,'),
                    self::text('vielen Dank für Ihre Teilnahme und Ihre Beiträge! Hiermit übersenden wir Ihnen die Unterlagen zur [Veranstaltung].'),
                    self::subheading('Im Anhang finden Sie'),
                    self::checklist([
                        'Protokoll mit den wesentlichen Ergebnissen und Beschlüssen',
                        'Präsentation zu den behandelten Themen',
                    ]),
                    self::text('Sollten Sie Fragen oder Anmerkungen zum Protokoll haben, melden Sie sich gerne bei uns.'),
                    self::signature('team'),
                ],
            ],

            // ---------------------------------------------------------------- Allgemein / Newsletter
            [
                'name' => 'Fachinformation',
                'category' => 'allgemein',
                'subject' => 'Information | [Thema, z. B. Neue Förderung für Vereine]',
                'blocks' => [
                    self::kicker('Information · [Gruppe / Thema]'),
                    self::title('[Überschrift der Information]'),
                    self::text('Liebe Mitglieder,'),
                    self::text('im Rahmen [unserer Gruppe …] möchten wir Sie auf eine aktuelle Entwicklung aufmerksam machen.'),
                    self::callout('<strong>Das Wichtigste in Kürze</strong><br>[Ein bis zwei Sätze: Was ist neu, für wen ist es relevant, bis wann?]'),
                    self::text('[Weitere Details zur Information.]'),
                    self::button('Mehr erfahren', 'https://[Link zur Quelle]'),
                    self::text('Bei Fragen oder Interesse an einem Austausch kommen Sie jederzeit gerne auf uns zu.'),
                    self::signature('team'),
                ],
            ],
            [
                'name' => 'Aufruf / Mitwirkung',
                'category' => 'allgemein',
                'subject' => '[Projektpartner gesucht / Umfrage]: [Thema]',
                'blocks' => [
                    self::kicker('Mitmachen'),
                    self::title('[Projektpartner gesucht / Ihre Meinung ist gefragt]'),
                    self::text('Liebe Mitglieder,'),
                    self::text('[Worum geht es? Wer sucht wen oder wofür wird die Befragung durchgeführt?]'),
                    self::facts([
                        ['Worum geht es', '[Projekt / Befragung]'],
                        ['Wer wird gesucht', '[Zielgruppe]'],
                        ['Aufwand', '[z. B. ca. 10 Minuten]'],
                        ['Frist', '[TT.MM.JJJJ]'],
                    ]),
                    self::button('[Jetzt teilnehmen / Interesse melden]', 'https://[Link]'),
                    self::text('Vielen Dank für Ihre Unterstützung!'),
                    self::signature('team'),
                ],
            ],
            [
                'name' => 'Newsletter',
                'category' => 'newsletter',
                'subject' => 'Newsletter [Monat JJJJ]',
                'blocks' => [
                    self::kicker('Newsletter · [Monat JJJJ]'),
                    self::title('Neues aus unserem Verein'),
                    self::text('Liebe Mitglieder und Freunde des Vereins,'),
                    self::text('[Kurzes Editorial: zwei bis drei Sätze zu den Schwerpunkten dieser Ausgabe.]'),
                    self::divider(),
                    self::newsItem('Aus dem Verein', '[Überschrift Beitrag 1]', '[Kurztext zu Beitrag 1, z. B. neues Mitglied, Projekt oder Rückblick.]', 'Weiterlesen', 'https://www.example.org/'),
                    self::newsItem('Gruppen &amp; Abteilungen', '[Überschrift Beitrag 2]', '[Kurztext zu Beitrag 2, z. B. Ergebnisse aus einer Arbeitsgruppe.]', 'Weiterlesen', 'https://www.example.org/'),
                    self::newsItem('Termine &amp; Hinweise', '[Überschrift Beitrag 3]', '[Kurztext zu Beitrag 3, z. B. Hinweise zu Fristen oder Förderungen.]', 'Weiterlesen', 'https://www.example.org/'),
                    self::subheading('Termine'),
                    self::agenda([
                        ['[TT.MM.]', '[Veranstaltung 1]', '[Ort / Online]'],
                        ['[TT.MM.]', '[Veranstaltung 2]', '[Ort / Online]'],
                        ['[TT.MM.]', '[Veranstaltung 3]', '[Ort / Online]'],
                    ]),
                    self::button('Alle Termine ansehen', 'https://www.example.org/'),
                    self::signature('team'),
                ],
            ],
            [
                'name' => 'Grüße zum Jahreswechsel',
                'category' => 'newsletter',
                'subject' => 'Frohe Feiertage und alles Gute für das neue Jahr',
                'blocks' => [
                    self::kicker('Grüße vom Vorstand'),
                    self::title('Frohe Feiertage!'),
                    self::text('Liebe Mitglieder und Freunde des Vereins,'),
                    self::text('ein ereignisreiches Vereinsjahr geht zu Ende. Wir danken Ihnen herzlich für Ihr Engagement, die vielen Gespräche und die gute Zusammenarbeit.'),
                    self::callout('<strong>Unser Jahr in Zahlen</strong><br>[X] Veranstaltungen · [X] Gruppentreffen · [X] neue Mitglieder'),
                    self::text('Wir wünschen Ihnen und Ihren Familien erholsame Feiertage und einen guten, gesunden Start ins neue Jahr. Wir freuen uns darauf, das Vereinsleben auch im kommenden Jahr gemeinsam mit Ihnen zu gestalten.'),
                    self::text('<span style="color:'.self::MUTED.';">Die Geschäftsstelle ist vom [TT.MM.] bis [TT.MM.] nicht besetzt (falls zutreffend). Ab dem [TT.MM.JJJJ] sind wir wieder für Sie da.</span>'),
                    self::signature('gemeinsam'),
                ],
            ],
        ];
    }

    // ===================================================================== Bausteine

    /**
     * @return array{row: array<string, mixed>, html: string}
     */
    private static function kicker(string $text): array
    {
        $style = 'margin:0; font-family:'.self::FONT.'; font-size:12px; line-height:1.4; font-weight:700; letter-spacing:1.5px; text-transform:uppercase; color:'.self::c('deep').';';
        $inner = '<p style="'.$style.'">'.$text.'</p>';

        return [
            'row' => self::row([self::textContent($inner, '8px 0px 0px')]),
            'html' => self::htmlBlock($inner, '8px 0 0'),
        ];
    }

    /**
     * @return array{row: array<string, mixed>, html: string}
     */
    private static function title(string $text): array
    {
        $style = 'margin:0; font-family:'.self::FONT.'; font-size:26px; line-height:1.25; font-weight:700; color:'.self::c('ink').';';
        $inner = '<h1 style="'.$style.'">'.$text.'</h1>';

        return [
            'row' => self::row([[
                'type' => 'heading',
                'values' => [
                    'headingType' => 'h1',
                    'fontFamily' => ['label' => 'Helvetica', 'value' => 'helvetica,sans-serif'],
                    'fontSize' => '26px',
                    'fontWeight' => 700,
                    'color' => self::c('ink'),
                    'lineHeight' => '125%',
                    'textAlign' => 'left',
                    'containerPadding' => '6px 0px 14px',
                    'text' => $text,
                ],
            ]]),
            'html' => self::htmlBlock($inner, '6px 0 14px'),
        ];
    }

    /**
     * @return array{row: array<string, mixed>, html: string}
     */
    private static function subheading(string $text): array
    {
        $style = 'margin:0; font-family:'.self::FONT.'; font-size:17px; line-height:1.3; font-weight:700; color:'.self::c('ink').';';
        $inner = '<h3 style="'.$style.'">'.$text.'</h3>';

        return [
            'row' => self::row([[
                'type' => 'heading',
                'values' => [
                    'headingType' => 'h3',
                    'fontFamily' => ['label' => 'Helvetica', 'value' => 'helvetica,sans-serif'],
                    'fontSize' => '17px',
                    'fontWeight' => 700,
                    'color' => self::c('ink'),
                    'lineHeight' => '130%',
                    'textAlign' => 'left',
                    'containerPadding' => '18px 0px 6px',
                    'text' => $text,
                ],
            ]]),
            'html' => self::htmlBlock($inner, '18px 0 6px'),
        ];
    }

    /**
     * @return array{row: array<string, mixed>, html: string}
     */
    private static function text(string $html): array
    {
        $inner = '<p style="'.self::pStyle().'">'.$html.'</p>';

        return [
            'row' => self::row([self::textContent($inner, '6px 0px')]),
            'html' => self::htmlBlock($inner, '6px 0'),
        ];
    }

    /**
     * @param  array<int, string>  $items
     * @return array{row: array<string, mixed>, html: string}
     */
    private static function bullets(array $items): array
    {
        $lines = '';
        foreach ($items as $item) {
            $lines .= '<tr>'
                .'<td width="22" valign="top" style="padding:3px 0; font-family:'.self::FONT.'; font-size:15px; line-height:1.6; color:'.self::c('bright').'; font-weight:700;">&bull;</td>'
                .'<td valign="top" style="padding:3px 0; font-family:'.self::FONT.'; font-size:15px; line-height:1.6; color:'.self::TEXT.';">'.$item.'</td>'
                .'</tr>';
        }
        $inner = '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">'.$lines.'</table>';

        return [
            'row' => self::row([self::textContent($inner, '4px 0px')]),
            'html' => self::htmlBlock($inner, '4px 0'),
        ];
    }

    /**
     * @param  array<int, string>  $items
     * @return array{row: array<string, mixed>, html: string}
     */
    private static function checklist(array $items): array
    {
        $lines = '';
        foreach ($items as $item) {
            $lines .= '<tr>'
                .'<td width="28" valign="top" style="padding:6px 0;"><span style="display:inline-block; width:18px; height:18px; line-height:18px; text-align:center; border-radius:9px; background:'.self::c('deep').'; color:#ffffff; font-family:'.self::FONT.'; font-size:12px; font-weight:700;">&#10003;</span></td>'
                .'<td valign="top" style="padding:6px 0; font-family:'.self::FONT.'; font-size:15px; line-height:1.5; color:'.self::TEXT.';">'.$item.'</td>'
                .'</tr>';
        }
        $inner = '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">'.$lines.'</table>';

        return [
            'row' => self::row([self::textContent($inner, '4px 0px')]),
            'html' => self::htmlBlock($inner, '4px 0'),
        ];
    }

    /**
     * Infokarte mit Beschriftung/Wert-Paaren (Wann, Wo, Anmeldung …).
     *
     * @param  array<int, array{0: string, 1: string}>  $pairs
     * @return array{row: array<string, mixed>, html: string}
     */
    private static function facts(array $pairs): array
    {
        $lines = '';
        $last = count($pairs) - 1;
        foreach (array_values($pairs) as $i => [$label, $value]) {
            $border = $i < $last ? 'border-bottom:1px solid '.self::c('line').';' : '';
            $lines .= '<tr>'
                .'<td width="34%" valign="top" style="padding:9px 12px 9px 0; '.$border.' font-family:'.self::FONT.'; font-size:12px; line-height:1.5; font-weight:700; letter-spacing:0.6px; text-transform:uppercase; color:'.self::c('deep').';">'.$label.'</td>'
                .'<td valign="top" style="padding:9px 0; '.$border.' font-family:'.self::FONT.'; font-size:15px; line-height:1.5; color:'.self::TEXT.';">'.$value.'</td>'
                .'</tr>';
        }
        $inner = '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">'.$lines.'</table>';

        return self::card($inner, self::c('mist'), self::c('deep'));
    }

    /**
     * Programmablauf: Uhrzeit | Programmpunkt (+ Referent).
     *
     * @param  array<int, array{0: string, 1: string, 2: string}>  $items
     * @return array{row: array<string, mixed>, html: string}
     */
    private static function agenda(array $items): array
    {
        $lines = '';
        $last = count($items) - 1;
        foreach (array_values($items) as $i => [$time, $title, $sub]) {
            $border = $i < $last ? 'border-bottom:1px solid '.self::c('line').';' : '';
            $subHtml = $sub !== '' ? '<br><span style="font-size:13px; color:'.self::MUTED.';">'.$sub.'</span>' : '';
            $timeCell = $time !== ''
                ? '<td width="72" valign="top" style="padding:10px 12px 10px 0; '.$border.' font-family:'.self::FONT.'; font-size:14px; line-height:1.5; font-weight:700; color:'.self::c('deep').'; white-space:nowrap;">'.$time.'</td>'
                : '<td width="22" valign="top" style="padding:10px 8px 10px 0; '.$border.' font-family:'.self::FONT.'; font-size:15px; line-height:1.5; font-weight:700; color:'.self::c('bright').';">&bull;</td>';
            $lines .= '<tr>'.$timeCell
                .'<td valign="top" style="padding:10px 0; '.$border.' font-family:'.self::FONT.'; font-size:15px; line-height:1.5; color:'.self::TEXT.';">'.$title.$subHtml.'</td>'
                .'</tr>';
        }
        $inner = '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">'.$lines.'</table>';

        return self::card($inner, '#ffffff', null, true);
    }

    /**
     * Hervorgehobener Hinweis (Standard: blau, "warn": gelb/orange).
     *
     * @return array{row: array<string, mixed>, html: string}
     */
    private static function callout(string $html, string $tone = 'info'): array
    {
        $bg = $tone === 'warn' ? self::WARN_BG : self::tint();
        $line = $tone === 'warn' ? self::WARN_LINE : self::c('bright');
        $inner = '<p style="'.self::pStyle().'">'.$html.'</p>';

        return self::card($inner, $bg, $line);
    }

    /**
     * Großes Datum für Save-the-Date/Erinnerungen.
     *
     * @return array{row: array<string, mixed>, html: string}
     */
    private static function dateBadge(string $date, string $detail): array
    {
        $inner = '<p style="margin:0; font-family:'.self::FONT.'; font-size:20px; line-height:1.35; font-weight:700; color:#ffffff;">'.$date.'</p>'
            .'<p style="margin:4px 0 0; font-family:'.self::FONT.'; font-size:15px; line-height:1.5; color:#dbe9f7;">'.$detail.'</p>';

        return self::card($inner, self::c('ink'), null, false, '18px 22px');
    }

    /**
     * Zugangsdaten für Online-Teilnahme (Videokonferenz).
     *
     * @return array{row: array<string, mixed>, html: string}
     */
    private static function accessBox(string $link, string $meetingId, string $passcode): array
    {
        $label = 'font-family:'.self::FONT.'; font-size:12px; font-weight:700; letter-spacing:0.6px; text-transform:uppercase; color:'.self::c('deep').';';
        $value = 'font-family:'.self::FONT.'; font-size:15px; line-height:1.5; color:'.self::TEXT.';';
        $inner = '<p style="margin:0 0 8px; '.$label.'">Online teilnehmen · Videokonferenz</p>'
            .'<p style="margin:0 0 10px; '.$value.'"><a href="'.$link.'" style="color:'.self::c('deep').'; font-weight:700;">Hier klicken, um an der Besprechung teilzunehmen</a></p>'
            .'<p style="margin:0; '.$value.'"><span style="color:'.self::MUTED.';">Besprechungs-ID:</span> '.$meetingId.'<br><span style="color:'.self::MUTED.';">Passcode:</span> '.$passcode.'</p>';

        return self::card($inner, self::c('mist'), null, true);
    }

    /**
     * Newsletter-Beitrag mit Rubrik, Überschrift, Kurztext und Link.
     *
     * @return array{row: array<string, mixed>, html: string}
     */
    private static function newsItem(string $rubric, string $heading, string $teaser, string $linkLabel, string $url): array
    {
        $inner = '<p style="margin:0 0 4px; font-family:'.self::FONT.'; font-size:12px; font-weight:700; letter-spacing:1.2px; text-transform:uppercase; color:'.self::c('deep').';">'.$rubric.'</p>'
            .'<p style="margin:0 0 6px; font-family:'.self::FONT.'; font-size:18px; line-height:1.3; font-weight:700; color:'.self::c('ink').';">'.$heading.'</p>'
            .'<p style="'.self::pStyle().'">'.$teaser.'</p>'
            .'<p style="margin:8px 0 0; font-family:'.self::FONT.'; font-size:14px; font-weight:700;"><a href="'.$url.'" style="color:'.self::c('deep').'; text-decoration:none;">'.$linkLabel.' &rarr;</a></p>';

        return [
            'row' => self::row([self::textContent($inner, '14px 0px')], ['borderBottom' => '1px solid '.self::c('line')]),
            'html' => self::htmlBlock($inner, '14px 0', 'border-bottom:1px solid '.self::c('line').';'),
        ];
    }

    /**
     * @return array{row: array<string, mixed>, html: string}
     */
    private static function button(string $label, string $url): array
    {
        $html = '<table role="presentation" cellspacing="0" cellpadding="0" border="0"><tr>'
            .'<td style="border-radius:6px; background:'.self::c('deep').';">'
            .'<a href="'.$url.'" target="_blank" style="display:inline-block; padding:13px 26px; font-family:'.self::FONT.'; font-size:15px; font-weight:700; line-height:1.2; color:#ffffff; text-decoration:none; border-radius:6px;">'.$label.'</a>'
            .'</td></tr></table>';

        return [
            'row' => self::row([[
                'type' => 'button',
                'values' => [
                    'href' => ['name' => 'web', 'values' => ['href' => $url, 'target' => '_blank']],
                    'buttonColors' => [
                        'color' => '#ffffff',
                        'backgroundColor' => self::c('deep'),
                        'hoverColor' => '#ffffff',
                        'hoverBackgroundColor' => self::c('ink'),
                    ],
                    'size' => ['autoWidth' => true, 'width' => '100%'],
                    'fontFamily' => ['label' => 'Helvetica', 'value' => 'helvetica,sans-serif'],
                    'fontSize' => '15px',
                    'fontWeight' => 700,
                    'textAlign' => 'left',
                    'lineHeight' => '120%',
                    'padding' => '13px 26px',
                    'border' => [],
                    'borderRadius' => '6px',
                    'containerPadding' => '16px 0px',
                    'text' => '<span style="line-height:18px;">'.$label.'</span>',
                ],
            ]]),
            'html' => self::htmlBlock($html, '16px 0'),
        ];
    }

    /**
     * @return array{row: array<string, mixed>, html: string}
     */
    private static function divider(): array
    {
        return [
            'row' => self::row([[
                'type' => 'divider',
                'values' => [
                    'width' => '100%',
                    'border' => [
                        'borderTopWidth' => '1px',
                        'borderTopStyle' => 'solid',
                        'borderTopColor' => self::c('line'),
                    ],
                    'textAlign' => 'center',
                    'containerPadding' => '14px 0px',
                ],
            ]]),
            'html' => self::htmlBlock('<div style="height:1px; line-height:1px; font-size:1px; background:'.self::c('line').';">&nbsp;</div>', '14px 0'),
        ];
    }

    /**
     * @return array{row: array<string, mixed>, html: string}
     */
    private static function signature(string $who): array
    {
        $muted = 'color:'.self::MUTED.';';

        $person = match ($who) {
            'vorstand' => '<strong style="color:'.self::c('ink').';">[Vorname Nachname]</strong><br><span style="'.$muted.'">Vorsitzende/r des Vorstandes</span><br><br>'
                .'<span style="'.$muted.'">[Vereinsname]</span>',
            'gemeinsam' => '<strong style="color:'.self::c('ink').';">Ihr Vorstand und Ihr Vereinsteam</strong><br><span style="'.$muted.'">[Vereinsname]</span>',
            default => '<strong style="color:'.self::c('ink').';">[Vorname Nachname]</strong><br><span style="'.$muted.'">[Funktion, z. B. Geschäftsstelle]</span><br><br>'
                .'<span style="'.$muted.'">[Vereinsname]<br>[Straße Nr.] · [PLZ Ort]</span><br>'
                .'<span style="'.$muted.'">[Telefon] · </span><a href="mailto:'.self::OFFICE.'" style="color:'.self::c('deep').'; text-decoration:none;">'.self::OFFICE.'</a>',
        };

        $inner = '<p style="'.self::pStyle().'">Mit freundlichen Grüßen</p>'
            .'<p style="margin:14px 0 0; padding-top:14px; border-top:2px solid '.self::c('bright').'; font-family:'.self::FONT.'; font-size:14px; line-height:1.55; color:'.self::TEXT.';">'.$person.'</p>';

        return [
            'row' => self::row([self::textContent($inner, '18px 0px 4px')]),
            'html' => self::htmlBlock($inner, '18px 0 4px'),
        ];
    }

    // ===================================================================== Hilfen

    /**
     * Farbige Karte (Hintergrund, optional Akzentlinie links oder Rahmen).
     *
     * @return array{row: array<string, mixed>, html: string}
     */
    private static function card(string $inner, string $background, ?string $accent = null, bool $bordered = false, string $padding = '14px 18px'): array
    {
        $border = [];
        $css = 'background:'.$background.'; padding:'.$padding.'; border-radius:6px;';
        if ($accent) {
            $border = [
                'borderLeftWidth' => '4px',
                'borderLeftStyle' => 'solid',
                'borderLeftColor' => $accent,
            ];
            $css .= ' border-left:4px solid '.$accent.';';
        } elseif ($bordered) {
            foreach (['Top', 'Right', 'Bottom', 'Left'] as $side) {
                $border['border'.$side.'Width'] = '1px';
                $border['border'.$side.'Style'] = 'solid';
                $border['border'.$side.'Color'] = self::c('line');
            }
            $css .= ' border:1px solid '.self::c('line').';';
        }

        $row = [
            'cells' => [1],
            'columns' => [[
                'contents' => [self::textContent($inner, '0px')],
                'values' => [
                    'backgroundColor' => $background,
                    'padding' => $padding,
                    'border' => $border,
                    'borderRadius' => '6px',
                ],
            ]],
            'values' => [
                'backgroundColor' => '',
                'columnsBackgroundColor' => '',
                'padding' => '10px 0px',
            ],
        ];

        $html = '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:10px 0;">'
            .'<tr><td style="'.$css.'">'.$inner.'</td></tr></table>';

        return ['row' => $row, 'html' => $html];
    }

    /**
     * @param  array<int, array<string, mixed>>  $contents
     * @param  array<string, string>  $extra
     * @return array<string, mixed>
     */
    private static function row(array $contents, array $extra = []): array
    {
        $columnValues = ['backgroundColor' => '', 'padding' => '0px', 'border' => [], 'borderRadius' => '0px'];
        if (isset($extra['borderBottom'])) {
            [$width, $style, $color] = explode(' ', $extra['borderBottom']);
            $columnValues['border'] = [
                'borderBottomWidth' => $width,
                'borderBottomStyle' => $style,
                'borderBottomColor' => $color,
            ];
        }

        return [
            'cells' => [1],
            'columns' => [[
                'contents' => $contents,
                'values' => $columnValues,
            ]],
            'values' => [
                'backgroundColor' => '',
                'columnsBackgroundColor' => '',
                'padding' => '0px',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function textContent(string $html, string $padding): array
    {
        return [
            'type' => 'text',
            'values' => [
                'containerPadding' => $padding,
                'textAlign' => 'left',
                'lineHeight' => '160%',
                'text' => $html,
            ],
        ];
    }

    private static function htmlBlock(string $inner, string $padding, string $extraCss = ''): string
    {
        return '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">'
            .'<tr><td style="padding:'.$padding.'; '.$extraCss.'">'.$inner.'</td></tr></table>';
    }

    private static function wrapHtml(string $blocks): string
    {
        return '<div style="max-width:600px; margin:0 auto; font-family:'.self::FONT.'; color:'.self::TEXT.';">'.$blocks.'</div>';
    }

    private static function pStyle(): string
    {
        return 'margin:0; font-family:'.self::FONT.'; font-size:15px; line-height:1.6; color:'.self::TEXT.';';
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private static function design(array $rows): array
    {
        $count = count($rows);

        return [
            'counters' => [
                'u_row' => $count,
                'u_column' => $count,
                'u_content_text' => $count,
                'u_content_heading' => $count,
                'u_content_button' => $count,
                'u_content_divider' => $count,
            ],
            'body' => [
                'rows' => $rows,
                'values' => [
                    'backgroundColor' => '#ffffff',
                    'contentWidth' => '600px',
                    'contentAlign' => 'center',
                    'textColor' => self::TEXT,
                    'fontFamily' => ['label' => 'Helvetica', 'value' => 'helvetica,sans-serif'],
                    'linkStyle' => [
                        'body' => true,
                        'linkColor' => self::c('deep'),
                        'linkHoverColor' => self::c('ink'),
                        'linkUnderline' => true,
                        'linkHoverUnderline' => true,
                    ],
                ],
            ],
        ];
    }
}
