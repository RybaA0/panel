<?php

namespace Pterodactyl\Http\Requests\Api\Client\Servers\Subdomains;

use Pterodactyl\Models\GZSubdomainDomain;
use Pterodactyl\Services\Subdomains\GZSubdomainService;
use Pterodactyl\Http\Requests\Api\Client\ClientApiRequest;

class StoreSubdomainRequest extends ClientApiRequest
{
    public function authorize(): bool
    {
        if (!parent::authorize()) {
            return false;
        }

        $service = app(GZSubdomainService::class);
        
        // Check if GZ Subdomain system is enabled
        if (!$service->isEnabled()) {
            return false;
        }

        $server = $this->route()->parameter('server');

        // Check if user can create more subdomains
        if (!$service->canUserCreateSubdomain($this->user())) {
            return false;
        }

        // Check if server can have more subdomains
        if (!$service->canServerHaveSubdomain($server)) {
            return false;
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'domain_id' => [
                'required',
                'integer',
                'exists:gz_subdomain_domains,id',
                function ($attribute, $value, $fail) {
                    $domain = GZSubdomainDomain::find($value);
                    if (!$domain || !$domain->is_active) {
                        $fail('The selected domain is not available.');
                    }
                },
            ],
            'subdomain' => [
                'required',
                'string',
                'min:3',
                'max:63',
                'regex:/^[a-z0-9]([a-z0-9-]{1,61}[a-z0-9])?$/',
                function ($attribute, $value, $fail) {
                    $domainId = $this->input('domain_id');
                    $exists = \Pterodactyl\Models\GZSubdomain::where('subdomain', $value)
                        ->where('domain_id', $domainId)
                        ->exists();
                    
                    if ($exists) {
                        $fail('This subdomain is already taken.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'subdomain.regex' => 'Subdomain can only contain lowercase letters, numbers, and hyphens, and must start and end with a letter or number.',
            'subdomain.min' => 'Subdomain must be at least 3 characters.',
            'subdomain.max' => 'Subdomain cannot exceed 63 characters.',
        ];
    }
}