<?php

namespace ClawdBot\SkillsComposer\Console;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ListCommand extends Command
{
    protected static $defaultName = 'list';

    protected function configure()
    {
        $this->setDescription('Lists installed agent skills.');
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $output->writeln('Executing list command...');
        // TODO: Implement listing logic
        return Command::SUCCESS;
    }
}
