<?php

namespace Loga\Sms\Models\V2;

final class MessageError
{
    private string $code;
    private ?string $message;
    private ?string $providerCode;

    public function __construct(array $data)
    {
        $this->code = (string) ($data['code'] ?? '');
        $this->message = $data['message'] ?? null;
        $this->providerCode = $data['providerCode'] ?? null;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function getProviderCode(): ?string
    {
        return $this->providerCode;
    }
}
