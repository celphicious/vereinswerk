<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->unsignedBigInteger('storno_of')->nullable()->after('final');
            $table->unsignedBigInteger('storniert_by')->nullable()->after('storno_of');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['storno_of', 'storniert_by', 'deleted_at']);
        });
    }
};
