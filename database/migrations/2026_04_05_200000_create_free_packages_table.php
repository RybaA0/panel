<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('free_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->text('image');
            $table->integer('memory');
            $table->integer('disk');
            $table->integer('cpu');
            $table->integer('swap');
            $table->integer('io')->default(500);
            $table->integer('database_limit')->default(0);
            $table->integer('allocation_limit')->default(0);
            $table->integer('backup_limit')->default(0);
            $table->text('node_ids');
            $table->text('egg_ids');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('free_packages');
    }
};