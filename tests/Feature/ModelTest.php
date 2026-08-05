<?php

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mltstephane\LaravelBuffer\Enums\PostStatus;
use Mltstephane\LaravelBuffer\Enums\SchedulingType;
use Mltstephane\LaravelBuffer\Enums\ShareMode;
use Mltstephane\LaravelBuffer\Models\BufferPost;

uses(DatabaseTransactions::class);

it('creates posts through the factory with an ulid primary key', function () {
    $post = BufferPost::factory()->create([
        'text' => 'Hello',
        'channel_id' => 'ch_1',
    ]);

    expect($post)->toBeInstanceOf(BufferPost::class)
        ->and($post->id)->toBeString()
        ->and(strlen($post->id))->toBe(26)
        ->and(BufferPost::query()->find($post->id)->id)->toBe($post->id);
});

it('casts attributes to their rich types', function () {
    $post = BufferPost::factory()->create([
        'due_at' => now()->addHours(2),
        'share_mode' => ShareMode::CustomScheduled,
        'scheduling_type' => SchedulingType::Notification,
        'status' => PostStatus::Scheduled,
        'response' => ['id' => 'post_1', 'status' => 'scheduled'],
        'error' => ['message' => 'boom'],
    ]);

    $post->refresh();

    expect($post->status)->toBe(PostStatus::Scheduled)
        ->and($post->status->value)->toBe('scheduled')
        ->and($post->share_mode)->toBe(ShareMode::CustomScheduled)
        ->and($post->scheduling_type)->toBe(SchedulingType::Notification)
        ->and($post->due_at)->toBeInstanceOf(Carbon::class)
        ->and($post->response)->toBe(['id' => 'post_1', 'status' => 'scheduled'])
        ->and($post->error['message'])->toBe('boom');
});

it('applies status scopes', function () {
    BufferPost::factory()->create(['status' => PostStatus::Draft]);
    BufferPost::factory()->create(['status' => PostStatus::Scheduled]);
    BufferPost::factory()->create(['status' => PostStatus::Sent]);
    BufferPost::factory()->create(['status' => PostStatus::Failed]);
    BufferPost::factory()->create(['status' => PostStatus::Failed]);

    expect(BufferPost::draft()->count())->toBe(1)
        ->and(BufferPost::scheduled()->count())->toBe(1)
        ->and(BufferPost::sent()->count())->toBe(1)
        ->and(BufferPost::failed()->count())->toBe(2);
});

it('defaults the status to draft', function () {
    $post = BufferPost::factory()->create();

    expect($post->status)->toBe(PostStatus::Draft);
});

it('persists status strings written directly to the database', function () {
    $post = BufferPost::query()->create([
        'channel_id' => 'ch_1',
        'text' => 'raw',
        'status' => 'sent',
    ]);

    expect($post->status)->toBe(PostStatus::Sent);
});
