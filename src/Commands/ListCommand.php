<?php

namespace KhoaLe\SkillsComposer\Commands;

use Illuminate\Console\Command;
use KhoaLe\SkillsComposer\Services\SkillsComposerService;

class ListCommand extends Command
{
    protected $signature = 'skills:list';
    protected $description = 'List all symlinked composer skills';

    protected SkillsComposerService $skillsComposerService;

    public function __construct(SkillsComposerService $skillsComposerService)
    {
        parent::__construct();
        $this->skillsComposerService = $skillsComposerService;
    }

    public function handle(): int
    {
        $projectRoot = $this->skillsComposerService->findProjectRoot();
        if (!$projectRoot) {
            $this->error('Error: Could not find composer.json. Make sure you\'re in a Composer project.');
            return Command::FAILURE;
        }

        $this->info(sprintf('Working in: %s\n', $projectRoot));

        $skills = $this->skillsComposerService->listSkills($projectRoot);

        if (empty($skills)) {
            $this->warn('No composer skills found.');
            return Command::SUCCESS;
        }

        $this->info(sprintf('\nFound %d composer skill(s):\n', count($skills)));

        foreach ($skills as $skill) {
            $this->line(sprintf('  📦 <fg=cyan>%s</>', $skill['name']));
            $this->line(sprintf('     └─> %s\n', $skill['target']));
        }

        return Command::SUCCESS;
    }
}
