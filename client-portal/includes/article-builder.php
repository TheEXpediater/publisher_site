<?php

if (!defined('ABSPATH')) {
    exit;
}

function cp_article_block_error($message)
{
    return new WP_Error('cp_invalid_article_blocks', $message);
}

function cp_article_block_value($block, $key, $default = '')
{
    return isset($block[$key]) && is_scalar($block[$key]) ? (string) $block[$key] : $default;
}

function cp_article_block_boolean_value($block, $key, $default = false)
{
    if (!is_array($block) || !array_key_exists($key, $block)) {
        return (bool) $default;
    }

    $value = $block[$key];
    if (is_bool($value)) {
        return $value;
    }

    if (is_int($value) || is_float($value)) {
        return 1 === (int) $value;
    }

    if (is_string($value)) {
        return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
    }

    return false;
}

/**
 * Font stacks the document editor may store. The editor toolbar, the inline
 * style sanitizer and the frontend CSS all share this allowlist so no
 * arbitrary CSS value can reach the database or the published page.
 */
function cp_article_editor_font_families()
{
    return [
        'Georgia, serif',
        'Times New Roman, Times, serif',
        'Arial, Helvetica, sans-serif',
        'Helvetica, Arial, sans-serif',
        'Verdana, Geneva, sans-serif',
        'Tahoma, Geneva, sans-serif',
        'Trebuchet MS, Helvetica, sans-serif',
        'Courier New, Courier, monospace',
    ];
}

function cp_article_editor_font_sizes()
{
    return [13, 15, 17, 20, 24, 28];
}

/**
 * Text colours offered by the document editor toolbar. Stored colours are
 * also accepted when they match this palette, so no arbitrary value can be
 * injected through the style attribute.
 */
function cp_article_editor_text_colors()
{
    return [
        '#101828' => 'Dark',
        '#475467' => 'Gray',
        '#b42318' => 'Red',
        '#b54708' => 'Orange',
        '#ca8504' => 'Gold',
        '#067647' => 'Green',
        '#175cd3' => 'Blue',
        '#5925dc' => 'Purple',
    ];
}

/**
 * Highlight colours offered by the document editor toolbar. This list is the
 * only source of truth for a stored background-color declaration.
 */
function cp_article_editor_highlight_colors()
{
    return [
        '#fff3a3' => 'Yellow',
        '#d1f7c4' => 'Green',
        '#cce6ff' => 'Blue',
        '#ffd6e7' => 'Pink',
        '#ffd8a8' => 'Orange',
        '#e9d7ff' => 'Purple',
        '#e4e7ec' => 'Gray',
    ];
}

function cp_article_editor_text_alignments()
{
    return ['left', 'center', 'right', 'justify'];
}

function cp_article_editor_normalize_font_family($value)
{
    $normalized = str_replace(['"', "'", '&quot;', '&#039;'], '', (string) $value);
    $normalized = preg_replace('/\s+/', ' ', $normalized);
    $normalized = preg_replace('/\s*,\s*/', ', ', (string) $normalized);

    return trim((string) $normalized);
}

/**
 * Keeps only the inline CSS declarations the editor is allowed to store:
 * an allowlisted font stack, a preset font size, text alignment, and a plain
 * colour or weight that older articles may already contain.
 */
function cp_sanitize_inline_style($style)
{
    $style = html_entity_decode((string) $style, ENT_QUOTES, 'UTF-8');
    $declarations = [];

    foreach (explode(';', $style) as $declaration) {
        if (false === strpos($declaration, ':')) {
            continue;
        }

        list($property, $value) = array_map('trim', explode(':', $declaration, 2));
        $property = strtolower($property);
        $value = trim($value);

        if ('' === $property || '' === $value) {
            continue;
        }

        if ('font-family' === $property) {
            $normalized = cp_article_editor_normalize_font_family($value);
            foreach (cp_article_editor_font_families() as $allowed_font) {
                if (0 === strcasecmp($normalized, cp_article_editor_normalize_font_family($allowed_font))) {
                    $declarations[] = 'font-family: ' . $allowed_font;
                    break;
                }
            }
            continue;
        }

        if ('font-size' === $property) {
            if (preg_match('/^(\d{1,2})(?:\.\d{1,2})?(px|em|rem|%)$/i', $value, $matches)) {
                $size = (int) $matches[1];
                if ($size >= 8 && $size <= 72) {
                    $declarations[] = 'font-size: ' . $size . strtolower($matches[2]);
                }
            }
            continue;
        }

        if ('text-align' === $property) {
            $value = strtolower($value);
            if (in_array($value, cp_article_editor_text_alignments(), true)) {
                $declarations[] = 'text-align: ' . $value;
            }
            continue;
        }

        if ('color' === $property) {
            if (in_array(strtolower($value), array_map('strtolower', array_keys(cp_article_editor_text_colors())), true)) {
                $declarations[] = 'color: ' . strtolower($value);
            } elseif (preg_match('/^#[0-9a-f]{3,8}$/i', $value) || preg_match('/^rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}(\s*,\s*(0|1|0?\.\d{1,3}))?\s*\)$/', $value)) {
                // Older articles may already store a safe colour value.
                $declarations[] = 'color: ' . $value;
            }
            continue;
        }

        if ('background-color' === $property) {
            if (in_array(strtolower($value), array_map('strtolower', array_keys(cp_article_editor_highlight_colors())), true)) {
                $declarations[] = 'background-color: ' . strtolower($value);
            }
            continue;
        }

        if ('font-weight' === $property) {
            $value = strtolower($value);
            if (in_array($value, ['normal', 'bold'], true) || preg_match('/^[1-9]00$/', $value)) {
                $declarations[] = 'font-weight: ' . $value;
            }
            continue;
        }
    }

    return implode('; ', array_values(array_unique($declarations)));
}

