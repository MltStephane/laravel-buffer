<?php

namespace Mltstephane\LaravelBuffer\Resources;

use Carbon\Carbon;
use DateTimeInterface;
use Mltstephane\LaravelBuffer\BufferClient;
use Mltstephane\LaravelBuffer\Dto\Post;
use Mltstephane\LaravelBuffer\Dto\PostsPage;
use Mltstephane\LaravelBuffer\Enums\QueuePosition;
use Mltstephane\LaravelBuffer\Enums\SchedulingType;
use Mltstephane\LaravelBuffer\Enums\ShareMode;
use Mltstephane\LaravelBuffer\Exceptions\GraphQLException;
use Mltstephane\LaravelBuffer\Models\BufferPost;
use Mltstephane\LaravelBuffer\Support\PostSyncer;

final class PostResource
{
    private const POST_FIELDS = <<<'GRAPHQL'
        id
        status
        text
        channelId
        channelService
        dueAt
        sentAt
        sharedNow
        shareMode
        schedulingType
        isCustomScheduled
        externalLink
        error {
            message
        }
        createdAt
        updatedAt
        GRAPHQL;

    private const POST_ACTION_MUTATION = <<<'GRAPHQL'
        mutation %s($input: %s!) {
            %s(input: $input) {
                ... on PostActionSuccess {
                    post {
        %s
                    }
                }
                ... on MutationError {
                    message
                }
            }
        }
        GRAPHQL;

    private const POST_QUERY = <<<'GRAPHQL'
        query Post($id: PostId!) {
            post(input: { id: $id }) {
        %s
            }
        }
        GRAPHQL;

    private readonly PostSyncer $syncer;

    public function __construct(
        private readonly BufferClient $client,
        ?PostSyncer $syncer = null
    ) {
        $this->syncer = $syncer ?? new PostSyncer($this);
    }

    /**
     * Create a post. The $input array is passed through to the API with
     * minimal normalization (DateTimeInterface values are converted to
     * ISO-8601 UTC strings; schedulingType and needsApproval default to
     * "automatic" and false when not provided). See CreatePostInput in the
     * Buffer API reference for the supported fields: text, channelId, mode,
     * schedulingType, dueAt, assets, metadata, needsApproval, saveToDraft,
     * tagIds, ...
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): Post
    {
        $input = $this->normalizeInput($input + [
            'schedulingType' => SchedulingType::Automatic->value,
            'needsApproval' => false,
        ]);

        $data = $this->client->mutate(
            sprintf(self::POST_ACTION_MUTATION, 'CreatePost', 'CreatePostInput', 'createPost', self::POST_FIELDS),
            ['input' => $input]
        );

        return $this->postFromMutation($data, 'createPost');
    }

    /**
     * Shortcut to add a post to the channel queue (mode: addToQueue).
     *
     * @param  array<string, mixed>  $extra  Any additional CreatePostInput fields.
     */
    public function queue(string $text, string $channelId, array $extra = []): Post
    {
        return $this->create(array_merge([
            'text' => $text,
            'channelId' => $channelId,
            'mode' => ShareMode::AddToQueue->value,
        ], $extra));
    }

    /**
     * Shortcut to schedule a post at a specific date (mode: customScheduled).
     *
     * @param  array<string, mixed>  $extra  Any additional CreatePostInput fields.
     */
    public function schedule(
        string $text,
        string $channelId,
        DateTimeInterface|string $dueAt,
        SchedulingType $schedulingType = SchedulingType::Automatic,
        array $extra = []
    ): Post {
        return $this->create(array_merge([
            'text' => $text,
            'channelId' => $channelId,
            'mode' => ShareMode::CustomScheduled->value,
            'schedulingType' => $schedulingType->value,
            'dueAt' => $dueAt,
        ], $extra));
    }

    /**
     * Edit an existing post. $input is merged over the post id and passed
     * through to the API (see EditPostInput in the Buffer API reference).
     *
     * @param  array<string, mixed>  $input
     */
    public function edit(string $postId, array $input): Post
    {
        $input = $this->normalizeInput($input);

        $data = $this->client->mutate(
            sprintf(self::POST_ACTION_MUTATION, 'EditPost', 'EditPostInput', 'editPost', self::POST_FIELDS),
            ['input' => array_merge(['id' => $postId], $input)]
        );

        return $this->postFromMutation($data, 'editPost');
    }

