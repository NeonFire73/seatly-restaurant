<?php

return [

    // Назва в заголовках вкладок і og:site_name; APP_NAME довший і лишається для листів та службових місць
    'brand' => 'Seatly',

    'demo' => [
        // Спільний пароль для всіх демо-користувачів, яких створюють сидери
        'password' => env('DEMO_PASSWORD', 'password'),
        'email_domain' => env('DEMO_EMAIL_DOMAIN', 'seatly.test'),
    ],

    // Час у базі — UTC; години роботи, слоти й усе, що бачать люди, — у часовому поясі закладу
    'timezone' => 'Europe/Kyiv',

    /*
     * Типові параметри бронювання (частина 2, п. 3.1), усі тривалості — у хвилинах.
     * Значення із settings (ключ `booking`) перекривають ці; читати через BookingSettings.
     */
    'booking' => [
        'duration' => 120,
        'slot_step' => 30,
        // Перерва між бронюваннями одного столика: прибрати й накрити
        'buffer' => 15,
        'min_lead' => 60,
        'horizon_days' => 30,
        'last_slot_before_close' => 90,
        // Скільки столик лишається за гостем, поки він заповнює майстер бронювання
        'hold' => 10,
        'no_show_after' => 30,
        'max_guests' => 12,
        // За скільки до візиту гостеві йде лист-нагадування
        'reminder_before' => 180,
        // Скільки неоплачене бронювання (pending_payment) тримає столик
        'payment_hold' => 15,
        // Попереднє замовлення: за скільки до візиту його ще можна зробити і до якої межі скасування повертає кошти
        'preorder_min_lead' => 180,
        'preorder_free_cancel' => 360,
        // Платне бронювання (частина 2, п. 3.6): вмикає й задає суму власник; сума — у копійках
        'fee_enabled' => false,
        'fee_amount' => 0,
        'fee_refund_until' => 360,
    ],

    'orders' => [
        // Скільки хвилин має минути між двома викликами офіціанта з одного столика
        'waiter_call_interval' => 2,
        // Як часто сторінка столика перечитує рахунок, у секундах
        'bill_poll_seconds' => 5,
    ],

    'payments' => [
        // monobank — справжній еквайринг; fake — підставна платіжна сторінка без токена й тунелю (частина 2, п. 6.5)
        'gateway' => env('PAYMENT_GATEWAY', 'fake'),
        // Скільки секунд діє рахунок у провайдера; після цього гість починає оплату заново
        'validity' => 900,
        // Через скільки секунд неоплачений платіж перевіряє планувальник (страховка на випадок загубленого вебхука)
        'stale_after' => 120,
        'webhook_log_days' => 90,
    ],

    /*
     * Чайові (частина 2, розділ 5). Значення із settings (ключ `tips`) перекривають ці; читати через TipSettings.
     */
    'tips' => [
        'percents' => [0, 5, 10, 15],
        'default_percent' => 10,
        // Верхня межа чайових у відсотках від суми платежу: захист від зайвого нуля у «своїй сумі»
        'max_percent' => 50,
        'show_waiter_name' => true,
    ],

    // Мови сайту й адмінки; перша — основна, з неї береться текст, якщо перекладу немає
    'locales' => [
        'uk' => 'Українська',
        'en' => 'English',
    ],

    /*
     * Блоки сторінок, вміст яких редагує власник (частина 2, п. 7.10).
     * Набір і порядок блоків задає верстка; тут лише назва для адмінки й поля, які блок використовує.
     * Новий блок додає розробник: сюди, у ContentSeeder і в шаблон сторінки.
     */
    'content_blocks' => [
        'home.hero' => ['label' => 'Головна: перший екран', 'fields' => ['title', 'subtitle', 'button_label', 'button_url', 'image']],
        'home.hall' => ['label' => 'Головна: план залу', 'fields' => ['title', 'subtitle']],
        'home.about' => ['label' => 'Головна: коротко про ресторан', 'fields' => ['title', 'body', 'button_label', 'button_url', 'image']],
        'home.how_it_works' => ['label' => 'Головна: «Як це працює», заголовок', 'fields' => ['title', 'subtitle']],
        'home.step_book' => ['label' => 'Головна: крок 1 «Забронюйте»', 'fields' => ['title', 'body']],
        'home.step_preorder' => ['label' => 'Головна: крок 2 «Замовте заздалегідь»', 'fields' => ['title', 'body']],
        'home.step_pay' => ['label' => 'Головна: крок 3 «Оплатіть за QR»', 'fields' => ['title', 'body']],
        'about.story' => ['label' => 'Про ресторан: історія', 'fields' => ['title', 'subtitle', 'body', 'image']],
        'about.kitchen' => ['label' => 'Про ресторан: кухня', 'fields' => ['title', 'body', 'image']],
    ],

    // Тарілки на першому екрані головної: фото страви з демо-меню → її вирізана версія в public/images/home
    // (поруч лежить зменшена копія «-small»). Якщо фото страви замінили, тарілка зникає з першого екрана.
    'hero_plates' => [
        'dishes/tom-yum.jpg' => ['file' => 'plate-tom-yum', 'width' => 734, 'height' => 720],
        'dishes/mushroom-risotto.jpg' => ['file' => 'plate-mushroom-risotto', 'width' => 790, 'height' => 792],
        'dishes/potato-varenyky.jpg' => ['file' => 'plate-potato-varenyky', 'width' => 920, 'height' => 724],
    ],

    // Сторінки, для яких редагуються SEO-дані
    'seo_pages' => [
        'home' => 'Головна',
        'menu' => 'Меню',
        'booking' => 'Бронювання',
        'about' => 'Про ресторан',
        'contacts' => 'Контакти',
    ],

];
