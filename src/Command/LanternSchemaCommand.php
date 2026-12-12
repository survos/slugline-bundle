<?php

declare(strict_types=1);

namespace Survos\SluglineBundle\Command;

use Survos\Slugline\Lantern\Lantern;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/** The RelaxNG grammar for Lantern (scripts, catalogs, site manifests), generated from the PHP classes. */
#[AsCommand('lantern:schema', 'Write the Lantern RelaxNG schema generated from the classes')]
final class LanternSchemaCommand
{
    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Where to write it (default: standard output)')]
        ?string $output = null,
    ): int {
        if (null === $output) {
            $io->write(Lantern::schema(), false, SymfonyStyle::OUTPUT_RAW);

            return Command::SUCCESS;
        }
        file_put_contents($output, Lantern::schema());
        $io->writeln("wrote $output");

        return Command::SUCCESS;
    }
}
