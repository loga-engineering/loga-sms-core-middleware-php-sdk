<?php

namespace Loga\Sms\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Loga\Sms\Exception\LogaSmsApiException;
use Loga\Sms\LogaSmsClient;
use Loga\Sms\Models\SmsPriority;
use Loga\Sms\Models\V2\BatchMessage;
use Loga\Sms\Models\V2\MessageSearch;
use Loga\Sms\Models\V2\SendMessageRequest;
use PHPUnit\Framework\TestCase;

class LogaSmsClientV2Test extends TestCase
{
    private const MESSAGE = [
        'messageId' => 'LOGA-SMS-20261207-101530-8F2A4C7E',
        'status' => 'QUEUED',
        'receiverAddress' => '+22374007045',
        'senderName' => 'LOGA',
        'priority' => 'TRANSACTION',
        'route' => 'LOCAL',
        'segments' => 1,
        'encoding' => 'GSM7',
        'clientReference' => 'order-42',
        'metadata' => ['orderId' => '42'],
        'createdAt' => '2026-12-07T10:15:30Z',
        'updatedAt' => '2026-12-07T10:15:30Z',
    ];

    private MockHandler $mock;
    private array $history = [];

    public function testSendMessageAuthenticatesWithBasicAuthAndReportsReplay(): void
    {
        $client = $this->client([
            self::token(),
            new Response(200, ['Idempotency-Replayed' => 'true'], json_encode(self::MESSAGE)),
        ]);

        $message = $client->sendMessage(
            (new SendMessageRequest('+22374007045', 'Bonjour'))
                ->withPriority(SmsPriority::TRANSACTION)
                ->withClientReference('order-42'),
            'key-1'
        );

        $this->assertSame('LOGA-SMS-20261207-101530-8F2A4C7E', $message->getMessageId());
        $this->assertTrue($message->isReplayed());
        $this->assertSame(['orderId' => '42'], $message->getMetadata());
        $this->assertSame('2026-12-07T10:15:30+00:00', $message->getCreatedAt()->format(DATE_ATOM));

        $token = $this->history[0]['request'];
        $this->assertSame('/oauth/v2/token', $token->getUri()->getPath());
        $this->assertSame('Basic ' . base64_encode('my%20client:s%3Acret'), $token->getHeaderLine('Authorization'));
        $this->assertSame('grant_type=client_credentials', (string) $token->getBody());

        $send = $this->history[1]['request'];
        $this->assertSame('/api/smsmessaging/v2/messages', $send->getUri()->getPath());
        $this->assertSame('Bearer token-1', $send->getHeaderLine('Authorization'));
        $this->assertSame('key-1', $send->getHeaderLine('Idempotency-Key'));
        $this->assertSame('api-key', $send->getHeaderLine('X-API-KEY'));
        $this->assertSame([
            'receiverAddress' => '+22374007045',
            'message' => 'Bonjour',
            'senderName' => 'LOGA',
            'priority' => 'TRANSACTION',
            'clientReference' => 'order-42',
        ], json_decode((string) $send->getBody(), true));
    }

    public function testLegacyTokenUrlKeepsFormCredentials(): void
    {
        $client = $this->client([self::token(), new Response(200, [], json_encode(self::MESSAGE))], 'https://api.test/oauth/v1/token');

        $client->getMessage('LOGA-SMS-1');

        parse_str((string) $this->history[0]['request']->getBody(), $form);
        $this->assertSame(['grant_type' => 'client_credentials', 'clientId' => 'my client', 'clientSecret' => 's:cret'], $form);
        $this->assertSame('', $this->history[0]['request']->getHeaderLine('Authorization'));
    }

    public function testProblemDetailsBecomeTypedException(): void
    {
        $client = $this->client([self::token(), self::problem(400, 'INVALID_REQUEST', [
            'errors' => [['field' => 'receiverAddress', 'message' => 'must be a valid phone number']],
        ])]);

        try {
            $client->sendMessage(new SendMessageRequest('abc', 'Bonjour'));
            $this->fail('Expected LogaSmsApiException');
        } catch (LogaSmsApiException $e) {
            $this->assertSame(400, $e->getStatus());
            $this->assertSame('INVALID_REQUEST', $e->getErrorCode());
            $this->assertSame('trace-1', $e->getTraceId());
            $this->assertSame('receiverAddress', $e->getErrors()[0]->getField());
            $this->assertFalse($e->isRetryable());
            $this->assertInstanceOf(ClientException::class, $e->getPrevious());
        }
    }

