# Quick Reference Guide

## 🚀 Installation (30 seconds)

1. Upload plugin folder to `/wp-content/plugins/`
2. Activate in WordPress admin
3. Go to **Tools → Headless Migration**
4. Enable Headless Mode
5. Set Next.js URL
6. Save Settings

## 📡 API Endpoints

Base URL: `/wp-json/headless-migrator/v1/`

```
GET /pages              # All pages (paginated)
GET /pages/{id}         # Single page
GET /posts              # All posts (paginated)
GET /posts/{id}         # Single post
GET /menus              # All menus (hierarchical)
GET /media              # Media library
GET /site-settings      # Site configuration
GET /export             # Full site export (JSON)
```

## 🔧 WordPress Settings

**Location**: Tools → Headless Migration

| Setting              | Description                     | Default |
| -------------------- | ------------------------------- | ------- |
| Enable Headless Mode | Activate headless features      | OFF     |
| Next.js Frontend URL | Your Next.js app URL            | -       |
| Disable WP Frontend  | Redirect all traffic to Next.js | OFF     |
| Enable REST Export   | Enable custom API endpoints     | ON      |
| Enable SEO Export    | Export SEO metadata             | ON      |

## 💻 Next.js Integration

### 1. Create API Utility

```javascript
// lib/wordpress.js
const API_URL = "https://your-wp.com/wp-json/headless-migrator/v1";

export async function getAllPosts() {
  const res = await fetch(`${API_URL}/posts`);
  return res.json();
}
```

### 2. Fetch in Page

```javascript
// app/blog/page.js
import { getAllPosts } from "@/lib/wordpress";

export default async function BlogPage() {
  const { data: posts } = await getAllPosts();
  return (
    <div>
      {posts.map((post) => (
        <article key={post.id}>
          <h2>{post.title}</h2>
          <div dangerouslySetInnerHTML={{ __html: post.content }} />
        </article>
      ))}
    </div>
  );
}
```

### 3. Render Blocks

```javascript
// components/BlockRenderer.js
export default function BlockRenderer({ blocks }) {
  return blocks.map((block, i) => {
    switch (block.blockName) {
      case "core/paragraph":
        return <p key={i}>{block.content}</p>;
      case "core/heading":
        const Tag = `h${block.level}`;
        return <Tag key={i}>{block.content}</Tag>;
      case "core/image":
        return <img key={i} src={block.url} alt={block.alt} />;
      default:
        return null;
    }
  });
}
```

## 🔍 Response Format

### Posts/Pages

```json
{
  "data": [
    {
      "id": 1,
      "title": "Hello World",
      "slug": "hello-world",
      "content": "<p>Content</p>",
      "excerpt": "Short description",
      "date": "2025-12-31T00:00:00+00:00",
      "featured_media": {
        "id": 10,
        "alt": "Image description",
        "sizes": {
          "thumbnail": { "url": "...", "width": 150, "height": 150 },
          "medium": { "url": "...", "width": 300, "height": 300 },
          "large": { "url": "...", "width": 1024, "height": 1024 }
        }
      },
      "blocks": [
        {
          "blockName": "core/paragraph",
          "content": "Block content",
          "attrs": {}
        }
      ],
      "categories": [{ "id": 1, "name": "News", "slug": "news" }],
      "seo": {
        "title": "SEO Title",
        "description": "SEO Description",
        "og": { "title": "...", "image": "..." }
      }
    }
  ],
  "pagination": {
    "total": 50,
    "pages": 5,
    "current": 1,
    "per_page": 10
  }
}
```

### Menus

```json
[
  {
    "id": 2,
    "name": "Main Menu",
    "slug": "main-menu",
    "items": [
      {
        "id": 5,
        "title": "Home",
        "url": "https://...",
        "children": [{ "id": 6, "title": "About", "url": "..." }]
      }
    ]
  }
]
```

## 🎨 Supported Blocks

### Text

- core/paragraph
- core/heading
- core/list
- core/quote
- core/pullquote
- core/code
- core/preformatted

### Media

- core/image
- core/gallery
- core/video
- core/audio
- core/file
- core/embed

### Layout

- core/columns
- core/column
- core/group
- core/cover

### Widgets

- core/button
- core/buttons
- core/separator
- core/spacer

### Other

- core/table
- core/html
- core/shortcode

## 🔒 Security Features

✅ Nonce verification  
✅ Capability checks  
✅ Input sanitization  
✅ Output escaping  
✅ Read-only API  
✅ CORS control

## ⚡ Performance Tips

1. **Enable Caching**

```javascript
export const revalidate = 60; // Next.js 13+
```

2. **Use Pagination**

```javascript
getAllPosts({ per_page: 10, page: 1 });
```

3. **Select Fields** (future feature)

```javascript
getAllPosts({ fields: "id,title,excerpt" });
```

## 🐛 Common Issues

### API Returns 404

- Check permalinks are enabled
- Verify REST API is accessible
- Clear WordPress cache

### Redirect Loop

- Ensure Next.js URL is correct
- Check "Disable WP Frontend" setting
- Clear browser cache

### Blocks Not Parsing

- Ensure using Gutenberg editor
- Check content with `has_blocks()`
- Use HTML fallback if needed

### CORS Errors

- Set correct Next.js URL in settings
- Check domain matches exactly
- Verify HTTPS on production

## 📚 Documentation Files

| File              | Purpose                   |
| ----------------- | ------------------------- |
| README.md         | Developer documentation   |
| INSTALLATION.md   | Setup guide with examples |
| readme.txt        | WordPress.org format      |
| CHANGELOG.md      | Version history           |
| FILE_STRUCTURE.md | Technical overview        |

## 🎯 Testing Checklist

Before going live:

- [ ] Test all API endpoints
- [ ] Verify blocks parse correctly
- [ ] Check SEO metadata
- [ ] Test menu hierarchy
- [ ] Verify featured images
- [ ] Test pagination
- [ ] Check redirects work
- [ ] Verify CORS headers
- [ ] Test on mobile
- [ ] Check performance

## 🔗 Useful Links

**API Test**:  
`https://your-site.com/wp-json/headless-migrator/v1/posts`

**Admin Page**:  
`/wp-admin/tools.php?page=headless-nextjs-settings`

**WordPress REST API Docs**:  
https://developer.wordpress.org/rest-api/

**Next.js Docs**:  
https://nextjs.org/docs

## 💡 Pro Tips

1. **Development**: Use `localhost:3000` as Next.js URL
2. **Staging**: Keep WP frontend enabled during testing
3. **Production**: Enable redirect only when Next.js is live
4. **SEO**: Install Yoast or RankMath for best results
5. **Images**: Use Next.js Image component with WP URLs
6. **Caching**: Implement revalidation strategy
7. **Preview**: Use preview mode for draft content
8. **Webhooks**: Consider setting up for real-time updates

## 🆘 Need Help?

1. Check [INSTALLATION.md](INSTALLATION.md) for detailed setup
2. Review [README.md](README.md) for code examples
3. See [CHANGELOG.md](CHANGELOG.md) for features
4. Open GitHub issue for bugs
5. Check WordPress support forum

---

**Version**: 1.0.0  
**Last Updated**: December 31, 2025  
**License**: GPL v2+

---

Made with ❤️ for WordPress + Next.js developers
