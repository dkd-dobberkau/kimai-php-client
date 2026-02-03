<?php

declare(strict_types=1);

namespace Kimai\Exception;

final class RateLimitException extends KimaiException
{
    public function __construct(
        string $message,
        private readonly ?int $retryAfter = null,
        ?string $responseBody = null,
    ) {
        parent::__construct($message, 429, $responseBody);
    }

    public function getRetryAfter(): ?int
    {
        return $this->retryAfter;
    }
}
