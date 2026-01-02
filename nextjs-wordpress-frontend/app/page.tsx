import Link from 'next/link';
import { getAllPosts } from '@/lib/wordpress';

export const metadata = {
  title: 'Home',
  description: 'Welcome to our site powered by WordPress and Next.js',
};

export const revalidate = 60; // Revalidate every 60 seconds

export default async function HomePage() {
  // Fetch latest posts
  const { data: posts } = await getAllPosts({ per_page: 6 }).catch(() => ({
    data: [],
    pagination: { total: 0, pages: 0, current: 1, per_page: 6 },
  }));

  return (
    <div className="container mx-auto px-4 py-12">
      {/* Hero Section */}
      <section className="text-center mb-16">
        <h1 className="text-5xl font-bold mb-6 text-gray-900">
          Welcome to Our Site
        </h1>
        <p className="text-xl text-gray-600 max-w-2xl mx-auto mb-8">
          Powered by WordPress as a headless CMS and Next.js for the frontend.
          Enjoy blazing-fast performance and modern web experiences.
        </p>
        <Link
          href="/blog"
          className="inline-block bg-blue-600 text-white px-8 py-3 rounded-lg font-medium hover:bg-blue-700 transition-colors"
        >
          Read Our Blog
        </Link>
      </section>

      {/* Latest Posts Section */}
      {posts.length > 0 && (
        <section>
          <h2 className="text-3xl font-bold mb-8 text-gray-900">
            Latest Posts
          </h2>

          <div className="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
            {posts.map((post) => (
              <article
                key={post.id}
                className="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition-shadow"
              >
                {post.featured_media && (
                  <Link href={`/blog/${post.slug}`}>
                    <img
                      src={post.featured_media.sizes.medium.url}
                      alt={post.featured_media.alt || post.title}
                      className="w-full h-48 object-cover"
                    />
                  </Link>
                )}

                <div className="p-6">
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

                  <h3 className="text-xl font-semibold mb-3">
                    <Link
                      href={`/blog/${post.slug}`}
                      className="hover:text-blue-600 transition-colors"
                    >
                      {post.title}
                    </Link>
                  </h3>

                  <div
                    className="text-gray-600 mb-4 line-clamp-3"
                    dangerouslySetInnerHTML={{ __html: post.excerpt }}
                  />

                  <div className="flex items-center justify-between text-sm">
                    <span className="text-gray-500">
                      {new Date(post.date).toLocaleDateString('en-US', {
                        month: 'long',
                        day: 'numeric',
                        year: 'numeric',
                      })}
                    </span>
                    <Link
                      href={`/blog/${post.slug}`}
                      className="text-blue-600 hover:underline font-medium"
                    >
                      Read more →
                    </Link>
                  </div>
                </div>
              </article>
            ))}
          </div>

          <div className="text-center mt-12">
            <Link
              href="/blog"
              className="inline-block bg-gray-200 text-gray-900 px-8 py-3 rounded-lg font-medium hover:bg-gray-300 transition-colors"
            >
              View All Posts
            </Link>
          </div>
        </section>
      )}

      {/* Features Section */}
      <section className="mt-20 grid md:grid-cols-3 gap-8">
        <div className="text-center p-6">
          <div className="text-4xl mb-4">⚡</div>
          <h3 className="text-xl font-bold mb-2">Lightning Fast</h3>
          <p className="text-gray-600">
            Next.js provides blazing-fast performance with static generation
            and server-side rendering.
          </p>
        </div>

        <div className="text-center p-6">
          <div className="text-4xl mb-4">🔒</div>
          <h3 className="text-xl font-bold mb-2">Secure</h3>
          <p className="text-gray-600">
            WordPress handles content management while Next.js serves static
            pages, reducing security risks.
          </p>
        </div>

        <div className="text-center p-6">
          <div className="text-4xl mb-4">🎨</div>
          <h3 className="text-xl font-bold mb-2">Modern Design</h3>
          <p className="text-gray-600">
            Build beautiful, responsive interfaces with Tailwind CSS and React
            components.
          </p>
        </div>
      </section>
    </div>
  );
}
