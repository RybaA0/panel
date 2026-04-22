<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Model;

class AffiliateLog extends Model
{
    public const TYPE_REWARD = 'reward';
    public const TYPE_WITHDRAW = 'withdraw';

    public const RESOURCE_NAME = 'affiliate_log';

    /**
     * @var bool
     */
    public $timestamps = false;

    /**
     * @var string[]
     */
    protected $fillable = [
        'type',
        'owner_id',
        'user_id',
        'total_amount',
        'reward_amount',
        'reward_discount',
        'paid',
        'timestamp',
    ];

    /**
     * @var null[]
     */
    protected $attributes = [
        'user_id' => null,
        'total_amount' => 0,
        'reward_discount' => 0,
        'paid' => false,
    ];

    /**
     * @var string[]
     */
    protected $casts = [
        'paid' => 'boolean',
        'timestamp' => 'datetime',
    ];
}