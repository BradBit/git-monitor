<?php
declare(strict_types=1);

namespace App\Domain\Entities;

use DateTimeImmutable;

final class Commit
{
    public function __construct(
        public readonly int               $repositoryId,
        public readonly int               $branchId,
        public readonly int               $contributorId,
        public readonly string            $commitHash,
        public readonly string            $message,
        public readonly DateTimeImmutable $commitDate,
        public readonly int               $additions = 0,
        public readonly int               $deletions = 0,
        public readonly int               $filesChanged = 0,
        public readonly ?int              $id = null,
        public readonly DateTimeImmutable $createdAt = new DateTimeImmutable()
    )
    {
    }
}