#!/usr/bin/env node
/**
 * skills-composer - CLI tool for managing agent skills from Composer packages
 * Inspired by antfu/skills-npm (https://github.com/antfu/skills-npm)
 * 
 * This tool discovers skills shipped inside Composer packages and creates
 * symlinks for coding agents to consume.
 */

const fs = require('fs');
const path = require('path');
const readline = require('readline');

// Configuration
const SKILLS_DIR = 'skills';
const VENDOR_DIR = 'vendor';
const SKILL_PREFIX = 'composer';

// Agent directories configuration
const AGENT_DIRECTORIES = {
  '.claude': { name: 'Claude Code', description: 'For Claude Code agent' },
  '.codex': { name: 'GitHub Codex', description: 'For GitHub Codex/Copilot' },
  '.cursor': { name: 'Cursor IDE', description: 'For Cursor editor' },
  '.github/copilot': { name: 'GitHub Copilot', description: 'For GitHub Copilot' }
};

// ANSI colors for output
const colors = {
  reset: '\x1b[0m',
  green: '\x1b[32m',
  yellow: '\x1b[33m',
  red: '\x1b[31m',
  blue: '\x1b[34m',
  cyan: '\x1b[36m'
};

function log(message, color = 'reset') {
  console.log(`${colors[color]}${message}${colors.reset}`);
}

function findComposerJson(startDir) {
  let currentDir = startDir;
  while (currentDir !== '/') {
    const composerPath = path.join(currentDir, 'composer.json');
    if (fs.existsSync(composerPath)) {
      return currentDir;
    }
    const parentDir = path.dirname(currentDir);
    if (parentDir === currentDir) break;
    currentDir = parentDir;
  }
  return null;
}

function discoverSkills(projectRoot) {
  const vendorPath = path.join(projectRoot, VENDOR_DIR);
  const skills = [];

  if (!fs.existsSync(vendorPath)) {
    log('Vendor directory not found. Run "composer install" first.', 'yellow');
    return skills;
  }

  // Scan vendor directory for packages with skills
  const vendorDirs = fs.readdirSync(vendorPath, { withFileTypes: true })
    .filter(dirent => dirent.isDirectory())
    .map(dirent => dirent.name);

  for (const vendor of vendorDirs) {
    const vendorPath_full = path.join(vendorPath, vendor);
    
    // Skip if not a directory
    if (!fs.existsSync(vendorPath_full) || !fs.statSync(vendorPath_full).isDirectory()) {
      continue;
    }

    const packages = fs.readdirSync(vendorPath_full, { withFileTypes: true })
      .filter(dirent => dirent.isDirectory())
      .map(dirent => dirent.name);

    for (const pkg of packages) {
      const packagePath = path.join(vendorPath_full, pkg);
      const skillsPath = path.join(packagePath, 'skills');

      if (fs.existsSync(skillsPath) && fs.statSync(skillsPath).isDirectory()) {
        // Found a package with skills directory
        const skillNames = fs.readdirSync(skillsPath, { withFileTypes: true })
          .filter(dirent => dirent.isDirectory())
          .map(dirent => dirent.name);

        for (const skillName of skillNames) {
          const skillPath = path.join(skillsPath, skillName);
          const skillMdPath = path.join(skillPath, 'SKILL.md');

          if (fs.existsSync(skillMdPath)) {
            skills.push({
              vendor,
              package: pkg,
              name: skillName,
              sourcePath: skillPath,
              skillMdPath: skillMdPath,
              targetLinkName: `${SKILL_PREFIX}-${vendor}-${pkg}-${skillName}`
            });
          }
        }
      }
    }
  }

  return skills;
}

function detectAgentDirectories(projectRoot) {
  const detected = {};
  
  for (const [dir, info] of Object.entries(AGENT_DIRECTORIES)) {
    const fullPath = path.join(projectRoot, dir);
    if (fs.existsSync(fullPath) && fs.statSync(fullPath).isDirectory()) {
      detected[dir] = { ...info, path: fullPath, exists: true };
    }
  }
  
  return detected;
}

