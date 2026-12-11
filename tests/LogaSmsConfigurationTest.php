<?php

namespace Loga\Sms\Tests;

use GuzzleHttp\Client;
use Loga\Sms\LogaSmsClient;
use Loga\Sms\Models\V2\Account;
use PHPUnit\Framework\TestCase;

class LogaSmsConfigurationTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('LOGA_SMS_TIMEOUT_MS');
        putenv('LOGA_SMS_CONNECT_TIMEOUT_MS');
    }

    public function testDefaultTimeouts(): void
    {
        $config = $this->guzzleConfig(LogaSmsClient::fromConfig(['apiKey' => 'api-key']));

        $this->assertEqualsWithDelta(30.0, $config['timeout'], 0.0001);
        $this->assertEqualsWithDelta(10.0, $config['connect_timeout'], 0.0001);
    }

    public function testTimeoutsAreReadFromTheEnvironmentInMilliseconds(): void
    {
        putenv('LOGA_SMS_TIMEOUT_MS=45000');
        putenv('LOGA_SMS_CONNECT_TIMEOUT_MS=2500');

        $config = $this->guzzleConfig(LogaSmsClient::fromConfig(['apiKey' => 'api-key']));

        $this->assertEqualsWithDelta(45.0, $config['timeout'], 0.0001);
        $this->assertEqualsWithDelta(2.5, $config['connect_timeout'], 0.0001);
    }

    public function testExplicitOptionsOverrideTheEnvironment(): void
    {
        putenv('LOGA_SMS_TIMEOUT_MS=45000');

        $config = $this->guzzleConfig(LogaSmsClient::fromConfig(['apiKey' => 'api-key', 'timeout' => 5, 'connectTimeout' => 1.5]));

        $this->assertEqualsWithDelta(5.0, $config['timeout'], 0.0001);
        $this->assertEqualsWithDelta(1.5, $config['connect_timeout'], 0.0001);
    }

    public function testInvalidEnvironmentTimeoutIsRejected(): void
    {
        putenv('LOGA_SMS_TIMEOUT_MS=30s');

        $this->expectException(\InvalidArgumentException::class);
        LogaSmsClient::fromConfig(['apiKey' => 'api-key']);
    }

    public function testAccountExposesAllowedPriorities(): void
    {
        $account = new Account(['clientId' => 'client-1', 'allowedPriorities' => ['TRANSACTION', 'CAMPAIGN']]);

        $this->assertSame(['TRANSACTION', 'CAMPAIGN'], $account->getAllowedPriorities());
        $this->assertTrue($account->allowsPriority('queued'));
        $this->assertFalse($account->allowsPriority('INSTANT'));
    }

    private function guzzleConfig(LogaSmsClient $client): array
    {
        $property = new \ReflectionProperty(LogaSmsClient::class, 'client');
        if (PHP_VERSION_ID < 80100) {
            $property->setAccessible(true);
        }
        /** @var Client $guzzle */
        $guzzle = $property->getValue($client);

        return ['timeout' => $guzzle->getConfig('timeout'), 'connect_timeout' => $guzzle->getConfig('connect_timeout')];
    }
}
