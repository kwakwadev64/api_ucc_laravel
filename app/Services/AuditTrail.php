<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Throwable;

class AuditTrail
{
    public function requestHandled(RequestHandled $event): void
    {
        $request = $event->request;
        $response = $event->response;
        $status = $response->getStatusCode();
        $route = $request->route();
        $name = $route?->getName();
        $uri = $route?->uri();
        $actions = $request->attributes->get('audit.actions', []);
        $subjects = array_filter($route?->parameters() ?? [], fn ($parameter) => $parameter instanceof Model);
        $subject = end($subjects) ?: null;

        $type = match (true) {
            in_array($name, ['login', 'api.login'], true),
            $uri === 'api/login-site',
            in_array($uri, ['api/auth/google/exchange', 'api/auth/facebook/exchange'], true) => 'auth.login',
            in_array($name, ['logout', 'api.logout', 'filament.admin.auth.logout'], true) => 'auth.logout',
            in_array($name, ['register', 'api.register'], true),
            in_array($uri, ['api/auth/google/complete-registration', 'api/auth/facebook/complete-registration'], true) => 'auth.register',
            in_array($name, ['password.email', 'api.password.email', 'password.store', 'api.password.store'], true),
            in_array($uri, ['profile/password/update', 'api/profile/password/update'], true) => 'auth.password',
            in_array($name, ['verification.verify', 'api.verification.verify', 'verification.send', 'api.verification.send'], true) => 'auth.email',
            $actions !== [] => 'filament.action',
            default => 'http.request',
        };

        $exception = $response->exception ?? null;
        $outcome = match (true) {
            $status >= 400, $exception instanceof ValidationException, $exception instanceof AuthenticationException => 'failed',
            $type === 'auth.login' && in_array($uri, ['api/auth/google/exchange', 'api/auth/facebook/exchange'], true)
                && ! $request->attributes->has('audit.token_issued') => 'incomplete',
            $type === 'filament.action' => 'observed',
            default => 'success',
        };

        $this->write(
            $request->attributes->get('audit.event', $type),
            $outcome === 'failed' ? $outcome : $request->attributes->get('audit.outcome', $outcome),
            request: $request,
            data: [
                'http_status' => $status,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'details' => $actions === [] ? null : ['actions' => $actions],
            ],
        );
    }

    public function actor(User $user, ?Request $request = null): void
    {
        $request ??= $this->currentRequest();
        $request?->attributes->set('audit.actor', $user);
    }

    public function authentication(string $event, string $outcome): void
    {
        $request = $this->currentRequest();
        $request?->attributes->set('audit.event', $event);
        $request?->attributes->set('audit.outcome', $outcome);
    }

    public function modelChanged(string $event, Model $model): void
    {
        if ($model instanceof PersonalAccessToken && $event === 'created') {
            $request = $this->currentRequest();
            if ($request && $model->tokenable_type === (new User)->getMorphClass()) {
                $request->attributes->set('audit.token_issued', true);
                $request->attributes->set('audit.token_actor_id', $model->tokenable_id);
            }

            return;
        }

        if (! str_starts_with($model::class, 'App\\Models\\') || $model instanceof AuditLog) {
            return;
        }

        $fields = $event === 'updated' ? array_values(array_diff(
            array_keys($model->getChanges()),
            $model->getHidden(),
            [$model->getUpdatedAtColumn()],
        )) : [];

        // Les mises à jour automatiques de l’horodatage ne sont pas des changements métier.
        if ($event === 'updated' && $fields === [] && count($model->getChanges()) === 1
            && $model->wasChanged($model->getUpdatedAtColumn())) {
            return;
        }

        $this->write('model.'.$event, 'success', data: [
            'subject_type' => class_basename($model),
            'subject_id' => $model->getKey(),
            'details' => $fields === [] ? null : ['fields' => $fields],
        ], connection: $model->getConnectionName());
    }

