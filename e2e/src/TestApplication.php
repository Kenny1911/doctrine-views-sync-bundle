<?php

declare(strict_types=1);

namespace E2E;

use App\Kernel;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\ManagerRegistry;
use E2E\Entity\User;
use Kenny1911\DoctrineViewsSync\Metadata\TableMetadataStorage;
use Kenny1911\DoctrineViewsSync\Schema\View;
use Symfony\Bundle\FrameworkBundle\Console\Application;

final class TestApplication
{
    public const DEFAULT_CONNECTION = 'default';
    public const SECONDARY_CONNECTION = 'secondary';
    public const METADATA_TABLE = 'e2e_views_metadata';

    private function __construct(
        private readonly Kernel $kernel,
        public readonly Application $application,
        public readonly ManagerRegistry $registry,
    ) {}

    public static function start(): self
    {
        $kernel = new Kernel('test', true);
        $kernel->boot();

        $registry = $kernel->getContainer()->get('test.service_container')->get('doctrine');
        if (!$registry instanceof ManagerRegistry) {
            throw new \LogicException(\sprintf('Expected %s, got %s.', ManagerRegistry::class, get_debug_type($registry)));
        }

        self::initializeDatabase($registry);

        $application = new Application($kernel);
        $application->setAutoExit(false);

        return new self($kernel, $application, $registry);
    }

    public function close(): void
    {
        $this->kernel->shutdown();
    }

    public function connection(string $name): Connection
    {
        $connection = $this->registry->getConnection($name);
        if (!$connection instanceof Connection) {
            throw new \LogicException(\sprintf('Expected %s, got %s.', Connection::class, get_debug_type($connection)));
        }

        return $connection;
    }

    /**
     * @return list<string>
     */
    public function viewNames(string $connectionName): array
    {
        $names = $this->connection($connectionName)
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
    public function metadataViewNames(string $connectionName): array
    {
        $names = array_map(
            static fn(View $view): string => $view->getName(),
            (new TableMetadataStorage($this->connection($connectionName), self::METADATA_TABLE))->loadViews(),
        );
        sort($names);

        return $names;
    }

    private static function initializeDatabase(ManagerRegistry $registry): void
    {
        foreach ([self::DEFAULT_CONNECTION, self::SECONDARY_CONNECTION] as $name) {
            $entityManager = $registry->getManager($name);
            if (!$entityManager instanceof EntityManagerInterface) {
                throw new \LogicException(\sprintf('Expected %s, got %s.', EntityManagerInterface::class, get_debug_type($entityManager)));
            }

            (new SchemaTool($entityManager))->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

            $entityManager->persist(new User('foo'));
            $entityManager->persist(new User('bar'));
            $entityManager->flush();

            $entityManager->getConnection()->executeStatement(\sprintf(
                'CREATE TABLE %s (view_name VARCHAR(255) NOT NULL PRIMARY KEY, data TEXT NOT NULL)',
                self::METADATA_TABLE,
            ));
        }
    }
}
