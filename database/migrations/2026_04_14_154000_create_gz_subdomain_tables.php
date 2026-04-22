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
        // Table for available domains configuration
        Schema::create('gz_subdomain_domains', function (Blueprint $table) {
            $table->id();
            $table->string('domain')->unique()->comment('Domain name (e.g., example.com)');
            $table->text('description')->nullable()->comment('Description of the domain');
            $table->string('cloudflare_zone_id')->nullable()->comment('Cloudflare Zone ID');
            $table->json('allowed_eggs')->nullable()->comment('Array of allowed egg IDs, null = all eggs');
            $table->enum('record_type', ['CNAME', 'SRV', 'A'])->default('CNAME')->comment('DNS record type');
            $table->string('protocol', 50)->nullable()->comment('For SRV records: _minecraft, _teamspeak, etc.');
            $table->string('protocol_type', 10)->default('tcp')->comment('tcp or udp');
            $table->boolean('is_active')->default(true)->comment('Whether domain is active');
            $table->timestamps();

            $table->index('is_active');
        });

        // Table for user subdomains
        Schema::create('gz_subdomains', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id')->comment('User who owns the subdomain');
            $table->unsignedInteger('server_id')->comment('Server the subdomain belongs to');
            $table->unsignedBigInteger('domain_id')->comment('Reference to gz_subdomain_domains');
            $table->string('subdomain')->comment('Subdomain name without domain (e.g., myserver)');
            $table->string('full_domain')->comment('Full domain (e.g., myserver.example.com)');
            $table->string('cloudflare_record_id')->nullable()->comment('Cloudflare DNS record ID');
            $table->string('target')->comment('Target IP or CNAME');
            $table->unsignedInteger('port')->nullable()->comment('Port for SRV records');
            $table->enum('status', ['active', 'pending', 'failed'])->default('pending')->comment('Subdomain status');
            $table->text('error_message')->nullable()->comment('Error message if status is failed');
            $table->timestamps();

            // Foreign keys
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('server_id')->references('id')->on('servers')->onDelete('cascade');
            $table->foreign('domain_id')->references('id')->on('gz_subdomain_domains')->onDelete('cascade');

            // Unique constraint: subdomain + domain_id combination must be unique
            $table->unique(['subdomain', 'domain_id'], 'unique_subdomain_domain');

            // Indexes for better query performance
            $table->index('server_id');
            $table->index('user_id');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gz_subdomains');
        Schema::dropIfExists('gz_subdomain_domains');
    }
};