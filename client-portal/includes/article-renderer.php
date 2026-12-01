<?php

if (!defined('ABSPATH')) {
    exit;
}

function cp_render_article_blocks($blocks)
{
    $html = [];

    foreach ((array) $blocks as $block) {
        if (empty($block['type'])) {
            continue;
        }

        switch ($block['type']) {
            case 'heading':
                $level = min(6, max(1, absint(isset($block['level']) ? $block['level'] : 2)));
                $heading_content = function_exists('cp_sanitize_rich_heading_html')
                    ? cp_sanitize_rich_heading_html(isset($block['content']) ? $block['content'] : '')
                    : esc_html(isset($block['content']) ? $block['content'] : '');
                $allowed_heading_html = function_exists('cp_rich_heading_allowed_html') ? cp_rich_heading_allowed_html() : wp_kses_allowed_html('post');
                $heading_align = isset($block['align']) ? sanitize_key($block['align']) : '';
                $heading_class = in_array($heading_align, ['left', 'center', 'right', 'justify'], true) ? ' class="cp-align-' . esc_attr($heading_align) . '"' : '';
                $html[] = sprintf('<h%1$d%3$s>%2$s</h%1$d>', $level, wp_kses($heading_content, $allowed_heading_html), $heading_class);
                break;

            case 'paragraph':
                $html[] = cp_render_article_paragraph_block(isset($block['content']) ? $block['content'] : '');
                break;

            case 'image':
                $html[] = cp_render_article_image_block($block);
                break;

            case 'video':
                $html[] = cp_render_article_video_block($block);
                break;

            case 'table':
                $html[] = cp_render_article_table_block($block);
                break;
        }
    }

    return implode("\n\n", array_filter($html));
}

function cp_render_article_paragraph_block($content)
{
    $content = is_scalar($content) ? (string) $content : '';
    $clean_content = function_exists('cp_sanitize_rich_paragraph_html')
        ? cp_sanitize_rich_paragraph_html($content)
        : wp_kses_post($content);

    if ('' === trim($clean_content)) {
        return '';
    }

    /*
     * An intentionally blank paragraph is spacing the author asked for. It
     * must keep a real line box on the published page instead of collapsing
     * to zero height, but screen readers should skip the empty line.
     */
    $has_non_text_content = preg_match('/<(?:hr|table|ul|ol|blockquote|img|figure)\b/i', $clean_content);
    $has_visible_text = function_exists('cp_rich_paragraph_has_content')
        ? cp_rich_paragraph_has_content($clean_content)
        : '' !== trim(wp_strip_all_tags($clean_content));
    if (!$has_non_text_content && !$has_visible_text) {
        return '<p class="cp-empty-paragraph" aria-hidden="true">&nbsp;</p>';
    }

    if (false === strpos($clean_content, '<')) {
        return wpautop(esc_html($clean_content));
    }

    $allowed_html = function_exists('cp_rich_paragraph_allowed_html') ? cp_rich_paragraph_allowed_html() : wp_kses_allowed_html('post');

    // Divider-only content must not be wrapped in a paragraph.
    if (preg_match('/<(?:p|blockquote|ul|ol|table|hr)\b/i', $clean_content)) {
        return wp_kses($clean_content, $allowed_html);
    }

    return '<p>' . wp_kses($clean_content, $allowed_html) . '</p>';
}

