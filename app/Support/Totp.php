<?php

namespace App\Support;

/** RFC 6238 time-based one-time passwords (SHA-1, 6 digits, 30 s) with no external dependency. */
class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function secret(): string
    {
        $bytes = random_bytes(20);
        $bits = '';
        foreach (str_split($bytes) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        }

        return $out;
    }

    private static function decode(string $b32): string
    {
        $bits = '';
        foreach (str_split(strtoupper(preg_replace('/[^A-Z2-7]/i', '', $b32))) as $c) {
            $bits .= str_pad(decbin(strpos(self::ALPHABET, $c)), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }

        return $out;
    }

    public static function code(string $secret, int $step): string
    {
        $hash = hash_hmac('sha1', pack('N*', 0).pack('N*', $step), self::decode($secret), true);
        $o = ord($hash[19]) & 0x0F;
        $n = ((ord($hash[$o]) & 0x7F) << 24) | ((ord($hash[$o + 1]) & 0xFF) << 16) | ((ord($hash[$o + 2]) & 0xFF) << 8) | (ord($hash[$o + 3]) & 0xFF);

        return str_pad((string) ($n % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /** Returns the matched time step (to block replays) or null. Accepts ±1 step for clock drift. */
    public static function verify(string $secret, string $input, ?int $now = null): ?int
    {
        $input = preg_replace('/\D/', '', $input);
        if (strlen($input) !== 6) {
            return null;
        }
        $step = intdiv($now ?? time(), 30);
        for ($i = -1; $i <= 1; $i++) {
            if (hash_equals(self::code($secret, $step + $i), $input)) {
                return $step + $i;
            }
        }

        return null;
    }

    /** Inline SVG QR code for an otpauth URI, rendered server-side so the secret never leaves our server. */
    public static function qrSvg(string $uri): string
    {
        $renderer = new \BaconQrCode\Renderer\ImageRenderer(
            new \BaconQrCode\Renderer\RendererStyle\RendererStyle(200, 2),
            new \BaconQrCode\Renderer\Image\SvgImageBackEnd
        );

        return preg_replace('/^<\?xml[^>]*\?>\s*/', '', (new \BaconQrCode\Writer($renderer))->writeString($uri));
    }

    public static function uri(string $secret, string $email): string
    {
        $issuer = rawurlencode(config('app.name', 'Darb'));

        return "otpauth://totp/{$issuer}:".rawurlencode($email)."?secret={$secret}&issuer={$issuer}&digits=6&period=30";
    }
}
