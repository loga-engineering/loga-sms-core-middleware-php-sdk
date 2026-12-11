<?php

namespace Loga\Sms\Models\V2;

final class Account
{
    const UNLIMITED = -1;

    private string $clientId;
    private string $applicationName;
    private string $billing;
    private array $scopes;
    private array $allowedPriorities;
    private array $rateLimits;
    private array $usage;

    public function __construct(array $data)
    {
        $this->clientId = (string) ($data['clientId'] ?? '');
        $this->applicationName = (string) ($data['applicationName'] ?? '');
        $this->billing = (string) ($data['billing'] ?? '');
        $this->scopes = $data['scopes'] ?? [];
        $this->allowedPriorities = $data['allowedPriorities'] ?? [];
        $this->rateLimits = array_map('intval', $data['rateLimits'] ?? []);
        $this->usage = array_map('intval', $data['usage'] ?? []);
    }

    public function getClientId(): string
    {
        return $this->clientId;
    }

    public function getApplicationName(): string
    {
        return $this->applicationName;
    }

    public function getBilling(): string
    {
        return $this->billing;
    }

    /**
     * @return string[]
     */
    public function getScopes(): array
    {
        return $this->scopes;
    }

    /**
     * @return string[] priorities this account may use (INSTANT, TRANSACTION, CAMPAIGN)
     */
    public function getAllowedPriorities(): array
    {
        return $this->allowedPriorities;
    }

    public function allowsPriority(string $priority): bool
    {
        $normalized = strtoupper($priority) === 'QUEUED' ? 'CAMPAIGN' : strtoupper($priority);
        return in_array($normalized, $this->allowedPriorities, true);
    }

    public function hasScope(string $scope): bool
    {
        return in_array($scope, $this->scopes, true);
    }

    /**
     * @return array{perMinute?: int, perHour?: int, perDay?: int}
     */
    public function getRateLimits(): array
    {
        return $this->rateLimits;
    }

    /**
     * @return array{minute?: int, hour?: int, day?: int}
     */
    public function getUsage(): array
    {
        return $this->usage;
    }
}
