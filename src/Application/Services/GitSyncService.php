<?php
declare(strict_types=1);

namespace App\Application\Services;

use App\Domain\Repositories\RepositoryInterface;
use App\Domain\Repositories\BranchRepositoryInterface;
use App\Domain\Repositories\CommitRepositoryInterface;
use App\Domain\Repositories\ContributorRepositoryInterface;
use Exception;

final class GitSyncService
{
    private RepositoryInterface $repoRepository;
    private BranchRepositoryInterface $branchRepository;
    private CommitRepositoryInterface $commitRepository;
    private ContributorRepositoryInterface $contributorRepository;
    private string $storageDir;

    public function __construct(
        RepositoryInterface            $repoRepository,
        BranchRepositoryInterface      $branchRepository,
        CommitRepositoryInterface      $commitRepository,
        ContributorRepositoryInterface $contributorRepository,
        string                         $storageDir = '/var/www/html/storage/repos'
    )
    {
        $this->repoRepository = $repoRepository;
        $this->branchRepository = $branchRepository;
        $this->commitRepository = $commitRepository;
        $this->contributorRepository = $contributorRepository;
        $this->storageDir = $storageDir;
    }

    /**
     * @param int $repositoryId
     * @return array{branches: int,commits: int,contributors: int}
     * @throws Exception
     */
    public function syncRepository(int $repositoryId): array
    {
        $repository = $this->repoRepository->findById($repositoryId);
        if (!$repository) {
            throw new Exception('Repository not found');
        }

        $repoPath = $this->cloneOrPullRepository($repository);
        $branches = $this->getBranches($repoPath);

        $stats = [
            'branches' => 0,
            'commits' => 0,
            'contributors' => 0
        ];

        foreach ($branches as $branchName) {
            $branch = $this->branchRepository->findOrCreate($repositoryId, $branchName);
            $stats['branches']++;

            $commits = $this->getCommits($repoPath, $branchName);

            foreach ($commits as $commitData) {
                $contributor = $this->contributorRepository->findOrCreate(
                    $commitData['author_name'],
                    $commitData['author_email']
                );

                $this->commitRepository->saveIfNotExists([
                    'repository_id' => $repositoryId,
                    'branch_id' => $branch->id,
                    'contributor_id' => $contributor->id,
                    'commit_hash' => $commitData['hash'],
                    'message' => $commitData['message'],
                    'additions' => $commitData['additions'],
                    'deletions' => $commitData['deletions'],
                    'files_changed' => $commitData['files_changed'],
                    'commit_date' => $commitData['date']
                ]);
                $stats['commits']++;
            }

            $this->branchRepository->updateStatus($branch->id);
        }

        $repository->markAsSynced();
        $this->repoRepository->save($repository);

        return $stats;
    }

    private function cloneOrPullRepository($repository): string
    {
        $repoPath = $this->storageDir . '/' . md5($repository->url);

        if (!is_dir($repoPath)) {
            $url = $this->buildAuthUrl($repository);
            $cmd = sprintf('git clone %s %s 2>&1', escapeshellarg($url), escapeshellarg($repoPath));
            exec($cmd, $output, $returnCode);

            if ($returnCode !== 0) {
                throw new Exception('Git clone failed: ' . implode("\n", $output));
            }
        } else {
            $cmd = sprintf('cd %s && git fetch --all && git pull --all 2>&1', escapeshellarg($repoPath));
            exec($cmd, $output, $returnCode);
        }

        return $repoPath;
    }

    private function buildAuthUrl($repository): string
    {
        $url = $repository->url;

        if ($repository->accessToken) {
            $parsed = parse_url($url);
            return sprintf(
                'https://%s@%s%s',
                $repository->accessToken,
                $parsed['host'],
                $parsed['path'] ?? ''
            );
        }

        return $url;
    }

    private function getBranches(string $repoPath): array
    {
        $cmd = sprintf('cd %s && git branch -r 2>&1', escapeshellarg($repoPath));
        exec($cmd, $output);

        $branches = [];
        foreach ($output as $line) {
            $branch = trim(str_replace('origin/', '', $line));
            if ($branch && !str_contains($branch, 'HEAD')) {
                $branches[] = $branch;
            }
        }

        return $branches;
    }

    private function getCommits(string $repoPath, string $branch): array
    {
        $cmd = sprintf(
            'cd %s && git log origin/%s --pretty=format:"%%H|%%an|%%ae|%%at|%%s" --numstat 2>&1',
            escapeshellarg($repoPath),
            escapeshellarg($branch)
        );

        exec($cmd, $output);

        $commits = [];
        $currentCommit = null;

        foreach ($output as $line) {
            if (preg_match('/^([a-f0-9]{40})\|(.+)\|(.+)\|(\d+)\|(.+)$/', $line, $matches)) {
                if ($currentCommit) {
                    $commits[] = $currentCommit;
                }

                $currentCommit = [
                    'hash' => $matches[1],
                    'author_name' => $matches[2],
                    'author_email' => $matches[3],
                    'date' => date('Y-m-d H:i:s', (int)$matches[4]),
                    'message' => $matches[5],
                    'additions' => 0,
                    'deletions' => 0,
                    'files_changed' => 0
                ];
            } elseif ($currentCommit && preg_match('/^(\d+)\s+(\d+)\s+(.+)$/', $line, $matches)) {
                $currentCommit['additions'] += (int)$matches[1];
                $currentCommit['deletions'] += (int)$matches[2];
                $currentCommit['files_changed']++;
            }
        }

        if ($currentCommit) {
            $commits[] = $currentCommit;
        }

        return $commits;
    }
}