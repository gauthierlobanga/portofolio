const clients = new Map();
const syncing = new Set();
const disabledMessage = "Les rappels sont désactivés pour votre compte.";
let beamsSdk = null;

const messageFor = (error, fallback) => {
    if (error instanceof TypeError && error.message === "Failed to fetch") {
        return "Impossible de joindre le service push. Vérifiez votre connexion, puis rechargez la page et réessayez.";
    }

    return error instanceof Error ? error.message : fallback;
};

const getClient = async (instanceId) => {
    if (clients.has(instanceId)) return clients.get(instanceId);

    if (!("serviceWorker" in navigator)) {
        throw new Error("Ce navigateur ne prend pas en charge les notifications push.");
    }

    await navigator.serviceWorker.register("/sw.js");
    const serviceWorkerRegistration = await navigator.serviceWorker.ready;
    beamsSdk ??= await import("@pusher/push-notifications-web");
    const client = new beamsSdk.Client({ instanceId, serviceWorkerRegistration });
    clients.set(instanceId, client);

    return client;
};

const updateFeedback = (settings, message, enabled = null, busy = false) => {
    if (!settings.isConnected) {
        const { instanceId, userId } = configFrom(settings);
        settings = [...document.querySelectorAll("[data-push-reminder-settings]")].find((candidate) =>
            candidate.dataset.instanceId === instanceId && candidate.dataset.userId === userId,
        );
    }

    if (!settings) return;

    const status = settings.querySelector("[data-push-reminder-status]");
    const button = settings.querySelector("[data-push-reminder-toggle]");
    const label = settings.querySelector("[data-push-reminder-label]");

    if (status) status.textContent = message;
    if (button) button.disabled = busy;

    if (enabled !== null) {
        settings.dataset.enabled = enabled ? "true" : "false";
        if (label) label.textContent = enabled ? "Désactiver les rappels" : "Activer les rappels";
    }
};

const configFrom = (settings) => ({
    instanceId: settings.dataset.instanceId ?? "",
    userId: settings.dataset.userId ?? "",
    authUrl: settings.dataset.authUrl ?? "",
});

const associateDevice = async (settings, requestPermission = false) => {
    const { instanceId, userId, authUrl } = configFrom(settings);

    if (!instanceId || !userId || !authUrl) {
        throw new Error("Le service de rappels push n’est pas configuré pour ce compte.");
    }

    if (!("Notification" in window)) {
        throw new Error("Ce navigateur ne prend pas en charge les notifications.");
    }

    let permission = Notification.permission;

    if (requestPermission && permission === "default") {
        permission = await Notification.requestPermission();
    }

    if (permission !== "granted") {
        throw new Error(permission === "denied"
            ? "Les notifications sont bloquées pour GauDev. Ouvrez les autorisations du site depuis l’icône à côté de l’adresse, autorisez les notifications, rechargez la page, puis réessayez."
            : "Autorisez les notifications dans la fenêtre du navigateur pour activer les rappels.");
    }

    const client = await getClient(instanceId);
    await client.start();
    await client.setUserId(userId, new beamsSdk.TokenProvider({
        url: authUrl,
        queryParams: { user_id: userId },
        credentials: "same-origin",
    }));

    return client;
};

const componentFor = (settings) => {
    const root = settings.closest("[wire\\:id]");
    const componentId = root?.getAttribute("wire:id");
    const component = componentId ? window.Livewire?.find(componentId) : null;

    if (!component) {
        throw new Error("Impossible d’enregistrer cette préférence. Actualisez la page et réessayez.");
    }

    return component;
};

const togglePushReminders = async (settings, button) => {
    if (button.disabled) return;

    const wasEnabled = settings.dataset.enabled === "true";
    updateFeedback(settings, wasEnabled ? "Désactivation en cours…" : "Connexion sécurisée de cet appareil…", null, true);

    try {
        let client = null;

        if (!wasEnabled) {
            client = await associateDevice(settings, true);
        }

        await componentFor(settings).call("setPushReminderEnabled", !wasEnabled);

        if (wasEnabled) {
            const instanceId = settings.dataset.instanceId;
            client = clients.get(instanceId);
            if (!client && instanceId) client = await getClient(instanceId);
            await client?.stop();
            updateFeedback(settings, disabledMessage, false);
            return;
        }

        updateFeedback(settings, "Les rappels sont activés. Cet appareil est associé à votre compte GauDev.", true);
    } catch (error) {
        if (!wasEnabled) {
            const client = clients.get(settings.dataset.instanceId);
            await client?.stop().catch(() => {});
            clients.delete(settings.dataset.instanceId);
        }

        updateFeedback(settings, messageFor(error, "Impossible d’activer les rappels pour le moment."));
    }
};

const syncEnabledDevices = async () => {
    document.querySelectorAll("[data-push-reminder-settings][data-enabled='true']").forEach((settings) => {
        if (!("Notification" in window) || Notification.permission !== "granted") return;

        const { instanceId, userId } = configFrom(settings);
        const key = `${instanceId}:${userId}`;
        if (syncing.has(key)) return;
        syncing.add(key);

        associateDevice(settings)
            .then(() => updateFeedback(settings, "Les rappels sont activés. Cet appareil est associé à votre compte GauDev.", true))
            .catch((error) => updateFeedback(settings, messageFor(error, "La synchronisation des rappels a échoué.")))
            .finally(() => syncing.delete(key));
    });
};

document.addEventListener("click", (event) => {
    const button = event.target.closest?.("[data-push-reminder-toggle]");
    const settings = button?.closest("[data-push-reminder-settings]");
    if (button && settings) void togglePushReminders(settings, button);
});

document.addEventListener("submit", async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.action.endsWith("/logout")) return;

    const instanceId = document.body.dataset.pusherBeamsInstanceId;
    if (!instanceId || !("serviceWorker" in navigator)) return;

    event.preventDefault();

    try {
        const client = clients.get(instanceId) ?? await getClient(instanceId);
        await client.stop();
    } catch {
        // Logout must remain available if Pusher cannot clear this device.
    }

    HTMLFormElement.prototype.submit.call(form);
}, true);

document.addEventListener("DOMContentLoaded", syncEnabledDevices);
document.addEventListener("livewire:navigated", syncEnabledDevices);
