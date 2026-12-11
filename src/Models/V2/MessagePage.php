<?php

namespace Loga\Sms\Models\V2;

final class MessagePage
{
    private array $items;
    private int $page;
    private int $size;
    private int $totalItems;
    private int $totalPages;

    public function __construct(array $data)
    {
        $this->items = array_map(static function (array $item): Message {
            return new Message($item);
        }, $data['items'] ?? []);
        $this->page = (int) ($data['page'] ?? 0);
        $this->size = (int) ($data['size'] ?? 0);
        $this->totalItems = (int) ($data['totalItems'] ?? 0);
        $this->totalPages = (int) ($data['totalPages'] ?? 0);
    }

    /**
     * @return Message[]
     */
    public function getItems(): array
    {
        return $this->items;
    }

    public function getPage(): int
    {
        return $this->page;
    }

    public function getSize(): int
    {
        return $this->size;
    }

    public function getTotalItems(): int
    {
        return $this->totalItems;
    }

    public function getTotalPages(): int
    {
        return $this->totalPages;
    }

    public function hasNext(): bool
    {
        return $this->page + 1 < $this->totalPages;
    }
}
