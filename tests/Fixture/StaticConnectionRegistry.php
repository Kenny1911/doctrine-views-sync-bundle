<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSyncBundle\Tests\Fixture;

use Doctrine\Persistence\ConnectionRegistry;

final class StaticConnectionRegistry implements ConnectionRegistry
{
    /**
     * @param array<string, object> $connections
     */
    public function __construct(
        private readonly array $connections,
        private readonly string $defaultConnectionName = 'default',
    ) {}

    #[\Override]
    public function getDefaultConnectionName(): string
    {
        return $this->defaultConnectionName;
    }

    #[\Override]
    public function getConnection(?string $name = null): object
    {
        $name ??= $this->defaultConnectionName;

        if (!isset($this->connections[$name])) {
            throw new \InvalidArgumentException(\sprintf('Doctrine Connection named "%s" does not exist.', $name));
        }

        return $this->connections[$name];
    }

    #[\Override]
    public function getConnections(): array
    {
        return $this->connections;
    }

    #[\Override]
    public function getConnectionNames(): array
    {
        return array_combine(array_keys($this->connections), array_keys($this->connections));
    }
}
