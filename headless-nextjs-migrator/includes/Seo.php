<?php

/**
 * SEO Metadata Handler
 * 
 * Extracts SEO metadata from popular SEO plugins (Yoast, RankMath)
 */

namespace HeadlessNextJS;

// Prevent direct access
if (!defined('ABSPATH')) {
  exit;
}

class Seo
{

  /**
   * Get post SEO data
   * 
   * @param int $post_id Post ID
   * @return array SEO metadata
   */
  public static function get_post_seo($post_id)
  {
    $seo_data = [
      'title' => '',
      'description' => '',
      'canonical' => '',
      'robots' => [],
      'og' => [],
      'twitter' => [],
    ];

    // Try Yoast SEO first
    if (self::is_yoast_active()) {
      $seo_data = self::get_yoast_seo($post_id, $seo_data);
    }
    // Try RankMath
    elseif (self::is_rankmath_active()) {
      $seo_data = self::get_rankmath_seo($post_id, $seo_data);
    }
    // Try All in One SEO
    elseif (self::is_aioseo_active()) {
      $seo_data = self::get_aioseo_seo($post_id, $seo_data);
    }
    // Fallback to WordPress defaults
    else {
      $seo_data = self::get_default_seo($post_id, $seo_data);
    }

    return $seo_data;
  }

  /**
   * Check if Yoast SEO is active
   * 
   * @return bool
   */
  private static function is_yoast_active()
  {
    return defined('WPSEO_VERSION') && class_exists('WPSEO_Meta');
  }

  /**
   * Check if RankMath is active
   * 
   * @return bool
   */
  private static function is_rankmath_active()
  {
    return defined('RANK_MATH_VERSION') && class_exists('RankMath');
  }

  /**
   * Check if All in One SEO is active
   * 
   * @return bool
   */
  private static function is_aioseo_active()
  {
    return defined('AIOSEO_VERSION') && class_exists('AIOSEO\\Plugin\\Common\\Models\\Post');
  }

  /**
   * Get Yoast SEO data
   * 
   * @param int $post_id Post ID
   * @param array $seo_data SEO data array
   * @return array Enhanced SEO data
   */
  private static function get_yoast_seo($post_id, $seo_data)
  {
    // Meta title
    $title = get_post_meta($post_id, '_yoast_wpseo_title', true);
    if (empty($title) && function_exists('wpseo_replace_vars')) {
      $title = wpseo_replace_vars('%%title%% %%sep%% %%sitename%%', get_post($post_id));
    }
    $seo_data['title'] = $title ?: get_the_title($post_id);

    // Meta description
    $description = get_post_meta($post_id, '_yoast_wpseo_metadesc', true);
    if (empty($description) && function_exists('wpseo_replace_vars')) {
      $description = wpseo_replace_vars('%%excerpt%%', get_post($post_id));
    }
    $seo_data['description'] = $description ?: wp_trim_words(get_the_excerpt($post_id), 20);

    // Canonical URL
    $canonical = get_post_meta($post_id, '_yoast_wpseo_canonical', true);
    $seo_data['canonical'] = $canonical ?: get_permalink($post_id);

    // Robots meta
    $noindex = get_post_meta($post_id, '_yoast_wpseo_meta-robots-noindex', true);
    $nofollow = get_post_meta($post_id, '_yoast_wpseo_meta-robots-nofollow', true);

    if ($noindex === '1') {
      $seo_data['robots'][] = 'noindex';
    }
    if ($nofollow === '1') {
      $seo_data['robots'][] = 'nofollow';
    }

    // Open Graph data
    $og_title = get_post_meta($post_id, '_yoast_wpseo_opengraph-title', true);
    $og_description = get_post_meta($post_id, '_yoast_wpseo_opengraph-description', true);
    $og_image = get_post_meta($post_id, '_yoast_wpseo_opengraph-image', true);

    $seo_data['og'] = [
      'title' => $og_title ?: $seo_data['title'],
      'description' => $og_description ?: $seo_data['description'],
      'image' => $og_image ?: self::get_default_og_image($post_id),
      'url' => get_permalink($post_id),
      'type' => 'article',
      'site_name' => get_bloginfo('name'),
    ];

    // Twitter Card data
    $twitter_title = get_post_meta($post_id, '_yoast_wpseo_twitter-title', true);
    $twitter_description = get_post_meta($post_id, '_yoast_wpseo_twitter-description', true);
    $twitter_image = get_post_meta($post_id, '_yoast_wpseo_twitter-image', true);

    $seo_data['twitter'] = [
      'card' => 'summary_large_image',
      'title' => $twitter_title ?: $seo_data['title'],
      'description' => $twitter_description ?: $seo_data['description'],
      'image' => $twitter_image ?: $seo_data['og']['image'],
    ];

    return $seo_data;
  }

