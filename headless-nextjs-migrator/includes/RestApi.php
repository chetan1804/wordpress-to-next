<?php

/**
 * REST API Handler
 * 
 * Registers custom REST API endpoints for headless content delivery
 */

namespace HeadlessNextJS;

// Prevent direct access
if (!defined('ABSPATH')) {
  exit;
}

class RestApi
{

  /**
   * Instance
   */
  private static $instance = null;

  /**
   * API namespace
   */
  const NAMESPACE = 'headless-migrator/v1';

  /**
   * Get instance
   */
  public static function instance()
  {
    if (is_null(self::$instance)) {
      self::$instance = new self();
    }
    return self::$instance;
  }

  /**
   * Constructor
   */
  private function __construct()
  {
    add_action('rest_api_init', [$this, 'register_routes']);
    add_filter('rest_prepare_post', [$this, 'filter_post_content'], 10, 3);
    add_filter('rest_prepare_page', [$this, 'filter_post_content'], 10, 3);
  }

  /**
   * Filter post/page content to apply WordPress content filters
   * 
   * @param WP_REST_Response $response The response object
   * @param WP_Post $post The post object
   * @param WP_REST_Request $request The request object
   * @return WP_REST_Response
   */
  public function filter_post_content($response, $post, $request)
  {
    if (isset($response->data['content']['raw'])) {
      $content = $response->data['content']['raw'];

      // Apply full content pipeline (shortcodes, embeds, etc.)
      $content = apply_filters('the_content', $content);

      // Remove unwanted auto p tags if needed
      $content = str_replace(']]>', ']]&gt;', $content);

      $response->data['content']['rendered'] = $content;
    }

    return $response;
  }

  /**
   * Register REST routes
   */
  public function register_routes()
  {
    // Only register routes if REST export is enabled
    if (!Settings::is_rest_export_enabled()) {
      return;
    }

    // Pages endpoint
    register_rest_route(self::NAMESPACE, '/pages', [
      'methods' => 'GET',
      'callback' => [$this, 'get_pages'],
      'permission_callback' => '__return_true',
      'args' => $this->get_collection_params(),
    ]);

    // Posts endpoint
    register_rest_route(self::NAMESPACE, '/posts', [
      'methods' => 'GET',
      'callback' => [$this, 'get_posts'],
      'permission_callback' => '__return_true',
      'args' => $this->get_collection_params(),
    ]);

    // Single page endpoint
    register_rest_route(self::NAMESPACE, '/pages/(?P<id>\d+)', [
      'methods' => 'GET',
      'callback' => [$this, 'get_single_page'],
      'permission_callback' => '__return_true',
    ]);

    // Single post endpoint
    register_rest_route(self::NAMESPACE, '/posts/(?P<id>\d+)', [
      'methods' => 'GET',
      'callback' => [$this, 'get_single_post'],
      'permission_callback' => '__return_true',
    ]);

    // Menus endpoint
    register_rest_route(self::NAMESPACE, '/menus', [
      'methods' => 'GET',
      'callback' => [$this, 'get_menus'],
      'permission_callback' => '__return_true',
    ]);

    // Media endpoint
    register_rest_route(self::NAMESPACE, '/media', [
      'methods' => 'GET',
      'callback' => [$this, 'get_media'],
      'permission_callback' => '__return_true',
      'args' => $this->get_collection_params(),
    ]);

    // Site settings endpoint
    register_rest_route(self::NAMESPACE, '/site-settings', [
      'methods' => 'GET',
      'callback' => [$this, 'get_site_settings'],
      'permission_callback' => '__return_true',
    ]);

    // Full export endpoint
    register_rest_route(self::NAMESPACE, '/export', [
      'methods' => 'GET',
      'callback' => [$this, 'get_full_export'],
      'permission_callback' => '__return_true',
    ]);
  }

  /**
   * Get collection parameters
   */
  private function get_collection_params()
  {
    return [
      'page' => [
        'default' => 1,
        'sanitize_callback' => 'absint',
      ],
      'per_page' => [
        'default' => 10,
        'sanitize_callback' => 'absint',
      ],
      'status' => [
        'default' => 'publish',
        'sanitize_callback' => 'sanitize_text_field',
      ],
    ];
  }

  /**
   * Get pages
   */
  public function get_pages($request)
  {
    $page = $request->get_param('page');
    $per_page = $request->get_param('per_page');
    $status = $request->get_param('status');

    $args = [
      'post_type' => 'page',
      'post_status' => $status,
      'posts_per_page' => $per_page,
      'paged' => $page,
      'orderby' => 'menu_order',
      'order' => 'ASC',
    ];

    $query = new \WP_Query($args);
    $pages = [];

    if ($query->have_posts()) {
      while ($query->have_posts()) {
        $query->the_post();
        $pages[] = $this->format_post_data(get_post());
      }
      wp_reset_postdata();
    }

    return rest_ensure_response([
      'data' => $pages,
      'pagination' => [
        'total' => $query->found_posts,
        'pages' => $query->max_num_pages,
        'current' => $page,
        'per_page' => $per_page,
      ],
    ]);
  }

