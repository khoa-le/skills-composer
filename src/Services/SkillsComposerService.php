<?php

namespace KhoaLe\SkillsComposer\Services;

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;

class SkillsComposerService
{
    protected string $skillsDir;
    protected string $vendorDir;
    protected string $skillPrefix;
    protected string $defaultProjectRoot;
    protected Filesystem $files;

    public function __construct(string $skillsDir, string $vendorDir, string $skillPrefix, string $defaultProjectRoot)
    {
        $this->skillsDir = $skillsDir;
        $this->vendorDir = $vendorDir;
        $this->skillPrefix = $skillPrefix;
        $this->defaultProjectRoot = $defaultProjectRoot;
        $this->files = new Filesystem();
    }

    /**
     * Get relative path between two directories.
     */
    protected function getRelativePath(string $from, string $to): string
    {
        $from = rtrim($from, '/');
        $to = rtrim($to, '/');
        
        $fromParts = explode('/', $from);
        $toParts = explode('/', $to);
        
        // Find common prefix
        $commonLength = 0;
        $minLength = min(count($fromParts), count($toParts));
        
        for ($i = 0; $i < $minLength; $i++) {
            if ($fromParts[$i] === $toParts[$i]) {
                $commonLength++;
            } else {
                break;
            }
        }
        
        // Build relative path
        $upCount = count($fromParts) - $commonLength;
        $relativeParts = array_slice($toParts, $commonLength);
        
        $result = str_repeat('../', $upCount) . implode('/', $relativeParts);
        
        return $result ?: '.';
    }

    /**
     * Finds the project root by looking for composer.json in parent directories.
     */
    public function findProjectRoot(string $startDir = null): ?string
    {
        $currentDir = $startDir ?: $this->defaultProjectRoot;

        while (strlen($currentDir) > 1 && $currentDir !== '/') {
            if ($this->files->exists($currentDir . '/composer.json')) {
                return $currentDir;
            }
            $parentDir = dirname($currentDir);
            if ($parentDir === $currentDir) break; // Reached root without finding
            $currentDir = $parentDir;
        }
        return null;
    }

    /**
     * Discovers skills in vendor packages.
     * Returns an array of skill objects.
     */
    public function discoverSkills(string $projectRoot = null): array
    {
        $projectRoot = $projectRoot ?: $this->findProjectRoot();
        if (!$projectRoot) {
            return [];
        }

        $vendorPath = $projectRoot . '/' . $this->vendorDir;
        $skills = [];

        if (!$this->files->exists($vendorPath)) {
            return $skills;
        }

        $finder = new Finder();
        $finder->directories()->in($vendorPath)->depth('< 2'); // vendor/{vendor}/{package}

        foreach ($finder as $packageDir) {
            $packagePath = $packageDir->getRealPath();
            $skillsPath = $packagePath . '/skills';

            if ($this->files->isDirectory($skillsPath)) {
                $skillFinder = new Finder();
                $skillFinder->directories()->in($skillsPath)->depth('== 0'); // skills/{skill_name}

                foreach ($skillFinder as $skillDir) {
                    $skillPath = $skillDir->getRealPath();
                    $skillMdPath = $skillPath . '/SKILL.md';

                    if ($this->files->exists($skillMdPath)) {
                        // Extract vendor and package names
                        $relativePath = str_replace($vendorPath . '/', '', $packagePath);
                        list($vendor, $package) = explode('/', $relativePath, 2);

                        $skills[] = [
                            'vendor' => $vendor,
                            'package' => $package,
                            'name' => $skillDir->getFilename(),
                            'sourcePath' => $skillPath,
                            'skillMdPath' => $skillMdPath,
                            'targetLinkName' => sprintf(
                                '%s-%s-%s-%s',
                                $this->skillPrefix,
                                $vendor,
                                $package,
                                $skillDir->getFilename()
                            ),
                        ];
                    }
                }
            }
        }

        return $skills;
    }

    /**
     * Creates symlinks for discovered skills.
     */
    public function createSymlinks(array $skills, bool $dryRun = false, bool $force = false, string $projectRoot = null): array
    {
        $projectRoot = $projectRoot ?: $this->findProjectRoot();
        if (!$projectRoot) {
            return ['created' => 0, 'skipped' => 0, 'errors' => 0];
        }

        $skillsDir = $projectRoot . '/' . $this->skillsDir;

        if (!$dryRun && !$this->files->isDirectory($skillsDir)) {
            $this->files->makeDirectory($skillsDir, 0755, true);
            // Output: log(`Created directory: ${skillsDir}`, 'green');
        }

        $created = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($skills as $skill) {
            $targetPath = $skillsDir . '/' . $skill['targetLinkName'];

            if ($this->files->exists($targetPath)) {
                if (is_link($targetPath) && !$force) {
                    $skipped++;
                    continue; // Skip if symlink exists and not forced
                }

                if (!$dryRun) {
                    $this->files->delete($targetPath); // Remove existing link/file if forcing
                }
            }

            if ($dryRun) {
                $created++; // Count for dry run output
            } else {
                try {
                    $relativeSourcePath = $this->getRelativePath($skillsDir, $skill['sourcePath']);
                    error_log("Attempting to symlink: {$relativeSourcePath} -> {$targetPath}");
                    symlink($relativeSourcePath, $targetPath);
                    // Note: PHP's link creates hard links on Windows by default, symlink for directories.
                    // For cross-platform, `symlink` with third arg 'directory' is better, but Filesystem does not expose it directly.
                    // Assuming `link` works for symlinks here or platform handles it.
                    $created++;
                } catch (\Exception $e) {
                    error_log("Error creating symlink: {$e->getMessage()}");
                    $errors++;
                }
            }
        }

        return compact('created', 'skipped', 'errors');
    }

