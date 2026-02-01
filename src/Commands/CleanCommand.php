<?php

namespace KhoaLe\SkillsComposer\Commands;

use Illuminate\Console\Command;
use KhoaLe\SkillsComposer\Services\SkillsComposerService;

class CleanCommand extends Command
{
    protected $signature = 'skills:clean {--dry-run|d : Show what would be done without making changes}';
    protected $description = 'Remove all composer skill symlinks';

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
        $this->comment('Cleaning up skill symlinks...');

        $dryRun = (bool) $this->option('dry-run');

        $result = $this->skillsComposerService->cleanSymlinks($dryRun, $projectRoot);

        $this->line('');
        $this->info(sprintf('✓ Removed: %d symlink(s)', $result['removed']));

        return Command::SUCCESS;
    }
}
