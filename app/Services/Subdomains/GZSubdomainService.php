<?php

namespace Pterodactyl\Services\Subdomains;

use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Collection;
use Pterodactyl\Models\User;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ActivityLog;
use Pterodactyl\Models\GZSubdomain;
use Pterodactyl\Models\GZSubdomainDomain;
use Pterodactyl\Services\Discord\DiscordNotificationService;
use Pterodactyl\Contracts\Repository\SettingsRepositoryInterface;

class GZSubdomainService
{
    private CloudflareService $cloudflare;
    private DiscordNotificationService $discord;
    private SettingsRepositoryInterface $settings;

    public function __construct(
        CloudflareService $cloudflare,
        DiscordNotificationService $discord,
        SettingsRepositoryInterface $settings
    ) {
        $this->cloudflare = $cloudflare;
        $this->discord = $discord;
        $this->settings = $settings;
    }

    /**
     * Check if GZ Subdomain system is enabled.
     */
    public function isEnabled(): bool
    {
        $enabled = $this->settings->get('settings::gzteam:gzsubdomain:enabled', false);
        return $enabled === '1' || $enabled === 1 || $enabled === true;
    }

    /**
     * Create a new subdomain for a server.
     *
     * @throws Exception
     */
    public function createSubdomain(
        Server $server,
        User $user,
        int $domainId,
        string $subdomainName
    ): GZSubdomain {
        if (!$this->isEnabled()) {
            throw new Exception('GZ Subdomain system is disabled.');
        }

        // Get domain
        $domain = GZSubdomainDomain::find($domainId);
        if (!$domain) {
            throw new Exception('Domain not found.');
        }

        if (!$domain->is_active) {
            throw new Exception('This domain is currently disabled.');
        }

        // Validate subdomain name
        if (!$this->validateSubdomainName($subdomainName)) {
            throw new Exception('Invalid subdomain name. Use only lowercase letters, numbers, and hyphens.');
        }

        // Check if user can create more subdomains
        if (!$this->canUserCreateSubdomain($user)) {
            $limit = $this->settings->get('settings::gzteam:gzsubdomain:max_per_user', 5);
            throw new Exception("You have reached the maximum limit of {$limit} subdomains.");
        }

        // Check if server can have more subdomains
        if (!$this->canServerHaveSubdomain($server)) {
            $limit = $this->settings->get('settings::gzteam:gzsubdomain:max_per_server', 3);
            throw new Exception("This server has reached the maximum limit of {$limit} subdomains.");
        }

        // Check if domain is allowed for this server's egg
        if (!$domain->isAllowedForEgg($server->egg_id)) {
            throw new Exception('This domain is not available for your server type.');
        }

        // Check if subdomain already exists
        $fullDomain = $subdomainName . '.' . $domain->domain;
        $exists = GZSubdomain::where('subdomain', $subdomainName)
            ->where('domain_id', $domain->id)
            ->exists();

        if ($exists) {
            throw new Exception('This subdomain is already taken.');
        }

        // Get server's primary allocation
        $allocation = $server->allocation;
        if (!$allocation) {
            throw new Exception('Server has no allocation assigned.');
        }

        // Determine target based on record type
        if ($domain->record_type === 'SRV') {
            // For SRV records, we need a hostname as target, not IP
            
            // Priority 1: Use target_hostname from domain configuration
            if (!empty($domain->target_hostname)) {
                $target = $domain->target_hostname;
            }
            // Priority 2: Try to get node FQDN
            elseif ($server->node && !empty($server->node->fqdn)) {
                $target = $server->node->fqdn;
            }
            // Priority 3: Fallback - create a hostname using IP and domain
            else {
                $ipParts = explode('.', $allocation->ip);
                $target = 'node-' . implode('-', $ipParts) . '.' . $domain->domain;
            }
        } else {
            // For A/CNAME records, use IP directly
            $target = $allocation->ip;
        }
        
        $port = $allocation->port;

        return DB::transaction(function () use ($server, $user, $domain, $subdomainName, $fullDomain, $target, $port) {
            // Create subdomain record with pending status
            $subdomain = GZSubdomain::create([
                'user_id' => $user->id,
                'server_id' => $server->id,
                'domain_id' => $domain->id,
                'subdomain' => $subdomainName,
                'full_domain' => $fullDomain,
                'target' => $target,
                'port' => $port,
                'status' => GZSubdomain::STATUS_PENDING,
            ]);

            try {
                // Create DNS record in Cloudflare
                $recordId = $this->createCloudflareRecord($subdomain, $domain);

                if ($recordId) {
                    // Update subdomain with Cloudflare record ID and mark as active
                    $subdomain->update([
                        'cloudflare_record_id' => $recordId,
                        'status' => GZSubdomain::STATUS_ACTIVE,
                    ]);

                    // Send Discord notification
                    $discordEnabled = $this->settings->get('settings::gzteam:gzsubdomain:discord_notifications', true);
                    if ($discordEnabled === '1' || $discordEnabled === 1 || $discordEnabled === true) {
                        $this->discord->sendSubdomainNotification($server->user, $subdomain, 'created');
                    }

                    Log::info('Subdomain created successfully', [
                        'subdomain_id' => $subdomain->id,
                        'user_id' => $server->user_id,
                        'server_id' => $server->id,
                        'full_domain' => $fullDomain,
                    ]);
                } else {
                    throw new Exception('Failed to create DNS record in Cloudflare.');
                }
            } catch (Exception $e) {
                // Mark subdomain as failed
                $subdomain->markAsFailed($e->getMessage());

                Log::error('Failed to create subdomain in Cloudflare', [
                    'subdomain_id' => $subdomain->id,
                    'error' => $e->getMessage(),
                ]);

                throw new Exception('Failed to create subdomain: ' . $e->getMessage());
            }

            return $subdomain->fresh(['domain', 'user', 'server']);
        });
    }

