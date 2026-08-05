<?php

use Carbon\Carbon;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Mltstephane\LaravelBuffer\Dto\Account;
use Mltstephane\LaravelBuffer\Dto\Channel;
use Mltstephane\LaravelBuffer\Dto\Organization;
use Mltstephane\LaravelBuffer\Dto\Post;
use Mltstephane\LaravelBuffer\Dto\PostsPage;
use Mltstephane\LaravelBuffer\Enums\QueuePosition;
use Mltstephane\LaravelBuffer\Enums\SchedulingType;
use Mltstephane\LaravelBuffer\Exceptions\GraphQLException;
use Mltstephane\LaravelBuffer\Facades\Buffer;

beforeEach(function () {
    config(['buffer.organization_id' => null]);
});

it('returns the account through Buffer::account()', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('account'), 200),
    ]);

    $account = Buffer::account()->get();

    expect($account)->toBeInstanceOf(Account::class)
        ->and($account->id)->toBe('acc_123')
        ->and($account->email)->toBe('owner@example.com')
        ->and($account->name)->toBe('Jane Doe')
        ->and($account->timezone)->toBe('Europe/Paris')
        ->and($account->organizations)->toHaveCount(2)
        ->and($account->organizations[0])->toBeInstanceOf(Organization::class)
        ->and($account->organizations[0]->id)->toBe('org_1')
        ->and($account->organizations[0]->name)->toBe('Acme Inc.');

    Http::assertSent(fn (Request $request) => str_contains($request->data()['query'], 'account'));
});

it('returns the account organizations', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('account'), 200),
    ]);

    $organizations = Buffer::account()->organizations();

    expect($organizations)->toHaveCount(2)
        ->and($organizations[0])->toBeInstanceOf(Organization::class);
});

it('lists channels with the configured default organization', function () {
    config(['buffer.organization_id' => 'org_default']);

    Http::fake([
        'api.buffer.com*' => Http::response(fixture('channels'), 200),
    ]);

    $channels = Buffer::channels()->all();

    expect($channels)->toHaveCount(2)
        ->and($channels[0])->toBeInstanceOf(Channel::class)
        ->and($channels[0]->id)->toBe('ch_1')
        ->and($channels[0]->service)->toBe('twitter')
        ->and($channels[0]->descriptor)->toBe('Twitter Profile')
        ->and($channels[0]->isDisconnected)->toBeFalse()
        ->and($channels[0]->avatar)->toBe('https://avatar.example.com/acme.png')
        ->and($channels[1]->isQueuePaused)->toBeTrue()
        ->and($channels[1]->avatar)->toBeNull();

    Http::assertSent(function (Request $request) {
        expect($request->data()['variables'])->toMatchArray(['organizationId' => 'org_default']);

        return true;
    });
});

it('lists channels with an explicit organization id', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('channels'), 200),
    ]);

    Buffer::channels()->all('org_custom');

    Http::assertSent(fn (Request $request) => $request->data()['variables']['organizationId'] === 'org_custom');
});

it('requires an organization id to list channels', function () {
    Http::fake();

    Buffer::channels()->all();
})->throws(GraphQLException::class, 'organizationId is required');

it('finds a single channel', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('channel'), 200),
    ]);

    $channel = Buffer::channels()->find('ch_1');

    expect($channel)->toBeInstanceOf(Channel::class)
        ->and($channel->id)->toBe('ch_1')
        ->and($channel->timezone)->toBe('Europe/Paris');

    Http::assertSent(function (Request $request) {
        expect($request->data()['variables'])->toMatchArray(['id' => 'ch_1'])
            ->and(str_contains($request->data()['query'], 'channel(input:'))->toBeTrue();

        return true;
    });
});

it('creates a post with the given input', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('create_post'), 200),
    ]);

    $post = Buffer::posts()->create([
        'text' => 'Hello Buffer!',
        'channelId' => 'ch_1',
        'mode' => 'customScheduled',
        'schedulingType' => 'automatic',
        'dueAt' => Carbon::parse('2026-08-06T10:00:00+00:00'),
    ]);

    expect($post)->toBeInstanceOf(Post::class)
        ->and($post->id)->toBe('post_new')
        ->and($post->text)->toBe('Hello Buffer!')
        ->and($post->status)->toBe('scheduled')
        ->and($post->shareMode)->toBe('customScheduled')
        ->and($post->dueAt)->toBeInstanceOf(Carbon::class);

    Http::assertSent(function (Request $request) {
        $input = $request->data()['variables']['input'];

        expect($input['text'])->toBe('Hello Buffer!')
            ->and($input['channelId'])->toBe('ch_1')
            ->and($input['dueAt'])->toBe('2026-08-06T10:00:00+00:00')
            ->and(str_contains($request->data()['query'], 'createPost(input:'))->toBeTrue();

        return true;
    });
});

it('queues a post with mode addToQueue and safe defaults', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('create_post'), 200),
    ]);

    Buffer::posts()->queue('Hello queue!', 'ch_1');

    Http::assertSent(function (Request $request) {
        $input = $request->data()['variables']['input'];

        expect($input['mode'])->toBe('addToQueue')
            ->and($input['schedulingType'])->toBe('automatic')
            ->and($input['needsApproval'])->toBeFalse()
            ->and($input)->toHaveKey('text')
            ->and($input)->toHaveKey('channelId')
            ->and($input)->not->toHaveKey('dueAt');

        return true;
    });
});

