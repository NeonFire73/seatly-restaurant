<?php

return [

    /*
     * `reverb` — екрани оновлюються в реальному часі (частина 2, п. 7.11); потрібен запущений `php artisan reverb:start`.
     * `null` — мовлення вимкнено, екрани оновлюються опитуванням. Так само сайт поводиться, якщо Reverb не запущено.
     */
    'default' => env('BROADCAST_CONNECTION', 'null'),

    'connections' => [

        'reverb' => [
            'driver' => 'reverb',
            'key' => env('REVERB_APP_KEY'),
            'secret' => env('REVERB_APP_SECRET'),
            'app_id' => env('REVERB_APP_ID'),
            'options' => [
                'host' => env('REVERB_HOST', '127.0.0.1'),
                'port' => env('REVERB_PORT', 8080),
                'scheme' => env('REVERB_SCHEME', 'http'),
                'useTLS' => env('REVERB_SCHEME', 'http') === 'https',
            ],
            // Сигнал надсилається після відповіді, але той самий процес PHP обслуговує й наступний запит:
            // якщо Reverb не відповідає, чекати на нього довго не можна
            'client_options' => [
                'connect_timeout' => 1,
                'timeout' => 2,
            ],
        ],

        'log' => [
            'driver' => 'log',
        ],

        'null' => [
            'driver' => 'null',
        ],

    ],

];
