<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $server_id
 * @property int $domain_id
 * @property string $subdomain
 * @property string $full_domain
 * @property string|null $cloudflare_record_id
 * @property string $target
 * @property int|null $port
 * @property string $status
 * @property string|null $error_message
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property User $user
 * @property Server $server
 * @property GZSubdomainDomain $domain
 */
class GZSubdomain extends Model
{
    /**
     * The resource name for this model when it is transformed into an
     * API representation using fractal.
     */
    public const RESOURCE_NAME = 'subdomain';

    protected $table = 'gz_subdomains';

    protected $fillable = [
        'user_id',
        'server_id',
        'domain_id',
        'subdomain',
        'full_domain',
        'cloudflare_record_id',
        'target',
        'port',
        'status',
        'error_message',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'server_id' => 'integer',
        'domain_id' => 'integer',
        'port' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Status constants.
     */
    const STATUS_ACTIVE = 'active';
    const STATUS_PENDING = 'pending';
    const STATUS_FAILED = 'failed';

    /**
     * Get the user who owns this subdomain.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the server this subdomain belongs to.
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    /**
     * Get the domain configuration.
     */
    public function domain(): BelongsTo
    {
        return $this->belongsTo(GZSubdomainDomain::class, 'domain_id');
    }

    /**
     * Scope to get only active subdomains.
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope to get subdomains by server.
     */
    public function scopeByServer($query, int $serverId)
    {
        return $query->where('server_id', $serverId);
    }

    /**
     * Scope to get subdomains by user.
     */
    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope to get pending subdomains.
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope to get failed subdomains.
     */
    public function scopeFailed($query)
    {
        return $query->where('status', self::STATUS_FAILED);
    }

    /**
     * Check if subdomain is active.
     */
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Check if subdomain is pending.
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if subdomain has failed.
     */
    public function hasFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    /**
     * Mark subdomain as active.
     */
    public function markAsActive(): void
    {
        $this->update([
            'status' => self::STATUS_ACTIVE,
            'error_message' => null,
        ]);
    }

    /**
     * Mark subdomain as failed with error message.
     */
    public function markAsFailed(string $errorMessage): void
    {
        $this->update([
            'status' => self::STATUS_FAILED,
            'error_message' => $errorMessage,
        ]);
    }

    /**
     * Get status badge color for UI.
     */
    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            self::STATUS_ACTIVE => 'success',
            self::STATUS_PENDING => 'warning',
            self::STATUS_FAILED => 'danger',
            default => 'default',
        };
    }

    /**
     * Get status display text.
     */
    public function getStatusDisplayAttribute(): string
    {
        return match($this->status) {
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_PENDING => 'Pending',
            self::STATUS_FAILED => 'Failed',
            default => 'Unknown',
        };
    }

    /**
     * Get full target with port if applicable.
     */
    public function getFullTargetAttribute(): string
    {
        if ($this->port) {
            return "{$this->target}:{$this->port}";
        }

        return $this->target;
    }
}