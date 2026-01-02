# Changelog

All notable changes to the Headless WordPress → Next.js Migration Assistant plugin will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [1.0.0] - 2025-12-31

### Added

- **Core Plugin Infrastructure**

  - Plugin bootstrap and initialization system
  - Settings management with WordPress Settings API
  - Admin interface with comprehensive settings page
  - Activation and deactivation hooks with default option setup

- **REST API Endpoints**

  - `/wp-json/headless-migrator/v1/pages` - Paginated pages endpoint
  - `/wp-json/headless-migrator/v1/posts` - Paginated posts endpoint
  - `/wp-json/headless-migrator/v1/pages/{id}` - Single page endpoint
  - `/wp-json/headless-migrator/v1/posts/{id}` - Single post endpoint
  - `/wp-json/headless-migrator/v1/menus` - Navigation menus with hierarchy
  - `/wp-json/headless-migrator/v1/media` - Media library items
  - `/wp-json/headless-migrator/v1/site-settings` - Site configuration
  - `/wp-json/headless-migrator/v1/export` - Full site export

- **Gutenberg Block Parser**

  - Complete parsing of Gutenberg blocks to structured JSON
  - Support for all core blocks:
    - Paragraph, Heading, Image, Gallery
    - List, Quote, Pull Quote, Code
    - Button, Buttons, Columns, Column
    - Group, Cover, Separator, Spacer
    - Embed, Video, Audio, File
    - Table, HTML, Shortcode
  - Hierarchical inner blocks support
  - Block attributes and metadata extraction
  - Image data enrichment with multiple sizes
  - List item extraction from HTML
  - Code content parsing

- **SEO Integration**

  - Automatic detection of installed SEO plugins
  - Yoast SEO support:
    - Meta title and description
    - Canonical URLs
    - Robots meta tags
    - Open Graph data
    - Twitter Card data
  - RankMath support with full metadata
  - All in One SEO support
  - Fallback to WordPress defaults
  - Site-wide SEO settings export

- **Content Export System**

  - Full site export to JSON format
  - Pages export with pagination
  - Posts export with categories and tags
  - Custom post types detection and export
  - Navigation menus with hierarchical structure
  - Media library export with metadata
  - Categories and tags export
  - Site information and settings
  - Export to file functionality
  - Export file management

- **Frontend Redirect Handler**

  - Intelligent redirect to Next.js application
  - Conditional redirect based on settings
  - Exclusion rules for admin, API, and system requests
  - Exclusions for:
    - WordPress admin (`wp-admin`)
    - REST API requests (`/wp-json/`)
    - Login/register pages
    - XML-RPC requests
    - AJAX requests
    - Cron jobs
    - Feed requests
    - Robots.txt and sitemaps
    - Preview requests
  - Path preservation in redirects
  - Query string forwarding
  - Custom header injection
  - CORS headers for Next.js domain
  - Theme disabling in headless mode
  - Blank template fallback

- **Admin Interface**

  - Comprehensive settings page under Tools menu
  - Current status dashboard
  - API endpoints documentation
  - Next.js integration guide with code examples
  - Success and warning notices
  - Inline styles for enhanced UX
  - API endpoint URL display
  - Configuration validation

- **Security Features**

  - Nonce verification for settings
  - Capability checks (`manage_options`)
  - Input sanitization and validation
  - Output escaping
  - URL validation for Next.js frontend URL
  - Read-only REST API endpoints
  - CORS control

- **Documentation**

  - Comprehensive README.md with setup guide
  - Installation guide (INSTALLATION.md)
  - WordPress readme.txt for plugin directory
  - Code examples for Next.js integration
  - Block rendering examples
  - SEO implementation guide
  - API reference documentation
  - FAQ section
  - Troubleshooting guide

- **Developer Features**
  - Extensible architecture with hooks and filters
  - `headless_nextjs_skip_redirect` filter
  - `headless_nextjs_redirect_url` filter
  - Custom action hooks
  - Singleton pattern for main classes
  - PSR-4 style autoloading preparation
  - Namespaced code
  - Comprehensive inline documentation

### Technical Details

**Architecture:**

