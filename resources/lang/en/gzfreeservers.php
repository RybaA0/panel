<?php

return [
    // General
    'title' => 'Free Servers',
    'free_servers' => 'Free Servers',
    'get_free_server' => 'Get Free Server',
    'manage_packages' => 'Manage Packages',
    
    // Packages
    'packages' => 'Packages',
    'package' => 'Package',
    'no_packages' => 'No packages available',
    'select_package' => 'Select Package',
    'package_details' => 'Package Details',
    'available_packages' => 'Available Packages',
    
    // Server creation
    'create_server' => 'Create Server',
    'creating_server' => 'Creating server...',
    'server_name' => 'Server Name',
    'server_name_optional' => 'Server Name (optional)',
    'select_egg' => 'Select Game Type',
    'select_egg_placeholder' => 'Select server type...',
    
    // Actions
    'renew_server' => 'Renew Server',
    'delete_server' => 'Delete Server',
    'renewing' => 'Renewing...',
    'deleting' => 'Deleting...',
    
    // Server information
    'expires_in' => 'Expires in',
    'expired' => 'Expired',
    'expire_date' => 'Expiration Date',
    'renew_count' => 'Renewal Count',
    'time_remaining' => 'Time Remaining',
    'free_server_badge' => 'FREE',
    
    // Limits
    'limit_reached' => 'You have reached the free servers limit (:limit)',
    'servers_used' => 'Servers Used',
    'servers_remaining' => 'Servers Remaining',
    'limit_info' => 'Limit: :used / :limit',
    
    // System status
    'system_enabled' => 'System Enabled',
    'system_disabled' => 'System Disabled',
    'system_disabled_message' => 'Free servers system is currently disabled.',
    
    // Resources
    'resources' => 'Resources',
    'memory' => 'RAM',
    'disk' => 'Disk',
    'cpu' => 'CPU',
    'swap' => 'SWAP',
    'io' => 'I/O',
    'databases' => 'Databases',
    'allocations' => 'Ports',
    'backups' => 'Backups',
    
    // Success messages
    'server_created' => 'Free server created successfully!',
    'server_renewed' => 'Server renewed successfully!',
    'server_deleted' => 'Server deleted successfully!',
    
    // Errors
    'cannot_create' => 'You cannot create more free servers.',
    'cannot_renew' => 'This server cannot be renewed anymore.',
    'not_free_server' => 'This is not a free server.',
    'package_not_available' => 'Selected package is not available.',
    'egg_not_available' => 'Selected game type is not available in this package.',
    'no_nodes_available' => 'No available nodes for this package.',
    'no_ports_available' => 'No available ports on the selected node.',
    'creation_failed' => 'Failed to create free server.',
    'renewal_failed' => 'Failed to renew server.',
    'deletion_failed' => 'Failed to delete server.',
    
    // Admin Panel
    'admin' => [
        'title' => 'Free Servers Management',
        'packages_list' => 'Packages List',
        'create_package' => 'Create Package',
        'edit_package' => 'Edit Package',
        'delete_package' => 'Delete Package',
        'package_name' => 'Package Name',
        'package_description' => 'Package Description',
        'docker_image' => 'Docker Image',
        'select_nodes' => 'Select Nodes',
        'select_eggs' => 'Select Game Types',
        'is_active' => 'Active',
        'active_servers' => 'Active Servers',
        'package_created' => 'Package created successfully.',
        'package_updated' => 'Package updated successfully.',
        'package_deleted' => 'Package deleted successfully.',
        'cannot_delete_package' => 'Cannot delete package. There are active servers using this package (:count).',
        
        // Settings
        'settings' => 'GZ Free Servers Settings',
        'enable_system' => 'Enable System',
        'limit_per_user' => 'Limit Per User',
        'server_duration' => 'Server Duration (hours)',
        'delete_after' => 'Delete After (hours)',
        'delete_after_help' => 'Set to 0 for immediate deletion after expiration',
        'max_renewals' => 'Maximum Renewals',
        'max_renewals_help' => 'Set to 0 for unlimited renewals',
        'show_badge' => 'Show "FREE" Badge',
        'settings_updated' => 'Settings updated successfully.',
    ],
    
    // Time helpers
    'hours' => 'hour(s)',
    'minutes' => 'minute(s)',
    'days' => 'day(s)',
    'time_format' => ':value :unit',
];