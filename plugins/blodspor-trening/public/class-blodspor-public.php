<?php
/**
 * Public-side håndtering (shortcodes, frontend)
 */

if (!defined('ABSPATH')) {
    exit;
}

class Blodspor_Public {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_scripts'));
        add_shortcode('blodspor_dashboard', array($this, 'render_dashboard'));
        add_shortcode('blodspor_tracker', array($this, 'render_tracker'));
        // Frontend views for specific sections
        add_shortcode('blodspor_dogs', array($this, 'render_dogs'));
        add_shortcode('blodspor_trails', array($this, 'render_trails'));
        add_shortcode('blodspor_sessions', array($this, 'render_sessions'));
        add_shortcode('blodspor_programs', array($this, 'render_programs'));
        add_shortcode('blodspor_stats', array($this, 'render_stats'));
    }
    
    /**
     * Last inn public scripts og styles
     */
    public function enqueue_public_scripts() {
        if (is_user_logged_in()) {
            // Leaflet for kart
            wp_enqueue_style('leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css');
            wp_enqueue_script('leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', array(), '1.9.4', true);
            
            // Plugin styles
            wp_enqueue_style('blodspor-public', BLODSPOR_PLUGIN_URL . 'public/css/public-style.css', array(), BLODSPOR_VERSION);
            
            // Plugin scripts
            wp_enqueue_script('blodspor-public', BLODSPOR_PLUGIN_URL . 'public/js/public-script.js', array('jquery', 'leaflet'), BLODSPOR_VERSION, true);
            wp_enqueue_script('blodspor-gps', BLODSPOR_PLUGIN_URL . 'public/js/gps-tracker.js', array('jquery', 'leaflet'), BLODSPOR_VERSION, true);
            // Push registration
            wp_enqueue_script('blodspor-push', BLODSPOR_PLUGIN_URL . 'public/js/push.js', array('jquery'), BLODSPOR_VERSION, true);
            
            // Lokaliser script
            $vapid_public = get_option('blodspor_vapid_public');
            wp_localize_script('blodspor-public', 'blodsporData', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('blodspor_nonce'),
                'user_id' => get_current_user_id(),
                'vapidPublicKey' => $vapid_public,
                'serviceWorkerUrl' => plugins_url('public/js/blodspor-sw.js', dirname(__FILE__))
            ));
        }
    }
    
    /**
     * Shortcode: Dashboard
     */
    public function render_dashboard($atts) {
        if (!is_user_logged_in()) {
            return '<p>Du må være innlogget for å se dashbordet.</p>';
        }
        
        ob_start();
        include BLODSPOR_PLUGIN_DIR . 'public/views/dashboard.php';
        return ob_get_clean();
    }
    
    /**
     * Shortcode: GPS Tracker
     */
    public function render_tracker($atts) {
        if (!is_user_logged_in()) {
            return '<p>Du må være innlogget for å bruke GPS tracker.</p>';
        }
        
        ob_start();
        include BLODSPOR_PLUGIN_DIR . 'public/views/tracker.php';
        return ob_get_clean();
    }

    /**
     * Shortcode: Dogs (frontend)
     */
    public function render_dogs($atts) {
        if (!is_user_logged_in()) {
            return '<p>Du må være innlogget for å administrere hunder.</p>';
        }
        // Ensure dashicons and admin styles when using admin view in frontend
        wp_enqueue_style('dashicons');
        wp_enqueue_style('blodspor-admin', BLODSPOR_PLUGIN_URL . 'admin/css/admin-style.css', array(), BLODSPOR_VERSION);
        wp_enqueue_script('blodspor-admin', BLODSPOR_PLUGIN_URL . 'admin/js/admin-script.js', array('jquery'), BLODSPOR_VERSION, true);
        
        ob_start();
        include BLODSPOR_PLUGIN_DIR . 'admin/views/dogs-page.php';
        return ob_get_clean();
    }

    /**
     * Shortcode: Trails (frontend)
     */
    public function render_trails($atts) {
        if (!is_user_logged_in()) {
            return '<p>Du må være innlogget for å administrere spor.</p>';
        }
        wp_enqueue_style('dashicons');
        wp_enqueue_style('blodspor-admin', BLODSPOR_PLUGIN_URL . 'admin/css/admin-style.css', array(), BLODSPOR_VERSION);
        wp_enqueue_script('blodspor-admin', BLODSPOR_PLUGIN_URL . 'admin/js/admin-script.js', array('jquery'), BLODSPOR_VERSION, true);
        
        ob_start();
        include BLODSPOR_PLUGIN_DIR . 'admin/views/trails-page.php';
        return ob_get_clean();
    }

    /**
     * Shortcode: Sessions (frontend)
     */
    public function render_sessions($atts) {
        if (!is_user_logged_in()) {
            return '<p>Du må være innlogget for å se treningsøkter.</p>';
        }
        wp_enqueue_style('dashicons');
        wp_enqueue_style('blodspor-admin', BLODSPOR_PLUGIN_URL . 'admin/css/admin-style.css', array(), BLODSPOR_VERSION);
        wp_enqueue_script('blodspor-admin', BLODSPOR_PLUGIN_URL . 'admin/js/admin-script.js', array('jquery'), BLODSPOR_VERSION, true);
        
        ob_start();
        include BLODSPOR_PLUGIN_DIR . 'admin/views/sessions-page.php';
        return ob_get_clean();
    }

    /**
     * Shortcode: Programs (frontend)
     */
    public function render_programs($atts) {
        if (!is_user_logged_in()) {
            return '<p>Du må være innlogget for å se treningsprogrammer.</p>';
        }
        wp_enqueue_style('dashicons');
        wp_enqueue_style('blodspor-admin', BLODSPOR_PLUGIN_URL . 'admin/css/admin-style.css', array(), BLODSPOR_VERSION);
        wp_enqueue_script('blodspor-admin', BLODSPOR_PLUGIN_URL . 'admin/js/admin-script.js', array('jquery'), BLODSPOR_VERSION, true);
        
        ob_start();
        include BLODSPOR_PLUGIN_DIR . 'admin/views/programs-page.php';
        return ob_get_clean();
    }

    /**
     * Shortcode: Stats (frontend)
     */
    public function render_stats($atts) {
        if (!is_user_logged_in()) {
            return '<p>Du må være innlogget for å se statistikk.</p>';
        }
        wp_enqueue_style('dashicons');
        wp_enqueue_style('blodspor-admin', BLODSPOR_PLUGIN_URL . 'admin/css/admin-style.css', array(), BLODSPOR_VERSION);
        wp_enqueue_script('blodspor-admin', BLODSPOR_PLUGIN_URL . 'admin/js/admin-script.js', array('jquery'), BLODSPOR_VERSION, true);
        
        ob_start();
        include BLODSPOR_PLUGIN_DIR . 'admin/views/stats-page.php';
        return ob_get_clean();
    }}