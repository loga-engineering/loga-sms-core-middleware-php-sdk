<?php

namespace Loga\Sms\Models\V2;

final class FieldError
{
    private string $field;
    private string $message;

    public function __construct(array $data)
    {
        $this->field = (string) ($data['field'] ?? '');
        $this->message = (string) ($data['message'] ?? '');
    }

    public function getField(): string
    {
        return $this->field;
    }

    public function getMessage(): string
    {
        return $this->message;
    }
}
