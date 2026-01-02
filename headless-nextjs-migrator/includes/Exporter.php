<?php

/**
 * Content Exporter
 * 
 * Exports all WordPress content to JSON format
 */

namespace HeadlessNextJS;

// Prevent direct access
if (!defined('ABSPATH')) {
  exit;
}

class Exporter
{

  /**
   * Get full site export
   * 
   * @return array Complete site data
   */
  public static function get_full_export()
  {
    return [
      'site' => self::export_site_info(),
      'pages' => self::export_pages(),
      'posts' => self::export_posts(),
      'menus' => self::export_menus(),
      'media' => self::export_media(),
      'categories' => self::export_categories(),
      'tags' => self::export_tags(),
      'custom_post_types' => self::export_custom_post_types(),
      'export_date' => current_time('c'),
    ];
  }

  /**
   * Export site information
   * 
   * @return array Site data
   */
  private static function export_site_info()
  {
    $site_info = [
      'name' => get_bloginfo('name'),
      'description' => get_bloginfo('description'),
      'url' => get_bloginfo('url'),
      'language' => get_bloginfo('language'),
      'charset' => get_bloginfo('charset'),
      'timezone' => wp_timezone_string(),
      'date_format' => get_option('date_format'),
      'time_format' => get_option('time_format'),
      'posts_per_page' => get_option('posts_per_page'),
      'permalink_structure' => get_option('permalink_structure'),
    ];

    // Add site logo
    $custom_logo_id = get_theme_mod('custom_logo');
    if ($custom_logo_id) {
      $logo = wp_get_attachment_image_src($custom_logo_id, 'full');
      if ($logo) {
        $site_info['logo'] = [
          'url' => $logo[0],
          'width' => $logo[1],
          'height' => $logo[2],
        ];
      }
    }

    // Add SEO data if available
    if (Settings::is_seo_export_enabled()) {
      $site_info['seo'] = Seo::get_site_seo();
    }

    return $site_info;
  }

  /**
   * Export all pages
   * 
   * @return array Pages data
   */
  private static function export_pages()
  {
    $args = [
      'post_type' => 'page',
      'post_status' => 'publish',
      'posts_per_page' => -1,
      'orderby' => 'menu_order',
      'order' => 'ASC',
    ];

    return self::export_posts_query($args);
  }

  /**
   * Export all posts
   * 
   * @return array Posts data
   */
  private static function export_posts()
  {
    $args = [
      'post_type' => 'post',
      'post_status' => 'publish',
      'posts_per_page' => -1,
      'orderby' => 'date',
      'order' => 'DESC',
    ];

    return self::export_posts_query($args);
  }

  /**
   * Export posts based on query
   * 
   * @param array $args WP_Query arguments
   * @return array Posts data
   */
  private static function export_posts_query($args)
  {
    $query = new \WP_Query($args);
    $posts = [];

    if ($query->have_posts()) {
      while ($query->have_posts()) {
        $query->the_post();
        $post = get_post();

        $post_data = [
          'id' => $post->ID,
          'title' => get_the_title($post->ID),
          'slug' => $post->post_name,
          'date' => get_the_date('c', $post->ID),
          'modified' => get_the_modified_date('c', $post->ID),
          'status' => $post->post_status,
          'type' => $post->post_type,
          'link' => get_permalink($post->ID),
          'content' => apply_filters('the_content', $post->post_content),
          'excerpt' => get_the_excerpt($post->ID),
          'author' => [
            'id' => $post->post_author,
            'name' => get_the_author_meta('display_name', $post->post_author),
            'email' => get_the_author_meta('user_email', $post->post_author),
            'url' => get_author_posts_url($post->post_author),
          ],
          'featured_media' => self::get_featured_media($post->ID),
          'template' => get_page_template_slug($post->ID),
          'parent' => $post->post_parent,
          'menu_order' => $post->menu_order,
        ];

        // Add blocks if content has Gutenberg blocks
        if (has_blocks($post->post_content)) {
          $post_data['blocks'] = Blocks::parse_blocks($post->post_content);
        }

        // Add categories and tags for posts
        if ($post->post_type === 'post') {
          $post_data['categories'] = self::get_post_terms($post->ID, 'category');
          $post_data['tags'] = self::get_post_terms($post->ID, 'post_tag');
        }

        // Add custom fields
        $post_data['meta'] = self::get_post_meta($post->ID);

        // Add SEO data if enabled
        if (Settings::is_seo_export_enabled()) {
          $post_data['seo'] = Seo::get_post_seo($post->ID);
        }

        $posts[] = $post_data;
      }
      wp_reset_postdata();
    }

    return $posts;
  }

