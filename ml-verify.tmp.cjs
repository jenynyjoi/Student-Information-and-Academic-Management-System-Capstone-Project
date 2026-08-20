const { chromium } = require('playwright');
const fs = require('fs');
const base = 'http://localhost:8137';

(async () => {
    const browser = await chromium.launch();
    const ctx = await browser.newContext({ viewport: { width: 1500, height: 1050 }, acceptDownloads: true });
    const page = await ctx.newPage();
    const errors = [];
    page.on('console', m => { if (m.type() === 'error' && !m.text().includes('ws://') && !m.text().includes('wss://')) errors.push(m.text()); });
    page.on('pageerror', e => errors.push('PAGEERROR: ' + e.message));

    // --- Registrar side ---
    await page.goto(base + '/portal-login', { waitUntil: 'networkidle', timeout: 60000 });
    await page.fill('input[name="email"]', 'registrar@mmsc.edu.ph');
    await page.fill('input[name="password"]', 'password');
    await Promise.all([page.waitForNavigation({ timeout: 60000 }), page.click('button[type="submit"]')]);
    await page.waitForLoadState('networkidle', { timeout: 60000 });

    const D = (fn, arg) => page.evaluate(fn, arg);
    await D(() => {
        window.__r = () => {
            for (const el of document.querySelectorAll('[x-data]')) {
                if (!el._x_dataStack) continue;
                const d = Alpine.$data(el);
                if (d && 'rosterData' in d) return d;
            }
            return null;
        };
    });
    console.log('registrar alpine:', await D(() => !!window.__r()));

    await D(() => {
        const b = [...document.querySelectorAll('button')].find(x => (x.getAttribute('@click') || '').includes("activeTab = 'sectioning'"));
        if (b) b.click();
    });
    await page.waitForTimeout(600);
    await D(() => window.__r().openRoster(13));
    await page.waitForTimeout(1200);

    console.log('drawer open:', await D(() => window.__r().rosterOpen));
    const header = await D(() => {
        const el = [...document.querySelectorAll('div')].find(d => d.textContent.trim() === 'Class Master List');
        return el ? el.textContent.trim() : null;
    });
    console.log('drawer header label:', header);
    await page.screenshot({ path: 'ml1-drawer.png' });

    // Download via the button
    const [dl] = await Promise.all([
        page.waitForEvent('download', { timeout: 30000 }),
        D(() => {
            const b = [...document.querySelectorAll('button')].find(x => x.textContent.includes('Class Master List (Excel)'));
            b && b.click();
        }),
    ]);
    const p1 = 'ml-registrar.xlsx';
    await dl.saveAs(p1);
    console.log('registrar download:', dl.suggestedFilename(), fs.statSync(p1).size, 'bytes');

    // --- Adviser side ---
    const page2 = await ctx.newPage();
    await page2.goto(base + '/logout').catch(() => {});
    const ctx2 = await browser.newContext({ acceptDownloads: true });
    const p2page = await ctx2.newPage();
    await p2page.goto(base + '/portal-login', { waitUntil: 'networkidle', timeout: 60000 });
    await p2page.fill('input[name="email"]', 'adviser@mmsc.edu.ph');
    await p2page.fill('input[name="password"]', 'password');
    await Promise.all([p2page.waitForNavigation({ timeout: 60000 }), p2page.click('button[type="submit"]')]);
    await p2page.waitForLoadState('networkidle', { timeout: 60000 });

    await p2page.evaluate(() => {
        window.__a = () => {
            for (const el of document.querySelectorAll('[x-data]')) {
                if (!el._x_dataStack) continue;
                const d = Alpine.$data(el);
                if (d && 'activeRoster' in d) return d;
            }
            return null;
        };
    });
    await p2page.evaluate(() => window.__a().go('roster'));
    await p2page.waitForTimeout(500);
    const btnLabel = await p2page.evaluate(() => {
        const b = [...document.querySelectorAll('button')].find(x => x.textContent.trim() === 'Class Master List');
        return b ? b.textContent.trim() : null;
    });
    console.log('\nadviser button label:', btnLabel);
    await p2page.screenshot({ path: 'ml2-adviser.png' });

    const [dl2] = await Promise.all([
        p2page.waitForEvent('download', { timeout: 30000 }),
        p2page.evaluate(() => window.__a().exportRoster()),
    ]);
    const p3 = 'ml-adviser.xlsx';
    await dl2.saveAs(p3);
    console.log('adviser download:', dl2.suggestedFilename(), fs.statSync(p3).size, 'bytes');

    console.log('\nconsole errors:', errors.length ? errors : 'none');
    await browser.close();
})();