    public function batch(string $operation, Model $model, int $count, ?Model $subject = null): void
    {
        if ($count === 0) {
            return;
        }

        $subject ??= $model;

        $this->write('model.batch', 'success', data: [
            'operation' => $operation,
            'subject_type' => class_basename($subject),
            'subject_id' => $subject->getKey(),
            'details' => ['affected_rows' => $count, 'model' => class_basename($model)],
        ], connection: $model->getConnectionName());
    }

    public function filamentSnapshot(array $snapshot): void
    {
        // Le contexte du panel figure dans l’instantané dont Livewire a vérifié la signature.
        if (is_string($snapshot['memo']['filamentPanel'] ?? null)) {
            $this->currentRequest()?->attributes->set('audit.filament', true);
        }
    }

    public function filamentComponent(object $component): void
    {
        $request = $this->currentRequest();

        if ($request && $this->isFilamentComponent($component)) {
            $request->attributes->set('audit.filament', true);
            $request->attributes->set('audit.operation', class_basename($component));
        }
    }

    public function filamentCall(object $component, mixed $method): void
    {
        $request = $this->currentRequest();
        if (! $request || ! $this->isFilamentComponent($component) || ! is_string($method)
            || ($method !== '__dispatch' && ! method_exists($component, $method))) {
            return;
        }

        $operation = class_basename($component).'::'.$method;

        $actions = $request->attributes->get('audit.actions', []);
        if (count($actions) < 30) {
            $actions[] = $operation;
        }

        $request->attributes->set('audit.actions', $actions);
        $request->attributes->set('audit.operation', $operation);
    }

    public function write(
        string $event,
        string $outcome,
        ?Request $request = null,
        array $data = [],
        ?string $connection = null,
    ): void {
        $request ??= $this->currentRequest();
        $actor = $request ? $this->resolveActor($request) : null;
        $actorId = $request?->attributes->get('audit.token_actor_id') ?? $actor?->getKey();
        $route = $request?->route();
        $ip = $request?->ip();

        if ($request && ! $request->attributes->has('audit.request_id')) {
            $request->attributes->set('audit.request_id', (string) Str::uuid());
        }

        $row = array_replace([
            'actor_id' => $actorId,
            'actor_role' => $actor?->getKey() == $actorId ? $actor?->role : null,
            'source' => $this->source($request),
            'event' => $event,
            'outcome' => $outcome,
            'request_id' => $request?->attributes->get('audit.request_id'),
            'ip_address' => filter_var($ip, FILTER_VALIDATE_IP) ?: null,
            'http_method' => $request?->getMethod(),
            'route' => $route?->getName() ?? $route?->uri(),
            'operation' => $request?->attributes->get('audit.operation'),
            'created_at' => now(),
        ], $data);

        try {
            if (isset($row['details'])) {
                $row['details'] = json_encode($row['details'], JSON_THROW_ON_ERROR);
            }

            $database = DB::connection($connection);
            $insert = fn () => $database->table('audit_logs')->insert($row);

            // Un point de sauvegarde protège la transaction métier en cas d’échec de l’audit.
            if ($database->transactionLevel() > 0) {
                $database->transaction($insert);
            } else {
                $insert();
            }
        } catch (Throwable $exception) {
            Log::error('Écriture du journal d’audit indisponible', [
                'event' => $event,
                'source' => $row['source'],
                'request_id' => $row['request_id'],
                'error_type' => $exception::class,
            ]);
        }
    }

    private function isFilamentComponent(object $component): bool
    {
        return Str::startsWith($component::class, ['App\\Filament\\', 'Filament\\']);
    }

    private function currentRequest(): ?Request
    {
        $request = app('request');

        return $request->route() ? $request : null;
    }

    private function resolveActor(Request $request): ?User
    {
        try {
            $actor = $request->attributes->get('audit.actor') ?? $request->user();

            return $actor instanceof User ? $actor : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function source(?Request $request): string
    {
        return match (true) {
            $request === null => 'system',
            $request->routeIs('filament.*'), $request->attributes->get('audit.filament') === true => 'filament',
            $request->is('api', 'api/*') => 'api',
            default => 'web',
        };
    }
}
