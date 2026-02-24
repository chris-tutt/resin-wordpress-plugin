# Resin Plugin Testing Checklist

This document provides a comprehensive testing checklist for the Resin WordPress plugin.

## Pre-Installation Testing

- [ ] PHP version check (7.4+)
- [ ] WordPress version check (5.8+)
- [ ] Composer is installed and accessible
- [ ] Write permissions on `wp-content/uploads/` directory

## Installation Testing

- [ ] Plugin folder uploaded to `/wp-content/plugins/resin/`
- [ ] `composer install` runs successfully
- [ ] `vendor/` directory created with dependencies
- [ ] `vendor/league/html-to-markdown/` exists
- [ ] Plugin activates without errors
- [ ] Settings page accessible at **Settings > Resin**

## Post-Activation Testing

- [ ] `/wp-content/uploads/resin/` directory created
- [ ] `.htaccess` file created in resin directory
- [ ] Default options set correctly
- [ ] No PHP errors in WordPress debug log

## Content Conversion Testing

### Basic Post Conversion
- [ ] Create a new post with simple content
- [ ] Publish the post
- [ ] Verify markdown file created in `/wp-content/uploads/resin/posts/`
- [ ] Markdown file has correct filename (post-slug.md)
- [ ] Markdown content matches post content
- [ ] YAML frontmatter includes title, date, URL, type

### Basic Page Conversion
- [ ] Create a new page with simple content
- [ ] Publish the page
- [ ] Verify markdown file created in `/wp-content/uploads/resin/pages/`
- [ ] Markdown content is accurate

### Complex Content
- [ ] Test post with headings (H1-H6)
- [ ] Test post with lists (ordered, unordered)
- [ ] Test post with links
- [ ] Test post with images
- [ ] Test post with blockquotes
- [ ] Test post with code blocks
- [ ] Test post with tables
- [ ] Verify all elements convert properly to markdown

### Page Builder Content
If using page builders, test:
- [ ] Gutenberg blocks convert properly
- [ ] Elementor content converts (if installed)
- [ ] WPBakery content converts (if installed)
- [ ] Divi content converts (if installed)

### Edge Cases
- [ ] Post with special characters in title
- [ ] Post with emojis
- [ ] Very long post (test performance)
- [ ] Post with only images (no text)
- [ ] Post with embedded media (YouTube, etc.)

## Update Testing

- [ ] Update existing post content
- [ ] Verify markdown file is regenerated
- [ ] Modified date in frontmatter updated
- [ ] Old markdown content replaced with new

## Deletion Testing

- [ ] Delete a published post
- [ ] Verify markdown file is removed
- [ ] llm.txt updated (if enabled)

## Status Transition Testing

- [ ] Create draft post (should NOT generate markdown)
- [ ] Publish draft (should generate markdown)
- [ ] Unpublish post (should remove markdown)
- [ ] Re-publish post (should regenerate markdown)

## Post Type Testing

- [ ] Enable/disable different post types in settings
- [ ] Only enabled types generate markdown
- [ ] Disabled types do NOT generate markdown
- [ ] Custom post types work (if any exist)

## Public Access Testing

- [ ] Access markdown file via direct URL
- [ ] Verify Content-Type header is `text/markdown`
- [ ] Verify CORS headers present
- [ ] File content is readable
- [ ] Special characters display correctly

### URL Format
Test accessing: `https://yoursite.com/wp-content/uploads/resin/posts/post-slug.md`

## JSON-LD Testing

### Generate Mode
- [ ] JSON-LD mode set to "Generate"
- [ ] View published page source
- [ ] `<script type="application/ld+json">` present in `<head>`
- [ ] JSON-LD includes correct title
- [ ] JSON-LD includes correct URL
- [ ] JSON-LD includes associatedMedia with markdown URL
- [ ] JSON-LD includes encodingFormat: "text/markdown"
- [ ] JSON-LD includes author (if available)
- [ ] JSON-LD includes datePublished
- [ ] JSON-LD includes dateModified

### Append Mode
- [ ] Install SEO plugin with JSON-LD (Yoast, RankMath, etc.)
- [ ] Set JSON-LD mode to "Append"
- [ ] Verify both JSON-LD scripts present
- [ ] Both scripts are valid JSON

### Disabled Mode
- [ ] Set JSON-LD mode to "Disabled"
- [ ] Verify NO Resin JSON-LD in page source

## llm.txt Testing

### Generate Mode
- [ ] llm.txt mode set to "Generate"
- [ ] Access `https://yoursite.com/llm.txt`
- [ ] File exists and is readable
- [ ] Contains "Resin Plugin" header
- [ ] Lists all enabled post types
- [ ] Lists all published posts/pages
- [ ] Markdown URLs are correct
- [ ] Format is clean and readable

### Append Mode
- [ ] Create existing llm.txt with custom content
- [ ] Set llm.txt mode to "Append"
- [ ] Verify Resin section added
- [ ] Existing content preserved
- [ ] No duplicate Resin sections

