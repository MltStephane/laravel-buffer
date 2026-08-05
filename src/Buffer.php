<?php

namespace Mltstephane\LaravelBuffer;

use Mltstephane\LaravelBuffer\Resources\AccountResource;
use Mltstephane\LaravelBuffer\Resources\ChannelResource;
use Mltstephane\LaravelBuffer\Resources\PostResource;
use Mltstephane\LaravelBuffer\Resources\PublicationResource;

/**
 * Main entry point of the package. Access the typed resources or drop down
 * to the raw GraphQL client through the facade:
 *
 *     Buffer::posts()->queue('Hello!', $channelId);
 *     Buffer::graphql()->query('query { account { id } }');
 */
final class Buffer
{
    public function __construct(private readonly BufferClient $client) {}

    /**
     * The account bound to the configured API key.
     */
    public function account(): AccountResource
    {
        return new AccountResource($this->client);
    }

    /**
     * Channels of your organizations.
     */
    public function channels(): ChannelResource
    {
        return new ChannelResource($this->client);
    }

    /**
     * Posts: create, schedule, edit, delete, paginate and sync locally.
     */
    public function posts(): PostResource
    {
        return new PostResource($this->client);
    }

    /**
     * Publications: fan a shared post out to a selected set of channels.
     */
    public function publications(): PublicationResource
    {
        return new PublicationResource($this->client, new PostResource($this->client));
    }

    /**
     * Escape hatch: the raw GraphQL client (query / mutate).
     */
    public function graphql(): BufferClient
    {
        return $this->client;
    }
}
