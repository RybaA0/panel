<?php

namespace Pterodactyl\Http\Controllers\Api\Remote;

use Carbon\Carbon;
use Illuminate\Support\Str;
use Pterodactyl\Models\User;
use Webmozart\Assert\Assert;
use Pterodactyl\Models\Server;
use Illuminate\Support\Facades\Log;
use Pterodactyl\Models\ActivityLog;
use Pterodactyl\Models\ServerLog;
use Pterodactyl\Models\ActivityLogSubject;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Http\Requests\Api\Remote\ActivityEventRequest;

class ActivityProcessingController extends Controller
{
    public function __invoke(ActivityEventRequest $request)
    {
        $tz = Carbon::now()->getTimezone();

        /** @var \Pterodactyl\Models\Node $node */
        $node = $request->attributes->get('node');

        $servers = $node->servers()->whereIn('uuid', $request->servers())->get()->keyBy('uuid');
        $users = User::query()->whereIn('uuid', $request->users())->get()->keyBy('uuid');

        $logs = [];
        foreach ($request->input('data') as $datum) {
            /** @var Server|null $server */
            $server = $servers->get($datum['server']);
            if (is_null($server) || !Str::startsWith($datum['event'], 'server:')) {
                continue;
            }

            try {
                $when = Carbon::createFromFormat(
                    \DateTimeInterface::RFC3339,
                    preg_replace('/(\.\d+)Z$/', 'Z', $datum['timestamp']),
                    'UTC'
                );
            } catch (\Exception $exception) {
                Log::warning($exception, ['timestamp' => $datum['timestamp']]);

                // If we cannot parse the value for some reason don't blow up this request, just go ahead
                // and log the event with the current time, and set the metadata value to have the original
                // timestamp that was provided.
                $when = Carbon::now();
                $datum['metadata'] = array_merge($datum['metadata'] ?? [], ['original_timestamp' => $datum['timestamp']]);
            }

            $log = [
                'ip' => empty($datum['ip']) ? '127.0.0.1' : $datum['ip'],
                'event' => $datum['event'],
                'properties' => json_encode($datum['metadata'] ?? []),
                // We have to change the time to the current timezone due to the way Laravel is handling
                // the date casting internally. If we just leave it in UTC it ends up getting double-cast
                // and the time is way off.
                'timestamp' => $when->setTimezone($tz),
            ];

            if ($user = $users->get($datum['user'])) {
                $log['actor_id'] = $user->id;
                $log['actor_type'] = $user->getMorphClass();
            }

            if (!isset($logs[$datum['server']])) {
                $logs[$datum['server']] = [];
            }

            $logs[$datum['server']][] = $log;
        }

        foreach ($logs as $key => $data) {
            Assert::isInstanceOf($server = $servers->get($key), Server::class);

            $batch = [];
            foreach ($data as $datum) {
                $id = ActivityLog::insertGetId($datum);
                $batch[] = [
                    'activity_log_id' => $id,
                    'subject_id' => $server->id,
                    'subject_type' => $server->getMorphClass(),
                ];

                // Log server errors to server_logs table
                $this->logServerErrors($server, $datum);
            }

            ActivityLogSubject::insert($batch);
        }
    }

