<?php

namespace Mltstephane\LaravelBuffer\Enums;

/**
 * Aggregate lifecycle status of a BufferPublication, computed from the
 * statuses of its child BufferPost rows (see PublicationResource). This is
 * separate from PostStatus: a publication can be Partial (children in mixed
 * states) while every child still carries its own PostStatus.
 */
enum PublicationStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Sent = 'sent';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Partial = 'partial';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Scheduled => 'Scheduled',
            self::Sent => 'Sent',
            self::Failed => 'Failed',
            self::Cancelled => 'Cancelled',
            self::Partial => 'Partially published',
        };
    }
}
