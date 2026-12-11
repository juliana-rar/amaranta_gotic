/**
 * Mide la navegación del panel en las dos modalidades:
 *   · recarga  → lo que hacía la app antes (recarga completa del navegador)
 *   · turbo    → navegación con Turbo Drive (sin recarga)
 *
 *   node scripts/benchmark-nav.mjs [iteraciones por pantalla]
 *
 * Requiere el servidor local en http://127.0.0.1:8000.
 */
import { chromium } from 'playwright-core';

const BASE = process.env.BASE_URL || 'http://127.0.0.1:8000';
const EXECUTABLE =
    process.env.CHROME_PATH ||
    'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const ITERATIONS = Number(process.argv[2] || 3);

const PAGES = [
    { path: '/admin', label: 'Panel' },
    { path: '/admin/calendario', label: 'Calendario' },
    { path: '/admin/clientes', label: 'Clientes' },
    { path: '/admin/platos', label: 'Carta' },
    { path: '/admin/configuracion', label: 'Configuración' },
];

const browser = await chromium.launch({ executablePath: EXECUTABLE, headless: true });
const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
const cdp = await page.context().newCDPSession(page);
await cdp.send('Network.enable');

let requests = 0;
let bytes = 0;
cdp.on('Network.requestWillBeSent', () => {
    requests += 1;
});
cdp.on('Network.loadingFinished', (event) => {
    bytes += event.encodedDataLength || 0;
});

const setMode = async (mode) => {
    await page.evaluate((turbo) => {
        document.querySelectorAll('a[href^="/admin"]').forEach((link) => {
            if (turbo) link.removeAttribute('data-turbo');
            else link.setAttribute('data-turbo', 'false');
        });
    }, mode === 'turbo');
};

const measure = async (target, mode) => {
    await setMode(mode);
    await page.evaluate(() => {
        document.body.__adminJsOld = true;
    });
    const requestsBefore = requests;
    const bytesBefore = bytes;
    const started = Date.now();
    await page.locator(`a[href="${target}"]`).first().click();
    await page.waitForFunction(
        () => !document.body.__adminJsOld && document.body.__adminJsReady === true,
        null,
        { timeout: 60000 }
    );
    const elapsed = Date.now() - started;
    const ok = new URL(page.url()).pathname === target;
    return {
        elapsed,
        requests: requests - requestsBefore,
        kb: Math.round((bytes - bytesBefore) / 1024),
        ok,
    };
};

console.log('\nLogin…');
await page.goto(`${BASE}/login`, { waitUntil: 'domcontentloaded' });
await page.fill('input[name="username"]', 'admin');
await page.fill('input[name="password"]', 'admin1234');
await Promise.all([
    page.waitForURL((url) => url.pathname.startsWith('/admin'), { timeout: 30000 }),
    page.click('button[type="submit"]'),
]);
await page.waitForFunction(() => document.body.__adminJsReady === true, null, { timeout: 30000 });

const results = [];
for (const mode of ['recarga', 'turbo']) {
    // Caliente: una vuelta sin medir para dejar cachés y conexiones listas.
    for (const target of PAGES) await measure(target.path, mode);

    for (let iteration = 0; iteration < ITERATIONS; iteration += 1) {
        for (const target of PAGES) {
            const sample = await measure(target.path, mode);
            results.push({ mode, label: target.label, path: target.path, ...sample });
            if (!sample.ok) console.log(`  ! URL inesperada tras navegar a ${target.path}`);
        }
    }
}

const fmt = (value) => String(value).padStart(6);
console.log('\n| Pantalla      | Modalidad | Media (ms) | Mín (ms) | Máx (ms) | Peticiones | Transferido |');
console.log('|---------------|-----------|-----------:|---------:|---------:|-----------:|------------:|');
for (const target of PAGES) {
    for (const mode of ['recarga', 'turbo']) {
        const rows = results.filter((row) => row.path === target.path && row.mode === mode);
        const times = rows.map((row) => row.elapsed);
        const avg = Math.round(times.reduce((a, b) => a + b, 0) / times.length);
        const reqs = Math.round(rows.reduce((a, b) => a + b.requests, 0) / rows.length);
        const kb = Math.round(rows.reduce((a, b) => a + b.kb, 0) / rows.length);
        console.log(
            `| ${target.label.padEnd(13)} | ${mode.padEnd(9)} | ${fmt(avg).trimStart().padStart(10)} |` +
                ` ${fmt(Math.min(...times)).trimStart().padStart(8)} | ${fmt(Math.max(...times)).trimStart().padStart(8)} |` +
                ` ${fmt(reqs).trimStart().padStart(10)} | ${String(kb).padStart(10)} KB |`
        );
    }
}

for (const mode of ['recarga', 'turbo']) {
    const rows = results.filter((row) => row.mode === mode);
    const times = rows.map((row) => row.elapsed);
    const avg = Math.round(times.reduce((a, b) => a + b, 0) / times.length);
    const reqs = Math.round(rows.reduce((a, b) => a + b.requests, 0) / rows.length);
    const kb = Math.round(rows.reduce((a, b) => a + b.kb, 0) / rows.length);
    console.log(
        `\nTOTAL ${mode.padEnd(9)}: media ${avg} ms · ${reqs} peticiones · ${kb} KB por navegación`
    );
}

await browser.close();
console.log('');
