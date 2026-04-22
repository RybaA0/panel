<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Pterodactyl\Models\Server;
use Pterodactyl\Models\CommandHistory;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Transformers\Api\Client\CommandHistoryTransformer;
use Pterodactyl\Http\Requests\Api\Client\Servers\Command\StoreCommandRequest;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;

class CommandHistoryController extends ClientApiController
{
    /**
     * Get the last 20 commands executed on this server.
     */
    public function index(Server $server): array
    {
        $history = CommandHistory::query()
            ->where('server_id', $server->id)
            ->with('user:id,username,email')
            ->orderByDesc('executed_at')
            ->limit(20)
            ->get();

        return $this->fractal->collection($history)
            ->transformWith(CommandHistoryTransformer::class)
            ->toArray();
    }

    /**
     * Store a new command in the history.
     */
    public function store(StoreCommandRequest $request, Server $server): JsonResponse
    {
        $command = CommandHistory::create([
            'server_id' => $server->id,
            'user_id' => $request->user()->id,
            'command' => $request->input('command'),
            'executed_at' => now(),
        ]);

        // Keep only the last 100 commands per server to avoid database bloat
        $this->cleanupOldCommands($server->id);

        return new JsonResponse(
            $this->fractal->item($command)
                ->transformWith(CommandHistoryTransformer::class)
                ->toArray(),
            JsonResponse::HTTP_CREATED
        );
    }

    /**
     * Clean up old commands, keeping only the last 100 per server.
     */
    private function cleanupOldCommands(int $serverId): void
    {
        $idsToKeep = CommandHistory::query()
            ->where('server_id', $serverId)
            ->orderByDesc('executed_at')
            ->limit(100)
            ->pluck('id');

        CommandHistory::query()
            ->where('server_id', $serverId)
            ->whereNotIn('id', $idsToKeep)
            ->delete();
    }
}