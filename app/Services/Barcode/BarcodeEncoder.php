<?php

declare(strict_types=1);

namespace App\Services\Barcode;

/**
 * Real standards-compliant 1D Barcode encoder returning binary bar patterns ('1' = bar, '0' = space).
 * Supports: EAN-13, EAN-8, UPC-A, UPC-E, Code 128, Code 39, Code 93, ITF-14, Codabar, Interleaved 2 of 5.
 */
final class BarcodeEncoder
{
    /** @var array<int, string> */
    public const SUPPORTED_FORMATS = [
        'EAN-13', 'EAN-8', 'UPC-A', 'UPC-E', 'Code 128',
        'Code 39', 'Code 93', 'ITF-14', 'Codabar', 'ITF',
    ];

    /** @var array<int, string> */
    private const EAN_L = ['0001101','0011001','0010011','0111101','0100011','0110001','0101111','0111011','0110111','0001011'];
    /** @var array<int, string> */
    private const EAN_G = ['0100111','0110011','0011011','0100001','0011101','0111001','0000101','0010001','0001001','0010111'];
    /** @var array<int, string> */
    private const EAN_R = ['1110010','1100110','1101100','1000010','1011100','1001110','1010000','1000100','1001000','1110100'];
    /** @var array<int, string> */
    private const EAN_PARITY = ['LLLLLL','LLGLGG','LLGGLG','LLGGGL','LGLLGG','LGGLLG','LGGGLL','LGLGLG','LGLGGL','LGGLGL'];

    /** @var array<string, string> */
    private const CODE39 = [
        '0'=>'nnnwwnwnn','1'=>'wnnwnnnnw','2'=>'nnwwnnnnw','3'=>'wnwwnnnnn','4'=>'nnnwwnnnw',
        '5'=>'wnnwwnnnn','6'=>'nnwwwnnnn','7'=>'nnnwnnwnw','8'=>'wnnwnnwnn','9'=>'nnwwnnwnn',
        'A'=>'wnnnnwnnw','B'=>'nnwnnwnnw','C'=>'wnwnnwnnn','D'=>'nnnnwwnnw','E'=>'wnnnwwnnn',
        'F'=>'nnwnwwnnn','G'=>'nnnnnwwnw','H'=>'wnnnnwwnn','I'=>'nnwnnwwnn','J'=>'nnnnwwwnn',
        'K'=>'wnnnnnnww','L'=>'nnwnnnnww','M'=>'wnwnnnnwn','N'=>'nnnnwnnww','O'=>'wnnnwnnwn',
        'P'=>'nnwnwnnwn','Q'=>'nnnnnnwww','R'=>'wnnnnnwwn','S'=>'nnwnnnwwn','T'=>'nnnnwnwwn',
        'U'=>'wwnnnnnnw','V'=>'nwwnnnnnw','W'=>'wwwnnnnnn','X'=>'nwnnwnnnw','Y'=>'wwnnwnnnn',
        'Z'=>'nwwnwnnnn','-'=>'nwnnnnwnw','.'=>'wwnnnnwnn',' '=>'nwwnnnwnn','$'=>'nwnwnwnnn',
        '/'=>'nwnwnnnwn','+'=>'nwnnnwnwn','%'=>'nnnwnwnwn','*'=>'nwnnwnwnn',
    ];

    /** @var array<string, string> */
    private const CODE93 = [
        '0'=>'100010100','1'=>'101001000','2'=>'101000100','3'=>'101000010','4'=>'100101000',
        '5'=>'100100100','6'=>'100100010','7'=>'101010000','8'=>'100010010','9'=>'100001010',
        'A'=>'110101000','B'=>'110100100','C'=>'110100010','D'=>'110010100','E'=>'110010010',
        'F'=>'110001010','G'=>'101101000','H'=>'101100100','I'=>'101100010','J'=>'100110100',
        'K'=>'100011010','L'=>'101011000','M'=>'101001100','N'=>'101000110','O'=>'100101100',
        'P'=>'100010110','Q'=>'110110100','R'=>'110110010','S'=>'110101100','T'=>'110100110',
        'U'=>'110010110','V'=>'110011010','W'=>'101101100','X'=>'101100110','Y'=>'100110110',
        'Z'=>'100111010','-'=>'100101110','.'=>'111010100',' '=>'111010010','$'=>'111001010',
        '/'=>'101101110','+'=>'101110110','%'=>'110101110',
    ];

