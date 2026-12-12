import Echo from 'laravel-echo';

import Pusher from 'pusher-js';

const clientConfiguration = document.body.dataset;
const key = clientConfiguration.reverbAppKey;

if (key) {
    window.Pusher = Pusher;
    window.Echo = new Echo({
        broadcaster: 'reverb',
        key,
        wsHost: clientConfiguration.reverbHost || window.location.hostname,
        wsPort: Number(clientConfiguration.reverbPort ?? 80),
        wssPort: Number(clientConfiguration.reverbPort ?? 443),
        forceTLS: (clientConfiguration.reverbScheme ?? 'https') === 'https',
        enabledTransports: ['ws', 'wss'],
    });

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