function cp_filter_inline_style_attributes($html)
{
    return (string) preg_replace_callback(
        '/\sstyle=(["\'])(.*?)\1/is',
        static function ($matches) {
            $style = cp_sanitize_inline_style($matches[2]);

            return '' === $style ? '' : ' style="' . esc_attr($style) . '"';
        },
        (string) $html
    );
}

function cp_rich_heading_allowed_html()
{
    return [
        'br' => [],
        'strong' => ['style' => true],
        'b' => ['style' => true],
        'em' => ['style' => true],
        'i' => ['style' => true],
        'u' => ['style' => true],
        'a' => [
            'href' => true,
            'title' => true,
            'target' => true,
            'rel' => true,
            'style' => true,
        ],
        'span' => ['class' => true, 'style' => true],
    ];
}

function cp_rich_summary_allowed_html()
{
    return [
        'p' => ['style' => true],
        'br' => [],
        'strong' => ['style' => true],
        'b' => ['style' => true],
        'em' => ['style' => true],
        'i' => ['style' => true],
        'u' => ['style' => true],
        'a' => [
            'href' => true,
            'title' => true,
            'target' => true,
            'rel' => true,
            'style' => true,
        ],
        'span' => ['class' => true, 'style' => true],
    ];
}

function cp_sanitize_rich_heading_html($content)
{
    $content = is_scalar($content) ? (string) $content : '';
    $content = wp_kses($content, cp_rich_heading_allowed_html());
    $content = cp_filter_inline_style_attributes($content);

    if (function_exists('wp_targeted_link_rel')) {
        $content = wp_targeted_link_rel($content);
    }

    return trim(force_balance_tags($content));
}

function cp_sanitize_rich_summary_html($content)
{
    $content = is_scalar($content) ? (string) $content : '';
    $content = wp_kses($content, cp_rich_summary_allowed_html());
    $content = cp_filter_inline_style_attributes($content);

    if (function_exists('wp_targeted_link_rel')) {
        $content = wp_targeted_link_rel($content);
    }

    return trim(force_balance_tags($content));
}

function cp_rich_text_plain_value($content)
{
    $plain = html_entity_decode(wp_strip_all_tags((string) $content), ENT_QUOTES, 'UTF-8');
    $plain = preg_replace('/\x{00A0}/u', ' ', (string) $plain);
    $plain = preg_replace('/\s+/u', ' ', (string) $plain);
    return trim((string) $plain);
}

function cp_rich_heading_has_content($content)
{
    return '' !== cp_rich_text_plain_value($content);
}

function cp_article_rich_title_meta_key()
{
    return '_cp_article_title_rich';
}

function cp_article_rich_excerpt_meta_key()
{
    return '_cp_article_excerpt_rich';
}

function cp_get_article_rich_title($post = null)
{
    if (!$post instanceof WP_Post) {
        $post = $post ? get_post($post) : null;
    }
    if (!$post instanceof WP_Post) {
        return '';
    }

    return cp_sanitize_rich_heading_html((string) get_post_meta($post->ID, cp_article_rich_title_meta_key(), true));
}

function cp_get_article_rich_excerpt($post = null)
{
    if (!$post instanceof WP_Post) {
        $post = $post ? get_post($post) : null;
    }
    if (!$post instanceof WP_Post) {
        return '';
    }

    return cp_sanitize_rich_summary_html((string) get_post_meta($post->ID, cp_article_rich_excerpt_meta_key(), true));
}

