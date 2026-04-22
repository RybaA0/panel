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
        Schema::table('gz_subdomain_domains', function (Blueprint $table) {
            $table->string('target_hostname')->nullable()->after('protocol_type')
                ->comment('Default target hostname for SRV records (e.g., node1.ngzhost.pl)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gz_subdomain_domains', function (Blueprint $table) {
            $table->dropColumn('target_hostname');
        });
    }
};