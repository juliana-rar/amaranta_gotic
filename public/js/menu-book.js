(() => {
    'use strict';

    const root = document.querySelector('[data-menu-book]');
    if (!root) {
        return;
    }

    const pdfUrl = root.dataset.pdf;
    const stage = root.querySelector('[data-book-stage]');
    const book = root.querySelector('[data-book]');
    const status = root.querySelector('[data-book-status]');
    const progressBar = root.querySelector('[data-book-progress]');
    const counter = root.querySelector('[data-book-counter]');
    const bar = root.querySelector('[data-book-bar]');
    const prevButtons = Array.from(root.querySelectorAll('[data-book-prev]'));
    const nextButtons = Array.from(root.querySelectorAll('[data-book-next]'));

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const FLIP_MS = reducedMotion ? 20 : 960;

    const state = {
        pdf: null,
        pages: [],
        pageCount: 0,
        aspect: 0.714,
        mode: null,
        spread: 0,
        single: 0,
        leafCount: 0,
        leaves: [],
        sheets: [],
        animating: false,
        ready: false,
    };

    if (!window.pdfjsLib) {
        showError('El visor de documentos no está disponible.');
        return;
    }

    window.pdfjsLib.GlobalWorkerOptions.workerSrc = '/vendor/pdfjs/pdf.worker.min.js';

    /* ── Estado y medidas ──────────────────────────────────────────────── */

    function preferredMode() {
        if (state.pageCount <= 2) {
            return 'single';
        }

        const landscapeDocument = state.aspect > 1.08;
        return window.innerWidth >= 900 && !landscapeDocument ? 'spread' : 'single';
    }

    function layout() {
        const viewportW = document.documentElement.clientWidth;
        const viewportH = window.innerHeight;
        const rootW = root.clientWidth || Math.min(viewportW - 48, 1104);
        const arrowSpace = state.mode === 'spread' && viewportW > 900 ? 176 : 0;
        const maxW = Math.max(240, Math.min(rootW - arrowSpace, 1180));
        const maxH = Math.max(300, Math.min(viewportH * 0.79, 860));

        let pageH = maxH;
        let pageW = pageH * state.aspect;

        if (state.mode === 'spread') {
            if (pageW * 2 > maxW) {
                pageW = maxW / 2;
                pageH = pageW / state.aspect;
            }
        } else if (pageW > maxW) {
            pageW = maxW;
            pageH = pageW / state.aspect;
        }

        if (pageH > maxH) {
            pageH = maxH;
            pageW = pageH * state.aspect;
        }

        pageW = Math.max(200, Math.floor(pageW));
        pageH = Math.max(280, Math.floor(pageW / state.aspect));

        root.style.setProperty('--mb-page-w', pageW + 'px');
        root.style.setProperty('--mb-page-h', pageH + 'px');
        root.style.setProperty('--mb-book-w', (state.mode === 'spread' ? pageW * 2 : pageW) + 'px');
        root.style.setProperty('--mb-book-h', pageH + 'px');
        root.style.setProperty('--mb-flip-time', (FLIP_MS / 1000) + 's');

        return { pageW, pageH };
    }

    /* ── Carga del PDF ─────────────────────────────────────────────────── */

    async function boot() {
        try {
            const loadingTask = window.pdfjsLib.getDocument({ url: pdfUrl });

            loadingTask.onProgress = ({ loaded, total }) => {
                if (total) {
                    setProgress(0.05 + 0.35 * (loaded / total));
                }
            };

            state.pdf = await loadingTask.promise;
            state.pageCount = state.pdf.numPages;

            if (!state.pageCount) {
                throw new Error('El PDF no contiene páginas.');
            }

            const firstPage = await state.pdf.getPage(1);
            const firstViewport = firstPage.getViewport({ scale: 1 });
            state.aspect = firstViewport.width / firstViewport.height;

            state.mode = preferredMode();
            const size = layout();
            const targetWidth = size.pageW * Math.min(window.devicePixelRatio || 1, 2) * 1.15;
            const renderWidth = Math.round(Math.min(1280, Math.max(760, targetWidth)));

            for (let number = 1; number <= state.pageCount; number += 1) {
                const page = number === 1 ? firstPage : await state.pdf.getPage(number);
                state.pages.push(await renderPage(page, renderWidth, number));
                setProgress(0.4 + 0.6 * (number / state.pageCount));

                // Deja respirar al navegador mientras se maquetan las páginas.
                await new Promise((resolve) => setTimeout(resolve, 0));
            }

            build();
            reveal();
        } catch (error) {
            console.error(error);
            showError('No se ha podido cargar el PDF de la carta.');
        }
    }

    async function renderPage(page, renderWidth, number) {
        const base = page.getViewport({ scale: 1 });
        const viewport = page.getViewport({ scale: renderWidth / base.width });
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(viewport.width);
        canvas.height = Math.round(viewport.height);
        canvas.setAttribute('role', 'img');
        canvas.setAttribute('aria-label', 'Página ' + number);

        const context = canvas.getContext('2d', { alpha: false });
        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, canvas.width, canvas.height);

        await page.render({ canvasContext: context, viewport }).promise;

        return canvas;
    }

    /* ── Construcción del libro ────────────────────────────────────────── */

    function build() {
        book.classList.add('is-no-motion');
        book.innerHTML = '';
        state.leaves = [];
        state.sheets = [];

        book.classList.toggle('is-spread', state.mode === 'spread');
        book.classList.toggle('is-single', state.mode === 'single');

        if (state.mode === 'spread') {
            state.leafCount = Math.ceil(state.pageCount / 2);

            for (let index = 0; index < state.leafCount; index += 1) {
                const leaf = document.createElement('div');
                leaf.className = 'menu-book__leaf';
                leaf.appendChild(makeFace('front', state.pages[index * 2]));
                leaf.appendChild(makeFace('back', state.pages[index * 2 + 1]));
                book.appendChild(leaf);
                state.leaves.push(leaf);
            }

            applySpread();
        } else {
            state.sheets = state.pages.map((canvas) => {
                const sheet = document.createElement('div');
                sheet.className = 'menu-book__sheet';
                sheet.appendChild(canvas);
                book.appendChild(sheet);
                return sheet;
            });

            if (state.single > state.pageCount - 1) {
                state.single = state.pageCount - 1;
            }

            applySingle();
        }

        requestAnimationFrame(() => {
            requestAnimationFrame(() => book.classList.remove('is-no-motion'));
        });
    }

    function makeFace(kind, canvas) {
        const face = document.createElement('div');
        face.className = 'menu-book__face menu-book__face--' + kind;

        if (canvas) {
            face.appendChild(canvas);
        } else {
            const blank = document.createElement('div');
            blank.className = 'menu-book__blank';
            face.appendChild(blank);
        }

        return face;
    }

    function applySpread() {
        state.leaves.forEach((leaf, index) => {
            const isLeft = index < state.spread;
            leaf.classList.toggle('is-left', isLeft);
            leaf.style.zIndex = String(isLeft ? 100 + index : 1000 - index);
            leaf.style.transform = isLeft ? 'rotateY(-180deg)' : 'rotateY(0deg)';
        });
    }

    function applySingle() {
        state.sheets.forEach((sheet, index) => {
            const isOut = index < state.single;
            sheet.classList.toggle('is-out', isOut);
            sheet.style.zIndex = String(isOut ? index : 1000 - index);
            sheet.style.transform = isOut ? 'rotateY(-180deg)' : 'rotateY(0deg)';
            sheet.style.pointerEvents = isOut ? 'none' : '';
        });
    }

    function reveal() {
        state.ready = true;
        status.hidden = true;
        stage.hidden = false;

        if (bar) {
            bar.hidden = false;
        }

        updateUI();
    }

    /* ── Navegación ───────────────────────────────────────────────────── */

    function canGo(direction) {
        if (state.mode === 'spread') {
            return direction > 0 ? state.spread < state.leafCount : state.spread > 0;
        }

        return direction > 0 ? state.single < state.pageCount - 1 : state.single > 0;
    }

    async function go(direction) {
        if (!state.ready || state.animating || !canGo(direction)) {
            return;
        }

        state.animating = true;
        updateUI();

        try {
            if (state.mode === 'spread') {
                await (direction > 0 ? spreadNext() : spreadPrev());
            } else {
                await (direction > 0 ? singleNext() : singlePrev());
            }
        } finally {
            state.animating = false;
            updateUI();
        }
    }

    async function spreadNext() {
        const leaf = state.leaves[state.spread];
        leaf.classList.add('is-flipping');

        await animate(leaf, 'rotateY(-180deg)');

        state.spread += 1;
        applySpread();
        leaf.classList.remove('is-flipping');
    }

    async function spreadPrev() {
        const leaf = state.leaves[state.spread - 1];
        leaf.classList.add('is-flipping');

        await animate(leaf, 'rotateY(0deg)');

        state.spread -= 1;
        applySpread();
        leaf.classList.remove('is-flipping');
    }

    async function singleNext() {
        const sheet = state.sheets[state.single];
        sheet.classList.add('is-flipping');

        await animate(sheet, 'rotateY(-180deg)');

        state.single += 1;
        applySingle();
        sheet.classList.remove('is-flipping');
    }

    async function singlePrev() {
        const sheet = state.sheets[state.single - 1];

        book.classList.add('is-no-motion');
        sheet.classList.remove('is-out');
        sheet.style.transform = 'rotateY(-180deg)';
        void book.offsetWidth;
        book.classList.remove('is-no-motion');

        sheet.classList.add('is-flipping');
        await nextFrame();

        await animate(sheet, 'rotateY(0deg)');

        state.single -= 1;
        applySingle();
        sheet.classList.remove('is-flipping');
    }

    function animate(element, transform) {
        return new Promise((resolve) => {
            let finished = false;

            const finish = () => {
                if (finished) {
                    return;
                }

                finished = true;
                element.removeEventListener('transitionend', onTransitionEnd);
                resolve();
            };

            const onTransitionEnd = (event) => {
                if (event.target === element && event.propertyName === 'transform') {
                    finish();
                }
            };

            element.addEventListener('transitionend', onTransitionEnd);
            window.setTimeout(finish, FLIP_MS + 200);

            requestAnimationFrame(() => {
                element.style.transform = transform;
            });
        });
    }

    function nextFrame() {
        return new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
    }

    /* ── Interfaz ─────────────────────────────────────────────────────── */

    function setProgress(ratio) {
        if (progressBar) {
            progressBar.style.width = Math.round(Math.max(0, Math.min(1, ratio)) * 100) + '%';
        }
    }

    function visiblePageNumbers() {
        if (state.mode === 'single') {
            return [state.single + 1];
        }

        const numbers = [];
        const leftIndex = state.spread * 2 - 1;
        const rightIndex = state.spread * 2;

        if (leftIndex >= 0 && leftIndex < state.pageCount) {
            numbers.push(leftIndex + 1);
        }

        if (rightIndex < state.pageCount) {
            numbers.push(rightIndex + 1);
        }

        return numbers;
    }

    function updateUI() {
        const numbers = visiblePageNumbers();

        if (!numbers.length) {
            counter.textContent = 'Página ' + state.pageCount + ' de ' + state.pageCount;
        } else if (numbers.length > 1) {
            counter.textContent = 'Páginas ' + numbers[0] + ' – ' + numbers[1] + ' de ' + state.pageCount;
        } else if (state.mode === 'spread' && state.spread === 0) {
            counter.textContent = 'Portada · ' + state.pageCount + ' páginas';
        } else {
            counter.textContent = 'Página ' + numbers[0] + ' de ' + state.pageCount;
        }

        const blocked = state.animating || !state.ready;
        const previousAllowed = !blocked && canGo(-1);
        const nextAllowed = !blocked && canGo(1);

        prevButtons.forEach((button) => { button.disabled = !previousAllowed; });
        nextButtons.forEach((button) => { button.disabled = !nextAllowed; });
    }

    function showError(message) {
        state.ready = false;
        stage.hidden = true;

        if (bar) {
            bar.hidden = true;
        }

        if (!status) {
            return;
        }

        status.hidden = false;
        status.classList.add('is-error');
        status.innerHTML = '';

        const title = document.createElement('p');
        title.textContent = message;

        const hint = document.createElement('small');
        hint.textContent = 'Puedes abrir el archivo directamente mientras lo solucionamos.';

        const link = document.createElement('a');
        link.className = 'menu-book__download';
        link.href = pdfUrl;
        link.target = '_blank';
        link.rel = 'noopener';
        link.textContent = 'Abrir el PDF';

        status.append(title, hint, link);
    }

    function bookIsInView() {
        const rect = root.getBoundingClientRect();
        return rect.bottom > 90 && rect.top < window.innerHeight - 90;
    }

    /* ── Eventos ──────────────────────────────────────────────────────── */

    prevButtons.forEach((button) => button.addEventListener('click', () => go(-1)));
    nextButtons.forEach((button) => button.addEventListener('click', () => go(1)));

    document.addEventListener('keydown', (event) => {
        if (!state.ready || !bookIsInView()) {
            return;
        }

        const tag = event.target instanceof Element ? event.target.tagName : '';
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(tag)) {
            return;
        }

        if (event.key === 'ArrowRight' || event.key === 'PageDown') {
            event.preventDefault();
            go(1);
        } else if (event.key === 'ArrowLeft' || event.key === 'PageUp') {
            event.preventDefault();
            go(-1);
        } else if (event.key === 'Home') {
            event.preventDefault();
            jumpTo(0);
        } else if (event.key === 'End') {
            event.preventDefault();
            jumpTo(lastPosition());
        }
    });

    let gesture = null;

    stage.addEventListener('pointerdown', (event) => {
        if (!state.ready) {
            return;
        }

        if (event.pointerType === 'mouse' && event.button !== 0) {
            return;
        }

        gesture = { x: event.clientX, y: event.clientY, time: Date.now() };
    });

    stage.addEventListener('pointerup', (event) => {
        if (!gesture || !state.ready) {
            return;
        }

        const deltaX = event.clientX - gesture.x;
        const deltaY = event.clientY - gesture.y;
        const elapsed = Date.now() - gesture.time;
        gesture = null;

        const target = event.target instanceof Element ? event.target.closest('button, a') : null;
        if (target) {
            return;
        }

        // Un toque breve sobre una página también la hojea.
        if (elapsed < 600 && Math.abs(deltaX) < 10 && Math.abs(deltaY) < 10) {
            const rect = book.getBoundingClientRect();
            const inside = event.clientX >= rect.left && event.clientX <= rect.right
                && event.clientY >= rect.top && event.clientY <= rect.bottom;

            if (inside) {
                go(event.clientX >= rect.left + rect.width / 2 ? 1 : -1);
            }

            return;
        }

        if (elapsed > 900 || Math.abs(deltaX) < 52 || Math.abs(deltaX) < Math.abs(deltaY) * 1.25) {
            return;
        }

        go(deltaX < 0 ? 1 : -1);
    });

    stage.addEventListener('pointercancel', () => {
        gesture = null;
    });

    function lastPosition() {
        return state.mode === 'spread' ? state.leafCount : state.pageCount - 1;
    }

    function jumpTo(position) {
        if (!state.ready || state.animating) {
            return;
        }

        book.classList.add('is-no-motion');

        if (state.mode === 'spread') {
            state.spread = Math.max(0, Math.min(state.leafCount, position));
            applySpread();
        } else {
            state.single = Math.max(0, Math.min(state.pageCount - 1, position));
            applySingle();
        }

        void book.offsetWidth;

        requestAnimationFrame(() => requestAnimationFrame(() => {
            book.classList.remove('is-no-motion');
            updateUI();
        }));
    }

    let resizeTimer = 0;

    window.addEventListener('resize', () => {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(() => {
            if (!state.ready) {
                return;
            }

            const nextMode = preferredMode();

            if (nextMode !== state.mode) {
                if (state.mode === 'spread') {
                    state.single = state.spread === 0 ? 0 : Math.min(state.pageCount - 1, state.spread * 2 - 1);
                } else {
                    state.spread = Math.max(0, Math.min(state.leafCount, Math.ceil(state.single / 2)));
                }

                state.mode = nextMode;
                layout();
                build();
                updateUI();
            } else {
                layout();
            }
        }, 260);
    });

    boot();
})();
