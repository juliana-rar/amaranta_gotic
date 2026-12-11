/**
 * Diagnóstico: desglose de tiempos de una navegación del panel
 * (recarga completa vs Turbo Drive).
 *
 *   node scripts/diag-nav.mjs
 */
import { chromium } from 'playwright-core';

const BASE = process.env.BASE_URL || 'http://127.0.0.1:8000';
const EXECUTABLE =
    process.env.CHROME_PATH ||
    'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

const browser = await chromium.launch({ executablePath: EXECUTABLE, headless: true });
const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });

const setMode = async (mode) => {
    await page.evaluate((turbo) => {
        document.querySelectorAll('a[href^="/admin"]').forEach((link) => {
            if (turbo) link.removeAttribute('data-turbo');
            else link.setAttribute('data-turbo', 'false');
        });
    }, mode === 'turbo');
};

const dump = async (label) => {
    const data = await page.evaluate(() => {
        const nav = performance.getEntriesByType('navigation')[0];
        const from = window.__navStart || 0;
        const res = performance.getEntriesByType('resource')
            .filter((entry) => entry.startTime >= from)
            .map((entry) => ({
            name: entry.name.replace(/^https?:\/\/[^/]+/, ''),
            duration: Math.round(entry.duration),
            start: Math.round(entry.startTime),
            kb: Math.round((entry.transferSize || 0) / 1024),
            decodedKb: Math.round((entry.decodedBodySize || 0) / 1024),
        }));
        return {
            nav: nav
                ? {
                      ttfb: Math.round(nav.responseStart - nav.requestStart),
                      response: Math.round(nav.responseEnd - nav.responseStart),
                      domInteractive: Math.round(nav.domInteractive),
                      load: Math.round(nav.loadEventEnd),
                  }
                : null,
            res,
        };
    });
    console.log(`\n--- ${label} ---`);
    if (data.nav) console.log('navegación:', JSON.stringify(data.nav));
    for (const entry of data.res.sort((a, b) => b.duration - a.duration).slice(0, 12)) {
        console.log(
            `  ${String(entry.duration).padStart(5)} ms (inicio ${String(entry.start).padStart(5)}) ` +
                `${String(entry.kb).padStart(4)} KB red / ${String(entry.decodedKb).padStart(4)} KB  ${entry.name}`
        );
    }
};

await page.goto(`${BASE}/login`, { waitUntil: 'domcontentloaded' });
await page.fill('input[name="username"]', 'admin');
await page.fill('input[name="password"]', 'admin1234');
await Promise.all([
    page.waitForURL((url) => url.pathname.startsWith('/admin'), { timeout: 30000 }),
    page.click('button[type="submit"]'),
]);
await page.waitForFunction(() => document.body.__adminJsReady === true, null, { timeout: 30000 });

const navigate = async (mode, path) => {
    await setMode(mode);
    await page.evaluate(() => {
        document.body.__adminJsOld = true;
        window.__navStart = performance.now();
    });
    const t0 = Date.now();
    await page.locator(`a[href="${path}"]`).first().click();
    await page.waitForFunction(
        () => !document.body.__adminJsOld && document.body.__adminJsReady === true,
        null,
        { timeout: 60000 }
    );
    return Date.now() - t0;
};

for (const mode of ['recarga', 'turbo']) {
    await navigate(mode, '/admin/calendario'); // calienta
    const elapsed = await navigate(mode, '/admin/clientes');
    console.log(`\n${mode}: total ${elapsed} ms hasta JS operativo`);
    await dump(`${mode} → /admin/clientes`);
}

await browser.close();
