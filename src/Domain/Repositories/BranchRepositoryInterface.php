<?php
declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Branch;

interface BranchRepositoryInterface
{
    public function findById(int $id): ?Branch;

    public function findByRepository(int $repositoryId): array;

    public function findOrCreate(int $repositoryId, string $branchName): Branch;

    public function save(Branch $branch): Branch;

    public function updateStatus(int $branchId): void;
}