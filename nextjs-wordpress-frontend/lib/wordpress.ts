/**
 * WordPress API Client
 * 
 * Handles all communication with the WordPress headless API
 */

const WP_URL = process.env.NEXT_PUBLIC_WORDPRESS_URL;
const API_BASE = `${WP_URL}/wp-json/headless-migrator/v1`;

if (!WP_URL) {
  console.warn('NEXT_PUBLIC_WORDPRESS_URL is not defined in environment variables');
}

/**
 * WordPress API Client Class
 */
class WordPressAPI {
  private baseUrl: string;

  constructor() {
    this.baseUrl = API_BASE;
  }

  /**
   * Generic fetch method with error handling
   */
  async fetch<T>(endpoint: string, options: RequestInit = {}): Promise<T> {
    const url = `${this.baseUrl}${endpoint}`;

    try {
      const response = await fetch(url, {
        headers: {
          'Content-Type': 'application/json',
        },
        next: { revalidate: 60 }, // Cache for 60 seconds
        ...options,
      });

      if (!response.ok) {
        const text = await response.text();
        console.error(`API Error (${response.status}):`, text.substring(0, 500));
        throw new Error(`API Error: ${response.status} ${response.statusText}`);
      }

      const text = await response.text();
      
      // Check if response is valid JSON
      try {
        return JSON.parse(text) as T;
      } catch (parseError) {
        console.error('Invalid JSON Response:', text.substring(0, 500));
        console.error('Full URL:', url);
        throw new Error(`Invalid JSON response from WordPress API. Response starts with: ${text.substring(0, 100)}`);
      }
    } catch (error) {
      console.error(`WordPress API Error (${endpoint}):`, error);
      throw error;
    }
  }

  /**
   * Get all posts with pagination
   */
  async getAllPosts(params: PaginationParams = {}): Promise<PostsResponse> {
    const query = new URLSearchParams(params as any).toString();
    return this.fetch<PostsResponse>(`/posts${query ? '?' + query : ''}`);
  }

  /**
   * Get single post by ID
   */
  async getPost(id: number): Promise<Post> {
    return this.fetch<Post>(`/posts/${id}`);
  }

  /**
   * Get post by slug
   */
  async getPostBySlug(slug: string): Promise<Post | null> {
    const { data } = await this.getAllPosts();
    return data.find((post) => post.slug === slug) || null;
  }

  /**
   * Get all pages with pagination
   */
  async getAllPages(params: PaginationParams = {}): Promise<PagesResponse> {
    const query = new URLSearchParams(params as any).toString();
    return this.fetch<PagesResponse>(`/pages${query ? '?' + query : ''}`);
  }

  /**
   * Get single page by ID
   */
  async getPage(id: number): Promise<Page> {
    return this.fetch<Page>(`/pages/${id}`);
  }

  /**
   * Get page by slug
   */
  async getPageBySlug(slug: string): Promise<Page | null> {
    try {
      const { data } = await this.getAllPages({ per_page: 100 });
      console.log(`Looking for page with slug: "${slug}"`);
      console.log(`Available page slugs:`, data.map(p => p.slug).join(', '));
      const page = data.find((page) => page.slug === slug) || null;
      if (!page) {
        console.log(`Page not found: ${slug}`);
      }
      return page;
    } catch (error) {
      console.error(`Error fetching page by slug ${slug}:`, error);
      return null;
    }
  }

  /**
   * Get all menus
   */
  async getMenus(): Promise<Menu[]> {
    return this.fetch<Menu[]>('/menus');
  }

  /**
   * Get menu by slug
   */
  async getMenuBySlug(slug: string): Promise<Menu | null> {
    const menus = await this.getMenus();
    return menus.find((menu) => menu.slug === slug) || null;
  }

  /**
   * Get site settings
   */
  async getSiteSettings(): Promise<SiteSettings> {
    return this.fetch<SiteSettings>('/site-settings');
  }

  /**
   * Get media items
   */
  async getMedia(params: PaginationParams = {}): Promise<MediaResponse> {
    const query = new URLSearchParams(params as any).toString();
    return this.fetch<MediaResponse>(`/media${query ? '?' + query : ''}`);
  }

  /**
   * Get full site export
   */
  async getFullExport(): Promise<SiteExport> {
    return this.fetch<SiteExport>('/export');
  }
}

/**
 * Type Definitions
 */

export interface PaginationParams {
  page?: number;
  per_page?: number;
  status?: string;
}

export interface Pagination {
  total: number;
  pages: number;
  current: number;
  per_page: number;
}

export interface PostsResponse {
  data: Post[];
  pagination: Pagination;
}

