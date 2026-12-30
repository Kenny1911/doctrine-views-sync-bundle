<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSyncBundle\DependencyInjection;

use Kenny1911\DoctrineViewsSync\Console\ViewsDropCommand;
use Kenny1911\DoctrineViewsSync\Console\ViewsInfoCommand;
use Kenny1911\DoctrineViewsSync\Console\ViewsListCommand;
use Kenny1911\DoctrineViewsSync\Console\ViewsSyncCommand;
use Kenny1911\DoctrineViewsSync\Console\ViewsTreeCommand;
use Kenny1911\DoctrineViewsSync\Metadata\TableMetadataStorage;
use Kenny1911\DoctrineViewsSync\ViewsProvider;
use Kenny1911\DoctrineViewsSync\ViewsProvider\ChainViewsProvider;
use Kenny1911\DoctrineViewsSync\ViewsSyncFactory;
use Kenny1911\DoctrineViewsSyncBundle\Attribute\ViewsProviderConnection;
use Kenny1911\DoctrineViewsSyncBundle\Locator\MetadataStorageLocator;
use Kenny1911\DoctrineViewsSyncBundle\Locator\ViewsProviderLocator;
use Symfony\Component\DependencyInjection\Argument\IteratorArgument;
use Symfony\Component\DependencyInjection\Argument\ServiceLocatorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Reference;

/**
 * @internal
 */
final class DoctrineViewsSyncExtension extends Extension
{
    public const SERVICE_FACTORY = 'doctrine.views_sync.factory';
    public const SERVICE_VIEWS_PROVIDER_PREFIX = 'doctrine.views_sync.views_provider.';
    public const SERVICE_VIEWS_PROVIDER_TAG = 'doctrine.views_sync.views_provider';
    public const SERVICE_VIEWS_PROVIDER_LOCATOR = 'doctrine.views_sync.views_provider_locator';
    public const SERVICE_METADATA_STORAGE_TAG = 'doctrine.views_sync.metadata_storage';
    public const SERVICE_METADATA_STORAGE_PREFIX = 'doctrine.views_sync.metadata_storage.';
    public const SERVICE_METADATA_STORAGE_LOCATOR = 'doctrine.views_sync.metadata_storage_locator';
    public const SERVICE_DEFAULT_VIEWS_PROVIDER = 'doctrine.views_sync.default_views_provider';

    public const PARAM_METADATA_TABLE = 'doctrine.views_sync.metadata_table';

    /**
     * @return list<class-string>
     */
    private const COMMANDS = [
        ViewsDropCommand::class,
        ViewsSyncCommand::class,
        ViewsListCommand::class,
        ViewsInfoCommand::class,
        ViewsTreeCommand::class,
    ];

    #[\Override]
    public function getAlias(): string
    {
        return 'doctrine_views_sync';
    }

    #[\Override]
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        /** @var array{doctrine: string, metadata_table: string} $config */
        $config = $this->processConfiguration($configuration, $configs);

        $container->setParameter(self::PARAM_METADATA_TABLE, $config['metadata_table']);

        $this->registerMetadataStorageServices($container);
        $this->registerViewsProviders($container);

        $container->setDefinition(
            self::SERVICE_DEFAULT_VIEWS_PROVIDER,
            new Definition(ChainViewsProvider::class, [
                new IteratorArgument([]),
            ]),
        );

        $container->setDefinition(
            self::SERVICE_VIEWS_PROVIDER_LOCATOR,
            new Definition(ViewsProviderLocator::class, [
                new ServiceLocatorArgument([]),
                new Reference(self::SERVICE_DEFAULT_VIEWS_PROVIDER),
            ]),
        );

        $container->setDefinition(
            self::SERVICE_METADATA_STORAGE_LOCATOR,
            new Definition(MetadataStorageLocator::class, [
                new Reference($config['doctrine']),
                new ServiceLocatorArgument([]),
                null,
                '%' . self::PARAM_METADATA_TABLE . '%',
            ]),
        );

        $container->setDefinition(
            self::SERVICE_FACTORY,
            new Definition(ViewsSyncFactory::class, [
                new Reference($config['doctrine']),
                new Reference(self::SERVICE_VIEWS_PROVIDER_LOCATOR),
                new Reference(self::SERVICE_METADATA_STORAGE_LOCATOR),
            ]),
        );
        $container->setAlias(ViewsSyncFactory::class, self::SERVICE_FACTORY);

        foreach (self::COMMANDS as $command) {
            $container->setDefinition(
                $command,
                new Definition($command, [
                    new Reference(self::SERVICE_FACTORY),
                ]),
            );
            $container->getDefinition($command)->addTag('console.command');
        }
    }

    private function registerMetadataStorageServices(ContainerBuilder $container): void
    {
        $connections = $container->getParameter('doctrine.connections');
        $tables = $container->getParameter(self::PARAM_METADATA_TABLE);

        foreach ($tables as $connectionName => $tableName) {
            $connectionName = $container->getParameterBag()->resolveValue($connectionName);

            if (!isset($connections[$connectionName])) {
                throw new \LogicException("Can not set doctrine views sync metadata table for connection '${connectionName}'.");
            }

            $container->register(self::SERVICE_METADATA_STORAGE_PREFIX.$connectionName, TableMetadataStorage::class)
                ->setArguments([
                    new Reference($connections[$connectionName]),
                    $tableName,
                ])
                ->addTag(self::SERVICE_METADATA_STORAGE_TAG, ['connection' => $connectionName]);
        }
    }

    private function registerViewsProviders(ContainerBuilder $container): void
    {
        /** @var array<non-empty-string, list<non-empty-string>> $viewsProvidersByConnection */
        $viewsProvidersByConnection = [];

        foreach ($container->findTaggedServiceIds('_'.self::SERVICE_VIEWS_PROVIDER_TAG) as $serviceId => $_) {
            var_dump($serviceId);
            /*$service = $container->findDefinition($serviceId);
            $serviceClass = $service->getClass();

            if (null === $serviceClass || !class_exists($serviceClass)) {
                continue;
            }

            if (!is_subclass_of($serviceClass, ViewsProvider::class, true)) {
                continue;
            }

            $refMethod = new \ReflectionMethod($serviceClass, 'getViews');
            $refAttributes = $refMethod->getAttributes(ViewsProviderConnection::class);

            if (!isset($refAttributes[0])) {
                $connectionName = (string) $container->getParameter('doctrine.default_connection');
            } else {
                $connectionName = $refAttributes[0]->newInstance()->name;
            }

            $viewsProvidersByConnection[$connectionName][] = $serviceId;*/
//
//            //$service->addTag(self::SERVICE_VIEWS_PROVIDER_TAG, ['connection' => $connectionName]);
//            $service->addTag(self::SERVICE_VIEWS_PROVIDER_TAG.'.'.$connectionName);
        }

//        foreach ($viewsProvidersByConnection as $connectionName => $serviceIds) {
//            $container->register(self::SERVICE_VIEWS_PROVIDER_PREFIX.$connectionName, ChainViewsProvider::class)
//                ->setArguments([
//                    new IteratorArgument(array_map(static fn(string $serviceId) => new Reference($serviceId), $serviceIds))
//                ])
//                ->addTag(self::SERVICE_VIEWS_PROVIDER_TAG, ['connection' => $connectionName])
//            ;
//        }
    }
}
