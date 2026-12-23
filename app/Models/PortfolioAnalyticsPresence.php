<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortfolioAnalyticsPresence extends Model
{
    protected $primaryKey = 'visitor_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'visitor_id',
        'user_id',
        'account_hash',
        'platform',
        'device_type',
        'browser',
        'traffic_source',
        'social_network',
        'referrer_host',
        'route_name',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
