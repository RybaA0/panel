<?php

use Illuminate\Database\Migrations\Migration;
use Pterodactyl\Models\Setting;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Insert default settings for GZ Subdomain
        $settings = [
            'gzsubdomain:enabled' => '0',
            'gzsubdomain:cloudflare_api_token' => '',
            'gzsubdomain:max_per_server' => '3',
            'gzsubdomain:max_per_user' => '5',
            'gzsubdomain:discord_notifications' => '1',
        ];

        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Setting::whereIn('key', [
            'gzsubdomain:enabled',
            'gzsubdomain:cloudflare_api_token',
            'gzsubdomain:max_per_server',
            'gzsubdomain:max_per_user',
            'gzsubdomain:discord_notifications',
        ])->delete();
    }
};