<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HubNotification extends Model
{
    protected $fillable = [
        'title',
        'body',
        'category',
        'audience_type',
        'data',
        'source_type',
        'source_id',
        'created_by',
        'scheduled_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'scheduled_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function scopeVisibleAt(Builder $query, DateTimeInterface $time): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', $time))
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', $time));
    }

    // Tous les destinataires de cette notification
    public function recipients(): HasMany
    {
        return $this->hasMany(HubNotificationRecipient::class);
    }

    // Administrateur ayant créé la notification
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
