<?php

namespace Pterodactyl\Transformers\Api\Client;

use Pterodactyl\Models\CommandHistory;
use League\Fractal\Resource\Item;
use Pterodactyl\Models\User;

class CommandHistoryTransformer extends BaseClientTransformer
{
    protected array $availableIncludes = ['user'];

    public function getResourceName(): string
    {
        return CommandHistory::RESOURCE_NAME;
    }

    public function transform(CommandHistory $model): array
    {
        return [
            'id' => $model->id,
            'command' => $model->command,
            'userId' => $model->user_id,
            'executedAt' => $model->executed_at->toIso8601String(),
        ];
    }

    public function includeUser(CommandHistory $model): Item
    {
        if (!$model->relationLoaded('user')) {
            $model->load('user');
        }

        return $this->item($model->user, function (User $user) {
            return [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
            ];
        });
    }
}