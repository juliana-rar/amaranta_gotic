document.documentElement.setAttribute('data-js', 'true');

document.querySelectorAll('[data-quantity-stepper]').forEach((stepper) => {
    const input = stepper.querySelector('input[type="number"]');
    if (!input) return;
    const controls = [...stepper.querySelectorAll('[data-quantity-step]')];
    const syncControls = () => {
        const value = Number(input.value || input.min || 0);
        controls.forEach((button) => {
            const direction = Number(button.dataset.quantityStep);
            button.disabled = direction < 0
                ? (input.min !== '' && value <= Number(input.min))
                : (input.max !== '' && value >= Number(input.max));
        });
    };
    controls.forEach((button) => button.addEventListener('click', () => {
        const direction = Number(button.dataset.quantityStep);
        const current = Number(input.value || input.min || 0);
        const min = input.min === '' ? -Infinity : Number(input.min);
        const max = input.max === '' ? Infinity : Number(input.max);
        input.value = String(Math.max(min, Math.min(max, current + direction * (Number(input.step) || 1))));
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        syncControls();
    }));
    input.addEventListener('input', syncControls);
    syncControls();
});

const header = document.querySelector('.site-header');
const toTop = document.querySelector('.to-top');
const toTopThreshold = document.body.dataset.page === 'home' ? 800 : 500;

const updateScroll = () => {
    const scrolled = window.scrollY > 40;
    if (header) {
        header.setAttribute('data-scrolled', scrolled ? 'true' : 'false');
        header.classList.toggle('site-header--scrolled', scrolled);
    }
    if (toTop) {
        const visible = window.scrollY > toTopThreshold;
        toTop.setAttribute('data-visible', visible ? 'true' : 'false');
        toTop.classList.toggle('is-visible', visible);
    }
};

let scrollFrame = 0;
const scheduleScrollUpdate = () => {
    if (scrollFrame) return;
    scrollFrame = window.requestAnimationFrame(() => {
        scrollFrame = 0;
        updateScroll();
    });
};

updateScroll();
window.addEventListener('scroll', scheduleScrollUpdate, { passive: true });

if (toTop) {
    toTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
}

const revealables = document.querySelectorAll('.reveal');

if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.setAttribute('data-visible', 'true');
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12 });

    revealables.forEach((element) => observer.observe(element));
} else {
    revealables.forEach((element) => {
        element.setAttribute('data-visible', 'true');
        element.classList.add('is-visible');
    });
}

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* Revelado por palabra de la sección "historia" (.origin): cada texto se
   reparte en máscaras `.w > .wi` y cada palabra sube con su propio retardo
   cuando el bloque entra en pantalla. Sin JS (o con movimiento reducido)
   los bloques entran completos con el fade del propio CSS. */
if (!prefersReducedMotion) {
    document.querySelectorAll('.origin__content').forEach((content) => {
        content.querySelectorAll('h2, p').forEach((block) => {
            const words = block.textContent.trim().split(/\s+/);
            if (words.length < 2) return;
            block.textContent = '';
            words.forEach((word, index) => {
                const mask = document.createElement('span');
                mask.className = 'w';
                const inner = document.createElement('span');
                inner.className = 'wi';
                inner.textContent = word;
                inner.style.setProperty('--wd', `${Math.min(index * 65, 780)}ms`);
                mask.appendChild(inner);
                block.append(mask, document.createTextNode(' '));
            });
        });
        content.classList.add('is-split');
    });
}

