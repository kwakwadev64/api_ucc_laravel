<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use App\Models\Archive;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable implements FilamentUser, HasName
{
    use HasApiTokens, HasFactory, Notifiable;


    /**
     * Les champs autorisés en assignation massive
     */
 protected $fillable = [
    'first_name',
    'last_name',
    'email',
    'google_id',
    'facebook_id', // Ajout Facebook
    'phone',
    'matricule',
    'password',
    'role',
    'faculty_id',
    'promotion_id',
    'academic_year_id',
    'profile_photo',
    'is_active',
];


    /**
     * Les champs cachés dans les réponses JSON
     */
    protected $hidden = [
    'password',
    'remember_token',
    'google2fa_secret',
    'google2fa_recovery_codes',
];


    /**
     * Conversion des types
     */
   protected function casts(): array
{
    return [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',

        // Sécurité Google Authenticator
        'google2fa_secret' => 'encrypted',
        'google2fa_recovery_codes' => 'array',
        'google2fa_enabled_at' => 'datetime',
    ];
}


    /**
     * Autoriser l'accès au panel Filament
     */

/**
 * Autoriser uniquement les super administrateurs actifs
 * à accéder au panneau Filament.
 */
public function canAccessPanel(Panel $panel): bool
{
    return $panel->getId() === 'admin'
        && $this->is_active === true
        && $this->role === 'super_admin';
}



    /**
     * Nom affiché par Filament
     */
    public function getFilamentName(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }


    /**
     * Un utilisateur appartient à une faculté
     */
    public function faculty()
    {
        return $this->belongsTo(Faculty::class);
    }


    /**
     * Un étudiant appartient à une promotion
     */
    public function promotion()
    {
        return $this->belongsTo(Promotion::class);
    }
    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }


    /**
     * Un enseignant peut publier plusieurs cours
     */
    public function courses()
    {
        return $this->hasMany(Course::class, 'teacher_id');
    }

    /**
 * Horaires publiés par cet utilisateur.
 */
    public function schedules()
    {
        return $this->hasMany(Schedule::class, 'uploaded_by');
    }

    public function archives()
{
    return $this->hasMany(
        Archive::class,
        'uploaded_by'
    );
}

public function promotionRequests()
{
    return $this->hasMany(PromotionRequest::class);
}

public function sendPasswordResetNotification($token): void
{
    $this->notify(new \App\Notifications\CustomResetPasswordNotification($token));
}

// Notifications reçues par l'utilisateur
public function hubNotifications(): HasMany
{
    return $this->hasMany(HubNotificationRecipient::class);
}

// Appareils enregistrés pour les notifications push
public function deviceTokens(): HasMany
{
    return $this->hasMany(DeviceToken::class);
}

// Préférences de notifications
public function notificationPreferences(): HasMany
{
    return $this->hasMany(NotificationPreference::class);
}
}
