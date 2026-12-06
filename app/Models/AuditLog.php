<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const SOURCES = [
        'web' => 'Site web',
        'api' => 'API / front',
        'filament' => 'Administration Filament',
        'system' => 'Système',
    ];

    public const EVENTS = [
        'http.request' => 'Requête HTTP',
        'auth.login' => 'Connexion',
        'auth.logout' => 'Déconnexion',
        'auth.register' => 'Inscription',
        'auth.password' => 'Mot de passe',
        'auth.email' => 'Vérification de l’e-mail',
        'auth.oauth' => 'Retour Google / Facebook',
        'auth.2fa' => 'Double authentification',
        'filament.action' => 'Action Filament',
        'model.created' => 'Création',
        'model.updated' => 'Modification',
        'model.deleted' => 'Suppression',
        'model.restored' => 'Restauration',
        'model.batch' => 'Modification en lot',
        'job.executed' => 'Traitement en file',
        'command.executed' => 'Commande système',
    ];

    public const OUTCOMES = [
        'success' => 'Réussite',
        'failed' => 'Échec',
        'incomplete' => 'À poursuivre',
        'observed' => 'Observé',
    ];

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
