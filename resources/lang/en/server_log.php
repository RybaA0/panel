<?php

return [
    'title' => 'Server Log',
    'no_logs' => 'No server error logs available.',
    
    'levels' => [
        'info' => 'Info',
        'warning' => 'Warning',
        'error' => 'Error',
        'critical' => 'Critical',
    ],
    
    'types' => [
        'crash' => 'Server Crash',
        'missing_files' => 'Missing Files',
        'wings_error' => 'Wings Daemon Error',
        'network_error' => 'Network Error',
        'startup_failed' => 'Startup Failed',
        'out_of_memory' => 'Out of Memory',
        'disk_full' => 'Disk Full',
        'eula_not_accepted' => 'EULA Not Accepted',
        'java_version_mismatch' => 'Java Version Mismatch',
        'port_in_use' => 'Port Already in Use',
        'permission_error' => 'Permission Error',
        'config_error' => 'Configuration Error',
        'plugin_installed' => 'Plugin Installed',
        'plugin_updated' => 'Plugin Updated',
        'plugin_removed' => 'Plugin Removed',
    ],
    
    'messages' => [
        'crash' => 'Server crashed unexpectedly',
        'missing_files' => 'Required files are missing',
        'wings_error' => 'Failed to communicate with Wings daemon',
        'network_error' => 'Network connectivity issue detected',
        'startup_failed' => 'Server failed to start',
        'out_of_memory' => 'Server ran out of memory',
        'disk_full' => 'Server disk is full',
        'eula_not_accepted' => 'You need to accept the EULA to start the server. Edit eula.txt and set eula=true',
        'java_version_mismatch' => 'The server requires a different Java version. Please install the correct version',
        'port_in_use' => 'The server port is already in use. Check if another process is using the port',
        'permission_error' => 'File permission error detected. Check file permissions on your server',
        'config_error' => 'Configuration error detected. Please review your server configuration',
    ],
];