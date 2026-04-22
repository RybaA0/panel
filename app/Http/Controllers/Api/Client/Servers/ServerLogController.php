<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Pterodactyl\Models\Server;
use Pterodactyl\Models\Permission;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;
use Pterodactyl\Http\Requests\Api\Client\ClientApiRequest;
use Pterodactyl\Transformers\Api\Client\ServerLogTransformer;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;

class ServerLogController extends ClientApiController
{
    /**
     * Returns the server error logs.
     */
    public function __invoke(ClientApiRequest $request, Server $server): array
    {
        $this->authorize(Permission::ACTION_ACTIVITY_READ, $server);

        $logs = QueryBuilder::for($server->serverLogs()->getQuery())
            ->allowedSorts(['timestamp', 'level', 'type'])
            ->allowedFilters([
                AllowedFilter::exact('level'),
                AllowedFilter::exact('type'),
            ])
            ->defaultSort('-timestamp')
            ->paginate(min($request->query('per_page', 25), 100))
            ->appends($request->query());

        return $this->fractal->collection($logs)
            ->transformWith($this->getTransformer(ServerLogTransformer::class))
            ->toArray();
    }
}