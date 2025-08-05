<?php
declare(strict_types=1);

namespace App\Domain\Entities;

use DateTimeImmutable;

final readonly class Contributor
{
    public function __construct(
        public string            $name,
        public string            $email,
        public ?int              $id = null,
        public DateTimeImmutable $createdAt = new DateTimeImmutable()
    )
    {
    }
}