<?php

namespace ClawdBot\SkillsComposer\Console;

use Symfony\Component\Console\Application as BaseApplication;

class Application extends BaseApplication
{
    public function __construct()
    {
        parent::__construct('Skills Composer', '1.0.0');

        $this->add(new InstallCommand());
        $this->add(new DiscoverCommand());
        $this->add(new ListCommand());
        $this->add(new CleanCommand());
    }
}
