<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Announcements sent to retailers. Each recipient gets an in-app notification carrying the
 * announcement id, so read receipts are counted from the notifications table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->text('message');
            $table->string('url')->nullable();           // internal relative path only
            $table->string('icon', 40)->default('bi-megaphone');
            $table->string('audience', 20)->default('all');   // all | city | selected | system
            $table->string('audience_detail')->nullable();      // e.g. the chosen towns
            $table->unsignedInteger('recipients')->default(0);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();   // sent by (null = automatic)
            $table->timestamp('sent_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
