<?php
declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Entities\Branch;
use App\Domain\Repositories\BranchRepositoryInterface;
use App\Domain\ValueObjects\BranchStatus;
use PDO;

final class BranchRepository implements BranchRepositoryInterface
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findById(int $id): ?Branch
    {
        $stmt = $this->db->prepare('SELECT * FROM branches WHERE id = :id');
        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    public function findByRepository(int $repositoryId): array
    {
        $stmt = $this->db->prepare('
            SELECT * FROM branches 
            WHERE repository_id = :repository_id
            ORDER BY name
        ');
        $stmt->execute(['repository_id' => $repositoryId]);

        $branches = [];
        while ($row = $stmt->fetch()) {
            $branches[] = $this->hydrate($row);
        }

        return $branches;
    }

    public function findOrCreate(int $repositoryId, string $branchName): Branch
    {
        $stmt = $this->db->prepare('
            SELECT * FROM branches 
            WHERE repository_id = :repository_id AND name = :name
        ');
        $stmt->execute([
            'repository_id' => $repositoryId,
            'name' => $branchName
        ]);

        $row = $stmt->fetch();
        if ($row) {
            return $this->hydrate($row);
        }

        $branch = new Branch($repositoryId, $branchName);
        return $this->save($branch);
    }

    public function save(Branch $branch): Branch
    {
        if ($branch->id === null) {
            return $this->insert($branch);
        }
        return $this->update($branch);
    }

    public function updateStatus(int $branchId): void
    {
        $stmt = $this->db->prepare('
            SELECT MAX(commit_date) as last_commit_date
            FROM commits
            WHERE branch_id = :branch_id
        ');
        $stmt->execute(['branch_id' => $branchId]);

        $row = $stmt->fetch();
        if ($row && $row['last_commit_date']) {
            $lastCommitDate = new \DateTimeImmutable($row['last_commit_date']);
            $status = BranchStatus::fromLastCommitDate($lastCommitDate);

            $updateStmt = $this->db->prepare('
                UPDATE branches 
                SET status = :status, last_commit_date = :last_commit_date
                WHERE id = :id
            ');
            $updateStmt->execute([
                'id' => $branchId,
                'status' => $status->value,
                'last_commit_date' => $lastCommitDate->format('Y-m-d H:i:s')
            ]);
        }
    }

    private function insert(Branch $branch): Branch
    {
        $stmt = $this->db->prepare('
            INSERT INTO branches (repository_id, name, is_active, is_tracked, status)
            VALUES (:repository_id, :name, :is_active, :is_tracked, :status)
        ');

        $stmt->execute([
            'repository_id' => $branch->repositoryId,
            'name' => $branch->name,
            'is_active' => $branch->isActive ? 1 : 0,
            'is_tracked' => $branch->isTracked() ? 1 : 0,
            'status' => $branch->getStatus()->value
        ]);

        $id = (int)$this->db->lastInsertId();
        return new Branch(
            $branch->repositoryId,
            $branch->name,
            $branch->isActive,
            $branch->isTracked(),
            $id
        );
    }

    private function update(Branch $branch): Branch
    {
        $stmt = $this->db->prepare('
            UPDATE branches 
            SET name = :name, is_active = :is_active, is_tracked = :is_tracked,
                status = :status, last_commit_date = :last_commit_date
            WHERE id = :id
        ');

        $stmt->execute([
            'id' => $branch->id,
            'name' => $branch->name,
            'is_active' => $branch->isActive ? 1 : 0,
            'is_tracked' => $branch->isTracked() ? 1 : 0,
            'status' => $branch->getStatus()->value,
            'last_commit_date' => $branch->getLastCommitDate()?->format('Y-m-d H:i:s')
        ]);

        return $branch;
    }

    private function hydrate(array $row): Branch
    {
        $branch = new Branch(
            (int)$row['repository_id'],
            $row['name'],
            (bool)$row['is_active'],
            (bool)$row['is_tracked'],
            (int)$row['id']
        );

        $reflection = new \ReflectionClass($branch);

        if ($row['last_commit_date']) {
            $property = $reflection->getProperty('lastCommitDate');
            $property->setAccessible(true);
            $property->setValue($branch, new \DateTimeImmutable($row['last_commit_date']));
        }

        $statusProperty = $reflection->getProperty('status');
        $statusProperty->setAccessible(true);
        $statusProperty->setValue($branch, BranchStatus::from($row['status']));

        return $branch;
    }
}