function cp_rich_paragraph_allowed_html()
{
    return [
        'p' => ['class' => true, 'style' => true],
        'br' => [],
        'strong' => ['style' => true],
        'b' => ['style' => true],
        'em' => ['style' => true],
        'i' => ['style' => true],
        'u' => ['style' => true],
        'a' => [
            'href' => true,
            'title' => true,
            'target' => true,
            'rel' => true,
            'style' => true,
        ],
        'ul' => ['class' => true, 'style' => true],
        'ol' => ['class' => true, 'style' => true],
        'li' => ['style' => true],
        'blockquote' => ['class' => true, 'style' => true],
        // A horizontal rule is content on its own; the Create Article editor
        // stores dividers inside paragraph blocks.
        'hr' => ['class' => true, 'style' => true],
        'span' => ['class' => true, 'style' => true],
        'table' => ['class' => true, 'style' => true],
        'caption' => ['style' => true],
        'thead' => [],
        'tbody' => [],
        'tfoot' => [],
        'tr' => ['style' => true],
        'th' => [
            'colspan' => true,
            'rowspan' => true,
            'scope' => true,
            'style' => true,
        ],
        'td' => [
            'colspan' => true,
            'rowspan' => true,
            'style' => true,
        ],
    ];
}

function cp_rich_paragraph_allowed_classes()
{
    return [
        'cp-lead-paragraph',
        'cp-subheading',
        'cp-small-note',
        'cp-align-left',
        'cp-align-center',
        'cp-align-right',
        'cp-inline-table',
    ];
}

function cp_filter_rich_paragraph_classes($html)
{
    $allowed_classes = cp_rich_paragraph_allowed_classes();

    return (string) preg_replace_callback(
        '/\sclass=(["\'])(.*?)\1/i',
        static function ($matches) use ($allowed_classes) {
            $classes = preg_split('/\s+/', trim((string) $matches[2]));
            $classes = array_values(array_unique(array_filter(array_map('sanitize_html_class', (array) $classes))));
            $classes = array_values(array_intersect($classes, $allowed_classes));

            return empty($classes) ? '' : ' class="' . esc_attr(implode(' ', $classes)) . '"';
        },
        (string) $html
    );
}

function cp_sanitize_rich_paragraph_html($content)
{
    $content = is_scalar($content) ? (string) $content : '';
    $content = wp_kses($content, cp_rich_paragraph_allowed_html());
    $content = cp_filter_rich_paragraph_classes($content);
    $content = cp_filter_inline_style_attributes($content);
    $content = wp_kses($content, cp_rich_paragraph_allowed_html());

    if (function_exists('wp_targeted_link_rel')) {
        $content = wp_targeted_link_rel($content);
    }

    return trim(force_balance_tags($content));
}

function cp_rich_paragraph_has_content($content)
{
    $content = (string) $content;

    // A divider renders without text, so it still counts as paragraph content.
    if (preg_match('/<hr\b/i', $content)) {
        return true;
    }

    $plain_content = html_entity_decode(wp_strip_all_tags($content), ENT_QUOTES, 'UTF-8');
    $plain_content = preg_replace('/\x{00A0}/u', ' ', (string) $plain_content);

    return '' !== trim((string) $plain_content);
}

function cp_sanitize_table_block($block, $index, $require_content = true)
{
    $caption = sanitize_text_field(cp_article_block_value($block, 'caption'));
    $has_header = cp_article_block_boolean_value($block, 'has_header', false);
    $rows = isset($block['rows']) ? $block['rows'] : null;

    if (!is_array($rows)) {
        return cp_article_block_error(sprintf(__('Table block %d has invalid row data.', 'client-portal'), $index + 1));
    }

    $row_count = count($rows);
    if ($row_count < 1 || $row_count > 20) {
        return cp_article_block_error(sprintf(__('Table block %d must contain between 1 and 20 rows.', 'client-portal'), $index + 1));
    }

    $sanitized_rows = [];
    $column_count = 0;
    $has_cell_content = false;

    foreach ($rows as $row) {
        if (!is_array($row)) {
            return cp_article_block_error(sprintf(__('Table block %d contains a malformed row.', 'client-portal'), $index + 1));
        }

        $current_columns = count($row);
        if ($current_columns < 1 || $current_columns > 10) {
            return cp_article_block_error(sprintf(__('Table block %d must contain between 1 and 10 columns.', 'client-portal'), $index + 1));
        }

        if (0 === $column_count) {
            $column_count = $current_columns;
        } elseif ($current_columns !== $column_count) {
            return cp_article_block_error(sprintf(__('Every row in table block %d must have the same number of columns.', 'client-portal'), $index + 1));
        }

        $sanitized_row = [];
        foreach ($row as $cell) {
            if (!is_scalar($cell)) {
                return cp_article_block_error(sprintf(__('Table block %d contains an invalid cell.', 'client-portal'), $index + 1));
            }

            $clean_cell = sanitize_text_field((string) $cell);
            if ('' !== $clean_cell) {
                $has_cell_content = true;
            }
            $sanitized_row[] = $clean_cell;
        }
        $sanitized_rows[] = $sanitized_row;
    }

    if ($require_content && !$has_cell_content && '' === $caption) {
        return cp_article_block_error(sprintf(__('Table block %d is empty.', 'client-portal'), $index + 1));
    }

    return [
        'type' => 'table',
        'caption' => $caption,
        'has_header' => $has_header,
        'rows' => $sanitized_rows,
    ];
}

