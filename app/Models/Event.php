<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    protected $fillable = [
        'name',
        'location',
        'description',
        'starts_at',
        'ends_at',
        'is_active',
        'assigned_user_id',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(function (Builder $q) {
                $q->whereNull('starts_at')
                    ->orWhere(function (Builder $range) {
                        $range->where('starts_at', '<=', now())
                            ->where(function (Builder $end) {
                                $end->whereNull('ends_at')->orWhere('ends_at', '>=', now());
                            });
                    });
            });
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function eventUserServices(): HasMany
    {
        return $this->hasMany(EventUserService::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'event_user_service')
            ->withPivot(['user_id', 'started_at', 'ended_at'])
            ->wherePivotNull('ended_at')
            ->withTimestamps();
    }

    public function queues(): HasMany
    {
        return $this->hasMany(Queue::class);
    }
}
