<?php

namespace Pterodactyl\Services\Subdomains;

use Exception;
use Illuminate\Support\Facades\Log;
use Pterodactyl\Classes\Cloudflare\Adapter\Guzzle;
use Pterodactyl\Classes\Cloudflare\Auth\APIToken;
use Pterodactyl\Classes\Cloudflare\Endpoints\DNS;
use Pterodactyl\Classes\Cloudflare\Endpoints\Zones;
use Pterodactyl\Contracts\Repository\SettingsRepositoryInterface;

class CloudflareService
{
    private SettingsRepositoryInterface $settings;
    private ?Guzzle $adapter = null;
    private ?DNS $dns = null;
    private ?Zones $zones = null;

    public function __construct(SettingsRepositoryInterface $settings)
    {
        $this->settings = $settings;
    }

    /**
     * Initialize Cloudflare API connection.
     */
    private function initializeAdapter(): void
    {
        if ($this->adapter !== null) {
            return;
        }

        // Get API token from settings (encrypted)
        $apiToken = $this->settings->get('gzsubdomain:cloudflare_api_token');
        
        if (empty($apiToken)) {
            throw new Exception('Cloudflare API Token not configured. Please set it in GZ Subdomain Settings.');
        }

        // Decrypt the token
        try {
            $apiToken = decrypt($apiToken);
        } catch (\Exception $e) {
            throw new Exception('Failed to decrypt Cloudflare API Token. Please reconfigure it in settings.');
        }

        // Use API Token authentication (Bearer token - no email needed)
        $auth = new APIToken($apiToken);
        $this->adapter = new Guzzle($auth);
        $this->dns = new DNS($this->adapter);
        $this->zones = new Zones($this->adapter);
    }

