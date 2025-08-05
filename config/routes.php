<?php
declare(strict_types=1);

use Slim\App;
use Slim\Routing\RouteCollectorProxy;
use App\Presentation\Controllers\DashboardController;
use App\Presentation\Controllers\RepositoryController;
use App\Presentation\Controllers\ContributorController;
use App\Presentation\Controllers\ApiController;

return function (App $app) {
    // Web Routes
    $app->get('/', [DashboardController::class, 'index']);
    $app->get('/repositories', [RepositoryController::class, 'index']);
    $app->get('/repositories/{id}', [RepositoryController::class, 'show']);
    $app->get('/contributors', [ContributorController::class, 'index']);
    $app->get('/contributors/{id}', [ContributorController::class, 'show']);

    // API Routes
    $app->group('/api', function (RouteCollectorProxy $group) {
        $group->post('/sync', [ApiController::class, 'syncRepository']);
        $group->post('/repositories', [ApiController::class, 'createRepository']);
        $group->delete('/repositories/{id}', [ApiController::class, 'deleteRepository']);
        $group->put('/branches/{id}/toggle', [ApiController::class, 'toggleBranch']);
        $group->get('/statistics/{period}', [ApiController::class, 'getStatistics']);
    });
};