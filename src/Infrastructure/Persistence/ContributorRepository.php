<?php
declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Entities\Contributor;
use App\Domain\Repositories\ContributorRepositoryInterface;
use PDO;

final class ContributorRepository implements ContributorRepositoryInterface
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findAll(): array
    {
        $stmt = $this->db->query('SELECT * FROM contributors ORDER BY name');

        $contributors = [];
        while ($row = $stmt->fetch()) {
            $contributors[] = $this->hydrate($row);
        }

        return $contributors;
    }

    public function findById(int $id): ?Contributor
    {
        $stmt = $this->db->prepare('SELECT * FROM contributors WHERE id = :id');
        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    public function findByEmail(string $email): ?Contributor
    {
        $stmt = $this->db->prepare('SELECT * FROM contributors WHERE email = :email');
        $stmt->execute(['email' => $email]);

        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    public function findOrCreate(string $name, string $email): Contributor
    {
        $contributor = $this->findByEmail($email);
        if ($contributor) {
            return $contributor;
        }

        $contributor = new Contributor($name, $email);
        return $this->save($contributor);
    }

    public function save(Contributor $contributor): Contributor
    {
        if ($contributor->id === null) {
            return $this->insert($contributor);
        }
        return $this->update($contributor);
    }

    private function insert(Contributor $contributor): Contributor
    {
        $stmt = $this->db->prepare('
            INSERT INTO contributors (name, email)
            VALUES (:name, :email)
        ');

        $stmt->execute([
            'name' => $contributor->name,
            'email' => $contributor->email
        ]);

        $id = (int)$this->db->lastInsertId();
        return new Contributor(
            $contributor->name,
            $contributor->email,
            $id
        );
    }

    private function update(Contributor $contributor): Contributor
    {
        $stmt = $this->db->prepare('
            UPDATE contributors 
            SET name = :name, email = :email
            WHERE id = :id
        ');

        $stmt->execute([
            'id' => $contributor->id,
            'name' => $contributor->name,
            'email' => $contributor->email
        ]);

        return $contributor;
    }

    private function hydrate(array $row): Contributor
    {
        return new Contributor(
            $row['name'],
            $row['email'],
            (int)$row['id']
        );
    }
}