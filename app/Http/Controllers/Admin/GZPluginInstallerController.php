<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\View\View;
use Illuminate\Http\Request;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\AdminLog;
use Illuminate\Http\RedirectResponse;
use Prologue\Alerts\AlertsMessageBag;
use Illuminate\Contracts\Console\Kernel;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Contracts\Repository\SettingsRepositoryInterface;

class GZPluginInstallerController extends Controller
{
    public function __construct(
        private AlertsMessageBag $alert,
        private Kernel $kernel,
        private SettingsRepositoryInterface $settings,
    ) {
    }

    /**
     * Display GZ Plugin Installer settings page.
     */
    public function index(): View
    {
        $enabled = $this->settings->get('gzplugin_installer:enabled', '0');
        $allowedEggs = $this->settings->get('gzplugin_installer:allowed_eggs', '');
        
        // Provider settings
        $modrinthEnabled = $this->settings->get('gzplugin_installer:provider_modrinth', '1');
        $spigotmcEnabled = $this->settings->get('gzplugin_installer:provider_spigotmc', '1');
        $hangarEnabled = $this->settings->get('gzplugin_installer:provider_hangar', '1');
        $curseforgeEnabled = $this->settings->get('gzplugin_installer:provider_curseforge', '0');
        $curseforgeApiKey = $this->settings->get('gzplugin_installer:curseforge_api_key', '');

        // Get all eggs for the selection
        $eggs = Egg::with('nest')->orderBy('name')->get();

        // Parse allowed egg IDs
        $allowedEggIds = [];
        if (!empty($allowedEggs)) {
            $allowedEggIds = array_map('intval', array_filter(explode(',', $allowedEggs)));
        }

        return view('admin.gzplugininstaller.index', [
            'enabled' => $enabled === '1' || $enabled === 1 || $enabled === true,
            'allowed_eggs' => $allowedEggIds,
            'modrinth_enabled' => $modrinthEnabled === '1' || $modrinthEnabled === 1 || $modrinthEnabled === true,
            'spigotmc_enabled' => $spigotmcEnabled === '1' || $spigotmcEnabled === 1 || $spigotmcEnabled === true,
            'hangar_enabled' => $hangarEnabled === '1' || $hangarEnabled === 1 || $hangarEnabled === true,
            'curseforge_enabled' => $curseforgeEnabled === '1' || $curseforgeEnabled === 1 || $curseforgeEnabled === true,
            'curseforge_api_key' => $curseforgeApiKey,
            'eggs' => $eggs,
        ]);
    }

    /**
     * Update GZ Plugin Installer settings.
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'enabled' => 'required|boolean',
            'allowed_eggs' => 'nullable|array',
            'allowed_eggs.*' => 'integer|exists:eggs,id',
            'provider_modrinth' => 'required|boolean',
            'provider_spigotmc' => 'required|boolean',
            'provider_hangar' => 'required|boolean',
            'provider_curseforge' => 'required|boolean',
            'curseforge_api_key' => 'nullable|string|max:255',
        ]);

        // Validate at least one provider is enabled if system is enabled
        if ($validated['enabled']) {
            $anyProviderEnabled = $validated['provider_modrinth'] || 
                                  $validated['provider_spigotmc'] || 
                                  $validated['provider_hangar'] || 
                                  $validated['provider_curseforge'];
            
            if (!$anyProviderEnabled) {
                $this->alert->danger('At least one plugin provider must be enabled when GZ Plugin Installer is enabled.')->flash();
                return redirect()->route('admin.gzplugininstaller.index');
            }
        }

        // Convert allowed eggs array to comma-separated string
        $allowedEggsString = '';
        if (!empty($validated['allowed_eggs'])) {
            $allowedEggsString = implode(',', $validated['allowed_eggs']);
        }

        // Save settings
        $this->settings->set('gzplugin_installer:enabled', $validated['enabled'] ? '1' : '0');
        $this->settings->set('gzplugin_installer:allowed_eggs', $allowedEggsString);
        $this->settings->set('gzplugin_installer:provider_modrinth', $validated['provider_modrinth'] ? '1' : '0');
        $this->settings->set('gzplugin_installer:provider_spigotmc', $validated['provider_spigotmc'] ? '1' : '0');
        $this->settings->set('gzplugin_installer:provider_hangar', $validated['provider_hangar'] ? '1' : '0');
        $this->settings->set('gzplugin_installer:provider_curseforge', $validated['provider_curseforge'] ? '1' : '0');
        $this->settings->set('gzplugin_installer:curseforge_api_key', $validated['curseforge_api_key'] ?? '');

        // Log admin action
        AdminLog::create([
            'user_id' => auth()->id(),
            'category' => 'gzplugininstaller',
            'action' => 'settings.updated',
            'metadata' => [
                'enabled' => $validated['enabled'],
                'allowed_eggs_count' => count($validated['allowed_eggs'] ?? []),
                'providers' => [
                    'modrinth' => $validated['provider_modrinth'],
                    'spigotmc' => $validated['provider_spigotmc'],
                    'hangar' => $validated['provider_hangar'],
                    'curseforge' => $validated['provider_curseforge'],
                ],
                'curseforge_api_key_set' => !empty($validated['curseforge_api_key']),
            ],
        ]);

        $this->kernel->call('queue:restart');
        $this->alert->success('GZ Plugin Installer settings have been updated successfully.')->flash();

        return redirect()->route('admin.gzplugininstaller.index');
    }
}