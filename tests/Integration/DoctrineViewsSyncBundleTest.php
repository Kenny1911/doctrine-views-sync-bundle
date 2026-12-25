<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSyncBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Kenny1911\DoctrineViewsSync\Metadata\TableMetadataStorage;
use Kenny1911\DoctrineViewsSync\Schema\View;
use Kenny1911\DoctrineViewsSyncBundle\DependencyInjection\DoctrineViewsSyncExtension;
use Kenny1911\DoctrineViewsSyncBundle\DoctrineViewsSyncBundle;
use Kenny1911\DoctrineViewsSyncBundle\Tests\Fixture\Database;
use Kenny1911\DoctrineViewsSyncBundle\Tests\Fixture\StaticConnectionRegistry;
use Kenny1911\DoctrineViewsSyncBundle\Tests\Fixture\StaticViewsProvider;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\CommandLoader\CommandLoaderInterface;
use Symfony\Component\Console\DependencyInjection\AddConsoleCommandPass;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Testo\Assert;
use Testo\Lifecycle\AfterTest;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

/**
 * @psalm-suppress MissingConstructor
 */
#[Test]
final class DoctrineViewsSyncBundleTest
{
    private const METADATA_TABLE = 'views_metadata';

    private ?Connection $defaultConnection = null;

    private ?Connection $secondaryConnection = null;

    #[BeforeTest]
    public function setUp(): void
    {
        $this->defaultConnection = Database::create(self::METADATA_TABLE);
        $this->secondaryConnection = Database::create(self::METADATA_TABLE);
    }

    #[AfterTest]
    public function tearDown(): void
    {
        $this->defaultConnection?->close();
        $this->secondaryConnection?->close();
    }

    public function registersAllCommands(): void
    {
        $container = $this->createContainer([], function (ContainerBuilder $container): void {
            $this->registerRegistry($container);
        });
        $application = $this->createApplication($container);

        foreach ([
            'doctrine:views:drop',
            'doctrine:views:info',
            'doctrine:views:list',
            'doctrine:views:sync',
            'doctrine:views:tree',
        ] as $name) {
            Assert::true($application->has($name));
            Assert::same($application->find($name)->getName(), $name);
        }
    }

    public function configuresDoctrineServiceThroughConfiguration(): void
    {
        $container = $this->createContainer([
            'doctrine' => 'app.doctrine',
            'metadata_table' => self::METADATA_TABLE,
        ], function (ContainerBuilder $container): void {
            $this->registerRegistry($container, 'app.doctrine');
            $this->registerDefaultProvider($container);
        });

        $tester = new ApplicationTester($this->createApplication($container));
        $exitCode = $tester->run(['command' => 'doctrine:views:sync']);

        Assert::same($exitCode, 0);
        Assert::same($this->viewNames($this->defaultConnection()), ['users_view']);
        Assert::same($this->viewNames($this->secondaryConnection()), []);
    }

    public function managesViewsOnAllConnections(): void
    {
        $container = $this->createContainer([
            'doctrine' => 'app.doctrine',
            'metadata_table' => self::METADATA_TABLE,
        ], function (ContainerBuilder $container): void {
            $this->registerRegistry($container, 'app.doctrine');
            $this->registerDefaultProvider($container);
            $this->registerSecondaryProvider($container);
        });
        $application = $this->createApplication($container);

        $tester = new ApplicationTester($application);
        $exitCode = $tester->run(['command' => 'doctrine:views:sync']);

        Assert::same($exitCode, 0);
        Assert::same($this->viewNames($this->defaultConnection()), ['users_view']);
        Assert::same($this->viewNames($this->secondaryConnection()), []);
        Assert::same($this->metadataViewNames($this->defaultConnection(), self::METADATA_TABLE), ['users_view']);
        Assert::same($this->metadataViewNames($this->secondaryConnection(), self::METADATA_TABLE), []);

        $tester = new ApplicationTester($application);
        $exitCode = $tester->run([
            'command' => 'doctrine:views:sync',
            '--conn' => 'secondary',
        ]);

        Assert::same($exitCode, 0);
        Assert::same($this->viewNames($this->defaultConnection()), ['users_view']);
        Assert::same($this->viewNames($this->secondaryConnection()), ['users_names', 'users_view']);
        Assert::same($this->metadataViewNames($this->defaultConnection(), self::METADATA_TABLE), ['users_view']);
        Assert::same(
            $this->metadataViewNames($this->secondaryConnection(), self::METADATA_TABLE),
            ['users_names', 'users_view'],
        );
        Assert::same(
            $this->secondaryConnection()->executeQuery('SELECT username FROM users_names ORDER BY username')->fetchFirstColumn(),
            ['bar', 'foo'],
        );
    }