### Disabled Mode
- [ ] Set llm.txt mode to "Disabled"
- [ ] Publish/update posts
- [ ] Verify llm.txt NOT updated

## Admin Interface Testing

### Settings Page
- [ ] Settings page loads without errors
- [ ] All post types listed with checkboxes
- [ ] JSON-LD radio buttons work
- [ ] llm.txt radio buttons work
- [ ] Settings save successfully
- [ ] Settings persist after save

### Status Dashboard
- [ ] File count displays correctly
- [ ] Storage size displays correctly
- [ ] Last regeneration date shown
- [ ] Stats update after regeneration

### Bulk Regeneration
- [ ] Click "Regenerate All Markdown Files"
- [ ] Confirmation prompt appears
- [ ] Process completes successfully
- [ ] Success message shows counts
- [ ] All markdown files regenerated
- [ ] llm.txt updated
- [ ] Last regeneration timestamp updated

### Branding Footer
- [ ] Big Pine Marketing link present
- [ ] Links open in new tab
- [ ] All links work correctly

## Performance Testing

- [ ] Test with 10 posts
- [ ] Test with 100 posts
- [ ] Test with 1000+ posts (if applicable)
- [ ] Bulk regeneration completes without timeout
- [ ] No memory errors
- [ ] Reasonable execution time

## Security Testing

- [ ] Non-admin users cannot access settings page
- [ ] Nonce verification on bulk regeneration works
- [ ] Directory traversal prevented in file access
- [ ] XSS prevention in admin output
- [ ] SQL injection prevention (WordPress handles this)
- [ ] Password-protected posts are skipped
- [ ] Private posts are skipped

## Compatibility Testing

### WordPress Core
- [ ] Works with WordPress 5.8
- [ ] Works with WordPress 6.0+
- [ ] Works with latest WordPress version

### PHP Versions
- [ ] Works with PHP 7.4
- [ ] Works with PHP 8.0
- [ ] Works with PHP 8.1
- [ ] Works with PHP 8.2

### Themes
- [ ] Works with default WordPress themes
- [ ] Works with popular themes (Astra, GeneratePress, etc.)
- [ ] Works with custom themes

### Plugins
- [ ] Works with common SEO plugins (Yoast, RankMath)
- [ ] Works with caching plugins (WP Super Cache, W3 Total Cache)
- [ ] Works with security plugins
- [ ] No conflicts with popular plugins

## Error Handling Testing

- [ ] Invalid post ID handled gracefully
- [ ] Missing post handled gracefully
- [ ] Filesystem errors logged properly
- [ ] Permission errors handled gracefully
- [ ] Large content handled without memory errors

## Cleanup Testing

### Deactivation
- [ ] Deactivate plugin
- [ ] Verify no PHP errors
- [ ] Markdown files remain
- [ ] Settings remain

### Reactivation
- [ ] Reactivate plugin
- [ ] Settings preserved
- [ ] Functionality restored

### Uninstallation
- [ ] Uninstall plugin
- [ ] Optional: verify files removed (if cleanup implemented)

## Regression Testing

After any code changes, re-test:
- [ ] Basic post conversion
- [ ] Basic page conversion
- [ ] Public access
- [ ] JSON-LD generation
- [ ] llm.txt generation
- [ ] Bulk regeneration

## Browser Testing (for Admin)

- [ ] Chrome/Chromium
- [ ] Firefox
- [ ] Safari
- [ ] Edge

## Documentation Testing

- [ ] README.md is accurate
- [ ] INSTALLATION.md instructions work
- [ ] ARCHITECTURE.md matches implementation
- [ ] PLAN.md references are valid

## Final Verification

- [ ] No PHP errors in debug log
- [ ] No JavaScript console errors
- [ ] All features work as documented
- [ ] Privacy promise upheld (no phone-home)
- [ ] No tracking code present
- [ ] No external API calls

## Test Results Template

```
Date: ___________
WordPress Version: ___________
PHP Version: ___________
Tester: ___________

Installation: PASS / FAIL
Content Conversion: PASS / FAIL
Public Access: PASS / FAIL
JSON-LD: PASS / FAIL
llm.txt: PASS / FAIL
Admin Interface: PASS / FAIL
Bulk Operations: PASS / FAIL
Performance: PASS / FAIL
Security: PASS / FAIL

Notes:
___________________________________
___________________________________
___________________________________
```

## Automated Testing (Future)

When implementing automated tests:

### PHPUnit Tests
- Converter class methods
- File manager operations
- Metadata generation
- Helper functions

### Integration Tests
- WordPress hooks firing
- Database interactions
- File system operations

### WP-CLI Tests
- Custom commands (if implemented)
- Bulk operations via CLI

---

Built with care by [Big Pine Marketing](https://bigpinemarketing.com)
