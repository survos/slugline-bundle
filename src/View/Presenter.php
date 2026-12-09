<?php

declare(strict_types=1);

namespace Survos\SluglineBundle\View;

use Survos\Slugline\Catalog;
use Survos\Slugline\Citation;
use Survos\Slugline\Element;
use Survos\Slugline\MediaRef;
use Survos\Slugline\Parser;
use Survos\Slugline\References;
use Survos\Slugline\Scene;
use Survos\Slugline\Script;

/**
 * Turns a Script and its Catalog into plain arrays for templates: references resolved to catalog
 * entries, media fragments to crops, cites to sources. Framework-free, so it is tested without Twig.
 */
final class Presenter
{
    /** Notes shown as their own parts of a line, not as direction chips. */
    private const SHOWN = ['id', 'img', 'cite', 'quote', 'attribution', 'spoken', 'portrait'];

    public function __construct(private readonly Parser $parser = new Parser())
    {
    }

    /** A Script from an object, a .fountain path, or Fountain text. */
    public function script(Script|string $script): Script
    {
        if ($script instanceof Script) {
            return $script;
        }

        return !str_contains($script, "\n") && is_file($script)
            ? $this->parser->parseFile($script)
            : $this->parser->parse($script);
    }

    /**
     * The catalog to resolve against: the one given (object or path), else the script file's own catalog
     * (Catalog::forScript), else none. The script's inline defs are added; the catalog wins.
     */
    public function catalog(Catalog|string|null $catalog, Script $script, ?string $scriptPath = null): Catalog
    {
        if (\is_string($catalog)) {
            $catalog = Catalog::load($catalog);
        }
        if (null === $catalog && null !== $scriptPath && !str_contains($scriptPath, "\n") && is_file($scriptPath)) {
            $catalog = Catalog::forScript($scriptPath, $script);
        }

        return ($catalog ?? new Catalog())->withScript($script);
    }

    /**
     * @return array{title: string, titlePage: array<string, string>, scenes: list<array<string, mixed>>, characters: array<string, array<string, mixed>>, references: list<array<string, mixed>>, notes: list<array<string, mixed>>}
     */
    public function present(Script $script, Catalog $catalog): array
    {
        $references = new References($script);
        $titlePage = [];
        foreach ($script->titlePage as $key => $value) {
            if (!\in_array(strtolower((string) $key), ['title', 'vocabulary'], true)) {
                $titlePage[(string) $key] = \is_array($value) ? implode("\n", $value) : (string) $value;
            }
        }
        $speakers = [];
        foreach ($script->elements() as $element) {
            if (null !== $element->speaker) {
                $speakers[$element->speaker] = true;
            }
        }
        $characters = [];
        foreach (array_keys($speakers) as $cue) {
            $characters[$cue] = $this->character($catalog, $cue);
        }

        $scenes = array_map(fn (Scene $scene): array => $this->scene($scene, $catalog, $references), $script->scenes);
        // Number each use of a source, for the superscripts' anchors and the References list's ↩ backlinks.
        $backlinks = [];
        foreach ($scenes as &$scene) {
            foreach ($scene['elements'] as &$element) {
                foreach ($element['segments'] as &$segment) {
                    if (isset($segment['ref'])) {
                        $segment['use'] = \count($backlinks[$segment['ref']] ?? []) + 1;
                        $backlinks[$segment['ref']][] = sprintf('cite-%d-%d', $segment['ref'], $segment['use']);
                    }
                }
            }
        }
        unset($scene, $element, $segment);
        $list = $this->references($references, $catalog);
        foreach ($list as &$reference) {
            $reference['backlinks'] = $backlinks[$reference['number']] ?? [];
        }
        unset($reference);

        return [
            'title' => $script->title(),
            'titlePage' => $titlePage,
            'scenes' => $scenes,
            'characters' => $characters,
            'references' => $list,
            'notes' => $references->notes(),
        ];
    }

