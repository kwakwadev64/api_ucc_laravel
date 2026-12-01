<x-filament-panels::page>
    <div class="max-w-xl mx-auto space-y-6">

        @if (count($recoveryCodes) > 0)

            <x-filament::section>
                <x-slot name="heading">
                    Codes de récupération
                </x-slot>

                <div class="space-y-4">
                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        Conservez ces 10 codes dans un endroit sûr.
                        Chaque code ne peut être utilisé qu'une seule fois.
                        Ils ne seront plus affichés après avoir quitté cette page.
                    </p>

                    <div class="grid grid-cols-2 gap-3">
                        @foreach ($recoveryCodes as $recoveryCode)
                            <div class="rounded-lg bg-gray-100 dark:bg-gray-800 p-3 text-center font-mono">
                                {{ $recoveryCode }}
                            </div>
                        @endforeach
                    </div>

                    <x-filament::button
                        color="gray"
                        icon="heroicon-o-clipboard-document"
                        x-on:click="
                            (async () => {
                                const text = @js(implode("\n", $recoveryCodes));

                                try {
                                    if (navigator.clipboard && window.isSecureContext) {
                                        await navigator.clipboard.writeText(text);
                                    } else {
                                        const textarea = document.createElement('textarea');

                                        textarea.value = text;
                                        textarea.style.position = 'fixed';
                                        textarea.style.left = '-9999px';

                                        document.body.appendChild(textarea);
                                        textarea.focus();
                                        textarea.select();

                                        const copied = document.execCommand('copy');

                                        textarea.remove();

                                        if (!copied) {
                                            throw new Error('Échec de la copie');
                                        }
                                    }

                                    alert('Les 10 codes de récupération ont été copiés.');
                                } catch (error) {
                                    window.prompt(
                                        'Copiez manuellement vos codes de récupération :',
                                        text
                                    );
                                }
                            })()
                        "
                    >
                        Copier les codes
                    </x-filament::button>
                </div>
            </x-filament::section>

        @elseif (! $isEnabled)

            <x-filament::section>
                <x-slot name="heading">
                    Configurer Google Authenticator
                </x-slot>

                <div class="space-y-5">

                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        Installez Google Authenticator sur votre téléphone,
                        puis scannez ce QR code.
                    </p>

                    <div class="flex justify-center rounded-xl bg-white p-4">
                        <img
                            src="{{ $qrCodeDataUri }}"
                            alt="QR code Google Authenticator"
                            class="w-64 h-64"
                        >
                    </div>

                    <p class="text-sm text-center text-gray-500">
                        Après le scan, saisissez le code à 6 chiffres
                        affiché dans votre application.
                    </p>

                    <form wire:submit="enableTwoFactor" class="space-y-4">

                        <x-filament::input.wrapper>
                            <x-filament::input
                                type="text"
                                wire:model="code"
                                placeholder="000000"
                                maxlength="6"
                                inputmode="numeric"
                                autocomplete="one-time-code"
                            />
                        </x-filament::input.wrapper>

                        @error('code')
                            <p class="text-sm text-danger-600">
                                {{ $message }}
                            </p>
                        @enderror

                        <x-filament::button type="submit" class="w-full">
                            Activer la protection
                        </x-filament::button>

                    </form>
                </div>
            </x-filament::section>

        @else

            <x-filament::section>
                <x-slot name="heading">
                    Vérification de sécurité
                </x-slot>

                <div class="space-y-5">

                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        Saisissez le code à 6 chiffres fourni par
                        Google Authenticator.
                    </p>

                    <form wire:submit="verifyTwoFactor" class="space-y-4">

                        <x-filament::input.wrapper>
                            <x-filament::input
                                type="text"
                                wire:model="code"
                                placeholder="000000"
                                maxlength="6"
                                inputmode="numeric"
                                autocomplete="one-time-code"
                            />
                        </x-filament::input.wrapper>

                        @error('code')
                            <p class="text-sm text-danger-600">
                                {{ $message }}
                            </p>
                        @enderror

                        <x-filament::button type="submit" class="w-full">
                            Vérifier
                        </x-filament::button>

                    </form>

                    <x-filament::section collapsible collapsed>
                        <x-slot name="heading">
                            Utiliser un code de récupération
                        </x-slot>

                        <form wire:submit="verifyRecoveryCode" class="space-y-4">

                            <x-filament::input.wrapper>
                                <x-filament::input
                                    type="text"
                                    wire:model="recoveryCode"
                                    placeholder="XXXXX-XXXXX"
                                    autocomplete="off"
                                />
                            </x-filament::input.wrapper>

                            @error('recoveryCode')
                                <p class="text-sm text-danger-600">
                                    {{ $message }}
                                </p>
                            @enderror

                            <x-filament::button type="submit" color="gray">
                                Utiliser ce code
                            </x-filament::button>

                        </form>
                    </x-filament::section>

                </div>
            </x-filament::section>

        @endif

    </div>
</x-filament-panels::page>
