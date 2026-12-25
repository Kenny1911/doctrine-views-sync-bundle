# Doctrine Views Sync Bundle

\[ [English](./README.md) | Русский \]

Symfony-бандл для [kenny1911/doctrine-views-sync](https://github.com/Kenny1911/doctrine-views-sync).

Бандл регистрирует все консольные команды пакета `kenny1911/doctrine-views-sync` и создаёт
`ViewsSyncFactory` для каждого соединения, доступного через Doctrine connection registry.

Бандл не зависит от `doctrine/doctrine-bundle`. Ему нужен только сервис, реализующий
`Doctrine\Persistence\ConnectionRegistry` (`Doctrine\Persistence\ManagerRegistry` также реализует его).

## Установка

```bash
composer require kenny1911/doctrine-views-sync-bundle
```

Зарегистрируйте бандл в `config/bundles.php`:

```php
return [
    // ...
    Kenny1911\DoctrineViewsSyncBundle\DoctrineViewsSyncBundle::class => ['all' => true],
];
```

## Конфигурация

```yaml
doctrine_views_sync:
    # ID сервиса Doctrine connection registry или manager registry.
    doctrine: doctrine

    # Таблица, используемая стандартным хранилищем метаданных.
    metadata_table: doctrine_views_sync_metadata
```

Значение `doctrine` по умолчанию работает с `doctrine/doctrine-bundle`. Если используется собственный
registry, явно укажите ID его сервиса:

```yaml
doctrine_views_sync:
    doctrine: app.doctrine_registry
```

## Команды

Все команды принимают опцию `--conn` для выбора соединения. Если опция не указана, используется
соединение по умолчанию из registry.

```bash
php bin/console doctrine:views:list
php bin/console doctrine:views:list --plain --conn=secondary

php bin/console doctrine:views:info users_credentials --sql --plain
php bin/console doctrine:views:tree
php bin/console doctrine:views:drop
php bin/console doctrine:views:sync --conn=secondary
```

## Провайдеры представлений

Сервисы, реализующие `Kenny1911\DoctrineViewsSync\ViewsProvider`, собираются по тегу
`doctrine.views_provider`:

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

По умолчанию отмеченный тегом провайдер используется для всех соединений. Чтобы ограничить его
конкретным соединением, укажите атрибут `connection`. Необязательный атрибут `priority` задаёт
порядок провайдеров:

```yaml
services:
    App\Views\UsersViewsProvider:
        tags:
            - { name: doctrine.views_provider, connection: secondary, priority: 100 }
```

## Хранилище метаданных

По умолчанию метаданные представлений хранятся в `TableMetadataStorage` в таблице
`metadata_table`, настроенной для каждого соединения. Используйте
`TableMetadataStorage::configureSchema()`, чтобы добавить таблицу в схему базы данных.

Собственную реализацию `MetadataStorage` можно зарегистрировать с тегом
`doctrine.views_sync.metadata_storage`. Без атрибута `connection` она используется как хранилище по
умолчанию для всех соединений; с атрибутом `connection` — переопределяет хранилище только для
указанного соединения.

```yaml
services:
    App\Views\CustomMetadataStorage:
        tags:
            - { name: doctrine.views_sync.metadata_storage, connection: secondary }
```
