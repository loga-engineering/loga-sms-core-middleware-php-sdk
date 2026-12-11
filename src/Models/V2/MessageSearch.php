<?php

namespace Loga\Sms\Models\V2;

final class MessageSearch
{
    private array $criteria = [];

    public static function create(): self
    {
        return new self();
    }

    public function idempotencyKey(string $idempotencyKey): self
    {
        return $this->with('idempotencyKey', $idempotencyKey);
    }

    public function clientReference(string $clientReference): self
    {
        return $this->with('clientReference', $clientReference);
    }

    public function status(string $status): self
    {
        return $this->with('status', $status);
    }

    public function receiverAddress(string $receiverAddress): self
    {
        return $this->with('receiverAddress', $receiverAddress);
    }

    public function from(\DateTimeInterface $from): self
    {
        return $this->with('from', self::instant($from));
    }

    public function until(\DateTimeInterface $until): self
    {
        return $this->with('until', self::instant($until));
    }

    public function page(int $page): self
    {
        return $this->with('page', (string) $page);
    }

    public function size(int $size): self
    {
        return $this->with('size', (string) $size);
    }

    public function toQuery(): array
    {
        return $this->criteria;
    }

    private function with(string $name, string $value): self
    {
        $copy = clone $this;
        $copy->criteria[$name] = $value;
        return $copy;
    }

    private static function instant(\DateTimeInterface $value): string
    {
        return \DateTimeImmutable::createFromFormat('U.u', $value->format('U.u'))
            ->setTimezone(new \DateTimeZone('UTC'))
            ->format('Y-m-d\TH:i:s\Z');
    }
}