  /**
   * Export all menus
   * 
   * @return array Menus data
   */
  private static function export_menus()
  {
    $menus = wp_get_nav_menus();
    $menu_data = [];

    foreach ($menus as $menu) {
      $items = wp_get_nav_menu_items($menu->term_id);
      $formatted_items = [];

      if ($items) {
        foreach ($items as $item) {
          $formatted_items[] = [
            'id' => $item->ID,
            'title' => $item->title,
            'url' => $item->url,
            'target' => $item->target,
            'parent' => $item->menu_item_parent,
            'order' => $item->menu_order,
            'classes' => $item->classes,
            'description' => $item->description,
            'object' => $item->object,
            'object_id' => $item->object_id,
            'type' => $item->type,
          ];
        }
      }

      $menu_data[] = [
        'id' => $menu->term_id,
        'name' => $menu->name,
        'slug' => $menu->slug,
        'description' => $menu->description,
        'count' => $menu->count,
        'items' => self::build_menu_tree($formatted_items),
      ];
    }

    return $menu_data;
  }

  /**
   * Build menu tree hierarchy
   * 
   * @param array $items Menu items
   * @param int $parent_id Parent item ID
   * @return array Hierarchical menu items
   */
  private static function build_menu_tree($items, $parent_id = 0)
  {
    $tree = [];

    foreach ($items as $item) {
      if ($item['parent'] == $parent_id) {
        $children = self::build_menu_tree($items, $item['id']);
        if ($children) {
          $item['children'] = $children;
        }
        $tree[] = $item;
      }
    }

    return $tree;
  }

  /**
   * Export media library
   * 
   * @return array Media data
   */
  private static function export_media()
  {
    $args = [
      'post_type' => 'attachment',
      'post_status' => 'inherit',
      'posts_per_page' => -1,
    ];

    $query = new \WP_Query($args);
    $media = [];

    if ($query->have_posts()) {
      while ($query->have_posts()) {
        $query->the_post();
        $attachment_id = get_the_ID();

        $media[] = [
          'id' => $attachment_id,
          'title' => get_the_title(),
          'alt' => get_post_meta($attachment_id, '_wp_attachment_image_alt', true),
          'caption' => get_the_excerpt(),
          'description' => get_the_content(),
          'mime_type' => get_post_mime_type($attachment_id),
          'url' => wp_get_attachment_url($attachment_id),
          'metadata' => wp_get_attachment_metadata($attachment_id),
          'file_size' => filesize(get_attached_file($attachment_id)),
        ];
      }
      wp_reset_postdata();
    }

    return $media;
  }

  /**
   * Export categories
   * 
   * @return array Categories data
   */
  private static function export_categories()
  {
    return self::export_taxonomy('category');
  }

  /**
   * Export tags
   * 
   * @return array Tags data
   */
  private static function export_tags()
  {
    return self::export_taxonomy('post_tag');
  }

  /**
   * Export taxonomy terms
   * 
   * @param string $taxonomy Taxonomy name
   * @return array Terms data
   */
  private static function export_taxonomy($taxonomy)
  {
    $terms = get_terms([
      'taxonomy' => $taxonomy,
      'hide_empty' => false,
    ]);

    if (is_wp_error($terms) || empty($terms)) {
      return [];
    }

    $terms_data = [];

    foreach ($terms as $term) {
      $terms_data[] = [
        'id' => $term->term_id,
        'name' => $term->name,
        'slug' => $term->slug,
        'description' => $term->description,
        'count' => $term->count,
        'parent' => $term->parent,
        'link' => get_term_link($term),
      ];
    }

    return $terms_data;
  }

