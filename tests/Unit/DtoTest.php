<?php

use Carbon\Carbon;
use Mltstephane\LaravelBuffer\Dto\Account;
use Mltstephane\LaravelBuffer\Dto\Channel;
use Mltstephane\LaravelBuffer\Dto\Organization;
use Mltstephane\LaravelBuffer\Dto\PageInfo;
use Mltstephane\LaravelBuffer\Dto\Post;
use Mltstephane\LaravelBuffer\Dto\PostsPage;

it('maps an account from the api payload', function () {
    $account = Account::fromArray([
        'id' => 'acc_1',
        'email' => 'a@b.com',
        'name' => 'Alice',
        'timezone' => 'UTC',
        'organizations' => [
            ['id' => 'org_1', 'name' => 'Org One'],
        ],
    ]);

    expect($account->id)->toBe('acc_1')
        ->and($account->email)->toBe('a@b.com')
        ->and($account->name)->toBe('Alice')
        ->and($account->timezone)->toBe('UTC')
        ->and($account->organizations[0])->toBeInstanceOf(Organization::class)
        ->and($account->organizations[0]->name)->toBe('Org One');
});

it('maps an account with missing fields to safe defaults', function () {
    $account = Account::fromArray([]);

    expect($account->id)->toBe('')
        ->and($account->email)->toBe('')
        ->and($account->name)->toBe('')
        ->and($account->timezone)->toBeNull()
        ->and($account->organizations)->toBe([]);
});

it('maps a channel from the api payload', function () {
    $channel = Channel::fromArray([
        'id' => 'ch_1',
        'name' => 'acme',
        'service' => 'twitter',
        'descriptor' => 'Twitter Profile',
        'avatar' => 'https://x/avatar.png',
        'externalLink' => 'https://x/acme',
        'isDisconnected' => false,
        'isLocked' => true,
        'isQueuePaused' => false,
        'timezone' => 'Europe/Paris',
    ]);

    expect($channel->id)->toBe('ch_1')
        ->and($channel->name)->toBe('acme')
        ->and($channel->service)->toBe('twitter')
        ->and($channel->descriptor)->toBe('Twitter Profile')
        ->and($channel->avatar)->toBe('https://x/avatar.png')
        ->and($channel->externalLink)->toBe('https://x/acme')
        ->and($channel->isDisconnected)->toBeFalse()
        ->and($channel->isLocked)->toBeTrue()
        ->and($channel->isQueuePaused)->toBeFalse()
        ->and($channel->timezone)->toBe('Europe/Paris');
});

it('maps a post and converts dates to carbon', function () {
    $post = Post::fromArray([
        'id' => 'post_1',
        'status' => 'sent',
        'text' => 'Hello',
        'channelId' => 'ch_1',
        'channelService' => 'twitter',
        'dueAt' => '2026-08-06T10:00:00+00:00',
        'sentAt' => '2026-08-06T10:00:01+00:00',
        'sharedNow' => true,
        'shareMode' => 'shareNow',
        'schedulingType' => null,
        'isCustomScheduled' => false,
        'externalLink' => 'https://x/acme/status/1',
        'error' => ['message' => 'boom'],
        'createdAt' => '2026-08-05T08:00:00+00:00',
        'updatedAt' => '2026-08-06T10:00:01+00:00',
    ]);

    expect($post->id)->toBe('post_1')
        ->and($post->status)->toBe('sent')
        ->and($post->text)->toBe('Hello')
        ->and($post->channelId)->toBe('ch_1')
        ->and($post->channelService)->toBe('twitter')
        ->and($post->dueAt)->toBeInstanceOf(Carbon::class)
        ->and($post->dueAt->toIso8601String())->toBe('2026-08-06T10:00:00+00:00')
        ->and($post->sentAt)->toBeInstanceOf(Carbon::class)
        ->and($post->sharedNow)->toBeTrue()
        ->and($post->shareMode)->toBe('shareNow')
        ->and($post->schedulingType)->toBeNull()
        ->and($post->isCustomScheduled)->toBeFalse()
        ->and($post->externalLink)->toBe('https://x/acme/status/1')
        ->and($post->errorMessage)->toBe('boom')
        ->and($post->createdAt)->toBeInstanceOf(Carbon::class);
});

it('is tolerant to absent post fields', function () {
    $post = Post::fromArray(['id' => 'post_1']);

    expect($post->id)->toBe('post_1')
        ->and($post->text)->toBe('')
        ->and($post->dueAt)->toBeNull()
        ->and($post->sentAt)->toBeNull()
        ->and($post->sharedNow)->toBeFalse()
        ->and($post->shareMode)->toBeNull()
        ->and($post->errorMessage)->toBeNull()
        ->and($post->createdAt)->toBeInstanceOf(Carbon::class)
        ->and($post->updatedAt)->toBeInstanceOf(Carbon::class);
});

it('keeps a null error message when error is absent', function () {
    $post = Post::fromArray(['id' => 'post_1']);

    expect($post->errorMessage)->toBeNull();
});

it('serializes a post back to an array with iso dates', function () {
    $post = Post::fromArray([
        'id' => 'post_1',
        'status' => 'scheduled',
        'text' => 'Hello',
        'channelId' => 'ch_1',
        'channelService' => 'twitter',
        'dueAt' => '2026-08-06T10:00:00+00:00',
        'createdAt' => '2026-08-05T08:00:00+00:00',
        'updatedAt' => '2026-08-05T08:00:00+00:00',
    ]);

    expect($post->toArray())->toMatchArray([
        'id' => 'post_1',
        'dueAt' => '2026-08-06T10:00:00+00:00',
        'sentAt' => null,
    ]);
});

it('maps page info from the api payload', function () {
    $pageInfo = PageInfo::fromArray([
        'endCursor' => 'c2',
        'hasNextPage' => true,
        'startCursor' => 'c1',
        'hasPreviousPage' => false,
    ]);

    expect($pageInfo->endCursor)->toBe('c2')
        ->and($pageInfo->hasNextPage)->toBeTrue()
        ->and($pageInfo->startCursor)->toBe('c1')
        ->and($pageInfo->hasPreviousPage)->toBeFalse();
});

it('maps an empty page info to safe defaults', function () {
    $pageInfo = PageInfo::fromArray([]);

    expect($pageInfo->endCursor)->toBeNull()
        ->and($pageInfo->hasNextPage)->toBeFalse()
        ->and($pageInfo->hasPreviousPage)->toBeFalse();
});

it('maps a posts page from a relay connection payload', function () {
    $page = PostsPage::fromArray([
        'edges' => [
            ['cursor' => 'c1', 'node' => ['id' => 'post_1', 'status' => 'scheduled']],
            ['cursor' => 'c2', 'node' => ['id' => 'post_2', 'status' => 'sent']],
        ],
        'pageInfo' => ['endCursor' => 'c2', 'hasNextPage' => true],
    ]);

    expect($page->posts)->toHaveCount(2)
        ->and($page->posts[0])->toBeInstanceOf(Post::class)
        ->and($page->posts[0]->id)->toBe('post_1')
        ->and($page->posts[1]->status)->toBe('sent')
        ->and($page->pageInfo->endCursor)->toBe('c2')
        ->and($page->pageInfo->hasNextPage)->toBeTrue();
});

it('maps an empty posts page', function () {
    $page = PostsPage::fromArray([]);

    expect($page->posts)->toBe([])
        ->and($page->pageInfo->hasNextPage)->toBeFalse();
});
