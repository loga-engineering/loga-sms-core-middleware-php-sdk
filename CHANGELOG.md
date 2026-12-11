# Changelog

## [2.0.0] - Unreleased

### Added
- Automatic retries (default 2) with exponential backoff and jitter: connection refused or unreachable is always retried; HTTP 502/503/504, timeouts and resets only for requests safe to replay (GET, token, send with an Idempotency-Key, keyed batch). `Retry-After` is honoured up to 10 s; `maxRetries` option and `LOGA_SMS_MAX_RETRIES` (0 disables). With an injected `httpClient`, push `Loga\Sms\Http\RetryMiddleware::create()` on its handler stack
- `connectTimeout` option and `LOGA_SMS_TIMEOUT_MS` / `LOGA_SMS_CONNECT_TIMEOUT_MS` environment variables
- `Account::getAllowedPriorities()` and `Account::allowsPriority()`
- API V2 client methods: `sendMessage`, `sendBatch`, `getMessage`, `searchMessages`, `getAccount`
- V2 models under `Loga\Sms\Models\V2` (`Message`, `SendMessageRequest`, `BatchMessage`, `MessageSearch`, `MessagePage`, `BatchSendResponse`, `Account`, `WebhookEvent`)
- `LogaSmsApiException` for RFC 9457 problem details (error code, field errors, trace id, `Retry-After`, `isRetryable()`)
- `LogaSmsWebhooks::verifySignature()` / `verifyRequest()` / `parseEvent()` for signed webhooks
- `LOGA_SMS_TOKEN_URL` / `$tokenUrl`, `$httpClient` injection and `LogaSmsClient::fromConfig()`
- PHPUnit tests for V2, token flows and webhook signatures

### Changed
- **BREAKING** Default token endpoint is now `/oauth/v2/token` with HTTP Basic client authentication; a URL ending in `/oauth/v1/token` keeps the legacy form flow
- The 401 retry now only happens when OAuth credentials are configured
- HTTP requests send `Accept: application/json` and a `User-Agent` header

### Fixed
- `SmsPriority` and `SMSRequestStatus` live in their own files, so Composer's PSR-4 autoloader finds them (they were unreachable from `Constants.php`)

## [1.0.0-beta] - 2026-06-30

### Added
- Initial beta release
- OAuth2 client credentials authentication with automatic token refresh
- SMS sending with Instant, Transaction, Campaign, Queued priorities
- Delivery status checking
- Idempotency-Key header support
- Environment variable and constructor configuration
- Automatic 401 retry with token refresh
