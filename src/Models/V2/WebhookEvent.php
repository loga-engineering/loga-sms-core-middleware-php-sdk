<?php

namespace Loga\Sms\Models\V2;

final class WebhookEvent
{
    const MESSAGE_SENT = 'sms.message.sent';
    const MESSAGE_FAILED = 'sms.message.failed';
    const MESSAGE_UPDATED = 'sms.message.updated';

    private string $eventId;
    private string $eventType;
    private string $apiVersion;
    private ?string $createdAt;
    private Message $data;

    public function __construct(array $payload)
    {
        $this->eventId = (string) ($payload['eventId'] ?? '');
        $this->eventType = (string) ($payload['eventType'] ?? '');
        $this->apiVersion = (string) ($payload['apiVersion'] ?? '');
        $this->createdAt = $payload['createdAt'] ?? null;
        $this->data = new Message($payload['data'] ?? []);
    }

    public function getEventId(): string
    {
        return $this->eventId;
    }

    public function getEventType(): string
    {
        return $this->eventType;
    }

    public function getApiVersion(): string
    {
        return $this->apiVersion;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt ? new \DateTimeImmutable($this->createdAt) : null;
    }

    public function getData(): Message
    {
        return $this->data;
    }
}
