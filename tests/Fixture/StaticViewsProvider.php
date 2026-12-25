<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSyncBundle\Tests\Fixture;

use Kenny1911\DoctrineViewsSync\ViewsProvider;

final class StaticViewsProvider implements ViewsProvider
{
    /**
     * @param iterable<\Kenny1911\DoctrineViewsSync\Schema\View|\Doctrine\DBAL\Schema\View> $views
     */
    public function __construct(
        private readonly iterable $views,
    ) {}

    #[\Override]
    public function getViews(): iterable
    {
        return $this->views;
    }
}
