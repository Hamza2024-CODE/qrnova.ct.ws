<?php

declare(strict_types=1);

namespace App\Services\Qr;

use App\Core\BaseService;
use App\Helpers\PdfBuilder;
use App\Helpers\PngBuilder;

/**
 * Renders genuine QR codes into SVG, binary PNG (pure PHP zlib), JPEG (when GD enabled), and vector PDF.
 */
final class QrService extends BaseService
{
    /**
     * @param array<string, mixed> $options
     */
    public function renderSvg(string $payload, array $options = []): string
    {
        $ec = strtoupper((string) ($options['ec'] ?? 'M'));
        $fg = self::sanitizeHex((string) ($options['fg'] ?? '#0F172A'), '#0F172A');
        $bg = self::sanitizeHex((string) ($options['bg'] ?? '#FFFFFF'), '#FFFFFF');
        $margin = max(1, min(12, (int) ($options['margin'] ?? 4)));
        $dotStyle = (string) ($options['dot_style'] ?? 'square');
        $frame = trim((string) ($options['frame'] ?? ''));

        $matrix = QrMatrixEncoder::encode($payload, $ec);
        $size = count($matrix);
        $cell = 8;
        $quietPx = $margin * $cell;
        $gridPx = $size * $cell;
        $frameHeight = $frame !== '' ? 42 : 0;
        $totalW = $gridPx + ($quietPx * 2);
        $totalH = $gridPx + ($quietPx * 2) + $frameHeight;

        $svg = [];
        $svg[] = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="%d" height="%d" role="img" aria-label="QR Code">',
            $totalW,
            $totalH,
            $totalW,
            $totalH
        );
        $svg[] = sprintf('<rect x="0" y="0" width="%d" height="%d" fill="%s"/>', $totalW, $totalH, $bg);

        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if (!$matrix[$r][$c]) {
                    continue;
                }
                $x = $quietPx + ($c * $cell);
                $y = $quietPx + ($r * $cell);

