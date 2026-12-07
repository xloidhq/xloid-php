<?php

declare(strict_types=1);

namespace Xloid\Sdk;

use RuntimeException;

final class XloidApiException extends RuntimeException
{
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
        public readonly ?string $requestId = null,
        public readonly mixed $details = null,
    ) {
        parent::__construct($message, $status);
    }
}