export interface PagesResponse {
  data: Page[];
  pagination: Pagination;
}

export interface MediaResponse {
  data: MediaItem[];
  pagination: Pagination;
}

export interface Post {
  id: number;
  title: string;
  slug: string;
  date: string;
  modified: string;
  status: string;
  type: string;
  link: string;
  content: string;
  excerpt: string;
  author: Author;
  featured_media: FeaturedMedia | null;
  template: string;
  blocks?: Block[];
  categories?: Category[];
  tags?: Tag[];
  meta?: Record<string, any>;
  seo?: SEO;
}

export interface Page {
  id: number;
  title: string;
  slug: string;
  date: string;
  modified: string;
  status: string;
  type: string;
  link: string;
  content: string;
  excerpt: string;
  author: Author;
  featured_media: FeaturedMedia | null;
  template: string;
  parent: number;
  menu_order: number;
  blocks?: Block[];
  meta?: Record<string, any>;
  seo?: SEO;
}

export interface Author {
  id: number;
  name: string;
  url: string;
  email?: string;
}

export interface FeaturedMedia {
  id: number;
  alt: string;
  sizes: {
    thumbnail: ImageSize;
    medium: ImageSize;
    large: ImageSize;
    full: ImageSize;
  };
}

export interface ImageSize {
  url: string;
  width: number;
  height: number;
}

export interface Block {
  blockName: string;
  attrs: Record<string, any>;
  innerHTML?: string;
  innerContent?: string[];
  innerBlocks?: Block[];
  content?: string;
  level?: number;
  align?: string;
  url?: string;
  alt?: string;
  width?: number;
  height?: number;
  caption?: string;
  ordered?: boolean;
  values?: string[];
  value?: string;
  citation?: string;
  text?: string;
  linkTarget?: string;
  rel?: string;
  imageData?: ImageData;
  images?: ImageData[];
  columns?: number;
}

export interface ImageData {
  id: number;
  url: string;
  alt: string;
  title: string;
  caption: string;
  sizes: Record<string, ImageSize>;
  metadata?: {
    width: number;
    height: number;
    file: string;
    mime_type: string;
  };
}

export interface Category {
  id: number;
  name: string;
  slug: string;
  link: string;
}

export interface Tag {
  id: number;
  name: string;
  slug: string;
  link: string;
}

export interface SEO {
  title: string;
  description: string;
  canonical: string;
  robots: string[];
  og: {
    title: string;
    description: string;
    image: string;
    url: string;
    type: string;
    site_name: string;
  };
  twitter: {
    card: string;
    title: string;
    description: string;
    image: string;
  };
}

export interface Menu {
  id: number;
  name: string;
  slug: string;
  description?: string;
  count?: number;
  items: MenuItem[];
}

export interface MenuItem {
  id: number;
  title: string;
  url: string;
  target: string;
  parent: number;
  order: number;
  classes: string[];
  description?: string;
  object?: string;
  object_id?: number;
  type?: string;
  children?: MenuItem[];
}

export interface SiteSettings {
  name: string;
  description: string;
  url: string;
  language: string;
  charset: string;
  timezone: string;
  date_format: string;
  time_format: string;
  posts_per_page: number;
}

export interface MediaItem {
  id: number;
  title: string;
  alt: string;
  caption: string;
  description: string;
  mime_type: string;
  url: string;
  metadata: any;
  file_size?: number;
}

export interface SiteExport {
  site: any;
  pages: Page[];
  posts: Post[];
  menus: Menu[];
  media: MediaItem[];
  categories: Category[];
  tags: Tag[];
  custom_post_types: any;
  export_date: string;
}

/**
 * Export singleton instance
 */
export const wordpress = new WordPressAPI();

/**
 * Export individual methods for convenience (bound to instance)
 */
export const getAllPosts = wordpress.getAllPosts.bind(wordpress);
export const getPost = wordpress.getPost.bind(wordpress);
export const getPostBySlug = wordpress.getPostBySlug.bind(wordpress);
export const getAllPages = wordpress.getAllPages.bind(wordpress);
export const getPage = wordpress.getPage.bind(wordpress);
export const getPageBySlug = wordpress.getPageBySlug.bind(wordpress);
export const getMenus = wordpress.getMenus.bind(wordpress);
export const getMenuBySlug = wordpress.getMenuBySlug.bind(wordpress);
export const getSiteSettings = wordpress.getSiteSettings.bind(wordpress);
export const getMedia = wordpress.getMedia.bind(wordpress);
export const getFullExport = wordpress.getFullExport.bind(wordpress);