document.querySelectorAll('.carousel').forEach((carousel) => {
    const slides = [...carousel.querySelectorAll('.carousel__slide')];
    const dots = [...carousel.querySelectorAll('.carousel__dot')];
    const buttons = [...carousel.querySelectorAll('.carousel__nav')];
    const counter = carousel.querySelector('.carousel__counter');
    const counterCurrent = carousel.querySelector('[data-carousel-current]');
    let index = Math.max(0, slides.findIndex((slide) => slide.dataset.active === 'true'));
    let timer;
    // data-autoplay="off" → la sección no rota sola (p. ej. la galería).
    const autoplay = carousel.dataset.autoplay !== 'off';
    let isVisible = !('IntersectionObserver' in window);

    const loadSlideImage = (slide) => {
        const image = slide && slide.querySelector('img[data-src]');
        if (!image) return;
        image.src = image.dataset.src;
        image.removeAttribute('data-src');
    };

    const syncVideoPlayback = () => {
        slides.forEach((slide, i) => {
            const video = slide.querySelector('[data-carousel-video]');
            if (!video) return;
            if (i === index && isVisible && !document.hidden && !prefersReducedMotion) {
                const playRequest = video.play();
                if (playRequest && typeof playRequest.catch === 'function') playRequest.catch(() => {});
            } else {
                video.pause();
            }
        });
    };

    const render = () => {
        slides.forEach((slide, i) => {
            slide.setAttribute('data-active', i === index ? 'true' : 'false');
            if (i === index) loadSlideImage(slide);
        });
        dots.forEach((dot, i) => dot.setAttribute('data-active', i === index ? 'true' : 'false'));
        if (counterCurrent) counterCurrent.textContent = String(index + 1).padStart(2, '0');
        if (counter && slides.length) {
            counter.style.setProperty('--carousel-progress', String((index + 1) / slides.length));
        }
        syncVideoPlayback();
    };

    const start = () => {
        stop();
        syncVideoPlayback();
        if (autoplay && slides.length > 1 && !prefersReducedMotion && isVisible && !document.hidden) {
            timer = window.setInterval(() => {
                index = (index + 1) % slides.length;
                render();
            }, 5000);
        }
    };

    const stop = () => {
        window.clearInterval(timer);
        slides.forEach((slide) => slide.querySelector('[data-carousel-video]')?.pause());
    };

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            stop();
            const step = button.dataset.dir === 'next' ? 1 : -1;
            index = (index + step + slides.length) % slides.length;
            render();
            start();
        });
    });

    dots.forEach((dot, i) => {
        dot.addEventListener('click', () => {
            stop();
            index = i;
            render();
            start();
        });
    });

    render();
    start();
    if ('IntersectionObserver' in window) {
        const carouselObserver = new IntersectionObserver(([entry]) => {
            isVisible = entry.isIntersecting;
            if (isVisible) start();
            else stop();
        }, { rootMargin: '120px' });
        carouselObserver.observe(carousel);
    }
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) stop();
        else start();
    });
});

