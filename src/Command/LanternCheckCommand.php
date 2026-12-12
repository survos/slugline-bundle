<?php

declare(strict_types=1);

namespace Survos\SluglineBundle\Command;

use Survos\Slugline\Lantern\CatalogKeys;
use Survos\Slugline\Lantern\Lantern;
use Survos\Slugline\Lantern\Script;
use Survos\Slugline\Lantern\Site;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Check Lantern files: well-formed, valid against the schema, in the saved layout, and (with --catalog) every
 * relation names something the catalog has. Errors come with line numbers.
 *
 *   bin/console lantern:check scripts/*.lantern.xml --catalog=data/staying-rural --site=index.xml
 */
#[AsCommand('lantern:check', 'Validate Lantern files and check their relations against a catalog')]
final class LanternCheckCommand
{
    /** @param list<string> $files */
    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Lantern files (.lantern.xml)')]
        array $files,
        #[Option('An OMC catalog directory to resolve relations against')]
        ?string $catalog = null,
        #[Option('A site manifest (index.xml): its scripts resolve script: links')]
        ?string $site = null,
    ): int {
        $known = null === $catalog ? null : CatalogKeys::fromOmc($catalog);
        if (null !== $known && null !== $site) {
            $manifest = Lantern::read((string) file_get_contents($site));
            $known['script'] = $manifest instanceof Site ? CatalogKeys::scripts($manifest) : [];
        }
        $failed = 0;
        foreach ($files as $file) {
            $xml = (string) @file_get_contents($file);
            $problems = Lantern::validate($xml);
            if ([] === $problems) {
                $doc = Lantern::read($xml);
                if (!Lantern::isFormatted($xml)) {
                    $problems[] = 'not in the saved layout (lantern:format fixes it)';
                }
                if (null !== $known && $doc instanceof Script) {
                    array_push($problems, ...Lantern::unresolved($doc, $known));
                }
            }
            if ([] === $problems) {
                $io->writeln("<info>ok</info> $file");
                continue;
            }
            ++$failed;
            $io->writeln("<error>$file</error>");
            foreach ($problems as $p) {
                $io->writeln("  $p");
            }
        }

        return $failed ? Command::FAILURE : Command::SUCCESS;
    }
}
