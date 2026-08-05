<?php

namespace Mltstephane\LaravelBuffer\Dto;

use Carbon\Carbon;

final readonly class Post
{
    public function __construct(
        public string $id,
        public string $status,
        public string $text,
        public string $channelId,
        public string $channelService,
        public ?Carbon $dueAt,
        public ?Carbon $sentAt,
        public bool $sharedNow,
        public ?string $shareMode,
        public ?string $schedulingType,
        public bool $isCustomScheduled,
        public ?string $externalLink,
        public ?string $errorMessage,
        public Carbon $createdAt,
        public Carbon $updatedAt,
    ) {}

    /**
     * Tolerant to missing fields: every absent field falls back to a safe
     * default instead of throwing.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            status: (string) ($data['status'] ?? ''),
            text: (string) ($data['text'] ?? ''),
            channelId: (string) ($data['channelId'] ?? ''),
            channelService: (string) ($data['channelService'] ?? ''),
            dueAt: self::parseDate($data['dueAt'] ?? null),
            sentAt: self::parseDate($data['sentAt'] ?? null),
            sharedNow: (bool) ($data['sharedNow'] ?? false),
            shareMode: isset($data['shareMode']) ? (string) $data['shareMode'] : null,
            schedulingType: isset($data['schedulingType']) ? (string) $data['schedulingType'] : null,
            isCustomScheduled: (bool) ($data['isCustomScheduled'] ?? false),
            externalLink: isset($data['externalLink']) ? (string) $data['externalLink'] : null,
            errorMessage: self::extractErrorMessage($data),
            createdAt: self::parseDate($data['createdAt'] ?? null) ?? Carbon::now(),
            updatedAt: self::parseDate($data['updatedAt'] ?? null) ?? Carbon::now(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'text' => $this->text,
            'channelId' => $this->channelId,
            'channelService' => $this->channelService,
            'dueAt' => $this->dueAt?->toIso8601String(),
            'sentAt' => $this->sentAt?->toIso8601String(),
            'sharedNow' => $this->sharedNow,
            'shareMode' => $this->shareMode,
            'schedulingType' => $this->schedulingType,
            'isCustomScheduled' => $this->isCustomScheduled,
            'externalLink' => $this->externalLink,
            'errorMessage' => $this->errorMessage,
            'createdAt' => $this->createdAt->toIso8601String(),
            'updatedAt' => $this->updatedAt->toIso8601String(),
        ];
    }

    private static function parseDate(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function extractErrorMessage(array $data): ?string
    {
        $error = $data['error'] ?? null;

        if (! is_array($error) || ! isset($error['message'])) {
            return null;
        }

        return (string) $error['message'];
    }
}
