<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSyncBundle\Tests\Fixture;

use Kenny1911\DoctrineViewsSync\Metadata\MetadataStorage;
use Kenny1911\DoctrineViewsSync\Schema\View;

final class InMemoryMetadataStorage implements MetadataStorage
{
    /** @var list<View> */
    private array $views = [];

    #[\Override]
    public function loadViews(): array
    {
        return $this->views;
    }

    #[\Override]
    public function saveViews(array $views): void
    {
        $this->views = $views;
    }

    /**
     * @return list<string>
     */
    public function getViewNames(): array
    {
        return array_map(static fn(View $view): string => $view->getName(), $this->views);
    }
}
