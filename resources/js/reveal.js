// Поява блоків під час прокрутки. Елемент із data-reveal ховається лише тоді, коли він ще нижче екрана:
// перший екран не блимає, а без JavaScript чи зі зменшеним рухом уся сторінка видима одразу.
const STAGGER = 80;
const MAX_STEPS = 5;

export function startReveal() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        // Сусіди, що з'явилися разом (картки ряду, рядки списку), виходять один за одним
        const steps = new Map();

        for (const { target, isIntersecting } of entries) {
            if (! isIntersecting) {
                continue;
            }

            const step = steps.get(target.parentElement) ?? 0;

            steps.set(target.parentElement, step + 1);
            observer.unobserve(target);
            target.style.setProperty('--reveal-delay', `${Math.min(step, MAX_STEPS) * STAGGER}ms`);
            target.classList.replace('reveal-wait', 'reveal-in');
        }
    }, {
        // Верхній запас: усе, що вище екрана після переходу за якорем, теж має стати видимим
        rootMargin: '100000px 0px -8% 0px',
    });

    // Клас знімається, інакше анімація повторювалася б щоразу, коли x-show знову показує блок
    document.addEventListener('animationend', ({ target, animationName }) => {
        if (animationName === 'reveal') {
            target.classList.remove('reveal-in');
        }
    });

    for (const element of document.querySelectorAll('[data-reveal]')) {
        if (element.getBoundingClientRect().top > window.innerHeight) {
            element.classList.add('reveal-wait');
            observer.observe(element);
        }
    }
}
