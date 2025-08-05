<?php
declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Repository;

interface RepositoryInterface
{
    public function findAll(): array;

    public function findById(int $id): ?Repository;

    public function save(Repository $repository): Repository;

    public function delete(int $id): bool;
}