import { startLive } from './live';

// Alpine постачається разом із Livewire; тут лише дрібні компоненти, яким не потрібен запит на сервер.
document.addEventListener('alpine:init', () => {
    // Крок 1 майстра бронювання: гості, дата й час перемикаються без запитів на сервер.
    // config.slots: дата → [[час, рядок доступності]]; символ рядка на позиції N−1 — «1», якщо є столик для N гостей.
    window.Alpine.data('bookingWhen', (config) => ({
        guests: config.guests,
        date: config.date,
        time: config.time,
        maxGuests: config.maxGuests,
        months: config.months,
        monthIndex: 0,
        sending: false,
        saveTimer: null,

        init() {
            if (this.date !== null) {
                this.monthIndex = Math.max(0, this.months.findIndex((month) => this.date.startsWith(month.key)));
            }
        },

        destroy() {
            clearTimeout(this.saveTimer);
        },

        get daySlots() {
            return (config.slots[this.date] || []).map(([time, fits]) => ({ time, free: fits[this.guests - 1] === '1' }));
        },

        setGuests(guests) {
            this.guests = Math.max(1, Math.min(guests, this.maxGuests));

            // Для іншої кількості гостей обраний час може виявитися зайнятим
            if (this.time !== null && !this.daySlots.some((slot) => slot.time === this.time && slot.free)) {
                this.time = null;
            }

            this.save();
        },

        pickDate(date) {
            if (date !== this.date) {
                this.date = date;
                this.time = null;
                this.save();
            }
        },

        pickTime(time) {
            this.time = time;
            this.save();
        },

        // Вибір іде на сервер у тлі, коли гість перестав натискати: так він переживе оновлення сторінки
        save() {
            clearTimeout(this.saveTimer);
            this.saveTimer = setTimeout(() => this.send('remember'), 600);
        },

        async next() {
            clearTimeout(this.saveTimer);
            this.sending = true;
            await this.send('chooseTable');
            this.sending = false;
        },

        async send(method) {
            const sent = [this.guests, this.date, this.time];

            await this.$wire[method](...sent);

            // Сервер міг щось відхилити (слот зайняли, поки сторінка була відкрита). Якщо гість за цей час
            // нічого не змінив — показуємо те, що сервер справді запам'ятав
            if (sent[0] === this.guests && sent[1] === this.date && sent[2] === this.time) {
                this.guests = this.$wire.guests;
                this.date = this.$wire.date;
                this.time = this.$wire.time;
            }
        },
    }));

    // Крок 2 майстра бронювання: зал перемикається без запиту, столик підсвічується одразу після натискання,
    // а сервер у тлі ставить утримання й відповідає, чи вдалося.
    window.Alpine.data('tablePicker', (picked, hall) => ({
        picked,
        hall,
        // Скільки запитів вибору ще в дорозі: поки вони є, відповідь на старіший не повинна перебити новіший вибір
        pending: 0,

        init() {
            // Столик можуть зняти й без натискання гостя — коли минув час утримання
            this.$watch('$wire.tableId', (tableId) => {
                if (this.pending === 0) {
                    this.picked = tableId;
                }
            });
        },

        showHall(hall) {
            this.hall = hall;
            // Без запиту: значення піде на сервер разом із наступною дією
            this.$wire.hallId = hall;
        },

        pick(tableId) {
            this.picked = tableId;
            this.settle(this.$wire.selectTable(tableId));
        },

        auto() {
            this.settle(this.$wire.autoSelect());
        },

        async settle(request) {
            this.pending++;

            try {
                await request;
            } finally {
                this.pending--;

                if (this.pending === 0) {
                    this.picked = this.$wire.tableId;
                    this.hall = this.$wire.hallId ?? this.hall;
                }
            }
        },
    }));

    // Зворотний відлік утримання столика. expiresAt — мітка часу в секундах; без аргументу (майстер бронювання)
    // таймер стежить за $wire.holdExpiresAt: столик там обирають і знімають без перемальовування сторінки.
    window.Alpine.data('holdTimer', (expiresAt = null) => ({
        label: '',
        timer: null,
        expiredAt: null,

        init() {
            this.tick();
            this.timer = setInterval(() => this.tick(), 1000);
        },

        destroy() {
            clearInterval(this.timer);
        },

        tick() {
            const until = expiresAt ?? this.$wire.holdExpiresAt;

            if (until === null) {
                this.label = '';

                return;
            }

            const left = Math.max(0, until - Math.floor(Date.now() / 1000));
            const minutes = Math.floor(left / 60);
            const seconds = String(left % 60).padStart(2, '0');

            this.label = `${minutes}:${seconds}`;

            // Про одне й те саме закінчення сервер має почути один раз, а не щосекунди
            if (left === 0 && this.expiredAt !== until) {
                this.expiredAt = until;
                this.$wire.holdExpired();
            }
        },
    }));

    // Маска телефона +380 XX XXX XX XX. Значення одразу передається в Livewire без окремого запиту.
    window.Alpine.data('phoneMask', () => ({
        display: '',

        init() {
            this.display = this.format(this.$wire.phone || '');
        },

        onInput() {
            this.display = this.format(this.display);
            this.$wire.phone = this.display;
        },

        format(value) {
            let digits = value.replace(/\D/g, '');

            if (digits.startsWith('380')) {
                digits = digits.slice(3);
            } else if (digits.startsWith('80')) {
                digits = digits.slice(2);
            } else if (digits.startsWith('0')) {
                digits = digits.slice(1);
            }

            digits = digits.slice(0, 9);

            if (digits === '') {
                return '';
            }

            const groups = [digits.slice(0, 2), digits.slice(2, 5), digits.slice(5, 7), digits.slice(7, 9)];

            return '+380 ' + groups.filter((group) => group !== '').join(' ');
        },
    }));
});

// Сторінки столика, бронювання й результату оплати оновлюються за сигналами Reverb (частина 2, п. 7.11)
startLive();
