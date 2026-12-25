# AGENTS.md

## Project

`kenny1911/doctrine-views-sync-bundle` is a Symfony bundle (`"type": "symfony-bundle"`) that wires
[`kenny1911/doctrine-views-sync`](https://github.com/Kenny1911/doctrine-views-sync) into Symfony DI
and registers all its console commands.

- PHP `8.1`–`8.6`; Symfony `^6.4 || ^7.4 || ^8.0`.
- No dependency on `doctrine/doctrine-bundle`. The bundle only needs a service implementing
  `Doctrine\Persistence\ConnectionRegistry` (`ManagerRegistry` also implements it).
- Public API: `DoctrineViewsSyncBundle` is marked `@api`; do not break BC.

## Architecture

- Bundle: `src/DoctrineViewsSyncBundle.php` extends `Symfony\Component\HttpKernel\Bundle\Bundle`.
  `build()` registers the compiler passes from `src/DependencyInjection/Compiler/`.
- DI: `src/DependencyInjection/Configuration.php` + `DoctrineViewsSyncExtension.php`.
- Extension alias = config root key = `doctrine_views_sync`.
- Config:
  - `doctrine` — service ID of the connection/manager registry, default `doctrine`;
  - `metadata_table` — default metadata storage table, default `doctrine_views_sync_metadata`.
- Service IDs (constants on `DoctrineViewsSyncExtension`):
  - `doctrine.views_sync.factory` (aliased to `ViewsSyncFactory::class`);
  - `doctrine.views_sync.views_provider_locator`;
  - `doctrine.views_sync.metadata_storage_locator`;
  - `doctrine.views_sync.default_views_provider`.
- Tags (constants on `DoctrineViewsSyncBundle`):
  - `doctrine.views_provider` — `ViewsProvider` services; optional `connection` attribute
    (otherwise applies to all connections), optional integer `priority`;
  - `doctrine.views_sync.metadata_storage` — custom `MetadataStorage`; optional `connection`
    attribute (otherwise default for all connections). Duplicate default or duplicate
    connection-specific storages are rejected at compile time.
- Commands registered with the `console.command` tag and constructor argument
  `ViewsSyncFactory`: `ViewsDropCommand`, `ViewsSyncCommand`, `ViewsListCommand`,
  `ViewsInfoCommand`, `ViewsTreeCommand`.
- `ViewsProviderLocator` returns a per-connection `ChainViewsProvider` (wildcard + connection
  providers, sorted by priority) or the default chain.
- `MetadataStorageLocator` resolves a custom tagged storage or lazily creates
  `TableMetadataStorage($registry->getConnection($connectionName), $metadataTable)` per connection.
- `ViewsSyncFactory` receives the configured registry service directly as `ConnectionRegistry`, so
  all connections are resolved dynamically at runtime.

## Commands

- Install dependencies: `composer install` (`vendor/`, `composer.lock`, `tools/` are gitignored).
- Tests: `composer test` (`vendor/bin/testo`).
- All standard checks: `composer run checks` (cs-check → test → psalm --no-cache →
  composer-require-checker → composer-unused).
- Package version matrix: `ci/check-multiply-versions.sh` (iterates Doctrine DBAL, Doctrine
  Persistence, and Symfony component versions, running `composer run checks` for each combination).
- Static analysis also configured: `composer run phpstan`.
- CS fixer: `composer run cs-fix` / `composer run cs-check`.
- `composer run psalm` / `composer run phpstan` use isolated tool installations under
  `./tools/<name>/`, each with its own `composer.json`; they are **not** root `vendor/bin`.
- In this environment `composer-require-checker` may require installing with
  `--ignore-platform-req=ext-bcmath --ignore-platform-req=ext-intl`.

## Tests

- Testo (`testo/testo`), suite configured in `testo.php`; tests live in `tests/`, PSR-4
  `Kenny1911\DoctrineViewsSyncBundle\Tests\`.
- Use Testo attributes (`#[Test]`, `#[BeforeTest]`, `#[AfterTest]`), `Testo\Assert`, and
  `Testo\Expect`; no PHPUnit base class. Test helper/fixture classes must not be marked `#[Test]`.
- Current coverage:
  - `tests/DependencyInjection/DoctrineViewsSyncExtensionTest.php` — definitions, config,
    priority sorting, validation errors;
  - `tests/Integration/DoctrineViewsSyncBundleTest.php` — container boot with a custom
    `ConnectionRegistry`, all commands, multi-connection `--conn`, metadata storage table;
  - `tests/Integration/CustomMetadataStorageTest.php` — default and per-connection custom storages;
  - `tests/Fixture/` — in-memory SQLite database, static registry/providers/storage.
- Tests use SQLite in-memory connections; no external database is required.
- Compiler passes only run when `DoctrineViewsSyncBundle::build($container)` is called; tests that
  need commands added to a console also add `Symfony\Component\Console\DependencyInjection\AddConsoleCommandPass`
  (FrameworkBundle does this in a real app).

## Conventions & Gotchas

- `declare(strict_types=1);` everywhere. Yoda conditions (`yoda_style => true`).
- Use `#[\Override]` on overridden/interface methods (kept for consistency with the package style).
- Global built-in classes use leading backslash (`\LogicException`, `\InvalidArgumentException`);
  imported classes use `use`.
- `@internal` on DI/locator/compiler-pass classes. `Configuration` and extension classes are
  internal; bundle class is `@api`.
- `DoctrineViewsSyncBundle` has `@psalm-suppress DeprecatedInterface` because Symfony 8.1+
  deprecates `HttpKernel\Bundle\BundleInterface` while older Symfony versions still require
  extending `Bundle`.
- PHPStan level max with strict rules + Psalm errorLevel 1; `empty()`, `dump`, `dd`, `exit`, etc.
  are forbidden. Do not add ignore comments or baseline entries; fix types properly.
- PHP CS Fixer rules include `@PER-CS3x0`, `yoda_style`, custom `ClassVisibilityFixer` (registered
  but not active). Finder covers `src` and `tests` only.
- Config supports scalar values only; `Configuration` rejects empty `doctrine` and `metadata_table`.
- README files: `README.md` (English) and `README-RU.md` (Russian), each with a language switcher
  after the title. Keep both in sync when changing behavior or configuration.
