<?php

namespace Loga\Sms\Models\V2;

final class BatchItemResult
{
    private int $index;
    private string $idempotencyKey;
    private int $httpStatus;
    private ?Message $result;
    private ?array $problem;

    public function __construct(array $data)
    {
        $this->index = (int) ($data['index'] ?? 0);
        $this->idempotencyKey = (string) ($data['idempotencyKey'] ?? '');
        $this->httpStatus = (int) ($data['httpStatus'] ?? 0);
        $this->result = isset($data['result']) ? new Message($data['result']) : null;
        $this->problem = $data['problem'] ?? null;
    }

    public function getIndex(): int
    {
        return $this->index;
    }

    public function getIdempotencyKey(): string
    {
        return $this->idempotencyKey;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    public function getResult(): ?Message
    {
        return $this->result;
    }

    public function getProblem(): ?array
    {
        return $this->problem;
    }

    public function isAccepted(): bool
    {
        return $this->result !== null && $this->httpStatus >= 200 && $this->httpStatus < 300;
    }
}
