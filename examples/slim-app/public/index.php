<?php

use DI\Container;
use Loga\Sms\LogaSmsClient;
use Loga\Sms\Models\SmsPriority;
use Slim\Factory\AppFactory;
use Slim\Psr7\Request;
use Slim\Psr7\Response;

require __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

$container = new Container();
$container->set(LogaSmsClient::class, function () {
    return new LogaSmsClient(
        clientId: $_ENV['LOGA_SMS_CLIENT_ID'] ?? null,
        clientSecret: $_ENV['LOGA_SMS_CLIENT_SECRET'] ?? null,
        apiKey: $_ENV['LOGA_SMS_API_KEY'] ?? null,
        baseUrl: $_ENV['LOGA_SMS_BASE_URL'] ?? null,
        defaultSenderName: $_ENV['LOGA_SMS_DEFAULT_SENDER_NAME'] ?? null,
        defaultCallbackUrl: $_ENV['LOGA_SMS_DEFAULT_CALLBACK_URL'] ?? null,
    );
});

AppFactory::setContainer($container);
$app = AppFactory::create();
$app->addBodyParsingMiddleware();
$app->addErrorMiddleware(true, true, true);

$jsonResponse = function (Response $response, array $data, int $status = 200): Response {
    $response->getBody()->write(json_encode($data));
    return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
};

// POST /sms/send/default
$app->post('/sms/send/default', function (Request $request, Response $response) use ($jsonResponse) {
    try {
        $body = $request->getParsedBody();
        $client = $this->get(LogaSmsClient::class);
        $result = $client->send($body['to'], $body['message']);
        return $jsonResponse($response, [
            'externalRefNo' => $result->getExternalRefNo(),
            'status' => $result->getStatus(),
            'message' => $result->getMessage(),
            'mode' => 'default sender + default callback',
        ]);
    } catch (\Exception $e) {
        return $jsonResponse($response, ['error' => $e->getMessage()], 500);
    }
});

// POST /sms/send/custom-sender
$app->post('/sms/send/custom-sender', function (Request $request, Response $response) use ($jsonResponse) {
    try {
        $body = $request->getParsedBody();
        $client = $this->get(LogaSmsClient::class);
        $result = $client->send(
            to: $body['to'],
            message: $body['message'],
            senderName: $body['senderName']
        );
        return $jsonResponse($response, [
            'externalRefNo' => $result->getExternalRefNo(),
            'status' => $result->getStatus(),
            'message' => $result->getMessage(),
            'mode' => 'custom sender: ' . $body['senderName'],
        ]);
    } catch (\Exception $e) {
        return $jsonResponse($response, ['error' => $e->getMessage()], 500);
    }
});

// POST /sms/send/custom-callback
$app->post('/sms/send/custom-callback', function (Request $request, Response $response) use ($jsonResponse) {
    try {
        $body = $request->getParsedBody();
        $client = $this->get(LogaSmsClient::class);
        $result = $client->send(
            to: $body['to'],
            message: $body['message'],
            callbackUrl: $body['callbackUrl']
        );
        return $jsonResponse($response, [
            'externalRefNo' => $result->getExternalRefNo(),
            'status' => $result->getStatus(),
            'message' => $result->getMessage(),
            'mode' => 'custom callback: ' . $body['callbackUrl'],
        ]);
    } catch (\Exception $e) {
        return $jsonResponse($response, ['error' => $e->getMessage()], 500);
    }
});

// POST /sms/send/full
$app->post('/sms/send/full', function (Request $request, Response $response) use ($jsonResponse) {
    try {
        $body = $request->getParsedBody();
        $priority = strtoupper($body['priority'] ?? 'QUEUED');

        $validPriorities = [SmsPriority::INSTANT, SmsPriority::TRANSACTION, SmsPriority::CAMPAIGN, SmsPriority::QUEUED];
        if (!in_array($priority, $validPriorities, true)) {
            return $jsonResponse($response, [
                'error' => 'Invalid priority. Use: INSTANT, TRANSACTION, CAMPAIGN, QUEUED',
            ], 400);
        }

        $client = $this->get(LogaSmsClient::class);
        $result = $client->send(
            to: $body['to'],
            message: $body['message'],
            priority: $priority,
            senderName: $body['senderName'] ?? null,
            callbackUrl: $body['callbackUrl'] ?? null,
        );
        return $jsonResponse($response, [
            'externalRefNo' => $result->getExternalRefNo(),
            'status' => $result->getStatus(),
            'message' => $result->getMessage(),
            'mode' => 'full control',
            'priority' => $priority,
        ]);
    } catch (\Exception $e) {
        return $jsonResponse($response, ['error' => $e->getMessage()], 500);
    }
});

// GET /sms/status
$app->get('/sms/status', function (Request $request, Response $response) use ($jsonResponse) {
    try {
        $params = $request->getQueryParams();
        $client = $this->get(LogaSmsClient::class);
        $status = $client->checkStatus($params['externalRefNo'] ?? null, $params['idempotencyKey'] ?? null);
        return $jsonResponse($response, [
            'externalRefNo' => $status->getExternalRefNo(),
            'status' => $status->getStatus(),
            'receiverAddress' => $status->getReceiverAddress(),
            'createdAt' => $status->getCreatedAt(),
            'updatedAt' => $status->getUpdatedAt(),
            'message' => $status->getMessage(),
        ]);
    } catch (\Exception $e) {
        return $jsonResponse($response, ['error' => $e->getMessage()], 404);
    }
});

$app->run();