  /**
   * Get posts
   */
  public function get_posts($request)
  {
    $page = $request->get_param('page');
    $per_page = $request->get_param('per_page');
    $status = $request->get_param('status');

    $args = [
      'post_type' => 'post',
      'post_status' => $status,
      'posts_per_page' => $per_page,
      'paged' => $page,
      'orderby' => 'date',
      'order' => 'DESC',
    ];

    $query = new \WP_Query($args);
    $posts = [];

    if ($query->have_posts()) {
      while ($query->have_posts()) {
        $query->the_post();
        $posts[] = $this->format_post_data(get_post());
      }
      wp_reset_postdata();
    }

    return rest_ensure_response([
      'data' => $posts,
      'pagination' => [
        'total' => $query->found_posts,
        'pages' => $query->max_num_pages,
        'current' => $page,
        'per_page' => $per_page,
      ],
    ]);
  }

  /**
   * Get single page
   */
  public function get_single_page($request)
  {
    $id = $request->get_param('id');
    $post = get_post($id);

    if (!$post || $post->post_type !== 'page') {
      return new \WP_Error('not_found', __('Page not found', 'headless-nextjs-migrator'), ['status' => 404]);
    }

    return rest_ensure_response($this->format_post_data($post));
  }

  /**
   * Get single post
   */
  public function get_single_post($request)
  {
    $id = $request->get_param('id');
    $post = get_post($id);

    if (!$post || $post->post_type !== 'post') {
      return new \WP_Error('not_found', __('Post not found', 'headless-nextjs-migrator'), ['status' => 404]);
    }

    return rest_ensure_response($this->format_post_data($post));
  }

  /**
   * Format post data
   */
  private function format_post_data($post)
  {
    $data = [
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
        'url' => get_author_posts_url($post->post_author),
      ],
      'featured_media' => $this->get_featured_media($post->ID),
      'template' => get_page_template_slug($post->ID),
    ];

    // Add blocks if content has Gutenberg blocks
    if (has_blocks($post->post_content)) {
      $data['blocks'] = Blocks::parse_blocks($post->post_content);
    }

    // Add categories and tags for posts
    if ($post->post_type === 'post') {
      $data['categories'] = $this->get_post_terms($post->ID, 'category');
      $data['tags'] = $this->get_post_terms($post->ID, 'post_tag');
    }

    // Add SEO data if enabled
    if (Settings::is_seo_export_enabled()) {
      $data['seo'] = Seo::get_post_seo($post->ID);
    }

    return $data;
  }

  /**
   * Get featured media data
   */
  private function get_featured_media($post_id)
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
   */
  private function get_post_terms($post_id, $taxonomy)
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
   * Get menus
   */
  public function get_menus($request)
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
          ];
        }
      }

      $menu_data[] = [
        'id' => $menu->term_id,
        'name' => $menu->name,
        'slug' => $menu->slug,
        'items' => $this->build_menu_tree($formatted_items),
      ];
    }

    return rest_ensure_response($menu_data);
  }

  /**
   * Build menu tree hierarchy
   */
  private function build_menu_tree($items, $parent_id = 0)
  {
    $tree = [];

    foreach ($items as $item) {
      if ($item['parent'] == $parent_id) {
        $children = $this->build_menu_tree($items, $item['id']);
        if ($children) {
          $item['children'] = $children;
        }
        $tree[] = $item;
      }
    }

    return $tree;
  }

  /**
   * Get media
   */
  public function get_media($request)
  {
    $page = $request->get_param('page');
    $per_page = $request->get_param('per_page');

    $args = [
      'post_type' => 'attachment',
      'post_status' => 'inherit',
      'posts_per_page' => $per_page,
      'paged' => $page,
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
        ];
      }
      wp_reset_postdata();
    }

    return rest_ensure_response([
      'data' => $media,
      'pagination' => [
        'total' => $query->found_posts,
        'pages' => $query->max_num_pages,
        'current' => $page,
        'per_page' => $per_page,
      ],
    ]);
  }

  /**
   * Get site settings
   */
  public function get_site_settings($request)
  {
    return rest_ensure_response([
      'name' => get_bloginfo('name'),
      'description' => get_bloginfo('description'),
      'url' => get_bloginfo('url'),
      'language' => get_bloginfo('language'),
      'charset' => get_bloginfo('charset'),
      'timezone' => wp_timezone_string(),
      'date_format' => get_option('date_format'),
      'time_format' => get_option('time_format'),
      'posts_per_page' => get_option('posts_per_page'),
    ]);
  }

  /**
   * Get full export
   */
  public function get_full_export($request)
  {
    return rest_ensure_response(Exporter::get_full_export());
  }
}
