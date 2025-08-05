<?php
declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\ValueObjects\BranchStatus;
use DateTimeImmutable;

final class Branch
{
    private bool $isTracked;
    private ?DateTimeImmutable $lastCommitDate = null;
    private BranchStatus $status;
    private DateTimeImmutable $updatedAt;

    public function __construct(
        public readonly int               $repositoryId,
        public readonly string            $name,
        public readonly bool              $isActive = true,
        bool                              $isTracked = true,
        public readonly ?int              $id = null,
        public readonly DateTimeImmutable $createdAt = new DateTimeImmutable()
    )
    {
        $this->isTracked = $isTracked;
        $this->status = BranchStatus::INACTIVE;
        $this->updatedAt = new DateTimeImmutable();
    }

    public function isTracked(): bool
    {
        return $this->isTracked;
    }

    public function getLastCommitDate(): ?DateTimeImmutable
    {
        return $this->lastCommitDate;
    }

    public function getStatus(): BranchStatus
    {
        return $this->status;
    }

    public function updateLastCommitDate(DateTimeImmutable $date): void
    {
        $this->lastCommitDate = $date;
        $this->status = BranchStatus::fromLastCommitDate($date);
        $this->updatedAt = new DateTimeImmutable();
    }

    public function toggleTracking(): void
    {
        $this->isTracked = !$this->isTracked;
        $this->updatedAt = new DateTimeImmutable();
    }
}