    /**
     * Cleans up skill symlinks.
     */
    public function cleanSymlinks(bool $dryRun = false, string $projectRoot = null): array
    {
        $projectRoot = $projectRoot ?: $this->findProjectRoot();
        if (!$projectRoot) {
            return ['removed' => 0];
        }

        $skillsDir = $projectRoot . '/' . $this->skillsDir;

        if (!$this->files->isDirectory($skillsDir)) {
            return ['removed' => 0];
        }

        $removed = 0;
        $entries = glob($skillsDir . '/*');

        foreach ($entries as $entry) {
            $filename = basename($entry);
            if (is_link($entry) && str_starts_with($filename, $this->skillPrefix . '-')) {
                if ($dryRun) {
                    $removed++;
                } else {
                    try {
                        $this->files->delete($entry);
                        $removed++;
                    } catch (\Exception $e) {
                        // Output: log(`Error removing ${file->getFilename()}: ${e->getMessage()}`, 'red');
                    }
                }
            }
        }

        return compact('removed');
    }

    /**
     * Lists currently symlinked skills.
     */
    public function listSkills(string $projectRoot = null): array
    {
        $projectRoot = $projectRoot ?: $this->findProjectRoot();
        if (!$projectRoot) {
            return [];
        }

        $skillsDir = $projectRoot . '/' . $this->skillsDir;

        if (!$this->files->isDirectory($skillsDir)) {
            return [];
        }

        $listedSkills = [];
        $entries = glob($skillsDir . '/*');

        foreach ($entries as $entry) {
            $filename = basename($entry);
            if (is_link($entry) && str_starts_with($filename, $this->skillPrefix . '-')) {
                try {
                    $realPath = readlink($entry);
                    $listedSkills[] = [
                        'name' => $filename,
                        'target' => $realPath,
                    ];
                } catch (\Exception $e) {
                    // Handle error reading symlink, e.g., broken link
                }
            }
        }

        return $listedSkills;
    }

    /**
     * Detect existing agent directories (.claude, .codex, .cursor, etc.)
     */
    public function detectAgentDirectories(string $projectRoot = null, array $agentDirs = []): array
    {
        $projectRoot = $projectRoot ?: $this->findProjectRoot();
        if (!$projectRoot) {
            return [];
        }

        $defaultAgentDirs = [
            '.claude' => 'Claude Code',
            '.codex' => 'GitHub Codex',
            '.cursor' => 'Cursor IDE',
            '.github/copilot' => 'GitHub Copilot',
        ];

        $agents = $agentDirs ?: $defaultAgentDirs;
        $detected = [];

        foreach ($agents as $dir => $name) {
            $fullPath = $projectRoot . '/' . $dir;
            if ($this->files->isDirectory($fullPath)) {
                $detected[$dir] = [
                    'name' => $name,
                    'path' => $fullPath,
                    'exists' => true,
                ];
            }
        }

        return $detected;
    }

    /**
     * Install skills to agent directories
     */
    public function installToAgentDirectories(array $skills, array $agentDirs, bool $dryRun = false, bool $force = false, string $projectRoot = null): array
    {
        $projectRoot = $projectRoot ?: $this->findProjectRoot();
        $results = [];

        foreach ($agentDirs as $dir => $info) {
            $results[$dir] = [
                'name' => $info['name'],
                'created' => 0,
                'skipped' => 0,
                'errors' => 0,
            ];

            $agentSkillsDir = $info['path'] . '/skills';

            // Create agent skills directory if needed
            if (!$dryRun && !$this->files->isDirectory($agentSkillsDir)) {
                $this->files->makeDirectory($agentSkillsDir, 0755, true);
            }

            foreach ($skills as $skill) {
                $targetPath = $agentSkillsDir . '/' . $skill['targetLinkName'];

                if ($this->files->exists($targetPath)) {
                    if (is_link($targetPath) && !$force) {
                        $results[$dir]['skipped']++;
                        continue;
                    }
                    if (!$dryRun) {
                        $this->files->delete($targetPath);
                    }
                }

                if ($dryRun) {
                    $results[$dir]['created']++;
                } else {
                    try {
                        $relativeSourcePath = $this->getRelativePath($agentSkillsDir, $skill['sourcePath']);
                        symlink($relativeSourcePath, $targetPath);
                        $results[$dir]['created']++;
                    } catch (\Exception $e) {
                        $results[$dir]['errors']++;
                    }
                }
            }
        }

        return $results;
    }

    /**
     * Create agent directory if it doesn't exist
     */
    public function createAgentDirectory(string $dir, string $projectRoot = null): bool
    {
        $projectRoot = $projectRoot ?: $this->findProjectRoot();
        if (!$projectRoot) {
            return false;
        }

        $fullPath = $projectRoot . '/' . $dir;

        if ($this->files->isDirectory($fullPath)) {
            return true; // Already exists
        }

        try {
            $this->files->makeDirectory($fullPath, 0755, true);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get available agent directory options
     */
    public function getAgentOptions(): array
    {
        return [
            '.claude' => [
                'name' => 'Claude Code',
                'description' => 'For Claude Code agent (.claude/)',
            ],
            '.codex' => [
                'name' => 'GitHub Codex',
                'description' => 'For GitHub Codex/Copilot (.codex/)',
            ],
            '.cursor' => [
                'name' => 'Cursor IDE',
                'description' => 'For Cursor editor (.cursor/)',
            ],
            '.github/copilot' => [
                'name' => 'GitHub Copilot',
                'description' => 'For GitHub Copilot (.github/copilot/)',
            ],
        ];
    }
}
