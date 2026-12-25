<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSyncBundle\DependencyInjection\Compiler;

use Kenny1911\DoctrineViewsSyncBundle\DependencyInjection\DoctrineViewsSyncExtension;
use Kenny1911\DoctrineViewsSyncBundle\DoctrineViewsSyncBundle;
use Symfony\Component\DependencyInjection\Argument\ServiceLocatorArgument;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * @internal
 */
final class RegisterMetadataStoragesPass implements CompilerPassInterface
{
    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(DoctrineViewsSyncExtension::SERVICE_METADATA_STORAGE_LOCATOR)) {
            return;
        }

        /** @var array<string, string> $defaultStorages */
        $defaultStorages = [];
        /** @var array<string, array<string, string>> $connectionStorages */
        $connectionStorages = [];

        foreach ($container->findTaggedServiceIds(DoctrineViewsSyncBundle::TAG_METADATA_STORAGE) as $id => $tags) {
            foreach ($tags as $tag) {
                if (!\is_array($tag)) {
                    throw new \InvalidArgumentException(\sprintf(
                        'The tag "%s" on service "%s" must contain an array of attributes.',
                        DoctrineViewsSyncBundle::TAG_METADATA_STORAGE,
                        $id,
                    ));
                }

                $connection = self::getConnection($tag, $id);

                if (null === $connection) {
                    $defaultStorages[$id] = $id;
                } else {
                    $connectionStorages[$connection][$id] = $id;
                }
            }
        }

        if (\count($defaultStorages) > 1) {
            throw new \InvalidArgumentException(\sprintf(
                'Only one default metadata storage can be tagged with "%s", got: "%s".',
                DoctrineViewsSyncBundle::TAG_METADATA_STORAGE,
                implode('", "', $defaultStorages),
            ));
        }

        $locatorMap = [];

        foreach ($connectionStorages as $connection => $storages) {
            if (\count($storages) > 1) {
                throw new \InvalidArgumentException(\sprintf(
                    'Only one metadata storage can be tagged with "%s" for connection "%s", got: "%s".',
                    DoctrineViewsSyncBundle::TAG_METADATA_STORAGE,
                    $connection,
                    implode('", "', $storages),
                ));
            }

            $storageId = array_key_first($storages);

            if (null === $storageId) {
                continue;
            }

            $locatorMap[$connection] = new Reference($storageId);
        }

        $defaultStorage = null;

        if ([] !== $defaultStorages) {
            $defaultStorage = new Reference(array_key_first($defaultStorages));
        }

        $definition = $container->getDefinition(DoctrineViewsSyncExtension::SERVICE_METADATA_STORAGE_LOCATOR);
        $definition->replaceArgument(1, new ServiceLocatorArgument($locatorMap));
        $definition->replaceArgument(2, $defaultStorage);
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
                DoctrineViewsSyncBundle::TAG_METADATA_STORAGE,
                $serviceId,
            ));
        }

        return $connection;
    }
}
