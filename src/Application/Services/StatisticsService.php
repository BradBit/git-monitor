<?php
declare(strict_types=1);

namespace App\Application\Services;

use PDO;

final class StatisticsService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getContributorStatistics(string $period = 'week'): array
    {
        $dateFilter = $this->getDateFilter($period);

        $sql = "
            SELECT 
                cont.id,
                cont.name,
                cont.email,
                COUNT(DISTINCT c.repository_id) as repo_count,
                COUNT(DISTINCT c.branch_id) as branch_count,
                COUNT(c.id) as commit_count,
                SUM(c.additions) as total_additions,
                SUM(c.deletions) as total_deletions,
                SUM(c.files_changed) as total_files
            FROM contributors cont
            LEFT JOIN commits c ON cont.id = c.contributor_id
            WHERE c.commit_date >= :date_from
            GROUP BY cont.id
            ORDER BY commit_count DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['date_from' => $dateFilter]);

        return $stmt->fetchAll();
    }

    public function getBranchStatusOverview(): array
    {
        $sql = "
            SELECT 
                status,
                COUNT(*) as count
            FROM branches
            WHERE is_tracked = 1
            GROUP BY status
        ";

        $stmt = $this->db->query($sql);
        $result = $stmt->fetchAll();

        $overview = [
            'active' => 0,
            'sleeping' => 0,
            'inactive' => 0
        ];

        foreach ($result as $row) {
            $overview[$row['status']] = (int)$row['count'];
        }

        return $overview;
    }

    public function getActivityTimeline(string $period = 'week'): array
    {
        $dateFilter = $this->getDateFilter($period);
        $groupBy = $this->getGroupByFormat($period);

        $sql = "
            SELECT 
                DATE_FORMAT(commit_date, :format) as period_label,
                COUNT(*) as commit_count,
                COUNT(DISTINCT contributor_id) as active_contributors
            FROM commits
            WHERE commit_date >= :date_from
            GROUP BY period_label
            ORDER BY commit_date ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'format' => $groupBy,
            'date_from' => $dateFilter
        ]);

        $data = $stmt->fetchAll();

        return [
            'labels' => array_column($data, 'period_label'),
            'commits' => array_column($data, 'commit_count'),
            'contributors' => array_column($data, 'active_contributors')
        ];
    }

    public function getTopContributors(string $period = 'week', int $limit = 10): array
    {
        $dateFilter = $this->getDateFilter($period);

        $sql = "
            SELECT 
                cont.name,
                COUNT(c.id) as commits,
                SUM(c.additions) as additions,
                SUM(c.deletions) as deletions
            FROM contributors cont
            JOIN commits c ON cont.id = c.contributor_id
            WHERE c.commit_date >= :date_from
            GROUP BY cont.id
            ORDER BY commits DESC
            LIMIT :limit
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('date_from', $dateFilter);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getRepositoryActivity(): array
    {
        $sql = "
            SELECT 
                r.id,
                r.name,
                r.last_sync,
                COUNT(DISTINCT b.id) as branch_count,
                COUNT(DISTINCT c.id) as commit_count,
                MAX(c.commit_date) as last_activity
            FROM repositories r
            LEFT JOIN branches b ON r.id = b.repository_id
            LEFT JOIN commits c ON r.id = c.repository_id
            WHERE r.is_active = 1
            GROUP BY r.id
            ORDER BY last_activity DESC
        ";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function getContributorDetails(int $contributorId): array
    {
        $sql = "
            SELECT 
                c.*,
                COUNT(DISTINCT cm.repository_id) as repo_count,
                COUNT(cm.id) as total_commits,
                SUM(cm.additions) as additions,
                SUM(cm.deletions) as deletions
            FROM contributors c
            LEFT JOIN commits cm ON c.id = cm.contributor_id
            WHERE c.id = :id
            GROUP BY c.id
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $contributorId]);

        return $stmt->fetch() ?: [];
    }

    public function getContributorActivityData(int $contributorId): array
    {
        $sql = "
            SELECT 
                DATE(commit_date) as date,
                COUNT(*) as commits
            FROM commits
            WHERE contributor_id = :id
            AND commit_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY DATE(commit_date)
            ORDER BY date ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $contributorId]);

        $data = $stmt->fetchAll();

        return [
            'labels' => array_column($data, 'date'),
            'datasets' => [
                [
                    'label' => 'Commits',
                    'data' => array_column($data, 'commits'),
                    'borderColor' => '#007bff',
                    'tension' => 0.1
                ]
            ]
        ];
    }

    public function getContributorRepoDistribution(int $contributorId): array
    {
        $sql = "
            SELECT 
                r.name,
                COUNT(c.id) as commits
            FROM commits c
            JOIN repositories r ON c.repository_id = r.id
            WHERE c.contributor_id = :id
            GROUP BY r.id
            ORDER BY commits DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $contributorId]);

        $data = $stmt->fetchAll();

        return [
            'labels' => array_column($data, 'name'),
            'datasets' => [
                [
                    'data' => array_column($data, 'commits'),
                    'backgroundColor' => [
                        '#007bff', '#28a745', '#dc3545', '#ffc107', '#17a2b8',
                        '#6c757d', '#343a40', '#007bff', '#6610f2', '#e83e8c'
                    ]
                ]
            ]
        ];
    }

    private function getDateFilter(string $period): string
    {
        return match ($period) {
            'day' => date('Y-m-d', strtotime('-1 day')),
            'week' => date('Y-m-d', strtotime('-7 days')),
            'month' => date('Y-m-d', strtotime('-30 days')),
            default => date('Y-m-d', strtotime('-7 days'))
        };
    }

    private function getGroupByFormat(string $period): string
    {
        return match ($period) {
            'day' => '%Y-%m-%d %H:00',
            'week' => '%Y-%m-%d',
            'month' => '%Y-%m-%d',
            default => '%Y-%m-%d'
        };
    }
}