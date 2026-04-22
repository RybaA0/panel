<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAdminLogsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('admin_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('admin_id')->nullable();
            $table->string('admin_username', 255);
            $table->string('action', 100)->index();
            $table->string('action_category', 50)->index();
            $table->text('description');
            $table->string('ip_address', 45);
            $table->text('user_agent')->nullable();
            $table->string('url', 500);
            $table->string('method', 10);
            $table->json('details')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->foreign('admin_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_logs');
    }
}