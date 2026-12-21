<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Pure-PHP valid binary PNG encoder using built-in zlib (works with zero GD extension).
 */
final class PngBuilder
{
    /**
     * Renders a 2D boolean matrix (true = foreground, false = background) as a valid RGB PNG.
     *
     * @param array<int, array<int, bool>> $matrix
     */
    public static function fromMatrix(
        array $matrix,
        int $scale = 8,
        int $margin = 4,
        string $fgHex = '#0F172A',
        string $bgHex = '#FFFFFF'
    ): string {
        $rows = count($matrix);
        $cols = $rows > 0 ? count($matrix[0]) : 0;
        if ($rows === 0 || $cols === 0) {
            throw new \InvalidArgumentException('Cannot render empty matrix to PNG.');
        }

        $scale = max(1, min(32, $scale));
        $margin = max(0, min(16, $margin));

        $width = ($cols + ($margin * 2)) * $scale;
        $height = ($rows + ($margin * 2)) * $scale;

        [$fgR, $fgG, $fgB] = PdfBuilder::hexToRgb($fgHex);
        [$bgR, $bgG, $bgB] = PdfBuilder::hexToRgb($bgHex);

        $fgPixel = chr($fgR) . chr($fgG) . chr($fgB);
        $bgPixel = chr($bgR) . chr($bgG) . chr($bgB);

        $bgScanline = "\x00" . str_repeat($bgPixel, $width);
        $marginRow = str_repeat($bgScanline, $margin * $scale);

        $raw = $marginRow;
        $sidePad = str_repeat($bgPixel, $margin * $scale);

        for ($r = 0; $r < $rows; $r++) {
            $line = "\x00" . $sidePad;
            for ($c = 0; $c < $cols; $c++) {
                $pixel = !empty($matrix[$r][$c]) ? $fgPixel : $bgPixel;
                $line .= str_repeat($pixel, $scale);
            }
            $line .= $sidePad;
            $raw .= str_repeat($line, $scale);
        }
        $raw .= $marginRow;

        return self::encodeRgbPng($width, $height, $raw);
    }

    /**
     * Renders a 1D binary bar pattern string ('1' = bar, '0' = space) as a valid RGB PNG.
     */
    public static function fromBarcodePattern(
        string $pattern,
        int $barWidth = 2,
        int $barHeight = 80,
        int $quietZone = 16,
        string $fgHex = '#0F172A',
        string $bgHex = '#FFFFFF'
    ): string {
        $len = strlen($pattern);
        if ($len === 0) {
            throw new \InvalidArgumentException('Cannot render empty barcode pattern to PNG.');
        }

        $barWidth = max(1, min(12, $barWidth));
        $barHeight = max(20, min(400, $barHeight));
        $quietZone = max(4, min(64, $quietZone));

        $width = ($len * $barWidth) + ($quietZone * 2);
        $height = $barHeight + 20;

        [$fgR, $fgG, $fgB] = PdfBuilder::hexToRgb($fgHex);
        [$bgR, $bgG, $bgB] = PdfBuilder::hexToRgb($bgHex);

        $fgPixel = chr($fgR) . chr($fgG) . chr($fgB);
        $bgPixel = chr($bgR) . chr($bgG) . chr($bgB);

        $pad = str_repeat($bgPixel, $quietZone);
        $barLine = "\x00" . $pad;
        for ($i = 0; $i < $len; $i++) {
            $pixel = $pattern[$i] === '1' ? $fgPixel : $bgPixel;
            $barLine .= str_repeat($pixel, $barWidth);
        }
        $barLine .= $pad;

        $topBottomPad = str_repeat("\x00" . str_repeat($bgPixel, $width), 10);
        $raw = $topBottomPad . str_repeat($barLine, $barHeight) . $topBottomPad;

        return self::encodeRgbPng($width, $height, $raw);
    }

    private static function encodeRgbPng(int $width, int $height, string $rawScanlines): string
    {
        $compressed = gzcompress($rawScanlines, 6);
        if ($compressed === false) {
            throw new \RuntimeException('Failed to compress PNG image data.');
        }

        $ihdr = pack('N2C5', $width, $height, 8, 2, 0, 0, 0);

        return "\x89PNG\r\n\x1a\n"
            . self::chunk('IHDR', $ihdr)
            . self::chunk('IDAT', $compressed)
            . self::chunk('IEND', '');
    }

    private static function chunk(string $type, string $data): string
    {
        return pack('N', strlen($data))
            . $type
            . $data
            . pack('N', crc32($type . $data));
    }
}
