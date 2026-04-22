<?php

namespace Pterodactyl\Transformers\Api\Application;

use Pterodactyl\Models\GZSubdomain;
use League\Fractal\Resource\Item;
use Pterodactyl\Services\Acl\Api\AdminAcl;

class SubdomainTransformer extends BaseTransformer
{
    protected array $availableIncludes = ['server', 'domain', 'user'];

    public function getResourceName(): string
    {
        return GZSubdomain::RESOURCE_NAME;
    }

    public function transform(GZSubdomain $model): array
    {
        return [
            'id' => $model->id,
            'server_id' => $model->server_id,
            'domain_id' => $model->domain_id,
            'user_id' => $model->user_id,
            'subdomain' => $model->subdomain,
            'full_domain' => $model->full_domain,
            'target' => $model->target,
            'full_target' => $model->full_target,
            'status' => $model->status,
            'error_message' => $model->error_message,
            'cloudflare_record_id' => $model->cloudflare_record_id,
            'created_at' => $model->created_at->toIso8601String(),
            'updated_at' => $model->updated_at->toIso8601String(),
        ];
    }

    public function includeServer(GZSubdomain $model): ?Item
    {
        if (!$this->authorize(AdminAcl::RESOURCE_SERVERS)) {
            return null;
        }

        return $this->item($model->server, new ServerTransformer());
    }

    public function includeDomain(GZSubdomain $model): Item
    {
        return $this->item($model->domain, new SubdomainDomainTransformer());
    }

    public function includeUser(GZSubdomain $model): ?Item
    {
        if (!$this->authorize(AdminAcl::RESOURCE_USERS)) {
            return null;
        }

        return $this->item($model->user, new UserTransformer());
    }
}