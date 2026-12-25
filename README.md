# Doctrine Views Sync Bundle

\[ English | [Русский](./README-RU.md) \]

Symfony bundle for [kenny1911/doctrine-views-sync](https://github.com/Kenny1911/doctrine-views-sync).

The bundle registers all console commands provided by `kenny1911/doctrine-views-sync` and builds a
`ViewsSyncFactory` for every connection available through a Doctrine connection registry.

The bundle does not depend on `doctrine/doctrine-bundle`. It only requires a service implementing
`Doctrine\Persistence\ConnectionRegistry` (`Doctrine\Persistence\ManagerRegistry` also implements it).

## Installation

```bash
composer require kenny1911/doctrine-views-sync-bundle
```

Register the bundle in `config/bundles.php`:

```php
return [
    // ...
    Kenny1911\DoctrineViewsSyncBundle\DoctrineViewsSyncBundle::class => ['all' => true],
];
```

## Configuration

```yaml
doctrine_views_sync:
    # Service ID of a Doctrine connection registry or manager registry.
    doctrine: doctrine

    # Table used by the default metadata storage.
    metadata_table: doctrine_views_sync_metadata
```

The default `doctrine` value works with `doctrine/doctrine-bundle`. When using a custom registry,
specify its service ID explicitly:

```yaml
doctrine_views_sync:
    doctrine: app.doctrine_registry
```

## Commands

All commands accept the `--conn` option to select a connection. When omitted, the default connection
from the registry is used.

```bash
php bin/console doctrine:views:list
php bin/console doctrine:views:list --plain --conn=secondary

php bin/console doctrine:views:info users_credentials --sql --plain
php bin/console doctrine:views:tree
php bin/console doctrine:views:drop
php bin/console doctrine:views:sync --conn=secondary
```

## Views providers

Services implementing `Kenny1911\DoctrineViewsSync\ViewsProvider` are collected from the
`doctrine.views_provider` tag:

```php
use Kenny1911\DoctrineViewsSync\Schema\View;
use Kenny1911\DoctrineViewsSync\ViewsProvider;

final readonly class UsersViewsProvider implements ViewsProvider
{
    public function getViews(): iterable
    {
        yield new View(
            name: 'users_credentials',
            sql: 'SELECT id, username, password FROM users',
        );
    }
}
```

```yaml
services:
    App\Views\UsersViewsProvider:
        tags:
            - doctrine.views_provider
```

By default a tagged provider is used for all connections. To restrict it to a specific connection,
set the `connection` attribute. The optional `priority` attribute controls provider order:

```yaml
services:
    App\Views\UsersViewsProvider:
        tags:
            - { name: doctrine.views_provider, connection: secondary, priority: 100 }
```

## Metadata storage

By default, views metadata is stored in `TableMetadataStorage` using the configured
`metadata_table` for each connection. Use `TableMetadataStorage::configureSchema()` to add the table
to your database schema.

A custom `MetadataStorage` implementation can be registered with the
`doctrine.views_sync.metadata_storage` tag. Without the `connection` attribute it is used as the
default storage for all connections; with the `connection` attribute it overrides the storage for
that connection only.

```yaml
services:
    App\Views\CustomMetadataStorage:
        tags:
            - { name: doctrine.views_sync.metadata_storage, connection: secondary }
```
