/**
 * Comprueba que los listeners de nivel documento/ventana no se acumulan
 * entre navegaciones Turbo (uso interno de depuración).
 *
 *   node scripts/debug-listeners.mjs
 */
import { chromium } from 'playwright-core';

const BASE = process.env.BASE_URL || 'http://127.0.0.1:8000';
const EXECUTABLE =
    process.env.CHROME_PATH ||
    'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

const browser = await chromium.launch({ executablePath: EXECUTABLE, headless: true });
const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
const cdp = await page.context().newCDPSession(page);

const listenersOn = async (expression) => {
    const { result } = await cdp.send('Runtime.evaluate', { expression, returnByValue: false });
    const { listeners } = await cdp.send('DOMDebugger.getEventListeners', { objectId: result.objectId });
    const byType = {};
    for (const listener of listeners) {
        byType[listener.type] = (byType[listener.type] || 0) + 1;
    }
    return byType;
};

const report = async (label) => {
    const doc = await listenersOn('document');
    const win = await listenersOn('window');
    const cleanups = await page.evaluate(() => window.__amarantaAdmin?.cleanups.length ?? -1);
    console.log(
        `${label.padEnd(22)} cleanups=${String(cleanups).padStart(3)}  ` +
            `document=${JSON.stringify(doc)}  window=${JSON.stringify(win)}`
    );
};

await page.goto(`${BASE}/login`, { waitUntil: 'domcontentloaded' });
await page.fill('input[name="username"]', 'admin');
await page.fill('input[name="password"]', 'admin1234');
await Promise.all([
    page.waitForURL((url) => url.pathname.startsWith('/admin'), { timeout: 30000 }),
    page.click('button[type="submit"]'),
]);
await page.waitForTimeout(800);
await report('login → panel');

for (const path of ['/admin/calendario', '/admin/clientes', '/admin', '/admin/calendario', '/admin/clientes']) {
    await page.locator(`a[href="${path}"]`).first().click();
    await page.waitForURL((url) => url.pathname === path, { timeout: 30000 });
    await page.waitForTimeout(700);
    await report(`→ ${path}`);
}

await browser.close();
