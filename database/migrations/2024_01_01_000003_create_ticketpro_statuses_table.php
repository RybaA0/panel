<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticketpro_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('color', 7)->default('#6b7280');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_closed_state')->default(false);
            $table->integer('display_order')->default(0);
            $table->timestamps();
        });

        DB::table('ticketpro_statuses')->insert([
            ['name' => 'Open', 'color' => '#22c55e', 'is_default' => true, 'is_closed_state' => false, 'display_order' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Pending', 'color' => '#f59e0b', 'is_default' => false, 'is_closed_state' => false, 'display_order' => 2, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Answered', 'color' => '#3b82f6', 'is_default' => false, 'is_closed_state' => false, 'display_order' => 3, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Closed', 'color' => '#6b7280', 'is_default' => false, 'is_closed_state' => true, 'display_order' => 4, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('ticketpro_statuses');
    }
};
