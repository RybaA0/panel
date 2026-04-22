<?php

namespace Pterodactyl\Http\Requests\Api\Client;

use Pterodactyl\Models\Permission;

class GzFreeServersRequest extends ClientApiRequest
{
    /**
     * Determine if the API user has permission to perform this action.
     */
    public function permission(): string
    {
        // No specific permission needed - any authenticated user can access free servers
        return Permission::ACTION_WEBSOCKET_CONNECT;
    }

    /**
     * Rules to apply to the request.
     */
    public function rules(): array
    {
        return [];
    }
}