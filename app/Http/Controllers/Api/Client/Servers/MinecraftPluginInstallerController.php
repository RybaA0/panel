<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Illuminate\Validation\Rule;
use Pterodactyl\Models\Permission;
use Pterodactyl\Models\ServerLog;
use Pterodactyl\Exceptions\DisplayException;
use Illuminate\Auth\Access\AuthorizationException;
use Pterodactyl\Repositories\Wings\DaemonFileRepository;
use Pterodactyl\Services\Minecraft\MinecraftSoftwareService;
use Pterodactyl\Services\Minecraft\Plugins\HangarPluginService;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;
use Pterodactyl\Services\Minecraft\Plugins\ModrinthPluginService;
use Pterodactyl\Services\Minecraft\Plugins\SpigotMCPluginService;
use Pterodactyl\Services\Minecraft\Plugins\CurseForgePluginService;
use Pterodactyl\Services\Minecraft\Plugins\MinecraftPluginProvider;
use Pterodactyl\Services\Discord\DiscordNotificationService;
use Pterodactyl\Contracts\Repository\SettingsRepositoryInterface;
use Pterodactyl\Services\Activity\ActivityLogService;

class MinecraftPluginInstallerController extends ClientApiController
{
    private const MANIFEST_PATH = '/plugins/.installed_plugins.json';

    /**
     * MinecraftPluginInstallerController constructor.
     */
    public function __construct(
        private DaemonFileRepository $daemonFileRepository,
        private SettingsRepositoryInterface $settings,
        private ActivityLogService $activity
    ) {
        parent::__construct();
    }

    /**
     * Get plugin installer settings.
     */
    public function getSettings(Request $request, Server $server): array
    {
        if (!$request->user()->can(Permission::ACTION_FILE_READ, $server)) {
            throw new AuthorizationException();
        }

        $enabled = $this->settings->get('gzplugin_installer:enabled', '0');
        $allowedEggs = $this->settings->get('gzplugin_installer:allowed_eggs', '');
        
        // Get provider statuses
        $providers = [];
        foreach (MinecraftPluginProvider::cases() as $provider) {
            $providerKey = strtolower($provider->value);
            $providerEnabled = $this->settings->get("gzplugin_installer:provider_{$providerKey}", '1');
            
            $providers[] = [
                'name' => $provider->value,
                'enabled' => $providerEnabled === '1' || $providerEnabled === 1 || $providerEnabled === true,
            ];
        }

        $allowedEggIds = !empty($allowedEggs) ? array_map('intval', array_map('trim', explode(',', $allowedEggs))) : [];
        
        $isEnabled = ($enabled === '1' || $enabled === 1 || $enabled === true);
        $isEggAllowed = empty($allowedEggIds) || in_array($server->egg_id, $allowedEggIds, true);

        return [
            'enabled' => $isEnabled && $isEggAllowed,
            'allowed_eggs' => $allowedEggIds,
            'providers' => $providers,
        ];
    }

    /**
     * Check if GZ Plugin Installer is enabled and server egg is allowed.
     */
    private function checkSystemEnabled(Server $server): void
    {
        // Check if system is enabled
        $enabled = $this->settings->get('gzplugin_installer:enabled', '0');
        if ($enabled !== '1' && $enabled !== 1 && $enabled !== true) {
            throw new DisplayException('GZ Plugin Installer is currently disabled.');
        }

        // Check if server egg is allowed
        $allowedEggs = $this->settings->get('gzplugin_installer:allowed_eggs', '');
        if (!empty($allowedEggs)) {
            $allowedEggIds = array_map('trim', explode(',', $allowedEggs));
            if (!in_array((string)$server->egg_id, $allowedEggIds, true)) {
                throw new DisplayException('Plugin installer is not available for this server type.');
            }
        }
    }

    /**
     * Check if provider is enabled.
     */
    private function checkProviderEnabled(MinecraftPluginProvider $provider): void
    {
        $providerKey = strtolower($provider->value);
        $enabled = $this->settings->get("gzplugin_installer:provider_{$providerKey}", '1');
        
        if ($enabled !== '1' && $enabled !== 1 && $enabled !== true) {
            throw new DisplayException("Provider {$provider->value} is currently disabled.");
        }
    }

