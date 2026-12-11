<?php

namespace Loga\Sms;

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use Loga\Sms\Auth\TokenManager;
use Loga\Sms\Exception\LogaSmsApiException;
use Loga\Sms\Exception\LogaSmsException;
use Loga\Sms\Models\SmsPriority;
use Loga\Sms\Models\SMSSendResponse;
use Loga\Sms\Models\SmsStatusResponse;
use Loga\Sms\Models\V2\Account;
use Loga\Sms\Models\V2\BatchMessage;
use Loga\Sms\Models\V2\BatchSendResponse;
use Loga\Sms\Models\V2\Message;
use Loga\Sms\Models\V2\MessagePage;
use Loga\Sms\Http\RetryMiddleware;
use Loga\Sms\Models\V2\MessageSearch;
use Loga\Sms\Models\V2\SendMessageRequest;
use Psr\Http\Message\ResponseInterface;

class LogaSmsClient
{
    const VERSION = '2.0.0';
    const DEFAULT_BASE_URL = 'https://api.sms.loga-apps.com';
    const DEFAULT_TIMEOUT_SECONDS = 30.0;
    const DEFAULT_CONNECT_TIMEOUT_SECONDS = 10.0;
    const V1_PREFIX = '/api/smsmessaging/v1';
    const V2_PREFIX = '/api/smsmessaging/v2';

    private ClientInterface $client;
    private ?TokenManager $tokenManager = null;
    private string $apiKey;
    private ?string $defaultSenderName;
    private ?string $defaultCallbackUrl;

    public function __construct(
        ?string $clientId = null,
        ?string $clientSecret = null,
        ?string $apiKey = null,
        ?string $baseUrl = null,
        ?string $defaultSenderName = null,
        ?string $defaultCallbackUrl = null,
        ?float $timeout = null,
        ?string $tokenUrl = null,
        ?ClientInterface $httpClient = null,
        ?float $connectTimeout = null,
        ?int $maxRetries = null
    ) {
        $clientId = $clientId ?? self::env('LOGA_SMS_CLIENT_ID');
        $clientSecret = $clientSecret ?? self::env('LOGA_SMS_CLIENT_SECRET');
        $apiKey = $apiKey ?? self::env('LOGA_SMS_API_KEY');
        $baseUrl = rtrim($baseUrl ?? self::env('LOGA_SMS_BASE_URL') ?? self::DEFAULT_BASE_URL, '/');
        $tokenUrl = $tokenUrl ?? self::env('LOGA_SMS_TOKEN_URL') ?? $baseUrl . '/oauth/v2/token';

        if (!$apiKey) {
            throw new \Exception('LOGA SMS API Key is required');
        }

        $this->apiKey = $apiKey;
        $this->defaultSenderName = $defaultSenderName ?? self::env('LOGA_SMS_DEFAULT_SENDER_NAME');
        $this->defaultCallbackUrl = $defaultCallbackUrl ?? self::env('LOGA_SMS_DEFAULT_CALLBACK_URL');
        $this->client = $httpClient ?? new Client([
            'handler' => self::handlerStack(self::retries($maxRetries)),
            'base_uri' => $baseUrl,
            'timeout' => self::seconds('timeout', $timeout, 'LOGA_SMS_TIMEOUT_MS', self::DEFAULT_TIMEOUT_SECONDS),
            'connect_timeout' => self::seconds('connectTimeout', $connectTimeout, 'LOGA_SMS_CONNECT_TIMEOUT_MS', self::DEFAULT_CONNECT_TIMEOUT_SECONDS),
            'headers' => [
                'Accept' => 'application/json',
                'User-Agent' => 'loga-sms-php-sdk/' . self::VERSION,
            ],
        ]);

        if ($clientId && $clientSecret) {
            $this->tokenManager = new TokenManager($this->client, $tokenUrl, $clientId, $clientSecret);
        }
    }

    public static function fromConfig(array $config): self
    {
        return new self(
            $config['clientId'] ?? null,
            $config['clientSecret'] ?? null,
            $config['apiKey'] ?? null,
            $config['baseUrl'] ?? null,
            $config['defaultSenderName'] ?? null,
            $config['defaultCallbackUrl'] ?? null,
            $config['timeout'] ?? null,
            $config['tokenUrl'] ?? null,
            $config['httpClient'] ?? null,
            $config['connectTimeout'] ?? null,
            $config['maxRetries'] ?? null
        );
    }

    public function send(
        string $to,
        string $message,
        string $priority = SmsPriority::QUEUED,
        ?string $senderName = null,
        ?string $callbackUrl = null,
        ?string $idempotencyKey = null
    ): SMSSendResponse {
        $payload = array_filter([
            'receiverAddress' => $to,
            'message' => $message,
            'priority' => $priority,
            'senderName' => $senderName ?? $this->defaultSenderName,
            'callbackUrl' => $callbackUrl ?? $this->defaultCallbackUrl,
        ], static function ($value): bool {
            return $value !== null;
        });

        $response = $this->execute('POST', self::V1_PREFIX . '/outbound/send', [
            'json' => $payload,
            'headers' => ['Idempotency-Key' => $idempotencyKey ?? bin2hex(random_bytes(16))],
        ]);
        return new SMSSendResponse(self::decode($response));
    }

    public function checkStatus(?string $externalRefNo = null, ?string $idempotencyKey = null): SmsStatusResponse
    {
        if (!$externalRefNo && !$idempotencyKey) {
            throw new \InvalidArgumentException('Either externalRefNo or idempotencyKey is required');
        }

        $query = $externalRefNo ? ['externalRefNo' => $externalRefNo] : ['idempotencyKey' => $idempotencyKey];
        $response = $this->execute('GET', self::V1_PREFIX . '/status', ['query' => $query]);
        return new SmsStatusResponse(self::decode($response));
    }

