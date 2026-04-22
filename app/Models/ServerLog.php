<?php

namespace Pterodactyl\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $server_id
 * @property string $level
 * @property string $type
 * @property string $message
 * @property array|null $details
 * @property \Carbon\Carbon $timestamp
 * @property \Pterodactyl\Models\Server $server
 */
class ServerLog extends Model
{
    use MassPrunable;

    public const RESOURCE_NAME = 'server_log';

    public const LEVEL_INFO = 'info';
    public const LEVEL_WARNING = 'warning';
    public const LEVEL_ERROR = 'error';
    public const LEVEL_CRITICAL = 'critical';

    public const TYPE_CRASH = 'crash';
    public const TYPE_MISSING_FILES = 'missing_files';
    public const TYPE_WINGS_ERROR = 'wings_error';
    public const TYPE_NETWORK_ERROR = 'network_error';
    public const TYPE_STARTUP_FAILED = 'startup_failed';
    public const TYPE_OOM = 'out_of_memory';
    public const TYPE_DISK_FULL = 'disk_full';
    public const TYPE_PLUGIN_INSTALLED = 'plugin_installed';
    public const TYPE_PLUGIN_UPDATED = 'plugin_updated';
    public const TYPE_PLUGIN_REMOVED = 'plugin_removed';

    public $timestamps = false;

    protected $guarded = [
        'id',
        'timestamp',
    ];

    protected $casts = [
        'details' => 'array',
        'timestamp' => 'datetime',
    ];

    public static array $validationRules = [
        'server_id' => ['required', 'integer', 'exists:servers,id'],
        'level' => ['required', 'string', 'in:info,warning,error,critical'],
        'type' => ['required', 'string'],
        'message' => ['required', 'string'],
        'details' => ['nullable', 'array'],
    ];

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\Server, $this>
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    /**
     * Get the prunable model query.
     * Automatically deletes logs older than 30 days.
     */
    public function prunable()
    {
        return static::where('timestamp', '<=', Carbon::now()->subDays(30));
    }
}