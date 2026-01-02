import { notFound } from 'next/navigation';
import Link from 'next/link';
import Image from 'next/image';
import { getAllPages, getPageBySlug } from '@/lib/wordpress';
import BlockRenderer from '@/components/BlockRenderer';
import type { Metadata } from 'next';

export const revalidate = 60;

// Generate static paths for all pages
export async function generateStaticParams() {
  const { data: pages } = await getAllPages({ per_page: 100 });

  return pages.map((page) => ({
    slug: page.slug,
  }));
}

// Generate metadata for SEO
export async function generateMetadata({
  params,
}: {
  params: { slug: string };
}): Promise<Metadata> {
  const page = await getPageBySlug(params.slug);

  if (!page) {
    return {
      title: 'Page Not Found',
    };
  }

  return {
    title: page.seo?.title || page.title,
    description: page.seo?.description || page.excerpt.replace(/<[^>]*>/g, ''),
    openGraph: {
      title: page.seo?.og?.title || page.title,
      description:
        page.seo?.og?.description || page.excerpt.replace(/<[^>]*>/g, ''),
      images: [
        page.seo?.og?.image ||
          page.featured_media?.sizes?.large?.url ||
          '',
      ],
      url: page.link,
      type: 'website',
    },
    twitter: {
      card: 'summary_large_image',
      title: page.seo?.twitter?.title || page.title,
      description:
        page.seo?.twitter?.description || page.excerpt.replace(/<[^>]*>/g, ''),
      images: [page.seo?.twitter?.image || ''],
    },
  };
}

export default async function Page({ params }: { params: { slug: string } }) {
  // Prevent this route from catching blog URLs
  if (params.slug === 'blog') {
    notFound();
  }

  const page = await getPageBySlug(params.slug);

  if (!page) {
    notFound();
  }

  return (
    <article className="container mx-auto px-4 py-12">
      {/* Page Header */}
      <header className="max-w-4xl mx-auto mb-12">
        {/* Breadcrumb */}
        <nav className="mb-6 text-sm">
          <Link href="/" className="text-blue-600 hover:underline">
            Home
          </Link>
          <span className="mx-2 text-gray-400">/</span>
          <span className="text-gray-600">{page.title}</span>
        </nav>

        {/* Title */}
        <h1 className="text-5xl font-bold mb-6 text-gray-900 leading-tight">
          {page.title}
        </h1>

        {/* Featured Image */}
        {page.featured_media && (
          <div className="relative w-full aspect-video rounded-xl overflow-hidden mb-12">
            <Image
              src={page.featured_media.sizes.large.url}
              alt={page.featured_media.alt || page.title}
              fill
              className="object-cover"
              sizes="(max-width: 1200px) 100vw, 1200px"
              priority
            />
          </div>
        )}
      </header>

      {/* Page Content */}
      <div className="max-w-4xl mx-auto">
        <div className="prose prose-lg max-w-none">
          {page.blocks && page.blocks.length > 0 ? (
            <BlockRenderer blocks={page.blocks} />
          ) : (
            <div dangerouslySetInnerHTML={{ __html: page.content }} />
          )}
        </div>
      </div>
    </article>
  );
}
