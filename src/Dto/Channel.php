<?php

namespace Mltstephane\LaravelBuffer\Dto;

final readonly class Channel
{
    public function __construct(
        public string $id,
        public string $name,
        public string $service,
        public string $descriptor,
        public ?string $avatar,
        public ?string $externalLink,
        public bool $isDisconnected,
        public bool $isLocked,
        public bool $isQueuePaused,
        public ?string $timezone,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            service: (string) ($data['service'] ?? ''),
            descriptor: (string) ($data['descriptor'] ?? ''),
            avatar: isset($data['avatar']) ? (string) $data['avatar'] : null,
            externalLink: isset($data['externalLink']) ? (string) $data['externalLink'] : null,
            isDisconnected: (bool) ($data['isDisconnected'] ?? false),
            isLocked: (bool) ($data['isLocked'] ?? false),
            isQueuePaused: (bool) ($data['isQueuePaused'] ?? false),
            timezone: isset($data['timezone']) ? (string) $data['timezone'] : null,
        );
    }
}
