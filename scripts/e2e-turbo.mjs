/**
 * Verificación end-to-end de la navegación Turbo Drive del panel.
 *
 *   node scripts/e2e-turbo.mjs
 *
 * Requiere el servidor local en http://127.0.0.1:8000 y un Chrome/Edge
 * instalado (se usa el del sistema, sin descargar navegadores).
 */
import { chromium } from 'playwright-core';

const BASE = process.env.BASE_URL || 'http://127.0.0.1:8000';
const EXECUTABLE =
    process.env.CHROME_PATH ||
    'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

let failures = 0;
const ok = (condition, label, extra = '') => {
    console.log(`${condition ? '  PASS' : '  FAIL'}  ${label}${extra ? `  (${extra})` : ''}`);
    if (!condition) failures += 1;
};

const browser = await chromium.launch({ executablePath: EXECUTABLE, headless: true });
const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
const errors = [];
page.on('pageerror', (error) => errors.push(`pageerror: ${error.message}`));
page.on('console', (message) => {
    if (message.type() === 'error') errors.push(`console: ${message.text()}`);
});

const settle = (ms = 600) => page.waitForTimeout(ms);

try {
    console.log('\n1. Login');
    await page.goto(`${BASE}/login`, { waitUntil: 'domcontentloaded' });
    await page.fill('input[name="username"]', 'admin');
    await page.fill('input[name="password"]', 'admin1234');
    await Promise.all([
        page.waitForURL((url) => url.pathname.startsWith('/admin'), { timeout: 30000 }),
        page.click('button[type="submit"]'),
    ]);
    await settle();
    ok(await page.evaluate(() => Boolean(window.Turbo)), 'Turbo cargado en el panel');
    ok(
        await page.evaluate(() => window.Turbo?.config?.drive?.enabled === true),
        'Turbo Drive activo'
    );
    ok(
        await page.evaluate(() => Boolean(document.querySelector('meta[name="csrf-token"]'))),
        'Meta csrf-token presente'
    );

    // Marcador de ventana: si tras navegar sigue vivo, no hubo recarga completa.
    await page.evaluate(() => {
        window.__e2e = 'vivo';
    });

    console.log('\n2. Navegación entre pantallas');
    await page.click('a[href="/admin/calendario"]');
    await page.waitForURL('**/admin/calendario', { timeout: 30000 });
    await settle();
    ok(
        await page.evaluate(() => window.__e2e === 'vivo'),
        'Calendario: se llega sin recarga completa'
    );
    ok((await page.title()).includes('Calendario'), 'Calendario: título actualizado', await page.title());
    ok(
        await page.evaluate(() => Boolean(document.querySelector('.adm-cal__scroll'))),
        'Calendario: contenido renderizado'
    );

    console.log('\n3. El JavaScript del panel se re-inicializa');
    const sidebarBefore = await page.evaluate(() => document.body.dataset.sidebar || 'expanded');
    await page.click('[data-sidebar-collapse]');
    await settle(300);
    const sidebarAfter = await page.evaluate(() => document.body.dataset.sidebar || 'expanded');
    ok(sidebarBefore !== sidebarAfter, 'Sidebar: el botón sigue funcionando', `${sidebarBefore} → ${sidebarAfter}`);
    await page.click('[data-sidebar-collapse]');
    await settle(300);

    console.log('\n4. Formulario GET (filtros del calendario)');
    const urlBefore = page.url();
    await page.evaluate(() => document.querySelector('.adm-cal__filter-form').requestSubmit());
    await page.waitForURL((url) => url.href !== urlBefore, { timeout: 30000 });
    await settle();
    ok(
        await page.evaluate(() => window.__e2e === 'vivo'),
        'Filtro: el envío del formulario no recarga la ventana'
    );
    ok(page.url() !== urlBefore, 'Filtro: la URL cambia', page.url().replace(BASE, ''));

    console.log('\n5. Otras pantallas y botón atrás');
    await page.click('a[href="/admin/clientes"]');
    await page.waitForURL('**/admin/clientes', { timeout: 30000 });
    await settle();
    ok(
        await page.evaluate(() => window.__e2e === 'vivo'),
        'Clientes: sin recarga completa'
    );
    ok((await page.title()).includes('Clientes'), 'Clientes: título actualizado', await page.title());

    await page.goBack();
    await settle(900);
    ok(
        await page.evaluate(() => window.__e2e === 'vivo'),
        'Atrás: vuelve a la vista anterior sin recargar'
    );
    ok(
        await page.evaluate(() => Boolean(document.querySelector('.adm-cal__scroll'))),
        'Atrás: el calendario vuelve a estar operativo'
    );
    ok(
        await page.evaluate(() => window.__amarantaAdmin.cleanups.length <= 40),
        'Los listeners no se acumulan entre navegaciones',
        `${await page.evaluate(() => window.__amarantaAdmin.cleanups.length)} registrados`
    );

    console.log('\n6. Formularios con archivos (se quedan fuera de Turbo)');
    await page.click('a[href="/admin/platos"]');
    await page.waitForURL('**/admin/platos', { timeout: 30000 });
    await settle();
    ok(
        await page.evaluate(() => {
            const form = document.querySelector('form[enctype="multipart/form-data"]');
            return Boolean(form) && form.getAttribute('data-turbo') === 'false';
        }),
        'Formulario con archivos: data-turbo="false"'
    );
    ok(
        await page.evaluate(() => {
            const form = document.querySelector('form.adm-card__body:not([enctype])');
            return !form || !form.hasAttribute('data-turbo');
        }),
        'Formulario normal: Turbo sigue activo'
    );

    console.log('\n7. Formulario POST (guardar perfil sin cambios)');
    await page.goto(`${BASE}/admin/perfil`, { waitUntil: 'domcontentloaded' });
    await settle(700);
    await page.evaluate(() => {
        window.__e2e = 'vivo';
    });
    await page.evaluate(() => document.querySelector('form[action="/admin/perfil"]').requestSubmit());
    await page.waitForSelector('[data-toast]', { timeout: 30000 });
    await settle(400);
    ok(
        await page.evaluate(() => window.__e2e === 'vivo'),
        'POST: se guarda sin recarga completa'
    );
    ok(
        (await page.title()).includes('perfil'),
        'POST: se vuelve a la página con el aviso',
        await page.title()
    );

    console.log('\n8. Cierre de sesión (debe ser una recarga normal)');
    await page.evaluate(() => document.querySelector('form[action="/logout"]').requestSubmit());
    await page.waitForURL((url) => !url.pathname.startsWith('/admin'), { timeout: 30000 });
    await settle(900);
    ok(
        await page.evaluate(() => window.__e2e === undefined),
        'Logout: documento nuevo (sin estado del panel)'
    );
    ok(
        await page.evaluate(() => window.Turbo === undefined),
        'Logout: Turbo fuera del documento'
    );
    ok(
        await page.evaluate(() => !document.querySelector('link[href*="/css/admin.css"]')),
        'Logout: estilos del panel retirados'
    );
    ok((await page.title()).length > 0, 'Logout: la web pública carga', await page.title());
} catch (error) {
    failures += 1;
    console.log(`  FAIL  Excepción: ${error.message}`);
} finally {
    const relevant = errors.filter((entry) => !/favicon|ERR_NAME_NOT_RESOLVED|404/.test(entry));
    console.log('\n9. Errores de consola');
    ok(relevant.length === 0, 'Sin errores de JavaScript', relevant.slice(0, 5).join(' | '));
    await browser.close();
}

console.log(`\nResultado: ${failures === 0 ? 'TODO OK' : `${failures} comprobación(es) fallida(s)`}\n`);
process.exit(failures === 0 ? 0 : 1);