    /**
     * Delete a subdomain.
     *
     * @throws Exception
     */
    public function deleteSubdomain(GZSubdomain $subdomain): bool
    {
        return DB::transaction(function () use ($subdomain) {
            try {
                // Delete from Cloudflare if record ID exists
                if ($subdomain->cloudflare_record_id && $subdomain->domain->cloudflare_zone_id) {
                    $deleted = $this->cloudflare->deleteDNSRecord(
                        $subdomain->domain->cloudflare_zone_id,
                        $subdomain->cloudflare_record_id
                    );

                    if (!$deleted) {
                        Log::warning('Failed to delete DNS record from Cloudflare, but continuing with local deletion', [
                            'subdomain_id' => $subdomain->id,
                            'cloudflare_record_id' => $subdomain->cloudflare_record_id,
                        ]);
                    }
                }

                // Send Discord notification before deletion
                $discordEnabled = $this->settings->get('settings::gzteam:gzsubdomain:discord_notifications', true);
                if ($discordEnabled === '1' || $discordEnabled === 1 || $discordEnabled === true) {
                    $this->discord->sendSubdomainNotification($subdomain->user, $subdomain, 'deleted');
                }

                Log::info('Subdomain deleted successfully', [
                    'subdomain_id' => $subdomain->id,
                    'full_domain' => $subdomain->full_domain,
                ]);

                // Delete from database
                $subdomain->delete();

                return true;
            } catch (Exception $e) {
                Log::error('Failed to delete subdomain', [
                    'subdomain_id' => $subdomain->id,
                    'error' => $e->getMessage(),
                ]);

                throw new Exception('Failed to delete subdomain: ' . $e->getMessage());
            }
        });
    }

