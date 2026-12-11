# Loga SMS PHP SDK

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4)](https://php.net)
[![Composer](https://img.shields.io/badge/composer-2.x-885630)](https://getcomposer.org)

**Official PHP SDK for the Loga SMS Core Middleware API** — send and track SMS messages programmatically with ease.

## Features

- **API V2**: `sendMessage`, `sendBatch`, `getMessage`, `searchMessages`, `getAccount`
- RFC 9457 problem details mapped to a typed `LogaSmsApiException` (code, field errors, trace id, `Retry-After`)
- Webhook signature verification (`Loga-Signature`, HMAC-SHA256, replay window)
- SMS sending with `INSTANT`, `TRANSACTION`, `CAMPAIGN` priorities (`QUEUED` kept as a V1 alias of `CAMPAIGN`)
- V1 delivery status checking by `externalRefNo` or `idempotencyKey`
- OAuth 2.0 client credentials (`/oauth/v2/token`, HTTP Basic) with automatic token refresh + 401 retry
- Idempotency-Key support (header-based, Stripe convention)
- Environment variable or constructor configuration
- Configurable HTTP timeout
- PHP 7.4+ compatible

## Table of Contents

- [Installation](#installation)
- [Quick Start](#quick-start)
- [Configuration](#configuration)
- [Usage](#usage)
- [API V2](#api-v2)
- [Webhooks](#webhooks)
- [Versioning and support](#versioning-and-support)
- [Migrating from 1.x](#migrating-from-1x)
- [API Reference](#api-reference)
- [Examples](#examples)
- [Contributing](#contributing)
- [License](#license)

## Installation

```bash
composer require loga-engineering/sms-sdk:^2.0
```

## Quick Start

```php
<?php

require 'vendor/autoload.php';

use Loga\Sms\LogaSmsClient;

$client = new LogaSmsClient();
$response = $client->send('+22370000000', 'Hello from PHP!');

echo "Sent: " . $response->getExternalRefNo() . "\n";

// Check delivery status
$status = $client->checkStatus($response->getExternalRefNo());
echo "Status: " . $status->getStatus() . "\n";
```

## Configuration

Configure via **environment variables** or pass parameters to the **constructor**.

| Environment Variable | Constructor Parameter | Required | Default |
|---|---|---|---|
| `LOGA_SMS_CLIENT_ID` | `$clientId` | For OAuth | — |
| `LOGA_SMS_CLIENT_SECRET` | `$clientSecret` | For OAuth | — |
| `LOGA_SMS_API_KEY` | `$apiKey` | Yes | — |
| `LOGA_SMS_BASE_URL` | `$baseUrl` | No | `https://api.sms.loga-apps.com` |
| `LOGA_SMS_TOKEN_URL` | `$tokenUrl` | No | `{baseUrl}/oauth/v2/token` |
| `LOGA_SMS_DEFAULT_SENDER_NAME` | `$defaultSenderName` | No | — |
| `LOGA_SMS_DEFAULT_CALLBACK_URL` | `$defaultCallbackUrl` | No | — |
| `LOGA_SMS_TIMEOUT_MS` (ms) | `$timeout` (seconds) | No | `30` |
| `LOGA_SMS_CONNECT_TIMEOUT_MS` (ms) | `$connectTimeout` (seconds) | No | `10` |
| `LOGA_SMS_MAX_RETRIES` | `$maxRetries` | No | `2` |
| _(none)_ | `$httpClient` | No | Guzzle client built from the values above |

`LogaSmsClient::fromConfig([...])` accepts the same settings as an associative array
(`clientId`, `clientSecret`, `apiKey`, `baseUrl`, `tokenUrl`, `defaultSenderName`, `defaultCallbackUrl`, `timeout`, `connectTimeout`, `httpClient`, `maxRetries`).

## Usage

### Creating a Client

```php
<?php

use Loga\Sms\LogaSmsClient;

// Using environment variables only
$client = new LogaSmsClient();

// Using explicit parameters (overrides environment variables)
$client = new LogaSmsClient(
    'your-client-id',
    'your-client-secret',
    'your-api-key',
    'https://api.sms.loga-apps.com',
    'MyApp',
    'https://myapp.com/webhook/sms-status',
    15
);
```

### Sending SMS

```php
<?php

use Loga\Sms\LogaSmsClient;
use Loga\Sms\Models\SmsPriority;

$client = new LogaSmsClient();

// Simple send (uses defaults, QUEUED priority)
$response = $client->send('+22370000000', 'Hello World!');

// Full control with all parameters
$response = $client->send(
    '+22370000000',
    'Hello World!',
    SmsPriority::INSTANT,
    'MyApp',
    'https://myapp.com/webhook/sms-status',
    'my-unique-key-123'
);
```

### Checking Status

```php
<?php

// By external reference number
$status = $client->checkStatus('EXT-REF-12345');
echo "Status: " . $status->getStatus() . "\n";
echo "Receiver: " . $status->getReceiverAddress() . "\n";
echo "Created: " . $status->getCreatedAt() . "\n";

// By idempotency key
$status = $client->checkStatus(null, 'my-idempotency-key-456');
echo "Status: " . $status->getStatus() . "\n";
```

### Error Handling (V1)

V1 endpoints keep their 1.x behaviour: HTTP errors surface as Guzzle exceptions.

```php
<?php

use GuzzleHttp\Exception\GuzzleException;

try {
    $response = $client->send('+22370000000', 'Hello!');
} catch (GuzzleException $e) {
    echo "HTTP Error: " . $e->getCode() . " - " . $e->getMessage() . "\n";
}
```

## API V2

### Sending a message

```php
<?php

use Loga\Sms\Models\SmsPriority;
use Loga\Sms\Models\V2\SendMessageRequest;

$request = (new SendMessageRequest('+22370000000', 'Your code is 4821'))
    ->withPriority(SmsPriority::TRANSACTION)
    ->withClientReference('order-42')
    ->withMetadata(['orderId' => '42'])
    ->withCallbackUrl('https://myapp.com/webhooks/loga');

$message = $client->sendMessage($request, 'order-42-otp');

echo $message->getMessageId();   // LOGA-SMS-20261207-101530-8F2A4C7E
echo $message->getStatus();      // QUEUED
var_dump($message->isReplayed()); // true when the Idempotency-Key was already used
```

The second argument is the `Idempotency-Key` (max 128 characters). When omitted, the SDK generates a UUID.

### Batch, lookup, search and account

```php
<?php

use Loga\Sms\Models\V2\BatchMessage;
use Loga\Sms\Models\V2\MessageSearch;
use Loga\Sms\Models\V2\SendMessageRequest;

$batch = $client->sendBatch([
    BatchMessage::of('invoice-1', new SendMessageRequest('+22370000000', 'Invoice #1 is ready')),
    BatchMessage::of('invoice-2', new SendMessageRequest('+22370000001', 'Invoice #2 is ready')),
]);
foreach ($batch->getResults() as $item) {
    echo $item->getIdempotencyKey() . ': ' . ($item->isAccepted() ? $item->getResult()->getMessageId() : $item->getProblem()['code']) . "\n";
}

$message = $client->getMessage('LOGA-SMS-20261207-101530-8F2A4C7E');

$page = $client->searchMessages(MessageSearch::create()
    ->status('FAILED')
    ->from(new DateTimeImmutable('-1 day'))
    ->size(20));
foreach ($page->getItems() as $item) {
    echo $item->getMessageId() . ' ' . $item->getError()->getCode() . "\n";
}

$account = $client->getAccount();
echo $account->getRateLimits()['perMinute'];  // -1 = Account::UNLIMITED
```

### Error handling

V2 errors are RFC 9457 problem details. The SDK throws `Loga\Sms\Exception\LogaSmsApiException`
(the original Guzzle exception is available through `getPrevious()`).

```php
<?php

use Loga\Sms\Exception\LogaSmsApiException;

try {
    $client->sendMessage($request, 'order-42-otp');
} catch (LogaSmsApiException $e) {
    echo $e->getStatus();      // 400
    echo $e->getErrorCode();   // INVALID_REQUEST
    echo $e->getTraceId();     // quote it when contacting support
    foreach ($e->getErrors() as $error) {
        echo $error->getField() . ': ' . $error->getMessage() . "\n";
    }
    if ($e->isRetryable()) {   // 429, 5xx or REQUEST_IN_PROGRESS
        sleep($e->getRetryAfter() ?? 1);
    }
}
```

## Webhooks

Loga SMS signs every V2 callback with your API key:
`Loga-Signature: v1=hex(HMAC-SHA256(apiKey, "{Loga-Timestamp}.{raw body}"))`.
Always verify the **raw** body, then deduplicate on `eventId`. Answer `2xx` quickly; `410 Gone` stops retries.

```php
<?php

use Loga\Sms\Models\V2\WebhookEvent;
use Loga\Sms\Webhook\LogaSmsWebhooks;

$rawBody = file_get_contents('php://input');

if (!LogaSmsWebhooks::verifySignature($rawBody, $_SERVER, getenv('LOGA_SMS_API_KEY'))) {
    http_response_code(401);
    exit;
}

$event = LogaSmsWebhooks::parseEvent($rawBody);
if ($event->getEventType() === WebhookEvent::MESSAGE_FAILED) {
    error_log($event->getData()->getMessageId() . ' failed: ' . $event->getData()->getError()->getCode());
}
http_response_code(204);
```

`verifySignature` accepts `$_SERVER`, `getallheaders()` or PSR-7 style header arrays; with a PSR-7 request use
`LogaSmsWebhooks::verifyRequest($request, $apiKey)`. The default tolerance is 300 seconds.

## Versioning and support

| SDK line | API V1 | API V2 | Branch | Status |
|---|---|---|---|---|
| 2.x | Yes, unchanged | Yes | `main`, `2.x` | Active |
| 1.x | Yes | No | `1.x` | Maintenance (bug and security fixes) |

The SDK follows [Semantic Versioning](https://semver.org/). See [VERSIONING.md](VERSIONING.md) for the
branch model, support periods, deprecation policy and release process.

## Migrating from 1.x

| 1.x | 2.x |
|---|---|
| Token from `/oauth/v1/token` (form `clientId`/`clientSecret`) | `/oauth/v2/token` with HTTP Basic. Set `LOGA_SMS_TOKEN_URL` to the v1 URL to keep the old flow |
| `send($to, $message, ...)` → `SMSSendResponse` | `sendMessage(SendMessageRequest, $idempotencyKey)` → `Message` |
| `getExternalRefNo()` | `getMessageId()` |
| `checkStatus($externalRefNo)` | `getMessage($messageId)` or `searchMessages(...)` |
| `SmsPriority::QUEUED` | `SmsPriority::CAMPAIGN` |
| Guzzle exceptions | `LogaSmsApiException` with a stable `getErrorCode()` |
| Unsigned callback | Signed webhook, verify with `LogaSmsWebhooks` |

`send()` and `checkStatus()` still work unchanged against the V1 endpoints. Deploy a server exposing `/oauth/v2/token`
before upgrading, or pin `LOGA_SMS_TOKEN_URL` to `/oauth/v1/token`.

## API Reference

| Method | Parameters | Description |
|---|---|---|
| `sendMessage()` | `SendMessageRequest $request, ?string $idempotencyKey` | V2: send one message |
| `sendBatch()` | `BatchMessage[] $messages` | V2: send up to 100 messages, one result per item |
| `getMessage()` | `string $messageId` | V2: read one message |
| `searchMessages()` | `?MessageSearch $search` | V2: paginated search (`page`, `size` 5/10/20/50/100) |
| `getAccount()` | — | V2: scopes, allowed priorities, rate limits and current usage |
| `send()` | `$to, $message, $priority, $senderName, $callbackUrl, $idempotencyKey` | V1: send an SMS |
| `checkStatus()` | `$externalRefNo, $idempotencyKey` | V1: check delivery status (provide at least one) |

### Models

| Class | Properties |
|---|---|
| `V2\Message` | `getMessageId()`, `getStatus()`, `getReceiverAddress()`, `getSenderName()`, `getPriority()`, `getRoute()`, `getSegments()`, `getEncoding()`, `getClientReference()`, `getMetadata()`, `getError()`, `getCreatedAt()`, `getUpdatedAt()`, `getSentAt()`, `isReplayed()`, `isFinal()` |
| `V2\MessagePage` | `getItems()`, `getPage()`, `getSize()`, `getTotalItems()`, `getTotalPages()`, `hasNext()` |
| `V2\BatchSendResponse` | `getAccepted()`, `getRejected()`, `getResults()` (`BatchItemResult`) |
| `V2\Account` | `getClientId()`, `getApplicationName()`, `getBilling()`, `getScopes()`, `hasScope()`, `getAllowedPriorities()`, `allowsPriority()`, `getRateLimits()`, `getUsage()` |
| `V2\WebhookEvent` | `getEventId()`, `getEventType()`, `getApiVersion()`, `getCreatedAt()`, `getData()` |
| `SMSSendResponse` | `getExternalRefNo()`, `getStatus()`, `getMessage()` |
| `SmsStatusResponse` | `getExternalRefNo()`, `getStatus()`, `getReceiverAddress()`, `getCreatedAt()`, `getUpdatedAt()`, `getMessage()` |
| `SmsPriority` | Constants: `INSTANT`, `TRANSACTION`, `CAMPAIGN`, `QUEUED` (V1 alias of `CAMPAIGN`) |

## Examples

A complete Slim 4 integration example is available under [`examples/slim-app/`](examples/slim-app/) with multiple send modes and status checking.
