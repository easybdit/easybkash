<?php

namespace EasyBkash;

class BKashException extends \RuntimeException
{
    public function __construct(string $message, public readonly ?string $statusCode = null, public readonly ?array $response = null, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
