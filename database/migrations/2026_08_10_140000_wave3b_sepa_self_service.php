<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sepa_mandates', function (Blueprint $table) {
            if (!Schema::hasColumn('sepa_mandates', 'creditor_id')) {
                $table->string('creditor_id', 35)->nullable()->after('mandate_reference');
            }
            if (!Schema::hasColumn('sepa_mandates', 'source')) {
                $table->string('source', 30)->default('admin')->after('notes');
            }
            if (!Schema::hasColumn('sepa_mandates', 'person_id')) {
                $table->unsignedBigInteger('person_id')->nullable()->after('member_id');
            }
            if (!Schema::hasColumn('sepa_mandates', 'access_token_id')) {
                $table->unsignedBigInteger('access_token_id')->nullable()->after('person_id');
            }
            if (!Schema::hasColumn('sepa_mandates', 'signed_name')) {
                $table->string('signed_name')->nullable()->after('signed_on');
            }
            if (!Schema::hasColumn('sepa_mandates', 'mandate_text')) {
                $table->text('mandate_text')->nullable()->after('notes');
            }
            if (!Schema::hasColumn('sepa_mandates', 'mandate_text_hash')) {
                $table->string('mandate_text_hash', 64)->nullable()->after('mandate_text');
            }
            if (!Schema::hasColumn('sepa_mandates', 'consent_ip')) {
                $table->string('consent_ip', 45)->nullable()->after('mandate_text_hash');
            }
            if (!Schema::hasColumn('sepa_mandates', 'consent_user_agent')) {
                $table->string('consent_user_agent', 500)->nullable()->after('consent_ip');
            }
            if (!Schema::hasColumn('sepa_mandates', 'otp_verified_at')) {
                $table->timestamp('otp_verified_at')->nullable()->after('consent_user_agent');
            }
            if (!Schema::hasColumn('sepa_mandates', 'revoked_at')) {
                $table->timestamp('revoked_at')->nullable()->after('otp_verified_at');
            }
            if (!Schema::hasColumn('sepa_mandates', 'revoked_via')) {
                $table->string('revoked_via', 30)->nullable()->after('revoked_at');
            }
        });

        if (!DB::table('settings')->where('attribut', 'sepa_creditor_id')->exists()) {
            DB::table('settings')->insert([
                'attribut' => 'sepa_creditor_id',
                'wert' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('sepa_mandates', function (Blueprint $table) {
            foreach ([
                'creditor_id', 'source', 'person_id', 'access_token_id', 'signed_name',
                'mandate_text', 'mandate_text_hash', 'consent_ip', 'consent_user_agent',
                'otp_verified_at', 'revoked_at', 'revoked_via',
            ] as $col) {
                if (Schema::hasColumn('sepa_mandates', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        DB::table('settings')->where('attribut', 'sepa_creditor_id')->delete();
    }
};
