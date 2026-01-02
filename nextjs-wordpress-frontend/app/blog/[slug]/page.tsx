import Image from 'next/image';
import Link from 'next/link';
import { notFound } from 'next/navigation';
import { getAllPosts, getPostBySlug } from '@/lib/wordpress';
import BlockRenderer from '@/components/BlockRenderer';
import type { Metadata } from 'next';

export const revalidate = 60; // Revalidate every 60 seconds

// Generate static paths for all posts
export async function generateStaticParams() {
  const { data: posts } = await getAllPosts({ per_page: 100 });

  return posts.map((post) => ({
    slug: post.slug,
  }));
}

// Generate metadata for SEO
export async function generateMetadata({
  params,
}: {
  params: { slug: string };
}): Promise<Metadata> {
  const post = await getPostBySlug(params.slug);

  if (!post) {
    return {
      title: 'Post Not Found',
    };
  }

  return {
    title: post.seo?.title || post.title,
    description: post.seo?.description || post.excerpt.replace(/<[^>]*>/g, ''),
    openGraph: {
      title: post.seo?.og?.title || post.title,
      description:
        post.seo?.og?.description || post.excerpt.replace(/<[^>]*>/g, ''),
      images: [
        post.seo?.og?.image ||
          post.featured_media?.sizes?.large?.url ||
          '',
      ],
      url: post.link,
      type: 'article',
      publishedTime: post.date,
      modifiedTime: post.modified,
      authors: [post.author.name],
    },
    twitter: {
      card: 'summary_large_image',
      title: post.seo?.twitter?.title || post.title,
      description:
        post.seo?.twitter?.description || post.excerpt.replace(/<[^>]*>/g, ''),
      images: [post.seo?.twitter?.image || ''],
    },
  };
}

export default async function BlogPost({
  params,
}: {
  params: { slug: string };
}) {
  const post = await getPostBySlug(params.slug);

  if (!post) {
    notFound();
  }

  return (
    <article className="container mx-auto px-4 py-12">
      {/* Article Header */}
      <header className="max-w-4xl mx-auto mb-12">
        {/* Breadcrumb */}
        <nav className="mb-6 text-sm">
          <Link href="/" className="text-blue-600 hover:underline">
            Home
          </Link>
          <span className="mx-2 text-gray-400">/</span>
          <Link href="/blog" className="text-blue-600 hover:underline">
            Blog
          </Link>
          <span className="mx-2 text-gray-400">/</span>
          <span className="text-gray-600">{post.title}</span>
        </nav>

        {/* Categories */}
        {post.categories && post.categories.length > 0 && (
          <div className="flex gap-2 mb-4">
            {post.categories.map((cat) => (
              <span
                key={cat.id}
                className="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm font-medium"
              >
                {cat.name}
              </span>
            ))}
          </div>
        )}

        {/* Title */}
        <h1 className="text-5xl font-bold mb-6 text-gray-900 leading-tight">
          {post.title}
        </h1>

        {/* Meta Information */}
        <div className="flex items-center gap-6 text-gray-600 mb-8">
          <div className="flex items-center">
            <span className="mr-2">By</span>
            <span className="font-medium text-gray-900">{post.author.name}</span>
          </div>
          <span>•</span>
          <time dateTime={post.date}>
            {new Date(post.date).toLocaleDateString('en-US', {
              month: 'long',
              day: 'numeric',
              year: 'numeric',
            })}
          </time>
          {post.date !== post.modified && (
            <>
              <span>•</span>
              <span className="text-sm">
                Updated{' '}
                {new Date(post.modified).toLocaleDateString('en-US', {
                  month: 'short',
                  day: 'numeric',
                  year: 'numeric',
                })}
              </span>
            </>
          )}
        </div>

        {/* Featured Image */}
        {post.featured_media && (
          <div className="relative w-full aspect-video rounded-xl overflow-hidden mb-12">
            <Image
              src={post.featured_media.sizes.large.url}
              alt={post.featured_media.alt || post.title}
              fill
              className="object-cover"
              sizes="(max-width: 1200px) 100vw, 1200px"
              priority
            />
          </div>
        )}
      </header>

      {/* Article Content */}
      <div className="max-w-4xl mx-auto">
        <div className="prose prose-lg max-w-none">
          {post.blocks && post.blocks.length > 0 ? (
            <BlockRenderer blocks={post.blocks} />
          ) : (
            <div dangerouslySetInnerHTML={{ __html: post.content }} />
          )}
        </div>
      </div>

      {/* Article Footer */}
      <footer className="max-w-4xl mx-auto mt-16">
        {/* Tags */}
        {post.tags && post.tags.length > 0 && (
          <div className="border-t border-b py-6 my-8">
            <h3 className="text-sm font-semibold text-gray-500 mb-3 uppercase">
              Tags
            </h3>
            <div className="flex flex-wrap gap-2">
              {post.tags.map((tag) => (
                <span
                  key={tag.id}
                  className="bg-gray-100 text-gray-700 px-3 py-1 rounded-full text-sm hover:bg-gray-200 transition-colors"
                >
                  {tag.name}
                </span>
              ))}
            </div>
          </div>
        )}

        {/* Author Bio */}
        <div className="bg-gray-50 rounded-lg p-6 my-8">
          <h3 className="text-lg font-bold mb-2">About the Author</h3>
          <p className="text-gray-600">
            <strong>{post.author.name}</strong>
          </p>
        </div>

        {/* Back to Blog */}
        <div className="text-center mt-12">
          <Link
            href="/blog"
            className="inline-block bg-blue-600 text-white px-8 py-3 rounded-lg font-medium hover:bg-blue-700 transition-colors"
          >
            ← Back to Blog
          </Link>
        </div>
      </footer>
    </article>
  );
}
