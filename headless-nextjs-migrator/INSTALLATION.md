# Installation and Usage Guide

## Table of Contents

1. [Quick Start](#quick-start)
2. [WordPress Setup](#wordpress-setup)
3. [Next.js Setup](#nextjs-setup)
4. [API Reference](#api-reference)
5. [Advanced Usage](#advanced-usage)
6. [Troubleshooting](#troubleshooting)

---

## Quick Start

### Prerequisites

- WordPress 6.0+ with PHP 8.0+
- Node.js 18+ and npm/yarn
- Next.js 13+ project (or create new one)

### 5-Minute Setup

**Step 1: Install WordPress Plugin**

```bash
# Upload plugin to WordPress
cd /path/to/wordpress/wp-content/plugins/
# Extract plugin files to headless-nextjs-migrator/
```

**Step 2: Activate & Configure**

1. Go to WordPress Admin → Plugins
2. Activate "Headless WordPress → Next.js Migration Assistant"
3. Go to Tools → Headless Migration
4. Enable Headless Mode
5. Set Next.js URL (e.g., `http://localhost:3000`)
6. Save Settings

**Step 3: Test API**
Visit: `https://your-wordpress-site.com/wp-json/headless-migrator/v1/posts`

**Step 4: Create Next.js App**

```bash
npx create-next-app@latest my-nextjs-blog
cd my-nextjs-blog
```

**Step 5: Add WordPress Integration**

```bash
# Create lib directory
mkdir lib
```

Create `lib/wordpress.js` (see Next.js Setup section)

**Step 6: Fetch Content**

```javascript
// app/page.js
import { getAllPosts } from "@/lib/wordpress";

export default async function Home() {
  const { data: posts } = await getAllPosts();
  return (
    <main>
      <h1>My Blog</h1>
      {posts.map((post) => (
        <article key={post.id}>
          <h2>{post.title}</h2>
          <div dangerouslySetInnerHTML={{ __html: post.excerpt }} />
        </article>
      ))}
    </main>
  );
}
```

---

## WordPress Setup

### Initial Configuration

#### 1. Plugin Settings

Navigate to **Tools → Headless Migration**

**Headless Mode Configuration:**

- ✅ **Enable Headless Mode**

  - Activates the headless features
  - Enables custom REST API endpoints
  - WordPress acts as CMS only

- 🔗 **Next.js Frontend URL**

  - Enter your Next.js app URL
  - Examples:
    - Development: `http://localhost:3000`
    - Production: `https://my-nextjs-site.com`
  - Used for CORS and redirects

- ⚠️ **Disable WordPress Frontend** (Optional)
  - Redirects ALL frontend traffic to Next.js
  - WordPress admin remains accessible
  - **Warning:** Enable only when Next.js site is live!

**API & Export Settings:**

- ✅ **Enable REST Export**

  - Enables custom REST API endpoints
  - Required for content fetching

- ✅ **Enable SEO Export**
  - Exports SEO metadata from Yoast/RankMath
  - Includes Open Graph and Twitter Card data

#### 2. Permalink Settings

Ensure permalinks are enabled:

1. Go to **Settings → Permalinks**
2. Select any option except "Plain"
3. Recommended: "Post name"
4. Click **Save Changes**

#### 3. Optional: Install SEO Plugin

For best results, install one of:

- Yoast SEO (recommended)
- RankMath
- All in One SEO

---

## Next.js Setup

### Step-by-Step Implementation

#### 1. Create WordPress API Utility

**File: `lib/wordpress.js`**

```javascript
const WP_URL = process.env.NEXT_PUBLIC_WORDPRESS_URL;
const API_BASE = `${WP_URL}/wp-json/headless-migrator/v1`;

class WordPressAPI {
  async fetch(endpoint, options = {}) {
    const url = `${API_BASE}${endpoint}`;

    try {
      const response = await fetch(url, {
        headers: {
          "Content-Type": "application/json",
        },
        next: { revalidate: 60 }, // Cache for 60 seconds
        ...options,
      });

      if (!response.ok) {
        throw new Error(`API Error: ${response.status}`);
      }

      return await response.json();
    } catch (error) {
      console.error(`WordPress API Error (${endpoint}):`, error);
      throw error;
    }
  }

  // Posts
  async getAllPosts(params = {}) {
    const query = new URLSearchParams(params).toString();
    return this.fetch(`/posts${query ? "?" + query : ""}`);
  }

  async getPost(id) {
    return this.fetch(`/posts/${id}`);
  }

  async getPostBySlug(slug) {
    const { data } = await this.getAllPosts();
    return data.find((post) => post.slug === slug);
  }

  // Pages
  async getAllPages(params = {}) {
    const query = new URLSearchParams(params).toString();
    return this.fetch(`/pages${query ? "?" + query : ""}`);
  }

  async getPage(id) {
    return this.fetch(`/pages/${id}`);
  }

  async getPageBySlug(slug) {
    const { data } = await this.getAllPages();
    return data.find((page) => page.slug === slug);
  }

  // Menus
  async getMenus() {
    return this.fetch("/menus");
  }

  async getMenuBySlug(slug) {
    const menus = await this.getMenus();
    return menus.find((menu) => menu.slug === slug);
  }

  // Site Settings
  async getSiteSettings() {
    return this.fetch("/site-settings");
  }

  // Media
  async getMedia(params = {}) {
    const query = new URLSearchParams(params).toString();
    return this.fetch(`/media${query ? "?" + query : ""}`);
  }

  // Full Export
  async getFullExport() {
    return this.fetch("/export");
  }
}

// Export singleton instance
export const wordpress = new WordPressAPI();

// Export individual functions for convenience
export const {
  getAllPosts,
  getPost,
  getPostBySlug,
  getAllPages,
  getPage,
  getPageBySlug,
  getMenus,
  getMenuBySlug,
  getSiteSettings,
  getMedia,
  getFullExport,
} = wordpress;
```

#### 2. Environment Variables

**File: `.env.local`**

```env
# WordPress API URL
NEXT_PUBLIC_WORDPRESS_URL=https://your-wordpress-site.com

# Optional: Enable debug logging
NEXT_PUBLIC_DEBUG=false
```

**File: `.env.production`**

```env
NEXT_PUBLIC_WORDPRESS_URL=https://your-production-wordpress.com
```

#### 3. Create Block Renderer Component

**File: `components/BlockRenderer.jsx`**

```javascript
import Image from "next/image";

export default function BlockRenderer({ blocks }) {
  if (!blocks || blocks.length === 0) return null;

  return (
    <>
      {blocks.map((block, index) => (
        <Block key={index} block={block} />
      ))}
    </>
  );
}

function Block({ block }) {
  const { blockName, attrs = {}, content, innerBlocks = [] } = block;

  switch (blockName) {
    case "core/paragraph":
      return (
        <p className={`mb-4 ${attrs.align ? `text-${attrs.align}` : ""}`}>
          {content}
        </p>
      );

    case "core/heading":
      const level = attrs.level || 2;
      const HeadingTag = `h${level}`;
      const headingClasses = {
        1: "text-4xl font-bold mb-6",
        2: "text-3xl font-bold mb-5",
        3: "text-2xl font-bold mb-4",
        4: "text-xl font-bold mb-3",
        5: "text-lg font-bold mb-2",
        6: "text-base font-bold mb-2",
      };

      return (
        <HeadingTag className={headingClasses[level]}>{content}</HeadingTag>
      );

    case "core/image":
      if (!block.url) return null;

      return (
        <figure className="my-8">
          <Image
            src={block.url}
            alt={block.alt || ""}
            width={block.width || 800}
            height={block.height || 600}
            className="w-full h-auto rounded-lg"
          />
          {block.caption && (
            <figcaption className="text-sm text-gray-600 mt-2 text-center">
              {block.caption}
            </figcaption>
          )}
        </figure>
      );

    case "core/gallery":
      return (
        <div className={`grid gap-4 my-8 grid-cols-${block.columns || 3}`}>
          {block.images?.map((image, i) => (
            <Image
              key={i}
              src={image.url}
              alt={image.alt || ""}
              width={400}
              height={300}
              className="w-full h-auto rounded"
            />
          ))}
        </div>
      );

    case "core/list":
      const ListTag = block.ordered ? "ol" : "ul";
      const listClass = block.ordered
        ? "list-decimal list-inside mb-4"
        : "list-disc list-inside mb-4";

      return (
        <ListTag className={listClass}>
          {block.values?.map((item, i) => (
            <li key={i} className="mb-2">
              {item}
            </li>
          ))}
        </ListTag>
      );

    case "core/quote":
    case "core/pullquote":
      return (
        <blockquote className="border-l-4 border-blue-500 pl-4 italic my-6 text-lg">
          <p>{block.value}</p>
          {block.citation && (
            <cite className="block text-sm text-gray-600 not-italic mt-2">
              — {block.citation}
            </cite>
          )}
        </blockquote>
      );

    case "core/code":
      return (
        <pre className="bg-gray-900 text-white p-4 rounded overflow-x-auto my-6">
          <code>{block.content}</code>
        </pre>
      );

    case "core/button":
    case "core/buttons":
      return (
        <div className="my-6">
          <a
            href={block.url || "#"}
            target={block.linkTarget || "_self"}
            rel={block.rel}
            className="inline-block px-6 py-3 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
            {block.text}
          </a>
        </div>
      );

    case "core/columns":
      return (
        <div className="grid md:grid-cols-2 gap-6 my-8">
          {innerBlocks.map((innerBlock, i) => (
            <div key={i}>
              <Block block={innerBlock} />
            </div>
          ))}
        </div>
      );

    case "core/separator":
      return <hr className="my-8 border-t border-gray-300" />;

    case "core/spacer":
      const height = block.height || 100;
      return <div style={{ height: `${height}px` }} />;

    case "core/embed":
      return (
        <div className="my-8 aspect-video">
          <iframe src={block.url} className="w-full h-full" allowFullScreen />
          {block.caption && (
            <p className="text-sm text-gray-600 mt-2">{block.caption}</p>
          )}
        </div>
      );

    // Render inner blocks for containers
    case "core/group":
    case "core/column":
      return (
        <div className="my-4">
          {innerBlocks.map((innerBlock, i) => (
            <Block key={i} block={innerBlock} />
          ))}
        </div>
      );

    // Fallback: render HTML
    default:
      if (block.innerHTML) {
        return (
          <div
            className="my-4"
            dangerouslySetInnerHTML={{ __html: block.innerHTML }}
          />
        );
      }
      return null;
  }
}
```

#### 4. Create Blog Pages

**File: `app/blog/page.jsx`**

```javascript
import Link from "next/link";
import Image from "next/image";
import { getAllPosts } from "@/lib/wordpress";

export const metadata = {
  title: "Blog",
  description: "Read our latest articles",
};

export default async function BlogPage() {
  const { data: posts, pagination } = await getAllPosts({ per_page: 12 });

  return (
    <div className="container mx-auto px-4 py-12">
      <h1 className="text-5xl font-bold mb-12">Blog</h1>

      <div className="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
        {posts.map((post) => (
          <article
            key={post.id}
            className="border rounded-lg overflow-hidden hover:shadow-lg transition">
            {post.featured_media && (
              <Link href={`/blog/${post.slug}`}>
                <Image
                  src={post.featured_media.sizes.medium.url}
                  alt={post.featured_media.alt || post.title}
                  width={400}
                  height={250}
                  className="w-full h-48 object-cover"
                />
              </Link>
            )}

            <div className="p-6">
              <div className="flex gap-2 mb-3">
                {post.categories?.map((cat) => (
                  <span
                    key={cat.id}
                    className="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded">
                    {cat.name}
                  </span>
                ))}
              </div>

              <h2 className="text-2xl font-semibold mb-3">
                <Link
                  href={`/blog/${post.slug}`}
                  className="hover:text-blue-600">
                  {post.title}
                </Link>
              </h2>

              <div
                className="text-gray-600 mb-4 line-clamp-3"
                dangerouslySetInnerHTML={{ __html: post.excerpt }}
              />

              <div className="flex items-center justify-between text-sm">
                <span className="text-gray-500">
                  {new Date(post.date).toLocaleDateString("en-US", {
                    month: "long",
                    day: "numeric",
                    year: "numeric",
                  })}
                </span>
                <Link
                  href={`/blog/${post.slug}`}
                  className="text-blue-600 hover:underline">
                  Read more →
                </Link>
              </div>
            </div>
          </article>
        ))}
      </div>

      {pagination.pages > 1 && (
        <div className="mt-12 text-center">
          <p className="text-gray-600">
            Showing page {pagination.current} of {pagination.pages}
          </p>
          {/* Add pagination component here */}
        </div>
      )}
    </div>
  );
}
```

**File: `app/blog/[slug]/page.jsx`**

```javascript
import { getPostBySlug, getAllPosts } from "@/lib/wordpress";
import BlockRenderer from "@/components/BlockRenderer";
import Image from "next/image";
import { notFound } from "next/navigation";

// Generate static paths for all posts
export async function generateStaticParams() {
  const { data: posts } = await getAllPosts();

  return posts.map((post) => ({
    slug: post.slug,
  }));
}

// Generate metadata for SEO
export async function generateMetadata({ params }) {
  const post = await getPostBySlug(params.slug);

  if (!post) return {};

  return {
    title: post.seo?.title || post.title,
    description: post.seo?.description || post.excerpt,
    openGraph: {
      title: post.seo?.og?.title || post.title,
      description: post.seo?.og?.description || post.excerpt,
      images: [post.seo?.og?.image || post.featured_media?.sizes?.large?.url],
      url: post.link,
      type: "article",
      publishedTime: post.date,
      modifiedTime: post.modified,
    },
    twitter: {
      card: "summary_large_image",
      title: post.seo?.twitter?.title || post.title,
      description: post.seo?.twitter?.description || post.excerpt,
      images: [post.seo?.twitter?.image],
    },
  };
}

export default async function BlogPost({ params }) {
  const post = await getPostBySlug(params.slug);

  if (!post) {
    notFound();
  }

  return (
    <article className="container mx-auto px-4 py-12 max-w-4xl">
      {/* Header */}
      <header className="mb-12">
        <h1 className="text-5xl font-bold mb-4">{post.title}</h1>

        <div className="flex items-center gap-4 text-gray-600 mb-6">
          <time dateTime={post.date}>
            {new Date(post.date).toLocaleDateString("en-US", {
              month: "long",
              day: "numeric",
              year: "numeric",
            })}
          </time>
          <span>•</span>
          <span>By {post.author.name}</span>
        </div>

        {post.categories && post.categories.length > 0 && (
          <div className="flex gap-2">
            {post.categories.map((cat) => (
              <span
                key={cat.id}
                className="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm">
                {cat.name}
              </span>
            ))}
          </div>
        )}
      </header>

      {/* Featured Image */}
      {post.featured_media && (
        <div className="mb-12">
          <Image
            src={post.featured_media.sizes.large.url}
            alt={post.featured_media.alt || post.title}
            width={1200}
            height={600}
            className="w-full h-auto rounded-lg"
            priority
          />
        </div>
      )}

      {/* Content */}
      <div className="prose prose-lg max-w-none">
        {post.blocks ? (
          <BlockRenderer blocks={post.blocks} />
        ) : (
          <div dangerouslySetInnerHTML={{ __html: post.content }} />
        )}
      </div>

      {/* Tags */}
      {post.tags && post.tags.length > 0 && (
        <div className="mt-12 pt-8 border-t">
          <h3 className="text-sm font-semibold text-gray-500 mb-3">TAGS</h3>
          <div className="flex flex-wrap gap-2">
            {post.tags.map((tag) => (
              <span
                key={tag.id}
                className="bg-gray-100 text-gray-700 px-3 py-1 rounded-full text-sm">
                {tag.name}
              </span>
            ))}
          </div>
        </div>
      )}
    </article>
  );
}
```

---

## API Reference

See [README.md](README.md#-api-endpoints) for complete API documentation.

---

## Advanced Usage

### Custom Queries

```javascript
// Get posts with specific criteria
const recentPosts = await getAllPosts({
  per_page: 5,
  page: 1,
  status: "publish",
});

// Get multiple pages
const pages = await getAllPages();
const homePage = pages.data.find((p) => p.slug === "home");
```

### Caching Strategy

```javascript
// Next.js 13+ App Router
export const revalidate = 60; // Revalidate every 60 seconds

// Or use on-demand revalidation
import { revalidatePath } from "next/cache";
revalidatePath("/blog");
```

---

## Troubleshooting

See [README.md](README.md#-troubleshooting) for common issues and solutions.
