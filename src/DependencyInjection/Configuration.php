<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSyncBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * @internal
 *
 * @psalm-type Config = array{
 *     doctrine: non-empty-string,
 *     metadata_table: array<non-empty-string, non-empty-string>
 * }
 */
final class Configuration implements ConfigurationInterface
{
    public const DEFAULT_METADATA_TABLE = 'doctrine_views_sync_metadata';

    #[\Override]
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('doctrine_views_sync');
        $root = $treeBuilder->getRootNode();
        /** @var ArrayNodeDefinition<TreeBuilder<'array'>> $root */
        $children = $root->children();

        $children->scalarNode('doctrine')
            ->info('Service ID of Doctrine connection registry or manager registry.')
            ->defaultValue('doctrine')
            ->cannotBeEmpty();

        $children->arrayNode('metadata_table')
            ->info('Name of the table used by the default metadata storage or a map of connection names to table names.')
            ->defaultValue(['%doctrine.default_connection%' => self::DEFAULT_METADATA_TABLE])
            ->beforeNormalization()
                ->ifString()
                ->then(static fn(string $value) => ['%doctrine.default_connection%' => $value])
            ->end()
            ->useAttributeAsKey('connection')
            ->scalarPrototype()
                ->cannotBeEmpty()
            ->end()
            ->validate()
                ->ifFalse(static function (array $v): bool {
                    foreach (array_keys($v) as $key) {
                        if (!\is_string($key) || '' === $key) {
                            return false;
                        }
                    }

                    return true;
                })
                ->thenInvalid('Only non-empty-string keys are allowed.')
            ->end()
            ->validate()
                ->ifFalse(static function (array $v): bool {
                    $uniq = [];

                    foreach ($v as $t) {
                        if (in_array($t, $uniq, true)) {
                            return false;
                        }

                        $uniq[] = $t;
                    }

                    return true;
                })
                ->thenInvalid('Metadata tables must have uniq names.')
            ->end()
        ;

        return $treeBuilder;
    }
}
