<?php

namespace Pterodactyl\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $admin_id
 * @property string $admin_username
 * @property string $action
 * @property string $action_category
 * @property string $description
 * @property string $ip_address
 * @property string|null $user_agent
 * @property string $url
 * @property string $method
 * @property array|null $details
 * @property Carbon $created_at
 * @property User|null $admin
 */
class AdminLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'admin_logs';

    protected $fillable = [
        'admin_id',
        'admin_username',
        'action',
        'action_category',
        'description',
        'ip_address',
        'user_agent',
        'url',
        'method',
        'details',
    ];

    protected $casts = [
        'details' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Admin who performed the action.
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /**
     * Scope to get recent logs.
     */
    public function scopeRecent($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    /**
     * Scope to filter by admin.
     */
    public function scopeByAdmin($query, ?int $adminId)
    {
        if ($adminId) {
            return $query->where('admin_id', $adminId);
        }
        return $query;
    }

    /**
     * Scope to filter by category.
     */
    public function scopeByCategory($query, ?string $category)
    {
        if ($category) {
            return $query->where('action_category', $category);
        }
        return $query;
    }

    /**
     * Scope to filter by date range.
     */
    public function scopeDateRange($query, ?string $from, ?string $to)
    {
        if ($from) {
            $query->where('created_at', '>=', Carbon::parse($from)->startOfDay());
        }
        if ($to) {
            $query->where('created_at', '<=', Carbon::parse($to)->endOfDay());
        }
        return $query;
    }

    /**
     * Get relative time in Polish.
     */
    public function getTimeAgoAttribute(): string
    {
        $now = Carbon::now();
        $diff = $this->created_at->diffInSeconds($now);

        if ($diff < 60) {
            return 'przed chwilą';
        } elseif ($diff < 3600) {
            $minutes = floor($diff / 60);
            if ($minutes == 1) {
                return 'minutę temu';
            } elseif ($minutes < 5) {
                return $minutes . ' minuty temu';
            } else {
                return $minutes . ' minut temu';
            }
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            if ($hours == 1) {
                return 'godzinę temu';
            } elseif ($hours < 5) {
                return $hours . ' godziny temu';
            } else {
                return $hours . ' godzin temu';
            }
        } elseif ($diff < 172800) {
            return 'wczoraj';
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return $days . ' dni temu';
        } else {
            return $this->created_at->format('d.m.Y H:i');
        }
    }

    /**
     * Get icon for action category.
     */
    public function getCategoryIconAttribute(): string
    {
        return match($this->action_category) {
            'server' => 'fa-server',
            'user' => 'fa-user',
            'settings' => 'fa-cog',
            'node' => 'fa-sitemap',
            'database' => 'fa-database',
            'location' => 'fa-globe',
            'nest' => 'fa-th-large',
            'egg' => 'fa-egg',
            'mount' => 'fa-magic',
            'api' => 'fa-gamepad',
            'shop' => 'fa-shopping-cart',
            'gzteam' => 'fa-cube',
            'gzfree' => 'fa-gift',
            'ticketpro' => 'fa-ticket',
            default => 'fa-file-text',
        };
    }

    /**
     * Get badge color for HTTP method.
     */
    public function getMethodBadgeAttribute(): string
    {
        return match($this->method) {
            'GET' => 'info',
            'POST' => 'success',
            'PATCH', 'PUT' => 'warning',
            'DELETE' => 'danger',
            default => 'default',
        };
    }
}