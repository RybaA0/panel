<?php

namespace Pterodactyl\Http\Requests\Api\Client\Shop;

use Pterodactyl\Http\Requests\Api\Client\ClientApiRequest;

class AffiliateWithdrawRequest extends ClientApiRequest
{
    /**
     * @return bool
     */
    public function authorize(): bool
    {
        if (!parent::authorize()) {
            return false;
        }

        return true;
    }

    /**
     * @return array[]
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01'],
        ];
    }
}