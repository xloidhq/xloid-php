<?php

declare(strict_types=1);

namespace Xloid\Sdk;

final class Pkce
{
    /**
     * @return array{code_verifier: string, code_challenge: string, code_challenge_method: string, state: string}
     */
    public static function generate(): array
    {
        $verifier = self::base64UrlEncode(random_bytes(48));
        $challenge = self::base64UrlEncode(hash('sha256', $verifier, true));
        $state = self::base64UrlEncode(random_bytes(24));

        return [
            'code_verifier' => $verifier,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
            'state' => $state,
        ];
    }

    private static function base64UrlEncode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
