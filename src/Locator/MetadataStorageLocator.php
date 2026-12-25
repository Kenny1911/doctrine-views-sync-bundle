<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSyncBundle\Locator;

use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ConnectionRegistry;
use Kenny1911\DoctrineViewsSync\Metadata\MetadataStorage;
use Kenny1911\DoctrineViewsSync\Metadata\TableMetadataStorage;
use Psr\Container\ContainerInterface;

/**
 * @internal
 */
final class MetadataStorageLocator implements ContainerInterface
{
    /** @var array<string, MetadataStorage> */
    private array $storages = [];

    public function __construct(
        private readonly ConnectionRegistry $connectionRegistry,
        private readonly ContainerInterface $connectionStorages,
        private readonly ?MetadataStorage $defaultStorage,
        private readonly string $table,
    ) {}

    #[\Override]
    public function get(string $id): MetadataStorage
    {
        if (isset($this->storages[$id])) {
            return $this->storages[$id];
        }

        if ($this->connectionStorages->has($id)) {
            $storage = $this->connectionStorages->get($id);
        } elseif (null !== $this->defaultStorage) {
            $storage = $this->defaultStorage;
        } else {
            $connection = $this->connectionRegistry->getConnection($id);

            if (!$connection instanceof Connection) {
                throw new \LogicException(\sprintf('Invalid connection instance. Expected %s, got %s.', Connection::class, get_debug_type($connection)));
            }

            $storage = new TableMetadataStorage($connection, $this->table);
        }

        if (!$storage instanceof MetadataStorage) {
            throw new \LogicException(\sprintf('Invalid metadata storage. Expected %s, got %s.', MetadataStorage::class, get_debug_type($storage)));
        }

        return $this->storages[$id] = $storage;
    }

    #[\Override]
    public function has(string $id): bool
    {
        return true;
    }
}
