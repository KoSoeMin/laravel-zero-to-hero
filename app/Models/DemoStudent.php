<?php

namespace App\Models;

final class DemoStudent
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
    ) {}

    /**
     * @return array<int, self>
     */
    public static function all(): array
    {
        return [
            1 => new self(1, 'Ada Lovelace', 'ada@example.com'),
            2 => new self(2, 'Grace Hopper', 'grace@example.com'),
            3 => new self(3, 'Alan Turing', 'alan@example.com'),
        ];
    }

    public static function find(int $id): ?self
    {
        return self::all()[$id] ?? null;
    }
}