function cp_sanitize_article_blocks($blocks, $require_content = true)
{
    if (!is_array($blocks)) {
        return cp_article_block_error(__('Article blocks must be submitted as a list.', 'client-portal'));
    }

    if (count($blocks) > 100) {
        return cp_article_block_error(__('An article cannot contain more than 100 blocks.', 'client-portal'));
    }

    $sanitized = [];
    // Empty paragraph blocks are valid spacing, so an article is only
    // rejected when none of its blocks carry real content.
    $has_body_content = false;
    foreach ($blocks as $index => $block) {
        if (!is_array($block)) {
            return cp_article_block_error(__('One of the submitted blocks is invalid.', 'client-portal'));
        }

        $type = sanitize_key(cp_article_block_value($block, 'type'));
        if (!in_array($type, ['heading', 'paragraph', 'image', 'video', 'table'], true)) {
            return cp_article_block_error(__('An unsupported article block was submitted.', 'client-portal'));
        }

        if ('heading' === $type) {
            $content = cp_sanitize_rich_heading_html(cp_article_block_value($block, 'content'));
            $level = absint(cp_article_block_value($block, 'level', '2'));
            if ($level < 1 || $level > 6 || ($require_content && !cp_rich_heading_has_content($content))) {
                return cp_article_block_error(sprintf(__('Heading block %d is incomplete.', 'client-portal'), $index + 1));
            }
            $align = sanitize_key(cp_article_block_value($block, 'align'));
            if (!in_array($align, cp_article_editor_text_alignments(), true)) {
                $align = '';
            }
            if (cp_rich_heading_has_content($content)) {
                $has_body_content = true;
            }
            $sanitized[] = ['type' => 'heading', 'level' => $level, 'content' => $content, 'align' => $align];
            continue;
        }

        if ('paragraph' === $type) {
            $content = cp_sanitize_rich_paragraph_html(cp_article_block_value($block, 'content'));
            /*
             * A paragraph may be intentionally empty: pressing Enter twice
             * is how authors add breathing room between sections. Content is
             * still required overall - see the $has_body_content check below.
             */
            if (cp_rich_paragraph_has_content($content)) {
                $has_body_content = true;
            }
            $sanitized[] = ['type' => 'paragraph', 'content' => $content];
            continue;
        }

        if ('image' === $type) {
            $source = 'url' === sanitize_key(cp_article_block_value($block, 'source')) ? 'url' : 'media';
            /*
             * Placement is stored as two allowlisted keys. Anything else -
             * including arbitrary CSS or class names - is dropped, so the
             * public renderer only ever receives one of the known values.
             */
            $align = sanitize_key(cp_article_block_value($block, 'align'));
            if (!in_array($align, ['left', 'center', 'right'], true)) {
                $align = '';
            }
            $layout = sanitize_key(cp_article_block_value($block, 'layout'));
            if (!in_array($layout, ['inline', 'wrap', 'break'], true)) {
                $layout = '';
            }
            $image = [
                'type' => 'image',
                'source' => $source,
                'attachment_id' => absint(cp_article_block_value($block, 'attachment_id')),
                'url' => esc_url_raw(cp_article_block_value($block, 'url')),
                'alt' => sanitize_text_field(cp_article_block_value($block, 'alt')),
                'caption' => sanitize_text_field(cp_article_block_value($block, 'caption')),
                'align' => $align,
                'layout' => $layout,
                // Drag-resized width in pixels; 0 keeps the original rendering.
                'width' => cp_sanitize_image_width(cp_article_block_value($block, 'width')),
            ];

            if ('media' === $source && $require_content && (!$image['attachment_id'] || !wp_attachment_is_image($image['attachment_id']))) {
                return cp_article_block_error(sprintf(__('Image block %d needs a Media Library image.', 'client-portal'), $index + 1));
            }
            if ('url' === $source && $require_content && ('' === $image['url'] || false === wp_http_validate_url($image['url']))) {
                return cp_article_block_error(sprintf(__('Image block %d needs a valid image URL.', 'client-portal'), $index + 1));
            }
            $has_body_content = true;
            $sanitized[] = $image;
            continue;
        }

        if ('table' === $type) {
            $table = cp_sanitize_table_block($block, $index, $require_content);
            if (is_wp_error($table)) {
                return $table;
            }
            $has_body_content = true;
            $sanitized[] = $table;
            continue;
        }

        $url = esc_url_raw(cp_article_block_value($block, 'url'));
        if ($require_content && ('' === $url || false === wp_http_validate_url($url))) {
            return cp_article_block_error(sprintf(__('Video URL block %d needs a valid URL.', 'client-portal'), $index + 1));
        }
        $has_body_content = true;
        $sanitized[] = [
            'type' => 'video',
            'url' => $url,
            'caption' => sanitize_text_field(cp_article_block_value($block, 'caption')),
        ];
    }

    if ($require_content && (empty($sanitized) || !$has_body_content)) {
        return cp_article_block_error(__('Add at least one content block before saving.', 'client-portal'));
    }

    return $sanitized;
}

