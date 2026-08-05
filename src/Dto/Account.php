<?php

namespace Mltstephane\LaravelBuffer\Dto;

/**
 * @param  array<int, Organization>  $organizations
 */
final readonly class Account
{
    /**
     * @param  array<int, Organization>  $organizations
     */
    public function __construct(
        public string $id,
        public string $email,
        public string $name,
        public ?string $timezone,
        public array $organizations,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            email: (string) ($data['email'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            timezone: isset($data['timezone']) ? (string) $data['timezone'] : null,
            organizations: array_map(
                static fn (array $organization): Organization => Organization::fromArray($organization),
                $data['organizations'] ?? []
            ),
        );
    }
}
