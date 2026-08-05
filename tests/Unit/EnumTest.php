<?php

use Mltstephane\LaravelBuffer\Enums\PostStatus;
use Mltstephane\LaravelBuffer\Enums\QueuePosition;
use Mltstephane\LaravelBuffer\Enums\SchedulingType;
use Mltstephane\LaravelBuffer\Enums\ShareMode;

it('exposes the buffer share modes with their api values', function () {
    expect(ShareMode::AddToQueue->value)->toBe('addToQueue')
        ->and(ShareMode::CustomScheduled->value)->toBe('customScheduled')
        ->and(ShareMode::ShareNow->value)->toBe('shareNow')
        ->and(ShareMode::ShareNext->value)->toBe('shareNext')
        ->and(ShareMode::cases())->toHaveCount(4);
});

it('exposes the queue positions with their api values', function () {
    expect(QueuePosition::Top->value)->toBe('top')
        ->and(QueuePosition::Bottom->value)->toBe('bottom')
        ->and(QueuePosition::cases())->toHaveCount(2)
        ->and(QueuePosition::Top->label())->toBeString();
});

it('exposes the scheduling types with their api values', function () {
    expect(SchedulingType::Automatic->value)->toBe('automatic')
        ->and(SchedulingType::Notification->value)->toBe('notification')
        ->and(SchedulingType::cases())->toHaveCount(2);
});

it('exposes the local post statuses', function () {
    expect(PostStatus::Draft->value)->toBe('draft')
        ->and(PostStatus::Scheduled->value)->toBe('scheduled')
        ->and(PostStatus::Sent->value)->toBe('sent')
        ->and(PostStatus::Failed->value)->toBe('failed')
        ->and(PostStatus::Cancelled->value)->toBe('cancelled')
        ->and(PostStatus::cases())->toHaveCount(5);
});

it('provides human readable labels', function () {
    expect(ShareMode::AddToQueue->label())->toBeString()
        ->and(SchedulingType::Automatic->label())->toBeString()
        ->and(PostStatus::Scheduled->label())->toBe('Scheduled');
});
