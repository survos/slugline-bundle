<?php

declare(strict_types=1);

namespace Survos\SluglineBundle\Twig\Components;

use Survos\Slugline\Catalog;
use Survos\SluglineBundle\View\Presenter;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Every script in a project directory and the catalog they share: a contents list, each script,
 * then the catalog.
 *
 *     <twig:Slugline:Project dir="{{ projectDir }}/data/scripts/desmoines" />
 */
#[AsTwigComponent('Slugline:Project', template: '@SurvosSlugline/components/Project.html.twig')]
final class ScriptProject
{
    /** Directory holding *.fountain scripts and their assets catalog. */
    public string $dir = '';

    /** @var list<string>|null script paths; defaults to the directory's *.fountain files, sorted */
    public ?array $scripts = null;

    /** A Catalog or catalog path; defaults to the one the first script finds beside it. */
    public Catalog|string|null $catalog = null;

    public bool $notes = true;

    /** @var list<array{path: string, slug: string, title: string}>|null */
    private ?array $list = null;

    private Catalog|false|null $resolved = false;

    public function __construct(private readonly Presenter $presenter)
    {
    }

    /** @return list<array{path: string, slug: string, title: string}> */
    public function scriptList(): array
    {
        if (null !== $this->list) {
            return $this->list;
        }
        $paths = $this->scripts ?? (glob(rtrim($this->dir, '/').'/*.fountain') ?: []);
        sort($paths);
        $list = [];
        foreach ($paths as $path) {
            $list[] = [
                'path' => $path,
                'slug' => basename($path, '.fountain'),
                'title' => $this->presenter->script($path)->title(),
            ];
        }

        return $this->list = $list;
    }

    public function resolvedCatalog(): ?Catalog
    {
        if (false === $this->resolved) {
            $this->resolved = $this->findCatalog();
        }

        return $this->resolved;
    }

    private function findCatalog(): ?Catalog
    {
        if ($this->catalog instanceof Catalog) {
            return $this->catalog;
        }
        if (\is_string($this->catalog)) {
            return Catalog::load($this->catalog);
        }
        $first = $this->scriptList()[0]['path'] ?? null;
        if (null !== $first) {
            return Catalog::forScript($first, $this->presenter->script($first));
        }
        $found = glob(rtrim($this->dir, '/').'/{assets,*.assets}.{yaml,yml,json}', \GLOB_BRACE) ?: [];

        return isset($found[0]) ? Catalog::load($found[0]) : null;
    }
}
