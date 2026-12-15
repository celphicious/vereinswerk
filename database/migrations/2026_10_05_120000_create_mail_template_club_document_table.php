<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_template_club_document', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mail_template_id')->constrained('mail_templates')->cascadeOnDelete();
            $table->foreignId('club_document_id')->constrained('club_documents')->cascadeOnDelete();
            $table->unique(['mail_template_id', 'club_document_id'], 'mail_template_document_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_template_club_document');
    }
};
