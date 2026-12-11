<?php

namespace Loga\Sms\Models\V2;

final class SendMessageRequest
{
    private string $receiverAddress;
    private string $message;
    private ?string $senderName = null;
    private ?string $priority = null;
    private ?string $clientReference = null;
    private ?array $metadata = null;
    private ?string $callbackUrl = null;

    public function __construct(string $receiverAddress, string $message)
    {
        $this->receiverAddress = $receiverAddress;
        $this->message = $message;
    }

    public static function fromArray(array $data): self
    {
        $request = new self((string) ($data['receiverAddress'] ?? ''), (string) ($data['message'] ?? ''));
        $request->senderName = $data['senderName'] ?? null;
        $request->priority = $data['priority'] ?? null;
        $request->clientReference = $data['clientReference'] ?? null;
        $request->metadata = $data['metadata'] ?? null;
        $request->callbackUrl = $data['callbackUrl'] ?? null;
        return $request;
    }

    public function withSenderName(?string $senderName): self
    {
        $copy = clone $this;
        $copy->senderName = $senderName;
        return $copy;
    }

    public function withPriority(?string $priority): self
    {
        $copy = clone $this;
        $copy->priority = $priority;
        return $copy;
    }

    public function withClientReference(?string $clientReference): self
    {
        $copy = clone $this;
        $copy->clientReference = $clientReference;
        return $copy;
    }

    public function withMetadata(?array $metadata): self
    {
        $copy = clone $this;
        $copy->metadata = $metadata;
        return $copy;
    }

    public function withCallbackUrl(?string $callbackUrl): self
    {
        $copy = clone $this;
        $copy->callbackUrl = $callbackUrl;
        return $copy;
    }

    public function getSenderName(): ?string
    {
        return $this->senderName;
    }

    public function getCallbackUrl(): ?string
    {
        return $this->callbackUrl;
    }

    public function toArray(): array
    {
        return array_filter([
            'receiverAddress' => $this->receiverAddress,
            'message' => $this->message,
            'senderName' => $this->senderName,
            'priority' => $this->priority,
            'clientReference' => $this->clientReference,
            'metadata' => $this->metadata,
            'callbackUrl' => $this->callbackUrl,
        ], static function ($value): bool {
            return $value !== null;
        });
    }
}
