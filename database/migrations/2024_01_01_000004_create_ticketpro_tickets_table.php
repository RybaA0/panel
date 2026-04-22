<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticketpro_tickets', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->unsignedBigInteger('department_id');
            $table->unsignedBigInteger('status_id');
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->string('subject');
            $table->boolean('created_by_admin')->default(false);
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('department_id')->references('id')->on('ticketpro_departments')->onDelete('cascade');
            $table->foreign('status_id')->references('id')->on('ticketpro_statuses')->onDelete('cascade');

            $table->index('user_id');
            $table->index('status_id');
            $table->index('department_id');
            $table->index('priority');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticketpro_tickets');
    }
};
