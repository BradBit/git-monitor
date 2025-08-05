<?php
declare(strict_types=1);

namespace App\Presentation\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Domain\Repositories\RepositoryInterface;
use App\Domain\Repositories\BranchRepositoryInterface;
use App\Domain\Repositories\CommitRepositoryInterface;
use App\Domain\Entities\Repository;
use Twig\Environment;

final class RepositoryController
{
    private RepositoryInterface $repositoryRepository;
    private BranchRepositoryInterface $branchRepository;
    private CommitRepositoryInterface $commitRepository;
    private Environment $twig;

    public function __construct(
        RepositoryInterface       $repositoryRepository,
        BranchRepositoryInterface $branchRepository,
        CommitRepositoryInterface $commitRepository,
        Environment               $twig
    )
    {
        $this->repositoryRepository = $repositoryRepository;
        $this->branchRepository = $branchRepository;
        $this->commitRepository = $commitRepository;
        $this->twig = $twig;
    }

    public function index(Request $request, Response $response): Response
    {
        $repositories = $this->repositoryRepository->findAll();

        $repoData = [];
        foreach ($repositories as $repo) {
            $branches = $this->branchRepository->findByRepository($repo->id);
            $repoData[] = [
                'id' => $repo->id,
                'name' => $repo->name,
                'url' => $repo->url,
                'is_active' => $repo->isActive(),
                'last_sync' => $repo->getLastSync()?->format('d.m.Y H:i'),
                'branch_count' => count($branches)
            ];
        }

        $html = $this->twig->render('repositories.html.twig', [
            'repositories' => $repoData
        ]);

        $response->getBody()->write($html);
        return $response;
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $id = (int)$args['id'];
        $repository = $this->repositoryRepository->findById($id);

        if (!$repository) {
            return $response->withStatus(404);
        }

        $branches = $this->branchRepository->findByRepository($id);
        $commits = $this->commitRepository->findByRepository($id, 50);

        $html = $this->twig->render('repository-detail.html.twig', [
            'repository' => $repository,
            'branches' => $branches,
            'commits' => $commits
        ]);

        $response->getBody()->write($html);
        return $response;
    }
}