function cp_decode_article_blocks($json, $require_content = true)
{
    if (!is_string($json) || '' === trim($json)) {
        return $require_content ? cp_article_block_error(__('Add at least one content block before saving.', 'client-portal')) : [];
    }

    $blocks = json_decode($json, true);
    if (JSON_ERROR_NONE !== json_last_error()) {
        return cp_article_block_error(__('The article blocks could not be read. Please try again.', 'client-portal'));
    }

    return cp_sanitize_article_blocks($blocks, $require_content);
}

function cp_get_article_blocks_for_editor($post = null)
{
    if (!$post instanceof WP_Post) {
        return [];
    }

    $blocks = get_post_meta($post->ID, '_cp_article_blocks', true);
    if (is_array($blocks)) {
        $sanitized = cp_sanitize_article_blocks($blocks, false);
        if (!is_wp_error($sanitized) && !empty($sanitized)) {
            return $sanitized;
        }
    }

    if ('' !== trim($post->post_content)) {
        return [[
            'type' => 'paragraph',
            'content' => cp_sanitize_rich_paragraph_html($post->post_content),
        ]];
    }

    return [];
}

/**
 * Converts stored article blocks into the HTML document the shared Tiptap
 * editor loads in Edit Article. This is the reverse of the editor's own
 * serializer, so legacy blocks keep their text, media and structure instead
 * of being dropped when an older article is reopened.
 */
function cp_article_blocks_to_editor_html($blocks)
{
    $html = [];

    foreach ((array) $blocks as $block) {
        if (!is_array($block) || empty($block['type'])) {
            continue;
        }

        $type = sanitize_key($block['type']);

        if ('heading' === $type) {
            $level = min(6, max(1, absint(isset($block['level']) ? $block['level'] : 2)));
            $align = isset($block['align']) ? sanitize_key($block['align']) : '';
            $style = in_array($align, ['center', 'right', 'justify'], true) ? ' style="text-align: ' . esc_attr($align) . '"' : '';
            $html[] = sprintf(
                '<h%1$d%2$s>%3$s</h%1$d>',
                $level,
                $style,
                cp_sanitize_rich_heading_html(isset($block['content']) ? $block['content'] : '')
            );
            continue;
        }

        if ('paragraph' === $type) {
            $content = cp_sanitize_rich_paragraph_html(isset($block['content']) ? $block['content'] : '');
            if ('' === $content) {
                $html[] = '<p></p>';
            } elseif (preg_match('/<(?:p|ul|ol|blockquote|table|hr|figure|div|pre|h[1-6])\b/i', $content)) {
                $html[] = $content;
            } else {
                $html[] = '<p>' . $content . '</p>';
            }
            continue;
        }

        if ('image' === $type) {
            $source = isset($block['source']) && 'url' === $block['source'] ? 'url' : 'media';
            $attachment_id = isset($block['attachment_id']) ? absint($block['attachment_id']) : 0;
            $url = isset($block['url']) ? (string) $block['url'] : '';
            if ('media' === $source && $attachment_id) {
                $url = (string) wp_get_attachment_image_url($attachment_id, 'large');
            }
            $align = isset($block['align']) ? sanitize_key($block['align']) : '';
            if (!in_array($align, ['left', 'center', 'right'], true)) {
                $align = '';
            }
            $layout = isset($block['layout']) ? sanitize_key($block['layout']) : '';
            if (!in_array($layout, ['inline', 'wrap', 'break'], true)) {
                $layout = '';
            }
            /*
             * A saved drag width is handed back to the editor as data-width
             * plus an inline pixel width, so reopening a draft restores the
             * size the author chose. The style is built from a clamped integer
             * only - never from submitted CSS.
             */
            $width = cp_sanitize_image_width(isset($block['width']) ? $block['width'] : 0);
            $html[] = sprintf(
                '<div data-cp-block="image" data-source="%1$s" data-attachment-id="%2$d" data-url="%3$s" data-alt="%4$s" data-caption="%5$s" data-align="%6$s" data-layout="%7$s" data-width="%8$d"%9$s><img src="%3$s" alt="%4$s" loading="lazy"%10$s></div>',
                esc_attr($source),
                $attachment_id,
                esc_url($url),
                esc_attr(isset($block['alt']) ? $block['alt'] : ''),
                esc_attr(isset($block['caption']) ? $block['caption'] : ''),
                esc_attr($align),
                esc_attr($layout),
                $width,
                $width > 0 ? ' style="' . esc_attr('width:' . $width . 'px;max-width:100%;') . '"' : '',
                $width > 0 ? ' style="' . esc_attr('width:' . $width . 'px;height:auto;max-width:100%;') . '"' : ''
            );
            continue;
        }

        if ('video' === $type) {
            $html[] = sprintf(
                '<div data-cp-block="video" data-url="%1$s" data-caption="%2$s"></div>',
                esc_url(isset($block['url']) ? $block['url'] : ''),
                esc_attr(isset($block['caption']) ? $block['caption'] : '')
            );
            continue;
        }

        if ('table' === $type) {
            $sanitized = cp_sanitize_table_block($block, 0, false);
            if (is_wp_error($sanitized) || empty($sanitized['rows'])) {
                continue;
            }

            $rows = array_values($sanitized['rows']);
            $header_row = !empty($sanitized['has_header']) ? array_shift($rows) : null;

            // The editor's table extension has no caption slot, so keep an
            // existing caption visible in the document instead of dropping it.
            if ('' !== $sanitized['caption']) {
                $html[] = '<p><em>' . esc_html($sanitized['caption']) . '</em></p>';
            }

            $table = '<table><tbody>';
            if (is_array($header_row)) {
                $table .= '<tr>';
                foreach ($header_row as $cell) {
                    $table .= '<th>' . esc_html($cell) . '</th>';
                }
                $table .= '</tr>';
            }
            foreach ($rows as $row) {
                $table .= '<tr>';
                foreach ((array) $row as $cell) {
                    $table .= '<td>' . esc_html($cell) . '</td>';
                }
                $table .= '</tr>';
            }
            $table .= '</tbody></table>';
            $html[] = $table;
        }
    }

    return implode("\n", $html);
}

