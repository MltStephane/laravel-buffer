<?php

namespace Mltstephane\LaravelBuffer\Exceptions;

class ApiException extends BufferException
{
    /**
     * @param  array<string, mixed>  $payload  The decoded response body, when available.
     */
    public function __construct(
        public readonly int $status,
        public readonly array $payload = [],
        string $message = ''
    ) {
        parent::__construct(
            $message !== '' ? $message : "The Buffer API request failed with HTTP status {$status}.",
            $status
        );
    }
}
