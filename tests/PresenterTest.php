<?php

declare(strict_types=1);

namespace Survos\SluglineBundle\Tests;

use PHPUnit\Framework\TestCase;
use Survos\Slugline\Catalog;
use Survos\SluglineBundle\View\Presenter;

final class PresenterTest extends TestCase
{
    private const SCRIPT = __DIR__.'/fixtures/desmoines/iowa-state-capitol.fountain';

    public function testResolvesReferencesAgainstTheCatalogBesideTheScript(): void
    {
        $p = new Presenter();
        $script = $p->script(self::SCRIPT);
        $catalog = $p->catalog(null, $script, self::SCRIPT);
        $view = $p->present($script, $catalog);

        self::assertSame("Iowa's State Capitol", $view['title']);
        self::assertArrayNotHasKey('Vocabulary', $view['titlePage']);
        self::assertSame('William M. Stone', $view['characters']['STONE']['name']);
        self::assertSame('stone-portrait', $view['characters']['STONE']['portrait']['key']);
        self::assertSame(['engine' => 'mlx-audio', 'voice' => 'am_michael'], $view['characters']['STONE']['draft']);

        $first = $view['scenes'][0]['elements'];
        self::assertSame('cs07', $first[0]['media'][0]['key']);
        self::assertTrue($first[0]['media'][0]['found']);
        self::assertSame('C', $first[1]['cites'][0]['id']);
        self::assertStringContainsString('Project Des Moines', (string) $first[1]['cites'][0]['label']);
        self::assertNotNull($first[1]['spoken']);
        self::assertArrayNotHasKey('spoken', $first[1]['direction']);
    }

    public function testInlineCitationsBecomeSuperscriptsWithNotesAndReferences(): void
    {
        $p = new Presenter();
        $script = $p->script(<<<'FOUNTAIN'
            Title: Test

            .One #01#

            NARRATOR (V.O.)
            It cost $2.9 million.[[cite=C]][[footnote="Another source gives 375 million, in today's money."]] The desks are still in use.[[cite=C page="4"]][[id=01b]]

            .Two #02#

            NARRATOR (V.O.)
            The bill passed.[[cite=I6 quote="52 to 46"]][[id=02b]]
            FOUNTAIN);
        $view = $p->present($script, new Catalog(sources: ['C' => ['label' => 'Project Des Moines', 'url' => 'https://example.org/c', 'license' => 'CC BY-NC']]));

        $segments = $view['scenes'][0]['elements'][0]['segments'];
        self::assertSame(['text' => 'It cost $2.9 million.'], $segments[0]);
        self::assertSame(['ref' => 1, 'key' => 'C', 'page' => null, 'use' => 1], $segments[1]);
        self::assertSame(['note' => 'a'], $segments[2]);
        self::assertSame(['ref' => 1, 'key' => 'C', 'page' => '4', 'use' => 2], $segments[4]);

        [$c, $i6] = $view['references'];
        self::assertSame(['Project Des Moines', 'https://example.org/c', 'CC BY-NC', ['4'], ['cite-1-1', 'cite-1-2']], [$c['label'], $c['url'], $c['license'], $c['pages'], $c['backlinks']]);
        self::assertTrue($i6['missing']);
        self::assertSame(['52 to 46'], $i6['quotes']);
        self::assertSame('a', $view['notes'][0]['label']);
    }

    public function testAPercentFragmentOnAnIiifPageBecomesAnIiifCrop(): void
    {
        $p = new Presenter();
        $script = $p->script(self::SCRIPT);
        $catalog = $p->catalog(null, $script, self::SCRIPT);
        $clip = $p->element($script->find('06a') ?? self::fail('06a'), $catalog)['media'][0];

        self::assertSame('nit-1868-p3', $clip['key']);
        self::assertSame('page', $clip['kind']);
        self::assertStringEndsWith('/pct:3.5,52.7,13,4.3/full/0/default.jpg', (string) $clip['src']);
        self::assertNull($clip['region'], 'the crop is the region');
        self::assertStringEndsWith('/full/full/0/default.jpg', (string) $clip['url']);
    }

    public function testAWholeIiifPageIsShownAsASizedDerivative(): void
    {
        $p = new Presenter();
        $script = $p->script(self::SCRIPT);
        $page = $p->asset($p->catalog(null, $script, self::SCRIPT), 'nit-1868-p3');

        self::assertStringEndsWith('/full/!1200,1200/0/default.jpg', (string) $page['src']);
        self::assertStringEndsWith('/full/full/0/default.jpg', (string) $page['url'], 'the link keeps the full image');
    }

    public function testRegionsStayAsOutlinesWhenTheImageIsNotIiif(): void
    {
        $p = new Presenter();
        $script = $p->script("Title: T\n\n.ONE #1#\n\nA page.[[img=pg#xywh=percent:10,20,30,40]]\n");
        $catalog = $p->catalog(Catalog::fromArray(['assets' => ['pg' => ['kind' => 'page', 'source' => 'https://example.org/p.jpg']]]), $script);
        $m = $p->present($script, $catalog)['scenes'][0]['elements'][0]['media'][0];

        self::assertSame('https://example.org/p.jpg', $m['src']);
        self::assertSame(['unit' => 'percent', 'x' => 10.0, 'y' => 20.0, 'w' => 30.0, 'h' => 40.0], $m['region']);
    }

    public function testSitePathsAreImagesAndPointersStayText(): void
    {
        $catalog = Catalog::fromArray(['assets' => [
            'a' => ['kind' => 'image', 'source' => '/media/a.png', 'credit' => 'Local'],
            'b' => ['kind' => 'image', 'source' => 'harvest:b'],
        ]]);
        $p = new Presenter();

        self::assertSame(['/media/a.png', '/media/a.png', null, 'Local'], [$p->asset($catalog, 'a')['url'], $p->asset($catalog, 'a')['src'], $p->asset($catalog, 'a')['pointer'], $p->asset($catalog, 'a')['credit']]);
        self::assertSame([null, 'harvest:b'], [$p->asset($catalog, 'b')['url'], $p->asset($catalog, 'b')['pointer']]);
    }

    public function testUnknownReferencesAreMarkedNotDropped(): void
    {
        $p = new Presenter();
        $script = $p->script("Title: T\n\n.ONE #1#\n\nA still.[[img=nowhere cite=Z]]\n");
        $el = $p->present($script, $p->catalog(null, $script))['scenes'][0]['elements'][0];

        self::assertFalse($el['media'][0]['found']);
        self::assertNull($el['cites'][0]['label']);
    }

    public function testCatalogGroupsAssetsByKindInCatalogOrder(): void
    {
        $p = new Presenter();
        $view = $p->presentCatalog(Catalog::load(__DIR__.'/fixtures/desmoines/desmoines.assets.yaml'));

        self::assertSame(['image', 'page', 'voice'], array_keys($view['assets']));
        self::assertSame(['NARRATOR', 'STONE'], array_column($view['characters'], 'cue'));
        self::assertSame('voice:stone', $view['assets']['voice'][1]['final']);
        self::assertSame('C', $view['sources'][0]['id']);
    }
}