- Object-oriented PHP design
- Namespace: `HeadlessNextJS`
- Singleton pattern for component initialization
- Modular file structure

**File Structure:**

```
headless-nextjs-migrator/
├── headless-nextjs-migrator.php  # Main plugin file
├── includes/
│   ├── Settings.php              # Settings management
│   ├── Admin.php                 # Admin interface
│   ├── RestApi.php               # REST API endpoints
│   ├── Blocks.php                # Gutenberg parser
│   ├── Seo.php                   # SEO metadata handler
│   ├── Exporter.php              # Content exporter
│   └── Redirect.php              # Frontend redirect
├── assets/
│   └── admin.css                 # Admin styles
├── README.md                     # Developer documentation
├── INSTALLATION.md               # Setup guide
├── readme.txt                    # WordPress plugin readme
└── CHANGELOG.md                  # This file
```

**Database:**

- Uses WordPress Options API
- Option prefix: `headless_nextjs_`
- No custom tables required
- Options:
  - `headless_nextjs_headless_mode_enabled`
  - `headless_nextjs_nextjs_frontend_url`
  - `headless_nextjs_rest_export_enabled`
  - `headless_nextjs_seo_export_enabled`
  - `headless_nextjs_disable_wp_frontend`

**Performance:**

- Efficient WP_Query usage
- Conditional loading of components
- REST API caching support
- Optimized block parsing
- Minimal database queries

**Compatibility:**

- WordPress 6.0+
- PHP 8.0+
- Gutenberg/Block Editor
- Classic Editor (HTML fallback)
- WooCommerce compatible (content only)
- Multisite compatible

### Requirements

- PHP 8.0 or higher
- WordPress 6.0 or higher
- Permalinks enabled (not "Plain")
- Next.js 13+ recommended for frontend

### Supported SEO Plugins

- Yoast SEO (all versions)
- RankMath (all versions)
- All in One SEO (AIOSEO)

### Browser Compatibility

- Admin interface tested on:
  - Chrome/Edge (latest)
  - Firefox (latest)
  - Safari (latest)

---

## [Unreleased]

### Planned Features

- Authentication support (JWT, Application Passwords)
- Webhook notifications for content changes
- Incremental static regeneration (ISR) support
- Advanced custom fields (ACF) integration
- WooCommerce products endpoint
- Custom taxonomy support
- Author archive endpoints
- Search endpoint
- Related posts functionality
- Content preview system
- Rate limiting for API endpoints
- API key authentication option
- GraphQL endpoint option
- Batch export optimization
- CLI commands for export
- Import/migration tools
- Performance monitoring
- Admin dashboard widgets
- One-click Next.js deployment
- Template suggestions
- Block validation
- Content staging support

---

## Version History

### Version Naming Convention

- **Major.Minor.Patch** (e.g., 1.0.0)
- **Major**: Breaking changes, major new features
- **Minor**: New features, backwards compatible
- **Patch**: Bug fixes, minor improvements

### Support Policy

- Latest major version: Full support
- Previous major version: Security updates only
- Older versions: Not supported

---

## Contributing

See [README.md](README.md#-contributing) for contribution guidelines.

---

## License

GPL v2 or later. See [LICENSE](https://www.gnu.org/licenses/gpl-2.0.html).

---

## Credits

### Author

Developed by [Your Name](https://yourwebsite.com)

### Contributors

- [Contributor names will be added here]

### Special Thanks

- WordPress Core Team
- Next.js Team
- Gutenberg Development Team
- SEO Plugin Developers (Yoast, RankMath, AIOSEO)

---

## Links

- [Plugin Homepage](https://yourwebsite.com)
- [Documentation](https://yourwebsite.com/docs)
- [GitHub Repository](https://github.com/yourname/headless-nextjs-migrator)
- [WordPress Plugin Directory](https://wordpress.org/plugins/headless-nextjs-migrator/)
- [Support Forum](https://wordpress.org/support/plugin/headless-nextjs-migrator/)
- [Issue Tracker](https://github.com/yourname/headless-nextjs-migrator/issues)

---

**Note**: This is the initial release. We welcome feedback, bug reports, and feature requests!
