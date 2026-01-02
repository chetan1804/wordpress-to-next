<?php

/**
 * Settings Handler
 * 
 * Manages plugin settings using WordPress Settings API
 */

namespace HeadlessNextJS;

// Prevent direct access
if (!defined('ABSPATH')) {
  exit;
}

class Settings
{

  /**
   * Instance
   */
  private static $instance = null;

  /**
   * Option prefix
   */
  const OPTION_PREFIX = 'headless_nextjs_';

  /**
   * Settings page slug
   */
  const SETTINGS_PAGE = 'headless-nextjs-settings';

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
    add_action('admin_init', [$this, 'register_settings']);
  }

  /**
   * Register plugin settings
   */
  public function register_settings()
  {
    // Register settings
    register_setting(
      'headless_nextjs_settings_group',
      self::OPTION_PREFIX . 'headless_mode_enabled',
      [
        'type' => 'boolean',
        'sanitize_callback' => [$this, 'sanitize_boolean'],
        'default' => false,
      ]
    );

    register_setting(
      'headless_nextjs_settings_group',
      self::OPTION_PREFIX . 'nextjs_frontend_url',
      [
        'type' => 'string',
        'sanitize_callback' => [$this, 'sanitize_url'],
        'default' => '',
      ]
    );

    register_setting(
      'headless_nextjs_settings_group',
      self::OPTION_PREFIX . 'rest_export_enabled',
      [
        'type' => 'boolean',
        'sanitize_callback' => [$this, 'sanitize_boolean'],
        'default' => true,
      ]
    );

    register_setting(
      'headless_nextjs_settings_group',
      self::OPTION_PREFIX . 'seo_export_enabled',
      [
        'type' => 'boolean',
        'sanitize_callback' => [$this, 'sanitize_boolean'],
        'default' => true,
      ]
    );

    register_setting(
      'headless_nextjs_settings_group',
      self::OPTION_PREFIX . 'disable_wp_frontend',
      [
        'type' => 'boolean',
        'sanitize_callback' => [$this, 'sanitize_boolean'],
        'default' => false,
      ]
    );

    // Add settings sections
    add_settings_section(
      'headless_nextjs_main_section',
      __('Headless Mode Configuration', 'headless-nextjs-migrator'),
      [$this, 'main_section_callback'],
      self::SETTINGS_PAGE
    );

    add_settings_section(
      'headless_nextjs_api_section',
      __('API & Export Settings', 'headless-nextjs-migrator'),
      [$this, 'api_section_callback'],
      self::SETTINGS_PAGE
    );

    // Add settings fields
    add_settings_field(
      'headless_mode_enabled',
      __('Enable Headless Mode', 'headless-nextjs-migrator'),
      [$this, 'render_checkbox_field'],
      self::SETTINGS_PAGE,
      'headless_nextjs_main_section',
      [
        'label_for' => 'headless_mode_enabled',
        'option_name' => self::OPTION_PREFIX . 'headless_mode_enabled',
        'description' => __('Enable headless mode to use WordPress as a CMS only.', 'headless-nextjs-migrator'),
      ]
    );

    add_settings_field(
      'nextjs_frontend_url',
      __('Next.js Frontend URL', 'headless-nextjs-migrator'),
      [$this, 'render_text_field'],
      self::SETTINGS_PAGE,
      'headless_nextjs_main_section',
      [
        'label_for' => 'nextjs_frontend_url',
        'option_name' => self::OPTION_PREFIX . 'nextjs_frontend_url',
        'placeholder' => 'https://my-nextjs-site.com',
        'description' => __('The URL where your Next.js frontend is hosted.', 'headless-nextjs-migrator'),
      ]
    );

    add_settings_field(
      'disable_wp_frontend',
      __('Disable WordPress Frontend', 'headless-nextjs-migrator'),
      [$this, 'render_checkbox_field'],
      self::SETTINGS_PAGE,
      'headless_nextjs_main_section',
      [
        'label_for' => 'disable_wp_frontend',
        'option_name' => self::OPTION_PREFIX . 'disable_wp_frontend',
        'description' => __('Redirect all frontend requests to Next.js (excludes admin, REST, and login pages).', 'headless-nextjs-migrator'),
      ]
    );

    add_settings_field(
      'rest_export_enabled',
      __('Enable REST Export', 'headless-nextjs-migrator'),
      [$this, 'render_checkbox_field'],
      self::SETTINGS_PAGE,
      'headless_nextjs_api_section',
      [
        'label_for' => 'rest_export_enabled',
        'option_name' => self::OPTION_PREFIX . 'rest_export_enabled',
        'description' => __('Enable custom REST API endpoints for content export.', 'headless-nextjs-migrator'),
      ]
    );

    add_settings_field(
      'seo_export_enabled',
      __('Enable SEO Export', 'headless-nextjs-migrator'),
      [$this, 'render_checkbox_field'],
      self::SETTINGS_PAGE,
      'headless_nextjs_api_section',
      [
        'label_for' => 'seo_export_enabled',
        'option_name' => self::OPTION_PREFIX . 'seo_export_enabled',
        'description' => __('Export SEO metadata (Yoast, RankMath) via REST API.', 'headless-nextjs-migrator'),
      ]
    );
  }

  /**
   * Main section callback
   */
  public function main_section_callback()
  {
    echo '<p>' . esc_html__('Configure the headless mode settings for your WordPress to Next.js migration.', 'headless-nextjs-migrator') . '</p>';
  }

  /**
   * API section callback
   */
  public function api_section_callback()
  {
    echo '<p>' . esc_html__('Control which data is exposed through the REST API.', 'headless-nextjs-migrator') . '</p>';
  }

  /**
   * Render checkbox field
   */
  public function render_checkbox_field($args)
  {
    $option_name = $args['option_name'];
    $value = get_option($option_name, false);
    $checked = $value ? 'checked' : '';

    printf(
      '<input type="checkbox" id="%s" name="%s" value="1" %s />',
      esc_attr($args['label_for']),
      esc_attr($option_name),
      $checked
    );

    if (!empty($args['description'])) {
      printf(
        '<p class="description">%s</p>',
        esc_html($args['description'])
      );
    }
  }

  /**
   * Render text field
   */
  public function render_text_field($args)
  {
    $option_name = $args['option_name'];
    $value = get_option($option_name, '');
    $placeholder = isset($args['placeholder']) ? $args['placeholder'] : '';

    printf(
      '<input type="text" id="%s" name="%s" value="%s" placeholder="%s" class="regular-text" />',
      esc_attr($args['label_for']),
      esc_attr($option_name),
      esc_attr($value),
      esc_attr($placeholder)
    );

    if (!empty($args['description'])) {
      printf(
        '<p class="description">%s</p>',
        esc_html($args['description'])
      );
    }
  }

  /**
   * Sanitize boolean value
   */
  public function sanitize_boolean($value)
  {
    return (bool) $value;
  }

  /**
   * Sanitize URL value
   */
  public function sanitize_url($value)
  {
    $value = trim($value);

    if (empty($value)) {
      return '';
    }

    // Remove trailing slash
    $value = rtrim($value, '/');

    // Validate URL
    $validated = filter_var($value, FILTER_VALIDATE_URL);

    if ($validated === false) {
      add_settings_error(
        'headless_nextjs_nextjs_frontend_url',
        'invalid_url',
        __('Please enter a valid URL for the Next.js frontend.', 'headless-nextjs-migrator'),
        'error'
      );
      return '';
    }

    return esc_url_raw($validated);
  }

  /**
   * Get option value
   */
  public static function get_option($key, $default = null)
  {
    return get_option(self::OPTION_PREFIX . $key, $default);
  }

  /**
   * Update option value
   */
  public static function update_option($key, $value)
  {
    return update_option(self::OPTION_PREFIX . $key, $value);
  }

  /**
   * Delete option
   */
  public static function delete_option($key)
  {
    return delete_option(self::OPTION_PREFIX . $key);
  }

  /**
   * Check if headless mode is enabled
   */
  public static function is_headless_mode_enabled()
  {
    return (bool) self::get_option('headless_mode_enabled', false);
  }

  /**
   * Get Next.js frontend URL
   */
  public static function get_nextjs_url()
  {
    return self::get_option('nextjs_frontend_url', '');
  }

  /**
   * Check if REST export is enabled
   */
  public static function is_rest_export_enabled()
  {
    return (bool) self::get_option('rest_export_enabled', true);
  }

  /**
   * Check if SEO export is enabled
   */
  public static function is_seo_export_enabled()
  {
    return (bool) self::get_option('seo_export_enabled', true);
  }

  /**
   * Check if WordPress frontend should be disabled
   */
  public static function is_wp_frontend_disabled()
  {
    return (bool) self::get_option('disable_wp_frontend', false);
  }
}
