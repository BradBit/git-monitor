<?php
declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Contributor;

interface ContributorRepositoryInterface
{
    public function findAll(): array;

    public function findById(int $id): ?Contributor;

    public function findByEmail(string $email): ?Contributor;

    public function findOrCreate(string $name, string $email): Contributor;

    public function save(Contributor $contributor): Contributor;
}