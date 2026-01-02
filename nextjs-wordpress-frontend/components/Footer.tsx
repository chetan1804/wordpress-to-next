import { getSiteSettings } from '@/lib/wordpress';

/**
 * Site Footer Component
 */
export default async function Footer() {
  const siteSettings = await getSiteSettings().catch(() => ({
    name: 'My Site',
    description: '',
    url: '',
    language: 'en',
    charset: 'UTF-8',
    timezone: 'UTC',
    date_format: 'F j, Y',
    time_format: 'g:i a',
    posts_per_page: 10,
  }));

  const currentYear = new Date().getFullYear();

  return (
    <footer className="bg-gray-900 text-white mt-20">
      <div className="container mx-auto px-4 py-12">
        <div className="grid md:grid-cols-3 gap-8">
          {/* About Section */}
          <div>
            <h3 className="text-lg font-bold mb-4">{siteSettings.name}</h3>
            <p className="text-gray-400">
              {siteSettings.description || 'Powered by WordPress and Next.js'}
            </p>
          </div>

          {/* Quick Links */}
          <div>
            <h3 className="text-lg font-bold mb-4">Quick Links</h3>
            <ul className="space-y-2">
              <li>
                <a href="/" className="text-gray-400 hover:text-white">
                  Home
                </a>
              </li>
              <li>
                <a href="/blog" className="text-gray-400 hover:text-white">
                  Blog
                </a>
              </li>
            </ul>
          </div>

          {/* Contact */}
          <div>
            <h3 className="text-lg font-bold mb-4">Contact</h3>
            <p className="text-gray-400">
              Built with WordPress Headless + Next.js
            </p>
          </div>
        </div>

        <div className="border-t border-gray-800 mt-8 pt-8 text-center text-gray-400">
          <p>
            &copy; {currentYear} {siteSettings.name}. All rights reserved.
          </p>
        </div>
      </div>
    </footer>
  );
}
