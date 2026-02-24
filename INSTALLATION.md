# Resin Plugin Installation Guide

## Prerequisites

Before installing Resin, ensure you have:

- WordPress 5.8 or higher
- PHP 7.4 or higher
- Composer (for managing PHP dependencies)
- Write permissions in `wp-content/uploads/` directory

## Step 1: Install Composer (if not already installed)

### macOS/Linux
```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

### Windows
Download and run the installer from: https://getcomposer.org/download/

### Verify Installation
```bash
composer --version
```

## Step 2: Install Plugin

### Method 1: Direct Upload (Recommended)

1. Upload the entire `resin` folder to `/wp-content/plugins/`

2. Navigate to the plugin directory:
   ```bash
   cd /wp-content/plugins/resin/
   ```

3. Install PHP dependencies:
   ```bash
   composer install
   ```

4. Verify installation:
   ```bash
   ls -la vendor/
   # You should see the league/html-to-markdown package
   ```

### Method 2: Git Clone (For Developers)

1. Clone the repository:
   ```bash
   cd /wp-content/plugins/
   git clone https://github.com/bigpinemarketing/resin.git resin
   cd resin
   ```

2. Install dependencies:
   ```bash
   composer install
   ```

## Step 3: Activate Plugin

1. Log in to your WordPress admin panel
2. Navigate to **Plugins > Installed Plugins**
3. Find "Resin" in the list
4. Click **Activate**

## Step 4: Configure Settings

1. Navigate to **Settings > Resin**
2. Configure your preferences:
   - **Enabled Post Types**: Select which content types to convert
   - **JSON-LD Mode**: Choose how to handle JSON-LD metadata
   - **llm.txt Mode**: Choose how to handle llm.txt generation
3. Click **Save Settings**

## Step 5: Initial Bulk Regeneration

1. On the Resin settings page, scroll to **Bulk Operations**
2. Click **Regenerate All Markdown Files**
3. Wait for the process to complete

## Verification

### Check Markdown Files

1. Navigate to `/wp-content/uploads/resin/`
2. You should see subdirectories for each enabled post type (e.g., `posts/`, `pages/`)
3. Each subdirectory should contain `.md` files for published content

### Check Public Access

Visit a markdown URL directly in your browser:
```
https://yoursite.com/wp-content/uploads/resin/posts/your-post-slug.md
```

You should see the markdown content with proper headers.

### Check JSON-LD

1. View any published page or post on your site
2. Right-click and select "View Page Source"
3. Search for `application/ld+json`
4. You should see Resin's JSON-LD markup with markdown file references

### Check llm.txt

Visit `https://yoursite.com/llm.txt` (if generation is enabled)

You should see an index of all your markdown files.

## Troubleshooting

### "Composer not found" Error

If you get a "command not found" error when running `composer install`:

1. Verify Composer is installed: `composer --version`
2. If not installed, follow Step 1 above
3. Ensure Composer is in your PATH

### Permission Denied Errors

If you see permission errors:

```bash
# Fix permissions on uploads directory
chmod -R 755 /wp-content/uploads/
chown -R www-data:www-data /wp-content/uploads/

# Or for macOS/local development:
chmod -R 755 /wp-content/uploads/
```

### Markdown Files Not Generating

1. Check that post types are enabled in Settings > Resin
2. Verify the post is **Published** (not draft or pending)
3. Check WordPress error logs: `/wp-content/debug.log`
4. Ensure `/wp-content/uploads/` is writable

### 404 Error on Markdown URLs

1. Go to **Settings > Permalinks**
2. Click **Save Changes** (this flushes rewrite rules)
3. Try accessing the markdown file again

### Vendor Directory Missing

If the `vendor/` directory is missing after activation:

```bash
cd /wp-content/plugins/resin/
composer install
```

## Updating the Plugin

### Manual Update

1. Deactivate the plugin in WordPress admin
2. Replace the plugin files with new version
3. Run `composer install` to update dependencies
4. Reactivate the plugin

### Git Update (Developers)

```bash
cd /wp-content/plugins/resin/
git pull origin main
composer update
```

Then refresh the plugins page in WordPress admin.

## Uninstallation

### Clean Uninstall

1. Deactivate the plugin in WordPress admin
2. Delete the plugin from **Plugins > Installed Plugins**
3. (Optional) Manually remove generated files:
   ```bash
   rm -rf /wp-content/uploads/resin/
   rm /llm.txt
   ```

### Keep Data Uninstall

If you want to keep the generated markdown files:

1. Deactivate the plugin
2. Delete the plugin files
3. Markdown files remain in `/wp-content/uploads/resin/`

## Support

- **Documentation**: See [README.md](./README.md)
- **Issues**: [GitHub Issues](https://github.com/bigpinemarketing/resin/issues)
- **WordPress Support**: [Plugin Support Forum](https://wordpress.org/support/plugin/resin/)

## Next Steps

- Read [README.md](./README.md) for feature documentation
- Check [ARCHITECTURE.md](./ARCHITECTURE.md) for technical details
- Review [PLAN.md](./PLAN.md) for implementation notes

---

Built with care by [Big Pine Marketing](https://bigpinemarketing.com)
