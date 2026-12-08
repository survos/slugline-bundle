<?php

declare(strict_types=1);

namespace Survos\SluglineBundle\Twig\Components;

use Survos\Slugline\Catalog;
use Survos\SluglineBundle\View\Presenter;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * A project's assets catalog (slugline-assets/1): assets grouped by kind with thumbnails and rights,
 * characters with portrait and voice (draft preset, final take), and keyed sources.
 *
 *     <twig:Slugline:Catalog catalog="{{ dir ~ '/desmoines.assets.yaml' }}" />
 */
#[AsTwigComponent('Slugline:Catalog', template: '@SurvosSlugline/components/Catalog.html.twig')]
final class AssetsCatalog
{
    /** A Catalog or the path of an assets.yaml|json. */
    public Catalog|string $catalog = '';

    public bool $styles = true;

    /** @var array<string, mixed>|null */
    private ?array $view = null;

    public function __construct(private readonly Presenter $presenter)
    {
    }

    /** @return array<string, mixed> */
    public function view(): array
    {
        return $this->view ??= $this->presenter->presentCatalog(
            \is_string($this->catalog) ? Catalog::load($this->catalog) : $this->catalog,
        );
    }
}
