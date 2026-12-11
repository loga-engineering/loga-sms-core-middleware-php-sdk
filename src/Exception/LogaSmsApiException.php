<?php

namespace Loga\Sms\Exception;

use Loga\Sms\Models\V2\FieldError;

class LogaSmsApiException extends LogaSmsException
{
    private int $status;
    private string $errorCode;
    private ?string $title;
    private ?string $detail;
    private ?string $traceId;
    private array $errors;
    private ?int $retryAfter;
    private array $problem;

    public function __construct(array $problem, ?int $retryAfter = null, ?\Throwable $previous = null)
    {
        $this->problem = $problem;
        $this->status = (int) ($problem['status'] ?? 0);
        $this->errorCode = (string) ($problem['code'] ?? '');
        $this->title = $problem['title'] ?? null;
        $this->detail = $problem['detail'] ?? null;
        $this->traceId = $problem['traceId'] ?? null;
        $this->errors = array_map(static function (array $error): FieldError {
            return new FieldError($error);
        }, $problem['errors'] ?? []);
        $this->retryAfter = $retryAfter;

        $reason = $this->detail ?? $this->title;
        parent::__construct(
            sprintf('HTTP %d %s%s', $this->status, $this->errorCode, $reason ? ': ' . $reason : ''),
            $this->status,
            $previous
        );
    }

    public static function isProblem($body): bool
    {
        return is_array($body) && isset($body['code'], $body['status'])
            && is_string($body['code']) && is_int($body['status']);
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function getDetail(): ?string
    {
        return $this->detail;
    }

    public function getTraceId(): ?string
    {
        return $this->traceId;
    }

    /**
     * @return FieldError[]
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getRetryAfter(): ?int
    {
        return $this->retryAfter;
    }

    public function getProblem(): array
    {
        return $this->problem;
    }

    public function isRetryable(): bool
    {
        return $this->status === 429 || $this->status >= 500 || $this->errorCode === 'REQUEST_IN_PROGRESS';
    }
}
