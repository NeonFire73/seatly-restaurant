{{-- Оформлення панелі поверх готової теми Filament (частина 2, розділ 7). Стилі тут, а не окремою темою Vite:
     панель не залежить від збирання фронтенду. Блок підключається після стилів Filament, тому перекриває їх. --}}
<style>
    /* Акцент — фірмовий колір сайту (#1D4ED8); для наведення й виділень — його приглушені відтінки */
    :root {
        --sl-accent: #1d4ed8;
        --sl-hover: #e9effd;
        --sl-active: #dbe6fe;
        --sl-box-line: #c3d4fb;
        --sl-edge: #dbe3f3;
        --sl-body: #f3f6fc;
        --sl-shell: #ffffff;
    }

    /* Темна тема темно-синя: підміняється вся сіра шкала Filament, тож картки, таблиці й форми
       синіють разом із тлом. Власні сторінки беруть кольори з цих самих змінних (--gray-*). */
    :root.dark {
        --gray-50: #f1f5fd;
        --gray-100: #e2e9f8;
        --gray-200: #c9d4ee;
        --gray-300: #a9b8dd;
        --gray-400: #8496c4;
        --gray-500: #5f72a6;
        --gray-600: #3d4f85;
        --gray-700: #263663;
        --gray-800: #182447;
        --gray-900: #0f1832;
        --gray-950: #080e21;

        --sl-accent: #a5c0ff;
        --sl-hover: #16254d;
        --sl-active: #1d3478;
        --sl-box-line: #2a428a;
        --sl-edge: #1c2a55;
        --sl-body: var(--gray-950);
        --sl-shell: var(--gray-900);
    }

    .fi-body {
        background-color: var(--sl-body);
    }

    /* Смуга прокручування в кольорах теми: помітна лише в сторінки; якщо вузькому екрану все ж
       знадобиться прокручування всередині блока, воно буде тонким і того самого кольору */
    html.fi {
        --sl-scroll-thumb: #b9c8ea;
        scrollbar-color: var(--sl-scroll-thumb) var(--sl-body);
    }

    html.fi.dark {
        --sl-scroll-thumb: #2a3d75;
    }

    html.fi body * {
        scrollbar-width: thin;
        scrollbar-color: var(--sl-scroll-thumb) transparent;
    }

    /* Навігація прокручується коліщатком і з клавіатури, але без смуги */
    .fi-body .fi-sidebar-nav {
        scrollbar-width: none;
        scrollbar-gutter: auto;
    }

    .fi-body .fi-sidebar-nav::-webkit-scrollbar {
        display: none;
    }

    /* Бічна панель — окрема площина з межею, щоб не зливалася з робочою зоною */
    .fi-body .fi-sidebar {
        background-color: var(--sl-shell);
    }

    @media (min-width: 64rem) {
        .fi-body .fi-sidebar {
            border-inline-end: 1px solid var(--sl-edge);
        }
    }

    .fi-body .fi-sidebar-nav {
        padding-block: 1.25rem;
    }

    .fi-body .fi-sidebar-nav-groups {
        row-gap: 0.5rem;
    }

    /* Пункти меню */
    .fi-body .fi-sidebar-item-btn,
    .fi-body .fi-sidebar-group-btn {
        border-radius: 0.5rem;
        transition: background-color 120ms, color 120ms;
    }

    .fi-body .fi-sidebar-item.fi-sidebar-item-has-url > .fi-sidebar-item-btn:hover,
    .fi-body .fi-sidebar-item.fi-sidebar-item-has-url > .fi-sidebar-item-btn:focus-visible {
        background-color: var(--sl-hover);
    }

    .fi-body .fi-sidebar-item.fi-sidebar-item-has-url > .fi-sidebar-item-btn:hover > .fi-icon,
    .fi-body .fi-sidebar-item.fi-sidebar-item-has-url > .fi-sidebar-item-btn:hover > .fi-sidebar-item-label,
    .fi-body .fi-sidebar-item.fi-sidebar-item-has-url > .fi-sidebar-item-btn:focus-visible > .fi-icon,
    .fi-body .fi-sidebar-item.fi-sidebar-item-has-url > .fi-sidebar-item-btn:focus-visible > .fi-sidebar-item-label {
        color: var(--sl-accent);
    }

    .fi-body .fi-sidebar-item.fi-active > .fi-sidebar-item-btn,
    .fi-body .fi-sidebar-item.fi-active > .fi-sidebar-item-btn:hover {
        background-color: var(--sl-active);
    }

    .fi-body .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-icon,
    .fi-body .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-sidebar-item-label {
        color: var(--sl-accent);
    }

    .fi-body .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-sidebar-item-label {
        font-weight: 600;
    }

    /* Заголовки розділів виглядають як кнопки: той самий розмір і колір тексту, що й у пунктів */
    .fi-body .fi-sidebar-group-label {
        color: var(--gray-700);
    }

    .dark .fi-body .fi-sidebar-group-label {
        color: var(--gray-200);
    }

    /* Filament не дозволяє іконку водночас у розділу та в його пунктів (кидає виняток),
       тому іконка розділу малюється тут маскою. Розділ без власного рядка нижче отримує теку. */
    .fi-sidebar-group-btn {
        --sl-group-icon: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke-width='1.5' stroke='black'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z'/%3E%3C/svg%3E");
    }

    [data-group-label='Меню'] > .fi-sidebar-group-btn {
        --sl-group-icon: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke-width='1.5' stroke='black'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M12 8.25v-1.5m0 1.5c-1.355 0-2.697.056-4.024.166C6.845 8.51 6 9.473 6 10.608v2.513m6-4.871c1.355 0 2.697.056 4.024.166C17.155 8.51 18 9.473 18 10.608v2.513M15 8.25v-1.5m-6 1.5v-1.5m12 9.75-1.5.75a3.354 3.354 0 0 1-3 0 3.354 3.354 0 0 0-3 0 3.354 3.354 0 0 1-3 0 3.354 3.354 0 0 0-3 0 3.354 3.354 0 0 1-3 0L3 16.5m15-3.379a48.474 48.474 0 0 0-6-.371c-2.032 0-4.034.126-6 .371m12 0c.39.049.777.102 1.163.16 1.07.16 1.837 1.094 1.837 2.175v5.169c0 .621-.504 1.125-1.125 1.125H4.125A1.125 1.125 0 0 1 3 20.625v-5.17c0-1.08.768-2.014 1.837-2.174A47.78 47.78 0 0 1 6 13.12M12.265 3.11a.375.375 0 1 1-.53 0L12 2.845l.265.265Zm-3 0a.375.375 0 1 1-.53 0L9 2.845l.265.265Zm6 0a.375.375 0 1 1-.53 0L15 2.845l.265.265Z'/%3E%3C/svg%3E");
    }

    [data-group-label='Зали та столики'] > .fi-sidebar-group-btn {
        --sl-group-icon: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke-width='1.5' stroke='black'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M9 6.75V15m6-6v8.25m.503 3.498 4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 0 0-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0Z'/%3E%3C/svg%3E");
    }

    [data-group-label='Контент сайту'] > .fi-sidebar-group-btn {
        --sl-group-icon: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke-width='1.5' stroke='black'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418'/%3E%3C/svg%3E");
    }

    [data-group-label='Керування'] > .fi-sidebar-group-btn {
        --sl-group-icon: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke-width='1.5' stroke='black'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75'/%3E%3C/svg%3E");
    }

    .fi-sidebar-group-btn::before {
        content: '';
        flex-shrink: 0;
        width: 1.5rem;
        height: 1.5rem;
        background-color: var(--gray-400);
        -webkit-mask: var(--sl-group-icon) center / contain no-repeat;
        mask: var(--sl-group-icon) center / contain no-repeat;
        transition: background-color 120ms;
    }

    .dark .fi-sidebar-group-btn::before {
        background-color: var(--gray-500);
    }

    .fi-body .fi-sidebar-group.fi-collapsible > .fi-sidebar-group-btn:hover,
    .fi-body .fi-sidebar-group:not(.fi-collapsed) > .fi-sidebar-group-btn {
        background-color: var(--sl-hover);
    }

    /* Акцентом позначено розділ під курсором, розгорнутий розділ і згорнутий розділ із поточною сторінкою */
    .fi-body .fi-sidebar-group.fi-collapsible > .fi-sidebar-group-btn:hover > .fi-sidebar-group-label,
    .fi-body .fi-sidebar-group:not(.fi-collapsed) > .fi-sidebar-group-btn > .fi-sidebar-group-label,
    .fi-body .fi-sidebar-group.fi-active > .fi-sidebar-group-btn > .fi-sidebar-group-label {
        color: var(--sl-accent);
    }

    .fi-body .fi-sidebar-group.fi-collapsible > .fi-sidebar-group-btn:hover::before,
    .fi-body .fi-sidebar-group:not(.fi-collapsed) > .fi-sidebar-group-btn::before,
    .fi-body .fi-sidebar-group.fi-active > .fi-sidebar-group-btn::before {
        background-color: var(--sl-accent);
    }

    /* Пункти розгорнутого розділу — у рамці, щоб було видно, що вони належать саме йому */
    .fi-body .fi-sidebar-group-btn ~ .fi-sidebar-group-items {
        box-sizing: border-box;
        padding: 0.25rem;
        border: 1px solid var(--sl-box-line);
        border-radius: 0.75rem;
    }
</style>
