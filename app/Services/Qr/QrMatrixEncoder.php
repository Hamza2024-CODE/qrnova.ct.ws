<?php

declare(strict_types=1);

namespace App\Services\Qr;

/**
 * Pure-PHP ISO/IEC 18004 QR Code matrix generator (Byte Mode, Versions 1–10, EC L/M/Q/H).
 * Produces real, scannable QR matrices with Reed-Solomon GF(256) ECC and BCH format bits.
 */
final class QrMatrixEncoder
{
    /**
     * EC capacity table: [version][ecLevel] => [totalDataCodewords, ecPerBlock, numBlocks]
     * Versions 1–10 (single-block or equal-size blocks; exact ISO/IEC 18004 values for V1-V6, V7-V10 use single/group1+2).
     * For rock-solid correctness we include exact ISO/IEC 18004 group specs: [ecPerBlock, g1Blocks, g1Data, g2Blocks, g2Data].
     *
     * @var array<int, array<string, array{0: int, 1: int, 2: int, 3: int, 4: int}>>
     */
    private const VERSION_SPECS = [
        1  => ['L' => [7, 1, 19, 0, 0],  'M' => [10, 1, 16, 0, 0], 'Q' => [13, 1, 13, 0, 0], 'H' => [17, 1, 9, 0, 0]],
        2  => ['L' => [10, 1, 34, 0, 0], 'M' => [16, 1, 28, 0, 0], 'Q' => [22, 1, 22, 0, 0], 'H' => [28, 1, 16, 0, 0]],
        3  => ['L' => [15, 1, 55, 0, 0], 'M' => [26, 1, 44, 0, 0], 'Q' => [18, 2, 17, 0, 0], 'H' => [22, 2, 13, 0, 0]],
        4  => ['L' => [20, 1, 80, 0, 0], 'M' => [18, 2, 32, 0, 0], 'Q' => [26, 2, 24, 0, 0], 'H' => [16, 4, 9, 0, 0]],
        5  => ['L' => [26, 1, 108, 0, 0],'M' => [24, 2, 43, 0, 0], 'Q' => [18, 2, 15, 2, 16],'H' => [22, 2, 11, 2, 12]],
        6  => ['L' => [18, 2, 68, 0, 0], 'M' => [16, 4, 27, 0, 0], 'Q' => [24, 4, 19, 0, 0], 'H' => [28, 4, 15, 0, 0]],
        7  => ['L' => [20, 2, 78, 0, 0], 'M' => [18, 4, 31, 0, 0], 'Q' => [18, 2, 14, 4, 15],'H' => [26, 4, 13, 1, 14]],
        8  => ['L' => [24, 2, 97, 0, 0], 'M' => [22, 2, 38, 2, 39],'Q' => [22, 4, 18, 2, 19],'H' => [26, 4, 14, 2, 15]],
        9  => ['L' => [30, 2, 116, 0, 0],'M' => [22, 3, 36, 2, 37],'Q' => [20, 4, 16, 4, 17],'H' => [24, 4, 12, 4, 13]],
        10 => ['L' => [18, 2, 68, 2, 69],'M' => [26, 4, 43, 1, 44],'Q' => [24, 6, 19, 2, 20],'H' => [28, 6, 15, 2, 16]],
    ];

    /** @var array<int, array<int, int>> */
    private const ALIGN_POSITIONS = [
        1 => [],
        2 => [6, 18],
        3 => [6, 22],
        4 => [6, 26],
        5 => [6, 30],
        6 => [6, 34],
        7 => [6, 22, 38],
        8 => [6, 24, 42],
        9 => [6, 26, 46],
        10 => [6, 28, 50],
    ];

    /** @var array<string, int> */
    private const EC_BITS = ['L' => 1, 'M' => 0, 'Q' => 3, 'H' => 2];

    /** @var array<int, int> */
    private static array $exp = [];
    /** @var array<int, int> */
    private static array $log = [];

