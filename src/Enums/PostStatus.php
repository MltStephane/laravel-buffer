<?php

namespace Mltstephane\LaravelBuffer\Enums;

/**
 * Local lifecycle status of a BufferPost row, tracked on your side.
 * This is not the Buffer API status: the API status is mapped onto these
 * values when a post is synced (see PostResource::createFrom/updateFrom).
 */
enum PostStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Sent = 'sent';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Scheduled => 'Scheduled',
            self::Sent => 'Sent',
            self::Failed => 'Failed',
            self::Cancelled => 'Cancelled',
        };
    }
}
