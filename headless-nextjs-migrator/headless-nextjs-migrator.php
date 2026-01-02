<?php

/**
 * Plugin Name: Headless WordPress to Next.js Migration Assistant
 * Plugin URI: https://github.com/chetan1804/headless-nextjs-migrator
 * Description: Converts WordPress into a headless CMS for Next.js applications. Exposes content via REST API, blocks parser, and handles frontend redirection.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Author: Chetan Shinde
 * Author URI: 
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: headless-nextjs-migrator
 * Domain Path: /languages
 */

namespace HeadlessNextJS;

// Prevent direct access
if (!defined('ABSPATH')) {
  exit;
}

/**
 * Main Plugin Class
 */
final class HeadlessNextJSMigrator
{

  /**
   * Plugin version
   */
  const VERSION = '1.0.0';

  /**
   * Plugin instance
   */
  private static $instance = null;

  /**
   * Plugin directory path
   */
  private $plugin_path;

  /**
   * Plugin directory URL
   */
  private $plugin_url;

  /**
   * Get plugin instance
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
    $this->plugin_path = plugin_dir_path(__FILE__);
    $this->plugin_url = plugin_dir_url(__FILE__);

    $this->define_constants();
    $this->load_dependencies();
    $this->init_hooks();
  }

  /**
   * Define plugin constants
   */
  private function define_constants()
  {
    define('HEADLESS_NEXTJS_VERSION', self::VERSION);
    define('HEADLESS_NEXTJS_PATH', $this->plugin_path);
    define('HEADLESS_NEXTJS_URL', $this->plugin_url);
    define('HEADLESS_NEXTJS_INCLUDES', $this->plugin_path . 'includes/');
    define('HEADLESS_NEXTJS_ASSETS', $this->plugin_url . 'assets/');
  }

  /**
   * Load required files
   */
  private function load_dependencies()
  {
    require_once HEADLESS_NEXTJS_INCLUDES . 'Settings.php';
    require_once HEADLESS_NEXTJS_INCLUDES . 'Admin.php';
    require_once HEADLESS_NEXTJS_INCLUDES . 'RestApi.php';
    require_once HEADLESS_NEXTJS_INCLUDES . 'Blocks.php';
    require_once HEADLESS_NEXTJS_INCLUDES . 'Seo.php';
    require_once HEADLESS_NEXTJS_INCLUDES . 'Exporter.php';
    require_once HEADLESS_NEXTJS_INCLUDES . 'Redirect.php';
  }

  /**
   * Initialize hooks
   */
  private function init_hooks()
  {
    register_activation_hook(__FILE__, [$this, 'activate']);
    register_deactivation_hook(__FILE__, [$this, 'deactivate']);

    add_action('plugins_loaded', [$this, 'init_plugin']);
    add_action('init', [$this, 'load_textdomain']);
  }

  /**
   * Plugin activation
   */
  public function activate()
  {
    // Set default options
    $defaults = [
      'headless_mode_enabled' => false,
      'nextjs_frontend_url' => '',
      'rest_export_enabled' => true,
      'seo_export_enabled' => true,
      'disable_wp_frontend' => false,
    ];

    foreach ($defaults as $key => $value) {
      if (get_option('headless_nextjs_' . $key) === false) {
        add_option('headless_nextjs_' . $key, $value);
      }
    }

    // Flush rewrite rules
    flush_rewrite_rules();
  }

  /**
   * Plugin deactivation
   */
  public function deactivate()
  {
    // Flush rewrite rules
    flush_rewrite_rules();
  }

  /**
   * Initialize plugin components
   */
  public function init_plugin()
  {
    // Initialize settings
    Settings::instance();

    // Initialize admin interface
    if (is_admin()) {
      Admin::instance();
    }

    // Initialize REST API
    RestApi::instance();

    // Initialize redirect handler
    Redirect::instance();
  }

  /**
   * Load plugin text domain
   */
  public function load_textdomain()
  {
    load_plugin_textdomain(
      'headless-nextjs-migrator',
      false,
      dirname(plugin_basename(__FILE__)) . '/languages'
    );
  }

  /**
   * Get plugin path
   */
  public function get_plugin_path()
  {
    return $this->plugin_path;
  }

  /**
   * Get plugin URL
   */
  public function get_plugin_url()
  {
    return $this->plugin_url;
  }
}

/**
 * Initialize the plugin
 */
function headless_nextjs_migrator()
{
  return HeadlessNextJSMigrator::instance();
}

// Start the plugin
headless_nextjs_migrator();
