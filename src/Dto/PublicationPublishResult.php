<?php

namespace Mltstephane\LaravelBuffer\Dto;

/**
 * Aggregated outcomes of a fan-out publish or cancel operation, one result
 * per channel.
 */
final readonly class PublicationPublishResult
{
    /**
     * @param  list<ChannelPublishResult>  $results
     */
    public function __construct(public array $results) {}

    /**
     * @return list<ChannelPublishResult>
     */
    public function successful(): array
    {
        return array_values(array_filter(
            $this->results,
            static fn (ChannelPublishResult $result): bool => $result->error === null
        ));
    }

    /**
     * @return list<ChannelPublishResult>
     */
    public function failed(): array
    {
        return array_values(array_filter(
            $this->results,
            static fn (ChannelPublishResult $result): bool => $result->error !== null
        ));
    }

    /**
     * True only when at least one channel was processed and none of them
     * failed.
     */
    public function allSucceeded(): bool
    {
        return $this->results !== [] && $this->failed() === [];
    }
}
