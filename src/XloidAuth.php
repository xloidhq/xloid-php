<?php

declare(strict_types=1);

namespace Xloid\Sdk;

final class XloidAuth
{
    private string $accountsBaseUrl;
    private string $apisBaseUrl;

    public function __construct(
        private readonly string $clientId,
        private readonly string $redirectUri,
        string $accountsBaseUrl = 'https://accounts.xloid.com',
        string $apisBaseUrl = 'https://apis.xloid.com',
    ) {
        $this->accountsBaseUrl = rtrim($accountsBaseUrl, '/');
        $this->apisBaseUrl = rtrim($apisBaseUrl, '/');
    }

    /**
     * @param string[] $scopes
     */
    public function getAuthorizationUrl(
        string $codeChallenge,
        string $state,
        array $scopes = ['openid', 'profile', 'email'],
        ?string $nonce = null,
    ): string {
        $params = [
            'response_type' => 'code',
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'scope' => implode(' ', $scopes ?: ['openid', 'profile', 'email']),
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
            'state' => $state,
        ];
        if ($nonce !== null && $nonce !== '') {
            $params['nonce'] = $nonce;
        }
        return $this->accountsBaseUrl . '/oauth/authorize?' . http_build_query($params);
    }

    /**
     * @return array<string, mixed>
     */
    public function exchangeCode(string $code, string $codeVerifier): array
    {
        return $this->requestJson('POST', '/v1/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'code' => $code,
            'code_verifier' => $codeVerifier,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function refreshToken(string $refreshToken): array
    {
        return $this->requestJson('POST', '/v1/oauth/token', [
            'grant_type' => 'refresh_token',
            'client_id' => $this->clientId,
            'refresh_token' => $refreshToken,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getUserInfo(string $accessToken): array
    {
        return $this->requestJson('GET', '/v1/oauth/userinfo', null, [
            'Authorization: Bearer ' . $accessToken,
        ]);
    }

    public function revokeToken(string $refreshToken): void
    {
        $this->requestJson('POST', '/v1/oauth/revoke', [
            'token' => $refreshToken,
            'client_id' => $this->clientId,
        ]);
    }

    /**
     * @param array<string, mixed>|null $payload
     * @param string[] $extraHeaders
     * @return array<string, mixed>
     */
    private function requestJson(string $method, string $path, ?array $payload = null, array $extraHeaders = []): array
    {
        $ch = curl_init($this->apisBaseUrl . $path);
        $headers = array_merge(['Accept: application/json'], $extraHeaders);

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

        if ($payload !== null) {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_THROW_ON_ERROR));
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new XloidApiException(0, 'NETWORK_ERROR', $err ?: 'HTTP request failed');
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            $decoded = [];
        }

        if ($status < 200 || $status >= 300) {
            $errorObj = is_array($decoded['error'] ?? null) ? $decoded['error'] : [];
            throw new XloidApiException(
                $status,
                (string) ($errorObj['code'] ?? 'OAUTH_ERROR'),
                (string) ($errorObj['message'] ?? "OAuth request failed (HTTP {$status})"),
                isset($decoded['request_id']) ? (string) $decoded['request_id'] : null,
                $errorObj['details'] ?? null,
            );
        }

        return is_array($decoded['data'] ?? null) ? $decoded['data'] : $decoded;
    }
}
