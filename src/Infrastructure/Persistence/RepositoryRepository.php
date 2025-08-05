<?php
declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Entities\Repository;
use App\Domain\Repositories\RepositoryInterface;
use PDO;

final class RepositoryRepository implements RepositoryInterface
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findAll(): array
    {
        $stmt = $this->db->query('
            SELECT * FROM repositories 
            WHERE is_active = 1 
            ORDER BY name
        ');

        $repositories = [];
        while ($row = $stmt->fetch()) {
            $repositories[] = $this->hydrate($row);
        }

        return $repositories;
    }

    public function findById(int $id): ?Repository
    {
        $stmt = $this->db->prepare('SELECT * FROM repositories WHERE id = :id');
        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    public function save(Repository $repository): Repository
    {
        if ($repository->id === null) {
            return $this->insert($repository);
        }
        return $this->update($repository);
    }

    public function delete(int $id): bool
    {
        return $this->db->prepare('DELETE FROM repositories WHERE id = :id')->execute(['id' => $id]);
    }

    private function insert(Repository $repository): Repository
    {
        $stmt = $this->db->prepare('
            INSERT INTO repositories (name, url, access_token, ssh_key, is_active)
            VALUES (:name, :url, :access_token, :ssh_key, :is_active)
        ');

        $stmt->execute([
            'name' => $repository->name,
            'url' => $repository->url,
            'access_token' => $repository->accessToken,
            'ssh_key' => $repository->sshKey,
            'is_active' => $repository->isActive() ? 1 : 0
        ]);

        $id = (int)$this->db->lastInsertId();
        return new Repository(
            $repository->name,
            $repository->url,
            $repository->accessToken,
            $repository->sshKey,
            $repository->isActive(),
            $id
        );
    }

    private function update(Repository $repository): Repository
    {
        $stmt = $this->db->prepare('
            UPDATE repositories 
            SET name = :name, url = :url, access_token = :access_token,
                ssh_key = :ssh_key, is_active = :is_active, last_sync = :last_sync
            WHERE id = :id
        ');

        $stmt->execute([
            'id' => $repository->id,
            'name' => $repository->name,
            'url' => $repository->url,
            'access_token' => $repository->accessToken,
            'ssh_key' => $repository->sshKey,
            'is_active' => $repository->isActive() ? 1 : 0,
            'last_sync' => $repository->getLastSync()?->format('Y-m-d H:i:s')
        ]);

        return $repository;
    }

    private function hydrate(array $row): Repository
    {
        $repo = new Repository(
            $row['name'],
            $row['url'],
            $row['access_token'],
            $row['ssh_key'],
            (bool)$row['is_active'],
            (int)$row['id']
        );

        if ($row['last_sync']) {
            $reflection = new \ReflectionClass($repo);
            $property = $reflection->getProperty('lastSync');
            $property->setAccessible(true);
            $property->setValue($repo, new \DateTimeImmutable($row['last_sync']));
        }

        return $repo;
    }
}