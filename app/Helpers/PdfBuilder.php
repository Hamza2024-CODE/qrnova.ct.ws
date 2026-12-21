<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Pure-PHP minimal PDF 1.4 builder (zero Composer dependency).
 * Supports crisp vector rectangles (for QR/Barcodes) and ASCII/Latin-1 text lines.
 */
final class PdfBuilder
{
    private float $width = 595.28; // A4 pt
    private float $height = 841.89;
    /** @var array<int, string> */
    private array $ops = [];

    public function __construct(float $width = 595.28, float $height = 841.89)
    {
        $this->width = $width;
        $this->height = $height;
    }

    public function setFillColorHex(string $hex): self
    {
        [$r, $g, $b] = self::hexToRgb($hex);
        $this->ops[] = sprintf('%.3f %.3f %.3f rg', $r / 255, $g / 255, $b / 255);
        return $this;
    }

    public function rect(float $x, float $topY, float $w, float $h): self
    {
        $pdfY = $this->height - $topY - $h;
        $this->ops[] = sprintf('%.2f %.2f %.2f %.2f re f', $x, $pdfY, $w, $h);
        return $this;
    }

    public function text(string $text, float $x, float $topY, float $fontSize = 12, bool $bold = false): self
    {
        $font = $bold ? '/F2' : '/F1';
        $pdfY = $this->height - $topY - $fontSize;
        $escaped = $this->escapePdfText($text);
        $this->ops[] = sprintf('BT %s %.2f Tf %.2f %.2f Td (%s) Tj ET', $font, $fontSize, $x, $pdfY, $escaped);
        return $this;
    }

    public function line(float $x1, float $topY1, float $x2, float $topY2, float $width = 0.75, string $hex = '#E2E8F0'): self
    {
        [$r, $g, $b] = self::hexToRgb($hex);
        $this->ops[] = sprintf(
            '%.3f %.3f %.3f RG %.2f w %.2f %.2f m %.2f %.2f l S',
            $r / 255,
            $g / 255,
            $b / 255,
            $width,
            $x1,
            $this->height - $topY1,
            $x2,
            $this->height - $topY2
        );
        return $this;
    }

    public function output(): string
    {
        $content = implode("\n", $this->ops);
        $len = strlen($content);

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        $objects[3] = sprintf(
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
            $this->width,
            $this->height
        );
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';
        $objects[6] = "<< /Length {$len} >>\nstream\n{$content}\nendstream";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    public static function hexToRgb(string $hex): array
    {
        $hex = ltrim(trim($hex), '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            return [15, 23, 42];
        }
        return [
            (int) hexdec(substr($hex, 0, 2)),
            (int) hexdec(substr($hex, 2, 2)),
            (int) hexdec(substr($hex, 4, 2)),
        ];
    }

    private function escapePdfText(string $text): string
    {
        // Transliterate to safe printable Latin/ASCII for built-in PDF Type1 Helvetica
        $safe = function_exists('iconv') ? @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text) : $text;
        if (!is_string($safe) || $safe === '') {
            $safe = preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '';
        }
        $safe = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $safe);
        return str_replace(["\r", "\n"], ' ', $safe);
    }
}
