<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventUserService extends Model
{
    protected $table = 'event_user_service';

    protected $fillable = [
        'event_id',
        'user_id',
        'service_id',
        'started_at',
        'ended_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->whereNull('ended_at');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function queues(): HasMany
    {
        return $this->hasMany(Queue::class, 'service_id', 'service_id')
            ->whereColumn('event_id', 'event_user_service.event_id');
    }
}
