<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Mltstephane\LaravelBuffer\Enums\PostStatus;
use Mltstephane\LaravelBuffer\Enums\PublicationStatus;
use Mltstephane\LaravelBuffer\Enums\SchedulingType;
use Mltstephane\LaravelBuffer\Enums\ShareMode;
use Mltstephane\LaravelBuffer\Exceptions\GraphQLException;
use Mltstephane\LaravelBuffer\Facades\Buffer;
use Mltstephane\LaravelBuffer\Models\BufferPublication;

uses(DatabaseTransactions::class);

/**
 * Build a createPost response for a given channel, replacing the fixed id
 * of the create_post fixture so channels can be told apart during fan-out.
 *
 * @return array<string, mixed>
 */
function publication_post_for_channel(string $channelId, string $postId): array
{
    $payload = fixture('create_post');
    $payload['data']['createPost']['post']['id'] = $postId;
    $payload['data']['createPost']['post']['channelId'] = $channelId;

    return $payload;
}

it('creates a draft publication with one post per channel without any API call', function () {
    Http::fake();

    $publication = Buffer::publications()->create([
        'text' => 'Hello multi-channel!',
        'channelIds' => ['ch_1', 'ch_2'],
        'due_at' => '2026-08-10 10:00:00',
        'share_mode' => 'customScheduled',
        'scheduling_type' => 'automatic',
    ]);

    expect($publication)->toBeInstanceOf(BufferPublication::class)
        ->and($publication->status)->toBe(PublicationStatus::Draft)
        ->and($publication->text)->toBe('Hello multi-channel!')
        ->and($publication->share_mode)->toBe(ShareMode::CustomScheduled)
        ->and($publication->scheduling_type)->toBe(SchedulingType::Automatic)
        ->and($publication->due_at)->not->toBeNull()
        ->and($publication->posts)->toHaveCount(2);

    $posts = $publication->posts->keyBy('channel_id');

    expect($posts['ch_1']->text)->toBe('Hello multi-channel!')
        ->and($posts['ch_1']->text_override)->toBeNull()
        ->and($posts['ch_1']->status)->toBe(PostStatus::Draft)
        ->and($posts['ch_1']->buffer_post_id)->toBeNull()
        ->and($posts['ch_2']->text)->toBe('Hello multi-channel!')
        ->and($posts['ch_2']->due_at)->not->toBeNull();

    Http::assertNothingSent();
});

it('applies per-channel text overrides on create', function () {
    Http::fake();

    $publication = Buffer::publications()->create([
        'text' => 'Shared text',
        'channelIds' => ['ch_1', 'ch_2'],
        'textOverrides' => ['ch_2' => 'Override for ch_2'],
    ]);

    $posts = $publication->posts->keyBy('channel_id');

    expect($posts['ch_1']->text)->toBe('Shared text')
        ->and($posts['ch_1']->text_override)->toBeNull()
        ->and($posts['ch_2']->text)->toBe('Override for ch_2')
        ->and($posts['ch_2']->text_override)->toBe('Override for ch_2');

    Http::assertNothingSent();
});

it('rejects a publication without channels', function () {
    expect(fn () => Buffer::publications()->create(['text' => 'No channels']))
        ->toThrow(InvalidArgumentException::class);
});

it('fans the publication out to all channels and marks it scheduled', function () {
    Http::fake(function (Request $request) {
        $input = $request->data()['variables']['input'];
        $channelId = (string) $input['channelId'];

        return Http::response(publication_post_for_channel($channelId, 'post_'.$channelId), 200);
    });

    $publication = Buffer::publications()->create([
        'text' => 'Fan-out!',
        'channelIds' => ['ch_1', 'ch_2'],
    ]);

    $result = Buffer::publications()->publish($publication);

    expect($result->successful())->toHaveCount(2)
        ->and($result->failed())->toBeEmpty()
        ->and($result->allSucceeded())->toBeTrue();

    $publication->refresh();

    expect($publication->status)->toBe(PublicationStatus::Scheduled);

    $posts = $publication->posts()->orderBy('channel_id')->get();

    expect($posts[0]->buffer_post_id)->toBe('post_ch_1')
        ->and($posts[0]->status)->toBe(PostStatus::Scheduled)
        ->and($posts[1]->buffer_post_id)->toBe('post_ch_2')
        ->and($posts[1]->status)->toBe(PostStatus::Scheduled);

    Http::assertSentCount(2);
    Http::assertSent(function (Request $request) {
        $input = $request->data()['variables']['input'];

        return $input['text'] === 'Fan-out!'
            && in_array($input['channelId'], ['ch_1', 'ch_2'], true);
    });
});

