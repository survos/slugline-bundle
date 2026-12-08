<?php

declare(strict_types=1);

namespace Survos\SluglineBundle\Tests;

use PHPUnit\Framework\TestCase;
use Survos\Slugline\Catalog;
use Survos\SluglineBundle\Twig\Components\FountainStoryboard;
use Survos\SluglineBundle\View\Presenter;

final class StoryboardTest extends TestCase
{
    public function testEachPictureIsAPanelWithTheLinesSpokenOverIt(): void
    {
        $board = new FountainStoryboard(new Presenter());
        $board->catalog = Catalog::fromArray(['assets' => ['desk' => ['kind' => 'image', 'source' => '/media/desk.png']]]);
        $board->script = <<<'FOUNTAIN'
Title: Panels

# Act One

INT. OFFICE - NIGHT #01#[[dur=12]]

= She can't come home.

>TITLE CARD<[[card=title]]

Jess at her desk.[[id=01b img=desk shot=MS(JESS) dur=6 amb=hvac:in]]

JESS
(typing)
I can't come home.[[id=01c]]

Still typing.

CAROL
Oh, honey.[[id=01d sfx=siren]]

Carol at home.[[id=01i img=carol shot=MS(CAROL)]]

/*
DIRECTOR
- For: the promise.
*/
FOUNTAIN;

        $view = $board->board();
        self::assertSame(2, $view['panels']);
        self::assertSame(1, $view['drawn'], 'Only the desk has a picture.');

        $scene = $view['scenes'][0];
        self::assertSame('12', (string) $scene['dur']);
        self::assertSame(['section', 'synopsis'], array_column($scene['intro'], 'type'));
        [$cards, $desk, $carol] = $scene['panels'];

        self::assertNull($cards['number'], 'A card before the first picture has no panel number.');
        self::assertSame('card', $cards['beats'][0]['kind']);

        self::assertSame(1, $desk['number']);
        self::assertSame('MS(JESS)', $desk['shot']);
        self::assertSame('/media/desk.png', $desk['image']['src']);
        self::assertSame(['line', 'action', 'line'], array_column($desk['beats'], 'kind'));
        self::assertSame(['parenthetical', 'dialogue'], array_column($desk['beats'][0]['parts'], 'type'));
        self::assertSame(['amb hvac:in', 'sfx siren'], $desk['sounds']);

        self::assertSame(2, $carol['number']);
        self::assertNull($carol['image'], 'No picture yet: the panel shows its paragraph.');
        self::assertSame(['Carol at home.'], $carol['action']);
        self::assertNotEmpty($scene['boneyard']);
    }
}
