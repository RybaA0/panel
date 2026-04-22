<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerLog;

class TestServerLog extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'server:test-log 
                            {server : Server ID or UUID}
                            {--type=eula_not_accepted : Error type}
                            {--message= : Custom error message}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Add a test server log entry for testing purposes';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $serverIdentifier = $this->argument('server');
        
        // Find server by ID or UUID
        $server = is_numeric($serverIdentifier)
            ? Server::find($serverIdentifier)
            : Server::where('uuid', 'like', $serverIdentifier . '%')->orWhere('uuidShort', $serverIdentifier)->first();

        if (!$server) {
            $this->error("Server not found: {$serverIdentifier}");
            return 1;
        }

        $type = $this->option('type');
        $message = $this->option('message');

        // Default messages for common types
        $defaultMessages = [
            'eula_not_accepted' => 'EULA must be accepted to start the server',
            'java_version_mismatch' => 'Incorrect Java version detected',
            'port_in_use' => 'Port is already in use',
            'missing_files' => 'Required files are missing',
            'permission_error' => 'Permission denied',
            'out_of_memory' => 'Server ran out of memory',
            'network_error' => 'Network connectivity issue',
            'crash' => 'Server crashed unexpectedly',
            'disk_full' => 'Disk space full',
            'wings_connection_error' => 'Wings connection failed',
        ];

        if (!$message) {
            $message = $defaultMessages[$type] ?? "Test error: {$type}";
        }

        // Determine level
        $level = in_array($type, ['out_of_memory', 'network_error']) ? 'warning' : 'error';

        try {
            ServerLog::create([
                'server_id' => $server->id,
                'level' => $level,
                'type' => $type,
                'message' => $message,
                'details' => json_encode([
                    'console_output' => "Test log created via command",
                    'timestamp' => now()->toIso8601String(),
                ]),
            ]);

            $this->info("✅ Server log created successfully!");
            $this->line("Server: {$server->name} (ID: {$server->id})");
            $this->line("Type: {$type}");
            $this->line("Level: {$level}");
            $this->line("Message: {$message}");

            return 0;
        } catch (\Exception $e) {
            $this->error("Failed to create server log: " . $e->getMessage());
            return 1;
        }
    }
}