function getRelativePath(from, to) {
  const fromParts = from.split(path.sep).filter(p => p);
  const toParts = to.split(path.sep).filter(p => p);
  
  let commonLength = 0;
  const minLength = Math.min(fromParts.length, toParts.length);
  
  for (let i = 0; i < minLength; i++) {
    if (fromParts[i] === toParts[i]) {
      commonLength++;
    } else {
      break;
    }
  }
  
  const upCount = fromParts.length - commonLength;
  const relativeParts = toParts.slice(commonLength);
  
  const result = '../'.repeat(upCount) + relativeParts.join('/');
  return result || '.';
}

function createSymlinks(projectRoot, skills, options = {}) {
  const skillsDir = path.join(projectRoot, SKILLS_DIR);
  const { dryRun = false, force = false } = options;

  // Create skills directory if it doesn't exist
  if (!dryRun && !fs.existsSync(skillsDir)) {
    fs.mkdirSync(skillsDir, { recursive: true });
    log(`Created directory: ${skillsDir}`, 'green');
  }

  let created = 0;
  let skipped = 0;
  let errors = 0;

  for (const skill of skills) {
    const targetPath = path.join(skillsDir, skill.targetLinkName);

    // Check if symlink already exists
    if (fs.existsSync(targetPath)) {
      const isSymlink = fs.lstatSync(targetPath).isSymbolicLink();
      
      if (isSymlink && !force) {
        log(`Skipping (already exists): ${skill.targetLinkName}`, 'yellow');
        skipped++;
        continue;
      }

      if (!dryRun) {
        fs.unlinkSync(targetPath);
      }
    }

    if (dryRun) {
      log(`[DRY RUN] Would create: ${skill.targetLinkName} -> ${skill.sourcePath}`, 'cyan');
      created++;
    } else {
      try {
        // Create relative symlink
        const relativeSource = path.relative(skillsDir, skill.sourcePath);
        fs.symlinkSync(relativeSource, targetPath, 'dir');
        log(`Created: ${skill.targetLinkName}`, 'green');
        created++;
      } catch (error) {
        log(`Error creating ${skill.targetLinkName}: ${error.message}`, 'red');
        errors++;
      }
    }
  }

  return { created, skipped, errors };
}

function installToAgentDirectories(projectRoot, skills, agentDirs, options = {}) {
  const { dryRun = false, force = false } = options;
  const results = {};

  for (const [dir, info] of Object.entries(agentDirs)) {
    results[dir] = { name: info.name, created: 0, skipped: 0, errors: 0 };
    
    const agentSkillsDir = path.join(info.path, 'skills');
    
    // Create agent skills directory if needed
    if (!dryRun && !fs.existsSync(agentSkillsDir)) {
      fs.mkdirSync(agentSkillsDir, { recursive: true });
    }

    for (const skill of skills) {
      const targetPath = path.join(agentSkillsDir, skill.targetLinkName);

      if (fs.existsSync(targetPath)) {
        const isSymlink = fs.lstatSync(targetPath).isSymbolicLink();
        if (isSymlink && !force) {
          results[dir].skipped++;
          continue;
        }
        if (!dryRun) {
          fs.unlinkSync(targetPath);
        }
      }

      if (dryRun) {
        results[dir].created++;
      } else {
        try {
          const relativeSource = path.relative(agentSkillsDir, skill.sourcePath);
          fs.symlinkSync(relativeSource, targetPath, 'dir');
          results[dir].created++;
        } catch (error) {
          results[dir].errors++;
        }
      }
    }
  }

  return results;
}

function createAgentDirectory(projectRoot, dir) {
  const fullPath = path.join(projectRoot, dir);
  
  if (fs.existsSync(fullPath)) {
    return true;
  }
  
  try {
    fs.mkdirSync(fullPath, { recursive: true });
    return true;
  } catch (error) {
    return false;
  }
}

