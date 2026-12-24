<?php

namespace App\Models;

use Database\Factories\PortfolioAnalyticsEventFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortfolioAnalyticsEvent extends Model
{
    /** @use HasFactory<PortfolioAnalyticsEventFactory> */
    use HasFactory, HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'visitor_id',
        'user_id',
        'event',
        'subject_type',
        'subject_id',
        'metadata',
        'platform',
        'device_type',
        'browser',
        'traffic_source',
        'social_network',
        'referrer_host',
        'route_name',
        'http_method',
        'status_code',
        'account_hash',
        'action_name',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
