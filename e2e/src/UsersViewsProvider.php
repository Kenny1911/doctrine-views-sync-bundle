<?php

declare(strict_types=1);

namespace E2E;

use Doctrine\ORM\EntityManagerInterface;
use E2E\Entity\User;
use Kenny1911\DoctrineViewsSync\Schema\View;
use Kenny1911\DoctrineViewsSync\ViewsProvider;

final class UsersViewsProvider implements ViewsProvider
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    #[\Override]
    public function getViews(): iterable
    {
        $metadata = $this->entityManager->getClassMetadata(User::class);
        $table = $metadata->getTableName();
        $idColumn = $metadata->getColumnName('id');
        $usernameColumn = $metadata->getColumnName('username');

        yield new View(
            name: 'users_view',
            sql: \sprintf('SELECT %s, %s FROM %s', $idColumn, $usernameColumn, $table),
        );

        yield new View(
            name: 'users_names',
            sql: \sprintf('SELECT %s FROM users_view', $usernameColumn),
            dependencies: ['users_view'],
        );
    }
}