    /** @var array<int, string> */
    private const ITF_DIGITS = ['nnwwn','wnnnw','nwnnw','wwnnn','nnwnw','wnwnn','nwwnn','nnnww','wnnwn','nwnwn'];

    /** @var array<string, string> */
    private const CODABAR = [
        '0'=>'101010011','1'=>'101011001','2'=>'101001011','3'=>'110010101','4'=>'101101001',
        '5'=>'110101001','6'=>'100101011','7'=>'100101101','8'=>'100110101','9'=>'110100101',
        '-'=>'101001101','$'=>'101100101',':'=>'1101011011','/'=>'1101101011','.'=>'1101101101',
        '+'=>'1011011011','A'=>'1011001001','B'=>'1001001011','C'=>'1010010011','D'=>'1010011001',
    ];

    /** @var array<int, string> */
    private const CODE128_PATTERNS = [
        '11011001100','11001101100','11001100110','10010011000','10010001100','10001001100','10011001000','10011000100','10001100100','11001001000',
        '11001000100','11000100100','10110011100','10011011100','10011001110','10111001100','10011101100','10011100110','11001110010','11001011100',
        '11001001110','11011100100','11001110100','11101101110','11101001100','11100101100','11100100110','11101100100','11100110100','11100110010',
        '11011011000','11011000110','11000110110','10100011000','10001011000','10001000110','10110001000','10001101000','10001100010','11010001000',
        '11000101000','11000100010','10110111000','10110001110','10001101110','10111011000','10111000110','10001110110','11101110110','11010001110',
        '11000101110','11011101000','11011100010','11011101110','11101011000','11101000110','11100010110','11101101000','11101100010','11100011010',
        '11101111010','11001000010','11110001010','10100110000','10100001100','10010110000','10010000110','10000101100','10000100110','10110010000',
        '10110000100','10011010000','10011000010','10000110100','10000110010','11000010010','11001010000','11110111010','11000010100','10001111010',
        '10100111100','10010111100','10010011110','10111100100','10011110100','10011110010','11110100100','11110010100','11110010010','11011011110',
        '11011110110','11110110110','10101111000','10100011110','10001011110','10111101000','10111100010','11110101000','11110100010','10111011110',
        '10111101110','11101011110','11110101110','11010000100','11010010000','11010011100','1100011101011',
    ];

    /**
     * @return array{pattern: string, display: string, format: string}
     */
    public static function encode(string $format, string $data): array
    {
        $fmt = strtoupper(trim($format));
        $data = trim($data);

        switch ($fmt) {
            case 'EAN-13':
            case 'EAN13':
                return self::encodeEan13($data);
            case 'EAN-8':
            case 'EAN8':
                return self::encodeEan8($data);
            case 'UPC-A':
            case 'UPCA':
                return self::encodeUpcA($data);
            case 'UPC-E':
            case 'UPCE':
                return self::encodeUpcE($data);
            case 'CODE 128':
            case 'CODE128':
                return self::encodeCode128($data);
            case 'CODE 39':
            case 'CODE39':
                return self::encodeCode39($data);
            case 'CODE 93':
            case 'CODE93':
                return self::encodeCode93($data);
            case 'ITF-14':
            case 'ITF14':
                return self::encodeItf14($data);
            case 'CODABAR':
                return self::encodeCodabar($data);
            case 'ITF':
            case 'INTERLEAVED 2 OF 5':
                return self::encodeItf($data);
            default:
                throw new \InvalidArgumentException("Unsupported barcode format: {$format}");
        }
    }

    public static function gs1CheckDigit(string $digits): string
    {
        $sum = 0;
        $len = strlen($digits);
        for ($i = 0; $i < $len; $i++) {
            $digit = (int) $digits[$len - 1 - $i];
            $sum += ($i % 2 === 0) ? ($digit * 3) : $digit;
        }
        return (string) ((10 - ($sum % 10)) % 10);
    }

    /**
     * @return array{pattern: string, display: string, format: string}
     */
    private static function encodeEan13(string $data): array
    {
        if (!preg_match('/^\d{12,13}$/', $data)) {
            throw new \InvalidArgumentException('EAN-13 requires 12 or 13 digits.');
        }
        $check = self::gs1CheckDigit(substr($data, 0, 12));
        if (strlen($data) === 13 && $data[12] !== $check) {
            throw new \InvalidArgumentException("Invalid EAN-13 check digit (expected {$check}).");
        }
        $full = substr($data, 0, 12) . $check;
        $parity = self::EAN_PARITY[(int) $full[0]];
        $p = '101';
        for ($i = 1; $i <= 6; $i++) {
            $d = (int) $full[$i];
            $p .= $parity[$i - 1] === 'L' ? self::EAN_L[$d] : self::EAN_G[$d];
        }
        $p .= '01010';
        for ($i = 7; $i <= 12; $i++) {
            $p .= self::EAN_R[(int) $full[$i]];
        }
        $p .= '101';
        return ['pattern' => $p, 'display' => $full, 'format' => 'EAN-13'];
    }