    public function sendMessage(SendMessageRequest $request, ?string $idempotencyKey = null): Message
    {
        $response = $this->execute('POST', self::V2_PREFIX . '/messages', [
            'json' => $this->withDefaults($request)->toArray(),
            'headers' => ['Idempotency-Key' => $idempotencyKey ?? self::uuid()],
        ]);
        return new Message(self::decode($response), $response->getHeaderLine('Idempotency-Replayed') === 'true');
    }

    /**
     * @param BatchMessage[] $messages
     */
    public function sendBatch(array $messages): BatchSendResponse
    {
        if (!$messages) {
            throw new \InvalidArgumentException('messages cannot be empty');
        }

        $items = array_map(function (BatchMessage $message): array {
            return $message->withRequest($this->withDefaults($message->getRequest()))->toArray();
        }, array_values($messages));

        $response = $this->execute('POST', self::V2_PREFIX . '/messages/batch', ['json' => ['messages' => $items]]);
        return new BatchSendResponse(self::decode($response));
    }

    public function getMessage(string $messageId): Message
    {
        if ($messageId === '') {
            throw new \InvalidArgumentException('messageId is required');
        }

        $response = $this->execute('GET', self::V2_PREFIX . '/messages/' . rawurlencode($messageId));
        return new Message(self::decode($response));
    }

    public function searchMessages(?MessageSearch $search = null): MessagePage
    {
        $query = $search ? $search->toQuery() : [];
        $response = $this->execute('GET', self::V2_PREFIX . '/messages', $query ? ['query' => $query] : []);
        return new MessagePage(self::decode($response));
    }

    public function getAccount(): Account
    {
        return new Account(self::decode($this->execute('GET', self::V2_PREFIX . '/account')));
    }

    /**
     * @throws LogaSmsApiException|GuzzleException
     */
    private function execute(string $method, string $uri, array $options = []): ResponseInterface
    {
        try {
            try {
                return $this->client->request($method, $uri, $this->authorize($options));
            } catch (RequestException $e) {
                if ($this->tokenManager === null || self::statusOf($e) !== 401) {
                    throw $e;
                }
                $this->tokenManager->invalidate();
                return $this->client->request($method, $uri, $this->authorize($options));
            }
        } catch (RequestException $e) {
            throw self::normalize($e);
        }
    }

    private function authorize(array $options): array
    {
        $options['headers'] = ($options['headers'] ?? []) + ['X-API-KEY' => $this->apiKey];
        if ($this->tokenManager !== null) {
            $options['headers']['Authorization'] = 'Bearer ' . $this->tokenManager->getAccessToken();
        }
        return $options;
    }

    private function withDefaults(SendMessageRequest $request): SendMessageRequest
    {
        return $request
            ->withSenderName($request->getSenderName() ?? $this->defaultSenderName)
            ->withCallbackUrl($request->getCallbackUrl() ?? $this->defaultCallbackUrl);
    }

    private static function normalize(RequestException $e): \Throwable
    {
        $response = $e->getResponse();
        if ($response === null) {
            return $e;
        }

        $body = json_decode((string) $response->getBody(), true);
        if (!LogaSmsApiException::isProblem($body)) {
            return $e;
        }

        $retryAfter = $response->getHeaderLine('Retry-After');
        return new LogaSmsApiException($body, ctype_digit($retryAfter) ? (int) $retryAfter : null, $e);
    }

    private static function statusOf(RequestException $e): ?int
    {
        return $e->getResponse() ? $e->getResponse()->getStatusCode() : null;
    }

    private static function decode(ResponseInterface $response): array
    {
        $data = json_decode((string) $response->getBody(), true);
        if (!is_array($data)) {
            throw new LogaSmsException('Unexpected response body (HTTP ' . $response->getStatusCode() . ')');
        }
        return $data;
    }

    private static function seconds(string $option, ?float $value, string $envName, float $default): float
    {
        if ($value !== null) {
            if ($value <= 0) {
                throw new \InvalidArgumentException($option . ' must be a positive number of seconds');
            }
            return $value;
        }
        $fromEnv = self::env($envName);
        if ($fromEnv === null) {
            return $default;
        }
        if (!ctype_digit(trim($fromEnv)) || (int) trim($fromEnv) <= 0) {
            throw new \InvalidArgumentException($envName . ' must be a positive number of milliseconds, got: ' . $fromEnv);
        }
        return ((int) trim($fromEnv)) / 1000;
    }

    private static function handlerStack(int $maxRetries): HandlerStack
    {
        $stack = HandlerStack::create();
        if ($maxRetries > 0) {
            $stack->push(RetryMiddleware::create($maxRetries), 'loga_sms_retry');
        }
        return $stack;
    }

    private static function retries(?int $maxRetries): int
    {
        if ($maxRetries !== null) {
            if ($maxRetries < 0) {
                throw new \InvalidArgumentException('maxRetries must be 0 or more, got: ' . $maxRetries);
            }
            return $maxRetries;
        }
        $fromEnv = self::env('LOGA_SMS_MAX_RETRIES');
        if ($fromEnv === null) {
            return RetryMiddleware::DEFAULT_MAX_RETRIES;
        }
        if (!ctype_digit(trim($fromEnv))) {
            throw new \InvalidArgumentException('LOGA_SMS_MAX_RETRIES must be 0 or a positive integer, got: ' . $fromEnv);
        }
        return (int) trim($fromEnv);
    }

    private static function env(string $name): ?string
    {
        $value = getenv($name);
        return $value === false || $value === '' ? null : $value;
    }

    private static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