function cp_render_article_image_block($block)
{
    $alt = isset($block['alt']) ? $block['alt'] : '';
    $caption = isset($block['caption']) ? $block['caption'] : '';
    $source = isset($block['source']) ? $block['source'] : 'media';

    /*
     * A drag-resized width is a validated integer from cp_sanitize_image_width().
     * It is applied as an inline pixel width with `height: auto` and
     * `max-width: 100%`, so the published article respects the author's chosen
     * size while still shrinking inside a narrow viewport instead of forcing
     * a horizontal scrollbar. Records saved before resizing existed have a
     * width of 0 and render exactly as before.
     */
    $width = cp_sanitize_image_width(isset($block['width']) ? $block['width'] : 0);
    $image_style = $width > 0 ? 'width:' . $width . 'px;height:auto;max-width:100%;' : '';

    if ('media' === $source) {
        $image_attributes = ['alt' => $alt];
        if ('' !== $image_style) {
            $image_attributes['style'] = $image_style;
        }
        $image = wp_get_attachment_image(absint(isset($block['attachment_id']) ? $block['attachment_id'] : 0), 'large', false, $image_attributes);
    } else {
        $image = sprintf(
            '<img src="%1$s" alt="%2$s" loading="lazy"%3$s>',
            esc_url(isset($block['url']) ? $block['url'] : ''),
            esc_attr($alt),
            '' !== $image_style ? ' style="' . esc_attr($image_style) . '"' : ''
        );
    }

    if (empty($image)) {
        return '';
    }

    /*
     * Image placement is painted with allowlisted classes only. A record
     * saved before these attributes existed has neither key, so it keeps the
     * original full-width figure and its published appearance is unchanged.
     */
    $align = isset($block['align']) ? sanitize_key($block['align']) : '';
    if (!in_array($align, ['left', 'center', 'right'], true)) {
        $align = '';
    }
    $layout = isset($block['layout']) ? sanitize_key($block['layout']) : '';
    if (!in_array($layout, ['inline', 'wrap', 'break'], true)) {
        $layout = '';
    }

    $figure_classes = 'cp-article-image';
    if ('' !== $align) {
        $figure_classes .= ' cp-image-align-' . $align;
    }
    if ('' !== $layout) {
        $figure_classes .= ' cp-image-layout-' . $layout;
    }

    /*
     * The figure follows the saved width so alignment (centred/right) and the
     * wrap float still relate to the picture's real box, not to the full column.
     */
    $figure_style = $width > 0 ? ' style="' . esc_attr('width:' . $width . 'px;max-width:100%;') . '"' : '';

    $caption_html = '' !== $caption ? '<figcaption>' . esc_html($caption) . '</figcaption>' : '';
    return '<figure class="' . esc_attr($figure_classes) . '"' . $figure_style . '>' . $image . $caption_html . '</figure>';
}

function cp_render_article_video_block($block)
{
    $url = isset($block['url']) ? $block['url'] : '';
    $caption = isset($block['caption']) ? $block['caption'] : '';
    // WordPress resolves this core embed shortcode while rendering content. Keeping
    // the URL unresolved here prevents remote oEmbed requests during article saves.
    $content = '[embed]' . esc_url_raw($url) . '[/embed]';

    $caption_html = '' !== $caption ? '<figcaption>' . esc_html($caption) . '</figcaption>' : '';
    return '<figure class="cp-article-video">' . $content . $caption_html . '</figure>';
}

function cp_render_article_table_block($block)
{
    $sanitized = function_exists('cp_sanitize_table_block') ? cp_sanitize_table_block($block, 0, false) : $block;
    if (is_wp_error($sanitized) || empty($sanitized['rows']) || !is_array($sanitized['rows'])) {
        return '';
    }

    $rows = array_values($sanitized['rows']);
    $caption = isset($sanitized['caption']) ? $sanitized['caption'] : '';
    $has_header = !empty($sanitized['has_header']);
    $header_row = $has_header ? array_shift($rows) : [];

    ob_start();
    ?>
    <figure class="cp-article-table">
        <div class="cp-article-table-scroll" tabindex="0" role="region" aria-label="<?php echo esc_attr($caption ?: __('Article table', 'client-portal')); ?>">
            <table>
                <?php if ('' !== $caption) : ?><caption><?php echo esc_html($caption); ?></caption><?php endif; ?>
                <?php if ($has_header && !empty($header_row)) : ?>
                    <thead><tr><?php foreach ($header_row as $cell) : ?><th scope="col"><?php echo esc_html($cell); ?></th><?php endforeach; ?></tr></thead>
                <?php endif; ?>
                <tbody>
                    <?php foreach ($rows as $row) : ?>
                        <tr><?php foreach ((array) $row as $cell) : ?><td><?php echo esc_html($cell); ?></td><?php endforeach; ?></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </figure>
    <?php
    return ob_get_clean();
}
