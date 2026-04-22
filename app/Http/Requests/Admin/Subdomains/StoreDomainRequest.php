<?php

namespace Pterodactyl\Http\Requests\Admin\Subdomains;

use Illuminate\Foundation\Http\FormRequest;

class StoreDomainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $domainId = $this->route('id');
        
        return [
            'domain' => [
                'required',
                'string',
                'regex:/^([a-z0-9]+(-[a-z0-9]+)*\.)+[a-z]{2,}$/',
                'unique:gz_subdomain_domains,domain,' . ($domainId ?? 'NULL'),
            ],
            'zone_id' => 'nullable|string|max:255',
            'record_type' => 'required|in:A,CNAME,SRV',
            'protocol' => 'nullable|string|in:_minecraft,_teamspeak,_fivem,_rust',
            'target_hostname' => 'nullable|string|max:255|regex:/^([a-z0-9]+(-[a-z0-9]+)*\.)+[a-z]{2,}$/',
            'allowed_egg_ids' => 'nullable|array',
            'allowed_egg_ids.*' => 'integer|exists:eggs,id',
            'is_active' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'domain.regex' => 'Please enter a valid domain name (e.g., example.com).',
            'domain.unique' => 'This domain already exists in the system.',
            'record_type.in' => 'Record type must be A, CNAME, or SRV.',
            'protocol.in' => 'Protocol must be one of: _minecraft, _teamspeak, _fivem, _rust.',
            'target_hostname.regex' => 'Target hostname must be a valid domain (e.g., node1.example.com).',
            'allowed_egg_ids.*.exists' => 'One or more selected eggs do not exist.',
        ];
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);
        
        // Convert is_active checkbox to boolean
        $data['is_active'] = $this->has('is_active');
        
        // Map zone_id from form to cloudflare_zone_id in database
        if (isset($data['zone_id'])) {
            $data['cloudflare_zone_id'] = $data['zone_id'];
            unset($data['zone_id']);
        }
        
        // Convert allowed_egg_ids array to allowed_eggs (JSON array) if present
        if (isset($data['allowed_egg_ids']) && is_array($data['allowed_egg_ids']) && !empty($data['allowed_egg_ids'])) {
            $data['allowed_eggs'] = $data['allowed_egg_ids'];
        } else {
            $data['allowed_eggs'] = null; // NULL means all eggs allowed
        }
        
        // Remove allowed_egg_ids from data (we use allowed_eggs in database)
        unset($data['allowed_egg_ids']);
        
        return $data;
    }
}