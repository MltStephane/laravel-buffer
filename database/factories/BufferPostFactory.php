<?php

namespace Mltstephane\LaravelBuffer\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Mltstephane\LaravelBuffer\Enums\PostStatus;
use Mltstephane\LaravelBuffer\Enums\SchedulingType;
use Mltstephane\LaravelBuffer\Enums\ShareMode;
use Mltstephane\LaravelBuffer\Models\BufferPost;

/**
 * @extends Factory<BufferPost>
 */
class BufferPostFactory extends Factory
{
    protected $model = BufferPost::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'channel_id' => (string) Str::ulid(),
            'text' => fake()->sentence(),
            'due_at' => now()->addDay(),
            'share_mode' => ShareMode::AddToQueue,
            'scheduling_type' => SchedulingType::Automatic,
            'status' => PostStatus::Draft,
            'buffer_post_id' => null,
            'response' => null,
            'error' => null,
        ];
    }
}
