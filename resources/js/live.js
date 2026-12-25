// Оновлення екранів у реальному часі (частина 2, п. 7.11). Сервер кладе налаштування в атрибут data-live;
// цей скрипт підписується на канали Reverb і на кожен сигнал просить Livewire перечитати екран.
// Поки з'єднання немає (Reverb не налаштовано або не запущено), він сам дає сигнал за таймером —
// те саме опитування, що було до мовлення.

const TOPICS = {
    'order.changed': 'live-order',
    'call.changed': 'live-call',
    'reservation.changed': 'live-reservation',
    'payment.changed': 'live-payment',
};

// Одна дія на сервері дає кілька сигналів поспіль (замовлення, платіж, бронювання) — вони зливаються в один запит
const BATCH_MS = 150;

function readConfig() {
    const element = document.querySelector('[data-live]');

    if (element === null) {
        return null;
    }

    try {
        return JSON.parse(element.dataset.live);
    } catch {
        return null;
    }
}

function dispatch(name) {
    if (window.Livewire !== undefined) {
        window.Livewire.dispatch(name);
    }
}

async function resolveEcho(config) {
    if (config.echo === null) {
        return null;
    }

    // В адмін-панелі Echo створює Filament — друге з'єднання там зайве
    if (config.sharedEcho) {
        return window.Echo ?? null;
    }

    const { createEcho } = await import('./echo.js');

    return createEcho(config.echo);
}

export function startLive() {
    const initial = readConfig();

    if (initial === null) {
        return;
    }

    let echo = null;
    let subscribed = false;
    let wasConnected = false;
    let lastFast = Date.now();
    let lastSlow = Date.now();
    let batchTimer = null;
    const pending = new Set();

    const flush = () => {
        batchTimer = null;
        pending.forEach((name) => dispatch(name));
        pending.clear();
    };

    const onSignal = (name) => {
        pending.add(name);

        if (batchTimer === null) {
            batchTimer = setTimeout(flush, BATCH_MS);
        }
    };

    const subscribe = () => {
        const listen = (channel) => {
            Object.entries(TOPICS).forEach(([event, name]) => channel.listen('.' + event, () => onSignal(name)));
        };

        initial.public.forEach((name) => listen(echo.channel(name)));
        initial.private.forEach((name) => listen(echo.private(name)));
        subscribed = true;
    };

    const isConnected = () => echo !== null && echo.connector?.pusher?.connection?.state === 'connected';

    const refreshAll = () => {
        lastFast = Date.now();
        lastSlow = Date.now();
        dispatch('live-fast');
        dispatch('live-slow');
    };

    const tick = async () => {
        if (echo === null) {
            echo = await resolveEcho(initial);
        }

        if (echo !== null && ! subscribed) {
            subscribe();
        }

        // Вкладку у фоні не оновлюємо: вона перечитається, щойно її відкриють
        if (document.hidden) {
            return;
        }

        // Інтервали читаються щоразу: сторінка може змінити їх після оновлення (наприклад, бронювання сплачено)
        const config = readConfig() ?? initial;
        const now = Date.now();
        const connected = isConnected();

        if (connected && ! wasConnected && now - lastFast > 2000) {
            // З'єднання відновилося: сигнали, що йшли без нас, уже не прийдуть
            refreshAll();
        }

        wasConnected = connected;

        let fastEvery = config.fallback;

        if (connected) {
            fastEvery = config.keepAlive;
        }

        if (fastEvery !== null && now - lastFast >= fastEvery * 1000) {
            lastFast = now;
            dispatch('live-fast');
        }

        if (! connected && config.slowFallback !== null && now - lastSlow >= config.slowFallback * 1000) {
            lastSlow = now;
            dispatch('live-slow');
        }
    };

    setInterval(tick, 1000);
    tick();

    document.addEventListener('visibilitychange', () => {
        if (! document.hidden) {
            refreshAll();
        }
    });
}
