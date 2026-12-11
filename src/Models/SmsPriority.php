<?php

namespace Loga\Sms\Models;

final class SmsPriority
{
    const INSTANT = 'INSTANT';
    const TRANSACTION = 'TRANSACTION';
    const CAMPAIGN = 'CAMPAIGN';
    const QUEUED = 'QUEUED';

    private function __construct()
    {
    }
}
