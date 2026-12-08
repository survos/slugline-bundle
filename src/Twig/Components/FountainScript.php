<?php

declare(strict_types=1);

namespace Survos\SluglineBundle\Twig\Components;

use Survos\Slugline\Catalog;
use Survos\Slugline\Script;
use Survos\SluglineBundle\View\Presenter;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * An annotated Fountain script as a reading screenplay, with references resolved against its assets
 * catalog: stills and page crops beside the lines that place them, cited sources, spoken variants,
 * speaker portraits and the remaining direction as chips.
 *
 *     <twig:Slugline:Script script="{{ path }}" />                    {# a .fountain path; its catalog is found beside it #}
 *     <twig:Slugline:Script :script="script" :catalog="catalog" :notes="false" />
 */
#[AsTwigComponent('Slugline:Script', template: '@SurvosSlugline/components/Script.html.twig')]
final class FountainScript
{
    /** A Script, a .fountain path, or Fountain text. */
    public Script|string $script = '';

    /** A Catalog or a catalog path; when null and `script` is a path, Catalog::forScript() finds it. */
    public Catalog|string|null $catalog = null;

    /** Show direction notes (emo=, shot=, dur=…) as chips. */
    public bool $notes = true;

    /** Show what the voice says when it differs from the line (spoken=). */
    public bool $spoken = true;

    /** Include the component stylesheet; turn off once per page after the first, or to style it yourself. */
    public bool $styles = true;

    /** @var array<string, mixed>|null */
    private ?array $view = null;

    public function __construct(private readonly Presenter $presenter)
    {
    }

    /** @return array<string, mixed> */
    public function view(): array
    {
        if (null === $this->view) {
            $script = $this->presenter->script($this->script);
            $catalog = $this->presenter->catalog($this->catalog, $script, \is_string($this->script) ? $this->script : null);
            $this->view = $this->presenter->present($script, $catalog);
        }

        return $this->view;
    }
}