    /**
     * Detect and log server errors from activity events.
     */
    private function logServerErrors(Server $server, array $datum): void
    {
        $event = $datum['event'] ?? '';
        $properties = json_decode($datum['properties'] ?? '{}', true);

        // Detect crashes and startup failures
        if (Str::contains($event, ['crashed', 'crash'])) {
            $this->createServerLog($server, 'error', 'crash', 'Server crashed unexpectedly', $properties);
        }

        // Detect console output errors (EULA, Java version, missing files, etc.)
        if ($event === 'server:console.output' && isset($properties['output'])) {
            $output = $properties['output'];
            $outputLower = strtolower($output);

            // Debug logging to track what's being processed
            Log::debug('Processing console output for server', [
                'server_id' => $server->id,
                'output_preview' => substr($output, 0, 200),
            ]);

            // EULA not accepted - Multiple patterns for better detection
            if (Str::contains($outputLower, ['eula', 'you need to agree']) ||
                Str::contains($output, ['eula.txt', 'EULA']) ||
                (Str::contains($outputLower, 'eula') && Str::contains($outputLower, ['false', 'not accepted', 'must accept']))) {
                $this->createServerLog($server, 'error', 'eula_not_accepted', 'EULA not accepted - server cannot start', [
                    'console_output' => $output
                ]);
            }

            // Java version mismatch - Enhanced detection
            if (Str::contains($outputLower, ['unsupported class version', 'java.lang.unsupportedclassversionerror', 'unsupported major.minor version']) ||
                preg_match('/java version|requires java/i', $outputLower)) {
                $this->createServerLog($server, 'error', 'java_version_mismatch', 'Incorrect Java version', [
                    'console_output' => $output
                ]);
            }

            // Missing files - Enhanced patterns
            if (Str::contains($outputLower, ['filenotfoundexception', 'no such file', 'cannot find', 'file not found', 'does not exist']) ||
                preg_match('/missing.*file|file.*missing/i', $outputLower)) {
                $this->createServerLog($server, 'error', 'missing_files', 'Required files are missing', [
                    'console_output' => $output
                ]);
            }

            // Port already in use - Enhanced detection
            if (Str::contains($outputLower, ['address already in use', 'failed to bind', 'port already in use', 'bind failed']) ||
                preg_match('/cannot bind.*port|port.*already.*use/i', $outputLower)) {
                $this->createServerLog($server, 'error', 'port_in_use', 'Port is already in use', [
                    'console_output' => $output
                ]);
            }

            // Out of memory - Enhanced detection
            if (Str::contains($outputLower, ['out of memory', 'java heap space', 'gc overhead limit exceeded', 'outofmemoryerror']) ||
                preg_match('/memory.*exceeded|insufficient memory/i', $outputLower)) {
                $this->createServerLog($server, 'warning', 'out_of_memory', 'Server ran out of memory', [
                    'console_output' => $output
                ]);
            }

            // Permission errors - Enhanced detection
            if (Str::contains($outputLower, ['permission denied', 'access denied', 'access is denied', 'insufficient permissions']) ||
                preg_match('/cannot.*permission|permission.*denied/i', $outputLower)) {
                $this->createServerLog($server, 'error', 'permission_error', 'File permission error', [
                    'console_output' => $output
                ]);
            }

            // Network/connection errors - Enhanced detection
            if (Str::contains($outputLower, ['connection refused', 'network error', 'timeout', 'connection timed out', 'unable to connect']) ||
                preg_match('/network.*error|connection.*failed/i', $outputLower)) {
                $this->createServerLog($server, 'warning', 'network_error', 'Network connectivity issue', [
                    'console_output' => $output
                ]);
            }

            // Server crash detection - New
            if (Str::contains($outputLower, ['server crash', 'fatal error', 'exception in server', 'server closed unexpectedly']) ||
                preg_match('/crash|fatal/i', $outputLower)) {
                $this->createServerLog($server, 'error', 'crash', 'Server crashed', [
                    'console_output' => $output
                ]);
            }

            // Disk full - New
            if (Str::contains($outputLower, ['no space left', 'disk full', 'out of disk space']) ||
                preg_match('/disk.*full|no.*space.*device/i', $outputLower)) {
                $this->createServerLog($server, 'error', 'disk_full', 'Disk space full', [
                    'console_output' => $output
                ]);
            }
        }

        // Detect startup failures
        if (Str::contains($event, ['startup:failed', 'install:failed'])) {
            $this->createServerLog($server, 'error', 'startup_failed', 'Server failed to start', $properties);
        }
    }

    /**
     * Create a server log entry.
     */
    private function createServerLog(Server $server, string $level, string $type, string $message, array $details = []): void
    {
        try {
            // Check if similar error was logged in last 5 minutes to avoid spam
            $recentLog = ServerLog::where('server_id', $server->id)
                ->where('type', $type)
                ->where('created_at', '>=', Carbon::now()->subMinutes(5))
                ->first();

            if ($recentLog) {
                return; // Skip duplicate
            }

            ServerLog::create([
                'server_id' => $server->id,
                'level' => $level,
                'type' => $type,
                'message' => $message,
                'details' => !empty($details) ? json_encode($details) : null,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to create server log entry', [
                'server_id' => $server->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
