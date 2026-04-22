<?php

namespace Pterodactyl\Http\Controllers\Api\Client;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\FreePackage;
use Pterodactyl\Transformers\Api\Client\FreePackageTransformer;
use Pterodactyl\Services\Servers\ServerCreationService;
use Pterodactyl\Services\Servers\ServerDeletionService;
use Pterodactyl\Exceptions\DisplayException;

class GzFreeServersController extends ClientApiController
{
    /**
     * GzFreeServersController constructor.
     */
    public function __construct(
        private ServerCreationService $creationService,
        private ServerDeletionService $deletionService
    ) {
        parent::__construct();
    }

    /**
     * Get available free server packages.
     */
    public function getPackages(Request $request): array
    {
        // Check if system is enabled in database (Admin Panel format)
        $enabled = \Illuminate\Support\Facades\DB::table('settings')
            ->where('key', 'settings::gzteam:gzfree_servers:enabled')
            ->value('value');
        $systemEnabled = $enabled === 'true' || $enabled === '1' || $enabled === 1 || $enabled === true;

        if (!$systemEnabled) {
            throw new DisplayException('Free servers system is currently disabled.');
        }

        $packages = FreePackage::where('is_active', true)->get();

        return $this->fractal->collection($packages)
            ->transformWith(FreePackageTransformer::class)
            ->toArray();
    }

    /**
     * Get user information about free servers.
     */
    public function getUserInfo(Request $request): JsonResponse
    {
        $user = $request->user();
        
        // Get settings from database (Admin Panel format)
        $enabled = \Illuminate\Support\Facades\DB::table('settings')
            ->where('key', 'settings::gzteam:gzfree_servers:enabled')
            ->value('value');
        $systemEnabled = $enabled === 'true' || $enabled === '1' || $enabled === 1 || $enabled === true;
        
        $limit = \Illuminate\Support\Facades\DB::table('settings')
            ->where('key', 'settings::gzteam:gzfree_servers:limit_per_user')
            ->value('value');
        $defaultLimit = $limit ? (int)$limit : 1;
        
        $duration = \Illuminate\Support\Facades\DB::table('settings')
            ->where('key', 'settings::gzteam:gzfree_servers:server_duration_hours')
            ->value('value');
        $durationHours = $duration ? (int)$duration : 168;
        
        $maxRenewals = \Illuminate\Support\Facades\DB::table('settings')
            ->where('key', 'settings::gzteam:gzfree_servers:max_renewals')
            ->value('value');
        $maxRenewalsValue = $maxRenewals !== null ? (int)$maxRenewals : 0;

        return new JsonResponse([
            'system_enabled' => $systemEnabled,
            'can_create' => $systemEnabled && $user->canCreateFreeServer(),
            'free_servers_limit' => $user->free_servers_limit ?? $defaultLimit,
            'free_servers_used' => $user->getFreeServersCount(),
            'remaining' => $user->getRemainingFreeServerSlots(),
            'duration_hours' => $durationHours,
            'max_renewals' => $maxRenewalsValue,
        ]);
    }

