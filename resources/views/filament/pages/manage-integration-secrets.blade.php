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
            <x-slot name="heading">{{ __('Configurer Gmail SMTP') }}</x-slot>
            <x-slot name="description">
                {{ __('Le refus SMTP 535 indique généralement que l’identifiant ou le secret Gmail est incorrect. Utilisez un mot de passe d’application dédié, jamais le mot de passe principal de Google.') }}
            </x-slot>

            <ol class="list-decimal space-y-2 pl-5 text-sm text-gray-600 dark:text-gray-400">
                <li>
                    {{ __('Activez la validation en deux étapes sur le compte Google expéditeur, puis créez un mot de passe d’application réservé à GauDev. Google exige la validation en deux étapes pour créer ce secret.') }}
                </li>
                <li>
                    {{ __('Dans le formulaire, sélectionnez SMTP et saisissez smtp.gmail.com, le port 587 avec STARTTLS (smtp), ou le port 465 avec SSL/TLS (smtps).') }}
                </li>
                <li>
                    {{ __('Dans Identifiant SMTP, mettez l’adresse Gmail complète. Dans Mot de passe SMTP, collez le mot de passe d’application de 16 caractères sans espaces. Ne mettez pas le mot de passe Google dans ces champs.') }}
                </li>
                <li>
                    {{ __('Utilisez la même adresse pour l’expéditeur, sauf si une autre adresse est déjà autorisée comme alias Gmail. Enregistrez les intégrations, puis vérifiez l’envoi vers une boîte que vous contrôlez.') }}
                </li>
                <li>
                    {{ __('Si l’erreur 535 persiste, vérifiez l’adresse complète et générez un nouveau mot de passe d’application. Google peut aussi masquer cette option pour certains comptes gérés ou protégés avancés.') }}
                </li>
            </ol>

            <a
                class="mt-4 inline-flex items-center gap-2 text-sm font-medium text-primary-600 hover:text-primary-500 dark:text-primary-400"
                href="https://support.google.com/mail/answer/185833?hl=fr"
                target="_blank"
                rel="noopener noreferrer"
            >
                {{ __('Lire l’aide officielle Google sur les mots de passe d’application') }}
                <x-filament::icon icon="heroicon-m-arrow-top-right-on-square" class="size-4" />
            </a>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">{{ __('Configurer le temps réel en production') }}</x-slot>
            <x-slot name="description">
                {{ __('Choisissez un service WebSocket accessible depuis votre hébergement, puis renseignez ses identifiants dans le formulaire.') }}
            </x-slot>

            <ol class="list-decimal space-y-2 pl-5 text-sm text-gray-600 dark:text-gray-400">
                <li>
                    {{ __('Avec un hébergement mutualisé Hostinger, choisissez Pusher et créez une application dans Pusher Channels. Récupérez son App ID, App Key, App Secret et son cluster : la clé API personnelle du compte Pusher ne convient pas.') }}
                </li>
                <li>
                    {{ __('Dans le formulaire, sélectionnez Pusher, saisissez ces trois identifiants et le cluster, puis laissez l’hôte personnalisé vide pour le service Pusher standard. Enregistrez les intégrations.') }}
                </li>
                <li>
                    {{ __('Les événements Laravel diffusés sont placés dans la file d’attente. Si') }}
                    <code>QUEUE_CONNECTION=database</code>, configurez une tâche cron Hostinger pour exécuter périodiquement
                    <code>php artisan queue:work --stop-when-empty --max-time=50</code> {{ __('depuis le dossier de l’application.') }}
                </li>
                <li>
                    {{ __('Reverb auto-hébergé demande un serveur externe qui accepte les connexions WebSocket entrantes. Ne le lancez pas sur le mutualisé et ne configurez pas localhost comme hôte public.') }}
                </li>
            </ol>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">{{ __('Configurer les notifications push avec Pusher Beams') }}</x-slot>
            <x-slot name="description">
                {{ __('Cette configuration concerne Pusher Beams (notifications push), distinct de Pusher Channels (temps réel). Elle fonctionne avec un hébergement mutualisé, sans processus WebSocket permanent.') }}
            </x-slot>

            <ol class="list-decimal space-y-2 pl-5 text-sm text-gray-600 dark:text-gray-400">
                <li>
                    {{ __('Dans Pusher, ouvrez l’instance Beams de GauDev, puis la section Clés. Copiez son Instance ID et sa Secret Key. Ne copiez pas la clé API personnelle du compte ni les clés d’une application Channels.') }}
                </li>
                <li>
                    {{ __('Dans le formulaire ci-dessous, ouvrez Notifications push · Pusher Beams, renseignez les deux valeurs et enregistrez. Le navigateur reçoit uniquement l’Instance ID ; la Secret Key reste dans le coffre chiffré côté serveur.') }}
                </li>
                <li>
                    {{ __('Chaque apprenant ou formateur active ensuite les rappels dans Notifications. Le navigateur demande son autorisation, puis GauDev associe cet appareil au compte connecté. Les rappels respectent le réglage du compte et ne sont pas envoyés si l’intégration est incomplète.') }}
                </li>
                <li>
                    {{ __('Pour le Web, l’adresse du site doit être en HTTPS. Le service worker GauDev intègre le worker Beams afin de conserver une seule inscription de service worker sur le domaine.') }}
                </li>
            </ol>

            <a
                class="mt-4 inline-flex items-center gap-2 text-sm font-medium text-primary-600 hover:text-primary-500 dark:text-primary-400"
                href="https://pusher.com/docs/beams/getting-started/web/sdk-integration/"
                target="_blank"
                rel="noopener noreferrer"
            >
                {{ __('Consulter le guide officiel Beams pour le Web') }}
                <x-filament::icon icon="heroicon-m-arrow-top-right-on-square" class="size-4" />
            </a>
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
