import Echo from 'laravel-echo';

import Pusher from 'pusher-js';

const clientConfiguration = document.body.dataset;
const driver = clientConfiguration.broadcastDriver;
const key = clientConfiguration.broadcastAppKey;

if (key && ['pusher', 'reverb'].includes(driver)) {
    window.Pusher = Pusher;
    const echoConfiguration = {
        broadcaster: driver,
        key,
        forceTLS: (clientConfiguration.broadcastScheme ?? 'https') === 'https',
        enabledTransports: ['ws', 'wss'],
    };

    if (driver === 'reverb') {
        echoConfiguration.wsHost = clientConfiguration.broadcastHost || window.location.hostname;
        echoConfiguration.wsPort = Number(clientConfiguration.broadcastPort ?? 80);
        echoConfiguration.wssPort = Number(clientConfiguration.broadcastPort ?? 443);
    } else {
        echoConfiguration.cluster = clientConfiguration.broadcastCluster;
        echoConfiguration.wsPort = Number(clientConfiguration.broadcastPort ?? 80);
        echoConfiguration.wssPort = Number(clientConfiguration.broadcastPort ?? 443);

        if (clientConfiguration.broadcastHost) {
            echoConfiguration.wsHost = clientConfiguration.broadcastHost;
        }
    }

    window.Echo = new Echo(echoConfiguration);

    const subscribeToNotifications = () => {
        const userId = document.body.dataset.authenticatedUserId;

        if (!userId) {
            return;
        }

        window.Echo.private(`App.Models.User.${userId}`).notification((notification) => {
            window.dispatchEvent(new CustomEvent('portfolio-notification-received', {
                detail: notification,
            }));
        });
    };

    if (window.Livewire) {
        subscribeToNotifications();
    } else {
        document.addEventListener('livewire:init', subscribeToNotifications, { once: true });
    }
} else {
    window.Echo = null;
}
