<?php

namespace Loga\Sms\Models;

final class SMSRequestStatus
{
    const PENDING = 'PENDING';
    const QUEUED = 'QUEUED';
    const SENT = 'SENT';
    const FAILED = 'FAILED';
    const ERROR = 'ERROR';

    private function __construct()
    {
    }
}
