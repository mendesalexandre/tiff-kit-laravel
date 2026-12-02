<?php

namespace TiffKit\Laravel\Exceptions;

use RuntimeException;

class TiffKitException extends RuntimeException
{
    public function __construct(string $message, public readonly ?int $exitCode = null, public readonly string $stderr = '')
    {
        parent::__construct($message, $exitCode ?? 0);
    }
}
