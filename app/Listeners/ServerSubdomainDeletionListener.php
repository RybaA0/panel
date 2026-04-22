<?php

namespace Pterodactyl\Listeners;

use Pterodactyl\Events\Server\Deleted;
use Pterodactyl\Services\Subdomains\GZSubdomainService;

class ServerSubdomainDeletionListener
{
    public function __construct(
        private GZSubdomainService $subdomainService
    ) {
    }

    /**
     * Handle the event when a server is deleted.
     * Automatically delete all subdomains associated with the server.
     */
    public function handle(Deleted $event): void
    {
        $server = $event->server;

        // Check if GZ Subdomain is enabled
        if (!config('pterodactyl.gzteam.gzsubdomain.enabled', false)) {
            return;
        }

        // Get all subdomains for this server
        $subdomains = $server->subdomains;

        if ($subdomains->isEmpty()) {
            return;
        }

        // Delete each subdomain
        foreach ($subdomains as $subdomain) {
            try {
                $this->subdomainService->deleteSubdomain($subdomain);
            } catch (\Exception $e) {
                // Log the error but continue with other subdomains
                \Log::error("Failed to delete subdomain {$subdomain->full_domain} for server {$server->id}: {$e->getMessage()}");
            }
        }
    }
}