    public function testRateLimitExposesRetryAfter(): void
    {
        $client = $this->client([self::token(), self::problem(429, 'RATE_LIMIT_EXCEEDED', [], ['Retry-After' => '17'])]);

        try {
            $client->getAccount();
            $this->fail('Expected LogaSmsApiException');
        } catch (LogaSmsApiException $e) {
            $this->assertSame(17, $e->getRetryAfter());
            $this->assertTrue($e->isRetryable());
        }
    }

    public function testExpiredTokenIsRefreshedOnce(): void
    {
        $client = $this->client([
            self::token('token-1'),
            new Response(401, [], json_encode(['error' => 'invalid_token'])),
            self::token('token-2'),
            new Response(200, [], json_encode(self::MESSAGE)),
        ]);

        $client->getMessage('LOGA-SMS-1');

        $this->assertCount(4, $this->history);
        $this->assertSame('Bearer token-2', $this->history[3]['request']->getHeaderLine('Authorization'));
    }

    public function testV1ErrorsKeepGuzzleExceptions(): void
    {
        $client = $this->client([self::token(), new Response(400, [], json_encode(['message' => 'Invalid phone number']))]);

        $this->expectException(ClientException::class);
        $client->send('abc', 'Bonjour');
    }

    public function testSearchAndBatch(): void
    {
        $client = $this->client([
            self::token(),
            new Response(200, [], json_encode(['items' => [self::MESSAGE], 'page' => 0, 'size' => 5, 'totalItems' => 6, 'totalPages' => 2])),
            new Response(207, [], json_encode(['accepted' => 1, 'rejected' => 1, 'results' => [
                ['index' => 0, 'idempotencyKey' => 'k1', 'httpStatus' => 202, 'result' => self::MESSAGE],
                ['index' => 1, 'idempotencyKey' => 'k2', 'httpStatus' => 400, 'problem' => ['status' => 400, 'code' => 'INVALID_REQUEST']],
            ]])),
        ]);

        $page = $client->searchMessages(MessageSearch::create()
            ->status('SENT')
            ->from(new \DateTimeImmutable('2026-12-07T11:00:00+01:00'))
            ->size(5));
        $this->assertTrue($page->hasNext());
        $this->assertSame('order-42', $page->getItems()[0]->getClientReference());
        parse_str($this->history[1]['request']->getUri()->getQuery(), $query);
        $this->assertSame(['status' => 'SENT', 'from' => '2026-12-07T10:00:00Z', 'size' => '5'], $query);

        $batch = $client->sendBatch([
            BatchMessage::of('k1', new SendMessageRequest('+22374007045', 'Un')),
            BatchMessage::of('k2', new SendMessageRequest('abc', 'Deux')),
        ]);
        $this->assertTrue($batch->getResults()[0]->isAccepted());
        $this->assertFalse($batch->getResults()[1]->isAccepted());
        $sent = json_decode((string) $this->history[2]['request']->getBody(), true);
        $this->assertSame('k2', $sent['messages'][1]['idempotencyKey']);
        $this->assertSame('LOGA', $sent['messages'][1]['senderName']);
    }

    private function client(array $responses, ?string $tokenUrl = null): LogaSmsClient
    {
        $this->mock = new MockHandler($responses);
        $this->history = [];
        $stack = HandlerStack::create($this->mock);
        $stack->push(Middleware::history($this->history));

        return LogaSmsClient::fromConfig([
            'clientId' => 'my client',
            'clientSecret' => 's:cret',
            'apiKey' => 'api-key',
            'defaultSenderName' => 'LOGA',
            'tokenUrl' => $tokenUrl,
            'httpClient' => new Client(['base_uri' => 'https://api.test', 'handler' => $stack]),
        ]);
    }

    private static function token(string $token = 'token-1'): Response
    {
        return new Response(200, [], json_encode(['access_token' => $token, 'token_type' => 'Bearer', 'expires_in' => 3600]));
    }

    private static function problem(int $status, string $code, array $extra = [], array $headers = []): Response
    {
        return new Response($status, $headers + ['Content-Type' => 'application/problem+json'], json_encode([
            'type' => 'https://api.sms.loga-apps.com/problems/' . strtolower($code),
            'title' => 'Error',
            'status' => $status,
            'detail' => 'Detail',
            'code' => $code,
            'traceId' => 'trace-1',
        ] + $extra));
    }
}
