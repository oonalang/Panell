<?php
declare(strict_types=1);

namespace App\Libraries;

/**
 * Signed v2 license leases for the native SHAI editions.
 * Keeps legacy /connect clients unchanged; the private key is never stored in Git.
 */
final class PanelLeaseV2
{
    public const EXPECTED_KEY_ID = '0852889cfc586045360d90b2576a0e1553419397fa20580eb42d4312de0b419f';
    public const SECONDS = 180;

    public static function signingKey(): array
    {
        $path = trim((string) env('SHAI_V2_PRIVATE_KEY_PATH', ''));
        if ($path === '' || ! is_file($path) || ! is_readable($path)) {
            throw new \RuntimeException('Signed license key is not configured');
        }
        $pem = @file_get_contents($path);
        $private = $pem === false ? false : openssl_pkey_get_private($pem);
        if ($private === false) {
            throw new \RuntimeException('Signed license key cannot be opened');
        }
        $details = openssl_pkey_get_details($private);
        if (! is_array($details) || ($details['type'] ?? null) !== OPENSSL_KEYTYPE_RSA
            || ($details['bits'] ?? 0) < 3072 || empty($details['key'])) {
            throw new \RuntimeException('Signed license key must be RSA 3072+');
        }
        $encoded = preg_replace('/-----[^-]+-----|\s+/', '', (string) $details['key']);
        $der = $encoded === null ? false : base64_decode($encoded, true);
        if ($der === false || ! hash_equals(self::EXPECTED_KEY_ID, hash('sha256', $der))) {
            throw new \RuntimeException('Signing key does not match the deployed native client');
        }
        return [$private, self::EXPECTED_KEY_ID];
    }

    public static function issue(
        string $game,
        string $build,
        string $userKey,
        string $serial,
        string $nonce,
        int $expires,
        array $signingKey
    ): array {
        if ($game !== 'CODMGR' || $build !== '1'
            || ! preg_match('/^[0-9a-f]{64}$/D', $nonce)
            || ! preg_match('/^[A-Za-z0-9-]{8,64}$/D', $serial)
            || $userKey === '' || strlen($userKey) > 128
            || preg_match('/[\x00-\x1f\x7f|]/', $userKey)) {
            throw new \InvalidArgumentException('Malformed signed license request');
        }
        $now = time();
        $until = min($now + self::SECONDS, $expires);
        if ($until <= $now) {
            throw new \RuntimeException('License expired');
        }
        // Existing panel keys do not encode Free/Premium tiers, so retain full
        // feature access for an otherwise valid key.
        $payload = implode('|', [
            'v2', $game, $build, $userKey, $serial, $nonce,
            (string) $now, (string) $until, (string) $expires,
            '7', $signingKey[1]
        ]);
        $signature = '';
        if (! openssl_sign($payload, $signature, $signingKey[0], OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('License signing failed');
        }
        return [
            'status' => true,
            'data' => [
                'payload' => $payload,
                'sig' => base64_encode($signature),
            ],
        ];
    }
}
