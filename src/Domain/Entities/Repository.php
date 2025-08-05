<?php
declare(strict_types=1);

namespace App\Domain\Entities;

use DateTimeImmutable;

final class Repository
{
    private bool $isActive;
    private ?DateTimeImmutable $lastSync = null;
    private DateTimeImmutable $updatedAt;

    public function __construct(
        public readonly string            $name,
        public readonly string            $url,
        public readonly ?string           $accessToken = null,
        public readonly ?string           $sshKey = null,
        bool                              $isActive = true,
        public readonly ?int              $id = null,
        public readonly DateTimeImmutable $createdAt = new DateTimeImmutable()
    )
    {
        $this->isActive = $isActive;
        $this->updatedAt = new DateTimeImmutable;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function getLastSync(): ?DateTimeImmutable
    {
        return $this->lastSync;
    }

    public function markAsSynced(): void
    {
        $this->lastSync = new DateTimeImmutable;
        $this->updatedAt = new DateTimeImmutable;
    }

    public function deactivate(): void
    {
        $this->isActive = false;
        $this->updatedAt = new DateTimeImmutable;
    }
}