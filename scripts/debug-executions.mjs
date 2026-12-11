/**
 * Cuenta cuántas veces se evalúa admin.js y cuántos listeners quedan
 * vivos tras cada navegación (depuración de la integración Turbo).
 *
 *   node scripts/debug-executions.mjs
 */
import { chromium } from 'playwright-core';

const BASE = process.env.BASE_URL || 'http://127.0.0.1:8000';
const EXECUTABLE =
    process.env.CHROME_PATH ||
    'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

const browser = await chromium.launch({ executablePath: EXECUTABLE, headless: true });
const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
const cdp = await page.context().newCDPSession(page);

let executions = 0;
let turboExecutions = 0;
await cdp.send('Debugger.enable');
cdp.on('Debugger.scriptParsed', (event) => {
    if (/\/js\/admin\.js/.test(event.url)) executions += 1;
    if (/\/vendor\/turbo\.min\.js/.test(event.url)) turboExecutions += 1;
});

const report = async (label) => {
    const state = await page.evaluate(() => ({
        runs: window.__amarantaAdmin?.runs ?? -1,
        cleanups: window.__amarantaAdmin?.cleanups.length ?? -1,
    }));
    const { listeners } = await cdp.send('DOMDebugger.getEventListeners', {
        objectId: (await cdp.send('Runtime.evaluate', { expression: 'document' })).result.objectId,
    });
    const clicks = listeners.filter((l) => l.type === 'click');
    const lines = clicks
        .map((l) => `${(l.url || '?').split('/').pop()}:${l.lineNumber}`)
        .reduce((acc, key) => ({ ...acc, [key]: (acc[key] || 0) + 1 }), {});
    console.log(
        `${label.padEnd(24)} runs=${String(state.runs).padStart(2)} (CDP=${executions}) ` +
            `cleanups=${String(state.cleanups).padStart(3)} click=${clicks.length} ${JSON.stringify(lines)}`
    );
};

await page.goto(`${BASE}/login`, { waitUntil: 'domcontentloaded' });
await page.fill('input[name="username"]', 'admin');
await page.fill('input[name="password"]', 'admin1234');
await Promise.all([
    page.waitForURL((url) => url.pathname.startsWith('/admin'), { timeout: 30000 }),
    page.click('button[type="submit"]'),
]);
await page.waitForTimeout(900);
await report('login → panel');

for (const path of ['/admin/calendario', '/admin/clientes', '/admin', '/admin/calendario']) {
    const before = await page.evaluate(() => window.__amarantaAdmin?.runs ?? -1);
    const started = Date.now();
    await page.locator(`a[href="${path}"]`).first().click();
    await page.waitForURL((url) => url.pathname === path, { timeout: 30000 });
    let runs = before;
    while (runs <= before && Date.now() - started < 8000) {
        await page.waitForTimeout(100);
        runs = await page.evaluate(() => window.__amarantaAdmin?.runs ?? -1);
    }
    console.log(
        `${path.padEnd(24)} admin.js re-ejecutado tras ${Date.now() - started} ms ` +
            `(runs ${before} → ${runs})`
    );
    await page.waitForTimeout(600);
    await report(`${path} +600ms`);
}

await browser.close();