    /**
     * @return array{pattern: string, display: string, format: string}
     */
    private static function encodeEan8(string $data): array
    {
        if (!preg_match('/^\d{7,8}$/', $data)) {
            throw new \InvalidArgumentException('EAN-8 requires 7 or 8 digits.');
        }
        $check = self::gs1CheckDigit(substr($data, 0, 7));
        if (strlen($data) === 8 && $data[7] !== $check) {
            throw new \InvalidArgumentException("Invalid EAN-8 check digit (expected {$check}).");
        }
        $full = substr($data, 0, 7) . $check;
        $p = '101';
        for ($i = 0; $i < 4; $i++) {
            $p .= self::EAN_L[(int) $full[$i]];
        }
        $p .= '01010';
        for ($i = 4; $i < 8; $i++) {
            $p .= self::EAN_R[(int) $full[$i]];
        }
        $p .= '101';
        return ['pattern' => $p, 'display' => $full, 'format' => 'EAN-8'];
    }

    /**
     * @return array{pattern: string, display: string, format: string}
     */
    private static function encodeUpcA(string $data): array
    {
        if (!preg_match('/^\d{11,12}$/', $data)) {
            throw new \InvalidArgumentException('UPC-A requires 11 or 12 digits.');
        }
        $check = self::gs1CheckDigit(substr($data, 0, 11));
        if (strlen($data) === 12 && $data[11] !== $check) {
            throw new \InvalidArgumentException("Invalid UPC-A check digit (expected {$check}).");
        }
        $full = substr($data, 0, 11) . $check;
        $ean = self::encodeEan13('0' . $full);
        return ['pattern' => $ean['pattern'], 'display' => $full, 'format' => 'UPC-A'];
    }

    /**
     * @return array{pattern: string, display: string, format: string}
     */
    private static function encodeUpcE(string $data): array
    {
        if (!preg_match('/^\d{7,8}$/', $data)) {
            throw new \InvalidArgumentException('UPC-E requires 7 or 8 digits (starting with 0 or 1).');
        }
        $body = strlen($data) === 8 ? substr($data, 0, 7) : $data;
        if ($body[0] !== '0' && $body[0] !== '1') {
            throw new \InvalidArgumentException('UPC-E must start with 0 or 1.');
        }
        $check = self::gs1CheckDigit($body);
        $full = $body . $check;
        $p = '101';
        for ($i = 1; $i <= 6; $i++) {
            $d = (int) $full[$i];
            $p .= ($i % 2 === 0) ? self::EAN_G[$d] : self::EAN_L[$d];
        }
        $p .= '010101';
        return ['pattern' => $p, 'display' => $full, 'format' => 'UPC-E'];
    }

    /**
     * @return array{pattern: string, display: string, format: string}
     */
    private static function encodeCode128(string $data): array
    {
        if ($data === '') {
            throw new \InvalidArgumentException('Code 128 data cannot be empty.');
        }
        $codes = [104]; // Start B
        $checksum = 104;
        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $ord = ord($data[$i]);
            if ($ord < 32 || $ord > 126) {
                throw new \InvalidArgumentException('Code 128B supports printable ASCII characters only (32–126).');
            }
            $val = $ord - 32;
            $codes[] = $val;
            $checksum += $val * ($i + 1);
        }
        $codes[] = $checksum % 103;
        $codes[] = 106; // Stop