function cleanSymlinks(projectRoot, options = {}) {
  const skillsDir = path.join(projectRoot, SKILLS_DIR);
  const { dryRun = false, agents = false } = options;
  
  let totalRemoved = 0;

  // Clean main directory
  if (fs.existsSync(skillsDir)) {
    const entries = fs.readdirSync(skillsDir, { withFileTypes: true });
    let removed = 0;

    for (const entry of entries) {
      if (entry.isSymbolicLink() && entry.name.startsWith(`${SKILL_PREFIX}-`)) {
        const linkPath = path.join(skillsDir, entry.name);
        
        if (dryRun) {
          log(`[DRY RUN] Would remove: ${entry.name}`, 'cyan');
          removed++;
        } else {
          try {
            fs.unlinkSync(linkPath);
            log(`Removed: ${entry.name}`, 'green');
            removed++;
          } catch (error) {
            log(`Error removing ${entry.name}: ${error.message}`, 'red');
          }
        }
      }
    }
    
    totalRemoved += removed;
    log(`\n${colors.green}✓${colors.reset} Removed from main: ${removed} symlink(s)`, 'reset');
  }

  // Clean agent directories
  if (agents) {
    const agentDirs = detectAgentDirectories(projectRoot);
    for (const [dir, info] of Object.entries(agentDirs)) {
      const agentSkillsDir = path.join(info.path, 'skills');
      if (fs.existsSync(agentSkillsDir)) {
        const entries = fs.readdirSync(agentSkillsDir, { withFileTypes: true });
        let removed = 0;
        
        for (const entry of entries) {
          if (entry.isSymbolicLink() && entry.name.startsWith(`${SKILL_PREFIX}-`)) {
            const linkPath = path.join(agentSkillsDir, entry.name);
            if (dryRun) {
              removed++;
            } else {
              try {
                fs.unlinkSync(linkPath);
                removed++;
              } catch (error) {
                // Ignore errors
              }
            }
          }
        }
        
        log(`${colors.green}✓${colors.reset} Removed from ${dir}: ${removed} symlink(s)`, 'reset');
        totalRemoved += removed;
      }
    }
  }

  return { removed: totalRemoved };
}

function listSkills(projectRoot, options = {}) {
  const skillsDir = path.join(projectRoot, SKILLS_DIR);
  const { agents = false } = options;
  
  // List main directory skills
  if (fs.existsSync(skillsDir)) {
    const entries = fs.readdirSync(skillsDir, { withFileTypes: true });
    const skills = entries.filter(entry => 
      entry.isSymbolicLink() && entry.name.startsWith(`${SKILL_PREFIX}-`)
    );

    if (skills.length === 0) {
      log('No composer skills found in main directory.', 'yellow');
    } else {
      log(`\nFound ${skills.length} composer skill(s) in main directory:\n`, 'blue');
      
      for (const skill of skills) {
        const linkPath = path.join(skillsDir, skill.name);
        const realPath = fs.readlinkSync(linkPath);
        log(`  📦 ${skill.name}`, 'cyan');
        log(`     └─> ${realPath}\n`, 'reset');
      }
    }
  } else {
    log('Skills directory does not exist.', 'yellow');
  }

  // List agent directory skills
  if (agents) {
    const agentDirs = detectAgentDirectories(projectRoot);
    for (const [dir, info] of Object.entries(agentDirs)) {
      const agentSkillsDir = path.join(info.path, 'skills');
      if (fs.existsSync(agentSkillsDir)) {
        const entries = fs.readdirSync(agentSkillsDir, { withFileTypes: true });
        const skills = entries.filter(entry => 
          entry.isSymbolicLink() && entry.name.startsWith(`${SKILL_PREFIX}-`)
        );
        
        if (skills.length > 0) {
          log(`Found ${skills.length} skill(s) in ${dir}:\n`, 'blue');
          for (const skill of skills) {
            const linkPath = path.join(agentSkillsDir, skill.name);
            const realPath = fs.readlinkSync(linkPath);
            log(`  📦 ${skill.name}`, 'cyan');
            log(`     └─> ${realPath}\n`, 'reset');
          }
        }
      }
    }
  }
}

async function askQuestion(question) {
  const rl = readline.createInterface({
    input: process.stdin,
    output: process.stdout
  });

  return new Promise(resolve => {
    rl.question(question, answer => {
      rl.close();
      resolve(answer.trim().toLowerCase() === 'y');
    });
  });
}

