# Resin Plugin Architecture

## System Overview

```
┌─────────────────────────────────────────────────────────────┐
│                    WordPress Core                            │
└─────────────────────────────────────────────────────────────┘
                          │
                          ▼
┌─────────────────────────────────────────────────────────────┐
│                    Resin Plugin                              │
│                                                              │
│  ┌────────────────────────────────────────────────────┐    │
│  │            class-resin.php (Core)                   │    │
│  │         - Singleton instance                        │    │
│  │         - Initialize all components                 │    │
│  └────────────────────────────────────────────────────┘    │
│                          │                                   │
│         ┌────────────────┼────────────────┐                │
│         ▼                ▼                ▼                 │
│  ┌──────────┐    ┌──────────┐    ┌──────────┐            │
│  │  Hooks   │    │ Converter│    │   File   │            │
│  │ Handler  │    │          │    │ Manager  │            │
│  └──────────┘    └──────────┘    └──────────┘            │
│         │                │                │                 │
│         └────────────────┼────────────────┘                │
│                          ▼                                   │
│              ┌──────────────────────┐                       │
│              │   Metadata Manager   │                       │
│              │  - JSON-LD           │                       │
│              │  - llm.txt           │                       │
│              └──────────────────────┘                       │
│                          │                                   │
│              ┌──────────────────────┐                       │
│              │   Admin Interface    │                       │
│              │  - Settings          │                       │
│              │  - Bulk Operations   │                       │
│              └──────────────────────┘                       │
└─────────────────────────────────────────────────────────────┘
                          │
                          ▼
┌─────────────────────────────────────────────────────────────┐
│              File System (wp-content/uploads/resin/)         │
│  - pages/                                                    │
│  - posts/                                                    │
│  - {custom-post-types}/                                      │
└─────────────────────────────────────────────────────────────┘
```

## Component Responsibilities

### 1. Core (class-resin.php)
**Purpose**: Central orchestrator and plugin entry point

**Responsibilities**:
- Implement singleton pattern for single instance
- Initialize all other components
- Manage plugin lifecycle
- Provide utility methods accessible across components

**Key Methods**:
```php
public static function get_instance()
public function init()
private function define_constants()
private function load_dependencies()
private function init_components()
```

### 2. Hooks Handler (class-resin-hooks.php)
**Purpose**: WordPress integration layer

**Responsibilities**:
- Register all WordPress hooks
- Handle `save_post` event
- Handle `before_delete_post` event
- Inject JSON-LD into `wp_head`
- Register custom rewrite rules
- Serve markdown files via `template_redirect`

**Key Hooks**:
```php
add_action('save_post', [$this, 'on_save_post'], 10, 3)
add_action('before_delete_post', [$this, 'on_delete_post'])
add_action('wp_head', [$this, 'inject_json_ld'])
add_action('init', [$this, 'register_rewrite_rules'])
add_action('template_redirect', [$this, 'serve_markdown'])
```

**Data Flow**:
```
WordPress Event → Hooks Handler → Converter → File Manager → Metadata Manager
```

### 3. Converter (class-resin-converter.php)
**Purpose**: Content transformation engine

**Responsibilities**:
- Extract rendered HTML from WordPress post
- Clean HTML (remove scripts, styles, navigation)
- Convert HTML to markdown
- Add frontmatter metadata
- Apply custom formatting rules

**Dependencies**:
- `league/html-to-markdown` (Composer package)

**Key Methods**:
```php
public function convert_post_to_markdown($post_id): string
private function get_rendered_content($post_id): string
private function clean_html($html): string
private function apply_custom_rules($markdown): string
private function generate_frontmatter($post): string
```

**Conversion Pipeline**:
```
Post ID → get_post() → apply_filters('the_content')
→ clean_html() → HTML-to-Markdown → apply_custom_rules()
→ add frontmatter → final markdown
```

### 4. File Manager (class-resin-file-manager.php)
**Purpose**: File system operations

**Responsibilities**:
- Save markdown to correct directory structure
- Delete markdown files
- Generate file paths and URLs
- Ensure directories exist
- Handle bulk operations

**Key Methods**:
```php
public function save_markdown($post_id, $markdown): bool
public function delete_markdown($post_id): bool
public function get_markdown_path($post_id): string
public function get_markdown_url($post_id): string
public function ensure_directory_exists($path): bool
public function bulk_regenerate($post_types = []): array
```

**Directory Structure Logic**:
```php
// Base: /wp-content/uploads/resin/
// Path: {post-type}/{post-slug}.md
// Example: /wp-content/uploads/resin/pages/about-us.md
```

### 5. Metadata Manager (class-resin-metadata.php)
**Purpose**: LLM discoverability management

**Responsibilities**:
- Generate JSON-LD for individual posts
- Maintain site-wide llm.txt file
- Handle append vs. generate modes
- Inject metadata into pages

**Key Methods**:
```php
public function update_json_ld($post_id): array
public function update_llm_txt(): bool
public function inject_json_ld(): void
public function get_mode($type): string // 'append', 'generate', or 'disabled'
private function generate_llm_txt_content(): string
```

**JSON-LD Schema**:
```json
{
  "@context": "https://schema.org",
  "@type": "Article",
  "name": "Post Title",
  "url": "https://example.com/post-slug",
  "datePublished": "2026-02-23",
  "dateModified": "2026-02-23",
  "associatedMedia": {
    "@type": "MediaObject",
    "contentUrl": "https://example.com/wp-content/uploads/resin/posts/post-slug.md",
    "encodingFormat": "text/markdown",
    "description": "Markdown version of this content for LLM consumption"
  }
}
```

