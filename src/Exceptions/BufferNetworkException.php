<?php

namespace Mltstephane\LaravelBuffer\Exceptions;

use Throwable;

/**
 * A transport-level failure: the API could not be reached (timeout,
 * connection refused, DNS error, ...). The HTTP request never got a
 * response.
 */
class BufferNetworkException extends BufferException
{
    public function __construct(
        string $message = 'Could not reach the Buffer API.',
        ?Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }
}