it('schedules a post with a custom date and scheduling type', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('create_post'), 200),
    ]);

    Buffer::posts()->schedule(
        'Scheduled post',
        'ch_1',
        Carbon::parse('2026-08-10T09:30:00+00:00'),
        SchedulingType::Notification
    );

    Http::assertSent(function (Request $request) {
        $input = $request->data()['variables']['input'];

        expect($input['mode'])->toBe('customScheduled')
            ->and($input['schedulingType'])->toBe('notification')
            ->and($input['dueAt'])->toBe('2026-08-10T09:30:00+00:00');

        return true;
    });
});

it('edits a post', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('edit_post'), 200),
    ]);

    $post = Buffer::posts()->edit('post_new', ['text' => 'Edited text']);

    expect($post->text)->toBe('Edited text');

    Http::assertSent(function (Request $request) {
        $input = $request->data()['variables']['input'];

        expect($input['id'])->toBe('post_new')
            ->and($input['text'])->toBe('Edited text');

        return true;
    });
});

it('deletes a post', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('delete_post'), 200),
    ]);

    Buffer::posts()->delete('post_new');

    Http::assertSent(function (Request $request) {
        expect($request->data()['variables']['input'])->toMatchArray(['id' => 'post_new']);

        return true;
    });
});

it('moves a post within the queue', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(['data' => ['movePostInQueue' => []]], 200),
    ]);

    Buffer::posts()->moveInQueue('post_new', QueuePosition::Top);

    Http::assertSent(function (Request $request) {
        expect($request->data()['variables']['input'])->toMatchArray(['id' => 'post_new', 'position' => 'top']);

        return true;
    });
});

it('lists posts with pagination', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('posts_page'), 200),
    ]);

    $page = Buffer::posts()->list('org_1');

    expect($page)->toBeInstanceOf(PostsPage::class)
        ->and($page->posts)->toHaveCount(2)
        ->and($page->posts[0])->toBeInstanceOf(Post::class)
        ->and($page->posts[0]->id)->toBe('post_1')
        ->and($page->posts[1]->status)->toBe('sent')
        ->and($page->posts[1]->sentAt)->toBeInstanceOf(Carbon::class)
        ->and($page->posts[1]->externalLink)->toBe('https://twitter.com/acme/status/123')
        ->and($page->pageInfo->endCursor)->toBe('cursor_2')
        ->and($page->pageInfo->hasNextPage)->toBeTrue()
        ->and($page->pageInfo->hasPreviousPage)->toBeFalse();

    Http::assertSent(function (Request $request) {
        $query = $request->data()['query'];

        expect($request->data()['variables'])->toMatchArray([
            'input' => ['organizationId' => 'org_1'],
            'first' => 50,
        ])->and($request->data()['variables'])->not->toHaveKey('after')
            ->and($request->data()['variables']['input'])->not->toHaveKey('filter')
            ->and($query)->toContain('posts(input: $input, first: $first)')
            ->and($query)->not->toContain('after:')
            ->and($query)->toContain('channelService')
            ->and($query)->toContain('pageInfo {');

        return true;
    });
});

it('lists posts with filters, cursor, custom page size and sort', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('posts_page'), 200),
    ]);

    $page = Buffer::posts()->list('org_1', [
        'channelIds' => ['ch_1'],
        'startDate' => Carbon::parse('2026-08-01T00:00:00+00:00'),
    ], 25, 'cursor_1', [
        ['field' => 'dueAt', 'direction' => 'DESC'],
    ]);

    expect($page->posts)->toHaveCount(2);

    Http::assertSent(function (Request $request) {
        $variables = $request->data()['variables'];
        $query = $request->data()['query'];

        expect($variables['first'])->toBe(25)
            ->and($variables['after'])->toBe('cursor_1')
            ->and($variables['input']['organizationId'])->toBe('org_1')
            ->and($variables['input']['filter']['channelIds'])->toBe(['ch_1'])
            ->and($variables['input']['filter']['startDate'])->toBe('2026-08-01T00:00:00+00:00')
            ->and($variables['input']['sort'])->toBe([['field' => 'dueAt', 'direction' => 'DESC']])
            ->and($query)->toContain('after: $after')
            ->and($query)->toContain('first: $first');

        return true;
    });
});

it('finds a post by id', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('post'), 200),
    ]);

    $post = Buffer::posts()->find('post_1');

    expect($post)->toBeInstanceOf(Post::class)
        ->and($post->id)->toBe('post_1')
        ->and($post->errorMessage)->toBeNull();

    Http::assertSent(function (Request $request) {
        $query = $request->data()['query'];

        expect($request->data()['variables']['id'])->toBe('post_1')
            ->and($query)->toContain('channelId')
            ->and($query)->toContain('error {')
            ->and($query)->toContain('createdAt');

        return true;
    });
});

it('throws GraphQLException when a mutation returns a MutationError', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('mutation_error'), 200),
    ]);

    Buffer::posts()->create(['text' => 'Hello', 'channelId' => 'ch_1', 'mode' => 'addToQueue']);
})->throws(GraphQLException::class, 'Channel not found.');

it('exposes the raw graphql client as an escape hatch', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(['data' => ['account' => ['id' => 'acc_123']]], 200),
    ]);

    $data = Buffer::graphql()->query('query { account { id } }');

    expect($data['account']['id'])->toBe('acc_123');
});
