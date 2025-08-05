<?php
declare(strict_types=1);

namespace App\Presentation\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Domain\Repositories\RepositoryInterface;
use App\Domain\Repositories\BranchRepositoryInterface;
use App\Application\Services\GitSyncService;
use App\Application\Services\StatisticsService;
use App\Domain\Entities\Repository;

use function json_encode;
use const JSON_THROW_ON_ERROR;

final class ApiController
{
    private RepositoryInterface $repositoryRepository;
    private BranchRepositoryInterface $branchRepository;
    private GitSyncService $gitSyncService;
    private StatisticsService $statisticsService;

    public function __construct(
        RepositoryInterface       $repositoryRepository,
        BranchRepositoryInterface $branchRepository,
        GitSyncService            $gitSyncService,
        StatisticsService         $statisticsService
    )
    {
        $this->repositoryRepository = $repositoryRepository;
        $this->branchRepository = $branchRepository;
        $this->gitSyncService = $gitSyncService;
        $this->statisticsService = $statisticsService;
    }

    public function syncRepository(Request $request, Response $response): Response
    {
        $body = $request->getParsedBody();
        $repositoryId = (int)($body['repository_id'] ?? 0);

        try {
            $result = $this->gitSyncService->syncRepository($repositoryId);
            $responseData = ['success' => true, 'stats' => $result];
        } catch (\Exception $e) {
            $responseData = ['success' => false, 'error' => $e->getMessage()];
        }

        $response->getBody()->write(json_encode($responseData, JSON_THROW_ON_ERROR));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function createRepository(Request $request, Response $response): Response
    {
        $body = $request->getParsedBody();

        try {
            $repository = new Repository(
                $body['name'] ?? '',
                $body['url'] ?? '',
                $body['access_token'] ?? null,
                $body['ssh_key'] ?? null
            );

            $savedRepo = $this->repositoryRepository->save($repository);

            $responseData = [
                'success' => true,
                'repository' => [
                    'id' => $savedRepo->id,
                    'name' => $savedRepo->name
                ]
            ];
        } catch (\Exception $e) {
            $responseData = ['success' => false, 'error' => $e->getMessage()];
        }

        $response->getBody()->write(json_encode($responseData));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function deleteRepository(Request $request, Response $response, array $args): Response
    {
        $id = (int)$args['id'];

        try {
            $success = $this->repositoryRepository->delete($id);
            $responseData = ['success' => $success];
        } catch (\Exception $e) {
            $responseData = ['success' => false, 'error' => $e->getMessage()];
        }

        $response->getBody()->write(json_encode($responseData, JSON_THROW_ON_ERROR));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function toggleBranch(Request $request, Response $response, array $args): Response
    {
        $id = (int)$args['id'];
        $body = $request->getParsedBody();
        $isTracked = (bool)($body['is_tracked'] ?? false);

        try {
            $branch = $this->branchRepository->findById($id);
            if ($branch) {
                $branch->toggleTracking();
                $this->branchRepository->save($branch);
                $responseData = ['success' => true];
            } else {
                $responseData = ['success' => false, 'error' => 'Branch not found'];
            }
        } catch (\Exception $e) {
            $responseData = ['success' => false, 'error' => $e->getMessage()];
        }

        $response->getBody()->write(json_encode($responseData, JSON_THROW_ON_ERROR));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getStatistics(Request $request, Response $response, array $args): Response
    {
        $period = $args['period'] ?? 'week';

        try {
            $data = [
                'contributors' => $this->statisticsService->getContributorStatistics($period),
                'branchStatus' => $this->statisticsService->getBranchStatusOverview(),
                'activity' => $this->statisticsService->getActivityTimeline($period),
                'topContributors' => $this->statisticsService->getTopContributors($period)
            ];

            $responseData = ['success' => true, 'data' => $data];
        } catch (\Exception $e) {
            $responseData = ['success' => false, 'error' => $e->getMessage()];
        }

        $response->getBody()->write(json_encode($responseData, JSON_THROW_ON_ERROR));
        return $response->withHeader('Content-Type', 'application/json');
    }
}