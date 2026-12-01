@php
    $user = auth()->user();

    abort_unless(
        $user instanceof \App\Models\User
        && $user->role === 'super_admin'
        && $user->is_active === true,
        403
    );
@endphp

<x-filament-panels::page>
    <div class="space-y-6">

        <div>
            <x-filament::link
                :href="\App\Filament\Resources\HubNotificationResource::getUrl('index')"
                icon="heroicon-o-arrow-left"
                size="sm"
            >
                Retour aux notifications envoyées
            </x-filament::link>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="mb-6">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                    Nouvelle notification FSI Hub
                </h2>

                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Rédigez votre message et choisissez les utilisateurs qui le recevront.
                </p>
            </div>

            <form wire:submit="send" class="space-y-6">

                {{ $this->form }}

                <div class="flex justify-end border-t border-gray-200 pt-5 dark:border-gray-700">
                    <x-filament::button
                        type="submit"
                        icon="heroicon-o-paper-airplane"
                        color="primary"
                    >
                        Envoyer la notification
                    </x-filament::button>
                </div>

            </form>
        </div>

    </div>
</x-filament-panels::page>
