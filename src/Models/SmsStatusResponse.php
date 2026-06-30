<?php

namespace Loga\Sms\Models;

class SmsStatusResponse
{
    private string $externalRefNo;
    private string $status;
    private string $receiverAddress;
    private string $createdAt;
    private string $updatedAt;
    private string $message;

    public function __construct(array $data)
    {
        $this->externalRefNo = $data['externalRefNo'] ?? '';
        $this->status = $data['status'] ?? '';
        $this->receiverAddress = $data['receiverAddress'] ?? '';
        $this->createdAt = $data['createdAt'] ?? '';
        $this->updatedAt = $data['updatedAt'] ?? '';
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

    public function getReceiverAddress(): string
    {
        return $this->receiverAddress;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): string
    {
        return $this->updatedAt;
    }

    public function getMessage(): string
    {
        return $this->message;
    }
}
