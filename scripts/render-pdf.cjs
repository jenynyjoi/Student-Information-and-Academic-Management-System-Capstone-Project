/**
 * Renders an HTML file to PDF through headless Chromium.
 *
 *   node scripts/render-pdf.cjs <input.html> <output.pdf>
 *
 * Used by App\Support\PdfRenderer for the admission E-Application form. Going
 * through a real browser (rather than a PHP PDF library) means the print CSS in
 * resources/views/admission/e-application.blade.php renders exactly as it does
 * on screen — dompdf and friends support neither flexbox nor CSS custom
 * properties, and that sheet is built on both.
 *
 * .cjs, not .js: package.json sets "type": "module".
 */
const { chromium } = require('playwright');

(async () => {
    const [input, output] = process.argv.slice(2);

    if (!input || !output) {
        throw new Error('usage: render-pdf.cjs <input.html> <output.pdf>');
    }

    const browser = await chromium.launch();

    try {
        const page = await browser.newPage();

        // file:// so relative assets and data: URIs both resolve.
        await page.goto('file:///' + input.replace(/\\/g, '/'), { waitUntil: 'load' });

        const countedAt = await page.locator('meta[name="mmsc-report-footer"]')
            .getAttribute('content')
            .catch(() => null);
        const escapeHtml = (value) => String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
        const footerTemplate = countedAt
            ? `<div style="width:100%;font-family:Arial,sans-serif;font-size:7px;color:#64748b;padding:0 12mm;display:flex;justify-content:space-between"><span>Counted live ${escapeHtml(countedAt)}</span><span>Page <span class="pageNumber"></span> of <span class="totalPages"></span></span></div>`
            : '<div></div>';

        await page.pdf({
            path: output,
            // preferCSSPageSize keeps the sheet's own `@page { size; margin }`
            // rule authoritative, so page geometry lives in one place.
            preferCSSPageSize: true,
            format: 'A4',
            landscape: true,
            printBackground: true,
            displayHeaderFooter: Boolean(countedAt),
            headerTemplate: '<div></div>',
            footerTemplate,
        });
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(error.message);
    process.exit(1);
});
