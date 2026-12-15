<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sepa_mandates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('member_id');
            $table->string('mandate_reference')->nullable();
            $table->string('iban')->nullable();
            $table->string('bic')->nullable();
            $table->string('account_holder')->nullable();
            $table->date('signed_on')->nullable();
            $table->string('status', 20)->default('pending');
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['member_id', 'status']);
        });

        Schema::create('contribution_changes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('member_id');
            $table->date('effective_on');
            $table->string('from_mitgliedsstatus', 10)->nullable();
            $table->string('to_mitgliedsstatus', 10);
            $table->decimal('custom_beitrag', 10, 2)->nullable();
            $table->string('status', 20)->default('scheduled');
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['member_id', 'effective_on']);
            $table->index(['status', 'effective_on']);
        });

        Schema::table('bills', function (Blueprint $table) {
            if (!Schema::hasColumn('bills', 'vorab_erinnerung_am')) {
                $table->date('vorab_erinnerung_am')->nullable()->after('letzte_mahnung_am');
            }
        });

        $settings = [
            ['attribut' => 'zahlungserinnerung_tage_vorher', 'wert' => '7'],
            ['attribut' => 'zahlungserinnerung_betreff', 'wert' => 'Erinnerung: Beitrag fällig am {{faelligdatum}}'],
            ['attribut' => 'zahlungserinnerung_text', 'wert' => "Sehr geehrte/r {{name}},\n\nwir möchten Sie freundlich daran erinnern, dass Ihre Rechnung {{rechnungsnummer}} am {{faelligdatum}} fällig wird.\nOffener Betrag: {{betrag}}.\n\nMit freundlichen Grüßen\nIhr Vereinsteam"],
        ];
        foreach ($settings as $row) {
            if (!DB::table('settings')->where('attribut', $row['attribut'])->exists()) {
                DB::table('settings')->insert(array_merge($row, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            if (Schema::hasColumn('bills', 'vorab_erinnerung_am')) {
                $table->dropColumn('vorab_erinnerung_am');
            }
        });
        Schema::dropIfExists('contribution_changes');
        Schema::dropIfExists('sepa_mandates');
        DB::table('settings')->whereIn('attribut', [
            'zahlungserinnerung_tage_vorher',
            'zahlungserinnerung_betreff',
            'zahlungserinnerung_text',
        ])->delete();
    }
};
