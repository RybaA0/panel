<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticketpro_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(true);
            $table->integer('max_attachments_per_message')->default(3);
            $table->integer('max_attachment_size_mb')->default(10);
            $table->string('allowed_file_types')->default('jpg,jpeg,png,gif,pdf,txt,log,zip');
            $table->boolean('allow_user_close')->default(true);
            $table->boolean('notify_admin_new_ticket')->default(true);
            $table->boolean('notify_admin_user_reply')->default(true);
            $table->boolean('notify_user_admin_reply')->default(true);
            $table->boolean('notify_user_status_change')->default(true);
            $table->string('discord_webhook_url', 500)->nullable()->default(null);
            $table->timestamps();
        });

        DB::table('ticketpro_settings')->insert([
            'enabled' => true,
            'max_attachments_per_message' => 3,
            'max_attachment_size_mb' => 10,
            'allowed_file_types' => 'jpg,jpeg,png,gif,pdf,txt,log,zip',
            'allow_user_close' => true,
            'notify_admin_new_ticket' => true,
            'notify_admin_user_reply' => true,
            'notify_user_admin_reply' => true,
            'notify_user_status_change' => true,
            'discord_webhook_url' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('ticketpro_settings');
    }
};
