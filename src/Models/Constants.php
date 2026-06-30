<?php

namespace Loga\Sms\Models;

class SmsPriority
{
    const INSTANT = 'INSTANT';
    const TRANSACTION = 'TRANSACTION';
    const CAMPAIGN = 'CAMPAIGN';
    const QUEUED = 'QUEUED';
}

class SMSRequestStatus
{
    const PENDING = 'PENDING';
    const QUEUED = 'QUEUED';
    const SENT = 'SENT';
    const FAILED = 'FAILED';
    const ERROR = 'ERROR';
}