    public function listsAndInspectsViews(): void
    {
        $container = $this->createContainer([
            'doctrine' => 'app.doctrine',
            'metadata_table' => self::METADATA_TABLE,
        ], function (ContainerBuilder $container): void {
            $this->registerRegistry($container, 'app.doctrine');
            $this->registerDefaultProvider($container);
            $this->registerSecondaryProvider($container);
        });
        $application = $this->createApplication($container);

        $tester = new ApplicationTester($application);
        $tester->run([
            'command' => 'doctrine:views:sync',
            '--conn' => 'secondary',
        ]);

        $tester = new ApplicationTester($application);
        $exitCode = $tester->run([
            'command' => 'doctrine:views:list',
            '--plain' => true,
        ]);
        Assert::same($exitCode, 0);
        Assert::string($tester->getDisplay())->contains('users_view');

        $tester = new ApplicationTester($application);
        $exitCode = $tester->run([
            'command' => 'doctrine:views:list',
            '--plain' => true,
            '--conn' => 'secondary',
        ]);
        Assert::same($exitCode, 0);
        Assert::string($tester->getDisplay())->contains('users_view')->contains('users_names');

        $tester = new ApplicationTester($application);
        $exitCode = $tester->run([
            'command' => 'doctrine:views:info',
            'view' => 'users_view',
            '--sql' => true,
            '--plain' => true,
            '--conn' => 'secondary',
        ]);
        Assert::same($exitCode, 0);
        Assert::string($tester->getDisplay())->contains('SELECT id, username FROM users');

        $tester = new ApplicationTester($application);
        $exitCode = $tester->run([
            'command' => 'doctrine:views:tree',
            '--conn' => 'secondary',
        ]);
        Assert::same($exitCode, 0);
        Assert::string($tester->getDisplay())->contains('users_names')->contains('users_view');
    }

    public function dropsViewsOnlyOnSelectedConnection(): void
    {
        $container = $this->createContainer([
            'doctrine' => 'app.doctrine',
            'metadata_table' => self::METADATA_TABLE,
        ], function (ContainerBuilder $container): void {
            $this->registerRegistry($container, 'app.doctrine');
            $this->registerDefaultProvider($container);
            $this->registerSecondaryProvider($container);
        });
        $application = $this->createApplication($container);

        (new ApplicationTester($application))->run(['command' => 'doctrine:views:sync']);
        (new ApplicationTester($application))->run([
            'command' => 'doctrine:views:sync',
            '--conn' => 'secondary',
        ]);

        $tester = new ApplicationTester($application);
        $exitCode = $tester->run([
            'command' => 'doctrine:views:drop',
            '--conn' => 'secondary',
        ]);

        Assert::same($exitCode, 0);
        Assert::same($this->viewNames($this->defaultConnection()), ['users_view']);
        Assert::same($this->viewNames($this->secondaryConnection()), []);
        Assert::same($this->metadataViewNames($this->defaultConnection(), self::METADATA_TABLE), ['users_view']);
        Assert::same($this->metadataViewNames($this->secondaryConnection(), self::METADATA_TABLE), []);
    }

    private function defaultConnection(): Connection
    {
        return $this->defaultConnection ?? throw new \LogicException('Default connection is not initialized.');
    }

    private function secondaryConnection(): Connection
    {
        return $this->secondaryConnection ?? throw new \LogicException('Secondary connection is not initialized.');
    }

    /**
     * @param array<string, mixed> $config
     * @param callable(ContainerBuilder): void $registerServices
     */
    private function createContainer(array $config, callable $registerServices): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $bundle = new DoctrineViewsSyncBundle();
        $bundle->build($container);

        $extension = new DoctrineViewsSyncExtension();
        $container->registerExtension($extension);
        $container->loadFromExtension($extension->getAlias(), $config);

        $container->addCompilerPass(new AddConsoleCommandPass());
        $registerServices($container);
        $container->compile();

        return $container;
    }

    private function createApplication(ContainerBuilder $container): Application
    {
        $loader = $container->get('console.command_loader');

        if (!$loader instanceof CommandLoaderInterface) {
            throw new \LogicException(\sprintf('Invalid command loader, got %s.', get_debug_type($loader)));
        }

        $application = new Application();
        $application->setAutoExit(false);
        $application->setCommandLoader($loader);

        return $application;
    }

    private function registerRegistry(ContainerBuilder $container, string $id = 'doctrine'): void
    {
        $container->register($id, StaticConnectionRegistry::class)
            ->setArguments([
                [
                    'default' => $this->defaultConnection(),
                    'secondary' => $this->secondaryConnection(),
                ],
                'default',
            ]);
    }

    private function registerDefaultProvider(ContainerBuilder $container): void
    {
        $container->register('app.provider.default', StaticViewsProvider::class)
            ->setArguments([
                [
                    new View('users_view', 'SELECT id, username FROM users'),
                ],
            ])
            ->addTag(DoctrineViewsSyncBundle::TAG_VIEWS_PROVIDER);
    }

    private function registerSecondaryProvider(ContainerBuilder $container): void
    {
        $container->register('app.provider.secondary', StaticViewsProvider::class)
            ->setArguments([
                [
                    new View('users_names', 'SELECT username FROM users_view', ['users_view']),
                ],
            ])
            ->addTag(DoctrineViewsSyncBundle::TAG_VIEWS_PROVIDER, ['connection' => 'secondary']);
    }

    /**
     * @return list<string>
     */
    private function viewNames(Connection $connection): array
    {
        $names = $connection
            ->executeQuery("SELECT name FROM sqlite_master WHERE type = 'view' ORDER BY name")
            ->fetchFirstColumn();

        $result = [];

        foreach ($names as $name) {
            if (!\is_string($name)) {
                throw new \LogicException(\sprintf('Invalid view name, got %s.', get_debug_type($name)));
            }

            $result[] = $name;
        }

        return $result;
    }

    /**
     * @return list<string>
     */
    private function metadataViewNames(Connection $connection, string $table): array
    {
        $names = array_map(
            static fn(View $view): string => $view->getName(),
            (new TableMetadataStorage($connection, $table))->loadViews(),
        );
        sort($names);

        return $names;
    }
}
