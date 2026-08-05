<?php

namespace Mltstephane\LaravelBuffer\Resources;

use Illuminate\Support\Collection;
use InvalidArgumentException;
use Mltstephane\LaravelBuffer\BufferClient;
use Mltstephane\LaravelBuffer\Dto\ChannelPublishResult;
use Mltstephane\LaravelBuffer\Dto\PublicationPublishResult;
use Mltstephane\LaravelBuffer\Enums\PostStatus;
use Mltstephane\LaravelBuffer\Enums\PublicationStatus;
use Mltstephane\LaravelBuffer\Exceptions\BufferException;
use Mltstephane\LaravelBuffer\Models\BufferPost;
use Mltstephane\LaravelBuffer\Models\BufferPublication;

/**
 * Multi-channel publications. A publication fans a shared text out to a
 * fixed set of channels: create() only stores a local draft (zero API
 * calls), publish() pushes one BufferPost per channel through the existing
 * PostResource sync path, edit() refreshes a draft before it is pushed and
 * cancel() deletes pushed children or marks the rest as cancelled.
 */
final class PublicationResource
{
    private readonly PostResource $posts;

    public function __construct(
        private readonly BufferClient $client,
        ?PostResource $posts = null,
    ) {
        $this->posts = $posts ?? new PostResource($this->client);
    }

    /**
     * Create a local draft publication with one child BufferPost per channel.
     * No API call is made: the fan-out happens on publish().
     *
     * @param  array<string, mixed>  $input  text (string), channelIds (non-empty list of strings),
     *                                       textOverrides (optional map channelId => string),
     *                                       due_at, share_mode, scheduling_type.
     */
    public function create(array $input): BufferPublication
    {
        $text = (string) ($input['text'] ?? '');
        $channelIds = $this->channelIds($input);
        $textOverrides = $input['textOverrides'] ?? [];

        if (! is_array($textOverrides)) {
            $textOverrides = [];
        }

        $publication = BufferPublication::create([
            'text' => $text,
            'due_at' => $input['due_at'] ?? null,
            'share_mode' => $input['share_mode'] ?? null,
            'scheduling_type' => $input['scheduling_type'] ?? null,
            'status' => PublicationStatus::Draft,
        ]);

        foreach ($channelIds as $channelId) {
            $override = $textOverrides[$channelId] ?? null;

            $publication->posts()->create([
                'channel_id' => $channelId,
                'text' => $override ?? $text,
                'text_override' => $override,
                'due_at' => $publication->due_at,
                'share_mode' => $publication->share_mode,
                'scheduling_type' => $publication->scheduling_type,
                'status' => PostStatus::Draft,
            ]);
        }

        return $publication;
    }

    /**
     * Push one post per channel through PostResource::createFrom. A failure
     * on a channel is collected instead of blocking the others. The
     * aggregate status is recomputed from the child statuses afterwards.
     */
    public function publish(BufferPublication $publication): PublicationPublishResult
    {
        $this->assertNotPushed($publication);

        $results = [];

        foreach ($publication->posts as $post) {
            try {
                $apiPost = $this->posts->createFrom($post);

                $results[] = new ChannelPublishResult($post->channel_id, $apiPost, null);
            } catch (BufferException $exception) {
                $results[] = new ChannelPublishResult($post->channel_id, null, $exception);
            }
        }

        $publication->status = $this->aggregateStatus($publication->posts);
        $publication->save();

        return new PublicationPublishResult($results);
    }

    /**
     * Edit a draft publication before it is pushed. The shared fields are
     * updated on the aggregate and propagated to every child; the shared
     * text only reaches children without a text override.
     *
     * @param  array<string, mixed>  $input
     */
    public function edit(BufferPublication $publication, array $input): BufferPublication
    {
        $this->assertNotPushed($publication);

        $publication->fill([
            'text' => $input['text'] ?? $publication->text,
            'due_at' => $input['due_at'] ?? $publication->due_at,
            'share_mode' => $input['share_mode'] ?? $publication->share_mode,
            'scheduling_type' => $input['scheduling_type'] ?? $publication->scheduling_type,
        ])->save();

        foreach ($publication->posts as $post) {
            $update = [
                'due_at' => $publication->due_at,
                'share_mode' => $publication->share_mode,
                'scheduling_type' => $publication->scheduling_type,
            ];

            if ($post->text_override === null) {
                $update['text'] = $publication->text;
            }

            $post->fill($update)->save();
        }

        return $publication;
    }

    /**
     * Cancel a publication: pushed children are deleted remotely (deleteFrom)
     * and marked Cancelled, unpushed children are marked Cancelled directly.
     * Failures are collected per channel and the aggregate status is
     * recomputed afterwards.
     */
    public function cancel(BufferPublication $publication): PublicationPublishResult
    {
        $results = [];

        foreach ($publication->posts as $post) {
            if ($post->buffer_post_id === null) {
                $post->forceFill(['status' => PostStatus::Cancelled])->save();

                $results[] = new ChannelPublishResult($post->channel_id, null, null);

                continue;
            }

            try {
                $this->posts->deleteFrom($post);

                $results[] = new ChannelPublishResult($post->channel_id, null, null);
            } catch (BufferException $exception) {
                $results[] = new ChannelPublishResult($post->channel_id, null, $exception);
            }
        }

        $publication->status = $this->aggregateStatus($publication->posts);
        $publication->save();

        return new PublicationPublishResult($results);
    }

    /**
     * Aggregate status of a publication: no children = Draft, one distinct
     * child status = that status, mixed child statuses = Partial.
     *
     * @param  Collection<int, BufferPost>  $posts
     */
    private function aggregateStatus(Collection $posts): PublicationStatus
    {
        $statuses = $posts
            ->map(fn (BufferPost $post): string => $post->status->value)
            ->unique()
            ->values();

        if ($statuses->isEmpty()) {
            return PublicationStatus::Draft;
        }

        if ($statuses->count() === 1) {
            return PublicationStatus::from($statuses->first());
        }

        return PublicationStatus::Partial;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return list<string>
     */
    private function channelIds(array $input): array
    {
        $channelIds = $input['channelIds'] ?? [];

        if (! is_array($channelIds) || $channelIds === []) {
            throw new InvalidArgumentException(
                'At least one channel id is required to create a publication.'
            );
        }

        return array_values(array_map('strval', $channelIds));
    }

    private function assertNotPushed(BufferPublication $publication): void
    {
        if ($publication->posts()->whereNotNull('buffer_post_id')->exists()) {
            throw new InvalidArgumentException(
                'A publication that already has pushed posts cannot be published or edited.'
            );
        }
    }
}
