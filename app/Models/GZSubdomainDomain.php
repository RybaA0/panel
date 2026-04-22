<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $domain
 * @property string|null $description
 * @property string|null $cloudflare_zone_id
 * @property array|null $allowed_eggs
 * @property string $record_type
 * @property string|null $protocol
 * @property string $protocol_type
 * @property bool $is_active
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class GZSubdomainDomain extends Model
{
    /**
     * The resource name for this model when it is transformed into an
     * API representation using fractal.
     */
    public const RESOURCE_NAME = 'subdomain_domain';

    protected $table = 'gz_subdomain_domains';

    protected $fillable = [
        'domain',
        'description',
        'cloudflare_zone_id',
        'allowed_eggs',
        'record_type',
        'protocol',
        'protocol_type',
        'target_hostname',
        'is_active',
    ];

    /**
     * Accessor for zone_id to map to cloudflare_zone_id
     */
    public function getZoneIdAttribute()
    {
        return $this->cloudflare_zone_id;
    }

    /**
     * Mutator for zone_id to map to cloudflare_zone_id
     */
    public function setZoneIdAttribute($value)
    {
        $this->attributes['cloudflare_zone_id'] = $value;
    }

    protected $casts = [
        'allowed_eggs' => 'array',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get all subdomains using this domain.
     */
    public function subdomains(): HasMany
    {
        return $this->hasMany(GZSubdomain::class, 'domain_id');
    }

    /**
     * Check if this domain is allowed for a specific egg.
     */
    public function isAllowedForEgg(int $eggId): bool
    {
        // If allowed_eggs is null or empty, it's allowed for all eggs
        if (empty($this->allowed_eggs)) {
            return true;
        }

        return in_array($eggId, $this->allowed_eggs);
    }

    /**
     * Get the full protocol string for SRV records.
     * Example: "_minecraft._tcp"
     */
    public function getFullProtocol(): string
    {
        if (empty($this->protocol)) {
            return '';
        }

        return "_{$this->protocol}._{$this->protocol_type}";
    }

    /**
     * Scope to get only active domains.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get domains allowed for a specific egg.
     */
    public function scopeForEgg($query, int $eggId)
    {
        return $query->where(function ($q) use ($eggId) {
            $q->whereNull('allowed_eggs')
              ->orWhere('allowed_eggs', '[]')
              ->orWhereRaw('JSON_CONTAINS(allowed_eggs, ?)', [json_encode($eggId)]);
        });
    }

    /**
     * Get formatted allowed eggs display string.
     */
    public function getAllowedEggsDisplayAttribute(): string
    {
        if (empty($this->allowed_eggs)) {
            return 'All Eggs';
        }

        return 'Eggs: ' . implode(', ', $this->allowed_eggs);
    }

    /**
     * Get record type badge color for UI.
     */
    public function getRecordTypeBadgeAttribute(): string
    {
        return match($this->record_type) {
            'CNAME' => 'primary',
            'SRV' => 'success',
            'A' => 'info',
            default => 'default',
        };
    }
}