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

        <x-filament::section>
            <x-slot name="heading">{{ __('Configurer Reverb en production') }}</x-slot>
            <x-slot name="description">
                {{ __('Cette page enregistre les identifiants et l’adresse publique. Le processus Reverb et le proxy WebSocket restent à configurer sur l’hébergement.') }}
            </x-slot>

            <ol class="list-decimal space-y-2 pl-5 text-sm text-gray-600 dark:text-gray-400">
                <li>
                    {{ __('Sur le serveur de production, déploie le paquet Reverb puis génère ou récupère les identifiants de l’application avec') }}
                    <code>php artisan reverb:install</code>.
                </li>
                <li>
                    {{ __('Dans le formulaire ci-dessous, choisis Reverb, renseigne le nom DNS public (sans protocole), le port public 443, le protocole https, puis les champs App ID, App Key et App Secret. Enregistre les intégrations.') }}
                </li>
                <li>
                    {{ __('Sur l’hébergement, configure le serveur Reverb sur son port interne, par exemple') }}
                    <code>REVERB_SERVER_HOST=0.0.0.0</code> et <code>REVERB_SERVER_PORT=8080</code>.
                    {{ __('Ces deux valeurs ne sont pas le port public saisi dans Filament.') }}
                </li>
                <li>
                    {{ __('Fais pointer un sous-domaine WebSocket vers le serveur, active HTTPS et configure le proxy pour transmettre les routes /app et /apps ainsi que les en-têtes WebSocket Upgrade et Connection vers le port interne.') }}
                </li>
                <li>
                    {{ __('Garde') }} <code>php artisan reverb:start</code> {{ __('actif avec Supervisor ou un service équivalent. Après un changement des clés, redémarre Reverb et les workers de queue. APP_URL doit correspondre au domaine public du site.') }}
                </li>
            </ol>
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
