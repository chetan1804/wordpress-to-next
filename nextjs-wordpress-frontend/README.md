# Next.js WordPress Frontend

A modern, production-ready Next.js 14 application that seamlessly integrates with the **Headless WordPress → Next.js Migration Assistant** plugin.

## 🚀 Features

- ✅ **App Router Architecture** - Latest Next.js 14 App Router with React Server Components
- ✅ **TypeScript** - Fully typed with comprehensive interfaces
- ✅ **Tailwind CSS** - Beautiful, responsive styling out of the box
- ✅ **Gutenberg Block Rendering** - Parse and render 20+ WordPress block types
- ✅ **SEO Optimized** - Full support for Yoast, RankMath, and All in One SEO
- ✅ **Image Optimization** - next/image with automatic optimization
- ✅ **ISR (Incremental Static Regeneration)** - Fast pages with 60-second revalidation
- ✅ **Pagination** - Built-in pagination for blog and archives
- ✅ **Static Generation** - Pre-render pages at build time
- ✅ **WordPress Menu Integration** - Dynamic navigation from WordPress

## 📋 Prerequisites

- Node.js 18.17 or later
- A WordPress site with the **Headless WordPress → Next.js Migration Assistant** plugin installed and activated
- WordPress REST API enabled (default in WordPress 4.7+)

## 🔧 Installation

### 1. Clone or Download

```bash
# If part of a repository
git clone <your-repo-url>
cd nextjs-wordpress-frontend

# Or if downloaded as a folder, just navigate to it
cd nextjs-wordpress-frontend
```

### 2. Install Dependencies

```bash
npm install
```

### 3. Configure Environment Variables

Create a `.env.local` file in the root directory:

```bash
cp .env.local.example .env.local
```

Edit `.env.local` with your WordPress site URL:

```env
# WordPress API Configuration
WORDPRESS_API_URL=https://your-wordpress-site.com/wp-json

# Optional: Cache control
NEXT_REVALIDATE=60
```

**Important**: Replace `https://your-wordpress-site.com` with your actual WordPress URL.

### 4. Verify WordPress Plugin Settings

In your WordPress admin:

1. Go to **Settings → Headless Next.js**
2. Enter your Next.js site URL (e.g., `http://localhost:3000` for development)
3. Enable "Frontend Redirect" if desired
4. Click **Save Changes**

## 🏃 Running the Application

### Development Mode

```bash
npm run dev
```

