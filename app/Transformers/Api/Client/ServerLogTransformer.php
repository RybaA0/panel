<?php

namespace Pterodactyl\Transformers\Api\Client;

use Pterodactyl\Models\ServerLog;

class ServerLogTransformer extends BaseClientTransformer
{
    /**
     * Return the resource name for the JSONAPI output.
     */
    public function getResourceName(): string
    {
        return ServerLog::RESOURCE_NAME;
    }

    /**
     * Transform a ServerLog model into a representation that can be consumed by the client.
     */
    public function transform(ServerLog $model): array
    {
        return [
            'id' => $model->id,
            'server_id' => $model->server_id,
            'level' => $model->level,
            'type' => $model->type,
            'message' => $model->message,
            'details' => $model->details,
            'timestamp' => $model->timestamp->toIso8601String(),
        ];
    }
}