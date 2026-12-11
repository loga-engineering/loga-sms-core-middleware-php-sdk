<?php

namespace Loga\Sms\Tests;

use GuzzleHttp\Psr7\Request;
use Loga\Sms\Models\V2\WebhookEvent;
use Loga\Sms\Webhook\LogaSmsWebhooks;
use PHPUnit\Framework\TestCase;

class LogaSmsWebhooksTest extends TestCase
{
    private const API_KEY = 'test-api-key';
    private const TIMESTAMP = 1765102530;
    private const BODY = '{"eventId":"0b6f5f1e","eventType":"sms.message.sent","apiVersion":"2","createdAt":"2026-12-07T10:15:35Z","data":{"messageId":"LOGA-SMS-1","status":"SENT"}}';
    private const SIGNATURE = 'v1=37849b192e2cc466d79ca4fc79bf3573ce3da7eb1ebcd2efde0fb04a3d0c5812';

    public function testSignMatchesReferenceVector(): void
    {
        $this->assertSame(self::SIGNATURE, LogaSmsWebhooks::sign(self::API_KEY, self::TIMESTAMP, self::BODY));
    }

    public function testVerifiesPsrStyleAndServerStyleHeaders(): void
    {
        $this->assertTrue(LogaSmsWebhooks::verifySignature(self::BODY, [
            'loga-signature' => [self::SIGNATURE],
            'Loga-Timestamp' => [(string) self::TIMESTAMP],
        ], self::API_KEY, 300, self::TIMESTAMP + 10));

        $this->assertTrue(LogaSmsWebhooks::verifySignature(self::BODY, [
            'HTTP_LOGA_SIGNATURE' => self::SIGNATURE,
            'HTTP_LOGA_TIMESTAMP' => (string) self::TIMESTAMP,
        ], self::API_KEY, 300, self::TIMESTAMP));

        $request = new Request('POST', '/webhooks/loga', [
            'Loga-Signature' => self::SIGNATURE,
            'Loga-Timestamp' => (string) self::TIMESTAMP,
        ], self::BODY);
        $this->assertTrue(LogaSmsWebhooks::verifyRequest($request, self::API_KEY, 300, self::TIMESTAMP));
    }

    public function testRejectsTamperedBodyWrongKeyAndStaleTimestamp(): void
    {
        $headers = ['Loga-Signature' => self::SIGNATURE, 'Loga-Timestamp' => (string) self::TIMESTAMP];

        $this->assertFalse(LogaSmsWebhooks::verifySignature(str_replace('SENT', 'FAILED', self::BODY), $headers, self::API_KEY, 300, self::TIMESTAMP));
        $this->assertFalse(LogaSmsWebhooks::verifySignature(self::BODY, $headers, 'other-key', 300, self::TIMESTAMP));
        $this->assertFalse(LogaSmsWebhooks::verifySignature(self::BODY, $headers, self::API_KEY, 300, self::TIMESTAMP + 301));
        $this->assertFalse(LogaSmsWebhooks::verifySignature(self::BODY, [], self::API_KEY, 300, self::TIMESTAMP));
    }

    public function testParsesEvent(): void
    {
        $event = LogaSmsWebhooks::parseEvent(self::BODY);

        $this->assertSame(WebhookEvent::MESSAGE_SENT, $event->getEventType());
        $this->assertSame('LOGA-SMS-1', $event->getData()->getMessageId());
        $this->assertTrue($event->getData()->isFinal());
    }
}