    /**
     * Test Cloudflare connection.
     */
    public function testConnection(?string $apiToken = null): bool
    {
        try {
            // If API token is provided, test with it temporarily
            if ($apiToken !== null) {
                $auth = new APIToken($apiToken);
                $adapter = new Guzzle($auth);
                $zones = new Zones($adapter);
                
                // Try to list zones to verify connection
                $result = $zones->listZones('', '', 1, 1);
                
                return isset($result->result);
            }
            
            // Otherwise use configured credentials
            $this->initializeAdapter();
            
            // Try to list zones to verify connection
            $result = $this->zones->listZones('', '', 1, 1);
            
            return isset($result->result);
        } catch (Exception $e) {
            Log::error('Cloudflare connection test failed', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Get Zone ID for a domain.
     */
    public function getZoneId(string $domain): ?string
    {
        try {
            $this->initializeAdapter();
            
            return $this->zones->getZoneID($domain);
        } catch (Exception $e) {
            Log::error('Failed to get Cloudflare Zone ID', [
                'domain' => $domain,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Create DNS record in Cloudflare.
     * 
     * @param string $zoneId Cloudflare Zone ID
     * @param string $type Record type (A, CNAME, SRV)
     * @param string $name Record name (e.g., "subdomain" or "subdomain.example.com")
     * @param string $content Target (IP address or hostname)
     * @param int|null $port Port for SRV records
     * @param string|null $protocol Protocol for SRV records (e.g., "_minecraft._tcp")
     * @return string|null Returns Cloudflare Record ID on success, null on failure
     */
    public function createDNSRecord(
        string $zoneId,
        string $type,
        string $name,
        string $content,
        ?int $port = null,
        ?string $protocol = null
    ): ?string {
        try {
            $this->initializeAdapter();

            $options = [
                'type' => $type,
                'name' => $name,
                'content' => $content,
                'ttl' => 1, // Auto TTL
                'proxied' => false, // Don't proxy subdomains by default
            ];

            // Special handling for SRV records
            $actualRecordName = $name; // For retrieving the record later
            
            if ($type === 'SRV' && $port !== null) {
                // For SRV records, Cloudflare requires:
                // name: _service._proto.subdomain (e.g., "_minecraft._tcp.myserver")
                // BUT the full record will be: _service._proto.subdomain.domain.com
                
                $service = $protocol ?? '_minecraft';
                $proto = '_tcp';
                
                // Name should be in format: _service._proto.subdomain
                // The full DNS name will be: _service._proto.subdomain.ngzhost.pl
                $srvName = "{$service}.{$proto}.{$name}";
                $actualRecordName = $srvName; // Update for later retrieval
                
                $options = [
                    'type' => 'SRV',
                    'name' => $srvName,
                    'data' => [
                        'service' => $service,
                        'proto' => $proto,
                        'name' => $name, // Subdomain part
                        'priority' => 0,
                        'weight' => 5,
                        'port' => $port,
                        'target' => $content,
                    ],
                ];
            }

            Log::info('Attempting to create DNS record', [
                'zone_id' => $zoneId,
                'type' => $type,
                'name' => $name,
                'actual_record_name' => $actualRecordName,
                'content' => $content,
                'port' => $port,
                'protocol' => $protocol,
                'options' => $options,
            ]);

            $result = $this->dns->addRecord($zoneId, $options);

            if ($result && is_object($result) && isset($result->id)) {
                // The addRecord method returns the created record with ID directly
                $recordId = $result->id;
                
                Log::info('Cloudflare DNS record created', [
                    'zone_id' => $zoneId,
                    'type' => $type,
                    'name' => $actualRecordName,
                    'record_id' => $recordId,
                ]);
                
                return $recordId;
            }

            Log::error('DNS record creation failed or ID not found', [
                'zone_id' => $zoneId,
                'result' => $result,
                'type' => $type,
                'name' => $actualRecordName,
            ]);

            return null;
        } catch (Exception $e) {
            Log::error('Failed to create Cloudflare DNS record', [
                'zone_id' => $zoneId,
                'type' => $type,
                'name' => $name,
                'content' => $content,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw new Exception('Failed to create DNS record in Cloudflare: ' . $e->getMessage());
        }
    }

    /**
     * Delete DNS record from Cloudflare.
     */
    public function deleteDNSRecord(string $zoneId, string $recordId): bool
    {
        try {
            $this->initializeAdapter();
            
            $success = $this->dns->deleteRecord($zoneId, $recordId);

            if ($success) {
                Log::info('Cloudflare DNS record deleted', [
                    'zone_id' => $zoneId,
                    'record_id' => $recordId,
                ]);
            }

            return $success;
        } catch (Exception $e) {
            Log::error('Failed to delete Cloudflare DNS record', [
                'zone_id' => $zoneId,
                'record_id' => $recordId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Update existing DNS record.
     */
    public function updateDNSRecord(
        string $zoneId,
        string $recordId,
        array $details
    ): bool {
        try {
            $this->initializeAdapter();
            
            $result = $this->dns->updateRecordDetails($zoneId, $recordId, $details);

            if (isset($result->success) && $result->success) {
                Log::info('Cloudflare DNS record updated', [
                    'zone_id' => $zoneId,
                    'record_id' => $recordId,
                ]);
                return true;
            }

            return false;
        } catch (Exception $e) {
            Log::error('Failed to update Cloudflare DNS record', [
                'zone_id' => $zoneId,
                'record_id' => $recordId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * List DNS records for a zone.
     */
    public function listDNSRecords(string $zoneId, string $type = '', string $name = ''): array
    {
        try {
            $this->initializeAdapter();
            
            $result = $this->dns->listRecords($zoneId, $type, $name);
            
            return $result->result ?? [];
        } catch (Exception $e) {
            Log::error('Failed to list Cloudflare DNS records', [
                'zone_id' => $zoneId,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * Check if a DNS record already exists.
     */
    public function recordExists(string $zoneId, string $name, string $type = ''): bool
    {
        $records = $this->listDNSRecords($zoneId, $type, $name);
        return count($records) > 0;
    }
}