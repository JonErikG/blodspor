<?php
/**
 * Blodspor Theme Functions
 * 
 * @package Blodspor_Theme
 */

if (!defined('ABSPATH')) {
    exit;
}

// Error handling for development
if (!function_exists('blodspor_error_handler')) {
    function blodspor_error_handler() {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_reporting(E_ALL);
            ini_set('display_errors', 0);
            ini_set('log_errors', 1);
            ini_set('error_log', WP_CONTENT_DIR . '/debug.log');
        }
    }
    add_action('init', 'blodspor_error_handler', 1);
}

// Theme constants
define('BLODSPOR_THEME_VERSION', '1.0.1');
define('BLODSPOR_THEME_DIR', get_template_directory());
define('BLODSPOR_THEME_URI', get_template_directory_uri());

/**
 * Theme Setup
 */
function blodspor_theme_setup() {
    // Make theme available for translation
    load_theme_textdomain('blodspor-theme', BLODSPOR_THEME_DIR . '/languages');
    
    // Add default posts and comments RSS feed links to head
    add_theme_support('automatic-feed-links');
    
    // Let WordPress manage the document title
    add_theme_support('title-tag');
    
    // Enable support for Post Thumbnails
    add_theme_support('post-thumbnails');
    set_post_thumbnail_size(1200, 630, true);
    
    // Add image sizes
    add_image_size('blodspor-hero', 1920, 800, true);
    add_image_size('blodspor-card', 600, 400, true);
    add_image_size('blodspor-thumbnail', 300, 200, true);
    
    // Register navigation menus
    register_nav_menus(array(
        'primary' => esc_html__('Primary Menu', 'blodspor-theme'),
        'footer' => esc_html__('Footer Menu', 'blodspor-theme'),
        'mobile' => esc_html__('Mobile Menu', 'blodspor-theme'),
    ));
    
    // Switch default core markup to output valid HTML5
    add_theme_support('html5', array(
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
        'style',
        'script',
    ));
    
    // Add theme support for selective refresh for widgets
    add_theme_support('customize-selective-refresh-widgets');
    
    // Add support for custom logo
    add_theme_support('custom-logo', array(
        'height'      => 100,
        'width'       => 400,
        'flex-height' => true,
        'flex-width'  => true,
    ));
    
    // Add support for custom header
    add_theme_support('custom-header', array(
        'default-image'      => '',
        'width'              => 1920,
        'height'             => 400,
        'flex-height'        => true,
        'flex-width'         => true,
        'header-text'        => true,
        'default-text-color' => 'ffffff',
    ));
    
    // Add support for custom background
    add_theme_support('custom-background', array(
        'default-color' => 'f8f9fa',
    ));
    
    // Add support for full and wide align images
    add_theme_support('align-wide');
    
    // Add support for editor styles
    add_theme_support('editor-styles');
    
    // Add support for responsive embeds
    add_theme_support('responsive-embeds');
}
add_action('after_setup_theme', 'blodspor_theme_setup');

/**
 * Set the content width
 */
function blodspor_content_width() {
    $GLOBALS['content_width'] = apply_filters('blodspor_content_width', 1200);
}
add_action('after_setup_theme', 'blodspor_content_width', 0);

/**
 * Register widget areas
 */
function blodspor_widgets_init() {
    register_sidebar(array(
        'name'          => esc_html__('Sidebar', 'blodspor-theme'),
        'id'            => 'sidebar-1',
        'description'   => esc_html__('Add widgets here.', 'blodspor-theme'),
        'before_widget' => '<section id="%1$s" class="widget %2$s">',
        'after_widget'  => '</section>',
        'before_title'  => '<h3 class="widget-title">',
        'after_title'   => '</h3>',
    ));
    
    // Footer widgets
    for ($i = 1; $i <= 4; $i++) {
        register_sidebar(array(
            'name'          => sprintf(esc_html__('Footer %d', 'blodspor-theme'), $i),
            'id'            => 'footer-' . $i,
            'description'   => sprintf(esc_html__('Footer widget area %d', 'blodspor-theme'), $i),
            'before_widget' => '<div id="%1$s" class="footer-widget %2$s">',
            'after_widget'  => '</div>',
            'before_title'  => '<h3 class="widget-title">',
            'after_title'   => '</h3>',
        ));
    }
}
add_action('widgets_init', 'blodspor_widgets_init');

/**
 * Enqueue scripts and styles
 */
