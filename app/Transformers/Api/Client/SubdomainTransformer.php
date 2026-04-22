<?php

namespace Pterodactyl\Transformers\Api\Client;

use Pterodactyl\Models\GZSubdomain;
use Pterodactyl\Transformers\Api\Client\BaseClientTransformer;

class SubdomainTransformer extends BaseClientTransformer
{
    protected array $availableIncludes = ['server', 'domain'];

    public function getResourceName(): string
    {
        return GZSubdomain::RESOURCE_NAME;
    }

    public function transform(GZSubdomain $model): array
    {
        return [
            'id' => $model->id,
            'subdomain' => $model->subdomain,
            'fullDomain' => $model->full_domain,  // camelCase for React
            'target' => $model->target,           // Just target, not full_target
            'port' => $model->port,               // Port separately
            'status' => $model->status,
            'error_message' => $model->error_message,
            'cloudflare_record_id' => $model->cloudflare_record_id,
            'created_at' => $model->created_at->toIso8601String(),
            'updated_at' => $model->updated_at->toIso8601String(),
        ];
    }

    public function includeServer(GZSubdomain $model)
    {
        if (!$this->authorize('view', $model->server)) {
            return null;
        }

        return $this->item($model->server, new ServerTransformer());
    }

    public function includeDomain(GZSubdomain $model)
    {
        return $this->item($model->domain, new SubdomainDomainTransformer());
    }
}