<?php

namespace Loga\Sms\Models\V2;

final class BatchSendResponse
{
    private int $accepted;
    private int $rejected;
    private array $results;

    public function __construct(array $data)
    {
        $this->accepted = (int) ($data['accepted'] ?? 0);
        $this->rejected = (int) ($data['rejected'] ?? 0);
        $this->results = array_map(static function (array $item): BatchItemResult {
            return new BatchItemResult($item);
        }, $data['results'] ?? []);
    }

    public function getAccepted(): int
    {
        return $this->accepted;
    }

    public function getRejected(): int
    {
        return $this->rejected;
    }

    /**
     * @return BatchItemResult[]
     */
    public function getResults(): array
    {
        return $this->results;
    }
}