function blodspor_scripts() {
    // Main stylesheet
    wp_enqueue_style('blodspor-style', get_stylesheet_uri(), array(), BLODSPOR_THEME_VERSION);
    
    // Google Fonts (optional)
    wp_enqueue_style('blodspor-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap', array(), null);
    
    // Leaflet CSS (for maps)
    wp_enqueue_style('leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', array(), '1.9.4');
    
    // Leaflet JS
    wp_enqueue_script('leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', array(), '1.9.4', true);
    
    // Theme JavaScript
    wp_enqueue_script('blodspor-navigation', BLODSPOR_THEME_URI . '/js/navigation.js', array('jquery'), BLODSPOR_THEME_VERSION, true);
    wp_enqueue_script('blodspor-main', BLODSPOR_THEME_URI . '/js/main.js', array('jquery'), BLODSPOR_THEME_VERSION, true);
    
    // Comment reply script
    if (is_singular() && comments_open() && get_option('thread_comments')) {
        wp_enqueue_script('comment-reply');
    }
    
    // Localize script with nonces
    wp_localize_script('blodspor-main', 'blodsporTheme', array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('blodspor_theme_nonce'),
        'registrationNonce' => wp_create_nonce('blodspor_registration_nonce'),
        'loginNonce' => wp_create_nonce('blodspor_login_nonce'),
        'contactNonce' => wp_create_nonce('blodspor_contact_nonce'),
        'isLoggedIn' => is_user_logged_in(),
        'userId' => get_current_user_id(),
    ));
}
add_action('wp_enqueue_scripts', 'blodspor_scripts');

/**
 * Custom template tags
 */
require BLODSPOR_THEME_DIR . '/inc/template-tags.php';

/**
 * Custom functions
 */
require BLODSPOR_THEME_DIR . '/inc/template-functions.php';

/**
 * Customizer additions
 */
require BLODSPOR_THEME_DIR . '/inc/customizer.php';

/**
 * User authentication functions
 */
require BLODSPOR_THEME_DIR . '/inc/user-auth.php';

/**
 * AJAX handlers
 */
require BLODSPOR_THEME_DIR . '/inc/ajax-handlers.php';

/**
 * Add theme support for Blodspor plugin
 */
function blodspor_plugin_support() {
    if (function_exists('blodspor_trening_init')) {
        add_theme_support('blodspor-plugin');
    }
}
add_action('after_setup_theme', 'blodspor_plugin_support');

/**
 * Hide WordPress admin toolbar on the frontend for all users.
 * Admin toolbar remains available inside wp-admin.
 */
function blodspor_hide_admin_bar_frontend($show) {
    if (!is_admin()) {
        return false;
    }
    return $show;
}
add_filter('show_admin_bar', 'blodspor_hide_admin_bar_frontend');

/**
 * Remove the admin bar CSS bump on the frontend.
 */
function blodspor_remove_admin_bar_bump_frontend() {
    if (!is_admin()) {
        remove_action('wp_head', '_admin_bar_bump_cb');
    }
}
add_action('init', 'blodspor_remove_admin_bar_bump_frontend');

/**
 * Ensure frontend pages for plugin usage exist and store their IDs in options.
 * Pages (with shortcodes):
 * - Dashboard: [blodspor_dashboard]
 * - Hunder:    [blodspor_dogs]
 * - Spor:      [blodspor_trails]
 * - Økter:     [blodspor_sessions] (or tracker if preferred)
 * - Programmer:[blodspor_programs]
 */
function blodspor_ensure_frontend_pages() {
    if (!function_exists('wp_insert_post')) return;

    $pages = array(
        'blodspor_page_dashboard' => array(
            'post_title'   => 'Blodspor Dashboard',
            'post_name'    => 'blodspor-dashboard',
            'post_content' => '[blodspor_dashboard]'
        ),
        'blodspor_page_dogs' => array(
            'post_title'   => 'Mine Hunder',
            'post_name'    => 'blodspor-hunder',
            'post_content' => '[blodspor_dogs]'
        ),
        'blodspor_page_trails' => array(
            'post_title'   => 'Mine Spor',
            'post_name'    => 'blodspor-spor',
            'post_content' => '[blodspor_trails]'
        ),
        'blodspor_page_sessions' => array(
            'post_title'   => 'Treningsøkter',
            'post_name'    => 'blodspor-okter',
            'post_content' => '[blodspor_sessions]'
        ),
        'blodspor_page_programs' => array(
            'post_title'   => 'Treningsprogram',
            'post_name'    => 'blodspor-programmer',
            'post_content' => '[blodspor_programs]'
        ),
        'blodspor_page_stats' => array(
            'post_title'   => 'Statistikk',
            'post_name'    => 'blodspor-statistikk',
            'post_content' => '[blodspor_stats]'
        ),
    );

    foreach ($pages as $option_key => $page_def) {
        $existing_id = (int) get_option($option_key);
        if ($existing_id && get_post_status($existing_id)) {
            continue;
        }

        // Try find page by path
        $page = get_page_by_path($page_def['post_name']);
        if ($page) {
            update_option($option_key, (int) $page->ID);
            continue;
        }

        // Create page
        $page_id = wp_insert_post(array(
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => $page_def['post_title'],
            'post_name'    => $page_def['post_name'],
            'post_content' => $page_def['post_content'],
        ));

        if ($page_id && !is_wp_error($page_id)) {
            update_option($option_key, (int) $page_id);
        }
    }
}
add_action('init', 'blodspor_ensure_frontend_pages');

