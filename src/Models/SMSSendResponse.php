<?php

namespace Loga\Sms\Models;

class SMSSendResponse
{
    private string $externalRefNo;
    private string $status;
    private string $message;

    public function __construct(array $data)
    {
        $this->externalRefNo = $data['externalRefNo'] ?? '';
        $this->status = $data['status'] ?? '';
        $this->message = $data['message'] ?? '';
    }

    public function getExternalRefNo(): string
    {
        return $this->externalRefNo;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getMessage(): string
    {
        return $this->message;
    }
}
