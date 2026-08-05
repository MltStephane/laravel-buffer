<?php

namespace Mltstephane\LaravelBuffer\Support;

use InvalidArgumentException;
use Mltstephane\LaravelBuffer\Dto\Post;
use Mltstephane\LaravelBuffer\Enums\PostStatus;
use Mltstephane\LaravelBuffer\Enums\ShareMode;
use Mltstephane\LaravelBuffer\Exceptions\BufferException;
use Mltstephane\LaravelBuffer\Models\BufferPost;
use Mltstephane\LaravelBuffer\Resources\PostResource;

/**
 * Bridges the BufferPost local model with the Buffer API.
 *
 * Every operation calls the API first, then updates the local row
 * (buffer_post_id, status, response and error payloads). Any BufferException
 * thrown by the API call marks the row as Failed before being re-thrown.
 */
final class PostSyncer
{
    public function __construct(private readonly PostResource $posts) {}

    /**
     * Push a locally stored post to Buffer (createPost) and record the
     * remote id on the local row.
     */
    public function createFrom(BufferPost $post): Post
    {
        return $this->run($post, function () use ($post): Post {
            $apiPost = $this->posts->create($this->inputFromLocalPost($post));

            $post->forceFill([
                'buffer_post_id' => $apiPost->id,
                'status' => $this->localStatus($apiPost),
                'response' => $apiPost->toArray(),
                'error' => null,
            ])->save();

            return $apiPost;
        });
    }

    /**
     * Push the current local state of a post to Buffer (editPost) and
     * refresh the local row.
     */
    public function updateFrom(BufferPost $post): Post
    {
        $this->assertPushed($post);

        return $this->run($post, function () use ($post): Post {
            $apiPost = $this->posts->edit($post->buffer_post_id, $this->inputFromLocalPost($post));

            $post->forceFill([
                'status' => $this->localStatus($apiPost),
                'response' => $apiPost->toArray(),
                'error' => null,
            ])->save();

            return $apiPost;
        });
    }

    /**
     * Delete the post on Buffer (deletePost) and mark the local row as
     * Cancelled. buffer_post_id is kept as a trace of the remote post.
     */
    public function deleteFrom(BufferPost $post): void
    {
        $this->assertPushed($post);

        $this->run($post, function () use ($post): void {
            $this->posts->delete($post->buffer_post_id);

            $post->forceFill([
                'status' => PostStatus::Cancelled,
                'response' => null,
                'error' => null,
            ])->save();
        });
    }

    private function assertPushed(BufferPost $post): void
    {
        if ($post->buffer_post_id === null) {
            throw new InvalidArgumentException(
                'Cannot update or delete a post that has not been pushed to Buffer yet.'
            );
        }
    }

    /**
     * @template T
     *
     * @param  callable(): T  $operation
     * @return T
     */
    private function run(BufferPost $post, callable $operation): mixed
    {
        try {
            return $operation();
        } catch (BufferException $exception) {
            $this->markFailed($post, $exception);

            throw $exception;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function inputFromLocalPost(BufferPost $post): array
    {
        $input = [
            'text' => $post->text,
            'channelId' => $post->channel_id,
            'mode' => ($post->share_mode ?? ShareMode::AddToQueue)->value,
        ];

        if ($post->due_at !== null) {
            $input['dueAt'] = $post->due_at;
        }

        if ($post->scheduling_type !== null) {
            $input['schedulingType'] = $post->scheduling_type->value;
        }

        return $input;
    }

    private function localStatus(Post $apiPost): PostStatus
    {
        return match ($apiPost->status) {
            'sent' => PostStatus::Sent,
            'error' => PostStatus::Failed,
            'draft', 'needs_approval' => PostStatus::Draft,
            default => PostStatus::Scheduled,
        };
    }

    private function markFailed(BufferPost $post, BufferException $exception): void
    {
        $post->forceFill([
            'status' => PostStatus::Failed,
            'error' => [
                'message' => $exception->getMessage(),
                'exception' => $exception::class,
            ],
        ])->save();
    }
}
