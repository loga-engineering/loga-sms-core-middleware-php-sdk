<?php

namespace Loga\Sms\Auth;

use GuzzleHttp\ClientInterface;
use Loga\Sms\Exception\LogaSmsException;

final class TokenManager
{
    const LEGACY_TOKEN_PATH = '/oauth/v1/token';
    const EXPIRY_MARGIN_SECONDS = 60;

    private ClientInterface $http;
    private string $tokenUrl;
    private string $clientId;
    private string $clientSecret;
    private ?string $accessToken = null;
    private int $expiresAt = 0;

    public function __construct(ClientInterface $http, string $tokenUrl, string $clientId, string $clientSecret)
    {
        $this->http = $http;
        $this->tokenUrl = $tokenUrl;
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
    }

    public function getAccessToken(): string
    {
        $now = time();
        if ($this->accessToken !== null && $now < $this->expiresAt - self::EXPIRY_MARGIN_SECONDS) {
            return $this->accessToken;
        }

        $response = $this->http->request('POST', $this->tokenUrl, $this->requestOptions());
        $data = json_decode((string) $response->getBody(), true);
        if (!is_array($data) || empty($data['access_token'])) {
            throw new LogaSmsException('Token endpoint returned no access_token');
        }

        $this->accessToken = $data['access_token'];
        $this->expiresAt = $now + (int) ($data['expires_in'] ?? 0);
        return $this->accessToken;
    }

    public function invalidate(): void
    {
        $this->accessToken = null;
        $this->expiresAt = 0;
    }

    private function requestOptions(): array
    {
        if (substr(rtrim($this->tokenUrl), -strlen(self::LEGACY_TOKEN_PATH)) === self::LEGACY_TOKEN_PATH) {
            return [
                'form_params' => [
                    'grant_type' => 'client_credentials',
                    'clientId' => $this->clientId,
                    'clientSecret' => $this->clientSecret,
                ],
            ];
        }

        $credentials = rawurlencode($this->clientId) . ':' . rawurlencode($this->clientSecret);
        return [
            'form_params' => ['grant_type' => 'client_credentials'],
            'headers' => ['Authorization' => 'Basic ' . base64_encode($credentials)],
        ];
    }
}
