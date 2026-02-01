<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Skills Directory
    |--------------------------------------------------------------------------
    |
    | The directory where skill symlinks will be created.
    |
    */
    'skills_directory' => 'skills',

    /*
    |--------------------------------------------------------------------------
    | Vendor Directory
    |--------------------------------------------------------------------------
    |
    | The vendor directory to scan for skills.
    |
    */
    'vendor_directory' => 'vendor',

    /*
    |--------------------------------------------------------------------------
    | Skill Prefix
    |--------------------------------------------------------------------------
    |
    | The prefix used for symlink naming.
    |
    */
    'skill_prefix' => 'composer',

    /*
    |--------------------------------------------------------------------------
    | Agent Directories
    |--------------------------------------------------------------------------
    |
    | Directories for specific AI coding agents.
    | The tool will auto-detect these and install skills there.
    |
    | Supported: .claude, .codex, .cursor, .github/copilot
    |
    */
    'agent_directories' => [
        'claude' => '.claude',
        'codex' => '.codex',
        'cursor' => '.cursor',
        'copilot' => '.github/copilot',
    ],

    /*
    |--------------------------------------------------------------------------
    | Auto-Install to Agent Directories
    |--------------------------------------------------------------------------
    |
    | When true, skills will be automatically installed to detected
    | agent directories. When false, you'll be prompted for each.
    |
    */
    'auto_install_to_agents' => false,

    /*
    |--------------------------------------------------------------------------
    | Create Missing Agent Directories
    |--------------------------------------------------------------------------
    |
    | When true, missing agent directories will be created automatically.
    | When false, you'll be asked to confirm before creating.
    |
    */
    'create_missing_agent_dirs' => false,
];
