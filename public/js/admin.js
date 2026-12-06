/* =========================================================
   Amaranta Gótico · Panel de administración
   Interacciones sin dependencias externas.
   ========================================================= */
(function () {
    'use strict';

    const $ = (selector, scope) => (scope || document).querySelector(selector);
    const $$ = (selector, scope) => Array.from((scope || document).querySelectorAll(selector));

    const norm = (value) => (value || '')
        .toString()
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim();

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* -----------------------------------------------------
       Sidebar
       ----------------------------------------------------- */

    const SIDEBAR_KEY = 'amaranta.admin.sidebar';
    const body = document.body;
    const root = document.documentElement;
    const themeButton = $('[data-theme-toggle]');

    function setTheme(theme) {
        if (theme === 'light') {
            root.dataset.adminTheme = 'light';
        } else {
            delete root.dataset.adminTheme;
            theme = 'dark';
        }

        const nextLabel = theme === 'light' ? 'Cambiar a modo oscuro' : 'Cambiar a modo claro';
        if (themeButton) {
            themeButton.setAttribute('aria-label', nextLabel);
            themeButton.setAttribute('title', nextLabel);
        }
        try {
            localStorage.setItem('amaranta.admin.theme', theme);
        } catch (error) {
            /* Almacenamiento no disponible. */
        }
    }

    if (themeButton) {
        setTheme(root.dataset.adminTheme === 'light' ? 'light' : 'dark');
        themeButton.addEventListener('click', () => {
            setTheme(root.dataset.adminTheme === 'light' ? 'dark' : 'light');
        });
    }

    function setSidebarCollapsed(collapsed) {
        body.dataset.sidebar = collapsed ? 'collapsed' : 'expanded';
        try {
            localStorage.setItem(SIDEBAR_KEY, collapsed ? '1' : '0');
        } catch (error) {
            /* Almacenamiento no disponible. */
        }
        const button = $('[data-sidebar-collapse]');

        if (button) {
            button.setAttribute('aria-label', collapsed ? 'Expandir menú' : 'Contraer menú');
            button.setAttribute('title', collapsed ? 'Expandir menú' : 'Contraer menú');
        }
    }

    try {
        if (localStorage.getItem(SIDEBAR_KEY) === '1' && window.innerWidth > 1000) {
            setSidebarCollapsed(true);
        }
    } catch (error) {
        /* Almacenamiento no disponible. */
    }

    const collapseButton = $('[data-sidebar-collapse]');
    if (collapseButton) {
        collapseButton.addEventListener('click', () => {
            setSidebarCollapsed(body.dataset.sidebar !== 'collapsed');
        });
    }

    const sidebar = $('.adm-sidebar');
    const mobileBackdrop = $('[data-sidebar-backdrop]');

    function openMobileSidebar() {
        body.dataset.sidebarMobile = 'open';
        if (mobileBackdrop) {
            mobileBackdrop.hidden = false;
        }
    }

    function closeMobileSidebar() {
        delete body.dataset.sidebarMobile;
        if (mobileBackdrop) {
            mobileBackdrop.hidden = true;
        }
    }

    $$('[data-sidebar-open]').forEach((button) => button.addEventListener('click', openMobileSidebar));

    if (mobileBackdrop) {
        mobileBackdrop.addEventListener('click', closeMobileSidebar);
    }

    if (sidebar) {
        sidebar.addEventListener('click', (event) => {
            if (event.target.closest('a')) {
                closeMobileSidebar();
            }
        });
    }

    window.addEventListener('resize', () => {
        if (window.innerWidth > 1000) {
            closeMobileSidebar();
        }
    });

    /* -----------------------------------------------------
       Popovers (notificaciones y cuenta)
       ----------------------------------------------------- */

    const pops = $$('[data-pop]');

    function closePops(except) {
        pops.forEach((pop) => {
            if (pop === except) {
                return;
            }
            const trigger = $('[data-pop-trigger]', pop);
            const panel = $('[data-pop-panel]', pop);

            if (panel) {
                panel.hidden = true;
            }
            if (trigger) {
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    }

    pops.forEach((pop) => {
        const trigger = $('[data-pop-trigger]', pop);
        const panel = $('[data-pop-panel]', pop);

        if (!trigger || !panel) {
            return;
        }

        trigger.addEventListener('click', (event) => {
            event.stopPropagation();
            const willOpen = panel.hidden;
            closePops(pop);
            panel.hidden = !willOpen;
            trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });

        panel.addEventListener('click', (event) => event.stopPropagation());
    });

    document.addEventListener('click', () => closePops());

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closePops();
            closeConfirm();
            closeReservationModal();
            closeCreateReservation();
            closeClientModal();
            closeMobileSidebar();
        }
    });

    /* -----------------------------------------------------
       Confirmación de acciones destructivas
       ----------------------------------------------------- */

    const confirmModal = $('[data-confirm-modal]');
    const confirmTitle = $('[data-confirm-title]');
    const confirmText = $('[data-confirm-text]');
    const confirmAccept = $('[data-confirm-accept]');
    let pendingForm = null;
    let confirmLastFocus = null;

    function openConfirm(form) {
        if (!confirmModal) {
            return;
        }

        pendingForm = form;
        confirmLastFocus = document.activeElement;

        if (confirmTitle) {
            confirmTitle.textContent = form.dataset.confirmTitle || 'Confirmar acción';
        }
        if (confirmText) {
            confirmText.textContent = form.dataset.confirm || 'Esta acción no se puede deshacer.';
        }
        if (confirmAccept) {
            confirmAccept.textContent = form.dataset.confirmLabel || 'Eliminar';
        }

        confirmModal.hidden = false;
        document.body.style.overflow = 'hidden';
        window.requestAnimationFrame(() => confirmAccept && confirmAccept.focus());
    }

    function closeConfirm() {
        if (!confirmModal || confirmModal.hidden) {
            return;
        }

        confirmModal.hidden = true;
        pendingForm = null;
        document.body.style.overflow = '';

        if (confirmLastFocus && typeof confirmLastFocus.focus === 'function') {
            confirmLastFocus.focus();
        }
    }

    /* -----------------------------------------------------
       Detalle de reserva desde el calendario
       ----------------------------------------------------- */

    const reservationModal = $('[data-reservation-modal]');
    const reservationModalDialog = $('.adm-reservation-modal__dialog', reservationModal || document);
    const reservationDetails = $('.adm-reservation-modal__details', reservationModal || document);
    const reservationEditForm = $('[data-reservation-edit-form]', reservationModal || document);
    const reservationEditToggle = $('[data-reservation-edit-toggle]', reservationModal || document);
    const reservationEditCancel = $('[data-reservation-edit-cancel]', reservationModal || document);
    const reservationDeleteForm = $('[data-reservation-delete-form]', reservationModal || document);
    const reservationCallLink = $('[data-reservation-call]', reservationModal || document);
    const reservationOccasionRow = $('[data-reservation-occasion-row]', reservationModal || document);
    const reservationOccasionLabel = $('[data-reservation-occasion-label]', reservationModal || document);
    let reservationModalReturnFocus = null;
    let reservationModalAnchorPosition = null;

    function setReservationEditMode(editing) {
        if (reservationDetails) reservationDetails.hidden = editing;
        if (reservationEditForm) reservationEditForm.hidden = !editing;
        if (reservationEditToggle) reservationEditToggle.hidden = editing;
        if (reservationDeleteForm) reservationDeleteForm.hidden = editing;
        if (reservationModalDialog) {
            if (editing) {
                const left = Math.max(12, (window.innerWidth - reservationModalDialog.offsetWidth) / 2);
                reservationModalDialog.style.left = `${left}px`;
                reservationModalDialog.style.top = '12px';
                reservationModalDialog.style.maxHeight = 'calc(100vh - 24px)';
                reservationModalDialog.scrollTop = 0;
            } else {
                reservationModalDialog.style.maxHeight = '';
                if (reservationModalAnchorPosition) {
                    reservationModalDialog.style.left = `${reservationModalAnchorPosition.left}px`;
                    reservationModalDialog.style.top = `${reservationModalAnchorPosition.top}px`;
                }
            }
        }
    }

    function closeReservationModal() {
        if (!reservationModal || reservationModal.hidden) {
            return;
        }

        setReservationEditMode(false);
        reservationModal.hidden = true;
        document.body.style.overflow = '';
        if (reservationModalReturnFocus && typeof reservationModalReturnFocus.focus === 'function') {
            reservationModalReturnFocus.focus();
        }
    }

    function openReservationModal(reservationLink) {
        if (!reservationModal) {
            return;
        }

        const get = (attribute) => reservationLink.dataset[attribute] || '';
        const name = get('reservationName');
        const party = get('reservationParty');
        const title = $('[data-reservation-title]', reservationModal);
        if (title) {
            title.textContent = `${name} · ${party} pax`;
        }

        const date = $('[data-reservation-date]', reservationModal);
        const time = $('[data-reservation-time]', reservationModal);
        const guests = $('[data-reservation-guests]', reservationModal);
        if (date) date.textContent = get('reservationDate');
        if (time) time.textContent = get('reservationTime');
        if (guests) guests.textContent = `Personas: ${party}`;

        const phone = get('reservationPhone').trim();
        const phoneRow = $('[data-reservation-phone-row]', reservationModal);
        const phoneLink = $('[data-reservation-phone]', reservationModal);
        if (phoneRow && phoneLink) {
            phoneRow.hidden = phone === '';
            phoneLink.textContent = phone;
            phoneLink.href = `tel:${phone.replace(/[^+\d]/g, '')}`;
        }
        if (reservationCallLink) {
            reservationCallLink.hidden = phone === '';
            reservationCallLink.href = `tel:${phone.replace(/[^+\d]/g, '')}`;
        }

        const children = Number(get('reservationChildren')) || 0;
        const highChairs = Number(get('reservationHighChairs')) || 0;
        const extrasRow = $('[data-reservation-extras-row]', reservationModal);
        const extras = $('[data-reservation-extras]', reservationModal);
        const extraLabels = [];
        if (children > 0) extraLabels.push(`Niños: ${children}`);
        if (highChairs > 0) extraLabels.push(`Tronas: ${highChairs}`);
        if (extrasRow && extras) {
            extrasRow.hidden = extraLabels.length === 0;
            extras.textContent = extraLabels.join(' · ');
        }

        const notes = get('reservationComments').trim();
        const notesRow = $('[data-reservation-notes-row]', reservationModal);
        const notesText = $('[data-reservation-notes]', reservationModal);
        if (notesRow && notesText) {
            notesRow.hidden = notes === '';
            notesText.textContent = notes;
        }

        const statusLabels = {
            pendiente: ['Pendiente', 'warning'],
            confirmada: ['Confirmada', 'success'],
            cancelada: ['Cancelada', 'danger'],
            completada: ['Completada', 'info'],
        };
        const [statusLabel, statusTone] = statusLabels[get('reservationStatus')] || ['Reserva', 'neutral'];
        const badge = $('[data-reservation-badge]', reservationModal);
        const badgeText = $('[data-reservation-status-label]', reservationModal);
        const statusDot = $('[data-reservation-status-dot]', reservationModal);
        if (badge) badge.dataset.tone = statusTone;
        if (badgeText) badgeText.textContent = statusLabel;
        if (statusDot) statusDot.dataset.status = get('reservationStatus');

        const updateUrl = get('reservationUpdateUrl');
        if (reservationEditForm) {
            reservationEditForm.action = updateUrl;
            reservationEditForm.querySelectorAll('[data-edit-field]').forEach((field) => {
                const key = field.dataset.editField;
                const values = {
                    customer_name: name,
                    phone,
                    date: get('reservationDateValue'),
                    time: get('reservationTime'),
                    party_size: party,
                    children_count: get('reservationChildren'),
                    high_chair_count: get('reservationHighChairs'),
                    status: get('reservationStatus'),
                    occasion: get('reservationOccasion'),
                    comments: get('reservationComments'),
                };
                field.value = values[key] ?? '';
            });
        }
        if (reservationOccasionRow && reservationOccasionLabel) {
            const occasionLabel = get('reservationOccasionLabel');
            reservationOccasionRow.hidden = occasionLabel === '';
            reservationOccasionLabel.textContent = occasionLabel;
        }
        if (reservationDeleteForm) reservationDeleteForm.action = get('reservationDeleteUrl');
        setReservationEditMode(false);

        reservationModalReturnFocus = document.activeElement;
        reservationModal.hidden = false;
        document.body.style.overflow = 'hidden';
        const anchor = reservationLink.getBoundingClientRect();
        const dialogWidth = reservationModalDialog ? reservationModalDialog.offsetWidth : 510;
        const dialogHeight = reservationModalDialog ? reservationModalDialog.offsetHeight : 420;
        const margin = 12;
        let left = anchor.left;
        let top = anchor.bottom + 10;
        if (left + dialogWidth > window.innerWidth - margin) left = anchor.right - dialogWidth;
        left = Math.max(margin, Math.min(left, window.innerWidth - dialogWidth - margin));
        if (top + dialogHeight > window.innerHeight - margin) top = anchor.top - dialogHeight - 10;
        top = Math.max(margin, Math.min(top, window.innerHeight - dialogHeight - margin));
        if (reservationModalDialog) {
            reservationModalAnchorPosition = { left, top };
            reservationModalDialog.style.left = `${left}px`;
            reservationModalDialog.style.top = `${top}px`;
        }
        window.requestAnimationFrame(() => {
            const closeButton = $('[data-reservation-close]:not(.adm-reservation-modal__backdrop)', reservationModal);
            if (closeButton) closeButton.focus();
        });
    }

    $$('[data-reservation-open]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            openReservationModal(link);
        });
    });
    if (reservationEditToggle) {
        reservationEditToggle.addEventListener('click', () => setReservationEditMode(true));
    }
    if (reservationEditCancel) {
        reservationEditCancel.addEventListener('click', () => setReservationEditMode(false));
    }
    $$('[data-reservation-close]').forEach((element) => element.addEventListener('click', closeReservationModal));
    if (reservationModalDialog) {
        reservationModalDialog.addEventListener('keydown', (event) => {
            if (event.key !== 'Tab') {
                return;
            }
            const focusable = $$('button:not([disabled]), a[href], input:not([disabled]), select:not([disabled]), textarea:not([disabled])', reservationModalDialog)
                .filter((element) => !element.closest('[hidden]') && element.getClientRects().length > 0);
            if (focusable.length === 0) {
                event.preventDefault();
                reservationModalDialog.focus();
                return;
            }
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });
    }

    $$('[data-confirm-cancel]').forEach((element) => element.addEventListener('click', closeConfirm));

    if (confirmAccept) {
        confirmAccept.addEventListener('click', () => {
            const form = pendingForm;
            if (form) {
                form.dataset.confirmed = 'true';
                closeConfirm();
                HTMLFormElement.prototype.submit.call(form);
            }
        });
    }

    $$('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === 'true') {
                delete form.dataset.confirmed;
                return;
            }

            event.preventDefault();
            openConfirm(form);
        });
    });

    /* -----------------------------------------------------
       Toasts
       ----------------------------------------------------- */

    const toasts = $('[data-toasts]');

    function dismissToast(toast) {
        if (!toast || toast.dataset.closing === 'true') {
            return;
        }

        toast.dataset.closing = 'true';
        window.setTimeout(() => toast.remove(), 220);
    }

    function initToast(toast) {
        if (!toast || toast.dataset.ready === 'true') {
            return;
        }

        toast.dataset.ready = 'true';
        window.setTimeout(() => dismissToast(toast), 6500);

        const close = $('[data-toast-close]', toast);
        if (close) {
            close.addEventListener('click', () => dismissToast(toast));
        }
    }

    $$('[data-toast]').forEach(initToast);

    function showToast(variant, title, text) {
        if (!toasts) {
            return;
        }

        const toast = document.createElement('div');
        toast.className = 'adm-toast';
        toast.dataset.toast = '';
        toast.dataset.variant = variant;
        toast.innerHTML =
            '<div class="adm-toast__text"><strong></strong><p></p></div>' +
            '<button type="button" class="adm-toast__close" data-toast-close aria-label="Cerrar aviso">' +
            '<svg class="adm-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>' +
            '</button><span class="adm-toast__bar"></span>';
        $('strong', toast).textContent = title;
        $('p', toast).textContent = text;
        toasts.appendChild(toast);
        initToast(toast);
    }

    /* -----------------------------------------------------
       Autosubmit (cambio de estado de reserva)
       ----------------------------------------------------- */

    $$('[data-autosubmit]').forEach((select) => {
        select.addEventListener('change', () => {
            const form = select.closest('form');
            if (!form) {
                return;
            }

            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                HTMLFormElement.prototype.submit.call(form);
            }
        });
    });

    /* -----------------------------------------------------
       Previsualización de imágenes
       ----------------------------------------------------- */

    $$('[data-preview-input]').forEach((input) => {
        input.addEventListener('change', () => {
            const container = $(input.dataset.previewInput);
            const file = input.files && input.files[0];
            if (!container || !file || !file.type.startsWith('image/')) {
                return;
            }

            const image = $('[data-preview-image]', container);
            if (!image) {
                return;
            }

            const url = URL.createObjectURL(file);
            image.onload = () => URL.revokeObjectURL(url);
            image.src = url;
            container.hidden = false;
        });
    });

    /* -----------------------------------------------------
       Tabla: búsqueda, filtros y ordenación
       ----------------------------------------------------- */

    function initTable(block) {
        const table = $('[data-table]', block);
        const search = $('[data-table-search]', block);
        const count = $('[data-table-count]', block);
        const empty = $('[data-table-empty]', block);
        const filters = $$('[data-row-filter]', block);

        if (!table) {
            return;
        }

        const tbody = table.tBodies[0];
        if (!tbody) {
            return;
        }

        const rows = Array.from(tbody.rows).filter((row) => row.hasAttribute('data-row'));
        let sortColumn = -1;
        let sortDirection = 'asc';

        const cellText = (row, index) => {
            const cell = row.cells[index];
            if (!cell) {
                return '';
            }

            return cell.dataset.sortValue !== undefined ? cell.dataset.sortValue : cell.textContent;
        };

        function apply() {
            const term = norm(search ? search.value : '');
            let visible = 0;

            rows.forEach((row) => {
                let matches = !term || norm(row.dataset.search || row.textContent).includes(term);

                filters.forEach((filter) => {
                    const key = filter.dataset.rowFilter;
                    const value = filter.value;

                    if (!matches || !value) {
                        return;
                    }

                    matches = norm(row.dataset[key]) === norm(value) ||
                        norm(row.dataset[key] || '').includes(norm(value));
                });

                row.hidden = !matches;
                if (matches) {
                    visible += 1;
                }
            });

            if (count) {
                count.textContent = String(visible);
            }
            if (empty) {
                empty.hidden = visible !== 0;
            }
        }

        rows.forEach((row) => {
            if (!row.hasAttribute('data-index')) {
                row.dataset.index = String(Array.prototype.indexOf.call(tbody.rows, row));
            }
        });

        $$('th[data-sort]', table).forEach((header) => {
            header.addEventListener('click', () => {
                const index = Array.prototype.indexOf.call(header.parentElement.children, header);
                const type = header.dataset.sort;
                const ascending = sortColumn === index ? sortDirection !== 'asc' : true;

                sortColumn = index;
                sortDirection = ascending ? 'asc' : 'desc';

                $$('th[data-sort]', table).forEach((th) => {
                    delete th.dataset.dir;
                    th.removeAttribute('aria-sort');
                });
                header.dataset.dir = sortDirection;
                header.setAttribute('aria-sort', ascending ? 'ascending' : 'descending');

                const sorted = rows.slice().sort((a, b) => {
                    const aValue = cellText(a, index).trim();
                    const bValue = cellText(b, index).trim();

                    if (type === 'number') {
                        const aNumber = parseFloat(aValue.replace(',', '.')) || 0;
                        const bNumber = parseFloat(bValue.replace(',', '.')) || 0;
                        return ascending ? aNumber - bNumber : bNumber - aNumber;
                    }

                    const comparison = aValue.localeCompare(bValue, 'es', { numeric: true, sensitivity: 'base' });
                    return ascending ? comparison : -comparison;
                });

                sorted.forEach((row) => tbody.appendChild(row));
            });
        });

        if (search) {
            search.addEventListener('input', apply);
        }
        filters.forEach((filter) => filter.addEventListener('change', apply));
    }

    /* -----------------------------------------------------
       Crear reserva desde el calendario
       ----------------------------------------------------- */

    const createReservationModal = $('[data-create-reservation-modal]');
    const createReservationDialog = $('.adm-create-reservation__dialog', createReservationModal || document);
    let createReservationReturnFocus = null;

    function openCreateReservation() {
        if (!createReservationModal) return;
        createReservationReturnFocus = document.activeElement;
        createReservationModal.hidden = false;
        document.body.style.overflow = 'hidden';
        window.requestAnimationFrame(() => {
            const firstField = $('input[name="customer_name"]', createReservationDialog || document);
            if (firstField) firstField.focus();
        });
    }

    function closeCreateReservation() {
        if (!createReservationModal || createReservationModal.hidden) return;
        createReservationModal.hidden = true;
        document.body.style.overflow = '';
        if (createReservationReturnFocus && typeof createReservationReturnFocus.focus === 'function') {
            createReservationReturnFocus.focus();
        }
    }

    $$('[data-create-reservation-open]').forEach((button) => button.addEventListener('click', openCreateReservation));
    $$('[data-create-reservation-close]').forEach((element) => element.addEventListener('click', closeCreateReservation));
    if (createReservationModal && createReservationModal.dataset.autoOpen === 'true') {
        openCreateReservation();
    }
    if (createReservationDialog) {
        createReservationDialog.addEventListener('keydown', (event) => {
            if (event.key !== 'Tab') return;
            const focusable = $$('button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled])', createReservationDialog)
                .filter((element) => element.getClientRects().length > 0);
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });
    }

    $$('[data-table-block]').forEach(initTable);

    $$('[data-calendar-filter]').forEach((select) => {
        select.addEventListener('change', () => {
            const filter = select.closest('.adm-cal__filter');
            if (filter) filter.dataset.status = select.value;
            if (select.form) select.form.requestSubmit();
        });
    });

    /* -----------------------------------------------------
       Ficha detallada de cliente
       ----------------------------------------------------- */

    const clientModal = $('[data-client-modal]');
    const clientModalDialog = $('.adm-client-modal__dialog', clientModal || document);
    const clientHistoryList = $('[data-client-reservations-list]', clientModal || document);
    let clientModalReturnFocus = null;

    function closeClientModal() {
        if (!clientModal || clientModal.hidden) return;
        clientModal.hidden = true;
        document.body.style.overflow = '';
        if (clientModalReturnFocus && typeof clientModalReturnFocus.focus === 'function') {
            clientModalReturnFocus.focus();
        }
    }

    function openClientModal(button) {
        if (!clientModal) return;
        const get = (key) => button.dataset[`client${key}`] || '';
        const setText = (selector, value) => {
            const element = $(selector, clientModal);
            if (element) element.textContent = value;
        };
        const name = get('Name');
        const phone = get('Phone');
        setText('[data-client-title]', name);
        setText('[data-client-total]', get('Total'));
        setText('[data-client-past]', get('Past'));
        setText('[data-client-upcoming]', get('Upcoming'));
        setText('[data-client-guests]', get('Guests'));
        setText('[data-client-cancelled]', get('Cancelled'));
        setText('[data-client-children]', get('Children'));
        setText('[data-client-high-chairs]', get('HighChairs'));
        setText('[data-client-pending]', get('Pending'));
        setText('[data-client-confirmed]', get('Confirmed'));
        setText('[data-client-completed]', get('Completed'));

        const avatar = $('[data-client-avatar]', clientModal);
        if (avatar) {
            avatar.textContent = name.split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part.slice(0, 1)).join('').toUpperCase();
        }
        const phoneLink = $('[data-client-phone]', clientModal);
        if (phoneLink) {
            phoneLink.hidden = phone === '';
            phoneLink.textContent = phone;
            phoneLink.href = `tel:${phone.replace(/[^+\d]/g, '')}`;
        }

        const formatDate = (value) => {
            if (!value) return '—';
            const date = new Date(`${value}T12:00:00`);
            return new Intl.DateTimeFormat('es-ES', { day: '2-digit', month: '2-digit', year: 'numeric' }).format(date);
        };
        setText('[data-client-first]', formatDate(get('First')));
        setText('[data-client-last]', formatDate(get('Last')));

        let reservations = [];
        try {
            reservations = JSON.parse(get('Reservations'));
        } catch (error) {
            reservations = [];
        }
        if (clientHistoryList) {
            clientHistoryList.replaceChildren();
            const labels = {
                pendiente: ['Pendiente', 'warning'],
                confirmada: ['Confirmada', 'success'],
                cancelada: ['Cancelada', 'danger'],
                completada: ['Completada', 'info'],
            };
            reservations.forEach((reservation) => {
                const item = document.createElement('li');
                item.className = 'adm-client-modal__reservation';
                const primary = document.createElement('div');
                primary.className = 'adm-client-modal__reservation-main';
                const dateTime = document.createElement('strong');
                dateTime.textContent = `${formatDate(reservation.date)} · ${reservation.time}`;
                const party = document.createElement('span');
                party.textContent = `${reservation.party_size} comensales`;
                const [statusText, tone] = labels[reservation.status] || [reservation.status, 'neutral'];
                const status = document.createElement('span');
                status.className = 'adm-badge';
                status.dataset.tone = tone;
                const dot = document.createElement('span');
                dot.className = 'adm-badge__dot';
                status.append(dot, document.createTextNode(statusText));
                primary.append(dateTime, party, status);
                item.append(primary);

                const extraLabels = [];
                if (Number(reservation.children_count) > 0) extraLabels.push(`Niños: ${reservation.children_count}`);
                if (Number(reservation.high_chair_count) > 0) extraLabels.push(`Tronas: ${reservation.high_chair_count}`);
                if (extraLabels.length > 0) {
                    const extras = document.createElement('small');
                    extras.textContent = extraLabels.join(' · ');
                    item.append(extras);
                }
                if (reservation.comments) {
                    const notes = document.createElement('small');
                    notes.textContent = `Nota: ${reservation.comments}`;
                    item.append(notes);
                }
                clientHistoryList.append(item);
            });
        }
        setText('[data-client-history-count]', `${reservations.length} reserva${reservations.length === 1 ? '' : 's'}`);

        clientModalReturnFocus = document.activeElement;
        clientModal.hidden = false;
        document.body.style.overflow = 'hidden';
        window.requestAnimationFrame(() => {
            const close = $('[data-client-modal-close]:not(.adm-client-modal__backdrop)', clientModal);
            if (close) close.focus();
        });
    }

    $$('[data-client-open]').forEach((button) => {
        button.addEventListener('click', () => openClientModal(button));
    });
    $$('[data-client-modal-close]').forEach((element) => element.addEventListener('click', closeClientModal));
    if (clientModalDialog) {
        clientModalDialog.addEventListener('keydown', (event) => {
            if (event.key === 'Tab') {
                const focusable = $$('button:not([disabled]), a[href]', clientModalDialog)
                    .filter((element) => !element.closest('[hidden]') && element.getClientRects().length > 0);
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });
    }

    /* -----------------------------------------------------
       Galería: búsqueda por pie de foto
       ----------------------------------------------------- */

    $$('[data-gallery-block]').forEach((block) => {
        const search = $('[data-gallery-search]', block);
        const items = $$('[data-gallery-item]', block);
        const count = $('[data-gallery-count]', block);
        const empty = $('[data-gallery-empty]', block);

        if (!search || !items.length) {
            return;
        }

        search.addEventListener('input', () => {
            const term = norm(search.value);
            let visible = 0;

            items.forEach((item) => {
                const matches = !term || norm(item.dataset.search || item.textContent).includes(term);
                item.hidden = !matches;
                if (matches) {
                    visible += 1;
                }
            });

            if (count) {
                count.textContent = String(visible);
            }
            if (empty) {
                empty.hidden = visible !== 0;
            }
        });
    });

    /* -----------------------------------------------------
       Textos: búsqueda y filtrado por grupo
       ----------------------------------------------------- */

    const textsForm = $('[data-texts]');

    if (textsForm) {
        const textSearch = $('[data-text-search]');
        const filters = $$('[data-text-filter]');
        const groups = $$('[data-text-group]', textsForm);
        const empty = $('[data-texts-empty]');
        let activeGroup = 'all';

        function applyTextsFilter() {
            const term = norm(textSearch ? textSearch.value : '');
            let visibleGroups = 0;

            groups.forEach((section) => {
                const group = section.dataset.textGroup;
                const groupMatches = activeGroup === 'all' || group === activeGroup;
                let visibleFields = 0;

                $$('.adm-field', section).forEach((field) => {
                    const matches = !term || norm(field.textContent + ' ' + (($('input, textarea, select', field) || {}).value || '')).includes(term);
                    field.hidden = !(groupMatches && matches);
                    if (groupMatches && matches) {
                        visibleFields += 1;
                    }
                });

                section.hidden = !(groupMatches && visibleFields > 0);
                if (!section.hidden) {
                    visibleGroups += 1;
                }
            });

            if (empty) {
                empty.hidden = visibleGroups !== 0;
            }
        }

        filters.forEach((filter) => {
            filter.addEventListener('click', () => {
                activeGroup = filter.dataset.textFilter;
                filters.forEach((item) => {
                    if (item === filter) {
                        item.dataset.active = 'true';
                    } else {
                        delete item.dataset.active;
                    }
                });
                applyTextsFilter();
            });
        });

        if (textSearch) {
            textSearch.addEventListener('input', applyTextsFilter);
        }
    }

    /* -----------------------------------------------------
       Navegación lateral de contenido (scrollspy)
       ----------------------------------------------------- */

    const contentLinks = $$('[data-content-nav]');

    if (contentLinks.length) {
        const targets = contentLinks
            .map((link) => document.getElementById(link.getAttribute('href').slice(1)))
            .filter(Boolean);

        contentLinks.forEach((link) => {
            link.addEventListener('click', () => {
                contentLinks.forEach((item) => delete item.dataset.active);
                link.dataset.active = 'true';
            });
        });

        if ('IntersectionObserver' in window && targets.length) {
            const observer = new IntersectionObserver((entries) => {
                const visible = entries
                    .filter((entry) => entry.isIntersecting)
                    .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top)[0];

                if (!visible) {
                    return;
                }

                contentLinks.forEach((link) => {
                    if (link.getAttribute('href') === '#' + visible.target.id) {
                        link.dataset.active = 'true';
                    } else {
                        delete link.dataset.active;
                    }
                });
            }, { rootMargin: '-25% 0px -60% 0px', threshold: 0 });

            targets.forEach((target) => observer.observe(target));
        }
    }

    /* -----------------------------------------------------
       Horarios: resumen y turnos dinámicos
       ----------------------------------------------------- */

    $$('[data-day]').forEach((day) => {
        const open = $('[data-day-open]', day);
        const fields = $('[data-open-fields]', day);
        const summary = $('[data-day-summary]', day);
        const shift2 = $('[data-shift2-toggle]', day);
        const shift2Fields = $('[data-shift2-fields]', day);

        function format(value) {
            return value ? value.slice(0, 5) : '';
        }

        function updateSummary() {
            if (!summary) {
                return;
            }

            if (open && !open.checked) {
                summary.textContent = 'Cerrado';
                return;
            }

            const times = $$('input[type="time"]', day);
            const values = times.map((input) => format(input.value));

            if (shift2 && !shift2.checked) {
                summary.textContent = values[0] && values[1] ? values[0] + '–' + values[1] : 'Horario sin definir';
                return;
            }

            const parts = [];
            if (values[0] && values[1]) {
                parts.push(values[0] + '–' + values[1]);
            }
            if (values[2] && values[3]) {
                parts.push(values[2] + '–' + values[3]);
            }
            summary.textContent = parts.length ? parts.join(' · ') : 'Horario sin definir';
        }

        if (open && fields) {
            const syncOpen = () => {
                fields.hidden = !open.checked;
                updateSummary();
            };
            open.addEventListener('change', syncOpen);
            syncOpen();
        }

        if (shift2 && shift2Fields) {
            const syncShift = () => {
                shift2Fields.hidden = !shift2.checked;
                updateSummary();
            };
            shift2.addEventListener('change', syncShift);
            syncShift();
        }

        $$('input[type="time"]', day).forEach((input) => input.addEventListener('input', updateSummary));
    });

    /* -----------------------------------------------------
       Estado de carga al enviar formularios
       ----------------------------------------------------- */

    $$('form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) {
                return;
            }
            if (form.dataset.confirm && form.dataset.confirmed !== 'true') {
                return;
            }
            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }

            form.dataset.submitting = 'true';
            $$('button[type="submit"]', form).forEach((button) => {
                button.disabled = true;
                button.dataset.loading = 'true';
            });
        });
    });

    /* -----------------------------------------------------
       Aviso de cambios sin guardar en formularios largos
       ----------------------------------------------------- */

    const longForms = $$('.adm-form[method="POST"], form.adm-form');

    longForms.forEach((form) => {
        if (form.hasAttribute('data-confirm') || form.querySelector('[data-autosubmit]')) {
            return;
        }

        let dirty = false;
        let submitting = false;

        form.addEventListener('input', () => {
            dirty = true;
        });

        form.addEventListener('change', () => {
            dirty = true;
        });

        form.addEventListener('submit', () => {
            submitting = true;
        });

        window.addEventListener('beforeunload', (event) => {
            if (!dirty || submitting) {
                return;
            }

            event.preventDefault();
            event.returnValue = '';
        });
    });
})();
