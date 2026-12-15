<?php

/**
 * Vorlagen (Presets) für Mitgliedsarten.
 *
 * Jede Vorlage enthält realistische Beispielbeträge (Jahresbeitrag in EUR), die nach dem Anlegen
 * frei änderbar sind. Verwendet von App\Services\MemberTypePresetService (Artisan-Befehl
 * `vereinswerk:member-types`, Migration, Seeder und später der Web-Setup-Assistent).
 *
 * Felder je Typ: code (<= 10 Zeichen, eindeutig), name, description, kind (person|organization),
 * annual_fee, billable (Beitragsrechnungen), prorate_first_year (anteilig im Eintrittsjahr),
 * converts_to_code + converts_after_months (automatischer Wechsel, zum 1.1. nach Ablauf der Monate),
 * public_signup (im öffentlichen Beitrittsformular wählbar), color (Badge-Farbe).
 * Die Reihenfolge der Einträge ergibt die Sortierung.
 */
return [

    'presets' => [

        'allgemein' => [
            'name' => 'Allgemeiner Verein',
            'description' => 'Ordentliches Mitglied, ermäßigtes Mitglied, Fördermitglied (Organisationen) und Ehrenmitglied.',
            'types' => [
                ['code' => 'ORD', 'name' => 'Ordentliches Mitglied', 'description' => 'Volles Mitglied mit Stimmrecht.', 'kind' => 'person', 'annual_fee' => 60, 'billable' => true, 'prorate_first_year' => true, 'public_signup' => true, 'color' => '#2563eb'],
                ['code' => 'ERM', 'name' => 'Ermäßigt', 'description' => 'Schüler, Studierende, Auszubildende, Rentner.', 'kind' => 'person', 'annual_fee' => 30, 'billable' => true, 'prorate_first_year' => true, 'public_signup' => true, 'color' => '#16a34a'],
                ['code' => 'FOE', 'name' => 'Fördermitglied', 'description' => 'Firmen und Organisationen, die den Verein finanziell unterstützen.', 'kind' => 'organization', 'annual_fee' => 240, 'billable' => true, 'prorate_first_year' => true, 'public_signup' => true, 'color' => '#7c3aed'],
                ['code' => 'EHR', 'name' => 'Ehrenmitglied', 'description' => 'Beitragsfrei, Ernennung durch den Vorstand.', 'kind' => 'person', 'annual_fee' => 0, 'billable' => false, 'prorate_first_year' => true, 'public_signup' => false, 'color' => '#d97706'],
            ],
        ],

        'sportverein' => [
            'name' => 'Sportverein',
            'description' => 'Erwachsene, Jugendliche, Familie, Passiv und Ehrenmitglied.',
            'types' => [
                ['code' => 'ERW', 'name' => 'Erwachsene', 'description' => 'Aktive Mitglieder ab 18 Jahren.', 'kind' => 'person', 'annual_fee' => 120, 'billable' => true, 'prorate_first_year' => true, 'public_signup' => true, 'color' => '#2563eb'],
                ['code' => 'JUG', 'name' => 'Jugendliche', 'description' => 'Kinder und Jugendliche bis 17 Jahre. Beispiel: automatischer Wechsel zu "Erwachsene" nach 8 Jahren Mitgliedschaft (anpassbar).', 'kind' => 'person', 'annual_fee' => 60, 'billable' => true, 'prorate_first_year' => true, 'converts_to_code' => 'ERW', 'converts_after_months' => 96, 'public_signup' => true, 'color' => '#16a34a'],
                ['code' => 'FAM', 'name' => 'Familie', 'description' => 'Familienmitgliedschaft (Eltern und Kinder im selben Haushalt).', 'kind' => 'person', 'annual_fee' => 220, 'billable' => true, 'prorate_first_year' => true, 'public_signup' => true, 'color' => '#0d9488'],
                ['code' => 'PAS', 'name' => 'Passiv', 'description' => 'Passive Mitglieder ohne Spielbetrieb.', 'kind' => 'person', 'annual_fee' => 48, 'billable' => true, 'prorate_first_year' => true, 'public_signup' => true, 'color' => '#64748b'],
                ['code' => 'EHR', 'name' => 'Ehrenmitglied', 'description' => 'Beitragsfrei, Ernennung durch den Vorstand.', 'kind' => 'person', 'annual_fee' => 0, 'billable' => false, 'prorate_first_year' => true, 'public_signup' => false, 'color' => '#d97706'],
            ],
        ],

        'foerderverein' => [
            'name' => 'Förderverein',
            'description' => 'Mitglied, Fördermitglied (Firma/Organisation) und Ehrenmitglied.',
            'types' => [
                ['code' => 'MIT', 'name' => 'Mitglied', 'description' => 'Natürliche Personen.', 'kind' => 'person', 'annual_fee' => 36, 'billable' => true, 'prorate_first_year' => true, 'public_signup' => true, 'color' => '#2563eb'],
                ['code' => 'FOF', 'name' => 'Fördermitglied Firma', 'description' => 'Unternehmen und Organisationen als Förderer.', 'kind' => 'organization', 'annual_fee' => 250, 'billable' => true, 'prorate_first_year' => true, 'public_signup' => true, 'color' => '#7c3aed'],
                ['code' => 'EHR', 'name' => 'Ehrenmitglied', 'description' => 'Beitragsfrei, Ernennung durch den Vorstand.', 'kind' => 'person', 'annual_fee' => 0, 'billable' => false, 'prorate_first_year' => true, 'public_signup' => false, 'color' => '#d97706'],
            ],
        ],

        'verband' => [
            'name' => 'Verband / Unternehmensnetzwerk',
            'description' => 'Unternehmen (klein/groß), persönliche Mitglieder, Start-ups mit Wechsel nach 24 Monaten, beitragsfreie Kooperationspartner und Ehrenmitglieder.',
            'types' => [
                ['code' => 'UKL', 'name' => 'Unternehmen klein', 'description' => 'Unternehmen mit weniger als 20 Beschäftigten.', 'kind' => 'organization', 'annual_fee' => 600, 'billable' => true, 'prorate_first_year' => true, 'public_signup' => true, 'color' => '#2563eb'],
                ['code' => 'UGR', 'name' => 'Unternehmen groß', 'description' => 'Unternehmen mit 20 und mehr Beschäftigten.', 'kind' => 'organization', 'annual_fee' => 900, 'billable' => true, 'prorate_first_year' => true, 'public_signup' => true, 'color' => '#1d4ed8'],
                ['code' => 'PER', 'name' => 'Persönliches Mitglied', 'description' => 'Natürliche Personen.', 'kind' => 'person', 'annual_fee' => 300, 'billable' => true, 'prorate_first_year' => true, 'public_signup' => true, 'color' => '#db2777'],
                ['code' => 'STARTUP', 'name' => 'Start-up', 'description' => 'Ermäßigter Beitrag für junge Unternehmen, volles Jahr im Eintrittsjahr, danach automatisch "Unternehmen klein" (nach 24 Monaten, zum nächsten 1.1.).', 'kind' => 'organization', 'annual_fee' => 110, 'billable' => true, 'prorate_first_year' => false, 'converts_to_code' => 'UKL', 'converts_after_months' => 24, 'public_signup' => true, 'color' => '#ea580c'],
                ['code' => 'KOOP', 'name' => 'Kooperationspartner', 'description' => 'Gegenseitig beitragsfrei, keine Rechnung.', 'kind' => 'organization', 'annual_fee' => 0, 'billable' => false, 'prorate_first_year' => true, 'public_signup' => false, 'color' => '#0d9488'],
                ['code' => 'EHR', 'name' => 'Ehrenmitglied', 'description' => 'Beitragsfrei, Ernennung durch den Vorstand.', 'kind' => 'person', 'annual_fee' => 0, 'billable' => false, 'prorate_first_year' => true, 'public_signup' => false, 'color' => '#d97706'],
            ],
        ],

        'kulturverein' => [
            'name' => 'Kulturverein',
            'description' => 'Aktiv, Passiv/Fördernd, Ermäßigt und Ehrenmitglied.',
            'types' => [
                ['code' => 'AKT', 'name' => 'Aktiv', 'description' => 'Aktiv mitwirkende Mitglieder.', 'kind' => 'person', 'annual_fee' => 72, 'billable' => true, 'prorate_first_year' => true, 'public_signup' => true, 'color' => '#2563eb'],
                ['code' => 'PAS', 'name' => 'Passiv / Fördernd', 'description' => 'Unterstützer ohne aktive Mitwirkung.', 'kind' => 'person', 'annual_fee' => 48, 'billable' => true, 'prorate_first_year' => true, 'public_signup' => true, 'color' => '#7c3aed'],
                ['code' => 'ERM', 'name' => 'Ermäßigt', 'description' => 'Schüler, Studierende, Auszubildende, Rentner.', 'kind' => 'person', 'annual_fee' => 36, 'billable' => true, 'prorate_first_year' => true, 'public_signup' => true, 'color' => '#16a34a'],
                ['code' => 'EHR', 'name' => 'Ehrenmitglied', 'description' => 'Beitragsfrei, Ernennung durch den Vorstand.', 'kind' => 'person', 'annual_fee' => 0, 'billable' => false, 'prorate_first_year' => true, 'public_signup' => false, 'color' => '#d97706'],
            ],
        ],
    ],

];
