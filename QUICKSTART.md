# Resin Quick Start Guide

## Pre-Development Checklist

- [ ] Review [PLAN.md](./PLAN.md) for implementation details
- [ ] Review [ARCHITECTURE.md](./ARCHITECTURE.md) for technical design
- [ ] Set up GitHub repository
- [ ] Set up local WordPress development environment
- [ ] Install Composer on development machine

## Initial Setup

### 1. GitHub Repository

```bash
# Initialize git in this directory
cd "/Users/echofox/MindMansion/Big Pine Marketing/plugins/Resin"
git init

# Create initial commit with planning docs
git add .
git commit -m "Initial commit: Project planning and architecture

- Add comprehensive implementation plan
- Add architecture documentation
- Add project README
- Add development notes
- Add .gitignore for WordPress plugin

Co-Authored-By: Claude Sonnet 4.5 <noreply@anthropic.com>"

# Create GitHub repo (via GitHub CLI if installed)
gh repo create resin --public --source=. --description="WordPress plugin to convert content to markdown for LLM discoverability"

# Or create manually on GitHub and add remote
git remote add origin git@github.com:yourusername/resin.git
git branch -M main
git push -u origin main
```

### 2. Composer Setup

```bash
# Create composer.json (or use the one we'll create)
cat > composer.json << 'EOF'
{
  "name": "bigpine/resin",
  "description": "Convert WordPress content to markdown for LLM discoverability",
  "type": "wordpress-plugin",
  "require": {
    "php": ">=7.4",
    "league/html-to-markdown": "^5.1"
  },
  "autoload": {
    "psr-4": {
      "Resin\\": "includes/"
    }
  },
  "authors": [
    {
      "name": "Big Pine Marketing",
      "email": "your-email@example.com"
    }
  ],
  "license": "GPL-2.0-or-later"
}
EOF

# Install dependencies
composer install
```

### 3. Development Environment

Ensure you have a local WordPress installation where you can symlink or copy this plugin for testing.

```bash
# Option 1: Symlink (recommended for development)
ln -s "$(pwd)" /path/to/wordpress/wp-content/plugins/resin

# Option 2: Copy (for testing)
cp -r "$(pwd)" /path/to/wordpress/wp-content/plugins/resin
```

## Development Workflow

Follow this order for implementation (from PLAN.md):

### Phase 1: Core Structure
1. **Main Plugin File** (`resin.php`)
   - Plugin header
   - Constants
   - Activation/deactivation hooks
   - Autoloader

2. **Core Class** (`includes/class-resin.php`)
   - Singleton pattern
   - Component initialization

### Phase 2: Core Functionality
3. **Converter** (`includes/class-resin-converter.php`)
   - HTML extraction
   - Markdown conversion
   - Frontmatter generation

4. **File Manager** (`includes/class-resin-file-manager.php`)
   - Directory management
   - File save/delete
   - Path/URL generation

### Phase 3: WordPress Integration
5. **Hooks Handler** (`includes/class-resin-hooks.php`)
   - save_post hook
   - delete_post hook
   - Rewrite rules

### Phase 4: LLM Features
6. **Metadata Manager** (`includes/class-resin-metadata.php`)
   - JSON-LD generation
   - llm.txt management
   - Injection into wp_head

### Phase 5: Admin Interface
7. **Admin Class** (`includes/class-resin-admin.php`)
   - Settings page
   - Bulk operations
   - Status dashboard

## Testing After Each Phase

### After Phase 1-2 (Core Structure)
```bash
# Activate plugin
wp plugin activate resin

# Check for errors in debug.log
tail -f /path/to/wordpress/wp-content/debug.log
```

### After Phase 2 (Converter)
```bash
# Test converter manually
wp shell
>>> $converter = new Resin\Converter();
>>> $markdown = $converter->convert_post_to_markdown(1);
>>> echo $markdown;
```

### After Phase 3 (File Manager)
```bash
# Create/update a post and check for markdown file
ls -la /path/to/wordpress/wp-content/uploads/resin/
```

### After Phase 4 (Metadata)
```bash
# View page source and look for JSON-LD
curl -s http://localhost/your-page/ | grep '@context'

# Check llm.txt
curl http://localhost/llm.txt
```

### After Phase 5 (Admin)
```bash
# Navigate to Settings > Resin in WordPress admin
# Test all settings options
# Run bulk regeneration
```

## Common Commands

### Composer
```bash
# Install dependencies
composer install

# Update dependencies
composer update

# Add a new dependency
composer require vendor/package
```

### Git
```bash
# Create feature branch
git checkout -b feature/converter-class

# Commit changes
git add .
git commit -m "Add converter class with HTML-to-Markdown support"

# Push to GitHub
git push origin feature/converter-class

# Create pull request (via gh CLI)
gh pr create
```

### WordPress CLI (if installed)
```bash
# Activate plugin
wp plugin activate resin

# Deactivate plugin
wp plugin deactivate resin

# Check plugin status
wp plugin status resin

# Clear cache
wp cache flush
```

## Debugging Tips

### Enable WordPress Debug Mode
Add to `wp-config.php`:
```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

### View Logs
```bash
tail -f /path/to/wordpress/wp-content/debug.log
```

### Test Specific Function
```bash
wp shell
>>> // Test your code here
```

## File Creation Order

1. `resin.php` - Main plugin file
2. `composer.json` - Dependencies
3. `includes/class-resin.php` - Core class
4. `includes/class-resin-converter.php` - Converter
5. `includes/class-resin-file-manager.php` - File manager
6. `includes/class-resin-hooks.php` - Hooks
7. `includes/class-resin-metadata.php` - Metadata
8. `includes/class-resin-admin.php` - Admin UI
9. `admin/css/resin-admin.css` - Admin styles
10. `admin/js/resin-admin.js` - Admin JavaScript

## Quick Reference

### Plugin Header Format
```php
/**
 * Plugin Name: Resin
 * Plugin URI: https://github.com/yourusername/resin
 * Description: Convert WordPress content to markdown for LLM discoverability
 * Version: 1.0.0
 * Author: Big Pine Marketing
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: resin
 * Requires at least: 5.0
 * Requires PHP: 7.4
 */
```

### WordPress Hooks Priority
- `save_post` - Use priority 10 (default)
- `wp_head` - Use priority 10 (after other plugins)
- `init` - Use priority 10 (standard)

### File Permissions
- Directories: 0755
- Files: 0644

## Resources

- [WordPress Plugin Handbook](https://developer.wordpress.org/plugins/)
- [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/)
- [Composer Documentation](https://getcomposer.org/doc/)
- [league/html-to-markdown](https://github.com/thephpleague/html-to-markdown)

## Need Help?

- Check [PLAN.md](./PLAN.md) for detailed implementation steps
- Check [ARCHITECTURE.md](./ARCHITECTURE.md) for technical details
- Check [NOTES.md](./NOTES.md) for decisions and considerations
- Refer to WordPress documentation
- Search GitHub issues for similar plugins

---

**Ready to start coding? Follow the Development Workflow above!**
