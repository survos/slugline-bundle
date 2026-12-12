<?php

declare(strict_types=1);

namespace Survos\SluglineBundle\Command;

use Survos\Slugline\Lantern\FountainToLantern;
use Survos\Slugline\Lantern\Lantern;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Convert annotated Fountain to Lantern. What Lantern has no place for is listed, never dropped silently.
 *
 *   bin/console lantern:convert data/originals/staying-rural.fountain
 *   bin/console lantern:convert big-fish.fountain out/big-fish.lantern.xml --report
 */
#[AsCommand('lantern:convert', 'Convert an annotated Fountain script to Lantern XML')]
final class LanternConvertCommand
{
    public function __invoke(
        SymfonyStyle $io,
        #[Argument('The .fountain file')]
        string $fountain,
        #[Argument('Where to write the .lantern.xml (default: beside the Fountain file)')]
        ?string $output = null,
        #[Option('The script\'s assets catalog id, when the title page has no Assets: line (default: the file name)')]
        ?string $assets = null,
        #[Option('Also write a .report.json beside the output: counts, schema errors, what was left out')]
        bool $report = false,
    ): int {
        if (!is_file($fountain)) {
            $io->error("No such file: $fountain");

            return Command::FAILURE;
        }
        $name = basename($fountain, '.fountain');
        $output ??= \dirname($fountain).'/'.$name.Lantern::EXTENSION;
        $assets ??= strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', $name));

        $conversion = (new FountainToLantern())->convertString((string) file_get_contents($fountain), $assets);
        $xml = Lantern::write($conversion->script);
        file_put_contents($output, $xml);
        $errors = Lantern::validate($xml);
        $stable = Lantern::isFormatted($xml);

        $scenes = iterator_to_array($conversion->script->scenes(), false);
        $io->writeln(sprintf('<info>%s</info>: %d scenes, %d items, %d lines', $output, \count($scenes), array_sum(array_map(fn ($s) => \count($s->items), $scenes)), substr_count($xml, "\n")));
        foreach ($conversion->summary() as $what => ['count' => $n, 'eg' => $eg]) {
            $io->writeln(sprintf('  left out %3d× %s  <comment>(%s)</comment>', $n, $what, implode(', ', $eg)));
        }
        if ($report) {
            file_put_contents(preg_replace('/\.lantern\.xml$/', '', $output).'.report.json', json_encode([
                'file' => $name, 'scenes' => \count($scenes), 'valid' => [] === $errors, 'errors' => \array_slice($errors, 0, 6),
                'stable' => $stable, 'lost' => $conversion->summary(),
            ], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE)."\n");
        }
        if ([] !== $errors || !$stable) {
            $io->error(array_merge(\array_slice($errors, 0, 6), $stable ? [] : ['write, read, write is not byte-identical']));

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
