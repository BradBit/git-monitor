<?php
declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Commit;

interface CommitRepositoryInterface
{
    public function findById(int $id): ?Commit;

    public function findByRepository(int $repositoryId, int $limit = 100): array;

    public function findByContributor(int $contributorId, int $limit = 100): array;

    public function saveIfNotExists(array $data): ?Commit;

    public function countByRepository(int $repositoryId): int;
}