### 6. Admin Interface (class-resin-admin.php)
**Purpose**: User-facing settings and controls

**Responsibilities**:
- Register settings page
- Handle settings form submission
- Display status information
- Provide bulk regeneration interface
- Manage post type selection
- Display Big Pine Marketing branding (non-intrusive)

**Key Methods**:
```php
public function add_admin_menu(): void
public function register_settings(): void
public function render_settings_page(): void
public function handle_bulk_regenerate(): void
private function get_status_info(): array
private function render_branding_footer(): void
```

**Settings Structure**:
```php
[
  'enabled_post_types' => ['page', 'post', 'product'],
  'json_ld_mode' => 'generate', // 'append', 'generate', 'disabled'
  'llm_txt_mode' => 'generate',  // 'append', 'generate', 'disabled'
  'llm_txt_location' => 'root',  // 'root' or custom path
]
```

**Branding Footer**:
```php
private function render_branding_footer(): void {
    ?>
    <div class="resin-branding">
        <p>
            Built with care by <a href="https://bigpinemarketing.com" target="_blank">Big Pine Marketing</a>
            | <a href="https://wordpress.org/support/plugin/resin/reviews/#new-post">Rate this plugin ★★★★★</a>
            | <a href="https://github.com/bigpinemarketing/resin/issues" target="_blank">Report an issue</a>
        </p>
    </div>
    <?php
}
```

## Data Flow Diagrams

### Post Save Flow
```
User saves post in WordPress
         │
         ▼
save_post hook triggered
         │
         ▼
Hooks Handler validates:
  - Not autosave?
  - Not revision?
  - Post type enabled?
  - Post published?
         │
         ▼
Converter extracts & transforms content
         │
         ▼
File Manager saves markdown file
         │
         ▼
Metadata Manager updates:
  - JSON-LD for post
  - llm.txt file
         │
         ▼
Complete ✓
```

### Post Delete Flow
```
User deletes post
         │
         ▼
before_delete_post hook triggered
         │
         ▼
File Manager deletes markdown file
         │
         ▼
Metadata Manager regenerates llm.txt
         │
         ▼
Complete ✓
```

### LLM Access Flow
```
LLM visits page
         │
         ▼
Page loads with JSON-LD in <head>
         │
         ▼
LLM parses JSON-LD
         │
         ▼
LLM finds associatedMedia.contentUrl
         │
         ▼
LLM requests markdown file URL
         │
         ▼
WordPress rewrite rule catches request
         │
         ▼
Hooks Handler serves file with proper headers
         │
         ▼
LLM receives markdown content
```

## Security Considerations

### Input Validation
```php
// Always sanitize post IDs
$post_id = absint($post_id);

// Validate post exists and user has permission
if (!current_user_can('edit_post', $post_id)) {
    return false;
}

// Sanitize file paths
$path = sanitize_file_name($path);
```

### Nonce Verification
```php
// Admin form submissions
if (!wp_verify_nonce($_POST['resin_nonce'], 'resin_settings')) {
    wp_die('Security check failed');
}
```

### File System Security
```php
// Use WordPress Filesystem API
global $wp_filesystem;
WP_Filesystem();
$wp_filesystem->put_contents($file, $content, FS_CHMOD_FILE);

// Never trust user input for paths
// Always use controlled directory structure
```

## Performance Optimizations

### Caching Strategy
```php
// Cache markdown in post meta
update_post_meta($post_id, '_resin_markdown_hash', md5($markdown));

// Only regenerate if content changed
$current_hash = md5($new_content);
$stored_hash = get_post_meta($post_id, '_resin_markdown_hash', true);
if ($current_hash === $stored_hash) {
    return; // Skip regeneration
}
```

### Bulk Operations
```php
// Use batch processing for large sites
$posts = get_posts([
    'post_type' => $post_types,
    'posts_per_page' => 50,
    'paged' => $page
]);

// Consider using WP-Cron for background processing
wp_schedule_single_event(time(), 'resin_bulk_regenerate', [$page]);
```

## Error Handling

### Graceful Degradation
```php
try {
    $markdown = $converter->convert_post_to_markdown($post_id);
} catch (Exception $e) {
    error_log('Resin: Failed to convert post ' . $post_id . ': ' . $e->getMessage());
    return false; // Don't break the post save
}
```

### Logging
```php
// Use WordPress debug log
if (WP_DEBUG_LOG) {
    error_log('Resin: ' . $message);
}

// Admin notices for user-facing errors
add_action('admin_notices', function() {
    echo '<div class="notice notice-error"><p>Resin: ' . esc_html($message) . '</p></div>';
});
```

## Extension Points

### Filters
```php
// Allow modification of markdown content
$markdown = apply_filters('resin_markdown_content', $markdown, $post_id);

// Allow customization of JSON-LD
$json_ld = apply_filters('resin_json_ld', $json_ld, $post_id);

// Allow custom frontmatter
$frontmatter = apply_filters('resin_frontmatter', $frontmatter, $post);
```

### Actions
```php
// Fire after markdown is saved
do_action('resin_after_save_markdown', $post_id, $file_path);

// Fire after deletion
do_action('resin_after_delete_markdown', $post_id);

// Fire after bulk regeneration
do_action('resin_after_bulk_regenerate', $results);
```

## Testing Strategy

### Unit Tests
- Test converter with various HTML structures
- Test file path generation
- Test JSON-LD schema generation

### Integration Tests
- Test full save flow
- Test delete flow
- Test bulk operations

### Manual Testing Scenarios
1. Basic post save
2. Post with page builder content
3. Custom post type
4. Post deletion
5. Bulk regeneration
6. Settings changes
7. Public markdown access
