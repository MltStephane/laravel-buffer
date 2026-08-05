<?php

namespace Mltstephane\LaravelBuffer\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Mltstephane\LaravelBuffer\Database\Factories\BufferPublicationFactory;
use Mltstephane\LaravelBuffer\Enums\PublicationStatus;
use Mltstephane\LaravelBuffer\Enums\SchedulingType;
use Mltstephane\LaravelBuffer\Enums\ShareMode;

/**
 * An aggregate that fans a shared text out to a fixed set of channels. Each
 * channel is mirrored as a child BufferPost row linked through publication_id.
 *
 * @property string $id
 * @property string $text
 * @property Carbon|null $due_at
 * @property ShareMode|null $share_mode
 * @property SchedulingType|null $scheduling_type
 * @property PublicationStatus $status
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Collection<int, BufferPost> $posts
 */
class BufferPublication extends Model
{
    /**
     * @use HasFactory<BufferPublicationFactory>
     */
    use HasFactory;

    use HasUlids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'text',
        'due_at',
        'share_mode',
        'scheduling_type',
        'status',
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
            'status' => PublicationStatus::class,
        ];
    }

    /**
     * @return BufferPublicationFactory
     */
    protected static function newFactory(): Factory
    {
        return BufferPublicationFactory::new();
    }

    /**
     * @return HasMany<BufferPost, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(BufferPost::class, 'publication_id');
    }
}
