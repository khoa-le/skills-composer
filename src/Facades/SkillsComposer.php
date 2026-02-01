<?php

namespace KhoaLe\SkillsComposer\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array discoverSkills(string $projectRoot = null)
 * @method static array createSymlinks(array $skills, bool $dryRun = false, bool $force = false, string $projectRoot = null)
 * @method static array cleanSymlinks(bool $dryRun = false, string $projectRoot = null)
 * @method static array listSkills(string $projectRoot = null)
 *
 * @see \KhoaLe\SkillsComposer\Services\SkillsComposerService
 */
class SkillsComposer extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'skills-composer';
    }
}
