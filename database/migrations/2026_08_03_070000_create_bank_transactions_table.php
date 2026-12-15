<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->id();
            $table->date('booking_date')->nullable();
            $table->date('value_date')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('EUR');
            $table->text('purpose')->nullable();
            $table->string('counterpart_name')->nullable();
            $table->string('counterpart_iban')->nullable();
            $table->string('source_format', 16); // csv|camt
            $table->string('source_hash', 64)->unique();
            $table->string('status', 20)->default('pending'); // pending|matched|ignored|unmatched
            $table->string('match_confidence', 20)->nullable(); // exact|suggested|none
            $table->unsignedBigInteger('bill_id')->nullable();
            $table->unsignedBigInteger('matched_by')->nullable();
            $table->timestamp('matched_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'amount']);
            $table->index('bill_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_transactions');
    }
};