function cp_get_article_hero_image($post = null)
{
    $hero = [
        'source' => 'none',
        'attachment_id' => 0,
        'url' => '',
        'preview_url' => '',
    ];

    if (!$post instanceof WP_Post) {
        return $hero;
    }

    $attachment_id = get_post_thumbnail_id($post->ID);
    if ($attachment_id && wp_attachment_is_image($attachment_id)) {
        $hero['source'] = 'media';
        $hero['attachment_id'] = $attachment_id;
        $hero['preview_url'] = (string) wp_get_attachment_image_url($attachment_id, 'medium_large');
        return $hero;
    }

    $hero_url = esc_url_raw((string) get_post_meta($post->ID, '_cp_article_hero_image_url', true));
    if ($hero_url && wp_http_validate_url($hero_url)) {
        $hero['source'] = 'url';
        $hero['url'] = $hero_url;
        $hero['preview_url'] = $hero_url;
    }

    return $hero;
}

function cp_sanitize_article_hero_image()
{
    $source = sanitize_key(cp_post_value('hero_image_source', 'none'));
    if (!in_array($source, ['media', 'url', 'none'], true)) {
        $source = 'none';
    }

    $attachment_id = absint(cp_post_value('hero_attachment_id'));
    $url = esc_url_raw(cp_post_value('hero_image_url'));

    if ('media' === $source && (!$attachment_id || !wp_attachment_is_image($attachment_id))) {
        $source = 'none';
        $attachment_id = 0;
    }

    if ('url' === $source && (!$url || !wp_http_validate_url($url))) {
        $source = 'none';
        $url = '';
    }

    return [
        'source' => $source,
        'attachment_id' => $attachment_id,
        'url' => $url,
    ];
}

function cp_save_article_hero_image($post_id, $hero)
{
    $post_id = absint($post_id);
    if (!$post_id || !is_array($hero)) {
        return;
    }

    if ('media' === $hero['source']) {
        set_post_thumbnail($post_id, absint($hero['attachment_id']));
        delete_post_meta($post_id, '_cp_article_hero_image_url');
        return;
    }

    if ('url' === $hero['source']) {
        delete_post_thumbnail($post_id);
        update_post_meta($post_id, '_cp_article_hero_image_url', esc_url_raw($hero['url']));
        return;
    }

    delete_post_thumbnail($post_id);
    delete_post_meta($post_id, '_cp_article_hero_image_url');
}

function cp_article_block_label($type)
{
    $labels = [
        'heading' => __('Heading', 'client-portal'),
        'paragraph' => __('Paragraph', 'client-portal'),
        'image' => __('Image', 'client-portal'),
        'video' => __('Video URL', 'client-portal'),
        'table' => __('Table', 'client-portal'),
    ];

    return isset($labels[$type]) ? $labels[$type] : __('Content Block', 'client-portal');
}

