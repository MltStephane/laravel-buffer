<?php

namespace Mltstephane\LaravelBuffer\Enums;

/**
 * Target position within a channel's queue (movePostInQueue, experimental
 * Buffer API).
 */
enum QueuePosition: string
{
    case Top = 'top';
    case Bottom = 'bottom';

    public function label(): string
    {
        return match ($this) {
            self::Top => 'Top of the queue',
            self::Bottom => 'Bottom of the queue',
        };
    }
}