Visit [http://localhost:3000](http://localhost:3000) to see your site.

### Production Build

```bash
# Build the application
npm run build

# Start production server
npm start
```

### Development with Turbopack (Faster)

```bash
npm run dev:turbo
```

## 📁 Project Structure

```
nextjs-wordpress-frontend/
├── app/                          # Next.js App Router
│   ├── layout.tsx               # Root layout with Header/Footer
│   ├── page.tsx                 # Homepage
│   ├── blog/
│   │   ├── page.tsx            # Blog listing
│   │   └── [slug]/
│   │       └── page.tsx        # Individual blog post
│   └── page/
│       └── [slug]/
│           └── page.tsx        # WordPress pages
├── components/                   # React components
│   ├── BlockRenderer.tsx       # Gutenberg block parser
│   ├── Header.tsx              # Site header
│   ├── Footer.tsx              # Site footer
│   ├── Navigation.tsx          # WordPress menu renderer
│   └── Pagination.tsx          # Pagination component
├── lib/
│   └── wordpress.ts            # WordPress API client
├── public/                      # Static assets
├── .env.local.example          # Environment variables template
├── next.config.js              # Next.js configuration
├── tailwind.config.ts          # Tailwind CSS configuration
├── tsconfig.json               # TypeScript configuration
└── package.json                # Dependencies
```

## 🎨 Customization

### Styling

The project uses Tailwind CSS. Customize in:

- **tailwind.config.ts** - Colors, fonts, spacing
- **app/globals.css** - Global styles and CSS variables

### Components

All components are in the `components/` directory:

- **BlockRenderer.tsx** - Add support for custom Gutenberg blocks
- **Header.tsx** - Customize site header
- **Footer.tsx** - Customize site footer

### Layouts

- **app/layout.tsx** - Root layout (applies to all pages)
- Create custom layouts for specific sections if needed

## 🔌 WordPress API Integration

The WordPress API client is located in `lib/wordpress.ts` and provides:

```typescript
// Fetch functions
getAllPosts(params)      // Get posts with pagination
getPostBySlug(slug)      // Get single post
getAllPages(params)      // Get pages
getPageBySlug(slug)      // Get single page
getMenuByLocation(loc)   // Get menu items
getSiteSettings()        // Get site info

// Type-safe interfaces
interface Post { ... }
interface Page { ... }
interface Block { ... }
interface SEO { ... }
```

### API Endpoints Used

The app consumes these WordPress REST API endpoints:

- `/wp-json/headless-migrator/v1/posts` - Blog posts
- `/wp-json/headless-migrator/v1/pages` - WordPress pages
- `/wp-json/headless-migrator/v1/menus/:location` - Navigation menus
- `/wp-json/headless-migrator/v1/site-settings` - Site metadata

## 🚀 Deployment

### Vercel (Recommended)

[![Deploy with Vercel](https://vercel.com/button)](https://vercel.com/new)

1. Push your code to GitHub
2. Import project in Vercel
3. Add environment variables:
   - `WORDPRESS_API_URL`
4. Deploy!

**Vercel Configuration:**

- Framework Preset: Next.js
- Build Command: `npm run build`
- Output Directory: `.next`

### Netlify

1. Connect your GitHub repository
2. Build settings:
   - Build command: `npm run build`
   - Publish directory: `.next`
3. Add environment variables
4. Deploy!

### Docker

```bash
# Build image
docker build -t nextjs-wordpress .

# Run container
docker run -p 3000:3000 -e WORDPRESS_API_URL=https://your-site.com/wp-json nextjs-wordpress
```

### Static Export (Optional)

For fully static sites:

```javascript
// next.config.js
module.exports = {
  output: "export",
  // ... other config
};
```

Then run:

```bash
npm run build
```

Output will be in the `out/` directory.

## ⚙️ Configuration

### Image Optimization

Images are automatically optimized via next/image. Configure in `next.config.js`:

```javascript
images: {
  remotePatterns: [
    {
      protocol: 'https',
      hostname: 'your-wordpress-site.com',
    },
  ],
}
```

### Revalidation (ISR)

Control cache revalidation:

```typescript
export const revalidate = 60; // seconds
```

Or set globally via environment variable:

```env
NEXT_REVALIDATE=60
```

### Static Generation

Generate specific paths at build time:

```typescript
export async function generateStaticParams() {
  const { data: posts } = await getAllPosts({ per_page: 100 });
  return posts.map((post) => ({ slug: post.slug }));
}
```

## 🐛 Troubleshooting

### API Connection Issues

**Problem**: Cannot connect to WordPress API

**Solutions**:

1. Verify `WORDPRESS_API_URL` in `.env.local`
2. Check WordPress plugin is activated
3. Test API directly: `https://your-site.com/wp-json/headless-migrator/v1/posts`
4. Check CORS settings in WordPress
5. Ensure SSL certificate is valid (for HTTPS)

### Images Not Loading

**Problem**: Images return 404 or don't appear

**Solutions**:

1. Update `next.config.js` with correct WordPress hostname
2. Verify images exist in WordPress Media Library
3. Check image URLs in API response
4. Try using full URL in Image component

### Build Errors

**Problem**: Build fails with type errors

**Solutions**:

1. Run `npm install` to ensure all dependencies are installed
2. Check TypeScript version: `npx tsc --version`
3. Delete `.next` folder and rebuild: `rm -rf .next && npm run build`

### Blank Pages

**Problem**: Pages load but show no content

**Solutions**:

1. Check browser console for errors
2. Verify API is returning data
3. Check network tab in DevTools
4. Ensure posts/pages exist in WordPress

## 📚 API Reference

### WordPress Client Functions

```typescript
import { getAllPosts, getPostBySlug } from "@/lib/wordpress";

// Get all posts with pagination
const { data, pagination } = await getAllPosts({
  page: 1,
  per_page: 10,
  search: "search term",
  categories: [1, 2],
});

// Get single post
const post = await getPostBySlug("my-post-slug");

// Get pages
const { data: pages } = await getAllPages({
  page: 1,
  per_page: 10,
});

// Get menu
const menu = await getMenuByLocation("primary");

// Get site settings
const settings = await getSiteSettings();
```

## 🤝 Contributing

Contributions are welcome! Please:

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📄 License

This project is open source and available under the [MIT License](LICENSE).

## 🔗 Resources

- [Next.js Documentation](https://nextjs.org/docs)
- [WordPress REST API Handbook](https://developer.wordpress.org/rest-api/)
- [Tailwind CSS Documentation](https://tailwindcss.com/docs)
- [TypeScript Documentation](https://www.typescriptlang.org/docs/)

## 💡 Tips

1. **Performance**: Use the `loading.tsx` pattern for instant loading states
2. **SEO**: All metadata is automatically generated from WordPress SEO plugins
3. **Development**: Use `npm run dev:turbo` for faster hot-reload
4. **Production**: Always run `npm run build` to test before deploying
5. **Caching**: Adjust revalidation times based on your content update frequency

## 🆘 Support

Need help?

- Check the [Troubleshooting](#-troubleshooting) section
- Review WordPress plugin documentation
- Open an issue on GitHub
- Check Next.js documentation

---

Built with ❤️ using [Next.js](https://nextjs.org/) and [WordPress](https://wordpress.org/)
