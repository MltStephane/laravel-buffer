<?php

namespace Mltstephane\LaravelBuffer\Exceptions;

class AuthenticationException extends BufferException
{
    public function __construct(string $message = 'The provided Buffer API key is invalid or unauthorized.')
    {
        parent::__construct($message, 401);
    }
}
