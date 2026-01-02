import Link from 'next/link';
import Image from 'next/image';
import { getAllPosts } from '@/lib/wordpress';
import Pagination from '@/components/Pagination';

export const metadata = {
  title: 'Blog',
  description: 'Read our latest articles and insights',
};

export const revalidate = 60; // Revalidate every 60 seconds

interface BlogPageProps {
  searchParams: {
    page?: string;
  };
}

export default async function BlogPage({ searchParams }: BlogPageProps) {
  const currentPage = Number(searchParams.page) || 1;
  const perPage = 12;

  const { data: posts, pagination } = await getAllPosts({
    page: currentPage,
    per_page: perPage,
  });

  return (
    <div className="container mx-auto px-4 py-12">
      {/* Header */}
      <header className="mb-12 text-center">
        <h1 className="text-5xl font-bold mb-4 text-gray-900">Blog</h1>
        <p className="text-xl text-gray-600 max-w-2xl mx-auto">
          Discover our latest articles, tutorials, and insights
        </p>
      </header>

      {/* Posts Grid */}
      {posts.length > 0 ? (
        <>
          <div className="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
            {posts.map((post) => (
              <article
                key={post.id}
                className="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition-shadow"
              >
                {post.featured_media && (
                  <Link href={`/blog/${post.slug}`}>
                    <div className="relative h-48 w-full">
                      <Image
                        src={post.featured_media.sizes.medium.url}
                        alt={post.featured_media.alt || post.title}
                        fill
                        className="object-cover"
                        sizes="(max-width: 768px) 100vw, (max-width: 1200px) 50vw, 33vw"
                      />
                    </div>
                  </Link>
                )}

                <div className="p-6">
                  {/* Categories */}
                  {post.categories && post.categories.length > 0 && (
                    <div className="flex gap-2 mb-3">
                      {post.categories.slice(0, 2).map((cat) => (
                        <span
                          key={cat.id}
                          className="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded"
                        >
                          {cat.name}
                        </span>
                      ))}
                    </div>
                  )}

                  {/* Title */}
                  <h2 className="text-2xl font-semibold mb-3">
                    <Link
                      href={`/blog/${post.slug}`}
                      className="hover:text-blue-600 transition-colors"
                    >
                      {post.title}
                    </Link>
                  </h2>

                  {/* Excerpt */}
                  <div
                    className="text-gray-600 mb-4 line-clamp-3"
                    dangerouslySetInnerHTML={{ __html: post.excerpt }}
                  />

                  {/* Meta */}
                  <div className="flex items-center justify-between text-sm border-t pt-4">
                    <div className="flex items-center text-gray-500">
                      <span className="mr-1">By</span>
                      <span className="font-medium">{post.author.name}</span>
                    </div>
                    <time className="text-gray-500">
                      {new Date(post.date).toLocaleDateString('en-US', {
                        month: 'short',
                        day: 'numeric',
                        year: 'numeric',
                      })}
                    </time>
                  </div>
                </div>
              </article>
            ))}
          </div>

          {/* Pagination */}
          <Pagination
            currentPage={pagination.current}
            totalPages={pagination.pages}
            basePath="/blog"
          />
        </>
      ) : (
        <div className="text-center py-20">
          <p className="text-xl text-gray-600">No posts found.</p>
        </div>
      )}
    </div>
  );
}