    /**
     * The References list: each cited source in order of first use, resolved to its catalog entry (label, url,
     * license), with the pinpoints and exact words cited from it.
     *
     * @return list<array<string, mixed>>
     */
    public function references(References $references, Catalog $catalog): array
    {
        $out = [];
        foreach ($references->references() as $reference) {
            $source = $catalog->sources[$reference['key']] ?? null;
            $out[] = [
                ...$reference,
                'label' => $source['label'] ?? null,
                'url' => $source['url'] ?? null,
                'license' => $source['license'] ?? null,
                'missing' => null === $source,
                // The full citation, by kind (news, web, chat, book), as runs to render.
                'citation' => null === $source ? [] : Citation::parts($source, $reference['key']),
                'pinpoints' => array_map(Citation::pinpoint(...), $reference['pages']),
            ];
        }

        return $out;
    }

    /** @return array<string, mixed> */
    public function scene(Scene $scene, Catalog $catalog, ?References $references = null): array
    {
        $attributes = $scene->attributes();
        $elements = [];
        foreach ($scene->elements as $element) {
            $elements[] = $this->element($element, $catalog, $references);
        }

        return [
            'heading' => $scene->heading,
            'number' => $scene->number,
            'implicit' => $scene->implicit,
            'direction' => array_diff_key($attributes, array_flip(['id'])),
            'elements' => $elements,
            'boneyard' => $scene->boneyard,
        ];
    }

    /** @return array<string, mixed> */
    public function element(Element $element, Catalog $catalog, ?References $references = null): array
    {
        $note = $element->annotation();
        $attributes = $element->attributes();
        $media = [];
        foreach ($note->list('img') as $ref) {
            $media[] = $this->asset($catalog, $ref);
        }
        $cites = [];
        foreach ($element->cites() as $id) {
            $source = $catalog->sources[$id] ?? null;
            $cites[] = ['id' => $id, 'number' => $references?->number($id), 'label' => $source['label'] ?? null, 'url' => $source['url'] ?? null];
        }
        $portrait = null;
        if (null !== $element->speaker && \in_array($note->get('portrait'), ['yes', 'true', '1'], true)) {
            $portrait = $this->character($catalog, $element->speaker)['portrait'];
        }

        return [
            'type' => $element->type->value,
            'id' => $element->id(),
            'text' => $element->text,
            // The text split at its citations, for superscripts: {text} runs, {ref, key, page} and {note} marks.
            'segments' => $references?->segments($element) ?? [['text' => $element->text]],
            'speaker' => $element->speaker,
            'extensions' => $element->extensions,
            'opensCue' => $element->opensCue,
            'dual' => $element->dual,
            'centered' => $element->centered,
            'depth' => $element->depth,
            'media' => $media,
            'cites' => $cites,
            'quote' => $note->get('quote'),
            'attribution' => $note->get('attribution'),
            'spoken' => $note->get('spoken'),
            'portrait' => $portrait,
            'direction' => array_diff_key($attributes, array_flip(self::SHOWN)),
        ];
    }

    /**
     * A reference (`key` or `key#fragment`) resolved against the catalog.
     *
     * @return array{ref: string, key: string, found: bool, kind: ?string, label: ?string, credit: ?string, rights: ?string, year: mixed, url: ?string, pointer: ?string, src: ?string, region: ?array<string, mixed>, time: ?array<int, float|null>, fragment: ?string}
     */
    public function asset(Catalog $catalog, string $ref): array
    {
        $media = MediaRef::parse($ref);
        $entry = $catalog->asset($media->key);
        $source = $entry['source'] ?? $entry['url'] ?? null;
        // A URL or a site path (`/media/…`, as an OMC catalog gives) is shown; anything else is a pointer.
        $url = \is_string($source) && preg_match('~^(https?://|/)~', $source) ? $source : null;
        $region = $media->region;
        // A whole IIIF page is shown as a sized derivative; the link keeps the full image.
        $src = null === $url ? null : self::iiifSized($url);
        if (null !== $url && null !== $region && 'percent' === ($region['unit'] ?? null)) {
            $crop = self::iiifRegion($url, $region);
            if (null !== $crop) {
                $src = $crop;
                $region = null; // the crop is the region; nothing left to outline
            }
        }

        return [
            'ref' => $ref,
            'key' => $media->key,
            'found' => null !== $entry,
            'kind' => $entry['kind'] ?? null,
            'label' => $entry['label'] ?? null,
            'credit' => $entry['credit'] ?? null,
            'rights' => $entry['rights'] ?? null,
            'year' => $entry['year'] ?? null,
            'url' => $url,
            'pointer' => null === $url && \is_string($source) ? $source : null,
            'src' => $src,
            'region' => $region,
            'time' => $media->time,
            'fragment' => $media->fragment,
        ];
    }

