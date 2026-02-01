<?php

namespace KhoaLe\SkillsComposer\Commands;

use Illuminate\Console\Command;
use KhoaLe\SkillsComposer\Services\SkillsComposerService;

class InstallCommand extends Command
{
    protected $signature = 'skills:install {--dry-run|d : Show what would be done without making changes} {--force|f : Overwrite existing symlinks}';
    protected $description = 'Discover and symlink skills from vendor packages';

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
        }

        $this->info(sprintf('Found %d skill(s) to install:\n', count($skills)));
        foreach ($skills as $skill) {
            $this->line(sprintf('  • <fg=cyan>%s/%s: %s</>', $skill['vendor'], $skill['package'], $skill['name']));
        }
        $this->line('');

        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');

        $result = $this->skillsComposerService->createSymlinks($skills, $dryRun, $force, $projectRoot);

        $this->line('');
        $this->info(sprintf('✓ Created: %d', $result['created']));
        if ($result['skipped'] > 0) {
            $this->warn(sprintf('  Skipped: %d', $result['skipped']));
        }
        if ($result['errors'] > 0) {
            $this->error(sprintf('  Errors: %d', $result['errors']));
        }

        return Command::SUCCESS;
    }
}