async function installCommand(projectRoot, options = {}) {
  const { dryRun = false, force = false, agents = false, autoCreate = false } = options;
  
  log(`Working in: ${projectRoot}\n`, 'blue');
  log('Discovering skills in vendor packages...\n', 'blue');

  const skills = discoverSkills(projectRoot);

  if (skills.length === 0) {
    log('No skills found in vendor packages.', 'yellow');
    return;
  }

  log(`Found ${skills.length} skill(s) to install:\n`, 'green');
  for (const skill of skills) {
    log(`  • ${skill.vendor}/${skill.package}: ${skill.name}`, 'cyan');
  }
  log('');

  // Install to main directory
  const result = createSymlinks(projectRoot, skills, { dryRun, force });
  
  log(`\n${colors.green}✓${colors.reset} Created in main: ${result.created}`, 'reset');
  if (result.skipped > 0) {
    log(`  Skipped: ${result.skipped}`, 'yellow');
  }
  if (result.errors > 0) {
    log(`  Errors: ${result.errors}`, 'red');
  }

  // Agent directory installation
  if (agents || dryRun) {
    log('\nChecking agent directories...', 'blue');
    
    const detectedAgents = detectAgentDirectories(projectRoot);
    const agentsToInstall = {};
    
    for (const [dir, info] of Object.entries(AGENT_DIRECTORIES)) {
      const exists = detectedAgents[dir];
      
      if (exists) {
        if (!dryRun) {
          const answer = await askQuestion(`  Install to ${colors.cyan}${dir}${colors.reset} (${info.name})? [y/N] `);
          if (answer) {
            agentsToInstall[dir] = { ...info, path: path.join(projectRoot, dir) };
          }
        } else {
          log(`  [DRY RUN] Would install to ${dir} (${info.name})`, 'cyan');
          agentsToInstall[dir] = { ...info, path: path.join(projectRoot, dir) };
        }
      } else {
        if (!dryRun) {
          if (autoCreate) {
            if (createAgentDirectory(projectRoot, dir)) {
              log(`  Created directory: ${dir}`, 'green');
              agentsToInstall[dir] = { ...info, path: path.join(projectRoot, dir) };
            }
          } else {
            const answer = await askQuestion(`  Create and install to ${colors.cyan}${dir}${colors.reset} (${info.name})? [y/N] `);
            if (answer) {
              if (createAgentDirectory(projectRoot, dir)) {
                log(`  Created directory: ${dir}`, 'green');
                agentsToInstall[dir] = { ...info, path: path.join(projectRoot, dir) };
              } else {
                log(`  Failed to create: ${dir}`, 'red');
              }
            }
          }
        } else {
          log(`  [DRY RUN] Would create and install to ${dir} (${info.name})`, 'cyan');
          agentsToInstall[dir] = { ...info, path: path.join(projectRoot, dir) };
        }
      }
    }
    
    // Install to selected agent directories
    if (Object.keys(agentsToInstall).length > 0) {
      log('\nInstalling to agent directories...', 'blue');
      const agentResults = installToAgentDirectories(projectRoot, skills, agentsToInstall, { dryRun, force });
      
      for (const [dir, result] of Object.entries(agentResults)) {
        log(`  ${colors.cyan}${dir}:${colors.reset}`);
        log(`    ✓ Created: ${result.created}`, 'reset');
        if (result.skipped > 0) {
          log(`    Skipped: ${result.skipped}`, 'yellow');
        }
        if (result.errors > 0) {
          log(`    Errors: ${result.errors}`, 'red');
        }
      }
    }
  }
  
  log('\nDone!', 'green');
}

function agentsCommand(projectRoot) {
  log(`Working in: ${projectRoot}\n`, 'blue');
  log('Available agent directories:\n', 'blue');
  
  const detected = detectAgentDirectories(projectRoot);
  
  for (const [dir, info] of Object.entries(AGENT_DIRECTORIES)) {
    const exists = detected[dir];
    const status = exists ? `${colors.green}✓ EXISTS${colors.reset}` : `${colors.red}✗ NOT FOUND${colors.reset}`;
    log(`  ${status}`, 'reset');
    log(`    Directory: ${colors.cyan}${dir}${colors.reset}`);
    log(`    Name: ${info.name}`);
    log(`    Description: ${info.description}`);
    if (exists) {
      const skillsDir = path.join(detected[dir].path, 'skills');
      const count = fs.existsSync(skillsDir) ? fs.readdirSync(skillsDir).length : 0;
      log(`    Skills installed: ${count}`);
    }
    log('');
  }
  
  log(`Tip: Run ${colors.cyan}skills-composer install --agents${colors.reset} to install to agent directories`, 'yellow');
}

