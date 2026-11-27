<?php

namespace App\Warehouse\Domain\ValueObject;

readonly class OrderNote
{
    public function __construct(public int $id, public string $text, public \DateTimeImmutable $createdAt)
    {
    }
}
