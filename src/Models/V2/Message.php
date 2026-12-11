<?php

namespace Loga\Sms\Models\V2;

class Message
{
    private string $messageId;
    private string $status;
    private string $receiverAddress;
    private ?string $senderName;
    private string $priority;
    private ?string $route;
    private ?int $segments;
    private ?string $encoding;
    private ?string $clientReference;
    private array $metadata;
    private ?MessageError $error;
    private ?string $createdAt;
    private ?string $updatedAt;
    private ?string $sentAt;
    private bool $replayed;

    public function __construct(array $data, bool $replayed = false)
    {
        $this->messageId = (string) ($data['messageId'] ?? '');
        $this->status = (string) ($data['status'] ?? '');
        $this->receiverAddress = (string) ($data['receiverAddress'] ?? '');
        $this->senderName = $data['senderName'] ?? null;
        $this->priority = (string) ($data['priority'] ?? '');
        $this->route = $data['route'] ?? null;
        $this->segments = isset($data['segments']) ? (int) $data['segments'] : null;
        $this->encoding = $data['encoding'] ?? null;
        $this->clientReference = $data['clientReference'] ?? null;
        $this->metadata = $data['metadata'] ?? [];
        $this->error = isset($data['error']) ? new MessageError($data['error']) : null;
        $this->createdAt = $data['createdAt'] ?? null;
        $this->updatedAt = $data['updatedAt'] ?? null;
        $this->sentAt = $data['sentAt'] ?? null;
        $this->replayed = $replayed;
    }

    public function getMessageId(): string
    {
        return $this->messageId;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getReceiverAddress(): string
    {
        return $this->receiverAddress;
    }

    public function getSenderName(): ?string
    {
        return $this->senderName;
    }

    public function getPriority(): string
    {
        return $this->priority;
    }

    public function getRoute(): ?string
    {
        return $this->route;
    }

    public function getSegments(): ?int
    {
        return $this->segments;
    }

    public function getEncoding(): ?string
    {
        return $this->encoding;
    }

    public function getClientReference(): ?string
    {
        return $this->clientReference;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function getError(): ?MessageError
    {
        return $this->error;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return self::instant($this->createdAt);
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return self::instant($this->updatedAt);
    }

    public function getSentAt(): ?\DateTimeImmutable
    {
        return self::instant($this->sentAt);
    }

    public function isReplayed(): bool
    {
        return $this->replayed;
    }

    public function isFinal(): bool
    {
        return in_array($this->status, [MessageStatus::SENT, MessageStatus::FAILED, MessageStatus::ERROR], true);
    }

    private static function instant(?string $value): ?\DateTimeImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }
        try {
            return new \DateTimeImmutable($value);
        } catch (\Exception $e) {
            return null;
        }
    }
}
