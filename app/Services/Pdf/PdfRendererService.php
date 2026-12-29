<?php

namespace App\Services\Pdf;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Language\LanguageToFont;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class PdfRendererService
{
    /**
     * Render a Blade view into a PDF byte stream and return bytes alongside page count.
     *
     * @param  array<string, mixed>  $data
     * @param  array{
     *     format?: string|array{0: int|float, 1: int|float},
     *     orientation?: 'P'|'L',
     *     margin_left?: int|float,
     *     margin_right?: int|float,
     *     margin_top?: int|float,
     *     margin_bottom?: int|float,
     * }  $options
     * @return array{bytes: string, pages: int}
     */
    public function renderView(string $view, array $data = [], array $options = []): array
    {
        $html = view($view, $data)->render();

        return $this->renderHtml($html, $options);
    }

    /**
     * Render raw HTML into PDF bytes with OpenType Bengali (Indic OTL) shaping enabled.
     *
     * @param  array{
     *     format?: string|array{0: int|float, 1: int|float},
     *     orientation?: 'P'|'L',
     *     margin_left?: int|float,
     *     margin_right?: int|float,
     *     margin_top?: int|float,
     *     margin_bottom?: int|float,
     * }  $options
     * @return array{bytes: string, pages: int}
     */
    public function renderHtml(string $html, array $options = []): array
    {
        $mpdf = $this->makeMpdf($options);
        $mpdf->WriteHTML($this->prepareHtml($html));

        return [
            'bytes' => (string) $mpdf->Output('', Destination::STRING_RETURN),
            'pages' => (int) $mpdf->page,
        ];
    }

    /**
     * Render a Blade view and return an inline PDF HTTP response.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $options
     */
    public function streamView(string $view, array $data, string $filename, array $options = []): Response
    {
        $rendered = $this->renderView($view, $data, $options);

        return $this->pdfResponse($rendered['bytes'], $filename, 'inline');
    }

    /**
     * Render a Blade view and return an attachment PDF HTTP response.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $options
     */
    public function downloadView(string $view, array $data, string $filename, array $options = []): Response
    {
        $rendered = $this->renderView($view, $data, $options);

        return $this->pdfResponse($rendered['bytes'], $filename, 'attachment');
    }

    private function pdfResponse(string $bytes, string $filename, string $disposition): Response
    {
        $safeFilename = str_replace(['"', "\r", "\n"], '', $filename);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$safeFilename}\"",
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function makeMpdf(array $options): Mpdf
    {
        $tempDir = storage_path('app/mpdf-tmp');
        File::ensureDirectoryExists($tempDir, 0775, true);

        $defaultConfig = (new ConfigVariables)->getDefaults();
        $defaultFontConfig = (new FontVariables)->getDefaults();

        $fontDirs = array_values(array_unique(array_merge(
            $defaultConfig['fontDir'],
            [storage_path('fonts')],
        )));

        // FreeSans contains full OpenType Bengali ('beng') GSUB/GPOS tables, whereas FreeSansBold lacks Bengali glyphs.
        // Map Bengali runs via LanguageToFont to 'freesansbn' while keeping DejaVu Sans Bold/Regular for English & Rx (U+211E).
        $fontData = $defaultFontConfig['fontdata'];
        $fontData['freesansbn'] = [
            'R' => 'FreeSans.ttf',
            'B' => 'FreeSans.ttf',
            'I' => 'FreeSans.ttf',
            'BI' => 'FreeSans.ttf',
            'useOTL' => 0xFF,
        ];

        $languageToFont = new class extends LanguageToFont
        {
            public function getLanguageOptions($llcc, $adobeCJK)
            {
                $tags = explode('-', (string) $llcc);
                $lang = strtolower($tags[0] ?? '');

                if (in_array($lang, ['bn', 'ben', 'as', 'asm'], true)) {
                    return [false, 'freesansbn'];
                }

                return parent::getLanguageOptions($llcc, $adobeCJK);
            }
        };

        return new Mpdf([
            'mode' => 'utf-8',
            'format' => $options['format'] ?? 'A4',
            'orientation' => $options['orientation'] ?? 'P',
            'tempDir' => $tempDir,
            'fontDir' => $fontDirs,
            'fontdata' => $fontData,
            'default_font' => 'dejavusans',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'languageToFont' => $languageToFont,
            'margin_left' => $options['margin_left'] ?? 11,
            'margin_right' => $options['margin_right'] ?? 11,
            'margin_top' => $options['margin_top'] ?? 9,
            'margin_bottom' => $options['margin_bottom'] ?? 10,
        ]);
    }

    private function prepareHtml(string $html): string
    {
        // Strip legacy Dompdf @font-face declarations so mPDF uses its OTL-configured fontdata map cleanly.
        $cleaned = preg_replace('/@font-face\s*\{[^}]*\}/is', '', $html);

        return is_string($cleaned) ? $cleaned : $html;
    }
}
