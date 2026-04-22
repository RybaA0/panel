<?php

namespace Pterodactyl\Transformers\Api\Client;

use Pterodactyl\Models\GZSubdomainDomain;
use Pterodactyl\Transformers\Api\Client\BaseClientTransformer;

class SubdomainDomainTransformer extends BaseClientTransformer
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
            'record_type' => $model->record_type,
            'protocol' => $model->protocol,
            'is_active' => $model->is_active,
        ];
    }
}