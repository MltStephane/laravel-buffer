<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Mltstephane\LaravelBuffer\Enums\PostStatus;
use Mltstephane\LaravelBuffer\Exceptions\ApiException;
use Mltstephane\LaravelBuffer\Exceptions\BufferNetworkException;
use Mltstephane\LaravelBuffer\Exceptions\GraphQLException;
use Mltstephane\LaravelBuffer\Facades\Buffer;
use Mltstephane\LaravelBuffer\Models\BufferPost;

uses(DatabaseTransactions::class);

it('pushes a local post to Buffer and updates the local row', function () {
    $post = BufferPost::factory()->create([
        'text' => 'Synced post',
        'status' => PostStatus::Draft,
    ]);

    Http::fake([
        'api.buffer.com*' => Http::response(fixture('create_post'), 200),
    ]);

    $apiPost = Buffer::posts()->createFrom($post);

    expect($apiPost->id)->toBe('post_new');

    $post->refresh();

    expect($post->buffer_post_id)->toBe('post_new')
        ->and($post->status)->toBe(PostStatus::Scheduled)
        ->and($post->response['id'])->toBe('post_new')
        ->and($post->response['text'])->toBe('Hello Buffer!')
        ->and($post->error)->toBeNull();

    Http::assertSent(function (Request $request) {
        $input = $request->data()['variables']['input'];

        expect($input['text'])->toBe('Synced post')
            ->and($input['mode'])->toBe('addToQueue');

        return true;
    });
});

it('marks the local post as failed when the push fails', function () {
    $post = BufferPost::factory()->create(['status' => PostStatus::Draft]);

    Http::fake([
        'api.buffer.com*' => Http::response(fixture('mutation_error'), 200),
    ]);

    try {
        Buffer::posts()->createFrom($post);
        $this->fail('Expected GraphQLException.');
    } catch (GraphQLException $exception) {
        expect($exception->messages())->toBe(['Channel not found.']);
    }

    $post->refresh();

    expect($post->status)->toBe(PostStatus::Failed)
        ->and($post->buffer_post_id)->toBeNull()
        ->and($post->error['message'])->toBe('Channel not found.')
        ->and($post->error['exception'])->toBe(GraphQLException::class);
});

it('updates the remote post from the local row', function () {
    $post = BufferPost::factory()->create([
        'buffer_post_id' => 'post_new',
        'text' => 'Updated locally',
        'status' => PostStatus::Scheduled,
    ]);

    Http::fake([
        'api.buffer.com*' => Http::response(fixture('edit_post'), 200),
    ]);

    $apiPost = Buffer::posts()->updateFrom($post);

    expect($apiPost->text)->toBe('Edited text');

    $post->refresh();

    expect($post->status)->toBe(PostStatus::Scheduled)
        ->and($post->response['text'])->toBe('Edited text')
        ->and($post->error)->toBeNull();
});

it('cannot update or delete a post that was never pushed', function () {
    $post = BufferPost::factory()->create(['buffer_post_id' => null]);

    expect(fn () => Buffer::posts()->updateFrom($post))->toThrow(InvalidArgumentException::class);
    expect(fn () => Buffer::posts()->deleteFrom($post))->toThrow(InvalidArgumentException::class);
});

it('deletes the remote post and cancels the local row', function () {
    $post = BufferPost::factory()->create([
        'buffer_post_id' => 'post_new',
        'status' => PostStatus::Scheduled,
    ]);

    Http::fake([
        'api.buffer.com*' => Http::response(fixture('delete_post'), 200),
    ]);

    Buffer::posts()->deleteFrom($post);

    $post->refresh();

    expect($post->status)->toBe(PostStatus::Cancelled)
        ->and($post->error)->toBeNull();
});

it('marks the local post as failed when the remote delete fails', function () {
    $post = BufferPost::factory()->create([
        'buffer_post_id' => 'post_new',
        'status' => PostStatus::Scheduled,
    ]);

    Http::fake([
        'api.buffer.com*' => Http::response(fixture('server_error'), 500),
    ]);

    try {
        Buffer::posts()->deleteFrom($post);
        $this->fail('Expected an exception.');
    } catch (ApiException) {
        // expected
    }

    $post->refresh();

    expect($post->status)->toBe(PostStatus::Failed)
        ->and($post->error['message'])->toBe('The Buffer API request failed with HTTP status 500.');
});

it('marks the local post as failed when the API is unreachable', function () {
    $post = BufferPost::factory()->create(['status' => PostStatus::Draft]);

    Http::fake(fn () => throw new ConnectionException('Connection refused'));

    try {
        Buffer::posts()->createFrom($post);
        $this->fail('Expected BufferNetworkException.');
    } catch (BufferNetworkException $exception) {
        expect($exception->getMessage())->toContain('Connection refused');
    }

    $post->refresh();

    expect($post->status)->toBe(PostStatus::Failed)
        ->and($post->error['exception'])->toBe(BufferNetworkException::class)
        ->and($post->buffer_post_id)->toBeNull();
});
