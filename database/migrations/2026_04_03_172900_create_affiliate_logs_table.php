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
        Schema::create('affiliate_logs', function (Blueprint $table) {
            $table->id();
            $table->string('type', 12);
            $table->integer('owner_id')->nullable()->unsigned();
            $table->integer('user_id')->nullable()->unsigned();
            $table->decimal('total_amount');
            $table->decimal('reward_amount');
            $table->integer('reward_discount');
            $table->boolean('paid')->default(false);
            $table->timestamp('timestamp');

            $table->foreign('owner_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('affiliate_logs');
    }
};