    /**
     * @return array<int, array<int, bool>>
     */
    public static function encode(string $data, string $ecLevel = 'M'): array
    {
        if ($data === '') {
            throw new \InvalidArgumentException('QR payload cannot be empty.');
        }

        $ecLevel = strtoupper($ecLevel);
        if (!isset(self::EC_BITS[$ecLevel])) {
            $ecLevel = 'M';
        }

        self::initGalois();

        $bytes = array_values(unpack('C*', $data) ?: []);
        $byteLen = count($bytes);

        $version = self::chooseVersion($byteLen, $ecLevel);
        $spec = self::VERSION_SPECS[$version][$ecLevel];
        $totalDataCw = ($spec[1] * $spec[2]) + ($spec[3] * $spec[4]);

        $dataCodewords = self::buildDataCodewords($bytes, $version, $totalDataCw);
        $finalCodewords = self::interleaveWithEcc($dataCodewords, $spec);

        $size = 17 + ($version * 4);
        $matrix = array_fill(0, $size, array_fill(0, $size, false));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        self::placeFinderPattern($matrix, $reserved, 0, 0, $size);
        self::placeFinderPattern($matrix, $reserved, $size - 7, 0, $size);
        self::placeFinderPattern($matrix, $reserved, 0, $size - 7, $size);
        self::placeAlignmentPatterns($matrix, $reserved, $version);
        self::placeTimingPatterns($matrix, $reserved, $size);
        self::reserveFormatAndVersionAreas($matrix, $reserved, $size, $version);
        self::placeDataBits($matrix, $reserved, $size, $finalCodewords);

        // Select best mask (0..7) by penalty score
        $bestMask = 0;
        $bestPenalty = PHP_INT_MAX;
        $bestMatrix = $matrix;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = self::applyMask($matrix, $reserved, $size, $mask);
            self::writeFormatBits($candidate, $size, $ecLevel, $mask);
            if ($version >= 7) {
                self::writeVersionBits($candidate, $size, $version);
            }
            $penalty = self::penaltyScore($candidate, $size);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMask = $mask;
                $bestMatrix = $candidate;
            }
        }

        // Ensure chosen mask format bits are written (already done on bestMatrix)
        unset($bestMask);
        return $bestMatrix;
    }

    private static function chooseVersion(int $byteLen, string $ecLevel): int
    {
        for ($v = 1; $v <= 10; $v++) {
            $spec = self::VERSION_SPECS[$v][$ecLevel];
            $totalDataCw = ($spec[1] * $spec[2]) + ($spec[3] * $spec[4]);
            $countBits = $v <= 9 ? 8 : 16;
            $requiredBits = 4 + $countBits + ($byteLen * 8);
            if ($requiredBits <= $totalDataCw * 8) {
                return $v;
            }
        }
        throw new \InvalidArgumentException("Payload ({$byteLen} bytes) exceeds supported QR capacity (Version 10, EC {$ecLevel}).");
    }

    /**
     * @param array<int, int> $bytes
     * @return array<int, int>
     */
    private static function buildDataCodewords(array $bytes, int $version, int $totalDataCw): array
    {
        $bits = [];
        $push = static function (int $value, int $length) use (&$bits): void {
            for ($i = $length - 1; $i >= 0; $i--) {
                $bits[] = ($value >> $i) & 1;
            }
        };

        // Byte mode indicator = 0100
        $push(0b0100, 4);
        $push(count($bytes), $version <= 9 ? 8 : 16);
        foreach ($bytes as $b) {
            $push($b, 8);
        }

        $maxBits = $totalDataCw * 8;
        $terminator = min(4, $maxBits - count($bits));
        for ($i = 0; $i < $terminator; $i++) {
            $bits[] = 0;
        }
        while ((count($bits) % 8) !== 0) {
            $bits[] = 0;
        }

        $codewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $val = 0;
            for ($j = 0; $j < 8; $j++) {
                $val = ($val << 1) | $bits[$i + $j];
            }
            $codewords[] = $val;
        }

        $padBytes = [0xEC, 0x11];
        $idx = 0;
        while (count($codewords) < $totalDataCw) {
            $codewords[] = $padBytes[$idx % 2];
            $idx++;
        }

        return $codewords;
    }

    /**
     * @param array<int, int> $dataCw
     * @param array{0: int, 1: int, 2: int, 3: int, 4: int} $spec
     * @return array<int, int>
     */
    private static function interleaveWithEcc(array $dataCw, array $spec): array
    {
        [$ecLen, $g1Blocks, $g1Data, $g2Blocks, $g2Data] = $spec;
        $dataBlocks = [];
        $eccBlocks = [];
        $offset = 0;

        for ($b = 0; $b < $g1Blocks; $b++) {
            $block = array_slice($dataCw, $offset, $g1Data);
            $offset += $g1Data;
            $dataBlocks[] = $block;
            $eccBlocks[] = self::reedSolomon($block, $ecLen);
        }
        for ($b = 0; $b < $g2Blocks; $b++) {
            $block = array_slice($dataCw, $offset, $g2Data);
            $offset += $g2Data;
            $dataBlocks[] = $block;
            $eccBlocks[] = self::reedSolomon($block, $ecLen);
        }

        $result = [];
        $maxDataLen = max(array_map('count', $dataBlocks));
        for ($i = 0; $i < $maxDataLen; $i++) {
            foreach ($dataBlocks as $block) {
                if (isset($block[$i])) {
                    $result[] = $block[$i];
                }
            }
        }
        for ($i = 0; $i < $ecLen; $i++) {
            foreach ($eccBlocks as $block) {
                $result[] = $block[$i];
            }
        }

        return $result;
    }

    private static function initGalois(): void
    {
        if (!empty(self::$exp)) {
            return;
        }
        self::$exp = array_fill(0, 512, 0);
        self::$log = array_fill(0, 256, 0);
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            self::$exp[$i] = $x;
            self::$log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }
        for ($i = 255; $i < 512; $i++) {
            self::$exp[$i] = self::$exp[$i - 255];
        }
    }

    private static function gfMul(int $a, int $b): int
    {
        if ($a === 0 || $b === 0) {
            return 0;
        }
        return self::$exp[self::$log[$a] + self::$log[$b]];
    }

    /**
     * @param array<int, int> $data
     * @return array<int, int>
     */
    private static function reedSolomon(array $data, int $ecLen): array
    {
        // Generator polynomial
        $gen = [1];
        for ($i = 0; $i < $ecLen; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            for ($j = 0; $j < count($gen); $j++) {
                $next[$j] ^= $gen[$j];
                $next[$j + 1] ^= self::gfMul($gen[$j], self::$exp[$i]);
            }
            $gen = $next;
        }

        $msg = array_merge($data, array_fill(0, $ecLen, 0));
        $dataLen = count($data);
        for ($i = 0; $i < $dataLen; $i++) {
            $coef = $msg[$i];
            if ($coef !== 0) {
                for ($j = 0; $j < count($gen); $j++) {
                    $msg[$i + $j] ^= self::gfMul($gen[$j], $coef);
                }
            }
        }

        return array_slice($msg, $dataLen);
    }

    /**
     * @param array<int, array<int, bool>> $m
     * @param array<int, array<int, bool>> $res
     */
    private static function placeFinderPattern(array &$m, array &$res, int $row, int $col, int $size): void
    {
        for ($r = -1; $r <= 7; $r++) {
            for ($c = -1; $c <= 7; $c++) {
                $rr = $row + $r;
                $cc = $col + $c;
                if ($rr < 0 || $rr >= $size || $cc < 0 || $cc >= $size) {
                    continue;
                }
                $inOuter = ($r >= 0 && $r <= 6 && ($c === 0 || $c === 6)) || ($c >= 0 && $c <= 6 && ($r === 0 || $r === 6));
                $inInner = ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4);
                $m[$rr][$cc] = $inOuter || $inInner;
                $res[$rr][$cc] = true;
            }
        }
    }

    /**
     * @param array<int, array<int, bool>> $m
     * @param array<int, array<int, bool>> $res
     */
    private static function placeAlignmentPatterns(array &$m, array &$res, int $version): void
    {
        $pos = self::ALIGN_POSITIONS[$version] ?? [];
        foreach ($pos as $r) {
            foreach ($pos as $c) {
                if ($res[$r][$c]) {
                    continue;
                }
                for ($dr = -2; $dr <= 2; $dr++) {
                    for ($dc = -2; $dc <= 2; $dc++) {
                        $dark = (max(abs($dr), abs($dc)) !== 1);
                        $m[$r + $dr][$c + $dc] = $dark;
                        $res[$r + $dr][$c + $dc] = true;
                    }
                }
            }
        }
    }

    /**
     * @param array<int, array<int, bool>> $m
     * @param array<int, array<int, bool>> $res
     */
    private static function placeTimingPatterns(array &$m, array &$res, int $size): void
    {
        for ($i = 8; $i < $size - 8; $i++) {
            $dark = ($i % 2) === 0;
            if (!$res[6][$i]) {
                $m[6][$i] = $dark;
                $res[6][$i] = true;
            }
            if (!$res[$i][6]) {
                $m[$i][6] = $dark;
                $res[$i][6] = true;
            }
        }
    }

    /**
     * @param array<int, array<int, bool>> $m
     * @param array<int, array<int, bool>> $res
     */
    private static function reserveFormatAndVersionAreas(array &$m, array &$res, int $size, int $version): void
    {
        for ($i = 0; $i < 9; $i++) {
            $res[8][$i] = true;
            $res[$i][8] = true;
        }
        for ($i = 0; $i < 8; $i++) {
            $res[8][$size - 1 - $i] = true;
            $res[$size - 1 - $i][8] = true;
        }
        // Dark module
        $m[$size - 8][8] = true;
        $res[$size - 8][8] = true;

        if ($version >= 7) {
            for ($r = 0; $r < 6; $r++) {
                for ($c = 0; $c < 3; $c++) {
                    $res[$r][$size - 11 + $c] = true;
                    $res[$size - 11 + $c][$r] = true;
                }
            }
        }
    }

    /**
     * @param array<int, array<int, bool>> $m
     * @param array<int, array<int, bool>> $res
     * @param array<int, int> $codewords
     */
    private static function placeDataBits(array &$m, array &$res, int $size, array $codewords): void
    {
        $bitIdx = 0;
        $totalBits = count($codewords) * 8;
        $up = true;

        for ($col = $size - 1; $col >= 1; $col -= 2) {
            if ($col === 6) {
                $col--;
            }
            for ($i = 0; $i < $size; $i++) {
                $row = $up ? ($size - 1 - $i) : $i;
                for ($dx = 0; $dx < 2; $dx++) {
                    $c = $col - $dx;
                    if ($res[$row][$c]) {
                        continue;
                    }
                    $bit = false;
                    if ($bitIdx < $totalBits) {
                        $byte = $codewords[intdiv($bitIdx, 8)];
                        $bit = (($byte >> (7 - ($bitIdx % 8))) & 1) === 1;
                    }
                    $m[$row][$c] = $bit;
                    $bitIdx++;
                }
            }
            $up = !$up;
        }
    }

    /**
     * @param array<int, array<int, bool>> $m
     * @param array<int, array<int, bool>> $res
     * @return array<int, array<int, bool>>
     */
    private static function applyMask(array $m, array $res, int $size, int $mask): array
    {
        $out = $m;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($res[$r][$c]) {
                    continue;
                }
                $invert = false;
                switch ($mask) {
                    case 0: $invert = (($r + $c) % 2) === 0; break;
                    case 1: $invert = ($r % 2) === 0; break;
                    case 2: $invert = ($c % 3) === 0; break;
                    case 3: $invert = (($r + $c) % 3) === 0; break;
                    case 4: $invert = ((intdiv($r, 2) + intdiv($c, 3)) % 2) === 0; break;
                    case 5: $invert = ((($r * $c) % 2) + (($r * $c) % 3)) === 0; break;
                    case 6: $invert = (((($r * $c) % 2) + (($r * $c) % 3)) % 2) === 0; break;
                    case 7: $invert = (((($r + $c) % 2) + (($r * $c) % 3)) % 2) === 0; break;
                }
                if ($invert) {
                    $out[$r][$c] = !$out[$r][$c];
                }
            }
        }
        return $out;
    }

    /**
     * @param array<int, array<int, bool>> $m
     */
    private static function writeFormatBits(array &$m, int $size, string $ecLevel, int $mask): void
    {
        $data = (self::EC_BITS[$ecLevel] << 3) | $mask;
        $rem = $data << 10;
        for ($i = 14; $i >= 10; $i--) {
            if (($rem >> $i) & 1) {
                $rem ^= (0x537 << ($i - 10));
            }
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;

        // Top-left horizontal & vertical copies
        for ($i = 0; $i <= 5; $i++) {
            $m[8][$i] = (($bits >> (14 - $i)) & 1) === 1;
        }
        $m[8][7] = (($bits >> 8) & 1) === 1;
        $m[8][8] = (($bits >> 7) & 1) === 1;
        $m[7][8] = (($bits >> 6) & 1) === 1;
        for ($i = 0; $i <= 5; $i++) {
            $m[5 - $i][8] = (($bits >> (5 - $i)) & 1) === 1;
        }

        // Bottom-left vertical & top-right horizontal copies
        for ($i = 0; $i < 7; $i++) {
            $m[$size - 1 - $i][8] = (($bits >> (14 - $i)) & 1) === 1;
        }
        for ($i = 0; $i < 8; $i++) {
            $m[8][$size - 8 + $i] = (($bits >> (7 - $i)) & 1) === 1;
        }
    }

    /**
     * @param array<int, array<int, bool>> $m
     */
    private static function writeVersionBits(array &$m, int $size, int $version): void
    {
        $rem = $version << 12;
        for ($i = 17; $i >= 12; $i--) {
            if (($rem >> $i) & 1) {
                $rem ^= (0x1F25 << ($i - 12));
            }
        }
        $bits = ($version << 12) | $rem;
        for ($i = 0; $i < 18; $i++) {
            $bit = (($bits >> $i) & 1) === 1;
            $r = intdiv($i, 3);
            $c = $size - 11 + ($i % 3);
            $m[$r][$c] = $bit;
            $m[$c][$r] = $bit;
        }
    }

    /**
     * @param array<int, array<int, bool>> $m
     */
    private static function penaltyScore(array $m, int $size): int
    {
        $score = 0;
        // Rule 1: consecutive modules in rows and cols
        for ($r = 0; $r < $size; $r++) {
            $run = 1;
            for ($c = 1; $c < $size; $c++) {
                if ($m[$r][$c] === $m[$r][$c - 1]) {
                    $run++;
                } else {
                    if ($run >= 5) {
                        $score += 3 + ($run - 5);
                    }
                    $run = 1;
                }
            }
            if ($run >= 5) {
                $score += 3 + ($run - 5);
            }
        }
        for ($c = 0; $c < $size; $c++) {
            $run = 1;
            for ($r = 1; $r < $size; $r++) {
                if ($m[$r][$c] === $m[$r - 1][$c]) {
                    $run++;
                } else {
                    if ($run >= 5) {
                        $score += 3 + ($run - 5);
                    }
                    $run = 1;
                }
            }
            if ($run >= 5) {
                $score += 3 + ($run - 5);
            }
        }

        // Rule 2: 2x2 blocks
        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                $v = $m[$r][$c];
                if ($m[$r][$c + 1] === $v && $m[$r + 1][$c] === $v && $m[$r + 1][$c + 1] === $v) {
                    $score += 3;
                }
            }
        }

        return $score;
    }
}
