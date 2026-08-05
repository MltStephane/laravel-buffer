<?php

namespace Mltstephane\LaravelBuffer\Enums;

enum ShareMode: string
{
    case AddToQueue = 'addToQueue';
    case CustomScheduled = 'customScheduled';
    case ShareNow = 'shareNow';
    case ShareNext = 'shareNext';

    public function label(): string
    {
        return match ($this) {
            self::AddToQueue => 'Add to the channel queue',
            self::CustomScheduled => 'Publish at a custom date',
            self::ShareNow => 'Publish immediately',
            self::ShareNext => 'Publish at the next queue slot',
        };
    }
}
