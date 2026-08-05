<?php

namespace Mltstephane\LaravelBuffer\Enums;

enum SchedulingType: string
{
    case Automatic = 'automatic';
    case Notification = 'notification';

    public function label(): string
    {
        return match ($this) {
            self::Automatic => 'Automatic publishing',
            self::Notification => 'Notification publishing',
        };
    }
}
