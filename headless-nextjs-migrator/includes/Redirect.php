<?php

/**
 * Frontend Redirect Handler
 * 
 * Handles redirection of WordPress frontend to Next.js application
 */

namespace HeadlessNextJS;

// Prevent direct access
if (!defined('ABSPATH')) {
  exit;
}

class Redirect
{

  /**
   * Instance
   */
  private static $instance = null;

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
    add_action('template_redirect', [$this, 'handle_frontend_redirect'], 1);
    add_filter('template_include', [$this, 'override_template'], 999);
  }

  /**
   * Handle frontend redirect
   */
  public function handle_frontend_redirect()
  {
    // Only redirect if headless mode and frontend disable are both enabled
    if (!Settings::is_headless_mode_enabled() || !Settings::is_wp_frontend_disabled()) {
      return;
    }

    // Don't redirect if no Next.js URL is set
    $nextjs_url = Settings::get_nextjs_url();
    if (empty($nextjs_url)) {
      return;
    }

    // Don't redirect admin, login, or API requests
    if ($this->should_skip_redirect()) {
      return;
    }

    // Build redirect URL
    $redirect_url = $this->build_redirect_url($nextjs_url);

    // Perform redirect
    wp_redirect($redirect_url, 301);
    exit;
  }

  /**
   * Check if redirect should be skipped
   * 
   * @return bool True if redirect should be skipped
   */
  private function should_skip_redirect()
  {
    global $pagenow;

    // Skip admin area
    if (is_admin()) {
      return true;
    }

    // Skip login/register pages
    if (in_array($pagenow, ['wp-login.php', 'wp-register.php'])) {
      return true;
    }

    // Skip REST API requests
    if (defined('REST_REQUEST') && REST_REQUEST) {
      return true;
    }

    // Skip XML-RPC
    if (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST) {
      return true;
    }

    // Skip cron
    if (defined('DOING_CRON') && DOING_CRON) {
      return true;
    }

    // Skip AJAX requests
    if (defined('DOING_AJAX') && DOING_AJAX) {
      return true;
    }

    // Skip wp-json requests (alternative to REST_REQUEST)
    if (strpos($_SERVER['REQUEST_URI'], '/wp-json/') !== false) {
      return true;
    }

    // Skip wp-admin requests
    if (strpos($_SERVER['REQUEST_URI'], '/wp-admin/') !== false) {
      return true;
    }

    // Skip feed requests
    if (is_feed()) {
      return true;
    }

    // Skip robots.txt and sitemap
    if (
      strpos($_SERVER['REQUEST_URI'], 'robots.txt') !== false ||
      strpos($_SERVER['REQUEST_URI'], 'sitemap') !== false
    ) {
      return true;
    }

    // Skip preview requests
    if (is_preview()) {
      return true;
    }

    // Skip if user is logged in and viewing site (optional)
    // Uncomment the following line if you want logged-in users to see the WordPress frontend
    // if (is_user_logged_in()) {
    //     return true;
    // }

    // Allow developers to add custom skip conditions
    return apply_filters('headless_nextjs_skip_redirect', false);
  }

  /**
   * Build redirect URL
   * 
   * @param string $nextjs_url Next.js base URL
   * @return string Full redirect URL
   */
  private function build_redirect_url($nextjs_url)
  {
    // Remove trailing slash from Next.js URL
    $nextjs_url = rtrim($nextjs_url, '/');

    // Get the current WordPress path
    $wp_path = $this->get_current_path();

    // Build the full redirect URL
    $redirect_url = $nextjs_url . $wp_path;

    // Add query string if present
    if (!empty($_SERVER['QUERY_STRING'])) {
      $redirect_url .= '?' . $_SERVER['QUERY_STRING'];
    }

    // Allow developers to modify the redirect URL
    return apply_filters('headless_nextjs_redirect_url', $redirect_url, $nextjs_url, $wp_path);
  }

  /**
   * Get current request path
   * 
   * @return string Current path
   */
  private function get_current_path()
  {
    $request_uri = $_SERVER['REQUEST_URI'];

    // Remove query string
    $path = strtok($request_uri, '?');

    // Remove WordPress subdirectory if WP is installed in a subdirectory
    $wp_path = parse_url(get_site_url(), PHP_URL_PATH);
    if (!empty($wp_path) && $wp_path !== '/') {
      $path = str_replace($wp_path, '', $path);
    }

    // Ensure path starts with /
    if (strpos($path, '/') !== 0) {
      $path = '/' . $path;
    }

    return $path;
  }

  /**
   * Override template to prevent WordPress from rendering
   * 
   * @param string $template Template path
   * @return string Modified template path
   */
  public function override_template($template)
  {
    // Only override if headless mode is enabled and template redirect hasn't already handled it
    if (!Settings::is_headless_mode_enabled() || !Settings::is_wp_frontend_disabled()) {
      return $template;
    }

    // Don't override if redirect should be skipped
    if ($this->should_skip_redirect()) {
      return $template;
    }

    // Return a blank template to prevent any WordPress theme output
    // This is a fallback in case the redirect doesn't work
    return $this->get_blank_template();
  }

  /**
   * Get blank template path
   * 
   * @return string Template path
   */
  private function get_blank_template()
  {
    // Create a temporary blank template
    $blank_template = HEADLESS_NEXTJS_PATH . 'templates/blank.php';

    // Create templates directory if it doesn't exist
    $templates_dir = HEADLESS_NEXTJS_PATH . 'templates/';
    if (!file_exists($templates_dir)) {
      wp_mkdir_p($templates_dir);
    }

    // Create blank template if it doesn't exist
    if (!file_exists($blank_template)) {
      $content = '<?php' . PHP_EOL;
      $content .= '// Blank template for headless mode' . PHP_EOL;
      $content .= '// If you see this, the redirect failed' . PHP_EOL;
      $content .= 'header("X-Headless-Mode: Enabled");' . PHP_EOL;
      $content .= 'status_header(404);' . PHP_EOL;
      $content .= 'echo "This site is running in headless mode.";' . PHP_EOL;
      $content .= 'exit;';

      file_put_contents($blank_template, $content);
    }

    return $blank_template;
  }

  /**
   * Add headless mode headers
   */
  public static function add_headless_headers()
  {
    if (Settings::is_headless_mode_enabled()) {
      header('X-Headless-Mode: Enabled');
      header('X-Powered-By: WordPress Headless + Next.js');

      // Add CORS headers for REST API
      $nextjs_url = Settings::get_nextjs_url();
      if (!empty($nextjs_url)) {
        header('Access-Control-Allow-Origin: ' . $nextjs_url);
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Access-Control-Allow-Credentials: true');
      }
    }
  }

  /**
   * Disable WordPress theme loading
   */
  public static function disable_theme()
  {
    if (Settings::is_headless_mode_enabled() && Settings::is_wp_frontend_disabled()) {
      // Remove theme support
      remove_theme_support('menus');
      remove_theme_support('widgets');

      // Dequeue theme styles and scripts
      add_action('wp_enqueue_scripts', function () {
        global $wp_styles, $wp_scripts;

        if (isset($wp_styles->queue)) {
          foreach ($wp_styles->queue as $handle) {
            wp_dequeue_style($handle);
          }
        }

        if (isset($wp_scripts->queue)) {
          foreach ($wp_scripts->queue as $handle) {
            // Keep jQuery for admin bar if user is logged in
            if (is_user_logged_in() && $handle === 'jquery') {
              continue;
            }
            wp_dequeue_script($handle);
          }
        }
      }, 999);
    }
  }

  /**
   * Check if current request is for Next.js preview
   * 
   * @return bool True if preview request
   */
  public static function is_preview_request()
  {
    return isset($_GET['preview']) && $_GET['preview'] === 'true';
  }

  /**
   * Handle preview requests
   */
  public static function handle_preview()
  {
    if (self::is_preview_request()) {
      // Don't redirect preview requests
      add_filter('headless_nextjs_skip_redirect', '__return_true');

      // Add preview headers
      header('X-Preview-Mode: Enabled');

      // Allow preview content to be displayed
      add_filter('the_preview', '__return_true');
    }
  }
}

// Initialize redirect handlers
add_action('init', ['\HeadlessNextJS\Redirect', 'handle_preview']);
add_action('send_headers', ['\HeadlessNextJS\Redirect', 'add_headless_headers']);
add_action('after_setup_theme', ['\HeadlessNextJS\Redirect', 'disable_theme']);
