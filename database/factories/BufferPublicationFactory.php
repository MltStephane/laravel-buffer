<?php

namespace Mltstephane\LaravelBuffer\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Mltstephane\LaravelBuffer\Enums\PublicationStatus;
use Mltstephane\LaravelBuffer\Enums\SchedulingType;
use Mltstephane\LaravelBuffer\Enums\ShareMode;
use Mltstephane\LaravelBuffer\Models\BufferPublication;

/**
 * @extends Factory<BufferPublication>
 */
class BufferPublicationFactory extends Factory
{
    protected $model = BufferPublication::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'text' => fake()->sentence(),
            'due_at' => now()->addDay(),
            'share_mode' => ShareMode::AddToQueue,
            'scheduling_type' => SchedulingType::Automatic,
            'status' => PublicationStatus::Draft,
        ];
    }
}
