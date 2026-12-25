<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSyncBundle\Locator;

use Kenny1911\DoctrineViewsSync\ViewsProvider;
use Psr\Container\ContainerInterface;

/**
 * @internal
 */
final class ViewsProviderLocator implements ContainerInterface
{
    public function __construct(
        private readonly ContainerInterface $connectionProviders,
        private readonly ViewsProvider $defaultProvider,
    ) {}

    #[\Override]
    public function get(string $id): ViewsProvider
    {
        if (!$this->connectionProviders->has($id)) {
            return $this->defaultProvider;
        }

        $provider = $this->connectionProviders->get($id);

        if (!$provider instanceof ViewsProvider) {
            throw new \LogicException(\sprintf('Invalid views provider. Expected %s, got %s.', ViewsProvider::class, get_debug_type($provider)));
        }

        return $provider;
    }

    #[\Override]
    public function has(string $id): bool
    {
        return true;
    }
}
