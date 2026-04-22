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
        // Insert default settings for GZ Plugin Installer
        $settings = [
            'gzplugin_installer:enabled' => '0',
            'gzplugin_installer:allowed_eggs' => '',
            'gzplugin_installer:provider_modrinth' => '1',
            'gzplugin_installer:provider_spigotmc' => '1',
            'gzplugin_installer:provider_hangar' => '1',
            'gzplugin_installer:provider_curseforge' => '0',
            'gzplugin_installer:curseforge_api_key' => '',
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
            'gzplugin_installer:enabled',
            'gzplugin_installer:allowed_eggs',
            'gzplugin_installer:provider_modrinth',
            'gzplugin_installer:provider_spigotmc',
            'gzplugin_installer:provider_hangar',
            'gzplugin_installer:provider_curseforge',
            'gzplugin_installer:curseforge_api_key',
        ])->delete();
    }
};