<?php

namespace Loga\Sms\Http;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Middleware;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Guzzle retry middleware for transient failures.
 *
 * Connection failures where the request never left the client (refused, unresolved host) are always
 * retried. HTTP 502/503/504, timeouts and resets are retried only when replaying is safe: GET, token
 * request, send with an Idempotency-Key, batch whose items carry their own keys.
 */
final class RetryMiddleware
{
    const DEFAULT_MAX_RETRIES = 2;
    const DEFAULT_INITIAL_BACKOFF_MS = 500;
    const DEFAULT_MAX_BACKOFF_MS = 5000;
    const MAX_RETRY_AFTER_MS = 10000;

    private const RETRYABLE_STATUSES = [502, 503, 504];
    private const NOT_SENT_ERRNOS = [6, 7];
    private const NEVER_RETRY_ERRNOS = [51, 58, 60, 77, 83];

    /**
     * Middleware to push on a Guzzle HandlerStack. 0 retries returns a pass-through middleware.
     */
    public static function create(
        int $maxRetries = self::DEFAULT_MAX_RETRIES,
        int $initialBackoffMs = self::DEFAULT_INITIAL_BACKOFF_MS,
        int $maxBackoffMs = self::DEFAULT_MAX_BACKOFF_MS
    ): callable {
        if ($maxRetries < 0) {
            throw new \InvalidArgumentException('maxRetries must be 0 or more, got: ' . $maxRetries);
        }
        $initialBackoffMs = max(1, $initialBackoffMs);
        $maxBackoffMs = max($initialBackoffMs, $maxBackoffMs);

        $decider = static function (int $retries, RequestInterface $request, ?ResponseInterface $response = null, $error = null) use ($maxRetries): bool {
            return $retries < $maxRetries && self::shouldRetry($request, $response, $error);
        };
        $delay = static function (int $retries, ?ResponseInterface $response = null) use ($initialBackoffMs, $maxBackoffMs): int {
            return self::delayMs($retries, $response, $initialBackoffMs, $maxBackoffMs);
        };
        return Middleware::retry($decider, $delay);
    }

    public static function shouldRetry(RequestInterface $request, ?ResponseInterface $response, $error): bool
    {
        if ($response !== null) {
            return in_array($response->getStatusCode(), self::RETRYABLE_STATUSES, true)
                && self::retryAfterMs($response) <= self::MAX_RETRY_AFTER_MS
                && self::isReplaySafe($request);
        }
        if (!$error instanceof ConnectException) {
            return false;
        }
        $errno = $error->getHandlerContext()['errno'] ?? null;
        if ($errno === null || in_array($errno, self::NOT_SENT_ERRNOS, true)) {
            return true;
        }
        return !in_array($errno, self::NEVER_RETRY_ERRNOS, true) && self::isReplaySafe($request);
    }

    public static function isReplaySafe(RequestInterface $request): bool
    {
        if (in_array($request->getMethod(), ['GET', 'HEAD'], true) || $request->hasHeader('Idempotency-Key')) {
            return true;
        }
        if (stripos($request->getHeaderLine('Content-Type'), 'application/x-www-form-urlencoded') === 0) {
            return true;
        }
        return substr($request->getUri()->getPath(), -strlen('/messages/batch')) === '/messages/batch';
    }

    public static function delayMs(int $retries, ?ResponseInterface $response, int $initialBackoffMs, int $maxBackoffMs): int
    {
        $retryAfter = $response === null ? -1 : self::retryAfterMs($response);
        if ($retryAfter >= 0) {
            return $retryAfter;
        }
        $ceiling = min($maxBackoffMs, $initialBackoffMs * (2 ** min(max($retries, 1) - 1, 20)));
        return random_int(intdiv($ceiling, 2), $ceiling);
    }

    private static function retryAfterMs(ResponseInterface $response): int
    {
        $value = trim($response->getHeaderLine('Retry-After'));
        return ctype_digit($value) ? ((int) $value) * 1000 : -1;
    }
}
