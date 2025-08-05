<?php
declare(strict_types=1);

namespace App\Presentation\Controllers;

use Exception;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Application\Services\StatisticsService;
use App\Application\Services\GitSyncService;
use Twig\Environment;

use function json_encode;
use const JSON_THROW_ON_ERROR;

final class DashboardController
{
    private StatisticsService $statisticsService;
    private GitSyncService $gitSyncService;
    private Environment $twig;

    public function __construct(
        StatisticsService $statisticsService,
        GitSyncService    $gitSyncService,
        Environment       $twig
    )
    {
        $this->statisticsService = $statisticsService;
        $this->gitSyncService = $gitSyncService;
        $this->twig = $twig;
    }

    public function index(Request $request, Response $response): Response
    {
        $period = $request->getQueryParams()['period'] ?? 'week';

        $data = [
            'contributorStats' => $this->statisticsService->getContributorStatistics($period),
            'branchStatus' => $this->statisticsService->getBranchStatusOverview(),
            'activityTimeline' => $this->statisticsService->getActivityTimeline($period),
            'topContributors' => $this->statisticsService->getTopContributors($period, 10),
            'repositoryActivity' => $this->statisticsService->getRepositoryActivity(),
            'period' => $period
        ];

        $html = $this->twig->render('dashboard.html.twig', $data);
        $response->getBody()->write($html);

        return $response;
    }

    public function sync(Request $request, Response $response): Response
    {
        $body = $request->getParsedBody();
        $repositoryId = (int)($body['repository_id'] ?? 0);

        try {
            $result = $this->gitSyncService->syncRepository($repositoryId);
            $responseData = ['success' => true, 'stats' => $result];
        } catch (Exception $e) {
            $responseData = ['success' => false, 'error' => $e->getMessage()];
        }

        $response->getBody()->write(json_encode($responseData, JSON_THROW_ON_ERROR));
        return $response->withHeader('Content-Type', 'application/json');
    }
}