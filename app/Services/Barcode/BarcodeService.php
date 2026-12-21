<?php

declare(strict_types=1);

namespace App\Services\Barcode;

use App\Core\BaseService;
use App\Helpers\PdfBuilder;
use App\Helpers\PngBuilder;
use App\Services\Qr\QrService;

/**
 * Renders standards-compliant 1D barcodes into SVG, binary PNG, and vector PDF.
 */
final class BarcodeService extends BaseService
{
    /**
     * @param array<string, mixed> $options
     */
    public function renderSvg(string $format, string $payload, array $options = []): string
    {
        $encoded = BarcodeEncoder::encode($format, $payload);
        $pattern = $encoded['pattern'];
        $display = $encoded['display'];

        $fg = QrService::sanitizeHex((string) ($options['fg'] ?? '#0F172A'), '#0F172A');
        $bg = QrService::sanitizeHex((string) ($options['bg'] ?? '#FFFFFF'), '#FFFFFF');
        $barWidth = max(1, min(6, (int) ($options['width'] ?? 2)));
        $barHeight = max(30, min(220, (int) ($options['height'] ?? 80)));
        $margin = max(8, min(40, (int) ($options['margin'] ?? 16)));
        $showText = !isset($options['show_text']) || (bool) $options['show_text'];
        $label = trim((string) ($options['label'] ?? ''));

        $topPad = $label !== '' ? 26 : 10;
        $bottomPad = $showText ? 26 : 10;
        $totalW = (strlen($pattern) * $barWidth) + ($margin * 2);
        $totalH = $topPad + $barHeight + $bottomPad;

        $svg = [];
        $svg[] = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="%d" height="%d" role="img" aria-label="%s barcode">',
            $totalW,
            $totalH,
            $totalW,
            $totalH,
            htmlspecialchars($encoded['format'], ENT_QUOTES, 'UTF-8')
        );
        $svg[] = sprintf('<rect x="0" y="0" width="%d" height="%d" fill="%s"/>', $totalW, $totalH, $bg);

        if ($label !== '') {
            $safeLabel = htmlspecialchars(mb_substr($label, 0, 40, 'UTF-8'), ENT_QUOTES, 'UTF-8');
            $svg[] = sprintf(
                '<text x="%.1f" y="18" text-anchor="middle" fill="%s" font-family="Inter, Arial, sans-serif" font-size="12" font-weight="600">%s</text>',
                $totalW / 2,
                $fg,
                $safeLabel
            );
        }

        $len = strlen($pattern);
        $x = $margin;
        $i = 0;
        while ($i < $len) {
            if ($pattern[$i] === '1') {
                $run = 1;
                while (($i + $run) < $len && $pattern[$i + $run] === '1') {
                    $run++;
                }
                $svg[] = sprintf(
                    '<rect x="%d" y="%d" width="%d" height="%d" fill="%s"/>',
                    $x,
                    $topPad,
                    $run * $barWidth,
                    $barHeight,
                    $fg
                );
                $x += $run * $barWidth;
                $i += $run;
            } else {
                $x += $barWidth;
                $i++;
            }
        }

        if ($showText) {
            $safeDisplay = htmlspecialchars($display, ENT_QUOTES, 'UTF-8');
            $svg[] = sprintf(
                '<text x="%.1f" y="%d" text-anchor="middle" fill="%s" font-family="monospace" font-size="14" letter-spacing="1">%s</text>',
                $totalW / 2,
                $topPad + $barHeight + 18,
                $fg,
                $safeDisplay
            );
        }

        $svg[] = '</svg>';
        return implode('', $svg);
    }

    /**
     * @param array<string, mixed> $options
     */
    public function renderPng(string $format, string $payload, array $options = []): string
    {
        $encoded = BarcodeEncoder::encode($format, $payload);
        $fg = QrService::sanitizeHex((string) ($options['fg'] ?? '#0F172A'), '#0F172A');
        $bg = QrService::sanitizeHex((string) ($options['bg'] ?? '#FFFFFF'), '#FFFFFF');
        $barWidth = max(1, min(6, (int) ($options['width'] ?? 2)));
        $barHeight = max(30, min(220, (int) ($options['height'] ?? 80)));
        $margin = max(8, min(40, (int) ($options['margin'] ?? 16)));

        return PngBuilder::fromBarcodePattern($encoded['pattern'], $barWidth, $barHeight, $margin, $fg, $bg);
    }

    /**
     * @param array<string, mixed> $options
     */
    public function renderPdf(string $format, string $payload, string $title = 'QRNova Barcode', array $options = []): string
    {
        $encoded = BarcodeEncoder::encode($format, $payload);
        $fg = QrService::sanitizeHex((string) ($options['fg'] ?? '#0F172A'), '#0F172A');
        $pattern = $encoded['pattern'];

        $pdf = new PdfBuilder();
        $pdf->setFillColorHex('#1455A0')
            ->text('QRNova', 50, 45, 22, true)
            ->setFillColorHex('#0F172A')
            ->text($title . ' (' . $encoded['format'] . ')', 50, 75, 14, true);

        $barAreaW = 420.0;
        $modW = $barAreaW / strlen($pattern);
        $startX = (595.28 - $barAreaW) / 2;
        $startY = 160.0;
        $barH = 110.0;

        $pdf->setFillColorHex($fg);
        for ($i = 0; $i < strlen($pattern); $i++) {
            if ($pattern[$i] === '1') {
                $pdf->rect($startX + ($i * $modW), $startY, $modW + 0.05, $barH);
            }
        }

        $pdf->setFillColorHex('#0F172A')
            ->text($encoded['display'], $startX, $startY + $barH + 14, 14, true)
            ->setFillColorHex('#64748B')
            ->text('Generated by QRNova on ' . gmdate('Y-m-d H:i') . ' UTC', 50, 340, 9, false);

        return $pdf->output();
    }
}
