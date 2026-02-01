<?php

namespace ClawdBot\SkillsComposer\Console;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class CleanCommand extends Command
{
    protected static $defaultName = 'clean';

    protected function configure()
    {
        $this->setDescription('Cleans up agent skill caches and unused files.');
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $output->writeln('Executing clean command...');
        // TODO: Implement cleanup logic
        return Command::SUCCESS;
    }
}
