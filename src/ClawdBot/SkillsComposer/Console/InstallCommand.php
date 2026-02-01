<?php

namespace ClawdBot\SkillsComposer\Console;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class InstallCommand extends Command
{
    protected static $defaultName = 'install';

    protected function configure()
    {
        $this->setDescription('Installs agent skills from Composer packages.');
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $output->writeln('Executing install command...');
        // TODO: Implement installation logic
        return Command::SUCCESS;
    }
}
