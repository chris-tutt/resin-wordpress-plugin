# Resin Development Notes

## Project Origin
- **Date Started**: 2026-02-23
- **Goal**: Build a WordPress plugin to convert content to markdown and make it LLM-discoverable
- **Name**: Resin (preserves and makes content accessible)

## Key Decisions Made

### 2026-02-23 - Initial Planning

#### Content Types
- **Decision**: Support all public post types (pages, posts, custom types)
- **Rationale**: Maximum flexibility and usefulness across different WordPress setups

#### Storage Location
- **Decision**: `wp-content/uploads/resin/`
- **Rationale**:
  - Standard WordPress uploads directory
  - Included in backups
  - Persists across plugin updates
  - Easy to serve publicly

#### Discovery Method
- **Decision**: Flexible backend - admin chooses append vs. generate for both JSON-LD and llm.txt
- **Rationale**:
  - Some sites may already have JSON-LD from SEO plugins
  - Provides maximum compatibility
  - Allows incremental adoption

#### HTML-to-Markdown Conversion
- **Decision**: Use `league/html-to-markdown` library
- **Rationale**:
  - Well-maintained and popular
  - Handles complex HTML from page builders
  - Extensible with custom rules
  - Better than building from scratch

#### Page Builder Compatibility
- **Decision**: Extract rendered HTML using WordPress filters
- **Rationale**:
  - Works with all page builders (Elementor, WPBakery, Gutenberg, Divi, etc.)
  - Future-proof approach
  - Simpler than parsing builder-specific data structures

#### Trigger for Regeneration
- **Decision**: Auto-regenerate on post save/update
- **Rationale**:
  - Ensures markdown is always up-to-date
  - No manual intervention required
  - Can add bulk regeneration as backup option

#### Public Accessibility
- **Decision**: Yes, markdown files publicly accessible via URL
- **Rationale**:
  - LLMs need to fetch the files
  - Predictable URL structure is helpful
  - Can add access controls later if needed

## Technical Considerations

### Security
- Use WordPress Filesystem API (not direct file operations)
- Sanitize all inputs
- Validate post IDs and permissions
- Use nonces for admin actions
- Skip private/password-protected posts

### Performance
- Cache markdown hash to avoid unnecessary regeneration
- Consider WP-Cron for bulk operations on large sites
- Use WordPress object cache where appropriate
- Batch process for bulk regeneration

### Edge Cases to Remember
- Posts with duplicate slugs in different post types
- Very large content (memory limits)
- Special characters in slugs
- Posts without content
- Password-protected posts
- Private posts
- Autosaves and revisions (skip these)

## Open Questions

### HTML-to-Markdown Fine-Tuning
- Do we need custom conversion rules for specific HTML patterns?
- How should we handle images? (Keep as markdown image syntax)
- What about embedded media (videos, iframes)?
- Should we clean out page builder wrapper divs more aggressively?

### Frontmatter Format
- What metadata should we include?
  - Title (yes)
  - Date published (yes)
  - Date modified (yes)
  - Author (maybe?)
  - Categories/tags (maybe?)
  - Featured image URL (maybe?)
  - Custom fields (maybe?)

### llm.txt Format
- Should we group by post type? (probably yes)
- Should we include dates?
- Should we include excerpts?
- Where should the file be located? (root? /llm.txt?)

### Admin UI/UX
- Should we show preview of markdown?
- Should we allow manual regeneration per-post?
- Should we have a "test" mode?
- What status info is most useful?

## Ideas for Future

### v1.1+
- WP-CLI commands (`wp resin regenerate --all`)
- Analytics dashboard (track when LLMs fetch files)
- Custom templates for markdown output
- Support for custom frontmatter fields
- Markdown flavor selection (GFM, CommonMark, etc.)

### v2.0+
- Multi-site support
- Multi-language support (WPML, Polylang)
- Image conversion/optimization for markdown
- Sitemap integration
- RSS feed for markdown updates
- API endpoints for external access
- Webhook notifications when content updates

### Integrations
- Yoast SEO (use their schema.org data?)
- Rank Math (similar to Yoast)
- ACF (Advanced Custom Fields) - include custom field data?
- WooCommerce - product descriptions as markdown?

## Testing Strategy

### Phase 1: Manual Testing
- Test with vanilla WordPress
- Test with Gutenberg blocks
- Test with Elementor
- Test with WPBakery
- Test with custom post types

### Phase 2: Automated Testing
- PHPUnit for converter class
- Integration tests for save_post hook
- Test various HTML structures
- Test edge cases

### Phase 3: Real-World Testing
- Install on test site
- Generate content with different builders
- Test bulk regeneration with 100+ posts
- Performance testing
- Security audit

## Development Environment

### Local Setup
- WordPress local development environment
- Composer installed
- Git for version control
- IDE with PHP support

### WordPress Environment
- Minimum: WordPress 5.0
- Recommended: Latest stable
- PHP 7.4+ required
- Test with PHP 8.0+

## Resources

### Documentation
- [WordPress Plugin Handbook](https://developer.wordpress.org/plugins/)
- [league/html-to-markdown Docs](https://github.com/thephpleague/html-to-markdown)
- [Schema.org Documentation](https://schema.org/)
- [Anthropic's llm.txt Spec](https://llm.txt)

### Similar Projects/Inspiration
- Jekyll export plugins
- Static site generator plugins
- SEO plugins with JSON-LD
- Content export tools

## Business Model Decision ✅

**Decision Made**: Skip all data collection and analytics

**Reasoning**:
- Simpler development and maintenance
- Faster WordPress.org approval process
- No privacy compliance headaches (GDPR, CCPA)
- Better user trust and reviews
- Privacy-first approach is a marketing advantage
- WordPress.org provides installation statistics
- Focus on adoption over email lists
- Organic lead generation through quality and branding

**Marketing Approach**:
- Clean, non-intrusive branding in admin
- "Privacy-first" as a selling point
- Link to Big Pine Marketing in plugin
- Encourage WordPress.org reviews
- Build authority through support and content
- No tracking, no phone-home, no emails

**Success Metrics**:
- WordPress.org active installations count
- Download trends
- Support forum engagement
- Website traffic from plugin referrals
- Inbound contact requests mentioning Resin

## Questions for User

- [ ] Do we want to include images in the markdown? (as URLs or skip them?)
- [ ] Should we support custom markdown templates?
- [ ] Do we need multisite support from v1?
- [ ] Should we add rate limiting or access controls for markdown files?

## Changelog

### Planning Phase (2026-02-23)
- Initial requirements gathering
- Architecture design
- Technology selection
- Documentation creation

---

**Next Steps**:
1. Review and approve plan
2. Set up GitHub repository
3. Initialize composer.json
4. Build main plugin file
5. Implement core converter class