    /**
     * Create a new free server.
     */
    public function createServer(Request $request): JsonResponse
    {
        $user = $request->user();
        
        // Check if system is enabled in database (Admin Panel format)
        $enabled = \Illuminate\Support\Facades\DB::table('settings')
            ->where('key', 'settings::gzteam:gzfree_servers:enabled')
            ->value('value');
        $systemEnabled = $enabled === 'true' || $enabled === '1' || $enabled === 1 || $enabled === true;

        if (!$systemEnabled) {
            throw new DisplayException('Free servers system is currently disabled.');
        }
        
        // Get duration from settings (Admin Panel format)
        $duration = \Illuminate\Support\Facades\DB::table('settings')
            ->where('key', 'settings::gzteam:gzfree_servers:server_duration_hours')
            ->value('value');
        $durationHours = $duration ? (int)$duration : 168;

        // Check if user can create
        if (!$user->canCreateFreeServer()) {
            throw new DisplayException('You have reached the maximum limit of free servers.');
        }

        // Validate request
        $validated = $request->validate([
            'package_id' => 'required|integer|exists:free_packages,id',
            'egg_id' => 'required|integer|exists:eggs,id',
            'name' => 'nullable|string|max:191',
        ]);

        $package = FreePackage::findOrFail($validated['package_id']);

        if (!$package->isAvailable()) {
            throw new DisplayException('Selected package is not available.');
        }

        if (!$package->hasEgg($validated['egg_id'])) {
            throw new DisplayException('Selected egg is not available in this package.');
        }

        // Get available node
        $nodeIds = $package->getNodeIdsArray();
        $node = \Pterodactyl\Models\Node::whereIn('id', $nodeIds)
            ->where('maintenance_mode', false)
            ->first();

        if (!$node) {
            throw new DisplayException('No available nodes for this package.');
        }

        // Get available allocation
        $allocation = \Pterodactyl\Models\Allocation::where('node_id', $node->id)
            ->whereNull('server_id')
            ->first();

        if (!$allocation) {
            throw new DisplayException('No available ports on the selected node.');
        }

        // Generate server name if not provided
        $serverName = $validated['name'] ?? 'Free Server ' . uniqid();

        // Calculate expiration date
        $expireDate = now()->addHours($durationHours);

        try {
            // Create server
            $server = $this->creationService->handle([
                'name' => $serverName,
                'owner_id' => $user->id,
                'egg_id' => $validated['egg_id'],
                'image' => $package->image,
                'startup' => '', // Will be filled by egg defaults
                'environment' => [],
                'memory' => $package->memory,
                'swap' => $package->swap,
                'disk' => $package->disk,
                'cpu' => $package->cpu,
                'io' => $package->io,
                'allocation_id' => $allocation->id,
                'allocation_additional' => [],
                'database_limit' => $package->database_limit,
                'allocation_limit' => $package->allocation_limit,
                'backup_limit' => $package->backup_limit,
                'start_on_completion' => false,
            ]);

            // Mark as free server
            $server->update([
                'is_free_server' => true,
                'free_package_id' => $package->id,
                'expire_date' => $expireDate,
                'renew_count' => 0,
            ]);

            // Update user stats
            $user->incrementFreeServersUsed();

            return new JsonResponse([
                'success' => true,
                'server_id' => $server->id,
                'server_uuid' => $server->uuid,
                'expires_at' => $expireDate->toIso8601String(),
                'message' => 'Free server created successfully!',
            ], 201);
        } catch (\Exception $e) {
            throw new DisplayException('Failed to create free server: ' . $e->getMessage());
        }
    }

    /**
     * Renew a free server.
     */
    public function renewServer(Request $request, string $server): JsonResponse
    {
        $user = $request->user();
        $server = Server::where('uuid', $server)->firstOrFail();

        // Check ownership
        if ($server->owner_id !== $user->id) {
            throw new DisplayException('You do not own this server.');
        }

        if (!$server->isFreeServer()) {
            throw new DisplayException('This is not a free server.');
        }

        if (!$server->canBeRenewed()) {
            throw new DisplayException('This server cannot be renewed anymore.');
        }

        if ($server->renewFreeServer()) {
            return new JsonResponse([
                'success' => true,
                'expires_at' => $server->expire_date->toIso8601String(),
                'renew_count' => $server->renew_count,
                'message' => 'Server renewed successfully!',
            ]);
        }

        throw new DisplayException('Failed to renew server.');
    }

    /**
     * Delete a free server.
     */
    public function deleteServer(Request $request, string $server): JsonResponse
    {
        $user = $request->user();
        $server = Server::where('uuid', $server)->firstOrFail();

        // Check ownership
        if ($server->owner_id !== $user->id) {
            throw new DisplayException('You do not own this server.');
        }

        if (!$server->isFreeServer()) {
            throw new DisplayException('This is not a free server.');
        }

        try {
            $this->deletionService->handle($server);
            
            // Update user stats
            $user->decrementFreeServersUsed();

            return new JsonResponse([
                'success' => true,
                'message' => 'Free server deleted successfully!',
            ]);
        } catch (\Exception $e) {
            throw new DisplayException('Failed to delete server: ' . $e->getMessage());
        }
    }
}