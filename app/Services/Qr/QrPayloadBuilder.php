<?php

declare(strict_types=1);

namespace App\Services\Qr;

use App\Helpers\Url;

/**
 * Builds standards-compliant QR payloads for all 18 supported types.
 * Note: File-type QR codes represent URLs pointing to permitted external storage,
 * never files hosted on InfinityFree.
 */
final class QrPayloadBuilder
{
    /** @var array<int, string> */
    public const SUPPORTED_TYPES = [
        'url', 'text', 'pdf', 'image', 'video', 'audio', 'document',
        'wifi', 'vcard', 'email', 'phone', 'sms', 'geo', 'whatsapp',
        'social', 'event', 'menu', 'app',
    ];

    /**
     * @param array<string, mixed> $input
     */
    public static function build(string $type, array $input): string
    {
        $type = strtolower(trim($type));
        if (!in_array($type, self::SUPPORTED_TYPES, true)) {
            throw new \InvalidArgumentException("Unsupported QR type: {$type}");
        }

        switch ($type) {
            case 'url':
            case 'pdf':
            case 'image':
            case 'video':
            case 'audio':
            case 'document':
            case 'social':
            case 'menu':
            case 'app':
                $url = trim((string) ($input['url'] ?? $input['content'] ?? ''));
                if (!Url::isSafeExternalUrl($url)) {
                    throw new \InvalidArgumentException('A valid http:// or https:// destination URL is required.');
                }
                return $url;

            case 'text':
                $text = trim((string) ($input['text'] ?? $input['content'] ?? ''));
                if ($text === '') {
                    throw new \InvalidArgumentException('Text content cannot be empty.');
                }
                return $text;

            case 'wifi':
                $ssid = self::escapeWifi(trim((string) ($input['ssid'] ?? '')));
                $password = self::escapeWifi((string) ($input['wifi_password'] ?? ''));
                $enc = strtoupper(trim((string) ($input['encryption'] ?? 'WPA')));
                if (!in_array($enc, ['WPA', 'WEP', 'NOPASS'], true)) {
                    $enc = 'WPA';
                }
                $hidden = !empty($input['hidden']) ? 'true' : 'false';
                if ($ssid === '') {
                    throw new \InvalidArgumentException('Wi-Fi SSID is required.');
                }
                return "WIFI:T:{$enc};S:{$ssid};P:{$password};H:{$hidden};;";

            case 'vcard':
                $name = trim((string) ($input['full_name'] ?? $input['name'] ?? ''));
                if ($name === '') {
                    throw new \InvalidArgumentException('Contact full name is required.');
                }
                $org = trim((string) ($input['organization'] ?? ''));
                $tel = trim((string) ($input['phone'] ?? ''));
                $email = trim((string) ($input['email'] ?? ''));
                $url = trim((string) ($input['url'] ?? ''));
                $lines = [
                    'BEGIN:VCARD',
                    'VERSION:3.0',
                    'FN:' . $name,
                    'N:' . $name . ';;;;',
                ];
                if ($org !== '') {
                    $lines[] = 'ORG:' . $org;
                }
                if ($tel !== '') {
                    $lines[] = 'TEL;TYPE=CELL:' . $tel;
                }
                if ($email !== '') {
                    $lines[] = 'EMAIL:' . $email;
                }
                if ($url !== '' && Url::isSafeExternalUrl($url)) {
                    $lines[] = 'URL:' . $url;
                }
                $lines[] = 'END:VCARD';
                return implode("\r\n", $lines);

            case 'email':
                $to = trim((string) ($input['email'] ?? $input['to'] ?? ''));
                if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
                    throw new \InvalidArgumentException('Valid recipient email is required.');
                }
                $subject = rawurlencode(trim((string) ($input['subject'] ?? '')));
                $body = rawurlencode(trim((string) ($input['body'] ?? '')));
                $query = [];
                if ($subject !== '') {
                    $query[] = 'subject=' . $subject;
                }
                if ($body !== '') {
                    $query[] = 'body=' . $body;
                }
                return 'mailto:' . $to . (!empty($query) ? '?' . implode('&', $query) : '');

            case 'phone':
                $phone = preg_replace('/[^0-9+]/', '', (string) ($input['phone'] ?? ''));
                if (!is_string($phone) || $phone === '') {
                    throw new \InvalidArgumentException('Valid phone number is required.');
                }
                return 'tel:' . $phone;

            case 'sms':
                $phone = preg_replace('/[^0-9+]/', '', (string) ($input['phone'] ?? ''));
                if (!is_string($phone) || $phone === '') {
                    throw new \InvalidArgumentException('Valid SMS phone number is required.');
                }
                $msg = trim((string) ($input['message'] ?? ''));
                return "SMSTO:{$phone}:{$msg}";

            case 'geo':
                $lat = trim((string) ($input['lat'] ?? ''));
                $lng = trim((string) ($input['lng'] ?? ''));
                if (!is_numeric($lat) || !is_numeric($lng)) {
                    throw new \InvalidArgumentException('Numeric latitude and longitude are required.');
                }
                return "geo:{$lat},{$lng}";

            case 'whatsapp':
                $phone = preg_replace('/[^0-9]/', '', (string) ($input['phone'] ?? ''));
                if (!is_string($phone) || $phone === '') {
                    throw new \InvalidArgumentException('Valid WhatsApp number (with country code) is required.');
                }
                $msg = trim((string) ($input['message'] ?? ''));
                return 'https://wa.me/' . $phone . ($msg !== '' ? '?text=' . rawurlencode($msg) : '');

            case 'event':
                $summary = trim((string) ($input['summary'] ?? ''));
                $start = preg_replace('/[^0-9TZ]/', '', strtoupper((string) ($input['dtstart'] ?? '')));
                $end = preg_replace('/[^0-9TZ]/', '', strtoupper((string) ($input['dtend'] ?? '')));
                $location = trim((string) ($input['location'] ?? ''));
                if ($summary === '' || $start === '') {
                    throw new \InvalidArgumentException('Event summary and start time (YYYYMMDDTHHMMSSZ) are required.');
                }
                $lines = [
                    'BEGIN:VEVENT',
                    'SUMMARY:' . $summary,
                    'DTSTART:' . $start,
                ];
                if ($end !== '') {
                    $lines[] = 'DTEND:' . $end;
                }
                if ($location !== '') {
                    $lines[] = 'LOCATION:' . $location;
                }
                $lines[] = 'END:VEVENT';
                return implode("\r\n", $lines);
        }

        throw new \InvalidArgumentException('Unhandled QR payload type.');
    }

    private static function escapeWifi(string $value): string
    {
        return str_replace(['\\', ';', ',', ':'], ['\\\\', '\;', '\,', '\:'], $value);
    }
}