  /**
   * Get RankMath SEO data
   * 
   * @param int $post_id Post ID
   * @param array $seo_data SEO data array
   * @return array Enhanced SEO data
   */
  private static function get_rankmath_seo($post_id, $seo_data)
  {
    // Meta title
    $title = get_post_meta($post_id, 'rank_math_title', true);
    $seo_data['title'] = $title ?: get_the_title($post_id);

    // Meta description
    $description = get_post_meta($post_id, 'rank_math_description', true);
    $seo_data['description'] = $description ?: wp_trim_words(get_the_excerpt($post_id), 20);

    // Canonical URL
    $canonical = get_post_meta($post_id, 'rank_math_canonical_url', true);
    $seo_data['canonical'] = $canonical ?: get_permalink($post_id);

    // Robots meta
    $robots = get_post_meta($post_id, 'rank_math_robots', true);
    if (is_array($robots)) {
      $seo_data['robots'] = $robots;
    }

    // Open Graph data
    $og_title = get_post_meta($post_id, 'rank_math_facebook_title', true);
    $og_description = get_post_meta($post_id, 'rank_math_facebook_description', true);
    $og_image_id = get_post_meta($post_id, 'rank_math_facebook_image_id', true);
    $og_image = $og_image_id ? wp_get_attachment_url($og_image_id) : '';

    $seo_data['og'] = [
      'title' => $og_title ?: $seo_data['title'],
      'description' => $og_description ?: $seo_data['description'],
      'image' => $og_image ?: self::get_default_og_image($post_id),
      'url' => get_permalink($post_id),
      'type' => 'article',
      'site_name' => get_bloginfo('name'),
    ];

    // Twitter Card data
    $twitter_title = get_post_meta($post_id, 'rank_math_twitter_title', true);
    $twitter_description = get_post_meta($post_id, 'rank_math_twitter_description', true);
    $twitter_image_id = get_post_meta($post_id, 'rank_math_twitter_image_id', true);
    $twitter_image = $twitter_image_id ? wp_get_attachment_url($twitter_image_id) : '';

    $seo_data['twitter'] = [
      'card' => 'summary_large_image',
      'title' => $twitter_title ?: $seo_data['title'],
      'description' => $twitter_description ?: $seo_data['description'],
      'image' => $twitter_image ?: $seo_data['og']['image'],
    ];

    return $seo_data;
  }

  /**
   * Get All in One SEO data
   * 
   * @param int $post_id Post ID
   * @param array $seo_data SEO data array
   * @return array Enhanced SEO data
   */
  private static function get_aioseo_seo($post_id, $seo_data)
  {
    // Meta title
    $title = get_post_meta($post_id, '_aioseo_title', true);
    $seo_data['title'] = $title ?: get_the_title($post_id);

    // Meta description
    $description = get_post_meta($post_id, '_aioseo_description', true);
    $seo_data['description'] = $description ?: wp_trim_words(get_the_excerpt($post_id), 20);

    // Canonical URL
    $canonical = get_post_meta($post_id, '_aioseo_canonical_url', true);
    $seo_data['canonical'] = $canonical ?: get_permalink($post_id);

    // Robots meta
    $robots_default = get_post_meta($post_id, '_aioseo_robots_default', true);
    $robots_noindex = get_post_meta($post_id, '_aioseo_robots_noindex', true);
    $robots_nofollow = get_post_meta($post_id, '_aioseo_robots_nofollow', true);

    if ($robots_noindex) {
      $seo_data['robots'][] = 'noindex';
    }
    if ($robots_nofollow) {
      $seo_data['robots'][] = 'nofollow';
    }

    // Open Graph data
    $og_title = get_post_meta($post_id, '_aioseo_og_title', true);
    $og_description = get_post_meta($post_id, '_aioseo_og_description', true);
    $og_image = get_post_meta($post_id, '_aioseo_og_image', true);

    $seo_data['og'] = [
      'title' => $og_title ?: $seo_data['title'],
      'description' => $og_description ?: $seo_data['description'],
      'image' => $og_image ?: self::get_default_og_image($post_id),
      'url' => get_permalink($post_id),
      'type' => 'article',
      'site_name' => get_bloginfo('name'),
    ];

    // Twitter Card data
    $twitter_title = get_post_meta($post_id, '_aioseo_twitter_title', true);
    $twitter_description = get_post_meta($post_id, '_aioseo_twitter_description', true);
    $twitter_image = get_post_meta($post_id, '_aioseo_twitter_image', true);

    $seo_data['twitter'] = [
      'card' => 'summary_large_image',
      'title' => $twitter_title ?: $seo_data['title'],
      'description' => $twitter_description ?: $seo_data['description'],
      'image' => $twitter_image ?: $seo_data['og']['image'],
    ];

    return $seo_data;
  }

