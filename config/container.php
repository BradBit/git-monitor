<?php
declare(strict_types=1);

use DI\ContainerBuilder;
use App\Infrastructure\Database\Connection;
use App\Domain\Repositories\RepositoryInterface;
use App\Infrastructure\Persistence\RepositoryRepository;
use App\Domain\Repositories\BranchRepositoryInterface;
use App\Infrastructure\Persistence\BranchRepository;
use App\Domain\Repositories\CommitRepositoryInterface;
use App\Infrastructure\Persistence\CommitRepository;
use App\Domain\Repositories\ContributorRepositoryInterface;
use App\Infrastructure\Persistence\ContributorRepository;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

return function (ContainerBuilder $containerBuilder) {
    $containerBuilder->addDefinitions([
        // PDO Database Connection
        \PDO::class => function () {
            return Connection::getInstance();
        },

        // Repository Bindings
        RepositoryInterface::class => DI\autowire(RepositoryRepository::class),
        BranchRepositoryInterface::class => DI\autowire(BranchRepository::class),
        CommitRepositoryInterface::class => DI\autowire(CommitRepository::class),
        ContributorRepositoryInterface::class => DI\autowire(ContributorRepository::class),

        // Services
        'App\Application\Services\GitSyncService' => DI\autowire()
            ->constructorParameter('storageDir', '/var/www/html/storage/repos'),

        // Twig
        Environment::class => function () {
            $loader = new FilesystemLoader(__DIR__ . '/../templates');
            $twig = new Environment($loader, [
                'cache' => false,
                'debug' => true,
                'auto_reload' => true
            ]);
            $twig->addExtension(new \Twig\Extension\DebugExtension());
            return $twig;
        },

        // Settings
        'settings' => [
            'displayErrorDetails' => true,
            'logErrors' => true,
            'logErrorDetails' => true,
        ],
    ]);
};