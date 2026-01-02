<?php

/**
 * Admin Interface Handler
 * 
 * Manages admin menu, settings page, and admin UI
 */

namespace HeadlessNextJS;

// Prevent direct access
if (!defined('ABSPATH')) {
  exit;
}

class Admin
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
    add_action('admin_menu', [$this, 'add_admin_menu']);
    add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
    add_action('admin_notices', [$this, 'display_admin_notices']);
  }

  /**
   * Add admin menu
   */
  public function add_admin_menu()
  {
    add_management_page(
      __('Headless Migration', 'headless-nextjs-migrator'),
      __('Headless Migration', 'headless-nextjs-migrator'),
      'manage_options',
      'headless-nextjs-settings',
      [$this, 'render_settings_page']
    );
  }

  /**
   * Enqueue admin assets
   */
  public function enqueue_admin_assets($hook)
  {
    // Only load on our settings page
    if ($hook !== 'tools_page_headless-nextjs-settings') {
      return;
    }

    // Enqueue WordPress default styles
    wp_enqueue_style('wp-color-picker');

    // Custom admin styles
    wp_add_inline_style('wp-admin', $this->get_inline_styles());

    // Enqueue scripts
    wp_enqueue_script('jquery');
  }

  /**
   * Get inline CSS styles
   */
  private function get_inline_styles()
  {
    return '
            .headless-nextjs-admin-wrapper {
                max-width: 1200px;
                margin: 20px 0;
            }
            .headless-nextjs-header {
                background: #fff;
                border-left: 4px solid #2271b1;
                padding: 20px;
                margin-bottom: 20px;
                box-shadow: 0 1px 1px rgba(0,0,0,.04);
            }
            .headless-nextjs-header h1 {
                margin: 0 0 10px 0;
                font-size: 24px;
            }
            .headless-nextjs-header p {
                margin: 0;
                color: #646970;
            }
            .headless-nextjs-section {
                background: #fff;
                padding: 20px;
                margin-bottom: 20px;
                box-shadow: 0 1px 1px rgba(0,0,0,.04);
            }
            .headless-nextjs-section h2 {
                margin-top: 0;
                padding-bottom: 10px;
                border-bottom: 1px solid #dcdcde;
            }
            .headless-nextjs-info-box {
                background: #f0f6fc;
                border-left: 4px solid #2271b1;
                padding: 15px;
                margin: 20px 0;
            }
            .headless-nextjs-info-box h3 {
                margin-top: 0;
            }
            .headless-nextjs-api-endpoints {
                background: #f6f7f7;
                border: 1px solid #dcdcde;
                padding: 15px;
                margin: 15px 0;
                font-family: monospace;
            }
            .headless-nextjs-api-endpoints code {
                display: block;
                padding: 5px 0;
                color: #2271b1;
            }
            .headless-nextjs-warning {
                background: #fcf0f1;
                border-left: 4px solid #d63638;
                padding: 15px;
                margin: 15px 0;
            }
        ';
  }

  /**
   * Display admin notices
   */
  public function display_admin_notices()
  {
    // Check if on our settings page
    $screen = get_current_screen();
    if ($screen->id !== 'tools_page_headless-nextjs-settings') {
      return;
    }

    // Display notice if headless mode is enabled but no Next.js URL is set
    if (Settings::is_headless_mode_enabled() && empty(Settings::get_nextjs_url())) {
?>
      <div class="notice notice-warning">
        <p>
          <strong><?php esc_html_e('Headless Mode Warning:', 'headless-nextjs-migrator'); ?></strong>
          <?php esc_html_e('Headless mode is enabled but no Next.js frontend URL is configured. Please set the frontend URL to avoid broken redirects.', 'headless-nextjs-migrator'); ?>
        </p>
      </div>
    <?php
    }

    // Display success message if settings were saved
    if (isset($_GET['settings-updated']) && $_GET['settings-updated'] === 'true') {
    ?>
      <div class="notice notice-success is-dismissible">
        <p><?php esc_html_e('Settings saved successfully!', 'headless-nextjs-migrator'); ?></p>
      </div>
    <?php
    }
  }

  /**
   * Render settings page
   */
  public function render_settings_page()
  {
    // Check user capabilities
    if (!current_user_can('manage_options')) {
      wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'headless-nextjs-migrator'));
    }

    $rest_url = get_rest_url(null, 'headless-migrator/v1/');
    $is_headless_enabled = Settings::is_headless_mode_enabled();
    $nextjs_url = Settings::get_nextjs_url();
    ?>

    <div class="wrap headless-nextjs-admin-wrapper">

      <!-- Header -->
      <div class="headless-nextjs-header">
        <h1><?php esc_html_e('Headless WordPress → Next.js Migration Assistant', 'headless-nextjs-migrator'); ?></h1>
        <p><?php esc_html_e('Transform your WordPress site into a headless CMS for Next.js applications.', 'headless-nextjs-migrator'); ?></p>
      </div>

      <!-- Status Box -->
      <div class="headless-nextjs-info-box">
        <h3><?php esc_html_e('Current Status', 'headless-nextjs-migrator'); ?></h3>
        <p>
          <strong><?php esc_html_e('Headless Mode:', 'headless-nextjs-migrator'); ?></strong>
          <?php if ($is_headless_enabled): ?>
            <span style="color: #00a32a;">✓ <?php esc_html_e('Enabled', 'headless-nextjs-migrator'); ?></span>
          <?php else: ?>
            <span style="color: #d63638;">✗ <?php esc_html_e('Disabled', 'headless-nextjs-migrator'); ?></span>
          <?php endif; ?>
        </p>
        <?php if (!empty($nextjs_url)): ?>
          <p>
            <strong><?php esc_html_e('Next.js Frontend:', 'headless-nextjs-migrator'); ?></strong>
            <a href="<?php echo esc_url($nextjs_url); ?>" target="_blank"><?php echo esc_html($nextjs_url); ?></a>
          </p>
        <?php endif; ?>
      </div>

      <!-- Settings Form -->
      <div class="headless-nextjs-section">
        <form method="post" action="options.php">
          <?php
          settings_fields('headless_nextjs_settings_group');
          do_settings_sections('headless-nextjs-settings');
          submit_button(__('Save Settings', 'headless-nextjs-migrator'));
          ?>
        </form>
      </div>

      <!-- API Endpoints Information -->
      <div class="headless-nextjs-section">
        <h2><?php esc_html_e('Available REST API Endpoints', 'headless-nextjs-migrator'); ?></h2>
        <p><?php esc_html_e('Use these endpoints in your Next.js application to fetch content:', 'headless-nextjs-migrator'); ?></p>

        <div class="headless-nextjs-api-endpoints">
          <code><strong>GET</strong> <?php echo esc_html($rest_url); ?>pages</code>
          <code><strong>GET</strong> <?php echo esc_html($rest_url); ?>posts</code>
          <code><strong>GET</strong> <?php echo esc_html($rest_url); ?>menus</code>
          <code><strong>GET</strong> <?php echo esc_html($rest_url); ?>media</code>
          <code><strong>GET</strong> <?php echo esc_html($rest_url); ?>site-settings</code>
          <code><strong>GET</strong> <?php echo esc_html($rest_url); ?>export</code>
        </div>

        <p>
          <a href="<?php echo esc_url($rest_url); ?>" target="_blank" class="button button-secondary">
            <?php esc_html_e('View API Documentation', 'headless-nextjs-migrator'); ?>
          </a>
        </p>
      </div>

      <!-- Next.js Integration Guide -->
      <div class="headless-nextjs-section">
        <h2><?php esc_html_e('Next.js Integration Guide', 'headless-nextjs-migrator'); ?></h2>

        <h3><?php esc_html_e('Step 1: Fetch Content in Next.js', 'headless-nextjs-migrator'); ?></h3>
        <pre style="background: #f6f7f7; padding: 15px; overflow-x: auto;">
