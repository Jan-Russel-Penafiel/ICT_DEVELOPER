<?php

declare(strict_types=1);

namespace App\Libraries;

/**
 * Zero-dependency RFC 6238 / RFC 4226 Time-Based One-Time Password (TOTP) utility
 * compatible with Google Authenticator, FreeOTP, and Aegis.
 */
final class TotpVerifier
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function generateSecret(int $byteLength = 20): string
    {
        if ($byteLength < 16) {
            throw new \InvalidArgumentException('TOTP secret must be at least 128 bits (16 bytes).');
        }

        $bytes = random_bytes($byteLength);
        $bits = '';
        for ($i = 0; $i < $byteLength; $i++) {
            $bits .= str_pad(decbin(ord($bytes[$i])), 8, '0', STR_PAD_LEFT);
        }

        $secret = '';
        foreach (str_split($bits, 5) as $chunk) {
            $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            $secret .= self::BASE32_ALPHABET[bindec($chunk)];
        }

        return $secret;
    }

    public static function provisioningUri(string $accountEmail, string $secret, string $issuer = 'SKSU-IOMS'): string
    {
        $label = rawurlencode($issuer . ':' . $accountEmail);

        return sprintf(
            'otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=6&period=30',
            $label,
            rawurlencode($secret),
            rawurlencode($issuer)
        );
    }

    public static function verify(string $secret, string $code, int $window = 1, ?int $timestamp = null): bool
    {
        $code = trim($code);
        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $time = $timestamp ?? time();
        $counter = intdiv($time, 30);

        for ($offset = -$window; $offset <= $window; $offset++) {
            $expected = self::hotp($secret, $counter + $offset);
            if (hash_equals($expected, $code)) {
                return true;
            }
        }

        return false;
    }

    public static function currentCode(string $secret, ?int $timestamp = null): string
    {
        $counter = intdiv($timestamp ?? time(), 30);

        return self::hotp($secret, $counter);
    }

    private static function hotp(string $base32Secret, int $counter): string
    {
        $key = self::base32Decode($base32Secret);
        $binaryCounter = pack('N*', 0) . pack('N*', $counter);
        $hash = hash_hmac('sha1', $binaryCounter, $key, true);

        $offset = ord($hash[19]) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF)
        );

        return str_pad((string) ($truncated % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    private static function base32Decode(string $secret): string
    {
        $cleaned = strtoupper((string) preg_replace('/[^A-Za-z2-7]/', '', $secret));
        if ($cleaned === '') {
            throw new \InvalidArgumentException('Invalid Base32 TOTP secret.');
        }

        $bits = '';
        $length = strlen($cleaned);
        for ($i = 0; $i < $length; $i++) {
            $index = strpos(self::BASE32_ALPHABET, $cleaned[$i]);
            if ($index === false) {
                throw new \InvalidArgumentException('Invalid Base32 character in TOTP secret.');
            }
            $bits .= str_pad(decbin($index), 5, '0', STR_PAD_LEFT);
        }

        $output = '';
        foreach (str_split($bits, 8) as $byteBits) {
            if (strlen($byteBits) === 8) {
                $output .= chr(bindec($byteBits));
            }
        }

        return $output;
    }
}
