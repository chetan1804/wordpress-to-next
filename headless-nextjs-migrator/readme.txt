=== Headless WordPress → Next.js Migration Assistant ===
Contributors: yourname
Tags: headless, nextjs, jamstack, rest-api, gutenberg, seo, migration
Requires at least: 6.0
Tested up to: 6.4
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Transform your WordPress site into a headless CMS for Next.js applications. Expose content via REST API with Gutenberg block parsing and SEO support.

== Description ==

**Headless WordPress → Next.js Migration Assistant** is a production-ready plugin that converts your existing WordPress site into a headless CMS, making it the perfect backend for your Next.js frontend application.

= Features =

🚀 **Headless Mode**
* Disable WordPress frontend rendering
* Redirect all frontend traffic to your Next.js application
* Keep wp-admin and REST API fully functional

📡 **Custom REST API Endpoints**
* `/wp-json/headless-migrator/v1/pages` - Get all pages
* `/wp-json/headless-migrator/v1/posts` - Get all posts
* `/wp-json/headless-migrator/v1/menus` - Get navigation menus
* `/wp-json/headless-migrator/v1/media` - Get media library
* `/wp-json/headless-migrator/v1/site-settings` - Get site configuration
* `/wp-json/headless-migrator/v1/export` - Full site export

🧱 **Gutenberg Block Parser**
* Parse Gutenberg blocks into structured JSON
* Support for all core blocks (paragraph, heading, image, gallery, etc.)
* Easy to map to React components in Next.js
* No WordPress markup - clean JSON output

🔍 **SEO Export**
* Automatic detection of Yoast SEO, RankMath, and All in One SEO
* Export meta titles, descriptions, and canonical URLs
* Open Graph and Twitter Card metadata
* Robots meta tags support

🎨 **Menu Export**
* Export all registered menus
* Preserve hierarchical structure
* Clean JSON format for easy rendering in Next.js

📸 **Media Handling**
* Export image URLs with all sizes
* Alt text, captions, and metadata
* Width and height information
* Multiple image size support

⚙️ **Easy Configuration**
* Simple admin interface in Tools → Headless Migration
* Enable/disable features with checkboxes
* Set your Next.js frontend URL
* Control what gets exported

= Use Cases =

* Migrate existing WordPress site to Next.js
* Build a modern JAMstack site with WordPress as CMS
* Create high-performance frontend with Next.js
* Separate content management from presentation
* Build mobile apps consuming WordPress content

= Requirements =

* PHP 8.0 or higher
* WordPress 6.0 or higher
* Next.js application (for frontend)

= Next.js Integration =

After installing and configuring this plugin, you can fetch WordPress content in your Next.js application:

```javascript
// lib/wordpress.js
const WP_API_URL = 'https://your-site.com/wp-json/headless-migrator/v1/';

export async function getAllPosts() {
  const res = await fetch(`${WP_API_URL}posts`);
  return res.json();
}

export async function getPageBySlug(slug) {
  const res = await fetch(`${WP_API_URL}pages`);
  const pages = await res.json();
  return pages.data.find(page => page.slug === slug);
}
```

= Documentation =

