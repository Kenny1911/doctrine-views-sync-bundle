<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSyncBundle\Attribute;

#[\Attribute(\Attribute::TARGET_METHOD)]
final class ViewsProviderConnection
{
    /**
     * @param non-empty-string $name
     */
    public function __construct(
        public readonly string $name,
    ) {
    }
}
