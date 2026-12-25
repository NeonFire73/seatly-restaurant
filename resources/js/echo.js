// Окремий файл, який вантажиться лише на сторінках з увімкненим мовленням:
// решті сайту клієнт вебсокетів не потрібен.
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

export function createEcho(options) {
    window.Pusher = Pusher;

    return new Echo(options);
}
