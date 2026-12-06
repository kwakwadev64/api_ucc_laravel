<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AuditTrail;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

use function Livewire\before;
use function Livewire\on;

class AuditServiceProvider extends ServiceProvider
{
    public function boot(AuditTrail $audit): void
    {
        Event::listen(RequestHandled::class, $audit->requestHandled(...));

        Event::listen([Login::class, Logout::class], function (Login|Logout $event) use ($audit): void {
            if ($event->user instanceof User) {
                $audit->actor($event->user);
            }
        });

        foreach (['created', 'updated', 'deleted', 'restored'] as $event) {
            Event::listen('eloquent.'.$event.': *', function (string $name, array $payload) use ($audit, $event): void {
                $audit->modelChanged($event, $payload[0]);
            });
        }

        before('snapshot-verified', $audit->filamentSnapshot(...));
        on('hydrate', $audit->filamentComponent(...));
        on('call', $audit->filamentCall(...));

        Event::listen([JobProcessed::class, JobExceptionOccurred::class], function (JobProcessed|JobExceptionOccurred $event) use ($audit): void {
            $name = $event->job->resolveName();
            if (str_starts_with($name, 'App\\Jobs\\')) {
                $outcome = match (true) {
                    $event instanceof JobExceptionOccurred, $event->job->hasFailed() => 'failed',
                    $event->job->isReleased() => 'incomplete',
                    default => 'success',
                };

                $audit->write('job.executed', $outcome, data: [
                    'operation' => class_basename($name),
                    'details' => ['attempt' => $event->job->attempts()],
                ]);
            }
        });

        Event::listen(CommandFinished::class, function (CommandFinished $event) use ($audit): void {
            if (in_array($event->command, ['notifications:dispatch-scheduled', 'documents:privatize'], true)) {
                $audit->write('command.executed', $event->exitCode === 0 ? 'success' : 'failed', data: [
                    'operation' => $event->command,
                    'details' => ['exit_code' => $event->exitCode],
                ]);
            }
        });
    }
}