  /**
   * Get default SEO data (no SEO plugin)
   * 
   * @param int $post_id Post ID
   * @param array $seo_data SEO data array
   * @return array Enhanced SEO data
   */
  private static function get_default_seo($post_id, $seo_data)
  {
    // Meta title
    $seo_data['title'] = get_the_title($post_id) . ' - ' . get_bloginfo('name');

    // Meta description
    $excerpt = get_the_excerpt($post_id);
    $seo_data['description'] = $excerpt ? wp_trim_words($excerpt, 20) : '';

    // Canonical URL
    $seo_data['canonical'] = get_permalink($post_id);

    // Open Graph data
    $seo_data['og'] = [
      'title' => get_the_title($post_id),
      'description' => $seo_data['description'],
      'image' => self::get_default_og_image($post_id),
      'url' => get_permalink($post_id),
      'type' => 'article',
      'site_name' => get_bloginfo('name'),
    ];

    // Twitter Card data
    $seo_data['twitter'] = [
      'card' => 'summary_large_image',
      'title' => get_the_title($post_id),
      'description' => $seo_data['description'],
      'image' => $seo_data['og']['image'],
    ];

    return $seo_data;
  }

  /**
   * Get default Open Graph image
   * 
   * @param int $post_id Post ID
   * @return string Image URL
   */
  private static function get_default_og_image($post_id)
  {
    // Try to get featured image
    $thumbnail_id = get_post_thumbnail_id($post_id);
    if ($thumbnail_id) {
      $image = wp_get_attachment_image_src($thumbnail_id, 'large');
      if ($image) {
        return $image[0];
      }
    }

    // Try to get first image from content
    $content = get_post_field('post_content', $post_id);
    preg_match('/<img[^>]+src=["\']([^"\']+)["\']/', $content, $matches);
    if (!empty($matches[1])) {
      return $matches[1];
    }

    // Return site logo or default
    $custom_logo_id = get_theme_mod('custom_logo');
    if ($custom_logo_id) {
      $logo = wp_get_attachment_image_src($custom_logo_id, 'full');
      if ($logo) {
        return $logo[0];
      }
    }

    return '';
  }

  /**
   * Get site-wide SEO settings
   * 
   * @return array Site SEO data
   */
  public static function get_site_seo()
  {
    $site_seo = [
      'site_name' => get_bloginfo('name'),
      'site_description' => get_bloginfo('description'),
      'site_url' => get_bloginfo('url'),
      'og_image' => '',
      'twitter_username' => '',
    ];

    // Get site logo for OG image
    $custom_logo_id = get_theme_mod('custom_logo');
    if ($custom_logo_id) {
      $logo = wp_get_attachment_image_src($custom_logo_id, 'full');
      if ($logo) {
        $site_seo['og_image'] = $logo[0];
      }
    }

    // Try to get Twitter username from SEO plugins
    if (self::is_yoast_active()) {
      $twitter = get_option('wpseo_social');
      $site_seo['twitter_username'] = $twitter['twitter_site'] ?? '';
    } elseif (self::is_rankmath_active()) {
      $site_seo['twitter_username'] = get_option('rank_math_twitter_author_names', '');
    }

    return $site_seo;
  }
}
