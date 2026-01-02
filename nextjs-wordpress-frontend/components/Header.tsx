import Link from 'next/link';
import { getSiteSettings, getMenuBySlug } from '@/lib/wordpress';

/**
 * Convert WordPress URL to Next.js path
 */
function convertToNextPath(url: string): string {
  if (!url) return '/';
  if (url.startsWith('/')) return url;
  
  try {
    const urlObj = new URL(url);
    return urlObj.pathname;
  } catch {
    return url;
  }
}

/**
 * Site Header Component
 */
export default async function Header() {
  const [siteSettings, menu] = await Promise.all([
    getSiteSettings().catch(() => ({
      name: 'My Site',
      description: '',
      url: '',
      language: 'en',
      charset: 'UTF-8',
      timezone: 'UTC',
      date_format: 'F j, Y',
      time_format: 'g:i a',
      posts_per_page: 10,
    })),
    getMenuBySlug('main-menu').catch(() => null),
  ]);

  return (
    <header className="bg-white shadow-sm">
      <div className="container mx-auto px-4 py-6">
        <div className="flex items-center justify-between">
          <Link href="/" className="text-2xl font-bold text-gray-900">
            {siteSettings.name}
          </Link>

          <nav>
            <ul className="flex space-x-6">
              {menu?.items?.map((item) => (
                <li key={item.id}>
                  <Link
                    href={convertToNextPath(item.url)}
                    className="text-gray-700 hover:text-blue-600 font-medium"
                  >
                    {item.title}
                  </Link>
                </li>
              )) || (
                <>
                  <li>
                    <Link href="/" className="text-gray-700 hover:text-blue-600 font-medium">
                      Home
                    </Link>
                  </li>
                  <li>
                    <Link href="/blog" className="text-gray-700 hover:text-blue-600 font-medium">
                      Blog
                    </Link>
                  </li>
                </>
              )}
            </ul>
          </nav>
        </div>
      </div>
    </header>
  );
}