<code>// lib/wordpress.js
const WP_API_URL = '<?php echo esc_js($rest_url); ?>';

export async function getAllPosts() {
  const res = await fetch(`${WP_API_URL}posts`);
  return res.json();
}

export async function getAllPages() {
  const res = await fetch(`${WP_API_URL}pages`);
  return res.json();
}</code></pre>

        <h3><?php esc_html_e('Step 2: Use in Next.js Pages', 'headless-nextjs-migrator'); ?></h3>
        <pre style="background: #f6f7f7; padding: 15px; overflow-x: auto;">
<code>// app/blog/page.js
import { getAllPosts } from '@/lib/wordpress';

export default async function BlogPage() {
  const posts = await getAllPosts();
  
  return (
    &lt;div&gt;
      {posts.map(post => (
        &lt;article key={post.id}&gt;
          &lt;h2&gt;{post.title}&lt;/h2&gt;
          &lt;div dangerouslySetInnerHTML={{ __html: post.content }} /&gt;
        &lt;/article&gt;
      ))}
    &lt;/div&gt;
  );
}</code></pre>

        <h3><?php esc_html_e('Step 3: Render Gutenberg Blocks', 'headless-nextjs-migrator'); ?></h3>
        <pre style="background: #f6f7f7; padding: 15px; overflow-x: auto;">
<code>// components/BlockRenderer.js
export function BlockRenderer({ blocks }) {
  return blocks.map((block, index) => {
    switch (block.blockName) {
      case 'core/paragraph':
        return &lt;p key={index}&gt;{block.attrs.content}&lt;/p&gt;;
      case 'core/heading':
        return &lt;h2 key={index}&gt;{block.attrs.content}&lt;/h2&gt;;
      // Add more block types as needed
      default:
        return null;
    }
  });
}</code></pre>
      </div>

      <!-- Warning Box -->
      <?php if (Settings::is_wp_frontend_disabled()): ?>
        <div class="headless-nextjs-warning">
          <p>
            <strong><?php esc_html_e('⚠ Warning:', 'headless-nextjs-migrator'); ?></strong>
            <?php esc_html_e('WordPress frontend is disabled. All frontend requests will redirect to your Next.js application. Make sure your Next.js site is live before enabling this option.', 'headless-nextjs-migrator'); ?>
          </p>
        </div>
      <?php endif; ?>

      <!-- Footer -->
      <div class="headless-nextjs-info-box">
        <h3><?php esc_html_e('Documentation & Support', 'headless-nextjs-migrator'); ?></h3>
        <p><?php esc_html_e('For detailed documentation and examples, visit:', 'headless-nextjs-migrator'); ?></p>
        <ul>
          <li><a href="https://nextjs.org/docs" target="_blank"><?php esc_html_e('Next.js Documentation', 'headless-nextjs-migrator'); ?></a></li>
          <li><a href="https://developer.wordpress.org/rest-api/" target="_blank"><?php esc_html_e('WordPress REST API Handbook', 'headless-nextjs-migrator'); ?></a></li>
        </ul>
      </div>

    </div>

<?php
  }
}