function cp_render_article_block_editor($block, $index)
{
    $type = isset($block['type']) ? sanitize_key($block['type']) : 'paragraph';
    $block_id = 'cp-block-' . absint($index) . '-' . wp_rand(1000, 9999);
    ?>
    <article class="cp-builder-block" data-cp-block data-block-type="<?php echo esc_attr($type); ?>">
        <div class="cp-builder-block-head">
            <div class="cp-builder-block-title"><span class="cp-block-number"><?php echo esc_html($index + 1); ?></span><div><strong><?php echo esc_html(cp_article_block_label($type)); ?></strong><small><?php esc_html_e('Content block', 'client-portal'); ?></small></div></div>
            <div class="cp-builder-block-actions">
                <button type="button" class="cp-icon-button" data-cp-move-up title="<?php esc_attr_e('Move Up', 'client-portal'); ?>"><i class="bi bi-arrow-up"></i></button>
                <button type="button" class="cp-icon-button" data-cp-move-down title="<?php esc_attr_e('Move Down', 'client-portal'); ?>"><i class="bi bi-arrow-down"></i></button>
                <button type="button" class="cp-icon-button" data-cp-duplicate title="<?php esc_attr_e('Duplicate', 'client-portal'); ?>"><i class="bi bi-copy"></i></button>
                <?php if (in_array($type, ['heading', 'paragraph'], true)) : ?><button type="button" class="cp-icon-button" data-cp-fullscreen title="<?php esc_attr_e('Full Screen', 'client-portal'); ?>" aria-label="<?php esc_attr_e('Full Screen', 'client-portal'); ?>"><i class="bi bi-arrows-fullscreen"></i></button><?php endif; ?>
                <button type="button" class="cp-icon-button cp-icon-button-danger" data-cp-remove title="<?php esc_attr_e('Remove', 'client-portal'); ?>"><i class="bi bi-trash"></i></button>
            </div>
        </div>
        <div class="cp-builder-block-body">
            <?php if ('heading' === $type) : ?>
                <div class="cp-heading-field">
                    <div class="cp-heading-level-bar"><label for="<?php echo esc_attr($block_id); ?>-level"><?php esc_html_e('Heading Level', 'client-portal'); ?></label><select class="form-select form-select-sm" id="<?php echo esc_attr($block_id); ?>-level" data-cp-field="level"><?php for ($level = 1; $level <= 6; $level++) : ?><option value="<?php echo esc_attr($level); ?>" <?php selected(isset($block['level']) ? $block['level'] : 2, $level); ?>><?php echo esc_html('H' . $level); ?></option><?php endfor; ?></select><span><?php esc_html_e('Choose the heading hierarchy, then format the heading below.', 'client-portal'); ?></span></div>
                    <label class="form-label cp-visually-hidden-label" for="<?php echo esc_attr($block_id); ?>-content"><?php esc_html_e('Heading text', 'client-portal'); ?></label>
                    <textarea class="form-control cp-heading-editor" id="<?php echo esc_attr($block_id); ?>-content" data-cp-field="content" data-cp-heading-editor rows="4" required><?php echo esc_textarea(isset($block['content']) ? $block['content'] : ''); ?></textarea>
                </div>
            <?php elseif ('paragraph' === $type) : ?>
                <div class="cp-paragraph-field"><label class="form-label" for="<?php echo esc_attr($block_id); ?>-content"><?php esc_html_e('Paragraph content', 'client-portal'); ?></label><textarea class="form-control cp-paragraph-editor" id="<?php echo esc_attr($block_id); ?>-content" data-cp-field="content" data-cp-paragraph-editor rows="6" required><?php echo esc_textarea(isset($block['content']) ? $block['content'] : ''); ?></textarea></div>
            <?php elseif ('image' === $type) : cp_render_article_image_editor_fields($block, $block_id); ?>
            <?php elseif ('video' === $type) : ?>
                <div class="mb-3"><label class="form-label" for="<?php echo esc_attr($block_id); ?>-url"><?php esc_html_e('Video URL', 'client-portal'); ?></label><input type="url" class="form-control" id="<?php echo esc_attr($block_id); ?>-url" data-cp-field="url" value="<?php echo esc_attr(isset($block['url']) ? $block['url'] : ''); ?>" required><div class="form-text"><?php esc_html_e('Paste a video URL from YouTube, Vimeo, Facebook, TikTok, or another supported oEmbed provider.', 'client-portal'); ?></div></div><div><label class="form-label" for="<?php echo esc_attr($block_id); ?>-caption"><?php esc_html_e('Caption (optional)', 'client-portal'); ?></label><input class="form-control" id="<?php echo esc_attr($block_id); ?>-caption" data-cp-field="caption" value="<?php echo esc_attr(isset($block['caption']) ? $block['caption'] : ''); ?>"></div>
            <?php elseif ('table' === $type) : cp_render_article_table_editor_fields($block, $block_id); ?>
            <?php endif; ?>
        </div>
    </article>
    <?php
}

