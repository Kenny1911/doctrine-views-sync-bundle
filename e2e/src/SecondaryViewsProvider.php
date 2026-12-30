<?php

declare(strict_types=1);

namespace E2E;

use Doctrine\ORM\EntityManagerInterface;
use E2E\Entity\User;
use Kenny1911\DoctrineViewsSync\Schema\View;
use Kenny1911\DoctrineViewsSync\ViewsProvider;
use Kenny1911\DoctrineViewsSyncBundle\Attribute\ViewsProviderConnection;

final class SecondaryViewsProvider implements ViewsProvider
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    #[ViewsProviderConnection('secondary')]
    #[\Override]
    public function getViews(): iterable
    {
        $metadata = $this->entityManager->getClassMetadata(User::class);

        yield new View(
            name: 'secondary_users',
            sql: \sprintf(
                'SELECT %s FROM %s',
                $metadata->getColumnName('username'),
                $metadata->getTableName(),
            ),
        );
    }
}
