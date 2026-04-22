<?php

namespace Pterodactyl\Http\ViewComposers;

use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Services\Helpers\AssetHashService;

class AssetComposer
{
    /**
     * AssetComposer constructor.
     */
    public function __construct(private AssetHashService $assetHashService)
    {
    }

    /**
     * Provide access to the asset service in the views.
     */
    public function compose(View $view): void
    {
        // Get GPanel AI settings from database
        $gpanelAiEnabled = DB::table('settings')
            ->where('key', 'settings::gzteam:gpanel_ai:enabled')
            ->value('value');
        $gpanelAiLanguage = DB::table('settings')
            ->where('key', 'settings::gzteam:gpanel_ai:language')
            ->value('value');

        // Get GZ Free Servers settings from database
        $gzfreeEnabled = DB::table('settings')
            ->where('key', 'settings::gzteam:gzfree_servers:enabled')
            ->value('value');
        $gzfreeLimitPerUser = DB::table('settings')
            ->where('key', 'settings::gzteam:gzfree_servers:limit_per_user')
            ->value('value');
        $gzfreeDurationHours = DB::table('settings')
            ->where('key', 'settings::gzteam:gzfree_servers:server_duration_hours')
            ->value('value');

        // Get GZ Subdomain settings from database
        $gzsubdomainEnabled = DB::table('settings')
            ->where('key', 'gzsubdomain:enabled')
            ->value('value');

        // Get GZ Plugin Installer settings from database
        $gzpluginInstallerEnabled = DB::table('settings')
            ->where('key', 'gzplugin_installer:enabled')
            ->value('value');

        $view->with('asset', $this->assetHashService);
        $view->with('siteConfiguration', [
            'name' => config('app.name') ?? 'Pterodactyl',
            'locale' => config('app.locale') ?? 'en',
            'recaptcha' => [
                'enabled' => config('recaptcha.enabled', false),
                'siteKey' => config('recaptcha.website_key') ?? '',
            ],
            'gpanelAi' => [
                'enabled' => $gpanelAiEnabled === '1' || $gpanelAiEnabled === 1 || $gpanelAiEnabled === true,
                'language' => $gpanelAiLanguage ?? 'English',
            ],
            'gzfreeServers' => [
                'enabled' => $gzfreeEnabled === '1' || $gzfreeEnabled === 1 || $gzfreeEnabled === true,
                'limitPerUser' => $gzfreeLimitPerUser ? (int)$gzfreeLimitPerUser : 1,
                'durationHours' => $gzfreeDurationHours ? (int)$gzfreeDurationHours : 5,
            ],
            'gzsubdomain' => [
                'enabled' => $gzsubdomainEnabled === '1' || $gzsubdomainEnabled === 1 || $gzsubdomainEnabled === true,
            ],
            'gzpluginInstaller' => [
                'enabled' => $gzpluginInstallerEnabled === '1' || $gzpluginInstallerEnabled === 1 || $gzpluginInstallerEnabled === true,
            ],
        ]);
    }
}
