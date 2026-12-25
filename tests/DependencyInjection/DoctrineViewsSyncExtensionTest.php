<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSyncBundle\Tests\DependencyInjection;

use Kenny1911\DoctrineViewsSync\Console\ViewsDropCommand;
use Kenny1911\DoctrineViewsSync\Console\ViewsInfoCommand;
use Kenny1911\DoctrineViewsSync\Console\ViewsListCommand;
use Kenny1911\DoctrineViewsSync\Console\ViewsSyncCommand;
use Kenny1911\DoctrineViewsSync\Console\ViewsTreeCommand;
use Kenny1911\DoctrineViewsSync\ViewsSyncFactory;
use Kenny1911\DoctrineViewsSyncBundle\DependencyInjection\Compiler\RegisterViewsProvidersPass;
use Kenny1911\DoctrineViewsSyncBundle\DependencyInjection\DoctrineViewsSyncExtension;
use Kenny1911\DoctrineViewsSyncBundle\DoctrineViewsSyncBundle;
use Kenny1911\DoctrineViewsSyncBundle\Tests\Fixture\StaticConnectionRegistry;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\Argument\IteratorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Testo\Assert;
use Testo\Expect;
use Testo\Test;

#[Test]
final class DoctrineViewsSyncExtensionTest
{
    public function registersAllCommandsAsConsoleCommands(): void
    {
        $container = new ContainerBuilder();
        $extension = new DoctrineViewsSyncExtension();
        $extension->load([], $container);

        $commands = [
            ViewsDropCommand::class,
            ViewsSyncCommand::class,
            ViewsListCommand::class,
            ViewsInfoCommand::class,
            ViewsTreeCommand::class,
        ];

        foreach ($commands as $command) {
            Assert::true($container->hasDefinition($command));
            $tags = $container->getDefinition($command)->getTag('console.command');
            Assert::count($tags, 1);
        }

        Assert::true($container->hasAlias(ViewsSyncFactory::class));
        Assert::same((string) $container->getAlias(ViewsSyncFactory::class), DoctrineViewsSyncExtension::SERVICE_FACTORY);
    }

    public function usesDefaultConfiguration(): void
    {
        $container = new ContainerBuilder();
        $extension = new DoctrineViewsSyncExtension();
        $extension->load([], $container);

        Assert::same(
            $container->getParameter(DoctrineViewsSyncExtension::PARAM_METADATA_TABLE),
            'doctrine_views_sync_metadata',
        );

        $factoryReference = $container->getDefinition(DoctrineViewsSyncExtension::SERVICE_FACTORY)->getArgument(0);
        Assert::instanceOf($factoryReference, Reference::class);
        Assert::same((string) $factoryReference, 'doctrine');
    }

    public function usesConfiguredDoctrineServiceAndMetadataTable(): void
    {
        $container = new ContainerBuilder();
        $extension = new DoctrineViewsSyncExtension();
        $extension->load([[
            'doctrine' => 'app.doctrine',
            'metadata_table' => 'app_views_metadata',
        ]], $container);

        Assert::same(
            $container->getParameter(DoctrineViewsSyncExtension::PARAM_METADATA_TABLE),
            'app_views_metadata',
        );

        $factoryReference = $container->getDefinition(DoctrineViewsSyncExtension::SERVICE_FACTORY)->getArgument(0);
        Assert::instanceOf($factoryReference, Reference::class);
        Assert::same((string) $factoryReference, 'app.doctrine');

        $metadataLocatorReference = $container
            ->getDefinition(DoctrineViewsSyncExtension::SERVICE_METADATA_STORAGE_LOCATOR)
            ->getArgument(0);
        Assert::instanceOf($metadataLocatorReference, Reference::class);
        Assert::same((string) $metadataLocatorReference, 'app.doctrine');
    }

    public function sortsViewsProvidersByPriority(): void
    {
        $container = new ContainerBuilder();
        $extension = new DoctrineViewsSyncExtension();
        $extension->load([], $container);

        $container->register('app.provider.low', \stdClass::class)
            ->addTag(DoctrineViewsSyncBundle::TAG_VIEWS_PROVIDER, ['priority' => -10]);
        $container->register('app.provider.default', \stdClass::class)
            ->addTag(DoctrineViewsSyncBundle::TAG_VIEWS_PROVIDER);
        $container->register('app.provider.high', \stdClass::class)
            ->addTag(DoctrineViewsSyncBundle::TAG_VIEWS_PROVIDER, ['priority' => 100]);

        (new RegisterViewsProvidersPass())->process($container);

        $argument = $container
            ->getDefinition(DoctrineViewsSyncExtension::SERVICE_DEFAULT_VIEWS_PROVIDER)
            ->getArgument(0);
        Assert::instanceOf($argument, IteratorArgument::class);

        $ids = [];

        foreach ($argument->getValues() as $reference) {
            Assert::instanceOf($reference, Reference::class);
            $ids[] = (string) $reference;
        }

        Assert::same($ids, ['app.provider.high', 'app.provider.default', 'app.provider.low']);
    }

    public function rejectsEmptyDoctrineServiceId(): never
    {
        Expect::exception(InvalidConfigurationException::class);

        $extension = new DoctrineViewsSyncExtension();
        $extension->load([['doctrine' => '']], new ContainerBuilder());

        Assert::fail('Expected exception was not thrown.');
    }

    public function rejectsEmptyMetadataTable(): never
    {
        Expect::exception(InvalidConfigurationException::class);

        $extension = new DoctrineViewsSyncExtension();
        $extension->load([['metadata_table' => '']], new ContainerBuilder());

        Assert::fail('Expected exception was not thrown.');
    }

    public function rejectsDuplicateDefaultMetadataStorage(): never
    {
        Expect::exception(\InvalidArgumentException::class)
            ->withMessageContaining('Only one default metadata storage');

        $container = new ContainerBuilder();
        $bundle = new DoctrineViewsSyncBundle();
        $bundle->build($container);

        $extension = new DoctrineViewsSyncExtension();
        $container->registerExtension($extension);
        $container->loadFromExtension($extension->getAlias(), []);

        $container->register('app.doctrine', StaticConnectionRegistry::class)
            ->setArguments([[], 'default']);
        $container->register('app.storage_one', \stdClass::class)
            ->addTag(DoctrineViewsSyncBundle::TAG_METADATA_STORAGE);
        $container->register('app.storage_two', \stdClass::class)
            ->addTag(DoctrineViewsSyncBundle::TAG_METADATA_STORAGE);

        $container->compile();

        Assert::fail('Expected exception was not thrown.');
    }

    public function rejectsInvalidProviderConnectionAttribute(): never
    {
        Expect::exception(\InvalidArgumentException::class)
            ->withMessageContaining('non-empty string "connection" attribute');

        $container = new ContainerBuilder();
        $bundle = new DoctrineViewsSyncBundle();
        $bundle->build($container);

        $extension = new DoctrineViewsSyncExtension();
        $container->registerExtension($extension);
        $container->loadFromExtension($extension->getAlias(), []);

        $container->register('app.provider', \stdClass::class)
            ->addTag(DoctrineViewsSyncBundle::TAG_VIEWS_PROVIDER, ['connection' => '']);

        $container->compile();

        Assert::fail('Expected exception was not thrown.');
    }
}
