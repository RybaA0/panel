<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCustomPlansTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('custom_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('category_id');
            $table->text('image_url');
            $table->string('short_url');
            $table->integer('egg_id');
            
            // Ceny za zasoby
            $table->decimal('price_per_memory', 10, 2)->default(0); // Cena za 1 MB RAM
            $table->decimal('price_per_disk', 10, 2)->default(0); // Cena za 1 MB dysku
            $table->decimal('price_per_cpu', 10, 2)->default(0); // Cena za 1% CPU
            $table->decimal('price_per_database', 10, 2)->default(0); // Cena za 1 bazę danych
            $table->decimal('price_per_backup', 10, 2)->default(0); // Cena za 1 kopię zapasową
            $table->decimal('price_per_allocation', 10, 2)->default(0); // Cena za 1 IP/port
            
            // Limity minimalne i maksymalne
            $table->integer('min_memory')->default(512);
            $table->integer('max_memory')->default(16384);
            $table->integer('min_disk')->default(1024);
            $table->integer('max_disk')->default(102400);
            $table->integer('min_cpu')->default(50);
            $table->integer('max_cpu')->default(400);
            $table->integer('max_databases')->default(5);
            $table->integer('max_backups')->default(5);
            $table->integer('max_allocations')->default(5);
            
            // Opcje czasowe
            $table->integer('base_days')->default(60); // Bazowa ilość dni (np. 60)
            $table->decimal('price_per_day', 10, 2)->default(0); // Cena za każdy dodatkowy dzień
            
            $table->text('node_ids');
            $table->integer('hide')->default(0);
            $table->integer('sort');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('custom_plans');
    }
}