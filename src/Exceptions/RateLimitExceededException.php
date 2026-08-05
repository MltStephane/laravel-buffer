<?php

namespace Mltstephane\LaravelBuffer\Exceptions;

class RateLimitExceededException extends BufferException
{
    /**
     * @param  int|null  $retryAfter  Seconds to wait before retrying, as
     *                                advertised by the Retry-After response
     *                                header. Null when the header was absent.
     */
    public function __construct(
        public readonly ?int $retryAfter = null,
        string $message = 'The Buffer API rate limit has been exceeded.'
    ) {
        parent::__construct($message, 429);
    }
}
