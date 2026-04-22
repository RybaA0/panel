<?php

/**
 * Contains all English translations for GZ Subdomain system.
 */
return [
    'subdomain' => [
        'created' => 'Subdomain created successfully.',
        'deleted' => 'Subdomain deleted successfully.',
        'updated' => 'Subdomain updated successfully.',
        'synced' => 'Subdomain DNS record synced successfully.',
        'not_found' => 'Subdomain not found.',
        'already_exists' => 'This subdomain already exists.',
        'limit_reached' => 'Subdomain limit reached for this server (maximum :max).',
        'invalid_format' => 'Invalid subdomain format. Only letters, numbers, and hyphens are allowed.',
        'reserved' => 'This subdomain name is reserved and cannot be used.',
        'cloudflare_error' => 'Cloudflare error: :message',
        'dns_creation_failed' => 'Failed to create DNS record in Cloudflare.',
        'dns_deletion_failed' => 'Failed to delete DNS record from Cloudflare.',
        'server_not_found' => 'Server not found.',
    ],
    'domain' => [
        'created' => 'Domain added successfully.',
        'updated' => 'Domain updated successfully.',
        'deleted' => 'Domain deleted successfully.',
        'not_found' => 'Domain not found.',
        'already_exists' => 'This domain already exists in the system.',
        'has_subdomains' => 'Cannot delete domain that has active subdomains.',
        'invalid_zone' => 'Invalid Cloudflare Zone ID.',
        'zone_not_found' => 'Zone not found in Cloudflare for this domain.',
    ],
    'settings' => [
        'saved' => 'Settings saved successfully.',
        'cloudflare_connected' => 'Successfully connected to Cloudflare!',
        'cloudflare_failed' => 'Failed to connect to Cloudflare. Please check your API Token.',
    ],
    'validation' => [
        'subdomain_required' => 'Subdomain name is required.',
        'subdomain_alpha_dash' => 'Subdomain may only contain letters, numbers, dashes, and underscores.',
        'subdomain_max' => 'Subdomain may not be greater than :max characters.',
        'subdomain_min' => 'Subdomain must be at least :min characters.',
        'domain_required' => 'Domain is required.',
        'domain_exists' => 'The selected domain does not exist.',
        'zone_id_required' => 'Cloudflare Zone ID is required.',
        'api_token_required' => 'Cloudflare API Token is required.',
    ],
    'notifications' => [
        'subdomain_created' => ':user created subdomain :subdomain.:domain for server :server',
        'subdomain_deleted' => ':user deleted subdomain :subdomain.:domain from server :server',
        'domain_added' => 'Administrator added new domain: :domain',
        'domain_removed' => 'Administrator removed domain: :domain',
    ],
    'admin' => [
        'title' => 'GZ Subdomain',
        'description' => 'Manage subdomains and Cloudflare integration',
        'settings' => [
            'title' => 'Settings',
            'enabled' => 'Subdomain system enabled',
            'disabled' => 'Subdomain system disabled',
            'cloudflare_token' => 'Cloudflare API Token',
            'max_per_server' => 'Max subdomains per server',
            'discord_notifications' => 'Discord Notifications',
        ],
        'domains' => [
            'title' => 'Available Domains',
            'add' => 'Add Domain',
            'edit' => 'Edit Domain',
            'delete' => 'Delete Domain',
            'active' => 'Active',
            'inactive' => 'Inactive',
            'zone_id' => 'Zone ID',
            'subdomains_count' => 'Subdomains Count',
        ],
        'subdomains' => [
            'title' => 'All Subdomains',
            'sync' => 'Sync DNS',
            'delete' => 'Delete Subdomain',
            'server' => 'Server',
            'created_by' => 'Created By',
        ],
    ],
];