<?php

declare(strict_types=1);

namespace Survos\SluglineBundle\Tests;

use PHPUnit\Framework\TestCase;
use Survos\SluglineBundle\Command\LanternCatalogCommand;
use Survos\SluglineBundle\Command\LanternCheckCommand;
use Survos\SluglineBundle\Command\LanternConvertCommand;
use Survos\SluglineBundle\Command\LanternFormatCommand;
use Survos\SluglineBundle\Command\LanternSchemaCommand;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/** The lantern:* commands, run on a temporary copy of the library's fixtures. */
final class LanternCommandsTest extends TestCase
{
    private const string FIXTURES = __DIR__.'/../../../lib/slugline/tests/fixtures';

    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/lantern-'.bin2hex(random_bytes(4));
        mkdir($this->dir);
        foreach (glob(self::FIXTURES.'/lantern/*.xml') ?: [] as $f) {
            copy($f, $this->dir.'/'.basename($f));
        }
        copy(self::FIXTURES.'/christmas-facing-west-film.fountain', $this->dir.'/film.fountain');
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir.'/*') ?: []);
        rmdir($this->dir);
    }

    private function tester(string $name): CommandTester
    {
        $app = new Application();
        foreach ([new LanternConvertCommand(), new LanternFormatCommand(), new LanternSchemaCommand(), new LanternCatalogCommand(), new LanternCheckCommand()] as $c) {
            $app->addCommand($c);
        }

        return new CommandTester($app->find($name));
    }

    public function testConvertWritesValidLanternAndAReport(): void
    {
        $t = $this->tester('lantern:convert');
        $t->execute(['fountain' => $this->dir.'/film.fountain', '--report' => true]);

        self::assertSame(Command::SUCCESS, $t->getStatusCode(), $t->getDisplay());
        self::assertFileExists($this->dir.'/film.lantern.xml');
        $report = json_decode((string) file_get_contents($this->dir.'/film.report.json'), true);
        self::assertTrue($report['valid']);
        self::assertTrue($report['stable']);
        self::assertStringContainsString('belongs in the catalog', $t->getDisplay());
    }

    public function testFormatCheckFailsOnAFileOutOfLayoutAndFormatFixesIt(): void
    {
        $file = $this->dir.'/staying-rural.lantern.xml';
        file_put_contents($file, preg_replace("/\n +<scene/", "\n<scene", (string) file_get_contents($file), 1));

        $check = $this->tester('lantern:format');
        $check->execute(['files' => [$file], '--check' => true]);
        self::assertSame(Command::FAILURE, $check->getStatusCode());

        $this->tester('lantern:format')->execute(['files' => [$file]]);
        self::assertSame((string) file_get_contents(self::FIXTURES.'/lantern/staying-rural.lantern.xml'), (string) file_get_contents($file));
    }

    public function testCheckReportsRelationsTheCatalogLacks(): void
    {
        $t = $this->tester('lantern:check');
        $t->execute(['files' => [$this->dir.'/christmas-facing-west.lantern.xml'], '--catalog' => self::FIXTURES.'/omc-xmas']);

        self::assertSame(Command::FAILURE, $t->getStatusCode());
        self::assertStringContainsString('mus:theme is not in the catalog', $t->getDisplay());
    }

    public function testCheckPassesValidFilesWithoutACatalog(): void
    {
        $t = $this->tester('lantern:check');
        $t->execute(['files' => glob($this->dir.'/*.xml')]);

        self::assertSame(Command::SUCCESS, $t->getStatusCode(), $t->getDisplay());
    }

    public function testSchemaAndCatalogWriteFiles(): void
    {
        $this->tester('lantern:schema')->execute(['output' => $this->dir.'/lantern-1.rng']);
        self::assertStringContainsString('<grammar', (string) file_get_contents($this->dir.'/lantern-1.rng'));

        $t = $this->tester('lantern:catalog');
        $t->execute(['omc' => self::FIXTURES.'/omc-xmas', 'id' => 'xmas', 'title' => 'Christmas, Facing West', 'output' => $this->dir.'/cat.lantern.xml']);
        self::assertSame(Command::SUCCESS, $t->getStatusCode());
        self::assertStringContainsString('<catalog ', (string) file_get_contents($this->dir.'/cat.lantern.xml'));
        unlink($this->dir.'/lantern-1.rng');
    }
}
