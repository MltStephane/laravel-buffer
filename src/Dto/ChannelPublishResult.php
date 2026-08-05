<?php

namespace Mltstephane\LaravelBuffer\Dto;

use Mltstephane\LaravelBuffer\Exceptions\BufferException;

/**
 * Outcome of the publish/cancel attempt for a single channel. A success
 * carries the remote Post (null for a cancel), a failure carries the
 * exception that aborted the channel.
 */
final readonly class ChannelPublishResult
{
    public function __construct(
        public string $channelId,
        public ?Post $post,
        public ?BufferException $error,
    ) {}
}