  /**
   * Export custom post types
   * 
   * @return array Custom post types data
   */
  private static function export_custom_post_types()
  {
    $post_types = get_post_types([
      'public' => true,
      '_builtin' => false,
    ], 'objects');

    $cpt_data = [];

    foreach ($post_types as $post_type) {
      $args = [
        'post_type' => $post_type->name,
        'post_status' => 'publish',
        'posts_per_page' => -1,
      ];

      $cpt_data[$post_type->name] = [
        'label' => $post_type->label,
        'name' => $post_type->name,
        'description' => $post_type->description,
        'posts' => self::export_posts_query($args),
      ];
    }

    return $cpt_data;
  }

  /**
   * Get featured media data
   * 
   * @param int $post_id Post ID
   * @return array|null Featured media data
   */
  private static function get_featured_media($post_id)
  {
    $thumbnail_id = get_post_thumbnail_id($post_id);

    if (!$thumbnail_id) {
      return null;
    }

    $sizes = ['thumbnail', 'medium', 'large', 'full'];
    $media_data = [
      'id' => $thumbnail_id,
      'alt' => get_post_meta($thumbnail_id, '_wp_attachment_image_alt', true),
      'sizes' => [],
    ];

    foreach ($sizes as $size) {
      $image = wp_get_attachment_image_src($thumbnail_id, $size);
      if ($image) {
        $media_data['sizes'][$size] = [
          'url' => $image[0],
          'width' => $image[1],
          'height' => $image[2],
        ];
      }
    }

    return $media_data;
  }

  /**
   * Get post terms
   * 
   * @param int $post_id Post ID
   * @param string $taxonomy Taxonomy name
   * @return array Terms data
   */
  private static function get_post_terms($post_id, $taxonomy)
  {
    $terms = get_the_terms($post_id, $taxonomy);

    if (!$terms || is_wp_error($terms)) {
      return [];
    }

    return array_map(function ($term) {
      return [
        'id' => $term->term_id,
        'name' => $term->name,
        'slug' => $term->slug,
        'link' => get_term_link($term),
      ];
    }, $terms);
  }

  /**
   * Get post meta data
   * 
   * @param int $post_id Post ID
   * @return array Meta data
   */
  private static function get_post_meta($post_id)
  {
    $meta = get_post_meta($post_id);
    $filtered_meta = [];

    // Filter out private and WordPress internal meta keys
    foreach ($meta as $key => $value) {
      // Skip private meta keys (starting with _)
      if (strpos($key, '_') === 0) {
        continue;
      }

      // Unserialize if needed
      $filtered_meta[$key] = maybe_unserialize($value[0]);
    }

    return $filtered_meta;
  }

  /**
   * Export to JSON file
   * 
   * @return string|WP_Error File path or error
   */
  public static function export_to_file()
  {
    $export_data = self::get_full_export();

    // Create exports directory if it doesn't exist
    $upload_dir = wp_upload_dir();
    $export_dir = $upload_dir['basedir'] . '/headless-exports/';

    if (!file_exists($export_dir)) {
      wp_mkdir_p($export_dir);
    }

    // Generate filename with timestamp
    $filename = 'headless-export-' . date('Y-m-d-His') . '.json';
    $filepath = $export_dir . $filename;

    // Write JSON to file
    $json = wp_json_encode($export_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if (file_put_contents($filepath, $json) === false) {
      return new \WP_Error('export_failed', __('Failed to write export file', 'headless-nextjs-migrator'));
    }

    return $filepath;
  }

  /**
   * Get list of previous exports
   * 
   * @return array List of export files
   */
  public static function get_export_files()
  {
    $upload_dir = wp_upload_dir();
    $export_dir = $upload_dir['basedir'] . '/headless-exports/';

    if (!file_exists($export_dir)) {
      return [];
    }

    $files = glob($export_dir . 'headless-export-*.json');
    $export_files = [];

    foreach ($files as $file) {
      $export_files[] = [
        'filename' => basename($file),
        'path' => $file,
        'url' => str_replace($upload_dir['basedir'], $upload_dir['baseurl'], $file),
        'size' => filesize($file),
        'date' => filemtime($file),
      ];
    }

    // Sort by date, newest first
    usort($export_files, function ($a, $b) {
      return $b['date'] - $a['date'];
    });

    return $export_files;
  }
}
