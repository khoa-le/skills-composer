# Using Skills Composer

Learn how to use the skills-composer tool to manage agent skills in your Laravel projects.

## Overview

Skills Composer is a CLI tool that discovers and manages agent skills shipped inside Composer packages. It creates symlinks from vendor packages to your project's `skills/` directory.

## Installation

### Global Installation
```bash
composer global require khoa-le/skills-composer
```

### Per-Project Installation
```bash
composer require --dev khoa-le/skills-composer
```

## Available Commands

### Discover Skills
Show what skills are available in vendor packages without installing:
```bash
skills-composer discover
```

### Install Skills
Create symlinks for all discovered skills:
```bash
skills-composer install
```

Options:
- `--dry-run` or `-d`: Preview what would be installed
- `--force` or `-f`: Overwrite existing symlinks

### List Installed Skills
Show all currently symlinked skills:
```bash
skills-composer list
```

### Clean Skills
Remove all skill symlinks:
```bash
skills-composer clean
```

## Laravel Integration

### Artisan Commands
When using the Laravel package, you can use Artisan:

```bash
php artisan skills:discover
php artisan skills:install
php artisan skills:list
php artisan skills:clean
```

### Facade Usage
```php
use KhoaLe\SkillsComposer\Facades\SkillsComposer;

// Discover skills
$skills = SkillsComposer::discover();

// Install skills
$result = SkillsComposer::install();

// List installed
$installed = SkillsComposer::list();

// Clean symlinks
$result = SkillsComposer::clean();
```

## Configuration

Publish the config file:
```bash
php artisan vendor:publish --tag=skills-composer-config
```

Config options in `config/skills-composer.php`:
```php
return [
    'skills_directory' => 'skills',
    'vendor_directory' => 'vendor',
    'skill_prefix' => 'composer',
];
```

## How It Works

1. **Discovery**: Scans `vendor/*/*/skills/` for SKILL.md files
2. **Symlinking**: Creates links in `skills/composer-{vendor}-{package}-{skill}`
3. **Naming Convention**: Follows `composer-{vendor}-{package}-{skill}` pattern
4. **Updates**: Re-run `install` to pick up new skills after `composer update`

## Best Practices

- Add `skills/composer-*` to your `.gitignore`
- Run `skills-composer install` after `composer install`
- Use `--dry-run` to preview changes
- Keep skills organized by vendor/package

## Troubleshooting

### No skills found
- Ensure vendor packages have `skills/{skill-name}/SKILL.md`
- Check that composer.json is in project root
- Run `composer install` first

### Symlink errors
- Check permissions on skills/ directory
- Use `--force` to overwrite existing links
- On Windows, run as Administrator for symlink support

### Skills not updating
- Run `clean` then `install` to refresh
- Check for stale symlinks with `list`

## Examples

### CI/CD Integration
```yaml
# .github/workflows/skills.yml
- name: Install Skills
  run: |
    composer install
    skills-composer install
```

### Composer Scripts
```json
{
  "scripts": {
    "post-install-cmd": [
      "skills-composer install"
    ],
    "skills:update": [
      "skills-composer clean",
      "skills-composer install"
    ]
  }
}
```

## Resources

- GitHub: https://github.com/khoa-le/skills-composer
- Inspired by: https://github.com/antfu/skills-npm
