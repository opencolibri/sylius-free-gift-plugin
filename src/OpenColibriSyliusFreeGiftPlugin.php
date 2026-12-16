<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin;

use OpenColibri\SyliusFreeGiftPlugin\DependencyInjection\OpenColibriSyliusFreeGiftExtension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class OpenColibriSyliusFreeGiftPlugin extends Bundle
{
    public function getContainerExtension(): ExtensionInterface
    {
        // The alias "opencolibri_sylius_free_gift" does not follow the class name ("open_colibri_…"), which the parent
        // method would refuse.
        return new OpenColibriSyliusFreeGiftExtension();
    }

    public function getPath(): string
    {
        // The templates, translations and config/ live at the root of the package.
        return \dirname(__DIR__);
    }
}
