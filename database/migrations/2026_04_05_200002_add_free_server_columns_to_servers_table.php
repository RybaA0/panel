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
        Schema::table('servers', function (Blueprint $table) {
            $table->boolean('is_free_server')->default(false)->after('status');
            $table->unsignedBigInteger('free_package_id')->nullable()->after('is_free_server');
            $table->timestamp('expire_date')->nullable()->after('free_package_id');
            $table->integer('renew_count')->default(0)->after('expire_date');
            
            $table->foreign('free_package_id')->references('id')->on('free_packages')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('servers', function (Blueprint $table) {
            $table->dropForeign(['free_package_id']);
            $table->dropColumn(['is_free_server', 'free_package_id', 'expire_date', 'renew_count']);
        });
    }
};