# Laravel Package Development

Best practices and guidelines for developing Laravel packages following Spatie's skeleton structure.

## Overview

This skill provides guidance on creating professional Laravel packages with:
- Proper structure following Spatie's skeleton
- Service providers and facades
- Configuration and migrations
- Testing with Orchestra Testbench
- Publishing to Packagist

## Package Structure

```
my-laravel-package/
├── config/
│   └── my-package.php          # Configuration file
├── database/
│   └── migrations/             # Database migrations
├── resources/
│   └── views/                  # Blade templates
├── src/
│   ├── Commands/               # Artisan commands
│   ├── Facades/                # Laravel facades
│   ├── Models/                 # Eloquent models
│   ├── Services/               # Business logic
│   ├── MyPackageServiceProvider.php
│   └── MyPackage.php           # Main class
├── tests/                      # PHPUnit tests
├── .gitattributes
├── .gitignore
├── CHANGELOG.md
├── composer.json
├── LICENSE.md
├── phpunit.xml.dist
└── README.md
```

## composer.json Template

```json
{
    "name": "vendor/laravel-package-name",
    "description": "A Laravel package for ...",
    "keywords": ["laravel", "package"],
    "homepage": "https://github.com/vendor/package",
    "license": "MIT",
    "authors": [
        {
            "name": "Your Name",
            "email": "you@example.com",
            "role": "Developer"
        }
    ],
    "require": {
        "php": "^8.2",
        "illuminate/contracts": "^10.0||^11.0"
    },
    "require-dev": {
        "orchestra/testbench": "^8.0||^9.0",
        "phpunit/phpunit": "^10.0"
    },
    "autoload": {
        "psr-4": {
            "Vendor\\PackageName\\": "src/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "Vendor\\PackageName\\Tests\\": "tests/"
        }
    },
    "extra": {
        "laravel": {
            "providers": [
                "Vendor\\PackageName\\PackageNameServiceProvider"
            ],
            "aliases": {
                "PackageName": "Vendor\\PackageName\\Facades\\PackageName"
            }
        }
    }
}
```

## Service Provider Structure

```php
<?php

namespace Vendor\PackageName;

use Illuminate\Support\ServiceProvider;

class PackageNameServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/my-package.php', 
            'my-package'
        );
        
        $this->app->singleton(PackageName::class, function ($app) {
            return new PackageName($app['config']['my-package']);
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            // Publish config
            $this->publishes([
                __DIR__.'/../config/my-package.php' => config_path('my-package.php'),
            ], 'my-package-config');
            
            // Publish migrations
            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'my-package-migrations');
            
            // Load migrations
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
            
            // Register commands
            $this->commands([
                Commands\MyCommand::class,
            ]);
        }
        
        // Load views
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'my-package');
    }
}
```

## Facade Pattern

```php
<?php

namespace Vendor\PackageName\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static mixed doSomething()
 * @see \Vendor\PackageName\PackageName
 */
class PackageName extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Vendor\PackageName\PackageName::class;
    }
}
```

## Testing with Orchestra Testbench

```php
<?php

namespace Vendor\PackageName\Tests;

use Orchestra\Testbench\TestCase;
use Vendor\PackageName\PackageNameServiceProvider;

abstract class TestCase extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            PackageNameServiceProvider::class,
        ];
    }
    
    protected function getPackageAliases($app): array
    {
        return [
            'PackageName' => \Vendor\PackageName\Facades\PackageName::class,
        ];
    }
}
```

## Artisan Command Template

```php
<?php

namespace Vendor\PackageName\Commands;

use Illuminate\Console\Command;

class MyCommand extends Command
{
    protected $signature = 'package:action {name}';
    protected $description = 'Description of command';

    public function handle(): int
    {
        $name = $this->argument('name');
        
        $this->info("Processing: {$name}");
        
        // Your logic here
        
        $this->info('Done!');
        return self::SUCCESS;
    }
}
```

## Development Workflow

### 1. Create Package Skeleton
```bash
composer init
mkdir -p src config database/migrations resources/views tests
```

### 2. Setup Testing
```bash
composer require --dev orchestra/testbench phpunit/phpunit
./vendor/bin/phpunit --init
```

### 3. Development
- Write code in `src/`
- Add tests in `tests/`
- Update `CHANGELOG.md`

### 4. Testing
```bash
composer test
composer test-coverage
```

### 5. Publishing
1. Push to GitHub
2. Create release
3. Submit to Packagist

## Best Practices

- Follow PSR-12 coding standards
- Use type hints and return types
- Write comprehensive tests (aim for 80%+ coverage)
- Document all public methods
- Keep backward compatibility when possible
- Use semantic versioning
- Maintain CHANGELOG.md

## Resources

- Spatie Package Skeleton: https://github.com/spatie/package-skeleton-laravel
- Laravel Package Development Docs: https://laravel.com/docs/packages
- Orchestra Testbench: https://orchestraplatform.com/docs/testbench
