import Link from 'next/link';
import type { Menu } from '@/lib/wordpress';

interface NavigationProps {
  menu: Menu;
}

/**
 * Convert WordPress URL to Next.js path
 * Extracts pathname from absolute URLs, keeps relative paths and external URLs intact
 */
function convertToNextPath(url: string): string {
  if (!url) return '/';
  
  // Already a relative path
  if (url.startsWith('/')) return url;
  
  // Try to parse as URL
  try {
    const urlObj = new URL(url);
    // Return just the pathname (this strips domain)
    return urlObj.pathname;
  } catch {
    // Not a valid URL, return as-is
    return url;
  }
}

/**
 * Navigation Component
 * Renders a WordPress menu with support for nested items
 */
export default function Navigation({ menu }: NavigationProps) {
  if (!menu || !menu.items || menu.items.length === 0) {
    return null;
  }

  return (
    <nav className="bg-white shadow-sm">
      <div className="container mx-auto px-4">
        <ul className="flex space-x-8 py-4">
          {menu.items.map((item) => (
            <MenuItem key={item.id} item={item} />
          ))}
        </ul>
      </div>
    </nav>
  );
}

/**
 * Menu Item Component
 * Handles individual menu items with children
 */
function MenuItem({ item }: { item: any }) {
  const hasChildren = item.children && item.children.length > 0;
  const nextPath = convertToNextPath(item.url);

  return (
    <li className="relative group">
      <Link
        href={nextPath}
        target={item.target || '_self'}
        className="text-gray-700 hover:text-blue-600 font-medium transition-colors"
      >
        {item.title}
      </Link>

      {hasChildren && (
        <ul className="absolute left-0 mt-2 w-48 bg-white shadow-lg rounded-md opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all z-50">
          {item.children.map((child: any) => {
            const childPath = convertToNextPath(child.url);
            return (
              <li key={child.id}>
                <Link
                  href={childPath}
                  target={child.target || '_self'}
                  className="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors"
                >
                  {child.title}
                </Link>
              </li>
            );
          })}
        </ul>
      )}
    </li>
  );
}
