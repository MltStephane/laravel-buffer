<?php

namespace Mltstephane\LaravelBuffer\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Mltstephane\LaravelBuffer\Database\Factories\BufferPostFactory;
use Mltstephane\LaravelBuffer\Enums\PostStatus;
use Mltstephane\LaravelBuffer\Enums\SchedulingType;
use Mltstephane\LaravelBuffer\Enums\ShareMode;

/**
 * Local mirror of a Buffer post. Rows are written by the PostResource sync
 * helpers (createFrom / updateFrom / deleteFrom) or by hand. When the row
 * belongs to a BufferPublication, text always holds the effective text
 * (the override when one exists, the shared publication text otherwise) and
 * text_override only marks rows that must not follow shared-text edits.
 *
 * @property string $id
 * @property string|null $publication_id
 * @property string $channel_id
 * @property string $text
 * @property string|null $text_override
 * @property Carbon|null $due_at
 * @property ShareMode|null $share_mode
 * @property SchedulingType|null $scheduling_type
 * @property PostStatus $status
 * @property string|null $buffer_post_id
 * @property array<string, mixed>|null $response
 * @property array<string, mixed>|null $error
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class BufferPost extends Model
{
    /**
     * @use HasFactory<BufferPostFactory>
     */
    use HasFactory;

    use HasUlids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'publication_id',
        'channel_id',
        'text',
        'text_override',
        'due_at',
        'share_mode',
        'scheduling_type',
        'status',
        'buffer_post_id',
        'response',
        'error',
    ];

    /**
     * @return array<string, class-string|string>
     */
    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'share_mode' => ShareMode::class,
            'scheduling_type' => SchedulingType::class,
            'status' => PostStatus::class,
            'response' => 'array',
            'error' => 'array',
        ];
    }

    /**
     * @return BufferPostFactory
     */
    protected static function newFactory(): Factory
    {
        return BufferPostFactory::new();
    }

    /**
     * @return BelongsTo<BufferPublication, $this>
     */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(BufferPublication::class, 'publication_id');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', PostStatus::Draft->value);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', PostStatus::Scheduled->value);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeSent(Builder $query): Builder
    {
        return $query->where('status', PostStatus::Sent->value);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', PostStatus::Failed->value);
    }
}
