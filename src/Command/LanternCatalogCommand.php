<?php

declare(strict_types=1);

namespace Survos\SluglineBundle\Command;

use Survos\Slugline\Lantern\Lantern;
use Survos\Slugline\Lantern\OmcToLantern;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * The Lantern catalog view of an OMC catalog directory: the characters, places, sources, pictures and sounds
 * a script's relations point to, keyed as the script names them.
 *
 *   bin/console lantern:catalog data/staying-rural staying-rural "Rappahannock County" catalog/staying-rural.lantern.xml
 */
#[AsCommand('lantern:catalog', 'Write a Lantern catalog from an OMC catalog directory')]
final class LanternCatalogCommand
{
    public function __invoke(
        SymfonyStyle $io,
        #[Argument('The OMC catalog directory (its *.json files)')]
        string $omc,
        #[Argument('The catalog id scripts name in assets=')]
        string $id,
        #[Argument('The catalog title')]
        string $title,
        #[Argument('Where to write it (default: standard output)')]
        ?string $output = null,
    ): int {
        if (!is_dir($omc)) {
            $io->error("No such directory: $omc");

            return Command::FAILURE;
        }
        $catalog = (new OmcToLantern())->catalog($omc, $id, $title);
        $xml = Lantern::write($catalog);
        if (null === $output) {
            $io->write($xml, false, SymfonyStyle::OUTPUT_RAW);

            return Command::SUCCESS;
        }
        file_put_contents($output, $xml);
        $io->writeln(sprintf('wrote %s: %d entries', $output, \count($catalog->entries)));

        return Command::SUCCESS;
    }
}
