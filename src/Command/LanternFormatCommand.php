<?php

declare(strict_types=1);

namespace Survos\SluglineBundle\Command;

use Survos\Slugline\Lantern\Lantern;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Rewrite Lantern files in the saved layout: two-space indent, one sentence per line, attributes in class order.
 * With --check nothing is written, and the command fails if any file would change (for hooks and CI).
 */
#[AsCommand('lantern:format', 'Rewrite Lantern files in the saved layout, or check that they are')]
final class LanternFormatCommand
{
    /** @param list<string> $files */
    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Lantern files (.lantern.xml)')]
        array $files,
        #[Option('Change nothing; fail if a file is not in the saved layout')]
        bool $check = false,
    ): int {
        $failed = 0;
        foreach ($files as $file) {
            $xml = (string) @file_get_contents($file);
            if ([] !== $errors = Lantern::validate($xml)) {
                $io->writeln("<error>$file</error> ".$errors[0]);
                ++$failed;
                continue;
            }
            $formatted = Lantern::write(Lantern::read($xml));
            if ($formatted === $xml) {
                continue;
            }
            if ($check) {
                $io->writeln("not formatted: $file");
                ++$failed;
            } else {
                file_put_contents($file, $formatted);
                $io->writeln("formatted $file");
            }
        }

        return $failed ? Command::FAILURE : Command::SUCCESS;
    }
}
