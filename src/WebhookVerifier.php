<?php

declare(strict_types=1);

namespace Xloid\Sdk;

final class WebhookVerifier
{
    public static function verify(
        string $secret,
        string $timestamp,
        string $rawBody,
        string $signatureHex,
        int $toleranceSeconds = 300,
    ): bool {
        if (!ctype_digit($timestamp)) {
            return false;
        }
        $ts = (int) $timestamp;
        if (abs(time() - $ts) > $toleranceSeconds) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        return hash_equals($expected, strtolower(trim($signatureHex)));
    }
}