        $pattern = '';
        foreach ($codes as $c) {
            $pattern .= self::CODE128_PATTERNS[$c];
        }
        return ['pattern' => $pattern, 'display' => $data, 'format' => 'Code 128'];
    }

    /**
     * @return array{pattern: string, display: string, format: string}
     */
    private static function encodeCode39(string $data): array
    {
        $upper = strtoupper($data);
        if ($upper === '' || !preg_match('/^[0-9A-Z\-. $\/+%]+$/', $upper)) {
            throw new \InvalidArgumentException('Code 39 supports 0-9, A-Z, space, and -.$/+%.');
        }
        $full = '*' . $upper . '*';
        $pattern = '';
        for ($i = 0; $i < strlen($full); $i++) {
            $seq = self::CODE39[$full[$i]];
            for ($j = 0; $j < 9; $j++) {
                $bar = ($j % 2 === 0) ? '1' : '0';
                $pattern .= str_repeat($bar, $seq[$j] === 'w' ? 2 : 1);
            }
            $pattern .= '0';
        }
        return ['pattern' => rtrim($pattern, '0'), 'display' => $upper, 'format' => 'Code 39'];
    }

    /**
     * @return array{pattern: string, display: string, format: string}
     */
    private static function encodeCode93(string $data): array
    {
        $upper = strtoupper($data);
        if ($upper === '' || !preg_match('/^[0-9A-Z\-. $\/+%]+$/', $upper)) {
            throw new \InvalidArgumentException('Code 93 supports 0-9, A-Z, space, and -.$/+%.');
        }
        $keys = array_keys(self::CODE93);
        $values = [];
        for ($i = 0; $i < strlen($upper); $i++) {
            $pos = array_search($upper[$i], $keys, true);
            $values[] = (int) $pos;
        }
        // Check characters C and K
        $cSum = 0;
        $w = 1;
        for ($i = count($values) - 1; $i >= 0; $i--) {
            $cSum += $values[$i] * $w;
            $w = ($w === 20) ? 1 : $w + 1;
        }
        $values[] = $cSum % 47;

        $kSum = 0;
        $w = 1;
        for ($i = count($values) - 1; $i >= 0; $i--) {
            $kSum += $values[$i] * $w;
            $w = ($w === 15) ? 1 : $w + 1;
        }
        $values[] = $kSum % 47;

        $pattern = '101011110'; // Start
        foreach ($values as $v) {
            $pattern .= self::CODE93[$keys[$v]] ?? '100010100';
        }
        $pattern .= '1010111101'; // Stop + termination bar
        return ['pattern' => $pattern, 'display' => $upper, 'format' => 'Code 93'];
    }

    /**
     * @return array{pattern: string, display: string, format: string}
     */
    private static function encodeItf14(string $data): array
    {
        if (!preg_match('/^\d{13,14}$/', $data)) {
            throw new \InvalidArgumentException('ITF-14 requires 13 or 14 digits.');
        }
        $check = self::gs1CheckDigit(substr($data, 0, 13));
        if (strlen($data) === 14 && $data[13] !== $check) {
            throw new \InvalidArgumentException("Invalid ITF-14 check digit (expected {$check}).");
        }
        $full = substr($data, 0, 13) . $check;
        $res = self::encodeItf($full);
        $res['format'] = 'ITF-14';
        return $res;
    }

    /**
     * @return array{pattern: string, display: string, format: string}
     */
    private static function encodeItf(string $data): array
    {
        if (!preg_match('/^\d+$/', $data)) {
            throw new \InvalidArgumentException('Interleaved 2 of 5 requires digits only.');
        }
        if ((strlen($data) % 2) !== 0) {
            $data = '0' . $data;
        }
        $p = '1010';
        for ($i = 0; $i < strlen($data); $i += 2) {
            $b = self::ITF_DIGITS[(int) $data[$i]];
            $s = self::ITF_DIGITS[(int) $data[$i + 1]];
            for ($j = 0; $j < 5; $j++) {
                $p .= str_repeat('1', $b[$j] === 'w' ? 2 : 1);
                $p .= str_repeat('0', $s[$j] === 'w' ? 2 : 1);
            }
        }
        $p .= '1101';
        return ['pattern' => $p, 'display' => $data, 'format' => 'ITF'];
    }

    /**
     * @return array{pattern: string, display: string, format: string}
     */
    private static function encodeCodabar(string $data): array
    {
        $upper = strtoupper($data);
        if ($upper === '' || !preg_match('/^[0-9\-$:\/.+ABCD]+$/', $upper)) {
            throw new \InvalidArgumentException('Codabar supports 0-9, -$:/ .+, and A-D.');
        }
        if (!in_array($upper[0], ['A', 'B', 'C', 'D'], true)) {
            $upper = 'A' . $upper . 'A';
        }
        $p = '';
        for ($i = 0; $i < strlen($upper); $i++) {
            $p .= self::CODABAR[$upper[$i]] . '0';
        }
        return ['pattern' => rtrim($p, '0'), 'display' => $upper, 'format' => 'Codabar'];
    }
}
