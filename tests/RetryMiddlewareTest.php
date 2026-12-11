<?php

namespace Loga\Sms\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Loga\Sms\Http\RetryMiddleware;
use Loga\Sms\LogaSmsClient;
use Loga\Sms\Models\V2\SendMessageRequest;
use PHPUnit\Framework\TestCase;

class RetryMiddlewareTest extends TestCase
{
    private array $history = [];

    private function client(array $responses, int $maxRetries = 2): LogaSmsClient
    {
        $this->history = [];
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(RetryMiddleware::create($maxRetries, 1, 2));
        $stack->push(Middleware::history($this->history));
        $http = new Client(['handler' => $stack, 'base_uri' => 'https://api.test']);
        return new LogaSmsClient('client', 'secret', 'key', 'https://api.test', null, null, null, null, $http);
    }

    private static function token(): Response
    {
        return new Response(200, [], json_encode(['access_token' => 't', 'token_type' => 'Bearer', 'expires_in' => 3600]));
    }

    private static function message(): Response
    {
        return new Response(202, [], json_encode(['messageId' => 'M-1', 'status' => 'QUEUED']));
    }

    private function sendKeys(): array
    {
        $keys = [];
        foreach ($this->history as $entry) {
            if ($entry['request']->hasHeader('Idempotency-Key')) {
                $keys[] = $entry['request']->getHeaderLine('Idempotency-Key');
            }
        }
        return $keys;
    }

    public function testSendIsReplayedOn503WithTheSameIdempotencyKey(): void
    {
        $client = $this->client([self::token(), new Response(503), new Response(502), self::message()]);
        $sent = $client->sendMessage(new SendMessageRequest('74007045', 'hello'));
        $this->assertSame('M-1', $sent->getMessageId());
        $keys = $this->sendKeys();
        $this->assertCount(3, $keys);
        $this->assertCount(1, array_unique($keys));
    }

    public function testConnectionRefusedIsRetried(): void
    {
        $refused = new ConnectException('Connection refused', new Request('POST', '/'), null, ['errno' => 7]);
        $client = $this->client([self::token(), $refused, self::message()]);
        $this->assertSame('M-1', $client->sendMessage(new SendMessageRequest('74007045', 'hello'))->getMessageId());
    }

    public function testRetriesStopAtTheLimit(): void
    {
        $client = $this->client([self::token(), new Response(503), new Response(503), new Response(503), self::message()], 1);
        $this->expectException(\Throwable::class);
        try {
            $client->sendMessage(new SendMessageRequest('74007045', 'hello'));
        } finally {
            $this->assertCount(2, $this->sendKeys());
        }
    }

    public function testDecisions(): void
    {
        $post = new Request('POST', 'https://api.test/api/smsmessaging/v2/messages', ['Content-Type' => 'application/json']);
        $keyed = $post->withHeader('Idempotency-Key', 'k');
        $batch = new Request('POST', 'https://api.test/api/smsmessaging/v2/messages/batch');
        $timeout = new ConnectException('timed out', $post, null, ['errno' => 28]);
        $refused = new ConnectException('refused', $post, null, ['errno' => 7]);
        $badCert = new ConnectException('cert', $keyed, null, ['errno' => 60]);

        $this->assertTrue(RetryMiddleware::shouldRetry($post, null, $refused));
        $this->assertFalse(RetryMiddleware::shouldRetry($post, null, $timeout));
        $this->assertTrue(RetryMiddleware::shouldRetry($keyed, null, $timeout));
        $this->assertFalse(RetryMiddleware::shouldRetry($keyed, null, $badCert));
        $this->assertFalse(RetryMiddleware::shouldRetry($post, new Response(503), null));
        $this->assertTrue(RetryMiddleware::shouldRetry($batch, new Response(503), null));
        $this->assertFalse(RetryMiddleware::shouldRetry($keyed, new Response(500), null));
        $this->assertFalse(RetryMiddleware::shouldRetry($keyed, new Response(503, ['Retry-After' => '60']), null));
        $this->assertSame(2000, RetryMiddleware::delayMs(1, new Response(503, ['Retry-After' => '2']), 500, 5000));
        $delay = RetryMiddleware::delayMs(2, null, 500, 5000);
        $this->assertGreaterThanOrEqual(500, $delay);
        $this->assertLessThanOrEqual(1000, $delay);
    }

    public function testNegativeMaxRetriesIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new LogaSmsClient(null, null, 'key', null, null, null, null, null, null, null, -1);
    }
}
