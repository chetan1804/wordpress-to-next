# Headless WordPress → Next.js Migration Assistant

[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-blue.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-8.0%2B-purple.svg)](https://www.php.net/)
[![Next.js](https://img.shields.io/badge/Next.js-Compatible-black.svg)](https://nextjs.org/)
[![License](https://img.shields.io/badge/License-GPL%20v2%2B-green.svg)](https://www.gnu.org/licenses/gpl-2.0.html)

Transform your WordPress site into a powerful headless CMS for Next.js applications. This production-ready plugin exposes your WordPress content via REST API with full Gutenberg block parsing, SEO support, and intelligent frontend redirection.

---

## 🚀 Features

### Core Functionality

- ✅ **Headless Mode** - Disable WordPress frontend and redirect to Next.js
- ✅ **Custom REST API** - Optimized endpoints for Next.js consumption
- ✅ **Gutenberg Parser** - Convert blocks to structured JSON
- ✅ **SEO Export** - Support for Yoast, RankMath, All in One SEO
- ✅ **Menu Export** - Hierarchical navigation structure
- ✅ **Media Handling** - Images with multiple sizes and metadata
- ✅ **Full Export** - Complete site export to JSON

### Technical Features

- 🔒 **Secure** - Nonce verification, capability checks, sanitized inputs
- ⚡ **Performance** - Optimized queries, efficient data structures
- 🎯 **Production-Ready** - No placeholders, complete implementation
- 🔌 **Extensible** - Filters and hooks for customization
- 📱 **Framework-Agnostic** - Works with any JavaScript framework

---

## 📋 Requirements

- PHP 8.0 or higher
- WordPress 6.0 or higher
- Next.js 13+ (recommended for frontend)

---

## 📦 Installation

### Method 1: WordPress Admin

1. Download the plugin zip file
2. Go to **Plugins → Add New → Upload Plugin**
3. Choose the zip file and click **Install Now**
4. Activate the plugin

### Method 2: Manual Installation

1. Download or clone this repository
2. Upload the `headless-nextjs-migrator` folder to `/wp-content/plugins/`
3. Activate the plugin through the **Plugins** menu in WordPress

### Method 3: Composer (for developers)

```bash
composer require yourname/headless-nextjs-migrator
```

---

## ⚙️ Configuration

### WordPress Setup

1. Navigate to **Tools → Headless Migration** in WordPress admin
2. Configure the following settings:

   **Headless Mode Configuration:**

   - ☑️ Enable Headless Mode
   - 🔗 Next.js Frontend URL: `https://your-nextjs-site.com`
   - ☑️ Disable WordPress Frontend (optional - redirects all traffic to Next.js)

   **API & Export Settings:**

   - ☑️ Enable REST Export
   - ☑️ Enable SEO Export

3. Click **Save Settings**

### Next.js Setup

#### 1. Create WordPress API Utility

Create `lib/wordpress.js`:

```javascript
const WP_URL = process.env.NEXT_PUBLIC_WORDPRESS_URL;
const API_BASE = `${WP_URL}/wp-json/headless-migrator/v1`;

/**
 * Fetch data from WordPress API
 */
async function fetchAPI(endpoint, options = {}) {
  const url = `${API_BASE}${endpoint}`;

  const response = await fetch(url, {
    headers: {
      "Content-Type": "application/json",
    },
    ...options,
  });

  if (!response.ok) {
    throw new Error(`API Error: ${response.status} ${response.statusText}`);
  }

  return response.json();
}

/**
 * Get all posts
 */
export async function getAllPosts(page = 1, perPage = 10) {
  return fetchAPI(`/posts?page=${page}&per_page=${perPage}`);
}

/**
 * Get single post by ID
 */
export async function getPost(id) {
  return fetchAPI(`/posts/${id}`);
}

/**
 * Get all pages
 */
export async function getAllPages() {
  return fetchAPI("/pages");
}

/**
 * Get single page by ID
 */
export async function getPage(id) {
  return fetchAPI(`/pages/${id}`);
}

/**
 * Get all menus
 */
export async function getMenus() {
  return fetchAPI("/menus");
}

/**
 * Get site settings
 */
export async function getSiteSettings() {
  return fetchAPI("/site-settings");
}

/**
 * Get full export
 */
export async function getFullExport() {
  return fetchAPI("/export");
}
```

#### 2. Environment Variables

Create `.env.local`:

```env
NEXT_PUBLIC_WORDPRESS_URL=https://your-wordpress-site.com
```

#### 3. Fetch Data in Pages

Example blog page (`app/blog/page.js`):

```javascript
import { getAllPosts } from "@/lib/wordpress";

export const revalidate = 60; // Revalidate every 60 seconds

export default async function BlogPage() {
  const { data: posts, pagination } = await getAllPosts();

  return (
    <div className="container mx-auto px-4 py-8">
      <h1 className="text-4xl font-bold mb-8">Blog</h1>

      <div className="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
        {posts.map((post) => (
          <article key={post.id} className="border rounded-lg overflow-hidden">
            {post.featured_media && (
              <img
                src={post.featured_media.sizes.medium.url}
                alt={post.featured_media.alt}
                className="w-full h-48 object-cover"
              />
            )}

            <div className="p-6">
              <h2 className="text-2xl font-semibold mb-2">
                <a href={`/blog/${post.slug}`}>{post.title}</a>
              </h2>

              <div className="text-gray-600 mb-4">{post.excerpt}</div>

              <div className="flex items-center justify-between">
                <span className="text-sm text-gray-500">
                  {new Date(post.date).toLocaleDateString()}
                </span>
                <a
                  href={`/blog/${post.slug}`}
                  className="text-blue-600 hover:underline">
                  Read more →
                </a>
              </div>
            </div>
          </article>
        ))}
      </div>
    </div>
  );
}
```

#### 4. Render Gutenberg Blocks

Create `components/BlockRenderer.js`:

```javascript
export default function BlockRenderer({ blocks }) {
  if (!blocks || blocks.length === 0) return null;

  return blocks.map((block, index) => {
    switch (block.blockName) {
      case "core/paragraph":
        return (
          <p
            key={index}
            className={`mb-4 ${block.align ? `text-${block.align}` : ""}`}>
            {block.content}
          </p>
        );

      case "core/heading":
        const HeadingTag = `h${block.level}`;
        return (
          <HeadingTag
            key={index}
            className={`font-bold mb-4 ${
              block.align ? `text-${block.align}` : ""
            }`}>
            {block.content}
          </HeadingTag>
        );

      case "core/image":
        return (
          <figure key={index} className="my-8">
            <img
              src={block.url}
              alt={block.alt}
              width={block.width}
              height={block.height}
              className="w-full h-auto"
            />
            {block.caption && (
              <figcaption className="text-sm text-gray-600 mt-2">
                {block.caption}
              </figcaption>
            )}
          </figure>
        );

      case "core/list":
        const ListTag = block.ordered ? "ol" : "ul";
        return (
          <ListTag
            key={index}
            className={block.ordered ? "list-decimal" : "list-disc"}>
            {block.values.map((item, i) => (
              <li key={i}>{item}</li>
            ))}
          </ListTag>
        );

      case "core/quote":
        return (
          <blockquote
            key={index}
            className="border-l-4 border-gray-300 pl-4 italic my-4">
            {block.value}
            {block.citation && (
              <cite className="block text-sm text-gray-600 mt-2">
                — {block.citation}
              </cite>
            )}
          </blockquote>
        );

      case "core/code":
        return (
          <pre key={index} className="bg-gray-100 p-4 rounded overflow-x-auto">
            <code>{block.content}</code>
          </pre>
        );

      // Add more block types as needed

      default:
        // Fallback to innerHTML for unsupported blocks
        if (block.innerHTML) {
          return (
            <div
              key={index}
              dangerouslySetInnerHTML={{ __html: block.innerHTML }}
            />
          );
        }
        return null;
    }
  });
}
```

Use it in your post page:

```javascript
import BlockRenderer from "@/components/BlockRenderer";
import { getPost } from "@/lib/wordpress";

export default async function PostPage({ params }) {
  const post = await getPost(params.id);

  return (
    <article className="container mx-auto px-4 py-8 max-w-3xl">
      <h1 className="text-4xl font-bold mb-4">{post.title}</h1>

      <div className="text-gray-600 mb-8">
        {new Date(post.date).toLocaleDateString()} by {post.author.name}
      </div>

      {post.featured_media && (
        <img
          src={post.featured_media.sizes.large.url}
          alt={post.featured_media.alt}
          className="w-full h-auto mb-8 rounded-lg"
        />
      )}

      <div className="prose lg:prose-xl">
        {post.blocks ? (
          <BlockRenderer blocks={post.blocks} />
        ) : (
          <div dangerouslySetInnerHTML={{ __html: post.content }} />
        )}
      </div>
    </article>
  );
}
```

#### 5. Add SEO Metadata

Create `app/blog/[slug]/page.js`:

```javascript
import { getPost } from "@/lib/wordpress";

export async function generateMetadata({ params }) {
  const post = await getPost(params.id);

  return {
    title: post.seo.title,
    description: post.seo.description,
    openGraph: {
      title: post.seo.og.title,
      description: post.seo.og.description,
      images: [post.seo.og.image],
      url: post.seo.og.url,
    },
    twitter: {
      card: "summary_large_image",
      title: post.seo.twitter.title,
      description: post.seo.twitter.description,
      images: [post.seo.twitter.image],
    },
  };
}

export default async function PostPage({ params }) {
  // ... component code
}
```

---

## 📚 API Endpoints

All endpoints are available at: `/wp-json/headless-migrator/v1/`

### GET `/pages`

Retrieve all pages with pagination.

**Query Parameters:**

- `page` (default: 1) - Page number
- `per_page` (default: 10) - Items per page
- `status` (default: 'publish') - Post status

**Response:**

```json
{
  "data": [...],
  "pagination": {
    "total": 50,
    "pages": 5,
    "current": 1,
    "per_page": 10
  }
}
```

### GET `/posts`

Retrieve all posts with pagination.

### GET `/pages/{id}`

Get a single page by ID.

### GET `/posts/{id}`

Get a single post by ID.

### GET `/menus`

Get all registered menus with hierarchical structure.

### GET `/media`

Get media library items.

### GET `/site-settings`

Get site-wide settings (name, description, URL, etc.).

### GET `/export`

Get complete site export (pages, posts, menus, media, etc.).

---

## 🎨 Customization

### Filters

**Skip Redirect:**

```php
add_filter('headless_nextjs_skip_redirect', function($skip) {
    // Skip redirect for specific conditions
    if (isset($_GET['preview'])) {
        return true;
    }
    return $skip;
});
```

**Modify Redirect URL:**

```php
add_filter('headless_nextjs_redirect_url', function($url, $nextjs_url, $path) {
    // Modify redirect URL
    return $url;
}, 10, 3);
```

### Actions

**Before Redirect:**

```php
add_action('headless_nextjs_before_redirect', function() {
    // Execute code before redirecting
});
```

---

## 🔒 Security Features

- ✅ Nonce verification for all settings
- ✅ Capability checks (`manage_options`)
- ✅ Sanitized and escaped outputs
- ✅ Validated inputs
- ✅ Read-only REST endpoints (no write access)
- ✅ CORS headers for Next.js domain

---

## 🐛 Troubleshooting

### Redirect Not Working

- Ensure "Disable WordPress Frontend" is enabled
- Check that Next.js URL is correctly configured
- Clear WordPress and browser cache

### REST API Not Accessible

- Check permalink settings (must be enabled)
- Verify "Enable REST Export" is checked
- Test endpoint directly in browser

### Blocks Not Parsing

- Ensure content is created with Gutenberg
- Classic editor content will use HTML fallback
- Check `has_blocks()` returns true

---

## 📖 Documentation

- [Next.js Documentation](https://nextjs.org/docs)
- [WordPress REST API Handbook](https://developer.wordpress.org/rest-api/)
- [Gutenberg Block API](https://developer.wordpress.org/block-editor/)

---

## 🤝 Contributing

Contributions are welcome! Please:

1. Fork the repository
2. Create a feature branch
3. Commit your changes
4. Push to the branch
5. Open a Pull Request

---

## 📄 License

This plugin is licensed under [GPL v2 or later](https://www.gnu.org/licenses/gpl-2.0.html).

---

## 👨‍💻 Author

Developed by [Your Name](https://yourwebsite.com)

---

## 🙏 Support

- [Documentation](https://yourwebsite.com/docs)
- [GitHub Issues](https://github.com/yourname/headless-nextjs-migrator/issues)
- [WordPress Support Forum](https://wordpress.org/support/plugin/headless-nextjs-migrator/)

---

## ⭐ Show Your Support

If this plugin helped you, please consider:

- ⭐ Starring this repository
- 📝 Writing a review on WordPress.org
- 🐦 Sharing on social media
- ☕ [Buy me a coffee](https://yourwebsite.com/donate)

---

Made with ❤️ for the WordPress and Next.js communities