document.querySelectorAll('[data-calendar-picker]').forEach((calendar) => {
    const dateInput = document.getElementById(calendar.dataset.dateInput);
    const monthLabel = calendar.querySelector('[data-calendar-month]');
    const selectedLabel = calendar.querySelector('[data-calendar-selected]');
    const daysGrid = calendar.querySelector('[data-calendar-days]');
    const previousButton = calendar.querySelector('[data-calendar-prev]');
    const nextButton = calendar.querySelector('[data-calendar-next]');
    if (!dateInput || !monthLabel || !daysGrid) return;
    dateInput.classList.add('is-customized');
    calendar.dataset.enhanced = 'true';

    const minDate = calendar.dataset.minDate || '';
    const parsedSelection = dateInput.value ? new Date(`${dateInput.value}T12:00:00`) : new Date();
    let visibleMonth = new Date(parsedSelection.getFullYear(), parsedSelection.getMonth(), 1);
    const monthFormatter = new Intl.DateTimeFormat('es-ES', { month: 'long', year: 'numeric' });
    const dateFormatter = new Intl.DateTimeFormat('es-ES', { weekday: 'long', day: 'numeric', month: 'long' });

    const renderCalendar = () => {
        const year = visibleMonth.getFullYear();
        const month = visibleMonth.getMonth();
        monthLabel.textContent = monthFormatter.format(visibleMonth);
        selectedLabel.textContent = dateInput.value
            ? dateFormatter.format(new Date(`${dateInput.value}T12:00:00`)).replace(/^./, (letter) => letter.toLocaleUpperCase('es-ES'))
            : 'Selecciona un día';
        previousButton.disabled = minDate.slice(0, 7) >= `${year}-${String(month + 1).padStart(2, '0')}`;

        const firstWeekday = (new Date(year, month, 1).getDay() + 6) % 7;
        const dayCount = new Date(year, month + 1, 0).getDate();
        // Siempre 6 semanas: evita que el calendario (y la tarjeta) cambie de alto entre meses.
        const cellCount = 42;
        const fragment = document.createDocumentFragment();

        for (let index = 0; index < cellCount; index += 1) {
            const day = index - firstWeekday + 1;
            if (day < 1 || day > dayCount) {
                const spacer = document.createElement('span');
                spacer.className = 'resv-calendar__empty';
                spacer.setAttribute('aria-hidden', 'true');
                fragment.appendChild(spacer);
                continue;
            }

            const dateValue = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'resv-calendar__day';
            button.textContent = String(day);
            button.setAttribute('role', 'gridcell');
            button.setAttribute('aria-label', dateFormatter.format(new Date(`${dateValue}T12:00:00`)));
            if (dateValue === dateInput.value) button.setAttribute('aria-pressed', 'true');
            if (dateValue === minDate) button.dataset.today = 'true';
            if (minDate && dateValue < minDate) button.disabled = true;
            button.addEventListener('click', () => {
                dateInput.value = dateValue;
                dateInput.dispatchEvent(new Event('change', { bubbles: true }));
                renderCalendar();
            });
            fragment.appendChild(button);
        }

        daysGrid.replaceChildren(fragment);
    };

    previousButton.addEventListener('click', () => {
        visibleMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() - 1, 1);
        renderCalendar();
    });
    nextButton.addEventListener('click', () => {
        visibleMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() + 1, 1);
        renderCalendar();
    });
    dateInput.addEventListener('change', () => {
        if (dateInput.value) {
            const value = new Date(`${dateInput.value}T12:00:00`);
            visibleMonth = new Date(value.getFullYear(), value.getMonth(), 1);
        }
        renderCalendar();
    });
    renderCalendar();
});

const reservation = document.querySelector('.resv[data-wizard]');