    /**
     * Delete all subdomains for a server (used when server is deleted).
     */
    public function deleteServerSubdomains(Server $server): void
    {
        $subdomains = GZSubdomain::byServer($server->id)->get();

        foreach ($subdomains as $subdomain) {
            try {
                $this->deleteSubdomain($subdomain);
            } catch (Exception $e) {
                Log::error('Failed to delete subdomain during server deletion', [
                    'subdomain_id' => $subdomain->id,
                    'server_id' => $server->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Validate subdomain name format.
     */
    public function validateSubdomainName(string $subdomain): bool
    {
        // Subdomain must be 3-63 characters
        // Can only contain lowercase letters, numbers, and hyphens
        // Must start and end with a letter or number
        return preg_match('/^[a-z0-9]([a-z0-9-]{1,61}[a-z0-9])?$/', $subdomain) === 1;
    }

    /**
     * Check if user can create more subdomains.
     */
    public function canUserCreateSubdomain(User $user): bool
    {
        $limit = $this->settings->get('settings::gzteam:gzsubdomain:max_per_user', 5);
        $count = GZSubdomain::byUser($user->id)->count();

        return $count < $limit;
    }

    /**
     * Check if server can have more subdomains.
     */
    public function canServerHaveSubdomain(Server $server): bool
    {
        $limit = $this->settings->get('settings::gzteam:gzsubdomain:max_per_server', 3);
        $count = GZSubdomain::byServer($server->id)->count();

        return $count < $limit;
    }

    /**
     * Get available domains for a specific egg.
     */
    public function getAvailableDomainsForEgg(int $eggId): Collection
    {
        return GZSubdomainDomain::active()
            ->forEgg($eggId)
            ->orderBy('domain')
            ->get();
    }

    /**
     * Get all subdomains for a server.
     */
    public function getServerSubdomains(Server $server): Collection
    {
        return GZSubdomain::byServer($server->id)
            ->with(['domain', 'user'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get all subdomains for a user.
     */
    public function getUserSubdomains(User $user): Collection
    {
        return GZSubdomain::byUser($user->id)
            ->with(['domain', 'server'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Synchronize subdomain with Cloudflare (retry failed subdomains).
     */
    public function syncWithCloudflare(GZSubdomain $subdomain): bool
    {
        try {
            $domain = $subdomain->domain;

            // Delete old record if exists
            if ($subdomain->cloudflare_record_id && $domain->cloudflare_zone_id) {
                $this->cloudflare->deleteDNSRecord(
                    $domain->cloudflare_zone_id,
                    $subdomain->cloudflare_record_id
                );
            }

            // Create new record
            $recordId = $this->createCloudflareRecord($subdomain, $domain);

            if ($recordId) {
                $subdomain->update([
                    'cloudflare_record_id' => $recordId,
                    'status' => GZSubdomain::STATUS_ACTIVE,
                    'error_message' => null,
                ]);

                return true;
            }

            return false;
        } catch (Exception $e) {
            $subdomain->markAsFailed($e->getMessage());
            return false;
        }
    }

    /**
     * Create DNS record in Cloudflare based on domain configuration.
     * For SRV records, this creates TWO records:
     * 1. A record: subdomain.target_hostname -> server IP
     * 2. SRV record: _minecraft._tcp.subdomain -> subdomain.target_hostname:port
     */
    private function createCloudflareRecord(
        GZSubdomain $subdomain,
        GZSubdomainDomain $domain
    ): ?string {
        // Ensure zone ID is set
        if (empty($domain->cloudflare_zone_id)) {
            $zoneId = $this->cloudflare->getZoneId($domain->domain);
            if ($zoneId) {
                $domain->update(['cloudflare_zone_id' => $zoneId]);
            } else {
                throw new Exception('Could not find Cloudflare Zone ID for domain: ' . $domain->domain);
            }
        }

        $recordType = $domain->record_type;
        
        // For SRV records, we need to create TWO DNS records
        if ($recordType === 'SRV') {
            if (empty($domain->target_hostname)) {
                throw new Exception('Target hostname is required for SRV records. Please configure it in domain settings.');
            }
            
            // Get server IP
            $serverIp = $subdomain->server->allocation->ip;
            
            // Step 1: Create A record: subdomain -> server IP
            // Name will be just the subdomain (e.g., "myserver")
            $aRecordName = $subdomain->subdomain;
            $aRecordId = $this->cloudflare->createDNSRecord(
                $domain->cloudflare_zone_id,
                'A',
                $aRecordName,
                $serverIp,
                null,
                null
            );
            
            if (!$aRecordId) {
                throw new Exception('Failed to create A record for SRV target.');
            }
            
            Log::info('Created A record for SRV', [
                'name' => $aRecordName,
                'ip' => $serverIp,
                'record_id' => $aRecordId,
            ]);
            
            // Step 2: Create SRV record: _minecraft._tcp.subdomain -> subdomain.target_hostname:port
            $srvRecordName = $subdomain->subdomain; // Just the subdomain part
            $srvTarget = $subdomain->subdomain . '.' . $domain->target_hostname; // Use target_hostname here
            $protocol = $domain->protocol ? $domain->getFullProtocol() : '_minecraft._tcp';
            
            $srvRecordId = $this->cloudflare->createDNSRecord(
                $domain->cloudflare_zone_id,
                'SRV',
                $srvRecordName,
                $srvTarget,
                $subdomain->port,
                $protocol
            );
            
            if (!$srvRecordId) {
                // Cleanup: delete the A record we just created
                $this->cloudflare->deleteDNSRecord($domain->cloudflare_zone_id, $aRecordId);
                throw new Exception('Failed to create SRV record.');
            }
            
            Log::info('Created SRV record', [
                'name' => "{$protocol}.{$srvRecordName}",
                'target' => $srvTarget,
                'port' => $subdomain->port,
                'record_id' => $srvRecordId,
            ]);
            
            // Store the SRV record ID as the main record ID
            // Store A record ID in a JSON field or separate column if needed
            return $srvRecordId;
        }
        
        // For A/CNAME records, create single record as before
        $recordName = $subdomain->full_domain;
        $target = $subdomain->target;

        return $this->cloudflare->createDNSRecord(
            $domain->cloudflare_zone_id,
            $recordType,
            $recordName,
            $target,
            null,
            null
        );
    }

    /**
     * Get subdomain usage statistics for a user.
     */
    public function getUserStats(User $user): array
    {
        $total = GZSubdomain::byUser($user->id)->count();
        $active = GZSubdomain::byUser($user->id)->active()->count();
        $pending = GZSubdomain::byUser($user->id)->pending()->count();
        $failed = GZSubdomain::byUser($user->id)->failed()->count();
        $limit = $this->settings->get('settings::gzteam:gzsubdomain:max_per_user', 5);

        return [
            'total' => $total,
            'active' => $active,
            'pending' => $pending,
            'failed' => $failed,
            'limit' => $limit,
            'remaining' => max(0, $limit - $total),
        ];
    }
}