For full documentation and examples, visit [plugin website](https://yourwebsite.com/docs).

= Support =

* [Documentation](https://yourwebsite.com/docs)
* [GitHub Repository](https://github.com/yourname/headless-nextjs-migrator)
* [Support Forum](https://wordpress.org/support/plugin/headless-nextjs-migrator/)

== Installation ==

= Automatic Installation =

1. Log in to your WordPress admin panel
2. Navigate to Plugins → Add New
3. Search for "Headless WordPress Next.js Migration"
4. Click "Install Now" and then "Activate"

= Manual Installation =

1. Download the plugin zip file
2. Extract the zip file
3. Upload the `headless-nextjs-migrator` folder to `/wp-content/plugins/`
4. Activate the plugin through the 'Plugins' menu in WordPress

= Configuration =

1. Go to Tools → Headless Migration in your WordPress admin
2. Enable Headless Mode
3. Enter your Next.js Frontend URL (e.g., https://my-nextjs-site.com)
4. Enable REST Export and SEO Export
5. Optionally enable "Disable WordPress Frontend" to redirect all traffic to Next.js
6. Save settings

= Next.js Setup =

Create a WordPress API helper in your Next.js project:

```javascript
// lib/wordpress.js
const WP_URL = process.env.NEXT_PUBLIC_WP_URL;
const API_URL = `${WP_URL}/wp-json/headless-migrator/v1/`;

export async function fetchAPI(endpoint) {
  const res = await fetch(`${API_URL}${endpoint}`);
  
  if (!res.ok) {
    throw new Error(`Failed to fetch ${endpoint}`);
  }
  
  return res.json();
}

export async function getAllPosts() {
  return fetchAPI('posts');
}

export async function getAllPages() {
  return fetchAPI('pages');
}
```

Then use it in your pages:

```javascript
// app/blog/page.js
import { getAllPosts } from '@/lib/wordpress';

export default async function BlogPage() {
  const { data: posts } = await getAllPosts();
  
  return (
    <div>
      {posts.map(post => (
        <article key={post.id}>
          <h2>{post.title}</h2>
          <div dangerouslySetInnerHTML={{ __html: post.content }} />
        </article>
      ))}
    </div>
  );
}
```

== Frequently Asked Questions ==

= Will this plugin break my existing WordPress site? =

No. The plugin adds new REST API endpoints and optional redirection. If you don't enable "Disable WordPress Frontend", your site will continue to work normally. You can test the API endpoints before enabling headless mode.

= Do I need to have a Next.js site already running? =

It's recommended to have your Next.js site ready before enabling the "Disable WordPress Frontend" option. However, you can start building your Next.js site while the WordPress frontend is still active.

= Can I use this with other frontend frameworks like React, Vue, or Nuxt? =

Yes! While this plugin is optimized for Next.js, the REST API endpoints work with any JavaScript framework. The JSON output is framework-agnostic.

= Does this work with Gutenberg blocks? =

Yes! The plugin includes a powerful Gutenberg block parser that converts blocks to structured JSON, making it easy to render them in your Next.js components.

= What happens to my SEO? =

The plugin exports all SEO metadata from popular plugins (Yoast, RankMath, All in One SEO). You'll need to implement meta tags in your Next.js application using this data. Next.js has excellent SEO support with next-seo or built-in metadata.

= Can I preview content before publishing? =

Yes! The plugin supports WordPress preview functionality. You can create a preview system in your Next.js application using WordPress preview links.

= Will my WordPress admin still work? =

Yes! The admin area (wp-admin) remains fully functional. The plugin only affects the frontend when headless mode is enabled.

= How do I handle authentication for protected content? =

You can use WordPress Application Passwords or JWT authentication. The plugin provides public REST endpoints by default, but you can extend it with authentication middleware.

= Can I export custom post types? =

Yes! The plugin automatically exports all public custom post types through the `/export` endpoint.

= Does this work with WooCommerce? =

This plugin focuses on content delivery. For WooCommerce, you should use the official WooCommerce REST API in combination with this plugin.

== Screenshots ==

1. Admin settings page - Configure headless mode and Next.js URL
2. REST API endpoints overview - List of available endpoints
3. Next.js integration guide - Code examples
4. Block parser output - Structured JSON from Gutenberg blocks
5. SEO metadata export - Yoast/RankMath integration

== Changelog ==

= 1.0.0 - 2025-12-31 =
* Initial release
* REST API endpoints for pages, posts, menus, and media
* Gutenberg block parser with support for all core blocks
* SEO export for Yoast SEO, RankMath, and All in One SEO
* Frontend redirect to Next.js application
* Admin settings interface
* Full site export functionality
* Menu hierarchy support
* Featured image export with multiple sizes
* Categories and tags support
* Custom post types support

== Upgrade Notice ==

= 1.0.0 =
Initial release of the plugin. No upgrade needed.

== Development ==

This plugin is actively developed on GitHub. Contributions are welcome!

**GitHub Repository:** https://github.com/yourname/headless-nextjs-migrator

= Contributing =

1. Fork the repository
2. Create your feature branch
3. Commit your changes
4. Push to the branch
5. Create a Pull Request

= Filters and Hooks =

The plugin provides several filters for customization:

**Filters:**

* `headless_nextjs_skip_redirect` - Skip redirect for specific conditions
* `headless_nextjs_redirect_url` - Modify the redirect URL
* `headless_nextjs_api_response` - Modify API response data

**Actions:**

* `headless_nextjs_before_redirect` - Before redirecting to Next.js
* `headless_nextjs_after_export` - After exporting content

== Privacy Policy ==

This plugin does not collect or store any user data. It only provides REST API endpoints to expose your WordPress content.

== Credits ==

Developed by [Your Name](https://yourwebsite.com)

== License ==

This plugin is licensed under GPLv2 or later.

== Additional Resources ==

* [Next.js Documentation](https://nextjs.org/docs)
* [WordPress REST API Handbook](https://developer.wordpress.org/rest-api/)
* [Gutenberg Block API](https://developer.wordpress.org/block-editor/)
* [JAMstack Best Practices](https://jamstack.org/best-practices/)
