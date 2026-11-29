<?php

namespace App\Data;

final readonly class RconResponse
{
    public function __construct(
        public int $status,
        public string $message,
        /** @var array<string, mixed>|null */
        public ?array $result = null,
    ) {}

    public function successful(): bool
    {
        return $this->status === 0;
    }
}
