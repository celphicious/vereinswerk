<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            if (!Schema::hasColumn('members', 'newsletter_opt_out')) {
                $table->boolean('newsletter_opt_out')->default(false)->after('approved');
            }
        });

        Schema::create('club_documents', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category', 40);
            $table->string('filename');
            $table->string('original_name')->nullable();
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->boolean('is_public')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();

            $table->index(['category', 'is_active']);
        });

        Schema::create('member_tasks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('member_id')->nullable();
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('type', 40)->default('manual');
            $table->string('source_key', 120)->nullable();
            $table->string('status', 20)->default('open');
            $table->date('due_on')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['status', 'due_on']);
            $table->index(['member_id', 'status']);
            $table->unique(['source_key']);
        });

        Schema::create('member_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('member_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action');
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('member_id');
        });

        Schema::create('member_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('member_id');
            $table->unsignedBigInteger('person_id');
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['member_id', 'person_id']);
        });

        Schema::create('member_change_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('member_id');
            $table->unsignedBigInteger('person_id')->nullable();
            $table->unsignedBigInteger('access_token_id')->nullable();
            $table->unsignedBigInteger('task_id')->nullable();
            $table->string('status', 20)->default('pending');
            $table->json('payload');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->index(['member_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_change_requests');
        Schema::dropIfExists('member_access_tokens');
        Schema::dropIfExists('member_audit_logs');
        Schema::dropIfExists('member_tasks');
        Schema::dropIfExists('club_documents');

        Schema::table('members', function (Blueprint $table) {
            if (Schema::hasColumn('members', 'newsletter_opt_out')) {
                $table->dropColumn('newsletter_opt_out');
            }
        });
    }
};
