<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSyncBundle\Tests\Integration;

use Kenny1911\DoctrineViewsSync\Schema\View;
use Kenny1911\DoctrineViewsSyncBundle\DependencyInjection\DoctrineViewsSyncExtension;
use Kenny1911\DoctrineViewsSyncBundle\DoctrineViewsSyncBundle;
use Kenny1911\DoctrineViewsSyncBundle\Tests\Fixture\Database;
use Kenny1911\DoctrineViewsSyncBundle\Tests\Fixture\InMemoryMetadataStorage;
use Kenny1911\DoctrineViewsSyncBundle\Tests\Fixture\StaticConnectionRegistry;
use Kenny1911\DoctrineViewsSyncBundle\Tests\Fixture\StaticViewsProvider;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\CommandLoader\CommandLoaderInterface;
use Symfony\Component\Console\DependencyInjection\AddConsoleCommandPass;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Testo\Assert;
use Testo\Test;

#[Test]
final class CustomMetadataStorageTest
{
    public function usesDefaultAndConnectionSpecificMetadataStorages(): void
    {
        $defaultConnection = Database::create();
        $secondaryConnection = Database::create();

        try {
            $container = new ContainerBuilder();
            $bundle = new DoctrineViewsSyncBundle();
            $bundle->build($container);

            $extension = new DoctrineViewsSyncExtension();
            $container->registerExtension($extension);
            $container->loadFromExtension($extension->getAlias(), [
                'doctrine' => 'app.doctrine',
            ]);

            $container->register('app.doctrine', StaticConnectionRegistry::class)
                ->setArguments([
                    ['default' => $defaultConnection, 'secondary' => $secondaryConnection],
                    'default',
                ]);
            $container->register('app.provider', StaticViewsProvider::class)
                ->setArguments([
                    [
                        new View('default_view', 'SELECT 1 AS value'),
                    ],
                ])
                ->addTag(DoctrineViewsSyncBundle::TAG_VIEWS_PROVIDER);
            $container->register('app.metadata_storage.default', InMemoryMetadataStorage::class)
                ->addTag(DoctrineViewsSyncBundle::TAG_METADATA_STORAGE)
                ->setPublic(true);
            $container->register('app.metadata_storage.secondary', InMemoryMetadataStorage::class)
                ->addTag(DoctrineViewsSyncBundle::TAG_METADATA_STORAGE, ['connection' => 'secondary'])
                ->setPublic(true);
            $container->addCompilerPass(new AddConsoleCommandPass());

            $container->compile();

            $defaultStorage = $container->get('app.metadata_storage.default');
            $secondaryStorage = $container->get('app.metadata_storage.secondary');
            Assert::instanceOf($defaultStorage, InMemoryMetadataStorage::class);
            Assert::instanceOf($secondaryStorage, InMemoryMetadataStorage::class);

            $application = new Application();
            $application->setAutoExit(false);
            $loader = $container->get('console.command_loader');
            if (!$loader instanceof CommandLoaderInterface) {
                throw new \LogicException(\sprintf('Invalid command loader, got %s.', get_debug_type($loader)));
            }
            $application->setCommandLoader($loader);

            $exitCode = (new ApplicationTester($application))->run(['command' => 'doctrine:views:sync']);
            Assert::same($exitCode, 0);
            Assert::same($defaultStorage->getViewNames(), ['default_view']);
            Assert::same($secondaryStorage->getViewNames(), []);

            $exitCode = (new ApplicationTester($application))->run([
                'command' => 'doctrine:views:sync',
                '--conn' => 'secondary',
            ]);
            Assert::same($exitCode, 0);
            Assert::same($defaultStorage->getViewNames(), ['default_view']);
            Assert::same($secondaryStorage->getViewNames(), ['default_view']);
        } finally {
            $defaultConnection->close();
            $secondaryConnection->close();
        }
    }
}
