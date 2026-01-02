<?php

/**
 * Gutenberg Blocks Parser
 * 
 * Parses Gutenberg blocks and returns structured JSON data
 */

namespace HeadlessNextJS;

// Prevent direct access
if (!defined('ABSPATH')) {
  exit;
}

class Blocks
{

  /**
   * Parse blocks from content
   * 
   * @param string $content Post content with blocks
   * @return array Structured block data
   */
  public static function parse_blocks($content)
  {
    // Parse blocks using WordPress core function
    $blocks = parse_blocks($content);

    // Format blocks for Next.js consumption
    return self::format_blocks($blocks);
  }

  /**
   * Format blocks recursively
   * 
   * @param array $blocks Raw block data
   * @return array Formatted block data
   */
  private static function format_blocks($blocks)
  {
    $formatted = [];

    foreach ($blocks as $block) {
      // Skip empty blocks
      if (empty($block['blockName'])) {
        continue;
      }

      $formatted_block = [
        'blockName' => $block['blockName'],
        'attrs' => $block['attrs'] ?? [],
        'innerContent' => [],
      ];

      // Process block-specific data
      $formatted_block = self::process_block_type($formatted_block, $block);

      // Process inner blocks recursively
      if (!empty($block['innerBlocks'])) {
        $formatted_block['innerBlocks'] = self::format_blocks($block['innerBlocks']);
      }

      // Add inner HTML content
      if (!empty($block['innerHTML'])) {
        $formatted_block['innerHTML'] = trim($block['innerHTML']);
      }

      $formatted[] = $formatted_block;
    }

    return $formatted;
  }

  /**
   * Process specific block types
   * 
   * @param array $formatted_block Formatted block data
   * @param array $raw_block Raw block data
   * @return array Enhanced block data
   */
  private static function process_block_type($formatted_block, $raw_block)
  {
    $block_name = $raw_block['blockName'];
    $attrs = $raw_block['attrs'] ?? [];

    switch ($block_name) {
      case 'core/paragraph':
        $formatted_block['content'] = self::extract_text_content($raw_block['innerHTML'] ?? '');
        $formatted_block['align'] = $attrs['align'] ?? null;
        $formatted_block['dropCap'] = $attrs['dropCap'] ?? false;
        break;

      case 'core/heading':
        $formatted_block['content'] = self::extract_text_content($raw_block['innerHTML'] ?? '');
        $formatted_block['level'] = $attrs['level'] ?? 2;
        $formatted_block['align'] = $attrs['align'] ?? null;
        break;

      case 'core/image':
        $formatted_block['id'] = $attrs['id'] ?? null;
        $formatted_block['url'] = $attrs['url'] ?? '';
        $formatted_block['alt'] = $attrs['alt'] ?? '';
        $formatted_block['caption'] = $attrs['caption'] ?? '';
        $formatted_block['width'] = $attrs['width'] ?? null;
        $formatted_block['height'] = $attrs['height'] ?? null;
        $formatted_block['sizeSlug'] = $attrs['sizeSlug'] ?? 'full';

        // Get additional image data if ID is available
        if (!empty($attrs['id'])) {
          $formatted_block['imageData'] = self::get_image_data($attrs['id']);
        }
        break;

      case 'core/gallery':
        $formatted_block['images'] = [];
        if (!empty($attrs['ids'])) {
          foreach ($attrs['ids'] as $image_id) {
            $formatted_block['images'][] = self::get_image_data($image_id);
          }
        }
        $formatted_block['columns'] = $attrs['columns'] ?? 3;
        $formatted_block['imageCrop'] = $attrs['imageCrop'] ?? true;
        break;

      case 'core/list':
        $formatted_block['ordered'] = $attrs['ordered'] ?? false;
        $formatted_block['values'] = self::extract_list_items($raw_block['innerHTML'] ?? '');
        break;

      case 'core/quote':
      case 'core/pullquote':
        $formatted_block['value'] = self::extract_text_content($raw_block['innerHTML'] ?? '');
        $formatted_block['citation'] = $attrs['citation'] ?? '';
        break;

      case 'core/code':
        $formatted_block['content'] = self::extract_code_content($raw_block['innerHTML'] ?? '');
        break;

      case 'core/preformatted':
        $formatted_block['content'] = self::extract_text_content($raw_block['innerHTML'] ?? '');
        break;

      case 'core/table':
        $formatted_block['hasFixedLayout'] = $attrs['hasFixedLayout'] ?? false;
        $formatted_block['head'] = $attrs['head'] ?? [];
        $formatted_block['body'] = $attrs['body'] ?? [];
        $formatted_block['foot'] = $attrs['foot'] ?? [];
        break;

      case 'core/button':
      case 'core/buttons':
        $formatted_block['text'] = self::extract_text_content($raw_block['innerHTML'] ?? '');
        $formatted_block['url'] = $attrs['url'] ?? '';
        $formatted_block['linkTarget'] = $attrs['linkTarget'] ?? '_self';
        $formatted_block['rel'] = $attrs['rel'] ?? '';
        break;

      case 'core/columns':
        $formatted_block['columnCount'] = count($raw_block['innerBlocks'] ?? []);
        break;

      case 'core/column':
        $formatted_block['width'] = $attrs['width'] ?? null;
        break;

      case 'core/group':
      case 'core/cover':
        $formatted_block['align'] = $attrs['align'] ?? null;
        if ($block_name === 'core/cover') {
          $formatted_block['url'] = $attrs['url'] ?? '';
          $formatted_block['id'] = $attrs['id'] ?? null;
          $formatted_block['dimRatio'] = $attrs['dimRatio'] ?? 50;
          $formatted_block['overlayColor'] = $attrs['overlayColor'] ?? null;
        }
        break;

      case 'core/separator':
        $formatted_block['style'] = $attrs['style'] ?? 'default';
        break;

      case 'core/spacer':
        $formatted_block['height'] = $attrs['height'] ?? 100;
        break;

      case 'core/embed':
        $formatted_block['url'] = $attrs['url'] ?? '';
        $formatted_block['type'] = $attrs['type'] ?? '';
        $formatted_block['providerNameSlug'] = $attrs['providerNameSlug'] ?? '';
        $formatted_block['caption'] = $attrs['caption'] ?? '';
        break;

      case 'core/html':
        $formatted_block['content'] = $raw_block['innerHTML'] ?? '';
        break;

      case 'core/shortcode':
        $formatted_block['text'] = self::extract_text_content($raw_block['innerHTML'] ?? '');
        break;

      case 'core/video':
      case 'core/audio':
      case 'core/file':
        $formatted_block['id'] = $attrs['id'] ?? null;
        $formatted_block['src'] = $attrs['src'] ?? '';
        $formatted_block['caption'] = $attrs['caption'] ?? '';
        break;
    }

    return $formatted_block;
  }