                if ($dotStyle === 'dots' && !$this->isFinderModule($r, $c, $size)) {
                    $svg[] = sprintf(
                        '<circle cx="%.1f" cy="%.1f" r="%.1f" fill="%s"/>',
                        $x + ($cell / 2),
                        $y + ($cell / 2),
                        $cell * 0.44,
                        $fg
                    );
                } elseif ($dotStyle === 'rounded') {
                    $svg[] = sprintf(
                        '<rect x="%d" y="%d" width="%d" height="%d" rx="2" fill="%s"/>',
                        $x,
                        $y,
                        $cell,
                        $cell,
                        $fg
                    );
                } else {
                    $svg[] = sprintf(
                        '<rect x="%d" y="%d" width="%d" height="%d" fill="%s"/>',
                        $x,
                        $y,
                        $cell,
                        $cell,
                        $fg
                    );
                }
            }
        }

        if ($frame !== '') {
            $safeLabel = htmlspecialchars(mb_substr($frame, 0, 28, 'UTF-8'), ENT_QUOTES, 'UTF-8');
            $svg[] = sprintf(
                '<rect x="%d" y="%d" width="%d" height="32" rx="6" fill="%s"/>',
                $quietPx,
                $totalH - 38,
                $gridPx,
                $fg
            );
            $svg[] = sprintf(
                '<text x="%.1f" y="%d" text-anchor="middle" fill="%s" font-family="Inter, Arial, sans-serif" font-size="14" font-weight="700">%s</text>',
                $totalW / 2,
                $totalH - 17,
                $bg,
                $safeLabel
            );
        }

        $svg[] = '</svg>';
        return implode('', $svg);
    }

    /**
     * @param array<string, mixed> $options
     */
    public function renderPng(string $payload, array $options = []): string
    {
        $ec = strtoupper((string) ($options['ec'] ?? 'M'));
        $fg = self::sanitizeHex((string) ($options['fg'] ?? '#0F172A'), '#0F172A');
        $bg = self::sanitizeHex((string) ($options['bg'] ?? '#FFFFFF'), '#FFFFFF');
        $margin = max(1, min(10, (int) ($options['margin'] ?? 4)));
        $scale = max(2, min(16, (int) ($options['scale'] ?? 8)));

        $matrix = QrMatrixEncoder::encode($payload, $ec);
        return PngBuilder::fromMatrix($matrix, $scale, $margin, $fg, $bg);
    }

    /**
     * @param array<string, mixed> $options
     */
    public function renderJpeg(string $payload, array $options = []): string
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
            throw new \RuntimeException('JPEG export requires the PHP GD extension. Use SVG, PNG, or PDF export instead.');
        }

        $png = $this->renderPng($payload, $options);
        $img = imagecreatefromstring($png);
        if ($img === false) {
            throw new \RuntimeException('Failed to convert PNG buffer to JPEG.');
        }

        ob_start();
        imagejpeg($img, null, 92);
        $jpeg = (string) ob_get_clean();
        imagedestroy($img);
        return $jpeg;
    }

    /**
     * @param array<string, mixed> $options
     */
    public function renderPdf(string $payload, string $title = 'QRNova QR Code', array $options = []): string
    {
        $ec = strtoupper((string) ($options['ec'] ?? 'M'));
        $fg = self::sanitizeHex((string) ($options['fg'] ?? '#0F172A'), '#0F172A');
        $bg = self::sanitizeHex((string) ($options['bg'] ?? '#FFFFFF'), '#FFFFFF');

        $matrix = QrMatrixEncoder::encode($payload, $ec);
        $size = count($matrix);
        $pdf = new PdfBuilder();

        $pdf->setFillColorHex('#1455A0')
            ->text('QRNova', 50, 45, 22, true)
            ->setFillColorHex('#0F172A')
            ->text($title, 50, 75, 14, true);

        $qrDrawSize = 300.0;
        $cell = $qrDrawSize / $size;
        $startX = (595.28 - $qrDrawSize) / 2;
        $startY = 140.0;

        $pdf->setFillColorHex($bg)
            ->rect($startX - 18, $startY - 18, $qrDrawSize + 36, $qrDrawSize + 36);

        $pdf->setFillColorHex($fg);
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($matrix[$r][$c]) {
                    $pdf->rect($startX + ($c * $cell), $startY + ($r * $cell), $cell + 0.05, $cell + 0.05);
                }
            }
        }

        $pdf->setFillColorHex('#64748B')
            ->text('Payload: ' . mb_substr($payload, 0, 90, 'UTF-8'), 50, 490, 9, false)
            ->text('Generated by QRNova on ' . gmdate('Y-m-d H:i') . ' UTC', 50, 510, 9, false);

        return $pdf->output();
    }

    /**
     * Checks WCAG-like relative luminance contrast ratio to warn about unscannable color combos.
     */
    public static function contrastRatio(string $fgHex, string $bgHex): float
    {
        $l1 = self::luminance($fgHex);
        $l2 = self::luminance($bgHex);
        $bright = max($l1, $l2);
        $dark = min($l1, $l2);
        return round(($bright + 0.05) / ($dark + 0.05), 2);
    }

    private static function luminance(string $hex): float
    {
        [$r, $g, $b] = PdfBuilder::hexToRgb($hex);
        $vals = [$r / 255, $g / 255, $b / 255];
        foreach ($vals as &$v) {
            $v = $v <= 0.03928 ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4);
        }
        return (0.2126 * $vals[0]) + (0.7152 * $vals[1]) + (0.0722 * $vals[2]);
    }

    private function isFinderModule(int $r, int $c, int $size): bool
    {
        return ($r < 7 && $c < 7)
            || ($r < 7 && $c >= $size - 7)
            || ($r >= $size - 7 && $c < 7);
    }

    public static function sanitizeHex(string $hex, string $fallback): string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', trim($hex)) === 1 ? strtoupper(trim($hex)) : $fallback;
    }
}
