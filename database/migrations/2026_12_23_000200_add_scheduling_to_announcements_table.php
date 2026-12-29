<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Scheduled announcements: saved now, delivered by the scheduler (app:send-scheduled-announcements)
 * at scheduled_for. Until then they can be edited or cancelled. The audience (towns / retailer ids)
 * and the link choice are stored so recipients are worked out at the moment of sending.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->timestamp('sent_at')->nullable()->change();
            $table->timestamp('scheduled_for')->nullable()->index()->after('user_id');
            $table->timestamp('cancelled_at')->nullable()->after('sent_at');
            $table->json('audience_targets')->nullable()->after('audience_detail');   // towns or retailer ids
            $table->string('link', 20)->default('none')->after('url');
            $table->unsignedBigInteger('link_id')->nullable()->after('link');
        });
    }

    public function down(): void
    {
        \Illuminate\Support\Facades\DB::table('announcements')->whereNull('sent_at')->delete();
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn(['scheduled_for', 'cancelled_at', 'audience_targets', 'link', 'link_id']);
            $table->timestamp('sent_at')->nullable(false)->change();
        });
    }
};