if (reservation) {
    const wizardForm = reservation.querySelector('form');

    if (wizardForm) {
        wizardForm.querySelectorAll('input[name="period"]').forEach((radio) => {
            radio.addEventListener('change', () => {
                reservation.setAttribute('data-period', radio.value);
                wizardForm.querySelectorAll('input[name="time"]').forEach((time) => {
                    time.checked = false;
                });
            });
        });

        let steppingTimer;

        const syncForm = (sourceForm) => {
            const panels = wizardForm.querySelector('[data-panels]');
            const sourcePanels = sourceForm.querySelector('[data-panels]');
            const nav = wizardForm.querySelector('[data-nav]');
            const sourceNav = sourceForm.querySelector('[data-nav]');

            sourceForm.querySelectorAll('input[type="hidden"]').forEach((source) => {
                const target = wizardForm.querySelector(`input[type="hidden"][name="${source.name}"]`);
                if (target) target.value = source.value;
            });

            sourcePanels.querySelectorAll('input, textarea').forEach((source) => {
                const target = source.type === 'radio' || source.type === 'checkbox'
                    ? panels.querySelector(`input[name="${source.name}"][value="${source.value}"]`)
                    : panels.querySelector(`[name="${source.name}"]`);
                if (!target) return;
                if (source.type === 'radio' || source.type === 'checkbox') {
                    target.checked = source.checked;
                } else {
                    target.value = source.value;
                    if (source.type === 'number') target.dispatchEvent(new Event('input', { bubbles: true }));
                }
            });

            const steps = [...wizardForm.querySelector('[data-steps]').querySelectorAll('button')];
            [...sourceForm.querySelector('[data-steps]').querySelectorAll('button')].forEach((source, i) => {
                if (!steps[i]) return;
                steps[i].disabled = source.disabled;
                steps[i].setAttribute('aria-current', source.getAttribute('aria-current') || 'false');
                steps[i].querySelector('span').textContent = source.querySelector('span').textContent;
            });

            [...panels.querySelectorAll('[data-panel]')].forEach((panel, i) => {
                const source = sourcePanels.querySelectorAll('[data-panel]')[i];
                if (source) panel.className = source.className;
            });

            const sourceStatic = sourcePanels.querySelector('[data-static]');
            const targetStatic = panels.querySelector('[data-static]');
            if (sourceStatic && targetStatic) targetStatic.textContent = sourceStatic.textContent;

            const sourceSummary = sourcePanels.querySelector('[data-summary]');
            const targetSummary = panels.querySelector('[data-summary]');
            if (sourceSummary && targetSummary) targetSummary.innerHTML = sourceSummary.innerHTML;

            if (sourceNav && nav) nav.replaceWith(sourceNav.cloneNode(true));

            const error = wizardForm.querySelector('.error');
            if (error) error.remove();
            const sourceError = sourceForm.querySelector('.error');
            if (sourceError) {
                wizardForm.insertBefore(sourceError.cloneNode(true), wizardForm.querySelector('[data-nav]'));
            }
        };

        const applyResponse = (html) => {
            const documentFromResponse = new DOMParser().parseFromString(html, 'text/html');
            const nextReservation = documentFromResponse.querySelector('.resv');
            if (!nextReservation) throw new Error('Respuesta inesperada del servidor');

            const success = nextReservation.querySelector('[data-success]');
            if (success) {
                wizardForm.replaceWith(document.importNode(success, true));
                return;
            }

            const nextForm = nextReservation.querySelector('form');
            if (!nextForm) throw new Error('Respuesta inesperada del servidor');

            const currentStep = Number(reservation.dataset.wizard || 1);
            const nextStep = Number(nextReservation.dataset.wizard || currentStep);

            window.clearTimeout(steppingTimer);
            reservation.removeAttribute('data-stepping');
            void reservation.offsetWidth;

            if (nextStep === currentStep) {
                if (nextForm.querySelector('.error')) {
                    reservation.dataset.stepping = 'error';
                    steppingTimer = window.setTimeout(() => reservation.removeAttribute('data-stepping'), 360);
                }
            } else {
                reservation.dataset.stepping = nextStep > currentStep ? 'forward' : 'back';
                reservation.dataset.wizard = String(nextStep);
                steppingTimer = window.setTimeout(() => reservation.removeAttribute('data-stepping'), 1050);
            }

            syncForm(nextForm);
            const calendarDate = wizardForm.querySelector('[data-calendar-picker] input[type="date"]');
            if (calendarDate) calendarDate.dispatchEvent(new Event('change', { bubbles: true }));

            if (nextReservation.dataset.period) {
                reservation.dataset.period = nextReservation.dataset.period;
            }
        };

        wizardForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (wizardForm.dataset.pending === 'true') return;

            const submitter = event.submitter;
            const payload = new FormData(wizardForm);
            if (submitter && submitter.name) payload.set(submitter.name, submitter.value);

            wizardForm.dataset.pending = 'true';
            reservation.setAttribute('aria-busy', 'true');

            try {
                const response = await fetch(wizardForm.action || '/reservar', {
                    method: 'POST',
                    body: payload,
                    credentials: 'same-origin',
                    headers: { Accept: 'text/html' }
                });
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                applyResponse(await response.text());
            } catch (error) {
                if (wizardForm.isConnected && submitter && submitter.name) {
                    const fallback = document.createElement('input');
                    fallback.type = 'hidden';
                    fallback.name = submitter.name;
                    fallback.value = submitter.value;
                    wizardForm.appendChild(fallback);
                    wizardForm.submit();
                    return;
                }
            } finally {
                wizardForm.dataset.pending = 'false';
                reservation.removeAttribute('aria-busy');
            }
        });
    }
}
