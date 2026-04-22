<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FreePackage extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'free_packages';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'description',
        'image',
        'memory',
        'disk',
        'cpu',
        'swap',
        'io',
        'database_limit',
        'allocation_limit',
        'backup_limit',
        'node_ids',
        'egg_ids',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'memory' => 'integer',
        'disk' => 'integer',
        'cpu' => 'integer',
        'swap' => 'integer',
        'io' => 'integer',
        'database_limit' => 'integer',
        'allocation_limit' => 'integer',
        'backup_limit' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Get the servers that belong to this free package.
     */
    public function servers(): HasMany
    {
        return $this->hasMany(Server::class, 'free_package_id');
    }

    /**
     * Get array of node IDs from CSV string.
     */
    public function getNodeIdsArray(): array
    {
        if (empty($this->node_ids)) {
            return [];
        }

        return array_map('intval', explode(',', $this->node_ids));
    }

    /**
     * Get array of egg IDs from CSV string.
     */
    public function getEggIdsArray(): array
    {
        if (empty($this->egg_ids)) {
            return [];
        }

        return array_map('intval', explode(',', $this->egg_ids));
    }

    /**
     * Check if package is available for use.
     */
    public function isAvailable(): bool
    {
        return $this->is_active && 
               !empty($this->node_ids) && 
               !empty($this->egg_ids);
    }

    /**
     * Get nodes for this package.
     */
    public function getNodes()
    {
        $nodeIds = $this->getNodeIdsArray();
        
        if (empty($nodeIds)) {
            return collect([]);
        }

        return Node::whereIn('id', $nodeIds)->get();
    }

    /**
     * Get eggs for this package.
     */
    public function getEggs()
    {
        $eggIds = $this->getEggIdsArray();
        
        if (empty($eggIds)) {
            return collect([]);
        }

        return Egg::whereIn('id', $eggIds)->get();
    }

    /**
     * Check if a specific egg ID is available in this package.
     */
    public function hasEgg(int $eggId): bool
    {
        return in_array($eggId, $this->getEggIdsArray());
    }

    /**
     * Check if a specific node ID is available in this package.
     */
    public function hasNode(int $nodeId): bool
    {
        return in_array($nodeId, $this->getNodeIdsArray());
    }
}