<?php

declare(strict_types=1);

namespace Xloid\Sdk;

final class XloidClient
{
    private string $apisBaseUrl;
    private ?string $cachedToken = null;
    private int $tokenExpiresAt = 0;

    public function __construct(
        private readonly string $clientId,
        private readonly string $clientSecret,
        string $apisBaseUrl = 'https://apis.xloid.com',
    ) {
        $this->apisBaseUrl = rtrim($apisBaseUrl, '/');
    }

    public function getAccessToken(bool $forceRefresh = false): string
    {
        if (!$forceRefresh && $this->cachedToken !== null && time() < ($this->tokenExpiresAt - 60)) {
            return $this->cachedToken;
        }

        $data = $this->rawRequest('POST', '/v1/oauth/token', [
            'grant_type' => 'client_credentials',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
        ]);

        $token = (string) ($data['access_token'] ?? '');
        if ($token === '') {
            throw new XloidApiException(401, 'TOKEN_ERROR', 'Missing access_token in Xloid API response.');
        }

        $ttl = (int) ($data['expires_in'] ?? 3600);
        $this->cachedToken = $token;
        $this->tokenExpiresAt = time() + $ttl;
        return $token;
    }

    /**
     * @param array<string, mixed>|null $payload
     * @return array<string, mixed>
     */
    public function request(string $method, string $path, ?array $payload = null): array
    {
        $token = $this->getAccessToken();
        return $this->rawRequest($method, $path, $payload, [
            'Authorization: Bearer ' . $token,
        ]);
    }

    /** @return array<string, mixed> */
    public function ping(): array
    {
        return $this->request('GET', '/v1/ping');
    }

    /** @return array<string, mixed> */
    public function getSampleStatus(): array
    {
        return $this->request('GET', '/v1/sample/status');
    }

    /**
     * @param array<string, mixed>|null $payload
     * @param string[] $extraHeaders
     * @return array<string, mixed>
     */
    private function rawRequest(string $method, string $path, ?array $payload = null, array $extraHeaders = []): array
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

        if ($status < 200 || $status >= 300 || ($decoded['ok'] ?? true) === false) {
            $errorObj = is_array($decoded['error'] ?? null) ? $decoded['error'] : [];
            throw new XloidApiException(
                $status,
                (string) ($errorObj['code'] ?? 'API_ERROR'),
                (string) ($errorObj['message'] ?? "Xloid API request failed (HTTP {$status})"),
                isset($decoded['request_id']) ? (string) $decoded['request_id'] : null,
                $errorObj['details'] ?? null,
            );
        }

        return is_array($decoded['data'] ?? null) ? $decoded['data'] : $decoded;
    }
}
