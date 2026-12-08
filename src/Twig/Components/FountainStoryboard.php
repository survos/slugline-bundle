<?php

declare(strict_types=1);

namespace Survos\SluglineBundle\Twig\Components;

use Survos\Slugline\Catalog;
use Survos\Slugline\Script;
use Survos\SluglineBundle\View\Presenter;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * An annotated Fountain script as a storyboard: one panel per picture, with the dialogue that plays over it.
 *
 * A panel starts at every paragraph with `shot=` or `img=` and runs until the next one, so a line of
 * dialogue belongs to the picture that is on screen while it is spoken. Each panel shows its picture
 * (or, when there is none yet, the paragraph that describes it), the shot ID, framing, move and
 * duration, the action, the lines with their speakers and parentheticals, any title cards, and the
 * sounds that start under it. Scenes keep their headings, synopses and DIRECTOR notes.
 *
 *     <twig:Slugline:Storyboard :script="path" :catalog="catalog" />
 */
#[AsTwigComponent('Slugline:Storyboard', template: '@SurvosSlugline/components/Storyboard.html.twig')]
final class FountainStoryboard
{
    private const array SOUND = ['sfx', 'amb', 'mus'];

    /** A Script, a .fountain path, or Fountain text. */
    public Script|string $script = '';

    /** A Catalog or a catalog path; when null and `script` is a path, Catalog::forScript() finds it. */
    public Catalog|string|null $catalog = null;

    /** Show each scene's DIRECTOR notes (the boneyard) under its panels. */
    public bool $notes = true;

    /** @var array<string, mixed>|null */
    private ?array $board = null;

    public function __construct(private readonly Presenter $presenter)
    {
    }

    /**
     * @return array{title: string, titlePage: array<string, string>, panels: int, drawn: int, scenes: list<array<string, mixed>>}
     */
    public function board(): array
    {
        if (null !== $this->board) {
            return $this->board;
        }
        $script = $this->presenter->script($this->script);
        $catalog = $this->presenter->catalog($this->catalog, $script, \is_string($this->script) ? $this->script : null);
        $view = $this->presenter->present($script, $catalog);

        $number = 0;
        $drawn = 0;
        $scenes = [];
        foreach ($view['scenes'] as $scene) {
            $intro = [];
            $panels = [];
            $panel = null;
            foreach ($scene['elements'] as $el) {
                $d = $el['direction'];
                $starts = 'action' === $el['type'] && !$el['centered'] && (isset($d['shot']) || [] !== $el['media']);
                if ($starts) {
                    if (null !== $panel) {
                        $panels[] = $panel;
                    }
                    $image = null;
                    foreach ($el['media'] as $m) {
                        if (null !== $m['src']) {
                            $image = $m;
                            break;
                        }
                    }
                    $drawn += null === $image ? 0 : 1;
                    $panel = [
                        'number' => ++$number,
                        'id' => $el['id'],
                        'shot' => $d['shot'] ?? null,
                        'move' => $d['move'] ?? null,
                        'dur' => $d['dur'] ?? null,
                        'black' => 'BLACK' === ($d['shot'] ?? null),
                        'image' => $image,
                        'ref' => $el['media'][0]['ref'] ?? null,
                        'action' => [$el['text']],
                        'beats' => [],
                        'sounds' => self::sounds($d),
                    ];
                    continue;
                }
                if ('synopsis' === $el['type'] || 'section' === $el['type']) {
                    $intro[] = $el;
                    continue;
                }
                if (null === $panel) {
                    // Before the scene's first picture: cards and lines with nothing on screen yet.
                    $panel = ['number' => null, 'id' => null, 'shot' => null, 'move' => null, 'dur' => null, 'black' => false, 'image' => null, 'ref' => null, 'action' => [], 'beats' => [], 'sounds' => []];
                }
                $panel['sounds'] = [...$panel['sounds'], ...self::sounds($d)];
                if ('dialogue' === $el['type'] || 'parenthetical' === $el['type']) {
                    $last = array_key_last($panel['beats']);
                    if ($el['opensCue'] || null === $last || 'line' !== $panel['beats'][$last]['kind'] || $panel['beats'][$last]['speaker'] !== $el['speaker']) {
                        $panel['beats'][] = ['kind' => 'line', 'speaker' => $el['speaker'], 'extensions' => $el['extensions'], 'parts' => []];
                        $last = array_key_last($panel['beats']);
                    }
                    $panel['beats'][$last]['parts'][] = ['type' => $el['type'], 'text' => $el['text'], 'id' => $el['id']];
                } elseif ($el['centered'] || isset($d['card'])) {
                    $panel['beats'][] = ['kind' => 'card', 'text' => $el['text'], 'card' => $d['card'] ?? null];
                } elseif ('transition' === $el['type']) {
                    $panel['beats'][] = ['kind' => 'transition', 'text' => $el['text']];
                } else {
                    $panel['beats'][] = ['kind' => 'action', 'text' => $el['text']];
                }
            }
            if (null !== $panel) {
                $panels[] = $panel;
            }
            $scenes[] = [
                'heading' => $scene['heading'],
                'number' => $scene['number'],
                'implicit' => $scene['implicit'],
                'dur' => $scene['direction']['dur'] ?? null,
                'intro' => $intro,
                'panels' => $panels,
                'boneyard' => $scene['boneyard'],
            ];
        }

        return $this->board = ['title' => $view['title'], 'titlePage' => $view['titlePage'], 'panels' => $number, 'drawn' => $drawn, 'scenes' => $scenes];
    }

    /**
     * @param array<string, mixed> $direction
     *
     * @return list<string>
     */
    private static function sounds(array $direction): array
    {
        $sounds = [];
        foreach (self::SOUND as $key) {
            if (isset($direction[$key])) {
                foreach (explode(',', (string) $direction[$key]) as $value) {
                    $sounds[] = $key.' '.$value;
                }
            }
        }

        return $sounds;
    }
}
