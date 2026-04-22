<?php

namespace Pterodactyl\Transformers\Api\Application;

use Pterodactyl\Models\GZSubdomainDomain;

class SubdomainDomainTransformer extends BaseTransformer
{
    public function getResourceName(): string
    {
        return GZSubdomainDomain::RESOURCE_NAME;
    }

    public function transform(GZSubdomainDomain $model): array
    {
        return [
            'id' => $model->id,
            'domain' => $model->domain,
            'cloudflare_zone_id' => $model->cloudflare_zone_id,
            'record_type' => $model->record_type,
            'protocol' => $model->protocol,
            'allowed_egg_ids' => $model->allowed_egg_ids ? explode(',', $model->allowed_egg_ids) : [],
            'is_active' => $model->is_active,
            'subdomains_count' => $model->subdomains_count ?? 0,
            'created_at' => $model->created_at->toIso8601String(),
            'updated_at' => $model->updated_at->toIso8601String(),
        ];
    }
}