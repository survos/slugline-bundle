<?php

declare(strict_types=1);

namespace Survos\SluglineBundle\Tests\Kernel;

use PHPUnit\Framework\TestCase;
use Survos\Kit\SurvosKitBundle;
use Survos\SluglineBundle\SurvosSluglineBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\UX\TwigComponent\TwigComponentBundle;
use Twig\Environment;

/** The bundle's components render the Capitol script, its catalog, and the project directory. */
final class ComponentRenderTest extends TestCase
{
    private const DIR = __DIR__.'/../fixtures/desmoines';

    private static ?SluglineTestKernel $kernel = null;

    public static function tearDownAfterClass(): void
    {
        self::$kernel?->shutdown();
        self::$kernel = null;
    }

    private function render(string $template, array $context = []): string
    {
        if (null === self::$kernel) {
            $kernel = new SluglineTestKernel('test', true);
            $kernel->boot();
            self::$kernel = $kernel;
        }
        /** @var Environment $twig */
        $twig = self::$kernel->getContainer()->get('test.service_container')->get('twig');

        return $twig->createTemplate($template)->render($context);
    }

    public function testScriptComponentRendersTheScreenplayWithCatalogReferences(): void
    {
        $html = $this->render('<twig:Slugline:Script :script="path" />', ['path' => self::DIR.'/iowa-state-capitol.fountain']);

        self::assertStringContainsString('class="slugline slugline-script"', $html);
        self::assertStringContainsString('<h1>Iowa&#039;s State Capitol</h1>', $html);
        self::assertStringContainsString('id="scene-01"', $html);
        self::assertStringContainsString('id="line-06c"', $html);
        self::assertStringContainsString('NARRATOR (V.O.)', $html);
        self::assertStringContainsString('/pct:3.5,52.7,13,4.3/full/0/default.jpg', $html, 'page crop from the media fragment');
        self::assertStringContainsString('class="slugline-quote"', $html);
        self::assertStringContainsString('chroniclingamerica.loc.gov', $html, 'cites link to catalog sources');
        self::assertStringContainsString('Willstone.gif', $html, 'portrait=yes shows the speaker portrait');
        self::assertStringNotContainsString(' missing"', $html, 'every reference resolves');
    }

    public function testScriptComponentHidesNotesAndSpokenOnRequest(): void
    {
        $path = self::DIR.'/iowa-state-capitol.fountain';
        $with = $this->render('<twig:Slugline:Script :script="path" />', ['path' => $path]);
        $without = $this->render('<twig:Slugline:Script :script="path" :spoken="false" :styles="false" />', ['path' => $path]);

        self::assertStringContainsString('slugline-spoken', $with);
        self::assertStringNotContainsString('slugline-spoken"', $without);
        self::assertStringNotContainsString('<style>', $without);
    }

    public function testCatalogComponentRendersAssetsCharactersAndSources(): void
    {
        $html = $this->render('<twig:Slugline:Catalog :catalog="path" />', ['path' => self::DIR.'/desmoines.assets.yaml']);

        self::assertStringContainsString('id="char-STONE"', $html);
        self::assertStringContainsString('Q2579829', $html);
        self::assertStringContainsString('id="asset-nit-1868-p3"', $html);
        self::assertStringContainsString('final voice:stone', $html);
        self::assertStringContainsString('id="source-I4"', $html);
    }

    public function testProjectComponentRendersEveryScriptAndTheCatalogOnce(): void
    {
        $html = $this->render('<twig:Slugline:Project :dir="dir" />', ['dir' => self::DIR]);

        self::assertStringContainsString('href="#script-iowa-state-capitol"', $html);
        self::assertStringContainsString('id="script-iowa-state-capitol"', $html);
        self::assertStringContainsString('id="slugline-catalog"', $html);
        self::assertSame(1, substr_count($html, '<style>'));
    }
}

final class SluglineTestKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        return [new FrameworkBundle(), new TwigBundle(), new TwigComponentBundle(), new SurvosKitBundle(), new SurvosSluglineBundle()];
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', ['test' => true, 'secret' => 'x', 'http_method_override' => false]);
        $container->extension('twig_component', ['anonymous_template_directory' => 'components/', 'defaults' => ['App\\Twig\\Components\\' => 'components/']]);
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir().'/slugline-bundle-test/'.spl_object_id($this);
    }

    public function getLogDir(): string
    {
        return $this->getCacheDir();
    }

    public function getProjectDir(): string
    {
        return \dirname(__DIR__, 2);
    }
}