function showHelp() {
  console.log(`
${colors.cyan}skills-composer${colors.reset} - Manage agent skills from Composer packages

${colors.yellow}Usage:${colors.reset}
  skills-composer [command] [options]

${colors.yellow}Commands:${colors.reset}
  install, i       Discover and symlink skills from vendor packages
  list, ls         List all symlinked composer skills
  clean            Remove all composer skill symlinks
  discover         Show what skills would be installed (without symlinking)
  agents           List available agent directories and their status

${colors.yellow}Options:${colors.reset}
  --dry-run, -d    Show what would be done without making changes
  --force, -f      Overwrite existing symlinks
  --agents, -a     Also install to agent directories (.claude, .codex, etc.)
  --auto-create    Auto-create missing agent directories without prompting
  --help, -h       Show this help message

${colors.yellow}Examples:${colors.reset}
  skills-composer install              # Install all discovered skills
  skills-composer install --dry-run    # Preview what would be installed
  skills-composer install --agents     # Install to agent directories with prompts
  skills-composer install --agents --auto-create  # Auto-create agent directories
  skills-composer list                 # Show installed skills
  skills-composer list --agents        # Show skills in all directories
  skills-composer clean                # Remove all skill symlinks
  skills-composer clean --agents       # Also clean agent directories
  skills-composer agents               # List available agent directories

${colors.yellow}Agent Directories:${colors.reset}
  .claude           - Claude Code agent
  .codex            - GitHub Codex/Copilot
  .cursor           - Cursor IDE
  .github/copilot   - GitHub Copilot

${colors.yellow}Package Author Guide:${colors.reset}
  To ship skills in your Composer package:
  1. Create a 'skills/' directory in your package root
  2. Create subdirectories for each skill (e.g., 'skills/my-skill/')
  3. Add a 'SKILL.md' file in each skill directory
  4. Your skills will be auto-discovered when users run 'skills-composer install'

${colors.blue}Inspired by https://github.com/antfu/skills-npm${colors.reset}
`);
}

async function main() {
  const args = process.argv.slice(2);
  const command = args[0];
  
  const options = {
    dryRun: args.includes('--dry-run') || args.includes('-d'),
    force: args.includes('--force') || args.includes('-f'),
    agents: args.includes('--agents') || args.includes('-a'),
    autoCreate: args.includes('--auto-create'),
    help: args.includes('--help') || args.includes('-h') || !command
  };

  if (options.help) {
    showHelp();
    process.exit(0);
  }

  // Find project root
  const projectRoot = findComposerJson(process.cwd());
  
  if (!projectRoot) {
    log('Error: Could not find composer.json. Make sure you\'re in a Composer project.', 'red');
    process.exit(1);
  }

  switch (command) {
    case 'install':
    case 'i': {
      await installCommand(projectRoot, options);
      break;
    }

    case 'discover': {
      log(`Working in: ${projectRoot}\n`, 'blue');
      log('Discovering skills in vendor packages...\n', 'blue');
      const skills = discoverSkills(projectRoot);
      
      if (skills.length === 0) {
        log('No skills found in vendor packages.', 'yellow');
      } else {
        log(`Found ${skills.length} skill(s):\n`, 'green');
        for (const skill of skills) {
          log(`  📦 ${skill.vendor}/${skill.package}/${skill.name}`, 'cyan');
          log(`     Path: ${skill.sourcePath}`, 'reset');
        }
      }
      
      // Show detected agents
      const agents = detectAgentDirectories(projectRoot);
      if (Object.keys(agents).length > 0) {
        log(`\nDetected agent directories: ${Object.keys(agents).length}`, 'green');
        for (const [dir, info] of Object.entries(agents)) {
          log(`  ✅ ${colors.green}${dir}${colors.reset} (${info.name})`);
        }
      }
      break;
    }

    case 'list':
    case 'ls': {
      listSkills(projectRoot, { agents: options.agents });
      break;
    }

    case 'clean': {
      log('Cleaning up skill symlinks...\n', 'blue');
      cleanSymlinks(projectRoot, { dryRun: options.dryRun, agents: options.agents });
      break;
    }
    
    case 'agents': {
      agentsCommand(projectRoot);
      break;
    }

    default:
      log(`Unknown command: ${command}`, 'red');
      log('Run "skills-composer --help" for usage information.', 'yellow');
      process.exit(1);
  }
}

main().catch(error => {
  log(`Error: ${error.message}`, 'red');
  process.exit(1);
});
