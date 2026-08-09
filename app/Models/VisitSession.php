<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VisitSession extends Model
{
    public const STATUS_STARTED = 'started';

    public const STATUS_GPS_PENDING = 'gps_pending';

    public const STATUS_EN_ROUTE = 'en_route';

    public const STATUS_NEAR_ARRIVAL = 'near_arrival';

    public const STATUS_ARRIVED = 'arrived';

    public const STATUS_ENDED = 'ended';

    public const STATUS_ABANDONED = 'abandoned';

    public const STATUS_GPS_DENIED = 'gps_denied';

    protected $fillable = [
        'company_id',
        'session_token',
        'status',
        'source',
        'device_type',
        'user_agent',
        'start_lat',
        'start_lng',
        'origin_lat',
        'origin_lng',
        'last_lat',
        'last_lng',
        'last_accuracy',
        'last_speed',
        'last_heading',
        'off_route',
        'distance_m_initial',
        'eta_seconds_initial',
        'eta_seconds',
        'distance_remaining_m',
        'started_at',
        'arrived_at',
        'ended_at',
        'duration_seconds',
    ];

    protected function casts(): array
    {
        return [
            'start_lat' => 'float',
            'start_lng' => 'float',
            'origin_lat' => 'float',
            'origin_lng' => 'float',
            'last_lat' => 'float',
            'last_lng' => 'float',
            'last_accuracy' => 'float',
            'last_speed' => 'float',
            'last_heading' => 'float',
            'off_route' => 'boolean',
            'started_at' => 'datetime',
            'arrived_at' => 'datetime',
            'ended_at' => 'datetime',
            'distance_m_initial' => 'integer',
            'eta_seconds_initial' => 'integer',
            'eta_seconds' => 'integer',
            'distance_remaining_m' => 'integer',
            'duration_seconds' => 'integer',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(VisitEvent::class);
    }

    public function locationPoints(): HasMany
    {
        return $this->hasMany(LocationPoint::class);
    }
}
