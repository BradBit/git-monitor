<?php
declare(strict_types=1);

namespace App\Presentation\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Domain\Repositories\ContributorRepositoryInterface;
use App\Domain\Repositories\CommitRepositoryInterface;
use App\Application\Services\StatisticsService;
use Twig\Environment;

final class ContributorController
{
    private ContributorRepositoryInterface $contributorRepository;
    private CommitRepositoryInterface $commitRepository;
    private StatisticsService $statisticsService;
    private Environment $twig;

    public function __construct(
        ContributorRepositoryInterface $contributorRepository,
        CommitRepositoryInterface      $commitRepository,
        StatisticsService              $statisticsService,
        Environment                    $twig
    )
    {
        $this->contributorRepository = $contributorRepository;
        $this->commitRepository = $commitRepository;
        $this->statisticsService = $statisticsService;
        $this->twig = $twig;
    }

    public function index(Request $request, Response $response): Response
    {
        $contributors = $this->contributorRepository->findAll();

        $html = $this->twig->render('contributors.html.twig', [
            'contributors' => $contributors
        ]);

        $response->getBody()->write($html);
        return $response;
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $id = (int)$args['id'];
        $contributor = $this->contributorRepository->findById($id);

        if (!$contributor) {
            return $response->withStatus(404);
        }

        $stats = $this->statisticsService->getContributorDetails($id);
        $recentCommits = $this->commitRepository->findByContributor($id, 20);
        $activityChartData = $this->statisticsService->getContributorActivityData($id);
        $repoDistributionData = $this->statisticsService->getContributorRepoDistribution($id);

        $html = $this->twig->render('contributor.html.twig', [
            'contributor' => $contributor,
            'stats' => $stats,
            'recentCommits' => $recentCommits,
            'activityChartData' => $activityChartData,
            'repoDistributionData' => $repoDistributionData
        ]);

        $response->getBody()->write($html);
        return $response;
    }
}