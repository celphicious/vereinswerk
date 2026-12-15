<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mail_logs', function (Blueprint $table) {
            // awaiting_finance_approval = 25 Zeichen; bisher varchar(20)
            $table->string('status', 40)->default('completed')->change();
        });
    }

    public function down(): void
    {
        Schema::table('mail_logs', function (Blueprint $table) {
            $table->string('status', 20)->default('completed')->change();
        });
    }
};