function cp_render_article_image_editor_fields($block, $block_id)
{
    $source = isset($block['source']) && 'url' === $block['source'] ? 'url' : 'media';
    $attachment_id = isset($block['attachment_id']) ? absint($block['attachment_id']) : 0;
    $preview_url = $attachment_id ? wp_get_attachment_image_url($attachment_id, 'medium') : '';
    ?>
    <div class="mb-3"><label class="form-label"><?php esc_html_e('Image Source', 'client-portal'); ?></label><div class="cp-source-selector"><label><input type="radio" name="<?php echo esc_attr($block_id); ?>-source" data-cp-image-source value="media" <?php checked($source, 'media'); ?>> <span><?php esc_html_e('Upload / Media Library', 'client-portal'); ?></span></label><label><input type="radio" name="<?php echo esc_attr($block_id); ?>-source" data-cp-image-source value="url" <?php checked($source, 'url'); ?>> <span><?php esc_html_e('Image URL', 'client-portal'); ?></span></label></div></div>
    <input type="hidden" data-cp-field="source" value="<?php echo esc_attr($source); ?>"><input type="hidden" data-cp-field="attachment_id" value="<?php echo esc_attr($attachment_id); ?>">
    <div data-cp-media-fields<?php if ('media' !== $source) : ?> hidden<?php endif; ?>><button type="button" class="btn btn-outline-primary" data-cp-select-image><i class="bi bi-images"></i> <?php esc_html_e('Select Image', 'client-portal'); ?></button><div class="cp-image-preview" data-cp-image-preview<?php if (!$preview_url) : ?> hidden<?php endif; ?>><?php if ($preview_url) : ?><img src="<?php echo esc_url($preview_url); ?>" alt=""><?php endif; ?></div></div>
    <div data-cp-url-fields<?php if ('url' !== $source) : ?> hidden<?php endif; ?>><label class="form-label" for="<?php echo esc_attr($block_id); ?>-url"><?php esc_html_e('Image URL', 'client-portal'); ?></label><input type="url" class="form-control" id="<?php echo esc_attr($block_id); ?>-url" data-cp-field="url" value="<?php echo esc_attr(isset($block['url']) ? $block['url'] : ''); ?>"></div>
    <div class="row g-3 mt-1"><div class="col-md-6"><label class="form-label" for="<?php echo esc_attr($block_id); ?>-alt"><?php esc_html_e('Alt text', 'client-portal'); ?></label><input class="form-control" id="<?php echo esc_attr($block_id); ?>-alt" data-cp-field="alt" value="<?php echo esc_attr(isset($block['alt']) ? $block['alt'] : ''); ?>"></div><div class="col-md-6"><label class="form-label" for="<?php echo esc_attr($block_id); ?>-caption"><?php esc_html_e('Caption (optional)', 'client-portal'); ?></label><input class="form-control" id="<?php echo esc_attr($block_id); ?>-caption" data-cp-field="caption" value="<?php echo esc_attr(isset($block['caption']) ? $block['caption'] : ''); ?>"></div></div>
    <?php
}

function cp_render_article_table_editor_fields($block, $block_id)
{
    $caption = isset($block['caption']) ? sanitize_text_field($block['caption']) : '';
    $has_header = cp_article_block_boolean_value($block, 'has_header', true);
    $rows = isset($block['rows']) && is_array($block['rows']) ? $block['rows'] : [
        ['', ''],
        ['', ''],
        ['', ''],
    ];
    ?>
    <div class="cp-table-editor" data-cp-table-editor>
        <div class="cp-table-settings">
            <div><label class="form-label" for="<?php echo esc_attr($block_id); ?>-caption"><?php esc_html_e('Table caption', 'client-portal'); ?></label><input class="form-control" id="<?php echo esc_attr($block_id); ?>-caption" data-cp-table-caption value="<?php echo esc_attr($caption); ?>"></div>
            <label class="cp-table-header-toggle"><input type="checkbox" data-cp-table-header <?php checked($has_header); ?>> <span><?php esc_html_e('Use first row as header', 'client-portal'); ?></span></label>
        </div>
        <div class="cp-table-controls" aria-label="<?php esc_attr_e('Table controls', 'client-portal'); ?>">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-cp-table-add-row><?php esc_html_e('Add row', 'client-portal'); ?></button>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-cp-table-remove-row><?php esc_html_e('Remove row', 'client-portal'); ?></button>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-cp-table-add-column><?php esc_html_e('Add column', 'client-portal'); ?></button>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-cp-table-remove-column><?php esc_html_e('Remove column', 'client-portal'); ?></button>
            <span class="cp-table-dimensions" data-cp-table-dimensions></span>
        </div>
        <div class="cp-table-grid-wrap">
            <table class="cp-table-grid" data-cp-table-grid>
                <tbody>
                    <?php foreach ($rows as $row_index => $row) : ?>
                        <tr data-cp-table-row>
                            <?php foreach ((array) $row as $column_index => $cell) : ?>
                                <td><input type="text" class="form-control form-control-sm" data-cp-table-cell value="<?php echo esc_attr(is_scalar($cell) ? $cell : ''); ?>" aria-label="<?php echo esc_attr(sprintf(__('Row %1$d, column %2$d', 'client-portal'), $row_index + 1, $column_index + 1)); ?>"></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="form-text"><?php esc_html_e('Maximum 20 rows and 10 columns.', 'client-portal'); ?></p>
    </div>
    <?php
}
