<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <div class="flex items-start gap-3">
                <x-filament::icon icon="heroicon-o-shield-check" class="mt-0.5 size-5 text-success-600" />
                <div class="space-y-1">
                    <h2 class="font-semibold">{{ __('Coffre chiffré des intégrations') }}</h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Les valeurs sont chiffrées avant d’être enregistrées en base. Une valeur enregistrée n’est jamais préremplie dans ce formulaire : saisissez une nouvelle valeur pour la remplacer, ou activez sa suppression.') }}
                    </p>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        {{ __('La clé') }} <code>APP_KEY</code> {{ __('qui chiffre ce coffre et les accès de démarrage à la base doivent rester fournis par l’environnement de déploiement. Sans eux, l’application ne peut pas lire ce coffre.') }}
                    </p>
                </div>
            </div>
        </x-filament::section>

        <form wire:submit="save" class="space-y-6">
            {{ $this->form }}

            <div class="flex justify-end">
                <x-filament::button type="submit" icon="heroicon-o-lock-closed">
                    {{ __('Enregistrer les intégrations') }}
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
