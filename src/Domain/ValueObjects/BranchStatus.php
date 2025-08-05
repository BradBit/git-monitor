<?php
declare(strict_types=1);

namespace App\Domain\ValueObjects;

use DateTimeImmutable;

enum BranchStatus: string
{
    case ACTIVE = 'active';      // Commit innerhalb 72 Stunden
    case SLEEPING = 'sleeping';   // Commit älter als 72 Stunden
    case INACTIVE = 'inactive';   // Commit älter als 2 Wochen

    public static function fromLastCommitDate(DateTimeImmutable $lastCommit): self
    {
        $now = new DateTimeImmutable;
        $diff = $now->diff($lastCommit);
        $hours = ($diff->days * 24) + $diff->h;

        if ($hours <= 72) {
            return self::ACTIVE;
        }

        if ($diff->days <= 14) {
            return self::SLEEPING;
        }

        return self::INACTIVE;
    }
}