it('keeps fanning out when one channel fails and marks the publication partial', function () {
    Http::fake(function (Request $request) {
        $channelId = (string) $request->data()['variables']['input']['channelId'];

        if ($channelId === 'ch_error') {
            return Http::response(fixture('mutation_error'), 200);
        }

        return Http::response(publication_post_for_channel($channelId, 'post_'.$channelId), 200);
    });

    $publication = Buffer::publications()->create([
        'text' => 'Partial!',
        'channelIds' => ['ch_error', 'ch_ok'],
    ]);

    $result = Buffer::publications()->publish($publication);

    expect($result->allSucceeded())->toBeFalse()
        ->and($result->failed())->toHaveCount(1)
        ->and($result->failed()[0]->channelId)->toBe('ch_error')
        ->and($result->failed()[0]->error)->toBeInstanceOf(GraphQLException::class)
        ->and($result->failed()[0]->post)->toBeNull()
        ->and($result->successful())->toHaveCount(1)
        ->and($result->successful()[0]->channelId)->toBe('ch_ok')
        ->and($result->successful()[0]->post?->id)->toBe('post_ch_ok');

    $publication->refresh();

    expect($publication->status)->toBe(PublicationStatus::Partial);

    $posts = $publication->posts()->get();

    expect($posts->firstWhere('channel_id', 'ch_error')->status)->toBe(PostStatus::Failed)
        ->and($posts->firstWhere('channel_id', 'ch_error')->buffer_post_id)->toBeNull()
        ->and($posts->firstWhere('channel_id', 'ch_ok')->status)->toBe(PostStatus::Scheduled)
        ->and($posts->firstWhere('channel_id', 'ch_ok')->buffer_post_id)->toBe('post_ch_ok');

    Http::assertSentCount(2);
});

it('refuses to publish a publication that already has pushed posts', function () {
    $publication = BufferPublication::factory()->create();
    $publication->posts()->create([
        'channel_id' => 'ch_1',
        'text' => 'Already pushed',
        'status' => PostStatus::Scheduled,
        'buffer_post_id' => 'post_ch_1',
    ]);

    expect(fn () => Buffer::publications()->publish($publication))
        ->toThrow(InvalidArgumentException::class);
});

it('edits the shared fields and propagates the text only to children without an override', function () {
    Http::fake();

    $publication = Buffer::publications()->create([
        'text' => 'Original',
        'channelIds' => ['ch_1', 'ch_2'],
        'textOverrides' => ['ch_2' => 'Keep me'],
        'due_at' => '2026-08-10 10:00:00',
        'share_mode' => 'customScheduled',
        'scheduling_type' => 'automatic',
    ]);

    Buffer::publications()->edit($publication, [
        'text' => 'Edited',
        'due_at' => '2026-08-20 09:00:00',
        'share_mode' => 'addToQueue',
        'scheduling_type' => 'notification',
    ]);

    $posts = $publication->posts()->orderBy('channel_id')->get();

    expect($publication->text)->toBe('Edited')
        ->and($publication->due_at->format('Y-m-d H:i'))->toBe('2026-08-20 09:00')
        ->and($publication->status)->toBe(PublicationStatus::Draft)
        ->and($posts->firstWhere('channel_id', 'ch_1')->text)->toBe('Edited')
        ->and($posts->firstWhere('channel_id', 'ch_1')->due_at->format('Y-m-d H:i'))->toBe('2026-08-20 09:00')
        ->and($posts->firstWhere('channel_id', 'ch_1')->share_mode)->toBe(ShareMode::AddToQueue)
        ->and($posts->firstWhere('channel_id', 'ch_1')->scheduling_type)->toBe(SchedulingType::Notification)
        ->and($posts->firstWhere('channel_id', 'ch_2')->text)->toBe('Keep me')
        ->and($posts->firstWhere('channel_id', 'ch_2')->text_override)->toBe('Keep me')
        ->and($posts->firstWhere('channel_id', 'ch_2')->due_at->format('Y-m-d H:i'))->toBe('2026-08-20 09:00');

    Http::assertNothingSent();
});

it('refuses to edit a publication that has pushed posts', function () {
    $publication = BufferPublication::factory()->create();
    $publication->posts()->create([
        'channel_id' => 'ch_1',
        'text' => 'Pushed',
        'status' => PostStatus::Scheduled,
        'buffer_post_id' => 'post_ch_1',
    ]);

    expect(fn () => Buffer::publications()->edit($publication, ['text' => 'Nope']))
        ->toThrow(InvalidArgumentException::class);
});

it('cancels pushed posts remotely and marks unpushed posts cancelled', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('delete_post'), 200),
    ]);

    $publication = Buffer::publications()->create([
        'text' => 'Cancel me',
        'channelIds' => ['ch_1', 'ch_2'],
    ]);

    $publication->posts()->where('channel_id', 'ch_1')->update([
        'buffer_post_id' => 'post_ch_1',
        'status' => PostStatus::Scheduled,
    ]);

    // Refresh so the in-memory children reflect the mass update above.
    $publication->refresh();

    $result = Buffer::publications()->cancel($publication);

    expect($result->allSucceeded())->toBeTrue()
        ->and($result->successful())->toHaveCount(2)
        ->and($result->failed())->toBeEmpty()
        ->and($result->successful()[0]->post)->toBeNull();

    $publication->refresh();

    expect($publication->status)->toBe(PublicationStatus::Cancelled);

    $posts = $publication->posts()->orderBy('channel_id')->get();

    expect($posts->firstWhere('channel_id', 'ch_1')->status)->toBe(PostStatus::Cancelled)
        ->and($posts->firstWhere('channel_id', 'ch_1')->buffer_post_id)->toBe('post_ch_1')
        ->and($posts->firstWhere('channel_id', 'ch_2')->status)->toBe(PostStatus::Cancelled);

    Http::assertSentCount(1);
    Http::assertSent(function (Request $request) {
        return str_contains($request->data()['query'], 'DeletePost');
    });
});
