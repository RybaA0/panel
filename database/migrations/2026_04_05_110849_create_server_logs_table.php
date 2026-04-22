<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateServerLogsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('server_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('server_id')->index();
            $table->enum('level', ['info', 'warning', 'error', 'critical'])->default('error');
            $table->string('type')->index(); // crash, missing_files, wings_error, network_error, startup_failed
            $table->text('message');
            $table->json('details')->nullable();
            $table->timestamp('timestamp')->useCurrent()->index();

            $table->foreign('server_id')->references('id')->on('servers')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('server_logs');
    }
}
