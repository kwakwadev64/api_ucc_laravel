<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HubNotificationRecipient extends Model
{
    protected $fillable = [
        'hub_notification_id',
        'user_id',
        'read_at',
        'push_status',
        'push_sent_at',
        'push_error',
    ];

    protected $hidden = ['push_accepted_device_ids', 'push_error'];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'push_sent_at' => 'datetime',
            'push_accepted_device_ids' => 'array',
        ];
    }

    // Notification concernée
    public function notification(): BelongsTo
    {
        return $this->belongsTo(HubNotification::class, 'hub_notification_id');
    }

    // Utilisateur destinataire
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
