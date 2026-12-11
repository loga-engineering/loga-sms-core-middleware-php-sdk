<?php

namespace Loga\Sms\Models\V2;

final class BatchMessage
{
    private string $idempotencyKey;
    private SendMessageRequest $request;

    public function __construct(string $idempotencyKey, SendMessageRequest $request)
    {
        $this->idempotencyKey = $idempotencyKey;
        $this->request = $request;
    }

    public static function of(string $idempotencyKey, SendMessageRequest $request): self
    {
        return new self($idempotencyKey, $request);
    }

    public function getRequest(): SendMessageRequest
    {
        return $this->request;
    }

    public function withRequest(SendMessageRequest $request): self
    {
        return new self($this->idempotencyKey, $request);
    }

    public function toArray(): array
    {
        return ['idempotencyKey' => $this->idempotencyKey] + $this->request->toArray();
    }
}