/**
 * Add custom theme options page
 */
function blodspor_theme_options_page() {
    add_theme_page(
        __('Blodspor Innstillinger', 'blodspor-theme'),
        __('Blodspor Innstillinger', 'blodspor-theme'),
        'manage_options',
        'blodspor-theme-options',
        'blodspor_theme_options_page_html'
    );
}
add_action('admin_menu', 'blodspor_theme_options_page');

/**
 * Register theme settings
 */
function blodspor_register_settings() {
    // Register a setting group
    register_setting(
        'blodspor_theme_options',
        'blodspor_theme_options',
        array(
            'type'              => 'array',
            'sanitize_callback' => 'blodspor_sanitize_options',
            'default'           => array()
        )
    );
}
add_action('admin_init', 'blodspor_register_settings');

/**
 * Sanitize theme options
 */
function blodspor_sanitize_options($input) {
    if (!is_array($input)) {
        return array();
    }
    
    $sanitized = array();
    
    // Add sanitization for each option here
    foreach ($input as $key => $value) {
        $sanitized[$key] = sanitize_text_field($value);
    }
    
    return $sanitized;
}

function blodspor_theme_options_page_html() {
    if (!current_user_can('manage_options')) {
        wp_die(__('Du har ikke tilgang til denne siden.', 'blodspor-theme'));
    }
    
    $options = get_option('blodspor_theme_options', array());
    ?>
    <div class="wrap">
        <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
        <p><?php _e('Bruk WordPress Customizer (Utseende → Tilpass) for å endre farger og layout.', 'blodspor-theme'); ?></p>
        
        <form method="post" action="options.php">
            <?php 
            settings_fields('blodspor_theme_options');
            do_settings_sections('blodspor-theme-options');
            ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label><?php _e('Tema Status', 'blodspor-theme'); ?></label>
                    </th>
                    <td>
                        <p class="description">
                            ✅ Tema aktivert og fungerer<br>
                            📱 Mobile-first design aktivert<br>
                            🗺️ GPS-integrering klar<br>
                            🎨 Customizer innstillinger tilgjengelig
                        </p>
                    </td>
                </tr>
            </table>
            
            <?php submit_button(__('Lagre endringer', 'blodspor-theme')); ?>
        </form>
        </form>
        
        <hr>
        
        <h2><?php _e('Snarveier', 'blodspor-theme'); ?></h2>
        <p>
            <a href="<?php echo admin_url('customize.php'); ?>" class="button"><?php _e('Åpne Customizer', 'blodspor-theme'); ?></a>
            <a href="<?php echo admin_url('nav-menus.php'); ?>" class="button"><?php _e('Administrer menyer', 'blodspor-theme'); ?></a>
            <a href="<?php echo admin_url('widgets.php'); ?>" class="button"><?php _e('Administrer widgets', 'blodspor-theme'); ?></a>
        </p>
    </div>
    <?php
}

/**
 * Security: Remove WordPress version
 */
remove_action('wp_head', 'wp_generator');

/**
 * Security: Disable XML-RPC (if not needed)
 */
add_filter('xmlrpc_enabled', '__return_false');

/**
 * Performance: Defer JavaScript loading
 */
function blodspor_defer_scripts($tag, $handle, $src) {
    $defer_scripts = array('blodspor-navigation', 'blodspor-main');
    
    if (in_array($handle, $defer_scripts)) {
        return str_replace(' src', ' defer src', $tag);
    }
    
    return $tag;
}
add_filter('script_loader_tag', 'blodspor_defer_scripts', 10, 3);

/**
 * AJAX endpoint for checking theme health
 */
function blodspor_ajax_health_check() {
    $health = array(
        'theme_active' => wp_get_theme()->get('Name') === 'Blodspor Theme',
        'php_version' => phpversion(),
        'wp_version' => get_bloginfo('version'),
        'options_working' => get_option('blodspor_primary_color') !== false || get_theme_mod('blodspor_primary_color') !== false,
        'memory_limit' => ini_get('memory_limit'),
        'max_execution_time' => ini_get('max_execution_time'),
    );
    
    wp_send_json_success($health);
}
add_action('wp_ajax_blodspor_health_check', 'blodspor_ajax_health_check');
add_action('wp_ajax_nopriv_blodspor_health_check', 'blodspor_ajax_health_check');
