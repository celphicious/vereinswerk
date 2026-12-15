<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Konfigurierbare Mitgliedsarten (Tabelle member_types) statt hart kodierter Codes + Tabelle fees.
 *
 * - legt die System-Typen DB/KR/NEU an,
 * - überführt bestehende Codes (OK, OG, FM, KO, HC, PM, ST, SU) samt Beitrag aus `fees` in member_types,
 * - ordnet alte Platzhalter-Codes OM/NM dem System-Typ NEU zu,
 * - macht members.firma nullable (Personen-Mitglieder haben keine Firma) und ergänzt persons.geburtsdatum,
 * - installiert bei leerer Installation die Vorlage "allgemein".
 */
return new class extends Migration
{
    /** Bisherige hart kodierte Mitgliedsarten (nur für die Überführung von Bestandsdaten). */
    private const LEGACY = [
        'OK' => ['name' => 'Ordentliches Mitglied (klein)', 'kind' => 'organization', 'billable' => true, 'prorate' => true, 'color' => '#2563eb', 'public' => true],
        'OG' => ['name' => 'Ordentliches Mitglied (groß)', 'kind' => 'organization', 'billable' => true, 'prorate' => true, 'color' => '#1d4ed8', 'public' => true],
        'FM' => ['name' => 'Fördermitglied', 'kind' => 'organization', 'billable' => true, 'prorate' => true, 'color' => '#7c3aed', 'public' => true],
        'KO' => ['name' => 'Kooperationspartner', 'kind' => 'organization', 'billable' => false, 'prorate' => true, 'color' => '#0d9488', 'public' => false],
        'HC' => ['name' => 'Ehrenmitglied', 'kind' => 'person', 'billable' => false, 'prorate' => true, 'color' => '#d97706', 'public' => false],
        'PM' => ['name' => 'Persönliches Mitglied', 'kind' => 'person', 'billable' => true, 'prorate' => true, 'color' => '#db2777', 'public' => true],
        'ST' => ['name' => 'Student/in / Auszubildende', 'kind' => 'person', 'billable' => true, 'prorate' => true, 'color' => '#16a34a', 'public' => true],
        'SU' => ['name' => 'Start-up', 'kind' => 'organization', 'billable' => true, 'prorate' => false, 'color' => '#ea580c', 'public' => true, 'converts_to' => 'OK', 'converts_after' => 0],
    ];

    public function up(): void
    {
        Schema::create('member_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('kind', 20)->default('person'); // person | organization
            $table->decimal('annual_fee', 10, 2)->default(0);
            $table->boolean('billable')->default(true);
            $table->boolean('prorate_first_year')->default(true);
            $table->string('converts_to_code', 10)->nullable();
            $table->unsignedInteger('converts_after_months')->nullable();
            $table->boolean('public_signup')->default(false);
            $table->string('color', 20)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        $now = now();

        foreach (\App\MemberType::systemDefinitions() as $def) {
            DB::table('member_types')->insert($def + ['created_at' => $now, 'updated_at' => $now]);
        }

        // Bestandsdaten: Beiträge aus der alten Tabelle fees übernehmen
        $fees = Schema::hasTable('fees')
            ? DB::table('fees')->pluck('beitrag', 'membertype')->all()
            : [];
        $usedCodes = DB::table('members')->whereNotNull('mitgliedsstatus')->distinct()->pluck('mitgliedsstatus')->all();
        $hasLegacyData = $fees !== [] || $usedCodes !== [];

        $order = 0;
        foreach (self::LEGACY as $code => $def) {
            if (!array_key_exists($code, $fees) && !in_array($code, $usedCodes, true)) {
                continue;
            }
            $order++;
            DB::table('member_types')->insert([
                'code' => $code,
                'name' => $def['name'],
                'description' => null,
                'kind' => $def['kind'],
                'annual_fee' => (float) ($fees[$code] ?? 0),
                'billable' => $def['billable'],
                'prorate_first_year' => $def['prorate'],
                'converts_to_code' => $def['converts_to'] ?? null,
                'converts_after_months' => $def['converts_after'] ?? null,
                'public_signup' => $def['public'],
                'color' => $def['color'],
                'sort_order' => $order * 10,
                'active' => true,
                'is_system' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Alte Platzhalter-Codes (OM/NM = neu / noch nicht zugeordnet) -> System-Typ NEU
        DB::table('members')->whereIn('mitgliedsstatus', ['OM', 'NM'])->update(['mitgliedsstatus' => 'NEU']);
        DB::table('contribution_changes')->whereIn('from_mitgliedsstatus', ['OM', 'NM'])->update(['from_mitgliedsstatus' => 'NEU']);
        DB::table('contribution_changes')->whereIn('to_mitgliedsstatus', ['OM', 'NM'])->update(['to_mitgliedsstatus' => 'NEU']);

        // Personen-Mitglieder haben keinen Firmennamen
        Schema::table('members', function (Blueprint $table) {
            $table->string('firma')->nullable()->change();
        });
        DB::table('members')->whereIn('firma', ['', '__pKred', 'natürliche Person'])->update(['firma' => null]);

        Schema::table('persons', function (Blueprint $table) {
            $table->date('geburtsdatum')->nullable()->after('nachname');
        });

        Schema::dropIfExists('fees');

        // Frische Installation: Standard-Vorlage "allgemein" anlegen
        if (!$hasLegacyData) {
            app(\App\Services\MemberTypePresetService::class)->apply('allgemein');
        }
    }

    public function down(): void
    {
        Schema::create('fees', function (Blueprint $table) {
            $table->id();
            $table->string('membertype');
            $table->bigInteger('beitrag');
            $table->timestamps();
        });

        foreach (DB::table('member_types')->where('is_system', false)->get() as $type) {
            DB::table('fees')->insert([
                'membertype' => $type->code,
                'beitrag' => (int) round((float) $type->annual_fee),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('persons', function (Blueprint $table) {
            $table->dropColumn('geburtsdatum');
        });

        Schema::dropIfExists('member_types');
    }
};
