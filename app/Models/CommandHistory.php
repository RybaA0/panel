<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $server_id
 * @property int $user_id
 * @property string $command
 * @property \Carbon\Carbon $executed_at
 */
class CommandHistory extends Model
{
    /**
     * The resource name for this model when it is transformed into an
     * API representation using fractal.
     */
    public const RESOURCE_NAME = 'command_history';

    /**
     * The table associated with the model.
     */
    protected $table = 'command_history';

    /**
     * Indicates if the model should be timestamped.
     */
    public $timestamps = false;

    /**
     * The attributes that should be mutated to dates.
     */
    protected $casts = [
        'executed_at' => 'datetime',
    ];

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'server_id',
        'user_id',
        'command',
        'executed_at',
    ];

    /**
     * Get the server that this command history belongs to.
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    /**
     * Get the user that executed this command.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}