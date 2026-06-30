<?php

namespace Loga\Sms\Tests;

use Loga\Sms\LogaSmsClient;
use PHPUnit\Framework\TestCase;

class LogaSmsClientTest extends TestCase
{
    public function testConstructorThrowsExceptionWithoutApiKey()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('LOGA SMS API Key is required');

        new LogaSmsClient('test-client-id', 'test-client-secret', '');
    }
}
