<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

/**
 * Turns rendered HTML into a PDF via headless Chromium (see
 * scripts/render-pdf.cjs).
 *
 * This deliberately shells out to a browser instead of using a PHP PDF library:
 * the admission form's layout is flexbox with CSS custom properties, neither of
 * which dompdf/mPDF support, so a PHP renderer would mean maintaining a second,
 * visually degraded copy of the template.
 *
 * The trade-off is a runtime dependency on Node + Chromium. Every caller must
 * therefore handle {@see render()} returning null, and fall back to something
 * that works without them.
 */
class PdfRenderer
{
    private const TIMEOUT_SECONDS = 60;

    private static ?bool $available = null;

    /**
     * Cheap capability probe for report-page buttons. It checks the configured
     * Node/Playwright Chromium executable once per request without rendering.
     */
    public function available(): bool
    {
        if (self::$available !== null) {
            return self::$available;
        }

        try {
            $result = Process::path(base_path())->timeout(5)->run([
                config('mmsc.pdf.node_binary', 'node'),
                '-e',
                "const fs=require('fs');const {chromium}=require('playwright');process.exit(fs.existsSync(chromium.executablePath())?0:1)",
            ]);

            return self::$available = $result->successful();
        } catch (\Throwable) {
            return self::$available = false;
        }
    }

    /**
     * Render HTML to raw PDF bytes, or null when Chromium isn't usable here.
     */
    public function render(string $html): ?string
    {
        $htmlPath = tempnam(sys_get_temp_dir(), 'mmsc_').'.html';
        $pdfPath = tempnam(sys_get_temp_dir(), 'mmsc_').'.pdf';

        try {
            file_put_contents($htmlPath, $html);

            $result = Process::path(base_path())->timeout(self::TIMEOUT_SECONDS)->run([
                config('mmsc.pdf.node_binary', 'node'),
                base_path('scripts/render-pdf.cjs'),
                $htmlPath,
                $pdfPath,
            ]);

            if ($result->failed() || ! is_file($pdfPath) || filesize($pdfPath) === 0) {
                Log::warning('PDF rendering failed; falling back to the print page.', [
                    'exit_code' => $result->exitCode(),
                    'error' => $result->errorOutput(),
                ]);

                return null;
            }

            return file_get_contents($pdfPath) ?: null;
        } catch (\Throwable $e) {
            // Node missing, Chromium not installed, timeout — all non-fatal.
            Log::warning('PDF rendering unavailable: '.$e->getMessage());

            return null;
        } finally {
            foreach ([$htmlPath, $pdfPath] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }
    }
}
