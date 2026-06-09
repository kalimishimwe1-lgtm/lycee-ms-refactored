<?php
declare(strict_types=1);

/**
 * RFC 6238 TOTP (Time-based One-Time Password) — compact implementation for PHP 7.4+.
 */
final class Totp
{
    private const DIGITS = 6;
    private const PERIOD = 30;

    /** @var array<int, int> */
    private static array $base32Map = [
        'A' => 0, 'B' => 1, 'C' => 2, 'D' => 3, 'E' => 4, 'F' => 5, 'G' => 6, 'H' => 7,
        'I' => 8, 'J' => 9, 'K' => 10, 'L' => 11, 'M' => 12, 'N' => 13, 'O' => 14, 'P' => 15,
        'Q' => 16, 'R' => 17, 'S' => 18, 'T' => 19, 'U' => 20, 'V' => 21, 'W' => 22, 'X' => 23,
        'Y' => 24, 'Z' => 25, '2' => 26, '3' => 27, '4' => 28, '5' => 29, '6' => 30, '7' => 31,
    ];

    public static function randomSecret(int $bytes = 20): string
    {
        return self::base32Encode(random_bytes($bytes));
    }

    public static function provisioningUri(string $secret, string $account, string $issuer): string
    {
        $label = rawurlencode($issuer . ':' . $account);
        $issuerParam = rawurlencode($issuer);
        return 'otpauth://totp/' . $label . '?secret=' . rawurlencode($secret) . '&issuer=' . $issuerParam . '&digits=' . self::DIGITS . '&period=' . self::PERIOD;
    }

    public static function verify(string $secretB32, string $userCode, int $skewSteps = 1): bool
    {
        $code = preg_replace('/\s+/', '', $userCode);
        if (!is_string($code) || strlen($code) !== self::DIGITS || !ctype_digit($code)) {
            return false;
        }
        $key = self::base32Decode($secretB32);
        if ($key === '') {
            return false;
        }
        $time = (int) floor(time() / self::PERIOD);
        for ($i = -$skewSteps; $i <= $skewSteps; $i++) {
            if (hash_equals(self::hotp($key, $time + $i), $code)) {
                return true;
            }
        }
        return false;
    }

    private static function hotp(string $key, int $counter): string
    {
        $binCounter = pack('N*', 0, $counter);
        $hash = hash_hmac('sha1', $binCounter, $key, true);
        if ($hash === false || strlen($hash) < 20) {
            return str_repeat('0', self::DIGITS);
        }
        $offset = ord($hash[19]) & 0x0f;
        $code = (
            ((ord($hash[$offset]) & 0x7f) << 24) |
            ((ord($hash[$offset + 1]) & 0xff) << 16) |
            ((ord($hash[$offset + 2]) & 0xff) << 8) |
            (ord($hash[$offset + 3]) & 0xff)
        ) % 1000000;
        return str_pad((string) $code, self::DIGITS, '0', STR_PAD_LEFT);
    }

    private static function base32Encode(string $data): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $bits .= str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        $chunk = 5;
        $blen = strlen($bits);
        for ($i = 0; $i < $blen; $i += $chunk) {
            $part = substr($bits, $i, $chunk);
            if (strlen($part) < $chunk) {
                $part = str_pad($part, $chunk, '0');
            }
            $out .= $alphabet[bindec($part)];
        }
        return $out;
    }

    private static function base32Decode(string $b32): string
    {
        $b32 = strtoupper(preg_replace('/[^A-Z2-7]/', '', $b32) ?? '');
        if ($b32 === '') {
            return '';
        }
        $bits = '';
        $len = strlen($b32);
        for ($i = 0; $i < $len; $i++) {
            $c = $b32[$i];
            if (!isset(self::$base32Map[$c])) {
                return '';
            }
            $bits .= str_pad(decbin(self::$base32Map[$c]), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        $blen = strlen($bits);
        for ($i = 0; $i + 8 <= $blen; $i += 8) {
            $out .= chr((int) bindec(substr($bits, $i, 8)));
        }
        return $out;
    }
}
