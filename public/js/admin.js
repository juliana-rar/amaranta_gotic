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

    /* =========================================================
       Navegación Turbo Drive
       ---------------------------------------------------------
       Turbo re-evalúa este script en cada cambio de página, así
       que el estado que debe sobrevivir entre ejecuciones vive en
       `window`: los listeners de nivel documento/ventana se
       registran con onDoc()/onWin() y se limpian al arrancar cada
       página para que no se acumulen.
       ========================================================= */
    const shared = window.__amarantaAdmin || (window.__amarantaAdmin = {
        cleanups: [],
        hooked: false,
        runs: 0,
    });
    shared.runs += 1;

    const onDoc = (type, listener, options) => {
        document.addEventListener(type, listener, options);
        shared.cleanups.push(() => document.removeEventListener(type, listener, options));
    };

    const onWin = (type, listener, options) => {
        window.addEventListener(type, listener, options);
        shared.cleanups.push(() => window.removeEventListener(type, listener, options));
    };

    const teardown = () => {
        while (shared.cleanups.length > 0) {
            try {
                shared.cleanups.pop()();
            } catch (error) {
                /* Listener ya desaparecido con el DOM anterior. */
            }
        }
    };

    /* Deshace lo que dejó la página anterior antes de montar la nueva. */
    teardown();

    /* =========================================================
       Lista de reservas: filtros + paginación
       ---------------------------------------------------------
       El filtrado marca cada fila con `data-filtered` y la
       paginación decide qué filas de ese conjunto se muestran
       (`hidden`). Así la descarga CSV/Excel sigue incluyendo
       todas las reservas filtradas, no solo la página actual.
       ========================================================= */
    const reservationsTable = $('[data-reservations-table]') || $('.adm-reservations-table');
    const reservationsFilter = $('[data-reservations-filter]');
    if (reservationsTable) {
        const rows = $$('[data-reservations-row]', reservationsTable);
        const dateInput = reservationsFilter ? $('[data-reservations-date]', reservationsFilter) : null;
        const timeInput = reservationsFilter ? $('[data-reservations-time]', reservationsFilter) : null;
        const clientInput = reservationsFilter ? $('[data-reservations-client]', reservationsFilter) : null;
        const clearButton = reservationsFilter ? $('[data-reservations-clear]', reservationsFilter) : null;
        const emptyRow = $('[data-reservations-empty]', reservationsTable);

        const pager = $('[data-reservations-pager]');
        const pagerSummary = pager ? $('[data-reservations-summary]', pager) : null;
        const pagerPage = pager ? $('[data-reservations-page]', pager) : null;
        const pagerPrev = pager ? $('[data-reservations-prev]', pager) : null;
        const pagerNext = pager ? $('[data-reservations-next]', pager) : null;
        const perPageSelect = pager ? $('[data-reservations-per-page]', pager) : null;

        const perPageKey = 'amaranta.admin.reservations.perPage';
        const perPageOptions = ['0', '10', '25', '50', '100'];
        const readPerPage = () => {
            try {
                const stored = window.localStorage.getItem(perPageKey);
                if (stored && perPageOptions.includes(stored)) return Number(stored);
            } catch (error) { /* Almacenamiento no disponible. */ }
            return 10;
        };

        let perPage = readPerPage();
        let currentPage = 1;
        if (perPageSelect) perPageSelect.value = String(perPage);

        const applyPage = () => {
            const matching = rows.filter((row) => row.dataset.filtered !== 'true');
            const total = matching.length;
            const pageCount = perPage > 0 ? Math.max(1, Math.ceil(total / perPage)) : 1;
            currentPage = Math.min(Math.max(currentPage, 1), pageCount);
            const start = perPage > 0 ? (currentPage - 1) * perPage : 0;
            const end = perPage > 0 ? start + perPage : total;

            rows.forEach((row) => {
                if (row.dataset.filtered === 'true') row.hidden = true;
            });
            matching.forEach((row, index) => {
                row.hidden = index < start || index >= end;
            });

            if (emptyRow) emptyRow.hidden = total > 0;
            if (pager) pager.hidden = total === 0;
            if (pagerSummary) {
                pagerSummary.innerHTML = total === 0
                    ? 'Sin reservas que coincidan con los filtros.'
                    : `Mostrando <strong>${start + 1}–${Math.min(end, total)}</strong> de <strong>${total}</strong> reserva${total === 1 ? '' : 's'}`;
            }
            if (pagerPage) pagerPage.textContent = perPage > 0 ? `Página ${currentPage} de ${pageCount}` : 'Todas las páginas';
            if (pagerPrev) pagerPrev.disabled = currentPage <= 1;
            if (pagerNext) pagerNext.disabled = perPage === 0 || currentPage >= pageCount;
        };

        const scrollToTable = () => {
            const card = reservationsTable.closest('.adm-card');
            (card || reservationsTable).scrollIntoView({ behavior: 'smooth', block: 'start' });
        };

        const filterReservations = () => {
            const fromDate = dateInput?.value || '';
            const fromHour = (timeInput?.value || '').slice(0, 2);
            const clientQuery = norm(clientInput?.value || '');
            rows.forEach((row) => {
                const matchesDate = !fromDate || row.dataset.date >= fromDate;
                const matchesTime = !fromHour || (row.dataset.time || '').slice(0, 2) === fromHour;
                const matchesClient = !clientQuery || norm(row.dataset.client).includes(clientQuery);
                const matches = matchesDate && matchesTime && matchesClient;
                row.dataset.filtered = matches ? 'false' : 'true';
            });
            currentPage = 1;
            applyPage();
        };

        dateInput?.addEventListener('input', filterReservations);
        dateInput?.addEventListener('change', filterReservations);
        timeInput?.addEventListener('input', filterReservations);
        timeInput?.addEventListener('change', filterReservations);
        clientInput?.addEventListener('input', filterReservations);
        clearButton?.addEventListener('click', () => {
            if (dateInput) dateInput.value = '';
            if (timeInput) timeInput.value = '';
            if (clientInput) clientInput.value = '';
            dateInput?.dispatchEvent(new Event('change', { bubbles: true }));
            timeInput?.dispatchEvent(new Event('change', { bubbles: true }));
            filterReservations();
            clientInput?.focus();
        });

        pagerPrev?.addEventListener('click', () => {
            if (currentPage <= 1) return;
            currentPage -= 1;
            applyPage();
            scrollToTable();
        });
        pagerNext?.addEventListener('click', () => {
            currentPage += 1;
            applyPage();
            scrollToTable();
        });
        perPageSelect?.addEventListener('change', () => {
            perPage = Number(perPageSelect.value) || 0;
            try { window.localStorage.setItem(perPageKey, String(perPage)); } catch (error) { /* Sin almacenamiento. */ }
            currentPage = 1;
            applyPage();
            scrollToTable();
        });

        /* Un enlace (#agenda-… / #reserva-…) debe llevar a la página que
           contiene la fila antes de desplazarse hasta ella. */
        const revealHashTarget = () => {
            const hash = window.location.hash;
            if (!hash || (hash.indexOf('#agenda-') !== 0 && hash.indexOf('#reserva-') !== 0)) return;
            const target = document.getElementById(hash.slice(1));
            if (!target) return;
            const row = target.matches('[data-reservations-row]')
                ? target
                : target.closest('[data-reservations-row]');
            if (!row || row.dataset.filtered === 'true') return;
            if (perPage > 0 && !row.hidden) {
                const index = rows.filter((item) => item.dataset.filtered !== 'true').indexOf(row);
                const page = Math.floor(index / perPage) + 1;
                if (page > 0 && page !== currentPage) {
                    currentPage = page;
                    applyPage();
                }
            }
            if (row.hidden) return;
            window.requestAnimationFrame(() => target.scrollIntoView({ block: 'center' }));
        };
        onWin('hashchange', revealHashTarget);

        filterReservations();
        revealHashTarget();
    }

    /* -----------------------------------------------------
       Filtros de reservas: desplegables propios de fecha y hora
       ----------------------------------------------------- */
    const filterDropdowns = $$('[data-filter-dropdown]');
    const closeFilterDropdowns = (except) => {
        filterDropdowns.forEach((dropdown) => {
            if (dropdown === except) return;
            const menu = $('[data-filter-menu]', dropdown);
            const trigger = $('[data-dropdown-trigger]', dropdown);
            if (menu) menu.hidden = true;
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        });
    };

    filterDropdowns.forEach((dropdown) => {
        const trigger = $('[data-dropdown-trigger]', dropdown);
        const menu = $('[data-filter-menu]', dropdown);
        const valueInput = $('[data-dropdown-value]', dropdown);
        const currentLabel = $('[data-dropdown-current]', dropdown);
        if (!trigger || !menu || !valueInput) return;

        const kind = dropdown.dataset.dropdownKind;
        const defaultLabel = currentLabel ? currentLabel.textContent.trim() : '';

        const formatLabel = (value) => {
            if (!value) return defaultLabel;
            if (kind === 'time') return value;
            const [year, month, day] = value.split('-');
            return day && month && year ? `${day}/${month}/${year}` : defaultLabel;
        };
        const syncLabel = () => {
            if (currentLabel) currentLabel.textContent = formatLabel(valueInput.value);
        };
        valueInput.addEventListener('change', syncLabel);

        const close = () => {
            menu.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
        };

        const daysGrid = kind === 'date' ? $('[data-filter-days]', menu) : null;
        const monthLabel = kind === 'date' ? $('[data-filter-month]', menu) : null;
        let viewYear = null;
        let viewMonth = null;

        const renderMonth = () => {
            if (!daysGrid || !monthLabel) return;
            if (viewYear === null) {
                const parts = valueInput.value ? valueInput.value.split('-').map(Number) : null;
                const today = new Date();
                viewYear = parts && parts.length === 3 ? parts[0] : today.getFullYear();
                viewMonth = parts && parts.length === 3 ? parts[1] - 1 : today.getMonth();
            }

            const firstOfMonth = new Date(viewYear, viewMonth, 1);
            monthLabel.textContent = firstOfMonth.toLocaleDateString('es-ES', { month: 'long', year: 'numeric' });

            const offset = (firstOfMonth.getDay() + 6) % 7;
            const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
            const daysInPreviousMonth = new Date(viewYear, viewMonth, 0).getDate();
            const cells = [];
            for (let index = offset - 1; index >= 0; index -= 1) {
                cells.push({ day: daysInPreviousMonth - index, month: viewMonth - 1, outside: true });
            }
            for (let day = 1; day <= daysInMonth; day += 1) {
                cells.push({ day, month: viewMonth, outside: false });
            }
            while (cells.length < 35 || cells.length % 7 !== 0) {
                cells.push({ day: cells.length - (offset + daysInMonth) + 1, month: viewMonth + 1, outside: true });
            }

            daysGrid.textContent = '';
            cells.forEach((cell) => {
                const date = new Date(viewYear, cell.month, cell.day);
                const key = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'adm-filter-picker__day';
                button.textContent = String(cell.day);
                button.dataset.outside = cell.outside ? 'true' : 'false';
                button.setAttribute('aria-pressed', valueInput.value === key ? 'true' : 'false');
                button.setAttribute('aria-label', date.toLocaleDateString('es-ES', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }));
                button.addEventListener('click', () => {
                    if (cell.outside) {
                        viewYear = date.getFullYear();
                        viewMonth = date.getMonth();
                        renderMonth();
                        return;
                    }
                    valueInput.value = key;
                    valueInput.dispatchEvent(new Event('change', { bubbles: true }));
                    close();
                    trigger.focus();
                });
                daysGrid.append(button);
            });
        };

        const shiftMonth = (delta) => {
            if (viewYear === null) renderMonth();
            const next = new Date(viewYear, viewMonth + delta, 1);
            viewYear = next.getFullYear();
            viewMonth = next.getMonth();
            renderMonth();
        };

        $('[data-filter-prev]', menu)?.addEventListener('click', (event) => {
            event.stopPropagation();
            shiftMonth(-1);
        });
        $('[data-filter-next]', menu)?.addEventListener('click', (event) => {
            event.stopPropagation();
            shiftMonth(1);
        });
        $('[data-filter-reset]', menu)?.addEventListener('click', (event) => {
            event.stopPropagation();
            valueInput.value = '';
            valueInput.dispatchEvent(new Event('change', { bubbles: true }));
            close();
            trigger.focus();
        });

        $$('[data-filter-option]', menu).forEach((option) => {
            option.addEventListener('click', () => {
                valueInput.value = option.dataset.value || '';
                $$('[data-filter-option]', menu).forEach((item) => {
                    item.setAttribute('aria-selected', String(item === option));
                });
                valueInput.dispatchEvent(new Event('change', { bubbles: true }));
                close();
                trigger.focus();
            });
        });

        const open = () => {
            closeFilterDropdowns(dropdown);
            menu.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            if (kind === 'date') renderMonth();
            window.requestAnimationFrame(() => {
                const focusTarget = $('[aria-pressed="true"]', menu)
                    || $('[aria-selected="true"]', menu)
                    || $('.adm-filter-picker__day', menu)
                    || $('[data-filter-option]', menu);
                focusTarget?.focus();
            });
        };

        trigger.addEventListener('click', (event) => {
            event.stopPropagation();
            if (menu.hidden) open(); else close();
        });
        menu.addEventListener('click', (event) => event.stopPropagation());
        onDoc('click', close);
        onDoc('keydown', (event) => {
            if (event.key !== 'Escape' || menu.hidden) return;
            close();
            trigger.focus();
        });
    });

    /* -----------------------------------------------------
       Descarga de la lista de reservas filtrada (CSV / Excel)
       ----------------------------------------------------- */
    const exportDropdown = $('[data-export-dropdown]');
    if (exportDropdown) {
        const exportTrigger = $('[data-export-trigger]', exportDropdown);
        const exportMenu = $('[data-export-menu]', exportDropdown);
        const exportFeedback = $('[data-export-feedback]', exportDropdown);

        const closeExportMenu = () => {
            if (!exportMenu || !exportTrigger) return;
            exportMenu.hidden = true;
            exportTrigger.setAttribute('aria-expanded', 'false');
        };

        const cleanText = (value) => String(value || '').replace(/\s+/g, ' ').trim();

        const buildExportTable = () => {
            const table = $('[data-reservations-table]') || $('.adm-reservations-table');
            if (!table) return null;
            const headers = $$('thead th', table).map((th) => cleanText(th.textContent));
            const rows = $$('[data-reservations-row]', table)
                .filter((row) => row.dataset.filtered !== 'true')
                .map((row) => headers.map((header, index) => {
                    const cell = row.cells[index];
                    if (!cell) return '';
                    const textarea = $('textarea', cell);
                    if (textarea) return cleanText(textarea.value);
                    const current = $('[data-status-current]', cell);
                    if (current) return cleanText(current.textContent);
                    const parts = $$('strong, small, a, .adm-reservations-table__time, .adm-reservations-table__party, .adm-reservations-table__email, .adm-reservations-table__occasion, .adm-reservations-table__origin', cell);
                    const text = parts.length
                        ? parts.map((part) => cleanText(part.textContent)).filter(Boolean).join(' · ')
                        : cleanText(cell.textContent);
                    return text === '—' ? '' : text;
                }));
            return { headers, rows };
        };

        const escapeCsv = (value) => `"${String(value ?? '').replace(/"/g, '""')}"`;
        const escapeXml = (value) => String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&apos;');

        const downloadBlob = (blob, filename) => {
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.setTimeout(() => URL.revokeObjectURL(url), 1500);
        };

        const exportReservations = (format) => {
            closeExportMenu();
            const table = buildExportTable();
            if (!table || table.rows.length === 0) {
                if (exportFeedback) exportFeedback.textContent = 'No hay reservas que exportar.';
                showToast('danger', 'Nada que exportar', 'No hay reservas visibles con los filtros actuales.');
                return;
            }

            const now = new Date();
            const stamp = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
            try {
                if (format === 'xls') {
                    const sheetRows = [table.headers, ...table.rows]
                        .map((row) => `<Row>${row.map((cell) => `<Cell><Data ss:Type="String">${escapeXml(cell)}</Data></Cell>`).join('')}</Row>`)
                        .join('');
                    const workbook = `<?xml version="1.0" encoding="UTF-8"?>
<?mso-application progid="Excel.Sheet"?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"><Worksheet ss:Name="Reservas"><Table>${sheetRows}</Table></Worksheet></Workbook>`;
                    downloadBlob(new Blob([workbook], { type: 'application/vnd.ms-excel;charset=utf-8' }), `reservas-${stamp}.xls`);
                } else {
                    const csv = '\uFEFF' + [table.headers, ...table.rows]
                        .map((row) => row.map(escapeCsv).join(';'))
                        .join('\r\n');
                    downloadBlob(new Blob([csv], { type: 'text/csv;charset=utf-8' }), `reservas-${stamp}.csv`);
                }
                if (exportFeedback) exportFeedback.textContent = `Descargadas ${table.rows.length} reservas.`;
                showToast('success', 'Descarga iniciada', `${table.rows.length} reserva(s) exportadas en ${format === 'xls' ? 'Excel (.xls)' : 'CSV'}.`);
            } catch (error) {
                if (exportFeedback) exportFeedback.textContent = 'No se pudo generar la descarga.';
                showToast('danger', 'Error al exportar', 'No se pudo generar el archivo. Inténtalo de nuevo.');
            }
        };

        exportTrigger?.addEventListener('click', (event) => {
            event.stopPropagation();
            const isOpen = exportTrigger.getAttribute('aria-expanded') === 'true';
            closeExportMenu();
            if (!isOpen && exportMenu) {
                exportMenu.hidden = false;
                exportTrigger.setAttribute('aria-expanded', 'true');
                window.requestAnimationFrame(() => $('[data-export-format]', exportMenu)?.focus());
            }
        });
        exportMenu?.addEventListener('click', (event) => event.stopPropagation());
        $$('[data-export-format]', exportMenu || document).forEach((option) => {
            option.addEventListener('click', () => exportReservations(option.dataset.exportFormat));
        });
        onDoc('click', closeExportMenu);
        onDoc('keydown', (event) => {
            if (event.key !== 'Escape' || exportMenu?.hidden !== false) return;
            closeExportMenu();
            exportTrigger?.focus();
        });
    }

    $$('[data-reservation-status-form]').forEach((form) => {
        const select = $('[data-reservation-status-select]', form);
        const row = form.closest('.adm-reservations-table__row');
        const statusIndicator = $('[data-reservations-status]', form);
        const statusTrigger = $('[data-status-trigger]', form);
        const statusCurrent = $('[data-status-current]', form);
        const statusMenu = $('.adm-reservations-status__menu', form);
        const feedback = $('[data-reservation-status-feedback]', form);
        if (!select || !row || !statusIndicator) return;

        let savedStatus = select.value;
        const syncStatusMenu = (status) => {
            const option = $('option[value="' + status + '"]', select);
            if (statusCurrent && option) statusCurrent.textContent = option.textContent;
            $$('[data-status-option]', statusMenu || form).forEach((item) => {
                item.setAttribute('aria-selected', String(item.dataset.statusOption === status));
            });
        };

        statusTrigger?.addEventListener('click', () => {
            const isOpen = statusTrigger.getAttribute('aria-expanded') === 'true';
            statusTrigger.setAttribute('aria-expanded', String(!isOpen));
            if (statusMenu) statusMenu.hidden = isOpen;
        });
        $$('[data-status-option]', statusMenu || form).forEach((option) => {
            option.addEventListener('click', () => {
                select.value = option.dataset.statusOption;
                syncStatusMenu(select.value);
                if (statusMenu) statusMenu.hidden = true;
                statusTrigger?.setAttribute('aria-expanded', 'false');
                select.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
        onDoc('click', (event) => {
            if (statusMenu && !form.contains(event.target)) {
                statusMenu.hidden = true;
                statusTrigger?.setAttribute('aria-expanded', 'false');
            }
        });
        statusTrigger?.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && statusMenu) {
                statusMenu.hidden = true;
                statusTrigger.setAttribute('aria-expanded', 'false');
            }
        });

        select.addEventListener('change', async () => {
            const nextStatus = select.value;
            syncStatusMenu(nextStatus);
            const csrfToken = $('[name="_token"]', form)?.value || '';
            const payload = new URLSearchParams({ status: nextStatus, _token: csrfToken });
            select.disabled = true;
            if (statusTrigger) statusTrigger.disabled = true;
            row.dataset.saving = 'true';

            try {
                const response = await fetch(form.action, {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: payload
                });
                if (!response.ok) throw new Error('No se pudo guardar el estado.');

                const result = await response.json();
                savedStatus = result.status;
                select.value = savedStatus;
                row.dataset.status = savedStatus;
                statusIndicator.dataset.reservationsStatus = savedStatus;
                syncStatusMenu(savedStatus);
                if (feedback) feedback.textContent = 'Estado guardado.';
            } catch (error) {
                select.value = savedStatus;
                syncStatusMenu(savedStatus);
                if (feedback) feedback.textContent = 'No se pudo guardar el estado. Inténtalo de nuevo.';
            } finally {
                select.disabled = false;
                if (statusTrigger) statusTrigger.disabled = false;
                delete row.dataset.saving;
            }
        });
    });

    $$('[data-notes-form]').forEach((form) => {
        const input = $('[data-notes-input]', form);
        const feedback = $('[data-notes-feedback]', form);
        if (!input) return;

        let savedComments = input.value;
        let isSaving = false;
        const saveComments = async () => {
            if (isSaving || input.value === savedComments) return;

            const token = $('[name="_token"]', form)?.value || '';
            isSaving = true;
            form.dataset.saving = 'true';
            input.disabled = true;
            if (feedback) feedback.textContent = 'Guardando…';

            try {
                const response = await fetch(form.action, {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new URLSearchParams({ comments: input.value, _token: token })
                });
                if (!response.ok) throw new Error('No se pudieron guardar las observaciones.');
                const result = await response.json();
                savedComments = result.comments ?? '';
                input.value = savedComments;
                const rowLink = $('[data-reservation-comments]', form.closest('tr') || document);
                if (rowLink) rowLink.dataset.reservationComments = savedComments;
                if (feedback) feedback.textContent = 'Guardado';
            } catch (error) {
                if (feedback) feedback.textContent = 'Error al guardar';
            } finally {
                isSaving = false;
                input.disabled = false;
                delete form.dataset.saving;
                window.setTimeout(() => { if (feedback) feedback.textContent = ''; }, 2200);
            }
        };

        input.addEventListener('change', saveComments);
        input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && (event.metaKey || event.ctrlKey)) {
                event.preventDefault();
                saveComments();
            }
        });
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            saveComments();
        });
    });

    // Warm likely admin destinations in the browser cache once the user shows intent.
    const prefetchedAdminPages = new Set();
    $$('a[href^="/admin"]', document).forEach((link) => {
        const prefetch = () => {
            const url = new URL(link.href, window.location.href);
            if (url.origin !== window.location.origin || url.pathname === window.location.pathname || prefetchedAdminPages.has(url.href)) return;
            prefetchedAdminPages.add(url.href);
            const hint = document.createElement('link');
            hint.rel = 'prefetch';
            hint.href = url.href;
            document.head.append(hint);
        };
        link.addEventListener('pointerenter', prefetch, { once: true });
        link.addEventListener('focus', prefetch, { once: true });
    });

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

    onWin('resize', () => {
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

    onDoc('click', () => closePops());

    onDoc('keydown', (event) => {
        if (event.key === 'Escape') {
            const confirmationWasOpen = confirmModal && !confirmModal.hidden;
            closePops();
            closeConfirm();
            closeReservationModal();
            closeCreateReservation();
            closeClientModal();
            if (!confirmationWasOpen) closeDishModal();
            closeMobileSidebar();
        }
    });

    /* -----------------------------------------------------
       Confirmación de acciones destructivas
       ----------------------------------------------------- */

    /* Los selectores se limitan al modal: los formularios de la página también
       llevan data-confirm-title/label y, buscando en todo el documento, se
       seleccionaba el formulario y vaciarlo con textContent. */
    const confirmModal = $('[data-confirm-modal]');
    const confirmTitle = confirmModal && $('[data-confirm-title]', confirmModal);
    const confirmText = confirmModal && $('[data-confirm-text]', confirmModal);
    const confirmAccept = confirmModal && $('[data-confirm-accept]', confirmModal);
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
        document.body.style.overflow = dishModal && !dishModal.hidden ? 'hidden' : '';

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
    const reservationOriginRow = $('[data-reservation-origin-row]', reservationModal || document);
    const reservationOriginLabel = $('[data-reservation-origin-label]', reservationModal || document);
    let reservationModalReturnFocus = null;
    let reservationModalAnchorPosition = null;

    function setReservationEditMode(editing) {
        if (reservationDetails) reservationDetails.hidden = editing;
        if (reservationEditForm) reservationEditForm.hidden = !editing;
        if (reservationEditToggle) reservationEditToggle.hidden = editing;
        if (reservationDeleteForm) reservationDeleteForm.hidden = editing;
        if (reservationModalDialog) {
            if (editing) {
                /* El formulario de edición es más alto que la vista de detalle.
                   Si el ancla (el chip de la reserva) está baja en pantalla, el
                   espacio por debajo no basta y hay que hacer scroll para llegar
                   a "Guardar cambios"/"Cancelar". Se mide el contenido real y el
                   diálogo sube lo justo para que todo el modal entre de un
                   vistazo; solo se mueve cuando hace falta. */
                const anchorTop = Math.max(12, reservationModalAnchorPosition?.top ?? 12);
                /* Se mide con max-height liberado para conocer la altura real
                   del contenido (si no, scrollHeight devolvería la altura
                   visible actual y la cuenta saldría corta). */
                const previousMaxHeight = reservationModalDialog.style.maxHeight;
                reservationModalDialog.style.maxHeight = 'none';
                const needed = reservationModalDialog.offsetHeight;
                reservationModalDialog.style.maxHeight = previousMaxHeight;
                const top = Math.max(12, Math.min(anchorTop, window.innerHeight - needed - 12));
                reservationModalDialog.style.top = `${top}px`;
                reservationModalDialog.style.maxHeight = `calc(100vh - ${top + 12}px)`;
            } else {
                reservationModalDialog.style.maxHeight = '';
                if (reservationModalAnchorPosition) {
                    reservationModalDialog.style.top = `${reservationModalAnchorPosition.top}px`;
                }
            }
        }
        if (editing) {
            syncAllPickers();
        } else {
            closeAllPickers();
        }
    }

    function closeReservationModal() {
        if (!reservationModal || reservationModal.hidden) {
            return;
        }

        setReservationEditMode(false);
        closeModalStatusMenu();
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
                    origin_id: get('reservationOrigin'),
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
        if (reservationOriginRow && reservationOriginLabel) {
            const originLabel = get('reservationOriginLabel');
            reservationOriginRow.hidden = originLabel === '';
            reservationOriginLabel.textContent = originLabel;
        }
        if (reservationDeleteForm) reservationDeleteForm.action = get('reservationDeleteUrl');
        modalStatusLink = reservationLink;
        modalStatusUrl = get('reservationStatusUrl');
        modalSavedStatus = get('reservationStatus');
        applyModalStatus(modalSavedStatus);
        closeModalStatusMenu();
        if (modalStatusFeedback) modalStatusFeedback.textContent = '';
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

    /* -----------------------------------------------------
       Modal de reserva: cambiar el estado desde el statusline
       ----------------------------------------------------- */
    const modalStatusWrap = $('[data-modal-status]', reservationModal || document);
    const modalStatusTrigger = $('[data-modal-status-trigger]', reservationModal || document);
    const modalStatusMenu = $('[data-modal-status-menu]', reservationModal || document);
    const modalStatusFeedback = $('[data-modal-status-feedback]', reservationModal || document);
    const modalStatusLabels = {
        pendiente: ['Pendiente', 'warning'],
        confirmada: ['Confirmada', 'success'],
        cancelada: ['Cancelada', 'danger'],
        completada: ['Completada', 'info'],
    };
    let modalStatusUrl = '';
    let modalStatusLink = null;
    let modalSavedStatus = '';
    let modalStatusSaving = false;

    function closeModalStatusMenu() {
        if (!modalStatusMenu || !modalStatusTrigger) return;
        modalStatusMenu.hidden = true;
        modalStatusTrigger.setAttribute('aria-expanded', 'false');
    }

    function applyModalStatus(status) {
        const [label, tone] = modalStatusLabels[status] || ['Reserva', 'neutral'];
        const badge = $('[data-reservation-badge]', reservationModal || document);
        const badgeText = $('[data-reservation-status-label]', reservationModal || document);
        const statusDot = $('[data-reservation-status-dot]', reservationModal || document);
        if (badge) badge.dataset.tone = tone;
        if (badgeText) badgeText.textContent = label;
        if (statusDot) statusDot.dataset.status = status;
        $$('[data-modal-status-option]', modalStatusMenu || document).forEach((option) => {
            option.setAttribute('aria-selected', String(option.dataset.modalStatusOption === status));
        });
        if (reservationEditForm) {
            const field = $('[data-edit-field="status"]', reservationEditForm);
            if (field) {
                field.value = status;
                syncAllPickers();
            }
        }
        if (!modalStatusLink) return;

        modalStatusLink.dataset.reservationStatus = status;
        modalStatusLink.dataset.status = status;
        const rowId = (modalStatusLink.getAttribute('href') || '').replace(/^#/, '');
        const row = rowId ? document.getElementById(rowId) : null;
        if (!row) return;
        row.dataset.status = status;
        const select = $('[data-reservation-status-select]', row);
        const indicator = $('[data-reservations-status]', row);
        const current = $('[data-status-current]', row);
        if (select) {
            select.value = status;
            const option = $('option[value="' + status + '"]', select);
            if (current && option) current.textContent = option.textContent;
        }
        if (indicator) indicator.dataset.reservationsStatus = status;
        $$('[data-status-option]', row).forEach((item) => {
            item.setAttribute('aria-selected', String(item.dataset.statusOption === status));
        });
    }

    async function saveModalStatus(nextStatus) {
        closeModalStatusMenu();
        if (!modalStatusUrl || modalStatusSaving || nextStatus === modalSavedStatus) return;

        const token = $('[name="_token"]', reservationEditForm || reservationDeleteForm || document)?.value || '';
        modalStatusSaving = true;
        if (modalStatusTrigger) modalStatusTrigger.disabled = true;
        $$('[data-modal-status-option]', modalStatusMenu || document).forEach((option) => { option.disabled = true; });
        if (modalStatusFeedback) modalStatusFeedback.textContent = 'Guardando…';

        try {
            const response = await fetch(modalStatusUrl, {
                method: 'PATCH',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new URLSearchParams({ status: nextStatus, _token: token })
            });
            if (!response.ok) throw new Error('No se pudo guardar el estado.');
            const result = await response.json();
            modalSavedStatus = result.status || nextStatus;
            applyModalStatus(modalSavedStatus);
            if (modalStatusFeedback) modalStatusFeedback.textContent = 'Estado guardado.';
        } catch (error) {
            applyModalStatus(modalSavedStatus);
            if (modalStatusFeedback) modalStatusFeedback.textContent = 'No se pudo guardar el estado. Inténtalo de nuevo.';
        } finally {
            modalStatusSaving = false;
            if (modalStatusTrigger) modalStatusTrigger.disabled = false;
            $$('[data-modal-status-option]', modalStatusMenu || document).forEach((option) => { option.disabled = false; });
        }
    }

    modalStatusTrigger?.addEventListener('click', (event) => {
        event.stopPropagation();
        if (modalStatusSaving) return;
        const isOpen = modalStatusTrigger.getAttribute('aria-expanded') === 'true';
        closeModalStatusMenu();
        if (!isOpen && modalStatusMenu) {
            modalStatusMenu.hidden = false;
            modalStatusTrigger.setAttribute('aria-expanded', 'true');
            window.requestAnimationFrame(() => {
                const selected = $('[aria-selected="true"]', modalStatusMenu) || $('[data-modal-status-option]', modalStatusMenu);
                selected?.focus();
            });
        }
    });
    modalStatusMenu?.addEventListener('click', (event) => event.stopPropagation());
    $$('[data-modal-status-option]', modalStatusMenu || document).forEach((option) => {
        option.addEventListener('click', () => saveModalStatus(option.dataset.modalStatusOption));
    });
    modalStatusMenu?.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        closeModalStatusMenu();
        modalStatusTrigger?.focus();
    });
    modalStatusWrap?.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || modalStatusMenu?.hidden !== false) return;
        closeModalStatusMenu();
        modalStatusTrigger?.focus();
    });
    if (modalStatusWrap) {
        onDoc('click', (event) => {
            if (!modalStatusWrap.contains(event.target)) closeModalStatusMenu();
        });
    }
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
                .filter((element) => !element.closest('[hidden]') && !element.hasAttribute('data-picker-native') && element.getClientRects().length > 0);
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

    /* -----------------------------------------------------
       Selectores propios del formulario de edición de reserva:
       fecha, hora, estado y origen con el diseño de la página
       ----------------------------------------------------- */
    const pickerRoots = $$('[data-picker]');
    const pickerDateLabel = new Intl.DateTimeFormat('es-ES', { weekday: 'long', day: 'numeric', month: 'long' });
    const pickerMonthLabel = new Intl.DateTimeFormat('es-ES', { month: 'long', year: 'numeric' });
    const pickerWeekdayNames = ['L', 'M', 'X', 'J', 'V', 'S', 'D'];

    const pickerPad = (value) => String(value).padStart(2, '0');
    const pickerKeyOf = (date) => `${date.getFullYear()}-${pickerPad(date.getMonth() + 1)}-${pickerPad(date.getDate())}`;
    const pickerDateOf = (key) => {
        const [year, month, day] = String(key || '').split('-').map(Number);
        return year && month && day ? new Date(year, month - 1, day) : null;
    };
    const pickerCapitalize = (text) => text.charAt(0).toUpperCase() + text.slice(1);

    function pickerTimeOptions() {
        const times = [];
        for (let minutes = 7 * 60; minutes <= 23 * 60 + 45; minutes += 15) {
            times.push(`${pickerPad(Math.floor(minutes / 60))}:${pickerPad(minutes % 60)}`);
        }
        return times;
    }

    function pickerLabelText(root, value) {
        const kind = root.dataset.picker;
        if (kind === 'date') {
            const date = pickerDateOf(value);
            return date ? pickerCapitalize(pickerDateLabel.format(date)) : 'Sin fecha';
        }
        if (kind === 'time') return value || 'Sin hora';
        const native = $('[data-picker-native]', root);
        const option = native ? $$('option', native).find((item) => item.value === value) : null;
        return option ? option.textContent.trim() : 'Sin selección';
    }

    function syncPicker(root) {
        const native = $('[data-picker-native]', root);
        const label = $('[data-picker-label]', root);
        const panel = $('[data-picker-panel]', root);
        if (!native || !label) return;

        label.textContent = pickerLabelText(root, native.value);

        if (root.dataset.picker === 'date' && (!panel || panel.hidden)) {
            root.dataset.pickerView = (native.value || pickerKeyOf(new Date())).slice(0, 7);
        }
        if (root.dataset.picker === 'select') {
            $$('[data-picker-option]', root).forEach((option) => {
                option.setAttribute('aria-selected', String(option.dataset.pickerOption === native.value));
            });
        }
    }

    function syncAllPickers() {
        pickerRoots.forEach(syncPicker);
    }

    function closePicker(root) {
        const panel = $('[data-picker-panel]', root);
        const trigger = $('[data-picker-trigger]', root);
        if (panel) {
            panel.hidden = true;
            panel.classList.remove('is-up');
        }
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
    }

    function closeAllPickers() {
        pickerRoots.forEach(closePicker);
    }

    function renderPickerCalendar(root) {
        const native = $('[data-picker-native]', root);
        const daysHost = $('[data-picker-days]', root);
        const monthHost = $('[data-picker-month]', root);
        const weekdaysHost = $('[data-picker-weekdays]', root);
        if (!daysHost) return;

        const todayKey = pickerKeyOf(new Date());
        const [viewYear, viewMonth] = (root.dataset.pickerView || (native?.value || todayKey).slice(0, 7)).split('-').map(Number);

        if (monthHost) {
            monthHost.textContent = pickerCapitalize(pickerMonthLabel.format(new Date(viewYear, viewMonth - 1, 1)));
        }
        if (weekdaysHost && !weekdaysHost.childElementCount) {
            pickerWeekdayNames.forEach((name) => {
                const span = document.createElement('span');
                span.textContent = name;
                weekdaysHost.appendChild(span);
            });
        }

        const firstOfMonth = new Date(viewYear, viewMonth - 1, 1);
        const start = new Date(viewYear, viewMonth - 1, 1 - ((firstOfMonth.getDay() + 6) % 7));
        daysHost.textContent = '';
        for (let index = 0; index < 42; index += 1) {
            const day = new Date(start.getFullYear(), start.getMonth(), start.getDate() + index);
            const key = pickerKeyOf(day);
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'adm-picker__day';
            button.dataset.pickerDay = key;
            button.textContent = String(day.getDate());
            if (day.getMonth() + 1 !== viewMonth || day.getFullYear() !== viewYear) button.classList.add('is-out');
            if (key === todayKey) button.classList.add('is-today');
            if (key === native?.value) button.classList.add('is-selected');
            daysHost.appendChild(button);
        }
    }

    function renderPickerTimes(root) {
        const host = $('[data-picker-times]', root);
        const native = $('[data-picker-native]', root);
        if (!host) return;

        const current = native?.value || '';
        const times = pickerTimeOptions();
        if (current && !times.includes(current)) times.unshift(current);

        host.textContent = '';
        times.forEach((time) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'adm-cal__dropdown-option';
            button.setAttribute('role', 'option');
            button.dataset.pickerOption = time;
            button.setAttribute('aria-selected', String(time === current));
            button.textContent = time;
            host.appendChild(button);
        });
    }

    function shiftPickerMonth(root, delta) {
        const [year, month] = (root.dataset.pickerView || pickerKeyOf(new Date()).slice(0, 7)).split('-').map(Number);
        const next = new Date(year, month - 1 + delta, 1);
        root.dataset.pickerView = `${next.getFullYear()}-${pickerPad(next.getMonth() + 1)}`;
        renderPickerCalendar(root);
    }

    function positionPicker(root) {
        const panel = $('[data-picker-panel]', root);
        const dialog = root.closest('.adm-reservation-modal__dialog');
        if (!panel || !dialog) return;

        panel.classList.remove('is-up');
        const dialogRect = dialog.getBoundingClientRect();
        const panelRect = panel.getBoundingClientRect();
        const pickerRect = root.getBoundingClientRect();
        /* Si el panel se sale por abajo del diálogo (que tiene scroll propio),
           se abre hacia arriba mientras haya sitio. */
        if (panelRect.bottom > dialogRect.bottom - 8 && pickerRect.top - panelRect.height - 14 >= dialogRect.top) {
            panel.classList.add('is-up');
        }
    }

    function openPicker(root) {
        const panel = $('[data-picker-panel]', root);
        const trigger = $('[data-picker-trigger]', root);
        if (!panel || !trigger) return;

        const willOpen = panel.hidden;
        closeAllPickers();
        if (!willOpen) return;

        syncPicker(root);
        if (root.dataset.picker === 'date') renderPickerCalendar(root);
        if (root.dataset.picker === 'time') renderPickerTimes(root);

        panel.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');

        window.requestAnimationFrame(() => {
            positionPicker(root);
            if (root.dataset.picker === 'time') {
                const selected = $('[aria-selected="true"]', panel);
                const host = $('[data-picker-times]', root);
                if (selected && host) {
                    host.scrollTop = Math.max(0, selected.offsetTop - host.clientHeight / 2 + selected.offsetHeight / 2);
                }
            }
            const target = $('.is-selected', panel)
                || $('[aria-selected="true"]', panel)
                || $('.adm-picker__day:not(.is-out)', panel)
                || $('button', panel);
            if (target && target !== document.activeElement) target.focus({ preventScroll: true });
        });
    }

    function pickerFocusables(root) {
        const panel = $('[data-picker-panel]', root);
        if (!panel) return [];
        if (root.dataset.picker === 'date') return $$('[data-picker-day]', panel);
        return $$('button', panel);
    }

    function commitPickerValue(root, value) {
        const native = $('[data-picker-native]', root);
        const trigger = $('[data-picker-trigger]', root);
        if (!native) return;

        native.value = value;
        native.dispatchEvent(new Event('change', { bubbles: true }));
        syncPicker(root);
        closePicker(root);
        trigger?.focus({ preventScroll: true });
    }

    pickerRoots.forEach((root) => {
        const trigger = $('[data-picker-trigger]', root);
        const panel = $('[data-picker-panel]', root);
        if (!trigger || !panel) return;

        trigger.addEventListener('click', () => openPicker(root));
        trigger.addEventListener('keydown', (event) => {
            if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
            event.preventDefault();
            openPicker(root);
        });

        $('[data-picker-prev]', root)?.addEventListener('click', () => shiftPickerMonth(root, -1));
        $('[data-picker-next]', root)?.addEventListener('click', () => shiftPickerMonth(root, 1));

        panel.addEventListener('click', (event) => {
            const day = event.target.closest('[data-picker-day]');
            if (day) {
                commitPickerValue(root, day.dataset.pickerDay);
                return;
            }
            const option = event.target.closest('[data-picker-option]');
            if (option) commitPickerValue(root, option.dataset.pickerOption);
        });

        panel.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.stopPropagation();
                closePicker(root);
                trigger.focus({ preventScroll: true });
                return;
            }
            if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
            const buttons = pickerFocusables(root);
            const index = buttons.indexOf(document.activeElement);
            if (index === -1) return;
            event.preventDefault();
            const step = event.key === 'ArrowDown' ? 1 : -1;
            buttons[(index + step + buttons.length) % buttons.length]?.focus({ preventScroll: true });
        });
    });

    onDoc('click', (event) => {
        if (!event.target.closest('[data-picker]')) closeAllPickers();
    });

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
        const filterChips = $$('[data-row-filter-chip]', block);

        if (!table) {
            return;
        }

        const tbody = table.tBodies[0];
        if (!tbody) {
            return;
        }

        const rows = Array.from(tbody.rows).filter((row) => row.hasAttribute('data-row'));
        const chipKeys = [...new Set(filterChips.map((chip) => chip.dataset.filterKey))];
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

                chipKeys.forEach((key) => {
                    if (!matches) return;
                    const selectedChip = filterChips.find((chip) => chip.dataset.filterKey === key && chip.getAttribute('aria-pressed') === 'true');
                    const value = selectedChip ? selectedChip.dataset.filterValue || '' : '';
                    if (value) matches = norm(row.dataset[key]) === norm(value);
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
        filterChips.forEach((chip) => {
            chip.addEventListener('click', () => {
                filterChips.forEach((candidate) => {
                    if (candidate.dataset.filterKey !== chip.dataset.filterKey) return;
                    const active = candidate === chip;
                    candidate.classList.toggle('is-active', active);
                    candidate.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
                apply();
            });
        });
    }

    /* -----------------------------------------------------
       Crear reserva desde el calendario
       ----------------------------------------------------- */

    const createReservationModal = $('[data-create-reservation-modal]');
    const createReservationDialog = $('.adm-create-reservation__dialog', createReservationModal || document);
    const clientSearch = $('[data-client-search]', createReservationModal || document);
    const clientIdInput = $('[data-client-id]', createReservationModal || document);
    const clientHint = $('[data-client-hint]', createReservationModal || document);
    const clientPhoneInput = $('[data-client-phone]', createReservationModal || document);
    const clientEmailInput = $('[data-client-email]', createReservationModal || document);
    const clientPicker = $('[data-client-picker]', createReservationModal || document);
    const clientMenu = $('[data-client-menu]', createReservationModal || document);
    const clientEmpty = $('[data-client-empty]', createReservationModal || document);
    let createReservationReturnFocus = null;
    let suppressClientMenuOnFocus = false;

    if (clientSearch && clientIdInput && clientPicker && clientMenu) {
        const clientOptions = $$('[data-client-option]', clientMenu);
        let activeClientOption = -1;

        const normalizeClientSearch = (value) => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es');
        const closeClientMenu = () => {
            clientMenu.hidden = true;
            clientSearch.setAttribute('aria-expanded', 'false');
            clientSearch.removeAttribute('aria-activedescendant');
            activeClientOption = -1;
            clientOptions.forEach((option) => option.classList.remove('is-active'));
        };
        const openClientMenu = () => {
            clientMenu.hidden = false;
            clientSearch.setAttribute('aria-expanded', 'true');
        };
        const visibleClientOptions = () => clientOptions.filter((option) => !option.hidden);
        const activateClientOption = (index) => {
            const visible = visibleClientOptions();
            if (!visible.length) return;
            activeClientOption = (index + visible.length) % visible.length;
            visible.forEach((option, optionIndex) => {
                option.classList.toggle('is-active', optionIndex === activeClientOption);
            });
            const active = visible[activeClientOption];
            clientSearch.setAttribute('aria-activedescendant', active.id || (active.id = `adm-calendar-client-${active.dataset.clientId}`));
            active.scrollIntoView({ block: 'nearest' });
        };
        const filterClientOptions = () => {
            const query = normalizeClientSearch(clientSearch.value.trim());
            clientOptions.forEach((option) => {
                const searchText = normalizeClientSearch(`${option.dataset.clientName || ''} ${option.dataset.clientPhone || ''} ${option.dataset.clientEmail || ''}`);
                option.hidden = Boolean(query) && !searchText.includes(query);
            });
            if (clientEmpty) clientEmpty.hidden = visibleClientOptions().length > 0;
            activeClientOption = -1;
        };
        const selectClient = (option) => {
            clientIdInput.value = option.dataset.clientId || '';
            clientSearch.value = option.dataset.clientName || '';
            clientOptions.forEach((item) => item.setAttribute('aria-selected', item === option ? 'true' : 'false'));
            if (clientPhoneInput) clientPhoneInput.value = option.dataset.clientPhone || '';
            if (clientEmailInput) clientEmailInput.value = option.dataset.clientEmail || '';
            if (clientHint) clientHint.textContent = 'Cliente seleccionado. Sus datos de contacto se han completado.';
            closeClientMenu();
        };

        clientSearch.addEventListener('focus', () => {
            filterClientOptions();
            /* Al abrir el modal el foco aterriza en este campo: no por eso
               debe desplegarse la lista de clientes. Solo se abre cuando el
               usuario hace clic o escribe. */
            if (suppressClientMenuOnFocus) {
                suppressClientMenuOnFocus = false;
                return;
            }
            openClientMenu();
        });
        clientSearch.addEventListener('input', () => {
            clientIdInput.value = '';
            clientOptions.forEach((option) => option.setAttribute('aria-selected', 'false'));
            if (clientPhoneInput) clientPhoneInput.value = '';
            if (clientEmailInput) clientEmailInput.value = '';
            if (clientHint) clientHint.textContent = clientSearch.value.trim()
                ? 'Se creará una ficha nueva para este cliente al guardar la reserva.'
                : 'Selecciona un cliente para completar sus datos o escribe uno nuevo.';
            filterClientOptions();
            openClientMenu();
        });
        clientSearch.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                if (clientMenu.hidden) openClientMenu();
                activateClientOption(activeClientOption + 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                activateClientOption(activeClientOption < 0 ? visibleClientOptions().length - 1 : activeClientOption - 1);
            } else if (event.key === 'Enter' && !clientMenu.hidden && activeClientOption >= 0) {
                event.preventDefault();
                const active = visibleClientOptions()[activeClientOption];
                if (active) selectClient(active);
            } else if (event.key === 'Escape' && !clientMenu.hidden) {
                event.stopPropagation();
                closeClientMenu();
            }
        });
        clientOptions.forEach((option) => {
            option.addEventListener('click', () => selectClient(option));
            option.addEventListener('mousemove', () => {
                const index = visibleClientOptions().indexOf(option);
                if (index >= 0) activateClientOption(index);
            });
        });
        onDoc('click', (event) => {
            if (!clientPicker.contains(event.target)) closeClientMenu();
        });
    }

    function openCreateReservation() {
        if (!createReservationModal) return;
        createReservationReturnFocus = document.activeElement;
        createReservationModal.hidden = false;
        document.body.style.overflow = 'hidden';
        window.requestAnimationFrame(() => {
            const firstField = $('input[name="customer_name"]', createReservationDialog || document);
            if (firstField) {
                suppressClientMenuOnFocus = true;
                firstField.focus();
            }
            window.setTimeout(() => { suppressClientMenuOnFocus = false; }, 0);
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

    /* -----------------------------------------------------
       Ficha y edición de platos en modal
       ----------------------------------------------------- */

    const dishModal = $('[data-dish-modal]');
    const dishModalDialog = $('.adm-dish-modal__dialog', dishModal || document);
    const dishDetails = $('[data-dish-details]', dishModal || document);
    const dishEditForm = $('[data-dish-edit-form]', dishModal || document);
    const dishDeleteForm = $('[data-dish-delete-form]', dishModal || document);
    const dishModalTitle = $('[data-dish-title]', dishModal || document);
    const dishModalReturnFocus = { element: null };

    function setDishEditMode(editing) {
        if (dishDetails) dishDetails.hidden = editing;
        if (dishEditForm) dishEditForm.hidden = !editing;
        if (dishModalDialog) dishModalDialog.setAttribute('aria-labelledby', editing ? 'adm-dish-edit-title' : 'adm-dish-modal-title');
        const editHeading = $('[data-dish-edit-heading]', dishEditForm || document);
        if (editHeading && dishModalTitle) editHeading.textContent = `Editar ${dishModalTitle.textContent}`;
        if (editing) window.requestAnimationFrame(() => $('[data-dish-field="title"]', dishEditForm)?.focus());
        else window.requestAnimationFrame(() => $('[data-dish-edit]', dishModal)?.focus());
    }

    function closeDishModal() {
        if (!dishModal || dishModal.hidden) return;
        dishModal.hidden = true;
        document.body.style.overflow = '';
        const returnFocus = dishModalReturnFocus.element;
        if (returnFocus && returnFocus.isConnected) returnFocus.focus();
    }

    function openDishModal(button, editing = false) {
        if (!dishModal || !dishEditForm || !button) return;
        const row = button.closest('[data-dish-row]');
        if (!row) return;
        const id = row.dataset.dishId || '';
        const title = row.dataset.dishTitle || '';
        const category = row.dataset.dishCategory || '';
        const price = row.dataset.dishPrice || '';
        const order = row.dataset.dishOrder || '0';
        const description = row.dataset.dishDescription || '';
        const imageUrl = row.dataset.dishImage || '';
        const featured = row.dataset.dishHome === '1';
        const restoringValidation = editing
            && dishModal.dataset.autoOpenId === id
            && dishModal.dataset.hasEditErrors === 'true';

        if (dishModalTitle) dishModalTitle.textContent = title;
        const text = (selector, value, fallback = '') => {
            const element = $(selector, dishModal);
            if (element) element.textContent = value || fallback;
        };
        text('[data-dish-category]', category, 'Sin categoría');
        text('[data-dish-description]', description, 'Sin descripción disponible.');
        text('[data-dish-price]', price, '—');
        text('[data-dish-order]', order, '0');
        text('[data-dish-home]', featured ? 'Destacado' : 'No destacado');

        const imageWrap = $('[data-dish-image-wrap]', dishModal);
        const imageEmpty = $('[data-dish-image-empty]', dishModal);
        const image = $('[data-dish-image-preview]', dishModal);
        if (imageWrap && imageEmpty && image) {
            imageWrap.hidden = !imageUrl;
            imageEmpty.hidden = Boolean(imageUrl);
            if (imageUrl) image.src = imageUrl;
            else image.removeAttribute('src');
            image.alt = title ? `Fotografía de ${title}` : '';
        }

        const editId = $('[data-dish-edit-id]', dishEditForm);
        if (editId) editId.value = id;
        dishEditForm.action = `/admin/platos?edit=${encodeURIComponent(id)}`;
        if (!restoringValidation) {
            $$('[data-dish-field]', dishEditForm).forEach((field) => {
                const key = field.dataset.dishField;
                const value = {
                    title,
                    category,
                    price_text: price,
                    display_order: order,
                    description,
                    show_on_home: featured,
                }[key];
                if (field.type === 'checkbox') field.checked = Boolean(value);
                else field.value = value ?? '';
            });
            const fileInput = $('input[type="file"]', dishEditForm);
            if (fileInput) fileInput.value = '';
        }
        const preview = $('[data-preview-container]', dishEditForm);
        const previewImage = preview && $('[data-preview-image]', preview);
        if (preview && previewImage) {
            preview.hidden = !imageUrl;
            if (imageUrl) previewImage.src = imageUrl;
            else previewImage.removeAttribute('src');
        }

        if (dishDeleteForm) {
            dishDeleteForm.action = row.dataset.dishDeleteUrl || '';
            dishDeleteForm.dataset.confirm = `Se eliminará «${title}» de la carta. Esta acción no se puede deshacer.`;
        }
        dishModalReturnFocus.element = button;
        dishModal.hidden = false;
        document.body.style.overflow = 'hidden';
        setDishEditMode(editing);
        if (!editing) window.requestAnimationFrame(() => $('[data-dish-close]:not(.adm-dish-modal__backdrop)', dishModal)?.focus());
        dishModal.dataset.autoOpenId = '';
    }

    $$('[data-dish-open]').forEach((button) => button.addEventListener('click', () => openDishModal(button)));
    $$('[data-dish-close]').forEach((button) => button.addEventListener('click', closeDishModal));
    $('[data-dish-edit]', dishModal || document)?.addEventListener('click', () => setDishEditMode(true));
    $('[data-dish-edit-cancel]', dishModal || document)?.addEventListener('click', () => setDishEditMode(false));

    if (dishModalDialog) {
        dishModalDialog.addEventListener('keydown', (event) => {
            if (event.key !== 'Tab') return;
            const focusable = $$('button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), a[href]', dishModalDialog)
                .filter((element) => !element.closest('[hidden]') && !element.hasAttribute('data-picker-native') && element.getClientRects().length > 0);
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

    if (dishModal && dishModal.dataset.autoOpenId) {
        const row = $(`[data-dish-row][data-dish-id="${CSS.escape(dishModal.dataset.autoOpenId)}"]`);
        const trigger = row && $('[data-dish-open]', row);
        if (trigger) openDishModal(trigger, true);
    }

    const calendarDropdowns = $$('[data-calendar-dropdown]');

    function closeCalendarDropdowns(except) {
        calendarDropdowns.forEach((dropdown) => {
            if (dropdown === except) return;
            const trigger = $('[data-dropdown-trigger]', dropdown);
            const menu = $('[data-dropdown-menu]', dropdown);
            if (menu) menu.hidden = true;
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        });
    }

    calendarDropdowns.forEach((dropdown) => {
        const trigger = $('[data-dropdown-trigger]', dropdown);
        const menu = $('[data-dropdown-menu]', dropdown);
        const valueInput = $('[data-dropdown-value]', dropdown);
        const currentLabel = $('[data-dropdown-current]', dropdown);
        if (!trigger || !menu || !valueInput) return;

        trigger.addEventListener('click', (event) => {
            event.stopPropagation();
            const shouldOpen = menu.hidden;
            closeCalendarDropdowns(dropdown);
            menu.hidden = !shouldOpen;
            trigger.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
            if (shouldOpen) {
                const selected = $('[aria-selected="true"]', menu) || $('[data-calendar-dropdown-option]', menu);
                if (selected) window.requestAnimationFrame(() => selected.focus());
            }
        });

        menu.addEventListener('click', (event) => {
            event.stopPropagation();
            const option = event.target.closest('[data-calendar-dropdown-option]');
            if (!option) return;

            valueInput.value = option.dataset.value || '';
            if (currentLabel) currentLabel.textContent = option.dataset.label || option.textContent.trim();
            menu.querySelectorAll('[data-calendar-dropdown-option]').forEach((item) => {
                item.setAttribute('aria-selected', item === option ? 'true' : 'false');
            });

            if (dropdown.dataset.dropdownKind === 'status') {
                dropdown.dataset.status = valueInput.value;
            }

            menu.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
            trigger.focus();
            if (valueInput.form) valueInput.form.requestSubmit();
        });
    });

    onDoc('click', () => closeCalendarDropdowns());
    onDoc('keydown', (event) => {
        if (event.key === 'Escape') {
            const openDropdown = calendarDropdowns.find((dropdown) => {
                const menu = $('[data-dropdown-menu]', dropdown);
                return menu && !menu.hidden;
            });
            closeCalendarDropdowns();
            if (openDropdown) $('[data-dropdown-trigger]', openDropdown)?.focus();
        }
    });

    /* -----------------------------------------------------
       Ficha detallada de cliente
       ----------------------------------------------------- */

    const clientModal = $('[data-client-modal]');
    const clientModalDialog = $('.adm-client-modal__dialog', clientModal || document);
    const clientHistoryList = $('[data-client-reservations-list]', clientModal || document);
    const clientDetailContent = $('[data-client-detail-content]', clientModal || document);
    const clientLoading = $('[data-client-loading]', clientModal || document);
    const clientError = $('[data-client-error]', clientModal || document);
    const clientNotesForm = $('[data-client-notes-form]', clientModal || document);
    const clientNotes = $('[data-client-notes]', clientModal || document);
    const clientNotesState = $('[data-client-notes-state]', clientModal || document);
    let clientDetailController = null;
    let clientNotesController = null;
    let clientDetailRequest = 0;
    let clientModalReturnFocus = null;

    function closeClientModal() {
        if (!clientModal || clientModal.hidden) return;
        if (clientDetailController) clientDetailController.abort();
        if (clientNotesController) clientNotesController.abort();
        clientDetailRequest += 1;
        clientModal.hidden = true;
        document.body.style.overflow = '';
        if (clientModalReturnFocus && typeof clientModalReturnFocus.focus === 'function') {
            clientModalReturnFocus.focus();
        }
    }

    const formatClientDate = (value) => {
        if (!value) return '—';
        const date = new Date(`${value}T12:00:00`);
        return new Intl.DateTimeFormat('es-ES', { day: '2-digit', month: 'long', year: 'numeric' }).format(date);
    };

    function renderClientReservations(reservations) {
        if (!clientHistoryList) return;
        clientHistoryList.replaceChildren();
        const labels = {
            pendiente: ['Pendiente', 'warning'],
            confirmada: ['Confirmada', 'success'],
            cancelada: ['Cancelada', 'danger'],
            completada: ['Completada', 'info'],
        };
        const occasionLabels = {
            cumpleanos: 'Cumpleaños',
            aniversario: 'Aniversario',
            cena_empresa: 'Cena de empresa',
            celebracion: 'Celebración',
            comunion: 'Comunión / bautizo',
            otro: 'Otro evento',
        };

        reservations.forEach((reservation) => {
            const item = document.createElement('li');
            item.className = 'adm-client-modal__reservation';
            const primary = document.createElement('div');
            primary.className = 'adm-client-modal__reservation-main';
            const dateTime = document.createElement('strong');
            dateTime.textContent = `${formatClientDate(reservation.date)} · ${reservation.time}`;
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

            const extras = [];
            if (Number(reservation.children_count) > 0) extras.push(`Niños: ${reservation.children_count}`);
            if (Number(reservation.high_chair_count) > 0) extras.push(`Tronas: ${reservation.high_chair_count}`);
            if (reservation.occasion) extras.push(`Ocasión: ${occasionLabels[reservation.occasion] || reservation.occasion}`);
            if (reservation.origin) extras.push(`Origen: ${reservation.origin}`);
            if (extras.length > 0) {
                const extraLine = document.createElement('small');
                extraLine.textContent = extras.join(' · ');
                item.append(extraLine);
            }
            if (reservation.comments) {
                const comments = document.createElement('small');
                comments.textContent = `Nota de reserva: ${reservation.comments}`;
                item.append(comments);
            }
            clientHistoryList.append(item);
        });
    }

    // El historial solo muestra scroll cuando hay más de 5 reservas.
    function limitClientHistory() {
        if (!clientHistoryList) return;
        clientHistoryList.style.maxHeight = '';
        const items = clientHistoryList.children;
        if (items.length <= 5) return;
        const fifth = items[4];
        clientHistoryList.style.maxHeight = `${Math.ceil(fifth.offsetTop + fifth.offsetHeight)}px`;
    }

    function fillClientDetail(data, button) {
        const setText = (selector, value) => {
            const element = $(selector, clientModal);
            if (element) element.textContent = value ?? '';
        };
        const { client, stats, reservations } = data;
        const name = client.name || button.dataset.clientName || '';
        const phone = client.phone || '';
        setText('[data-client-title]', name);
        setText('[data-client-total]', stats.total);
        setText('[data-client-past]', stats.past);
        setText('[data-client-upcoming]', stats.upcoming);
        setText('[data-client-guests]', stats.guests);
        setText('[data-client-cancelled]', stats.cancelled);
        setText('[data-client-children]', stats.children);
        setText('[data-client-high-chairs]', stats.high_chairs);
        setText('[data-client-pending]', stats.statuses.pendiente);
        setText('[data-client-confirmed]', stats.statuses.confirmada);
        setText('[data-client-completed]', stats.statuses.completada);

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
        const emailLink = $('[data-client-email]', clientModal);
        if (emailLink) {
            emailLink.hidden = !client.email;
            emailLink.textContent = client.email || '';
            emailLink.href = client.email ? `mailto:${client.email}` : '';
        }
        setText('[data-client-first]', formatClientDate(stats.first_date));
        setText('[data-client-last]', formatClientDate(stats.last_date));

        // Canal por el que suele reservar este cliente.
        const originPill = $('[data-client-origin-pill]', clientModal);
        if (originPill) {
            const origin = data.origin || null;
            setText('[data-client-origin]', origin ? origin.name : 'Sin datos');
            originPill.classList.toggle('is-empty', !origin);
            originPill.style.setProperty('--origin-color', origin ? (origin.color || '#64748b') : 'transparent');
            originPill.title = origin
                ? `Reservó ${origin.total} de ${stats.total} veces por este canal (${origin.share}%)`
                : 'Este cliente todavía no tiene reservas con origen registrado.';
            const originDot = $('[data-client-origin-dot]', originPill);
            if (originDot) originDot.hidden = !origin;
        }

        setText('[data-client-history-count]', `${reservations.length} reserva${reservations.length === 1 ? '' : 's'}`);
        renderClientReservations(reservations);
        if (clientNotes) clientNotes.value = client.notes || '';
        if (clientNotesState) clientNotesState.textContent = 'Las notas solo las ve el equipo.';
        if (clientNotesForm) clientNotesForm.action = button.dataset.clientNotesUrl || '';
    }

    async function loadClientDetail(button, requestId) {
        if (!button.dataset.clientDetailUrl) return;
        clientDetailController = new AbortController();
        try {
            const response = await fetch(button.dataset.clientDetailUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: clientDetailController.signal,
            });
            if (!response.ok) throw new Error('No se pudo cargar el historial del cliente.');
            const data = await response.json();
            if (requestId !== clientDetailRequest || !clientModal) return;
            fillClientDetail(data, button);
            if (clientLoading) clientLoading.hidden = true;
            if (clientDetailContent) clientDetailContent.hidden = false;
            limitClientHistory();
        } catch (error) {
            if (error.name === 'AbortError' || requestId !== clientDetailRequest) return;
            if (clientLoading) clientLoading.hidden = true;
            if (clientError) {
                clientError.textContent = error.message || 'No se pudo cargar la ficha. Inténtalo de nuevo.';
                clientError.hidden = false;
            }
        }
    }

    function openClientModal(button) {
        if (!clientModal) return;
        if (clientDetailController) clientDetailController.abort();
        if (clientNotesController) clientNotesController.abort();
        const requestId = ++clientDetailRequest;
        clientModalReturnFocus = document.activeElement;
        clientModal.hidden = false;
        document.body.style.overflow = 'hidden';
        if (clientLoading) clientLoading.hidden = false;
        if (clientError) clientError.hidden = true;
        if (clientDetailContent) clientDetailContent.hidden = true;

        const previewName = button.dataset.clientName || '';
        const title = $('[data-client-title]', clientModal);
        if (title) title.textContent = previewName;
        const avatar = $('[data-client-avatar]', clientModal);
        if (avatar) avatar.textContent = previewName.split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part.slice(0, 1)).join('').toUpperCase();
        const phoneLink = $('[data-client-phone]', clientModal);
        const phone = button.dataset.clientPhone || '';
        if (phoneLink) {
            phoneLink.hidden = phone === '';
            phoneLink.textContent = phone;
            phoneLink.href = `tel:${phone.replace(/[^+\d]/g, '')}`;
        }
        const emailLink = $('[data-client-email]', clientModal);
        if (emailLink) {
            emailLink.hidden = true;
            emailLink.textContent = '';
            emailLink.removeAttribute('href');
        }

        loadClientDetail(button, requestId);
        window.requestAnimationFrame(() => {
            const close = $('[data-client-modal-close]:not(.adm-client-modal__backdrop)', clientModal);
            if (close) close.focus();
        });
    }

    $$('[data-client-open]').forEach((button) => {
        button.addEventListener('click', () => openClientModal(button));
    });
    // Toda la fila del cliente también abre la ficha (el nombre ya tiene su propio listener).
    $$('tr[data-row]').forEach((row) => {
        const trigger = $('[data-client-open]', row);
        if (!trigger) return;
        row.addEventListener('click', (event) => {
            if (event.target.closest('a[href], button, input, select, textarea')) return;
            trigger.focus({ preventScroll: true });
            openClientModal(trigger);
        });
    });
    $$('[data-client-modal-close]').forEach((element) => element.addEventListener('click', closeClientModal));
    if (clientNotesForm) {
        clientNotesForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!clientNotesForm.getAttribute('action')) return;
            if (clientNotesController) clientNotesController.abort();
            clientNotesController = new AbortController();
            const button = $('[data-client-notes-save]', clientNotesForm);
            const token = $('[name="_token"]', clientNotesForm)?.value || '';
            if (button) button.disabled = true;
            if (clientNotesState) clientNotesState.textContent = 'Guardando…';
            try {
                const response = await fetch(clientNotesForm.action, {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    signal: clientNotesController.signal,
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ notes: clientNotes ? clientNotes.value : '' }),
                });
                if (!response.ok) throw new Error('No se pudieron guardar las notas.');
                if (clientNotesState) clientNotesState.textContent = 'Notas guardadas';
            } catch (error) {
                if (error.name !== 'AbortError' && clientNotesState) clientNotesState.textContent = error.message || 'Error al guardar.';
            } finally {
                if (button) button.disabled = false;
            }
        });
    }
    if (clientModalDialog) {
        clientModalDialog.addEventListener('keydown', (event) => {
            if (event.key === 'Tab') {
                const focusable = $$('button:not([disabled]), a[href], textarea:not([disabled])', clientModalDialog)
                    .filter((element) => !element.closest('[hidden]') && !element.hasAttribute('data-picker-native') && element.getClientRects().length > 0);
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
        const warnBeforeLeaving = (event) => {
            if (!dirty || submitting) return;
            event.preventDefault();
            event.returnValue = '';
        };
        const markDirty = () => {
            if (dirty) return;
            dirty = true;
            form.dataset.dirty = 'true';
            onWin('beforeunload', warnBeforeLeaving);
        };

        form.addEventListener('input', markDirty);
        form.addEventListener('change', markDirty);

        if (dirty) {
            /* Restaurado desde la caché de Turbo con cambios pendientes. */
            onWin('beforeunload', warnBeforeLeaving);
        }

        form.addEventListener('submit', () => {
            submitting = true;
            dirty = false;
            delete form.dataset.dirty;
            window.removeEventListener('beforeunload', warnBeforeLeaving);
        });
    });

    /* Turbo Drive navega sin recargar, por lo que beforeunload no
       llega a dispararse: aquí se respeta el mismo aviso al salir. */
    onDoc('turbo:before-visit', (event) => {
        const dirtyForm = $$('form[data-dirty="true"]').find((form) => form.dataset.submitting !== 'true');
        if (!dirtyForm) return;
        if (!window.confirm('Hay cambios sin guardar. ¿Quieres salir de la página?')) {
            event.preventDefault();
        }
    });

    /* Turbo reemplaza el <body> completo: los envíos con archivos
       se dejan fuera para que sigan subiendo con recarga normal. */
    $$('form').forEach((form) => {
        if ((form.getAttribute('enctype') || '').toLowerCase().includes('multipart')) {
            form.setAttribute('data-turbo', 'false');
        }
    });

    /* Al guardar la página en caché (botón atrás) no queremos
       arrastrar botones bloqueados por un envío en curso. */
    onDoc('turbo:before-cache', () => {
        $$('form[data-submitting="true"]').forEach((form) => {
            delete form.dataset.submitting;
        });
        $$('button[data-loading]').forEach((button) => {
            button.disabled = false;
            delete button.dataset.loading;
        });
    });

    /* =========================================================
       Notificaciones: campana de reservas nuevas (calendario)
       ========================================================= */
    const notifRoot = $('[data-notif]');
    if (notifRoot) {
        const notifToggle = $('[data-notif-toggle]', notifRoot);
        const notifPanel = $('[data-notif-panel]', notifRoot);
        const notifBadge = $('[data-notif-badge]', notifRoot);
        const notifLabel = $('[data-notif-label]', notifRoot);
        const notifReadAll = $('[data-notif-read]', notifRoot);
        const notifList = $('[data-notif-list]', notifRoot);
        const notifEmpty = $('[data-notif-empty]', notifRoot);
        const notifToken = $('[name="_token"]', document)?.value || '';

        const setNotifCount = (count) => {
            if (notifBadge) {
                notifBadge.textContent = count > 99 ? '99+' : String(count);
                notifBadge.hidden = count === 0;
            }
            if (notifLabel) notifLabel.textContent = count > 0 ? `${count} reserva(s) nueva(s)` : 'Sin novedades';
            notifRoot.classList.toggle('has-new', count > 0);
            if (notifReadAll) notifReadAll.hidden = count === 0;
            if (notifEmpty) notifEmpty.hidden = count > 0;
        };

        const openNotifPanel = (open) => {
            if (!notifPanel) return;
            notifPanel.hidden = !open;
            notifToggle?.setAttribute('aria-expanded', open ? 'true' : 'false');
        };

        notifToggle?.addEventListener('click', (event) => {
            event.stopPropagation();
            openNotifPanel(Boolean(notifPanel?.hidden));
        });

        onDoc('click', (event) => {
            if (notifPanel && !notifPanel.hidden && !notifRoot.contains(event.target)) openNotifPanel(false);
        });

        onDoc('keydown', (event) => {
            if (event.key === 'Escape' && notifPanel && !notifPanel.hidden) {
                openNotifPanel(false);
                notifToggle?.focus();
            }
        });

        notifReadAll?.addEventListener('click', async () => {
            notifReadAll.disabled = true;
            try {
                const response = await fetch(notifReadAll.dataset.url, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': notifToken },
                });
                if (!response.ok) throw new Error('bad-status');
                $$('[data-notif-item]', notifList).forEach((item) => item.closest('li')?.remove());
                setNotifCount(0);
                showToast('success', 'Notificaciones', 'Todas las reservas nuevas están marcadas como vistas.');
            } catch {
                showToast('danger', 'No se pudo marcar', 'Inténtalo de nuevo en unos segundos.');
            } finally {
                notifReadAll.disabled = false;
            }
        });

        notifList?.addEventListener('click', async (event) => {
            const item = event.target.closest('[data-notif-item]');
            if (!item) return;
            event.preventDefault();
            const href = item.getAttribute('href');
            try {
                await fetch(item.dataset.seenUrl, {
                    method: 'PATCH',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': notifToken },
                });
            } catch {
                // Se navega aunque falle el marcado como vista.
            }
            if (window.Turbo && window.Turbo.config.drive.enabled) {
                window.Turbo.visit(href);
            } else {
                window.location.href = href;
            }
        });
    }

    /* =========================================================
       Turbo Drive · arranque y despedida
       ========================================================= */
    if (!shared.hooked) {
        shared.hooked = true;

        /* Tras cada navegación, Turbo re-evalúa este script (si la
           página nueva lo incluye) y éste deja limpios los
           listeners de la página anterior. Cuando salimos del panel
           no se vuelve a ejecutar, así que aquí se sueltan y se
           devuelve el control de la navegación al navegador: las
           páginas públicas no están preparadas para Turbo. */
        document.addEventListener('turbo:load', () => {
            if (document.body && document.body.hasAttribute('data-admin-app')) {
                return;
            }
            teardown();
            if (window.Turbo && window.Turbo.config) {
                window.Turbo.config.drive.enabled = false;
            }
            /* Turbo no retira del <head> los estilos y scripts que la página
               nueva no trae: aquí se limpian para que el panel no pinte las
               páginas públicas. */
            document.querySelectorAll('link[href^="/css/admin.css"], script[src^="/vendor/turbo.min.js"]')
                .forEach((element) => element.remove());
        });
    }

    /* Marca de que el panel ya está operativo en este <body>
       (la usan las mediciones de scripts/benchmark-nav.mjs). */
    if (document.body) document.body.__adminJsReady = true;
})();
