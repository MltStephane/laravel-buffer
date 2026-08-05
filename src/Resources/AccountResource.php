<?php

namespace Mltstephane\LaravelBuffer\Resources;

use Mltstephane\LaravelBuffer\BufferClient;
use Mltstephane\LaravelBuffer\Dto\Account;
use Mltstephane\LaravelBuffer\Dto\Organization;

final class AccountResource
{
    public function __construct(private readonly BufferClient $client) {}

    /**
     * Retrieve the account tied to the configured API key.
     */
    public function get(): Account
    {
        $data = $this->client->query(<<<'GRAPHQL'
            query {
                account {
                    id
                    email
                    name
                    timezone
                    organizations {
                        id
                        name
                    }
                }
            }
            GRAPHQL);

        return Account::fromArray($data['account'] ?? []);
    }

    /**
     * The organizations the account belongs to.
     *
     * @return array<int, Organization>
     */
    public function organizations(): array
    {
        return $this->get()->organizations;
    }
}
