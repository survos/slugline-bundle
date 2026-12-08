<?php

declare(strict_types=1);

namespace Survos\SluglineBundle;

use Survos\Kit\AbstractSurvosBundle;
use Survos\Kit\SurvosKitBundle;
use Survos\SluglineBundle\View\Presenter;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Kernel\RequiredBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/**
 * Twig components for annotated Fountain (survos/slugline): `Slugline:Script`, `Slugline:Catalog`
 * and `Slugline:Project`. Components in src/Twig/Components and the `@SurvosSlugline` template
 * namespace are wired by AbstractSurvosBundle's conventions.
 */
#[RequiredBundle(SurvosKitBundle::class)]
// Symfony\Component\HttpKernel\Bundle\Bundle <-- Flex auto-registration marker (see Survos\Kit\AbstractSurvosBundle)
final class SurvosSluglineBundle extends AbstractSurvosBundle
{
    /** @param array<string, mixed> $config */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        parent::loadExtension($config, $container, $builder);
        $container->services()->set(Presenter::class);
    }
}