  /**
   * Extract text content from HTML
   * 
   * @param string $html HTML string
   * @return string Plain text content
   */
  private static function extract_text_content($html)
  {
    // Remove script and style tags
    $html = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $html);
    $html = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $html);

    // Strip HTML tags but preserve line breaks
    $text = strip_tags($html);

    // Decode HTML entities
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    // Clean up whitespace
    $text = trim($text);

    return $text;
  }

  /**
   * Extract code content from HTML
   * 
   * @param string $html HTML string
   * @return string Code content
   */
  private static function extract_code_content($html)
  {
    // Extract content from <code> tags
    preg_match('/<code[^>]*>(.*?)<\/code>/is', $html, $matches);

    if (!empty($matches[1])) {
      return html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    return self::extract_text_content($html);
  }

  /**
   * Extract list items from HTML
   * 
   * @param string $html HTML string
   * @return array List items
   */
  private static function extract_list_items($html)
  {
    preg_match_all('/<li[^>]*>(.*?)<\/li>/is', $html, $matches);

    if (empty($matches[1])) {
      return [];
    }

    return array_map(function ($item) {
      return trim(strip_tags($item));
    }, $matches[1]);
  }

  /**
   * Get image data
   * 
   * @param int $image_id Image attachment ID
   * @return array Image data
   */
  private static function get_image_data($image_id)
  {
    $image_data = [
      'id' => $image_id,
      'url' => wp_get_attachment_url($image_id),
      'alt' => get_post_meta($image_id, '_wp_attachment_image_alt', true),
      'title' => get_the_title($image_id),
      'caption' => wp_get_attachment_caption($image_id),
      'sizes' => [],
    ];

    // Get different image sizes
    $sizes = ['thumbnail', 'medium', 'large', 'full'];
    foreach ($sizes as $size) {
      $image = wp_get_attachment_image_src($image_id, $size);
      if ($image) {
        $image_data['sizes'][$size] = [
          'url' => $image[0],
          'width' => $image[1],
          'height' => $image[2],
        ];
      }
    }

    // Get image metadata
    $metadata = wp_get_attachment_metadata($image_id);
    if ($metadata) {
      $image_data['metadata'] = [
        'width' => $metadata['width'] ?? null,
        'height' => $metadata['height'] ?? null,
        'file' => $metadata['file'] ?? null,
        'mime_type' => get_post_mime_type($image_id),
      ];
    }

    return $image_data;
  }

  /**
   * Convert blocks to HTML
   * 
   * @param array $blocks Formatted block data
   * @return string HTML output
   */
  public static function blocks_to_html($blocks)
  {
    $html = '';

    foreach ($blocks as $block) {
      if (!empty($block['innerHTML'])) {
        $html .= $block['innerHTML'];
      }

      // Process inner blocks recursively
      if (!empty($block['innerBlocks'])) {
        $html .= self::blocks_to_html($block['innerBlocks']);
      }
    }

    return $html;
  }

  /**
   * Get block statistics
   * 
   * @param string $content Post content
   * @return array Block statistics
   */
  public static function get_block_stats($content)
  {
    $blocks = parse_blocks($content);
    $stats = [
      'total_blocks' => 0,
      'block_types' => [],
    ];

    self::count_blocks($blocks, $stats);

    return $stats;
  }

  /**
   * Count blocks recursively
   * 
   * @param array $blocks Block data
   * @param array &$stats Statistics array
   */
  private static function count_blocks($blocks, &$stats)
  {
    foreach ($blocks as $block) {
      if (!empty($block['blockName'])) {
        $stats['total_blocks']++;

        if (!isset($stats['block_types'][$block['blockName']])) {
          $stats['block_types'][$block['blockName']] = 0;
        }
        $stats['block_types'][$block['blockName']]++;
      }

      if (!empty($block['innerBlocks'])) {
        self::count_blocks($block['innerBlocks'], $stats);
      }
    }
  }
}
