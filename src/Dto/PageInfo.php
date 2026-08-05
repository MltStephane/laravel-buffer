<?php

namespace Mltstephane\LaravelBuffer\Dto;

final readonly class PageInfo
{
    public function __construct(
        public ?string $endCursor,
        public bool $hasNextPage,
        public ?string $startCursor,
        public bool $hasPreviousPage,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            endCursor: isset($data['endCursor']) ? (string) $data['endCursor'] : null,
            hasNextPage: (bool) ($data['hasNextPage'] ?? false),
            startCursor: isset($data['startCursor']) ? (string) $data['startCursor'] : null,
            hasPreviousPage: (bool) ($data['hasPreviousPage'] ?? false),
        );
    }
}
