<?php

namespace Loga\Sms\Webhook;

use Loga\Sms\Exception\LogaSmsException;
use Loga\Sms\Models\V2\WebhookEvent;
use Psr\Http\Message\RequestInterface;

final class LogaSmsWebhooks
{
    const SIGNATURE_HEADER = 'Loga-Signature';
    const TIMESTAMP_HEADER = 'Loga-Timestamp';
    const EVENT_ID_HEADER = 'Loga-Event-Id';
    const DEFAULT_TOLERANCE_SECONDS = 300;

    private function __construct()
    {
    }

    public static function sign(string $apiKey, int $timestamp, string $rawBody): string
    {
        return 'v1=' . hash_hmac('sha256', $timestamp . '.' . $rawBody, $apiKey);
    }

    public static function verifySignature(
        string $rawBody,
        array $headers,
        string $apiKey,
        int $toleranceSeconds = self::DEFAULT_TOLERANCE_SECONDS,
        ?int $now = null
    ): bool {
        return self::verify(
            $rawBody,
            self::header($headers, self::SIGNATURE_HEADER),
            self::header($headers, self::TIMESTAMP_HEADER),
            $apiKey,
            $toleranceSeconds,
            $now
        );
    }

    public static function verifyRequest(
        RequestInterface $request,
        string $apiKey,
        int $toleranceSeconds = self::DEFAULT_TOLERANCE_SECONDS,
        ?int $now = null
    ): bool {
        return self::verify(
            (string) $request->getBody(),
            $request->getHeaderLine(self::SIGNATURE_HEADER),
            $request->getHeaderLine(self::TIMESTAMP_HEADER),
            $apiKey,
            $toleranceSeconds,
            $now
        );
    }

    public static function parseEvent(string $rawBody): WebhookEvent
    {
        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            throw new LogaSmsException('Webhook body is not a JSON object');
        }
        return new WebhookEvent($payload);
    }

    private static function verify(
        string $rawBody,
        ?string $signature,
        ?string $timestamp,
        string $apiKey,
        int $toleranceSeconds,
        ?int $now
    ): bool {
        if ($rawBody === '' || $apiKey === '' || !$signature || $timestamp === null || !ctype_digit($timestamp)) {
            return false;
        }
        if (abs(($now ?? time()) - (int) $timestamp) > $toleranceSeconds) {
            return false;
        }
        return hash_equals(self::sign($apiKey, (int) $timestamp, $rawBody), trim($signature));
    }

    private static function header(array $headers, string $name): ?string
    {
        $wanted = strtolower($name);
        foreach ($headers as $key => $value) {
            $normalized = strtolower(str_replace('_', '-', preg_replace('/^HTTP_/i', '', (string) $key)));
            if ($normalized === $wanted) {
                $value = is_array($value) ? reset($value) : $value;
                return $value === false || $value === null ? null : trim((string) $value);
            }
        }
        return null;
    }
}
