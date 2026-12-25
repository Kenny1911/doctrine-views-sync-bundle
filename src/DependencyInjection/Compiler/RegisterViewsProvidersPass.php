<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSyncBundle\DependencyInjection\Compiler;

use Kenny1911\DoctrineViewsSync\ViewsProvider\ChainViewsProvider;
use Kenny1911\DoctrineViewsSyncBundle\DependencyInjection\DoctrineViewsSyncExtension;
use Kenny1911\DoctrineViewsSyncBundle\DoctrineViewsSyncBundle;
use Symfony\Component\DependencyInjection\Argument\IteratorArgument;
use Symfony\Component\DependencyInjection\Argument\ServiceLocatorArgument;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * @internal
 */
final class RegisterViewsProvidersPass implements CompilerPassInterface
{
    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        if (
            !$container->hasDefinition(DoctrineViewsSyncExtension::SERVICE_DEFAULT_VIEWS_PROVIDER)
            || !$container->hasDefinition(DoctrineViewsSyncExtension::SERVICE_VIEWS_PROVIDER_LOCATOR)
        ) {
            return;
        }

        $defaultEntries = [];
        /** @var array<string, list<array{id: string, priority: int, order: int}>> $connectionEntries */
        $connectionEntries = [];
        $order = 0;

        foreach ($container->findTaggedServiceIds(DoctrineViewsSyncBundle::TAG_VIEWS_PROVIDER) as $id => $tags) {
            foreach ($tags as $tag) {
                if (!\is_array($tag)) {
                    throw new \InvalidArgumentException(\sprintf(
                        'The tag "%s" on service "%s" must contain an array of attributes.',
                        DoctrineViewsSyncBundle::TAG_VIEWS_PROVIDER,
                        $id,
                    ));
                }

                $entry = [
                    'id' => $id,
                    'priority' => self::getPriority($tag, $id),
                    'order' => $order++,
                ];
                $connection = self::getConnection($tag, $id);

                if (null === $connection) {
                    $defaultEntries[] = $entry;
                } else {
                    $connectionEntries[$connection][] = $entry;
                }
            }
        }

        $defaultDefinition = $container->getDefinition(DoctrineViewsSyncExtension::SERVICE_DEFAULT_VIEWS_PROVIDER);
        $defaultDefinition->replaceArgument(0, new IteratorArgument(self::references($defaultEntries)));

        $locatorMap = [];

        foreach ($connectionEntries as $connection => $entries) {
            $serviceId = 'doctrine.views_sync.views_provider.connection.' . hash('sha256', $connection);

            $container->setDefinition(
                $serviceId,
                new Definition(ChainViewsProvider::class, [
                    new IteratorArgument(self::references([...$defaultEntries, ...$entries])),
                ]),
            );

            $locatorMap[$connection] = new Reference($serviceId);
        }

        $locatorDefinition = $container->getDefinition(DoctrineViewsSyncExtension::SERVICE_VIEWS_PROVIDER_LOCATOR);
        $locatorDefinition->replaceArgument(0, new ServiceLocatorArgument($locatorMap));
    }

    /**
     * @param array<mixed> $tag
     */
    private static function getConnection(array $tag, string $serviceId): ?string
    {
        if (!\array_key_exists('connection', $tag)) {
            return null;
        }

        $connection = $tag['connection'];

        if (!\is_string($connection) || '' === $connection) {
            throw new \InvalidArgumentException(\sprintf(
                'The tag "%s" on service "%s" must define a non-empty string "connection" attribute.',
                DoctrineViewsSyncBundle::TAG_VIEWS_PROVIDER,
                $serviceId,
            ));
        }

        return $connection;
    }

    /**
     * @param array<mixed> $tag
     */
    private static function getPriority(array $tag, string $serviceId): int
    {
        if (!\array_key_exists('priority', $tag)) {
            return 0;
        }

        $priority = $tag['priority'];

        if (!\is_int($priority) && !(\is_string($priority) && is_numeric($priority))) {
            throw new \InvalidArgumentException(\sprintf(
                'The tag "%s" on service "%s" must define an integer "priority" attribute.',
                DoctrineViewsSyncBundle::TAG_VIEWS_PROVIDER,
                $serviceId,
            ));
        }

        return (int) $priority;
    }

    /**
     * @param list<array{id: string, priority: int, order: int}> $entries
     *
     * @return list<Reference>
     */
    private static function references(array $entries): array
    {
        usort(
            $entries,
            static function (array $a, array $b): int {
                $priorityComparison = $b['priority'] <=> $a['priority'];

                return 0 !== $priorityComparison ? $priorityComparison : $a['order'] <=> $b['order'];
            },
        );

        return array_map(static fn(array $entry): Reference => new Reference($entry['id']), $entries);
    }
}
