<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSyncBundle;

use Kenny1911\DoctrineViewsSync\ViewsProvider;
use Kenny1911\DoctrineViewsSyncBundle\DependencyInjection\Compiler\RegisterMetadataStoragesPass;
use Kenny1911\DoctrineViewsSyncBundle\DependencyInjection\Compiler\RegisterViewsProvidersPass;
use Kenny1911\DoctrineViewsSyncBundle\DependencyInjection\DoctrineViewsSyncExtension;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * @api
 *
 * @psalm-suppress DeprecatedInterface
 */
final class DoctrineViewsSyncBundle extends Bundle
{
    public const TAG_VIEWS_PROVIDER = 'doctrine.views_provider';
    public const TAG_METADATA_STORAGE = 'doctrine.views_sync.metadata_storage';

    #[\Override]
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->registerForAutoconfiguration(ViewsProvider::class)->addTag('_'.DoctrineViewsSyncExtension::SERVICE_VIEWS_PROVIDER_TAG);

        $container->addCompilerPass(new RegisterViewsProvidersPass());
        $container->addCompilerPass(new RegisterMetadataStoragesPass());
    }
}
