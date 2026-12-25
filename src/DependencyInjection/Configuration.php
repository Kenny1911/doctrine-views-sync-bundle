<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSyncBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * @internal
 */
final class Configuration implements ConfigurationInterface
{
    #[\Override]
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('doctrine_views_sync');
        $root = $treeBuilder->getRootNode();

        $root
            ->children()
                ->scalarNode('doctrine')
                    ->info('Service ID of Doctrine connection registry or manager registry.')
                    ->defaultValue('doctrine')
                    ->cannotBeEmpty()
                ->end()
                ->scalarNode('metadata_table')
                    ->info('Name of the table used by the default metadata storage.')
                    ->defaultValue('doctrine_views_sync_metadata')
                    ->cannotBeEmpty()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
