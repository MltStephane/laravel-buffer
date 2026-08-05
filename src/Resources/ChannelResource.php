<?php

namespace Mltstephane\LaravelBuffer\Resources;

use Mltstephane\LaravelBuffer\BufferClient;
use Mltstephane\LaravelBuffer\Dto\Channel;

final class ChannelResource
{
    private const CHANNEL_FIELDS = <<<'GRAPHQL'
        id
        name
        service
        descriptor
        avatar
        externalLink
        isDisconnected
        isLocked
        isQueuePaused
        timezone
        GRAPHQL;

    private const CHANNELS_QUERY = <<<'GRAPHQL'
        query Channels($organizationId: OrganizationId!) {
            channels(input: { organizationId: $organizationId }) {
        %s
            }
        }
        GRAPHQL;

    private const CHANNEL_QUERY = <<<'GRAPHQL'
        query Channel($id: ChannelId!) {
            channel(input: { id: $id }) {
        %s
            }
        }
        GRAPHQL;

    public function __construct(private readonly BufferClient $client) {}

    /**
     * List the channels of an organization.
     *
     * @return array<int, Channel>
     */
    public function all(?string $organizationId = null): array
    {
        $data = $this->client->query(
            sprintf(self::CHANNELS_QUERY, self::CHANNEL_FIELDS),
            ['organizationId' => $this->client->organizationId($organizationId)]
        );

        return array_map(
            static fn (array $channel): Channel => Channel::fromArray($channel),
            $data['channels'] ?? []
        );
    }

    /**
     * Fetch a single channel by id.
     */
    public function find(string $id): Channel
    {
        $data = $this->client->query(
            sprintf(self::CHANNEL_QUERY, self::CHANNEL_FIELDS),
            ['id' => $id]
        );

        return Channel::fromArray($data['channel'] ?? []);
    }
}
