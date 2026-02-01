<?php

namespace KhoaLe\SkillsComposer\Commands;

use Illuminate\Console\Command;
use KhoaLe\SkillsComposer\Services\SkillsComposerService;

class DiscoverCommand extends Command
{
    protected $signature = 'skills:discover';
    protected $description = 'Show what skills would be installed (without symlinking)';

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
        $this->comment('Discovering skills in vendor packages...');

        $skills = $this->skillsComposerService->discoverSkills($projectRoot);

        if (empty($skills)) {
            $this->warn('No skills found in vendor packages.');
            return Command::SUCCESS;
        } else {
            $this->info(sprintf('Found %d skill(s):\n', count($skills)));
            foreach ($skills as $skill) {
                $this->line(sprintf('  📦 <fg=cyan>%s/%s/%s</>', $skill['vendor'], $skill['package'], $skill['name']));
                $this->line(sprintf('     Path: %s', $skill['sourcePath']));
            }
        }

        return Command::SUCCESS;
    }
}
