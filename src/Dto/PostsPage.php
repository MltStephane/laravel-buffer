<?php

namespace Mltstephane\LaravelBuffer\Dto;

final readonly class PostsPage
{
    /**
     * @param  array<int, Post>  $posts
     */
    public function __construct(
        public array $posts,
        public PageInfo $pageInfo,
    ) {}

    /**
     * Build a page from a Relay-style connection payload.
     *
     * @param  array<string, mixed>  $data  The "posts" query result.
     */
    public static function fromArray(array $data): self
    {
        $posts = array_map(
            static fn (array $edge): Post => Post::fromArray($edge['node'] ?? []),
            $data['edges'] ?? []
        );

        return new self(
            posts: $posts,
            pageInfo: PageInfo::fromArray($data['pageInfo'] ?? []),
        );
    }
}