    /**
     * A character by cue, with portrait and voice resolved.
     *
     * @return array<string, mixed>
     */
    public function character(Catalog $catalog, string $cue): array
    {
        $character = $catalog->characters[$cue] ?? null;
        $portrait = \is_string($character['portrait'] ?? null) ? $this->asset($catalog, $character['portrait']) : null;
        $voiceKey = $character['voice'] ?? null;
        $voice = \is_string($voiceKey) ? ($catalog->assets[$voiceKey] ?? null) : null;

        return [
            'cue' => $cue,
            'found' => null !== $character,
            'name' => $character['name'] ?? null,
            'role' => $character['role'] ?? null,
            'wikidata' => $character['wikidata'] ?? null,
            'description' => $character['description'] ?? null,
            'portrait' => $portrait,
            'voice' => $voiceKey,
            'draft' => \is_array($voice['draft'] ?? null) ? $voice['draft'] : null,
            'final' => $voice['final'] ?? null,
        ];
    }

    /**
     * The catalog as template rows: assets grouped by kind, characters, sources.
     *
     * @return array{project: ?string, path: ?string, assets: array<string, list<array<string, mixed>>>, characters: list<array<string, mixed>>, sources: list<array<string, mixed>>}
     */
    public function presentCatalog(Catalog $catalog): array
    {
        $assets = [];
        foreach ($catalog->assets as $key => $entry) {
            $row = $this->asset($catalog, (string) $key);
            if ('voice' === ($entry['kind'] ?? null)) {
                $row['draft'] = $entry['draft'] ?? null;
                $row['final'] = $entry['final'] ?? null;
            }
            $assets[$entry['kind'] ?? 'image'][] = $row;
        }
        $order = array_flip(Catalog::KINDS);
        uksort($assets, static fn (string $a, string $b): int => ($order[$a] ?? 99) <=> ($order[$b] ?? 99));
        $sources = [];
        foreach ($catalog->sources as $id => $source) {
            $sources[] = ['id' => (string) $id] + $source;
        }

        return [
            'project' => $catalog->project,
            'path' => $catalog->path,
            'assets' => $assets,
            'characters' => array_values(array_map(fn (string $cue): array => $this->character($catalog, $cue), array_map('strval', array_keys($catalog->characters)))),
            'sources' => $sources,
        ];
    }

    /**
     * A whole-region IIIF image at most $size pixels on its long side (`/full/full/` or `/full/max/` →
     * `/full/!size,size/`), so a newspaper page is not fetched at full resolution for a thumbnail. Other URLs
     * are returned as they are.
     */
    public static function iiifSized(string $url, int $size = 1200): string
    {
        return (string) preg_replace('~/full/(?:full|max)/(\d+)/(\w+)\.(jpg|jpeg|png|webp|gif)$~', \sprintf('/full/!%1$d,%1$d/$1/$2.$3', $size), $url);
    }

    /**
     * The IIIF Image API URL for a percent region of a full-region IIIF image URL, or null when the URL is
     * not IIIF. `xywh=percent:` maps directly to IIIF `pct:`.
     *
     * @param array<string, mixed> $region
     */
    public static function iiifRegion(string $url, array $region): ?string
    {
        if (!preg_match('~^(.+)/full/([^/]+)/([^/]+)/(\w+)\.(jpg|jpeg|png|webp|gif)$~', $url, $m)) {
            return null;
        }
        $pct = implode(',', array_map(static fn (mixed $n): string => rtrim(rtrim(\sprintf('%.4f', (float) $n), '0'), '.'), [$region['x'], $region['y'], $region['w'], $region['h']]));

        return \sprintf('%s/pct:%s/%s/%s/%s.%s', $m[1], $pct, $m[2], $m[3], $m[4], $m[5]);
    }
}
