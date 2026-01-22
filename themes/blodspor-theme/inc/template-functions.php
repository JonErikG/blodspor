<?php
/**
 * Functions which enhance the theme by hooking into WordPress
 *
 * @package Blodspor_Theme
 */

/**
 * Adds custom classes to the array of body classes.
 *
 * @param array $classes Classes for the body element.
 * @return array
 */
function blodspor_body_classes($classes)
{
    // Adds a class of hfeed to non-singular pages.
    if (!is_singular()) {
        $classes[] = 'hfeed';
    }

    // Adds a class of no-sidebar when there is no sidebar present.
    if (!is_active_sidebar('sidebar-1')) {
        $classes[] = 'no-sidebar';
    }
    
    // Add user login status
    if (is_user_logged_in()) {
        $classes[] = 'user-logged-in';
    } else {
        $classes[] = 'user-logged-out';
    }
    
    // Add mobile device class
    if (wp_is_mobile()) {
        $classes[] = 'mobile-device';
    }

    return $classes;
}
add_filter('body_class', 'blodspor_body_classes');

/**
 * Add a pingback url auto-discovery header for single posts, pages, or attachments.
 */
function blodspor_pingback_header()
{
    if (is_singular() && pings_open()) {
        printf('<link rel="pingback" href="%s">', esc_url(get_bloginfo('pingback_url')));
    }
}
add_action('wp_head', 'blodspor_pingback_header');

/**
 * Customizes the excerpt more string
 */
function blodspor_excerpt_more($more)
{
    if (is_admin()) {
        return $more;
    }

    return '&hellip;';
}
add_filter('excerpt_more', 'blodspor_excerpt_more');

/**
 * Customizes the excerpt length
 */
function blodspor_excerpt_length($length)
{
    if (is_admin()) {
        return $length;
    }

    return 30;
}
add_filter('excerpt_length', 'blodspor_excerpt_length');

/**
 * Add custom image sizes attributes to enhance responsive image functionality
 */
function blodspor_content_image_sizes_attr($sizes, $size)
{
    if (is_admin()) {
        return $sizes;
    }

    $width = $size[0];

    if (740 <= $width) {
        $sizes = '(max-width: 706px) 89vw, (max-width: 767px) 82vw, 740px';
    }

    if (is_active_sidebar('sidebar-1') || is_archive() || is_search() || is_home() || is_page()) {
        if (!(is_page() && 'fullwidth' === get_post_meta(get_the_ID(), '_wp_page_template', true)) && 767 <= $width) {
            $sizes = '(max-width: 767px) 89vw, (max-width: 1000px) 54vw, (max-width: 1071px) 543px, 580px';
        }
    }

    return $sizes;
}
add_filter('wp_calculate_image_sizes', 'blodspor_content_image_sizes_attr', 10, 2);

/**
 * Filters the `sizes` value in the header image markup.
 */
function blodspor_header_image_tag($html, $header, $attr)
{
    if (isset($attr['sizes'])) {
        $html = str_replace($attr['sizes'], '100vw', $html);
    }
    return $html;
}
add_filter('get_header_image_tag', 'blodspor_header_image_tag', 10, 3);

/**
 * Add custom SVG icon support
 */
function blodspor_mime_types($mimes)
{
    $mimes['svg'] = 'image/svg+xml';
    $mimes['svgz'] = 'image/svg+xml';
    return $mimes;
}
add_filter('upload_mimes', 'blodspor_mime_types');

/**
 * Fix SVG thumbnails
 */
function blodspor_fix_svg_thumb_display()
{
    ob_start();
    ?>
    <style>
        td.media-icon img[src$=".svg"],
        img[src$=".svg"].attachment-post-thumbnail {
            width: 100% !important;
            height: auto !important;
        }
    </style>
    <?php
    echo ob_get_clean();
}
add_action('admin_head', 'blodspor_fix_svg_thumb_display');

/**
 * Improve password protected post form
 */
function blodspor_password_form()
{
    global $post;
    $label = 'pwbox-' . (empty($post->ID) ? rand() : $post->ID);
    $output = '<form action="' . esc_url(site_url('wp-login.php?action=postpass', 'login_post')) . '" class="post-password-form" method="post">
    <p>' . __('Dette innholdet er passordbeskyttet. For å se det, vennligst skriv inn passordet ditt nedenfor:', 'blodspor-theme') . '</p>
    <p><label for="' . $label . '">' . __('Passord:', 'blodspor-theme') . ' <input name="post_password" id="' . $label . '" type="password" size="20" /></label> <input type="submit" name="Submit" class="btn btn-primary" value="' . esc_attr__('Send inn', 'blodspor-theme') . '" /></p></form>
    ';
    return $output;
}
add_filter('the_password_form', 'blodspor_password_form');

/**
 * Adds schema.org microdata to the body tag
 */
function blodspor_schema_type()
{
    $schema = 'https://schema.org/';

    // Is single post
    if (is_single()) {
        $type = 'Article';
    } elseif (is_author()) {
        $type = 'ProfilePage';
    } elseif (is_search()) {
        $type = 'SearchResultsPage';
    } else {
        $type = 'WebPage';
    }

    echo 'itemscope itemtype="' . esc_url($schema) . esc_attr($type) . '"';
}
