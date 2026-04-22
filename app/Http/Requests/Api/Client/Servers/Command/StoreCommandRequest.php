<?php

namespace Pterodactyl\Http\Requests\Api\Client\Servers\Command;

use Pterodactyl\Http\Requests\Api\Client\ClientApiRequest;

class StoreCommandRequest extends ClientApiRequest
{
    public function permission(): string
    {
        return 'control.console';
    }

    public function rules(): array
    {
        return [
            'command' => 'required|string|max:1000',
        ];
    }
}