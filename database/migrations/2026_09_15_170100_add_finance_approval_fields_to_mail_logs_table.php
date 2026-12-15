<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mail_logs', function (Blueprint $table) {
            $table->string('billperiod', 20)->nullable()->after('error');
            $table->boolean('with_bills')->default(false)->after('billperiod');
            $table->boolean('with_self_service_link')->default(false)->after('with_bills');
            $table->unsignedBigInteger('approved_by')->nullable()->after('with_self_service_link');
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->timestamp('submitted_at')->nullable()->after('approved_at');
        });
    }

    public function down(): void
    {
        Schema::table('mail_logs', function (Blueprint $table) {
            $table->dropColumn([
                'billperiod',
                'with_bills',
                'with_self_service_link',
                'approved_by',
                'approved_at',
                'submitted_at',
            ]);
        });
    }
};
