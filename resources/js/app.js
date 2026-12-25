import { startLive } from './live';
import { startReveal } from './reveal';

// Ширина фото у вікні деталей страви: однакова для самого вікна й для попереднього завантаження
const DIALOG_PHOTO_SIZES = '(min-width: 640px) 512px, 100vw';

const calm = window.matchMedia('(prefers-reduced-motion: reduce)');

// Alpine постачається разом із Livewire; тут лише дрібні компоненти, яким не потрібен запит на сервер.
document.addEventListener('alpine:init', () => {
    // Головна: велика тарілка. Менші тарілки на орбіті міняють страву, а прокрутка трохи повертає тарілку.
    window.Alpine.data('heroPlate', (count) => ({
        current: 0,
        leaving: null,
        // До першого натискання анімації немає: перша тарілка має з'явитися одразу
        touched: false,

        // Місця менших тарілок — косинус і синус кута на орбіті праворуч
        spots: [[0.94, -0.34], [0.94, 0.34], [0.64, 0.77]],

        others() {
            return [...Array(count).keys()].filter((index) => index !== this.current);
        },

        spot(index) {
            const [x, y] = this.spots[this.others().indexOf(index)] || [0, 0];

            return { '--x': x, '--y': y };
        },

        serve(index) {
            const place = this.others().indexOf(index);
            const group = this.$el.parentElement;

            this.touched = true;
            this.leaving = this.current;
            this.current = index;
            setTimeout(() => { this.leaving = null; }, 450);

            // Натиснута кнопка зникає з орбіти: фокус переходить на ту, що стала на її місце
            this.$nextTick(() => group.children[this.others()[place]]?.focus({ preventScroll: true }));
        },

        turn() {
            if (! calm.matches && window.scrollY < window.innerHeight) {
                this.$refs.plate.style.setProperty('--turn', `${(window.scrollY * 0.05).toFixed(1)}deg`);
            }
        },
    }));

    // Головна: план залу. config.free: час → вільні столики; config.order — столики від вікон углиб залу.
    window.Alpine.data('hallPreview', (config) => ({
        time: config.time,
        picked: null,

        init() {
            this.suggest();
        },

        isFree(id) {
            return config.free[this.time].includes(id);
        },

        suggest() {
            if (this.picked === null || ! this.isFree(this.picked)) {
                this.picked = config.order.find((id) => this.isFree(id)) ?? null;
            }
        },

        setTime(time) {
            this.time = time;
            this.suggest();
        },

        pick(id) {
            if (this.isFree(id)) {
                this.picked = id;
            }
        },

        tabIndex(id) {
            if (this.isFree(id)) {
                return 0;
            }

            return -1;
        },

        tableLabel(id) {
            let state = config.words.busy;

            if (this.isFree(id)) {
                state = config.words.free;
            }

            return `${config.tables[id].label}, ${state}`;
        },

        get status() {
            if (this.picked === null) {
                return config.words.full;
            }

            return config.words.status
                .replace(':free', config.free[this.time].length)
                .replace(':total', config.order.length)
                .replace(':number', config.tables[this.picked].number);
        },

        get bookingLabel() {
            if (this.picked === null) {
                return config.words.bookAny;
            }

            return config.words.book.replace(':number', config.tables[this.picked].number);
        },

        get bookingLink() {
            if (this.picked === null) {
                return config.bookingUrl;
            }

            const choice = new URLSearchParams({ date: config.date, time: this.time, table: this.picked });

            return `${config.bookingUrl}?${choice}`;
        },
    }));

    // Меню: яка категорія зараз на екрані. На телефоні стрічка сама підкручується до активної.
    window.Alpine.data('menuNav', () => ({
        active: null,

        init() {
            this.$watch('active', () => this.$nextTick(() => this.follow()));
        },

        follow() {
            const strip = this.$refs.strip;
            const link = strip?.querySelector('[aria-current=true]');

            if (link) {
                strip.scrollTo({ left: link.offsetLeft - (strip.clientWidth - link.offsetWidth) / 2, behavior: 'smooth' });
            }
        },
    }));

    // Меню: велике фото категорії показує страву під курсором або у фокусі, натискання відкриває деталі.
    // Дані страви лежать у data-dish рядка, тож сервер не потрібен.
    window.Alpine.data('dishPhoto', () => ({
        warmed: new Set(),

        details(row) {
            return JSON.parse(row.dataset.dish);
        },

        show(row) {
            const dish = this.details(row);

            if (! dish.src) {
                return;
            }

            this.warm(dish);

            const photo = this.$refs.photo;

            // На телефоні й планшеті великого фото не видно — і завантажувати його не треба
            if (! photo || photo.offsetParent === null || this.$refs.caption.textContent === dish.name) {
                return;
            }

            photo.srcset = dish.srcset;
            photo.src = dish.src;
            this.$refs.caption.textContent = dish.name;

            if (! calm.matches) {
                photo.animate([{ opacity: 0.3, scale: 1.04 }, { opacity: 1, scale: 1 }], { duration: 450, easing: 'ease-out' });
            }
        },

        // Фото для вікна деталей починає вантажитися ще до натискання — під курсором чи від дотику
        warm(dish) {
            if (this.warmed.has(dish.id)) {
                return;
            }

            this.warmed.add(dish.id);

            const image = new Image();

            image.sizes = DIALOG_PHOTO_SIZES;
            image.srcset = dish.srcset;
            image.src = dish.src;
        },

        open(row) {
            this.$dispatch('dish-open', this.details(row));
        },
    }));

    // Вікно деталей страви: дані приходять із подією, запиту на сервер немає
    window.Alpine.data('dishDialog', () => ({
        shown: [],
        photoSizes: DIALOG_PHOTO_SIZES,

        open(dish) {
            this.shown = [dish];
            this.$nextTick(() => {
                this.$root.showModal();
                this.$root.scrollTop = 0;
            });
        },
    }));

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

        get dateLabel() {
            for (const month of this.months) {
                const day = month.days.find(({ date }) => date === this.date);

                if (day) {
                    return day.label;
                }
            }

            return '';
        },

        slotLabel(slot, taken) {
            if (slot.free) {
                return null;
            }

            return `${slot.time}, ${taken}`;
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
    window.Alpine.data('tablePicker', (picked, hall, names) => ({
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

        get tableName() {
            return names[this.picked];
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

startReveal();
