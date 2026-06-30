<?php

namespace Loga\Sms;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Loga\Sms\Models\SmsPriority;
use Loga\Sms\Models\SMSSendResponse;
use Loga\Sms\Models\SmsStatusResponse;

class LogaSmsClient
{
    private $client;
    private $clientId;
    private $clientSecret;
    private $apiKey;
    private $baseUrl;
    private $accessToken;
    private $tokenExpiresAt = 0;
    private $defaultSenderName;
    private $defaultCallbackUrl;
    private $timeout;

    public function __construct(
        ?string $clientId = null,
        ?string $clientSecret = null,
        ?string $apiKey = null,
        ?string $baseUrl = null,
        ?string $defaultSenderName = null,
        ?string $defaultCallbackUrl = null,
        ?int    $timeout = null
    )
    {
        $this->clientId = $clientId ?? getenv('LOGA_SMS_CLIENT_ID');
        $this->clientSecret = $clientSecret ?? getenv('LOGA_SMS_CLIENT_SECRET');
        $this->apiKey = $apiKey ?? getenv('LOGA_SMS_API_KEY');
        $this->baseUrl = rtrim($baseUrl ?? getenv('LOGA_SMS_BASE_URL') ?: 'https://api.sms.loga-apps.com', '/');
        $this->defaultSenderName = $defaultSenderName ?? getenv('LOGA_SMS_DEFAULT_SENDER_NAME');
        $this->defaultCallbackUrl = $defaultCallbackUrl ?? getenv('LOGA_SMS_DEFAULT_CALLBACK_URL');
        $this->timeout = $timeout ?? 30;

        if (!$this->apiKey) {
            throw new \Exception('LOGA SMS API Key is required');
        }

        $this->client = new Client([
            'base_uri' => $this->baseUrl,
            'timeout' => $this->timeout,
            'headers' => [
                'Content-Type' => 'application/json',
            ],
        ]);
    }

    private function ensureAuthenticated()
    {
        $now = time();
        if ($this->accessToken && $now < $this->tokenExpiresAt - 60) {
            return;
        }

        if (!$this->clientId || !$this->clientSecret) {
            return;
        }

        $response = $this->client->post('/oauth/v1/token', [
            'form_params' => [
                'grant_type' => 'client_credentials',
                'clientId' => $this->clientId,
                'clientSecret' => $this->clientSecret,
            ],
            'headers' => [
                'Content-Type' => 'application/x-www-form-urlencoded',
            ],
        ]);

        $data = json_decode($response->getBody()->getContents(), true);
        $this->accessToken = $data['access_token'];
        $this->tokenExpiresAt = $now + $data['expires_in'];
    }

    private function invalidateToken()
    {
        $this->accessToken = null;
        $this->tokenExpiresAt = 0;
    }

    private function attemptSend(
        string  $to,
        string  $message,
        string  $priority,
        ?string $senderName = null,
        ?string $callbackUrl = null,
        ?string $idempotencyKey = null
    ): SMSSendResponse
    {
        $this->ensureAuthenticated();

        $json = [
            'receiverAddress' => $to,
            'message' => $message,
            'priority' => $priority,
        ];

        $json['senderName'] = $senderName ?? $this->defaultSenderName;
        $json['callbackUrl'] = $callbackUrl ?? $this->defaultCallbackUrl;

        $json = array_filter($json, function ($value) {
            return $value !== null;
        });

        $headers = [
            'Idempotency-Key' => $idempotencyKey ?? bin2hex(random_bytes(16)),
            'X-API-KEY' => $this->apiKey,
        ];

        if ($this->accessToken) {
            $headers['Authorization'] = 'Bearer ' . $this->accessToken;
        }

        $response = $this->client->post('/api/smsmessaging/v1/outbound/send', [
            'json' => $json,
            'headers' => $headers
        ]);

        $data = json_decode($response->getBody()->getContents(), true);
        return new SMSSendResponse($data);
    }

    public function send(
        string $to,
        string $message,
        string $priority = SmsPriority::QUEUED,
        ?string $senderName = null,
        ?string $callbackUrl = null,
        ?string $idempotencyKey = null
    ): SMSSendResponse
    {
        try {
            return $this->attemptSend($to, $message, $priority, $senderName, $callbackUrl, $idempotencyKey);
        } catch (GuzzleException $e) {
            if ($e->getCode() === 401) {
                $this->invalidateToken();
                return $this->attemptSend($to, $message, $priority, $senderName, $callbackUrl, $idempotencyKey);
            }
            throw $e;
        }
    }

    public function checkStatus(?string $externalRefNo = null, ?string $idempotencyKey = null): SmsStatusResponse
    {
        try {
            return $this->attemptStatus($externalRefNo, $idempotencyKey);
        } catch (GuzzleException $e) {
            if ($e->getCode() === 401) {
                $this->invalidateToken();
                return $this->attemptStatus($externalRefNo, $idempotencyKey);
            }
            throw $e;
        }
    }

    private function attemptStatus(?string $externalRefNo = null, ?string $idempotencyKey = null): SmsStatusResponse
    {
        if (!$externalRefNo && !$idempotencyKey) {
            throw new \InvalidArgumentException('Either externalRefNo or idempotencyKey is required');
        }

        $this->ensureAuthenticated();

        $query = $externalRefNo
            ? ['externalRefNo' => $externalRefNo]
            : ['idempotencyKey' => $idempotencyKey];

        $options = [
            'query' => $query,
            'headers' => [
                'X-API-KEY' => $this->apiKey,
            ]
        ];

        if ($this->accessToken) {
            $options['headers']['Authorization'] = 'Bearer ' . $this->accessToken;
        }

        $response = $this->client->get('/api/smsmessaging/v1/status', $options);

        $data = json_decode($response->getBody()->getContents(), true);
        return new SmsStatusResponse($data);
    }
}
