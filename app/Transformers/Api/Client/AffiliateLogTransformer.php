<?php

namespace Pterodactyl\Transformers\Api\Client;

use Pterodactyl\Models\AffiliateLog;

class AffiliateLogTransformer extends BaseClientTransformer
{
    /**
     * {@inheritdoc}
     */
    public function getResourceName(): string
    {
        return AffiliateLog::RESOURCE_NAME;
    }

    /**
     * Transforms an affiliate log into a client viewable format.
     */
    public function transform(AffiliateLog $model): array
    {
        return [
            'id' => $model->id,
            'type' => $model->type,
            'amount' => $model->type == AffiliateLog::TYPE_REWARD
                ? $model->reward_amount
                : $model->total_amount,
            'timestamp' => $model->timestamp->toAtomString(),
        ];
    }
}