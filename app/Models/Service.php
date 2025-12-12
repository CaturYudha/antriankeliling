<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $fillable = ['name', 'prefix', 'padding', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function queues(): HasMany
    {
        return $this->hasMany(Queue::class);
    }

    public function eventUserServices(): HasMany
    {
        return $this->hasMany(EventUserService::class);
    }

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_user_service')
            ->withPivot(['user_id', 'started_at', 'ended_at'])
            ->withTimestamps();
    }
}
