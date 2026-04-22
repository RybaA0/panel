<?php

namespace Pterodactyl\Console\Commands\Server;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Pterodactyl\Models\Server;
use Pterodactyl\Services\Servers\ServerDeletionService;
use Pterodactyl\Services\Servers\SuspensionService;

class ManageGzFreeServersCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'p:gzfreeservers:manage';

    /**
     * The console command description.
     */
    protected $description = 'Manage expired GZ Free Servers (suspend/delete)';

    /**
     * ManageGzFreeServersCommand constructor.
     */
    public function __construct(
        private SuspensionService $suspensionService,
        private ServerDeletionService $deletionService
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $config = config('pterodactyl.gzteam.gzfree_servers');

        if (!$config['enabled']) {
            $this->info('GZ Free Servers system is disabled. Skipping...');
            return 0;
        }

        $this->info('Starting GZ Free Servers management...');

        $suspended = $this->handleExpiredServers($config);
        $deleted = $this->handleServersToDelete($config);

        $this->info("Suspended: {$suspended} servers");
        $this->info("Deleted: {$deleted} servers");
        $this->info('GZ Free Servers management completed.');

        return 0;
    }

    /**
     * Handle expired free servers.
     */
    private function handleExpiredServers(array $config): int
    {
        $expiredServers = Server::where('is_free_server', true)
            ->where('expire_date', '<', Carbon::now())
            ->where('status', '!=', Server::STATUS_SUSPENDED)
            ->whereNull('deleted_at')
            ->get();

        $count = 0;

        foreach ($expiredServers as $server) {
            try {
                // If delete_after_hours is 0, delete immediately
                if ($config['delete_after_hours'] === 0) {
                    $this->deletionService->handle($server);
                    
                    // Update user stats
                    $server->user->decrementFreeServersUsed();
                    
                    $this->line("Deleted expired server: {$server->name} (ID: {$server->id})");
                } else {
                    // Suspend the server
                    $this->suspensionService->toggle($server, 'suspend');
                    $this->line("Suspended expired server: {$server->name} (ID: {$server->id})");
                }
                
                $count++;
            } catch (\Exception $e) {
                $this->error("Failed to process server {$server->id}: {$e->getMessage()}");
            }
        }

        return $count;
    }

    /**
     * Handle suspended servers that should be deleted.
     */
    private function handleServersToDelete(array $config): int
    {
        // Skip if delete_after_hours is 0 (immediate deletion)
        if ($config['delete_after_hours'] === 0) {
            return 0;
        }

        $deleteAfter = Carbon::now()->subHours($config['delete_after_hours']);

        $serversToDelete = Server::where('is_free_server', true)
            ->where('status', Server::STATUS_SUSPENDED)
            ->where('expire_date', '<', $deleteAfter)
            ->whereNull('deleted_at')
            ->get();

        $count = 0;

        foreach ($serversToDelete as $server) {
            try {
                $this->deletionService->handle($server);
                
                // Update user stats
                $server->user->decrementFreeServersUsed();
                
                $this->line("Deleted suspended server: {$server->name} (ID: {$server->id})");
                $count++;
            } catch (\Exception $e) {
                $this->error("Failed to delete server {$server->id}: {$e->getMessage()}");
            }
        }

        return $count;
    }
}