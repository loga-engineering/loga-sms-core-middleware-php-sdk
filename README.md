# Loga SMS PHP SDK

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4)](https://php.net)
[![Composer](https://img.shields.io/badge/composer-2.x-885630)](https://getcomposer.org)

**Official PHP SDK for the Loga SMS Core Middleware API** — send and track SMS messages programmatically with ease.

## Features

- SMS sending with `QUEUED`, `INSTANT`, `TRANSACTION`, `CAMPAIGN` priorities
- Delivery status checking by `externalRefNo` or `idempotencyKey`
- OAuth2 client credentials authentication with automatic token refresh + 401 retry
- Idempotency-Key support (header-based, Stripe convention)
- Environment variable or constructor configuration
- Configurable HTTP timeout
- PHP 7.4+ compatible

## Table of Contents

- [Installation](#installation)
- [Quick Start](#quick-start)
- [Configuration](#configuration)
- [Usage](#usage)
- [API Reference](#api-reference)
- [Examples](#examples)
- [Contributing](#contributing)
- [License](#license)

## Installation

```bash
composer require loga-engineering/sms-sdk:^1.0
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
| `LOGA_SMS_DEFAULT_SENDER_NAME` | `$defaultSenderName` | No | — |
| `LOGA_SMS_DEFAULT_CALLBACK_URL` | `$defaultCallbackUrl` | No | — |
| _(none)_ | `$timeout` | No | `30` |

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

### Error Handling

```php
<?php

use GuzzleHttp\Exception\GuzzleException;

try {
    $response = $client->send('+22370000000', 'Hello!');
} catch (GuzzleException $e) {
    echo "HTTP Error: " . $e->getCode() . " - " . $e->getMessage() . "\n";
}
```

## API Reference

| Method | Parameters | Description |
|---|---|---|
| `send()` | `$to, $message, $priority, $senderName, $callbackUrl, $idempotencyKey` | Send an SMS with full control |
| `checkStatus()` | `$externalRefNo, $idempotencyKey` | Check delivery status (provide at least one) |

### Response Models

| Class | Properties |
|---|---|
| `SMSSendResponse` | `getExternalRefNo()`, `getStatus()`, `getMessage()` |
| `SmsStatusResponse` | `getExternalRefNo()`, `getStatus()`, `getReceiverAddress()`, `getCreatedAt()`, `getUpdatedAt()`, `getMessage()` |
| `SmsPriority` | Constants: `QUEUED`, `INSTANT`, `TRANSACTION`, `CAMPAIGN` |

## Versioning and support

| SDK line | API V1 | API V2 | Branch | Status |
|---|---|---|---|---|
| 2.x | Yes, unchanged | Yes | `main`, `2.x` | Active |
| 1.x | Yes | No | `1.x` | Maintenance (bug and security fixes) |

The SDK follows [Semantic Versioning](https://semver.org/). See [VERSIONING.md](VERSIONING.md) for the
branch model, support periods, deprecation policy and release process.

## Examples

A complete Slim 4 integration example is available under [`examples/slim-app/`](examples/slim-app/) with multiple send modes and status checking.
