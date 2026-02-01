<?php

namespace KhoaLe\SkillsComposer;

use Illuminate\Support\ServiceProvider;
use KhoaLe\SkillsComposer\Commands\CleanCommand;
use KhoaLe\SkillsComposer\Commands\DiscoverCommand;
use KhoaLe\SkillsComposer\Commands\InstallCommand;
use KhoaLe\SkillsComposer\Commands\ListCommand;
use KhoaLe\SkillsComposer\Services\SkillsComposerService;

class SkillsComposerServiceProvider extends ServiceProvider
{
    public function boot()
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/skills-composer.php' => config_path('skills-composer.php'),
            ], 'skills-composer-config');

            $this->commands([
                InstallCommand::class,
                ListCommand::class,
                CleanCommand::class,
                DiscoverCommand::class,
            ]);
        }
    }

    public function register()
    {
        $this->mergeConfigFrom(__DIR__.'/../config/skills-composer.php', 'skills-composer');

        $this->app->singleton('skills-composer', function ($app) {
            return new SkillsComposerService(
                config('skills-composer.skills_dir', 'skills'),
                config('skills-composer.vendor_dir', 'vendor'),
                config('skills-composer.skill_prefix', 'composer'),
                base_path()
            );
        });
    }
}