    /**
     * Delete a post on Buffer.
     */
    public function delete(string $postId): void
    {
        $data = $this->client->mutate(<<<'GRAPHQL'
            mutation DeletePost($input: DeletePostInput!) {
                deletePost(input: $input) {
                    ... on DeletePostSuccess {
                        id
                    }
                    ... on MutationError {
                        message
                    }
                }
            }
            GRAPHQL, ['input' => ['id' => $postId]]);

        $payload = $data['deletePost'] ?? [];

        if (! isset($payload['id'])) {
            throw new GraphQLException(
                [['message' => $payload['message'] ?? 'Failed to delete the post.']],
                $payload['message'] ?? 'Failed to delete the post.'
            );
        }
    }

    /**
     * Move a queued post to the top or bottom of its channel's queue.
     * Experimental Buffer API: the response payload is not interpreted.
     */
    public function moveInQueue(string $postId, QueuePosition $position): void
    {
        $this->client->mutate(<<<'GRAPHQL'
            mutation MovePostInQueue($input: MovePostInQueueInput!) {
                movePostInQueue(input: $input) {
                    ... on PostActionSuccess {
                        post {
                            id
                        }
                    }
                    ... on MutationError {
                        message
                    }
                }
            }
            GRAPHQL, ['input' => ['id' => $postId, 'position' => $position->value]]);
    }

    /**
     * List posts of an organization with Relay-style pagination.
     *
     * @param  array<string, mixed>  $filters  PostsFiltersInput fields (channelIds, status, dueAt, startDate, endDate, tagIds, ...).
     * @param  array<int, array<string, mixed>>  $sort  PostSortInput entries, e.g. [['field' => 'dueAt', 'direction' => 'DESC']].
     */
    public function list(
        ?string $organizationId = null,
        array $filters = [],
        int $first = 50,
        ?string $after = null,
        array $sort = []
    ): PostsPage {
        $input = ['organizationId' => $this->client->organizationId($organizationId)];

        if ($filters !== []) {
            $input['filter'] = $this->normalizeInput($filters);
        }

        if ($sort !== []) {
            $input['sort'] = $sort;
        }

        $variables = ['input' => $input, 'first' => $first];
        $declarations = '$input: PostsInput!, $first: Int';
        $arguments = 'input: $input, first: $first';

        if ($after !== null) {
            $variables['after'] = $after;
            $declarations .= ', $after: String';
            $arguments .= ', after: $after';
        }

        $query = "query Posts({$declarations}) {
            posts({$arguments}) {
                edges {
                    cursor
                    node {
                        ".self::POST_FIELDS.'
                    }
                }
                pageInfo {
                    endCursor
                    hasNextPage
                    startCursor
                    hasPreviousPage
                }
            }
        }';

        $data = $this->client->query($query, $variables);

        return PostsPage::fromArray($data['posts'] ?? []);
    }

    /**
     * Fetch a single post by id.
     */
    public function find(string $postId): Post
    {
        $data = $this->client->query(
            sprintf(self::POST_QUERY, self::POST_FIELDS),
            ['id' => $postId]
        );

        return Post::fromArray($data['post'] ?? []);
    }

    /**
     * Push a locally stored post to Buffer and keep the local row in sync.
     * On success the row's buffer_post_id, status, and response payload are
     * updated. On failure the row is marked as Failed with the error payload.
     */
    public function createFrom(BufferPost $post): Post
    {
        return $this->syncer->createFrom($post);
    }

    /**
     * Push the current local state of a post to Buffer (edits the remote
     * post) and refresh the local row.
     */
    public function updateFrom(BufferPost $post): Post
    {
        return $this->syncer->updateFrom($post);
    }

    /**
     * Delete the post on Buffer and mark the local row as Cancelled.
     */
    public function deleteFrom(BufferPost $post): void
    {
        $this->syncer->deleteFrom($post);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function postFromMutation(array $data, string $key): Post
    {
        $payload = $data[$key] ?? [];

        if (isset($payload['post'])) {
            return Post::fromArray($payload['post']);
        }

        throw new GraphQLException(
            [['message' => $payload['message'] ?? 'The Buffer API rejected the request.']],
            $payload['message'] ?? 'The Buffer API rejected the request.'
        );
    }

    /**
     * Convert DateTimeInterface values to ISO-8601 UTC strings, recursively.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function normalizeInput(array $input): array
    {
        array_walk_recursive($input, static function (&$value): void {
            if ($value instanceof DateTimeInterface) {
                $value = Carbon::parse($value)->utc()->toIso8601String();
            }
        });

        return $input;
    }
}
