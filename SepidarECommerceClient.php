<?php

namespace App\Sepidar;

/** Sepidar API 112. Keep one instance per account and API URL. */
final class SepidarECommerceClient
{
    private string $baseUrl;
    private ?string $accessToken = null;
    private ?string $refreshToken = null;

    public function __construct(string $baseUrl)
    {
        $url = rtrim(trim($baseUrl), '/');
        if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $url)
            || strpbrk($url, '?#@') !== false) {
            throw new \InvalidArgumentException('Expected an HTTP(S) API base URL.');
        }
        $this->baseUrl = $url;
    }

    public function login(string $connectionCode): array
    {
        if (trim($connectionCode) === '') {
            return self::failure('ConnectionCode is required.');
        }
        return $this->exchange('Login', ['ConnectionCode' => trim($connectionCode)]);
    }

    /** An explicit refresh token can resume a session in a later process. */
    public function refresh(?string $refreshToken = null): array
    {
        return $this->exchange('Refresh', $this->refreshBody($refreshToken));
    }

    public function revoke(?string $refreshToken = null): array
    {
        $body = $this->refreshBody($refreshToken);
        if (!$body) {
            return self::failure('RefreshToken is required.');
        }
        $result = $this->request('Users/ECommerceRevoke', $body);
        if ($result['success'] && $body['RefreshToken'] === $this->refreshToken) {
            $this->accessToken = $this->refreshToken = null;
        }
        return $result;
    }

    private function refreshBody(?string $token): array
    {
        $token = trim($token ?? $this->refreshToken ?? '');
        return $token === '' ? [] : ['RefreshToken' => $token];
    }

    private function exchange(string $action, array $body): array
    {
        if (!$body) {
            return self::failure('RefreshToken is required.');
        }
        $result = $this->request('Users/ECommerce' . $action, $body);
        if (!$result['success']) {
            return $result;
        }
        $data = $result['data'];
        foreach (['AccessToken', 'RefreshToken'] as $key) {
            if (!is_string($data[$key] ?? null) || trim($data[$key]) === ''
                || preg_match('/[\r\n]/', $data[$key])) {
                return self::failure('Incomplete token response.', $result['status']);
            }
        }
        $this->accessToken = $data['AccessToken'];
        $this->refreshToken = $data['RefreshToken'];
        return $result;
    }

    public function getAuthenticatedHeaders(array $integration = []): array
    {
        if ($this->accessToken === null) {
            throw new \LogicException('Login or refresh required.');
        }
        $keys = ['IntegrationID', 'ArbitraryCode', 'EncArbitraryCode', 'GenerationVersion'];
        if ($integration && (count($integration) !== 4 || array_diff($keys, array_keys($integration)))) {
            throw new \InvalidArgumentException('Supply all four integration headers or none.');
        }
        foreach ($integration as $value) {
            if ((!is_string($value) && !is_int($value)) || trim((string) $value) === ''
                || preg_match('/[\r\n]/', (string) $value)) {
                throw new \InvalidArgumentException('Invalid integration header.');
            }
        }
        return ['Authorization' => 'Bearer ' . $this->accessToken] + $integration;
    }

    public function get(string $endpoint, array $integration = []): array
    {
        return $this->request($endpoint, null, $this->getAuthenticatedHeaders($integration));
    }

    public function post(string $endpoint, array $data, array $integration = []): array
    {
        return $this->request($endpoint, $data, $this->getAuthenticatedHeaders($integration));
    }

    private static function failure(string $message, int $status = 0): array
    {
        return ['success' => false, 'status' => $status, 'message' => $message];
    }

    private function request(string $endpoint, ?array $body, array $headers = []): array
    {
        $url = $this->baseUrl . '/' . ltrim($endpoint, '/');

        $curl = curl_init($url);
        $lines = ['Accept: application/json', 'Content-Type: application/json'];
        foreach ($headers as $key => $value) {
            $lines[] = "$key: $value";
        }
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => $lines,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        if ($body !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($body, JSON_THROW_ON_ERROR));
        }
        $raw = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        if ($raw === false) {
            return self::failure('Connection failed.');
        }
        $data = json_decode($raw, true);
        if ($status < 200 || $status >= 300) {
            return self::failure("HTTP $status", $status);
        }
        return ['success' => true, 'status' => $status, 'data' => $data];
    }
}