    /**
     * Read the installed plugins manifest from the server.
     */
    private function readManifest(Server $server): array
    {
        try {
            $content = $this->daemonFileRepository->setServer($server)->getContent(self::MANIFEST_PATH);
            $data = json_decode($content, true);
            return is_array($data) ? $data : [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Write the installed plugins manifest to the server.
     */
    private function writeManifest(Server $server, array $manifest): void
    {
        $this->daemonFileRepository->setServer($server)->putContent(
            self::MANIFEST_PATH,
            json_encode(array_values($manifest), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }

    /**
     * Returns searched Minecraft plugins.
     */
    public function index(Request $request, Server $server): array
    {
        if (!$request->user()->can(Permission::ACTION_FILE_READ, $server)) {
            throw new AuthorizationException();
        }

        $this->checkSystemEnabled($server);

        $validated = $request->validate([
            'provider' => ['required', Rule::enum(MinecraftPluginProvider::class)],
            'page' => 'required|numeric|integer|min:1',
            'page_size' => 'required|numeric|integer|max:50', 
            'search_query' => 'nullable|string',
            'minecraft_version' => 'nullable|string',
            'plugin_loader' => 'nullable|string',
            'sort' => 'nullable|string',
        ]);

        $provider = MinecraftPluginProvider::from($validated['provider']);
        $this->checkProviderEnabled($provider);

        $page = (int) $validated['page'];
        $pageSize = (int) $validated['page_size'];
        $searchQuery = $validated['search_query'] ?? '';
        $minecraftVersion = $validated['minecraft_version'] ?? '';
        $pluginLoader = $validated['plugin_loader'] ?? '';
        $sort = $validated['sort'] ?? 'relevance';

        $service = $this->getPluginService($provider);
        if ($provider === MinecraftPluginProvider::Hangar) {
            $pageSize = min($pageSize, $service::MAX_PAGE_SIZE);
        }

        $data = $service->search(compact('searchQuery', 'pageSize', 'page', 'minecraftVersion', 'pluginLoader', 'sort'));

        $plugins = $data['data'];

        return [
            'object' => 'list',
            'data' => $plugins,
            'meta' => [
                'pagination' => [
                    'total' => $data['total'],
                    'count' => count($plugins),
                    'per_page' => $pageSize,
                    'current_page' => $page,
                    'total_pages' => ceil($data['total'] / $pageSize),
                    'links' => [],
                ],
            ],
        ];
    }

    /**
     * Returns a plugin's installable versions.
     */
    public function versions(Request $request, Server $server, string $pluginId): array
    {
        if (!$request->user()->can(Permission::ACTION_FILE_READ, $server)) {
            throw new AuthorizationException();
        }

        $this->checkSystemEnabled($server);

        $validated = $request->validate([
            'provider' => ['required', Rule::enum(MinecraftPluginProvider::class)],
            'plugin_loader' => 'nullable|string',
            'minecraft_version' => 'nullable|string',
        ]);

        $provider = MinecraftPluginProvider::from($validated['provider']);
        $this->checkProviderEnabled($provider);

        $pluginLoader = $validated['plugin_loader'] ?? null;
        $minecraftVersion = $validated['minecraft_version'] ?? null;

        $service = $this->getPluginService($provider);

        
        $pluginDetails = $service->getPluginDetails($pluginId);
        $versions = $service->versions($pluginId, $pluginLoader, $minecraftVersion);

        return [
            'project' => $pluginDetails,
            'versions' => $versions,
        ];
    }

    protected function getPluginService(MinecraftPluginProvider $provider)
    {
        $class = match ($provider) {
            MinecraftPluginProvider::CurseForge => CurseForgePluginService::class,
            MinecraftPluginProvider::Hangar => HangarPluginService::class,
            MinecraftPluginProvider::Modrinth => ModrinthPluginService::class,
            MinecraftPluginProvider::SpigotMC => SpigotMCPluginService::class,
        };

        return app($class);
    }

    /**
     * Install a plugin.
     */
    public function install(Request $request, Server $server)
    {
        if (!$request->user()->can(Permission::ACTION_FILE_CREATE, $server)) {
            throw new AuthorizationException();
        }

        $this->checkSystemEnabled($server);

        $validated = $request->validate([
            'provider' => ['required', Rule::enum(MinecraftPluginProvider::class)],
            'plugin_id' => 'required|string',
            'version' => 'required|string',
            'plugin_name' => 'nullable|string',
            'plugin_icon' => 'nullable|string',
            'plugin_author' => 'nullable|string',
        ]);
        
        $provider = MinecraftPluginProvider::from($validated['provider']);
        $this->checkProviderEnabled($provider);

        $pluginId = $validated['plugin_id'];
        $versionId = $validated['version'];
        $pluginName = $validated['plugin_name'] ?? $pluginId;

        $service = $this->getPluginService($provider);
        $downloadDetails = $service->getDownloadDetails($pluginId, $versionId);

        // Check if manual download is required
        if (isset($downloadDetails['requiresManualDownload']) && $downloadDetails['requiresManualDownload']) {
            throw new DisplayException('This plugin requires manual download. Please visit: ' . $downloadDetails['downloadUrl']);
        }

        try {
            
            $pullOptions = [
                'foreground' => true,
                'filename' => $downloadDetails['fileName'] ?? null,
            ];
            
            
            if (isset($downloadDetails['use_header'])) {
                $pullOptions['use_header'] = $downloadDetails['use_header'];
            } else {
                $pullOptions['use_header'] = true;
            }
            
            
            foreach ($downloadDetails as $key => $value) {
                if (!in_array($key, ['downloadUrl', 'fileName', 'use_header', 'requiresManualDownload'])) {
                    $pullOptions[$key] = $value;
                }
            }
            
            
            logger()->info('Attempting to download plugin', [
                'provider' => $provider->value,
                'plugin_id' => $pluginId,
                'version_id' => $versionId,
                'download_url' => $downloadDetails['downloadUrl'],
                'file_name' => $downloadDetails['fileName'] ?? null,
            ]);
            
            $this->daemonFileRepository->setServer($server)->pull(
                $downloadDetails['downloadUrl'],
                '/plugins',
                $pullOptions
            );
        } catch (\Exception $e) {
            
            logger()->error('Failed to download plugin', [
                'provider' => $provider->value,
                'plugin_id' => $pluginId,
                'version_id' => $versionId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            throw new DisplayException('Failed to download plugin automatically. Please download manually at: ' . $downloadDetails['downloadUrl']);
        }

        // Save to installed plugins manifest
        $fileName = $downloadDetails['fileName'] ?? null;
        $isUpdate = false;
        try {
            $manifest = $this->readManifest($server);

            // Remove old entry for this plugin if exists (update scenario)
            $oldFileName = null;
            $manifest = array_filter($manifest, function ($entry) use ($pluginId, $provider, &$oldFileName, &$isUpdate) {
                if ((string) ($entry['plugin_id'] ?? '') === (string) $pluginId && ($entry['provider'] ?? '') === $provider->value) {
                    $oldFileName = $entry['file_name'] ?? null;
                    $isUpdate = true;
                    return false;
                }
                return true;
            });

            // If updating and old file differs, delete old file
            if ($oldFileName && $oldFileName !== $fileName) {
                try {
                    $this->daemonFileRepository->setServer($server)->deleteFiles('/plugins', [$oldFileName]);
                } catch (\Exception $e) {
                    logger()->warning('Failed to delete old plugin file during update', ['file' => $oldFileName, 'error' => $e->getMessage()]);
                }
            }

            $manifest[] = [
                'plugin_id' => $pluginId,
                'provider' => $provider->value,
                'version_id' => $versionId,
                'plugin_name' => $pluginName,
                'plugin_icon' => $validated['plugin_icon'] ?? '',
                'plugin_author' => $validated['plugin_author'] ?? '',
                'file_name' => $fileName,
                'installed_at' => now()->toIso8601String(),
            ];

            $this->writeManifest($server, $manifest);
        } catch (\Exception $e) {
            logger()->warning('Failed to update installed plugins manifest', ['error' => $e->getMessage()]);
        }

        // Log activity
        $action = $isUpdate ? 'plugin:updated' : 'plugin:installed';
        $this->activity
            ->subject($server)
            ->event($action)
            ->property('plugin', [
                'id' => $pluginId,
                'name' => $pluginName,
                'version' => $versionId,
                'provider' => $provider->value,
                'file_name' => $fileName,
            ])
            ->log("{$pluginName} from {$provider->value}");

        // Log to ServerLog for notifications
        try {
            ServerLog::create([
                'server_id' => $server->id,
                'level' => ServerLog::LEVEL_INFO,
                'type' => $isUpdate ? ServerLog::TYPE_PLUGIN_UPDATED : ServerLog::TYPE_PLUGIN_INSTALLED,
                'message' => $isUpdate
                    ? "Plugin '{$pluginName}' został zaktualizowany do wersji {$versionId}"
                    : "Plugin '{$pluginName}' został zainstalowany (wersja {$versionId})",
                'details' => [
                    'plugin_id' => $pluginId,
                    'plugin_name' => $pluginName,
                    'version' => $versionId,
                    'provider' => $provider->value,
                    'file_name' => $fileName,
                    'user_id' => $request->user()->id,
                    'username' => $request->user()->username,
                ],
                'timestamp' => now(),
            ]);
        } catch (\Exception $e) {
            logger()->warning('Failed to create ServerLog entry for plugin installation', ['error' => $e->getMessage()]);
        }

        // Send Discord notification (if Discord is globally enabled)
        try {
            app(DiscordNotificationService::class)->sendPluginNotification(
                $isUpdate ? 'updated' : 'installed',
                $server,
                $request->user(),
                $pluginName,
                $versionId,
                $provider->value
            );
        } catch (\Exception $e) {
            logger()->warning('Failed to send Discord notification for plugin installation', ['error' => $e->getMessage()]);
        }

        return response()->noContent();
    }

    /**
     * Get list of installed plugins from manifest.
     */
    public function getInstalledPlugins(Request $request, Server $server): array
    {
        if (!$request->user()->can(Permission::ACTION_FILE_READ, $server)) {
            throw new AuthorizationException();
        }

        $this->checkSystemEnabled($server);

        $manifest = $this->readManifest($server);

        // Verify file existence — auto-remove entries whose files were manually deleted
        try {
            $files = $this->daemonFileRepository->setServer($server)->getDirectory('/plugins');
            $existingFiles = collect($files)->pluck('name')->all();
            $originalCount = count($manifest);

            $manifest = array_filter($manifest, function ($entry) use ($existingFiles) {
                $fileName = $entry['file_name'] ?? '';
                return $fileName === '' || in_array($fileName, $existingFiles);
            });

            if (count($manifest) < $originalCount) {
                try {
                    $this->writeManifest($server, $manifest);
                } catch (\Exception $e) {
                    logger()->warning('Failed to auto-clean installed plugins manifest', ['error' => $e->getMessage()]);
                }
            }
        } catch (\Exception $e) {
            logger()->warning('Failed to list /plugins directory for file verification', ['error' => $e->getMessage()]);
        }

        // Enrich with latest version info
        $enriched = [];
        foreach ($manifest as $entry) {
            $pluginId = $entry['plugin_id'] ?? '';
            $providerStr = $entry['provider'] ?? 'modrinth';
            $latestVersionId = null;
            $latestVersionName = null;

            try {
                $provider = MinecraftPluginProvider::from($providerStr);
                $service = $this->getPluginService($provider);
                $versions = $service->versions($pluginId);
                if (!empty($versions)) {
                    $latestVersionId = $versions[0]['id'] ?? null;
                    $latestVersionName = $versions[0]['name'] ?? null;
                }
            } catch (\Exception $e) {
                // ignore
            }

            $enriched[] = [
                'plugin_id' => $pluginId,
                'provider' => $providerStr,
                'version_id' => $entry['version_id'] ?? '',
                'plugin_name' => $entry['plugin_name'] ?? '',
                'plugin_icon' => $entry['plugin_icon'] ?? '',
                'plugin_author' => $entry['plugin_author'] ?? '',
                'file_name' => $entry['file_name'] ?? '',
                'installed_at' => $entry['installed_at'] ?? '',
                'latest_version_id' => $latestVersionId,
                'latest_version_name' => $latestVersionName,
                'has_update' => $latestVersionId && (string) $latestVersionId !== (string) ($entry['version_id'] ?? ''),
            ];
        }

        return ['data' => $enriched];
    }

    /**
     * Remove an installed plugin.
     */
    public function removePlugin(Request $request, Server $server, string $pluginId)
    {
        if (!$request->user()->can(Permission::ACTION_FILE_DELETE, $server)) {
            throw new AuthorizationException();
        }

        $this->checkSystemEnabled($server);

        $validated = $request->validate([
            'provider' => 'nullable|string',
        ]);
        $providerStr = $validated['provider'] ?? '';

        $manifest = $this->readManifest($server);
        $fileToDelete = null;
        $pluginName = '';

        $manifest = array_filter($manifest, function ($entry) use ($pluginId, $providerStr, &$fileToDelete, &$pluginName) {
            if ((string) ($entry['plugin_id'] ?? '') === (string) $pluginId && (empty($providerStr) || ($entry['provider'] ?? '') === $providerStr)) {
                $fileToDelete = $entry['file_name'] ?? null;
                $pluginName = $entry['plugin_name'] ?? $pluginId;
                return false;
            }
            return true;
        });

        // Delete the actual plugin file
        if ($fileToDelete) {
            try {
                $this->daemonFileRepository->setServer($server)->deleteFiles('/plugins', [$fileToDelete]);
            } catch (\Exception $e) {
                logger()->warning('Failed to delete plugin file', ['file' => $fileToDelete, 'error' => $e->getMessage()]);
            }
        }

        // Update manifest
        try {
            $this->writeManifest($server, $manifest);
        } catch (\Exception $e) {
            throw new DisplayException('Failed to update installed plugins manifest.');
        }

        // Log activity
        $this->activity
            ->subject($server)
            ->event('plugin:removed')
            ->property('plugin', [
                'id' => $pluginId,
                'name' => $pluginName,
                'provider' => $providerStr,
                'file_name' => $fileToDelete,
            ])
            ->log("{$pluginName} from {$providerStr}");

        // Log to ServerLog for notifications
        try {
            ServerLog::create([
                'server_id' => $server->id,
                'level' => ServerLog::LEVEL_INFO,
                'type' => ServerLog::TYPE_PLUGIN_REMOVED,
                'message' => "Plugin '{$pluginName}' został usunięty",
                'details' => [
                    'plugin_id' => $pluginId,
                    'plugin_name' => $pluginName,
                    'provider' => $providerStr,
                    'file_name' => $fileToDelete,
                    'user_id' => $request->user()->id,
                    'username' => $request->user()->username,
                ],
                'timestamp' => now(),
            ]);
        } catch (\Exception $e) {
            logger()->warning('Failed to create ServerLog entry for plugin removal', ['error' => $e->getMessage()]);
        }

        // Send Discord notification (if Discord is globally enabled)
        try {
            app(DiscordNotificationService::class)->sendPluginNotification(
                'removed',
                $server,
                $request->user(),
                $pluginName,
                null,
                $providerStr
            );
        } catch (\Exception $e) {
            logger()->warning('Failed to send Discord notification for plugin removal', ['error' => $e->getMessage()]);
        }

        return response()->noContent();
    }

    /**
     * Returns normalized mod versions from `plugins/` hashes.
     *
     * @return array{identified: array<array{id: string, project_id: string, name: string, provider: string}>, other: array<string>}
     */
    public function getInstalledPluginsVersions(Server $server, MinecraftSoftwareService $minecraftSoftwareService): array
    {
        return $minecraftSoftwareService->setServer($server)->getInstalledProjectsVersions('plugins');
    }

    /**
     * Get Minecraft versions for filtering.
     */
    public function getMinecraftVersions(Request $request, Server $server): array
    {
        $this->checkSystemEnabled($server);

        $validated = $request->validate([
            'provider' => ['required', Rule::enum(MinecraftPluginProvider::class)],
        ]);

        $provider = MinecraftPluginProvider::from($validated['provider']);
        $this->checkProviderEnabled($provider);

        $service = $this->getPluginService($provider);

        return $service->getMinecraftVersions();
    }

    /**
     * Get plugin loaders for filtering.
     */
    public function getPluginLoaders(Request $request, Server $server): array
    {
        $this->checkSystemEnabled($server);

        $validated = $request->validate([
            'provider' => ['required', Rule::enum(MinecraftPluginProvider::class)],
        ]);

        $provider = MinecraftPluginProvider::from($validated['provider']);
        $this->checkProviderEnabled($provider);

        $service = $this->getPluginService($provider);

        return $service->getPluginLoaders();
    }

    /**
     * Get the server's Minecraft version from environment variables.
     */
    public function getServerMinecraftVersion(Request $request, Server $server): array
    {
        if (!$request->user()->can(Permission::ACTION_FILE_READ, $server)) {
            throw new AuthorizationException();
        }

        $this->checkSystemEnabled($server);

        // Try to find Minecraft version from server variables
        $minecraftVersion = null;
        
        // Common Minecraft version variable names
        $versionVars = ['MINECRAFT_VERSION', 'MC_VERSION', 'VANILLA_VERSION', 'SERVER_VERSION'];
        
        foreach ($versionVars as $varName) {
            $variable = $server->variables()->where('env_variable', $varName)->first();
            if ($variable && !empty($variable->server_value)) {
                $minecraftVersion = $variable->server_value;
                break;
            }
        }

        return [
            'minecraft_version' => $minecraftVersion,
            'detected_from' => $minecraftVersion ? 'server_variables' : null,
        ];
    }
}