<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Pterodactyl\Models\Server;
use Pterodactyl\Models\GZSubdomain;
use Pterodactyl\Models\Permission;
use Pterodactyl\Models\GZSubdomainDomain;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Services\Subdomains\GZSubdomainService;
use Pterodactyl\Transformers\Api\Client\SubdomainTransformer;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;
use Pterodactyl\Http\Requests\Api\Client\ClientApiRequest;
use Pterodactyl\Transformers\Api\Client\SubdomainDomainTransformer;
use Pterodactyl\Http\Requests\Api\Client\Servers\Subdomains\StoreSubdomainRequest;
use Pterodactyl\Contracts\Repository\SettingsRepositoryInterface;

class SubdomainController extends ClientApiController
{
    public function __construct(
        private GZSubdomainService $subdomainService,
        private SettingsRepositoryInterface $settings
    ) {
        parent::__construct();
    }

    /**
     * Returns all subdomains for the given server.
     */
    public function index(ClientApiRequest $request, Server $server): array
    {
        $this->authorize(Permission::ACTION_FILE_READ, $server);

        $subdomains = $server->subdomains()
            ->with(['domain', 'user'])
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->fractal->collection($subdomains)
            ->transformWith($this->getTransformer(SubdomainTransformer::class))
            ->toArray();
    }

    /**
     * Returns all available domains for subdomain creation.
     */
    public function availableDomains(ClientApiRequest $request, Server $server): array
    {
        $this->authorize(Permission::ACTION_FILE_READ, $server);

        // Check if system is enabled
        if (!$this->subdomainService->isEnabled()) {
            throw new DisplayException('GZ Subdomain system is currently disabled.');
        }

        $domains = GZSubdomainDomain::active()
            ->forEgg($server->egg_id)
            ->orderBy('domain')
            ->get();

        return $this->fractal->collection($domains)
            ->transformWith($this->getTransformer(SubdomainDomainTransformer::class))
            ->toArray();
    }

    /**
     * Creates a new subdomain for the server.
     */
    public function store(StoreSubdomainRequest $request, Server $server): array
    {
        // Use control permission for subdomain management (similar to other server features)
        $this->authorize(Permission::ACTION_CONTROL_CONSOLE, $server);

        try {
            $subdomain = $this->subdomainService->createSubdomain(
                $server,
                $request->user(),
                $request->input('domain_id'),
                $request->input('subdomain')
            );

            return $this->fractal->item($subdomain)
                ->transformWith($this->getTransformer(SubdomainTransformer::class))
                ->toArray();
        } catch (DisplayException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new DisplayException('Failed to create subdomain: ' . $e->getMessage());
        }
    }

    /**
     * Returns details for a specific subdomain.
     */
    public function show(ClientApiRequest $request, Server $server, GZSubdomain $subdomain): array
    {
        $this->authorize(Permission::ACTION_FILE_READ, $server);

        // Ensure the subdomain belongs to this server
        if ($subdomain->server_id !== $server->id) {
            throw new DisplayException('The requested subdomain does not belong to this server.');
        }

        return $this->fractal->item($subdomain)
            ->transformWith($this->getTransformer(SubdomainTransformer::class))
            ->toArray();
    }

    /**
     * Deletes a subdomain.
     */
    public function destroy(ClientApiRequest $request, Server $server, GZSubdomain $subdomain): JsonResponse
    {
        $this->authorize(Permission::ACTION_CONTROL_CONSOLE, $server);

        // Ensure the subdomain belongs to this server
        if ($subdomain->server_id !== $server->id) {
            throw new DisplayException('The requested subdomain does not belong to this server.');
        }

        try {
            $this->subdomainService->deleteSubdomain($subdomain);

            return new JsonResponse([], Response::HTTP_NO_CONTENT);
        } catch (DisplayException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new DisplayException('Failed to delete subdomain: ' . $e->getMessage());
        }
    }
}