<?php

namespace Pterodactyl\Transformers\Api\Client;

use Pterodactyl\Models\FreePackage;

class FreePackageTransformer extends BaseClientTransformer
{
    /**
     * Return the resource name for the transformer.
     */
    public function getResourceName(): string
    {
        return 'free_package';
    }

    /**
     * Transform a free package into a representation for the client API.
     */
    public function transform(FreePackage $package): array
    {
        return [
            'id' => $package->id,
            'name' => $package->name,
            'description' => $package->description,
            'image' => $package->image,
            'memory' => $package->memory,
            'disk' => $package->disk,
            'cpu' => $package->cpu,
            'swap' => $package->swap,
            'io' => $package->io,
            'database_limit' => $package->database_limit,
            'allocation_limit' => $package->allocation_limit,
            'backup_limit' => $package->backup_limit,
            'node_ids' => $package->getNodeIdsArray(),
            'egg_ids' => $package->getEggIdsArray(),
            'is_active' => $package->is_active,
            'eggs' => $package->getEggs()->map(function ($egg) {
                return [
                    'id' => $egg->id,
                    'name' => $egg->name,
                    'description' => $egg->description,
                ];
            }),
        ];
    }
}