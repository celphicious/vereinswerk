<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddDispatchTrackingToMailLogsTable extends Migration
{
    public function up()
    {
        Schema::table('mail_logs', function (Blueprint $table) {
            $table->string('status', 20)->default('completed')->after('betreff');
            $table->unsignedInteger('total_count')->nullable()->after('status');
            $table->unsignedInteger('sent_count')->default(0)->after('total_count');
            $table->unsignedInteger('fail_count')->default(0)->after('sent_count');
            $table->timestamp('started_at')->nullable()->after('fail_count');
            $table->timestamp('completed_at')->nullable()->after('started_at');
            $table->text('error')->nullable()->after('completed_at');
        });

        // Bestehende Einträge sind bereits fertig versandt (synchron erzeugt).
        DB::table('mail_logs')->update(['status' => 'completed']);
    }

    public function down()
    {
        Schema::table('mail_logs', function (Blueprint $table) {
            $table->dropColumn(['status', 'total_count', 'sent_count', 'fail_count', 'started_at', 'completed_at', 'error']);
        });
    }
}
