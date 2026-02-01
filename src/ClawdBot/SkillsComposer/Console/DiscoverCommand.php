<?php

namespace ClawdBot\SkillsComposer\Console;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class DiscoverCommand extends Command
{
    protected static $defaultName = 'discover';

    protected function configure()
    {
        $this->setDescription('Discovers available agent skills.');
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $output->writeln('Executing discover command...');
        // TODO: Implement discovery logic
        return Command::SUCCESS;
    }
}
