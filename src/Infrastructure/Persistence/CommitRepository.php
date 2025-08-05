<?php
declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Entities\Commit;
use App\Domain\Repositories\CommitRepositoryInterface;
use DateTimeImmutable;
use PDO;

final class CommitRepository implements CommitRepositoryInterface
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findById(int $id): ?Commit
    {
        $stmt = $this->db->prepare('SELECT * FROM commits WHERE id = :id');
        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    public function findByRepository(int $repositoryId, int $limit = 100): array
    {
        $stmt = $this->db->prepare('
            SELECT * FROM commits 
            WHERE repository_id = :repository_id
            ORDER BY commit_date DESC
            LIMIT :limit
        ');
        $stmt->bindValue('repository_id', $repositoryId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $commits = [];
        while ($row = $stmt->fetch()) {
            $commits[] = $this->hydrate($row);
        }

        return $commits;
    }

    public function findByContributor(int $contributorId, int $limit = 100): array
    {
        $stmt = $this->db->prepare('
            SELECT c.*, r.name as repo_name, b.name as branch_name
            FROM commits c
            JOIN repositories r ON c.repository_id = r.id
            JOIN branches b ON c.branch_id = b.id
            WHERE c.contributor_id = :contributor_id
            ORDER BY c.commit_date DESC
            LIMIT :limit
        ');
        $stmt->bindValue('contributor_id', $contributorId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function saveIfNotExists(array $data): ?Commit
    {
        $stmt = $this->db->prepare('
            SELECT id FROM commits 
            WHERE repository_id = :repository_id AND commit_hash = :commit_hash
        ');
        $stmt->execute([
            'repository_id' => $data['repository_id'],
            'commit_hash' => $data['commit_hash']
        ]);

        if ($stmt->fetch()) {
            return null;
        }

        $stmt = $this->db->prepare('
            INSERT INTO commits (
                repository_id, branch_id, contributor_id, commit_hash,
                message, additions, deletions, files_changed, commit_date
            ) VALUES (
                :repository_id, :branch_id, :contributor_id, :commit_hash,
                :message, :additions, :deletions, :files_changed, :commit_date
            )
        ');

        $stmt->execute($data);

        $id = (int)$this->db->lastInsertId();
        return new Commit(
            $data['repository_id'],
            $data['branch_id'],
            $data['contributor_id'],
            $data['commit_hash'],
            $data['message'],
            new DateTimeImmutable($data['commit_date']),
            $data['additions'],
            $data['deletions'],
            $data['files_changed'],
            $id
        );
    }

    public function countByRepository(int $repositoryId): int
    {
        $stmt = $this->db->prepare('
            SELECT COUNT(*) FROM commits WHERE repository_id = :repository_id
        ');
        $stmt->execute(['repository_id' => $repositoryId]);

        return (int)$stmt->fetchColumn();
    }

    private function hydrate(array $row): Commit
    {
        return new Commit(
            (int)$row['repository_id'],
            (int)$row['branch_id'],
            (int)$row['contributor_id'],
            $row['commit_hash'],
            $row['message'],
            new DateTimeImmutable($row['commit_date']),
            (int)$row['additions'],
            (int)$row['deletions'],
            (int)$row['files_changed'],
            (int)$row['id']
        );
    }
}