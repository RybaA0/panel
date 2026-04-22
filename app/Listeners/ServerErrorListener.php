<?php

namespace App\Listeners;

use App\Models\Server;
use App\Models\ServerLog;
use Illuminate\Support\Facades\Log;

/**
 * Example listener for logging server errors to the server_logs table.
 * 
 * This listener can be bound to various events to automatically capture
 * server errors, crashes, and other issues.
 */
class ServerErrorListener
{
    /**
     * Log a server error.
     *
     * @param Server $server
     * @param string $level error|warning|info|critical
     * @param string $type Category of the error (e.g., 'wings.connection', 'startup.failed')
     * @param string $message Human-readable error message
     * @param array|null $details Additional details about the error
     * @return void
     */
    public static function logError(
        Server $server,
        string $level,
        string $type,
        string $message,
        ?array $details = null
    ): void {
        try {
            ServerLog::create([
                'server_id' => $server->id,
                'level' => $level,
                'type' => $type,
                'message' => $message,
                'details' => $details ? json_encode($details) : null,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to log server error', [
                'server_id' => $server->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Log a Wings connection error.
     */
    public static function logWingsConnectionError(Server $server, string $message, ?array $details = null): void
    {
        self::logError($server, 'error', 'wings.connection', $message, $details);
    }

    /**
     * Log a server startup failure.
     */
    public static function logStartupFailure(Server $server, string $message, ?array $details = null): void
    {
        self::logError($server, 'error', 'startup.failed', $message, $details);
    }

    /**
     * Log a missing files error.
     */
    public static function logMissingFiles(Server $server, array $missingFiles): void
    {
        self::logError(
            $server,
            'error',
            'files.missing',
            'Server failed to start due to missing files',
            ['missing_files' => $missingFiles]
        );
    }

    /**
     * Log a network error.
     */
    public static function logNetworkError(Server $server, string $message, ?array $details = null): void
    {
        self::logError($server, 'error', 'network.error', $message, $details);
    }

    /**
     * Log a configuration error.
     */
    public static function logConfigurationError(Server $server, string $message, ?array $details = null): void
    {
        self::logError($server, 'warning', 'configuration.error', $message, $details);
    }

    /**
     * Log a resource limit warning.
     */
    public static function logResourceWarning(Server $server, string $resource, string $message): void
    {
        self::logError(
            $server,
            'warning',
            'resource.limit',
            $message,
            ['resource' => $resource]
        );
    }
}