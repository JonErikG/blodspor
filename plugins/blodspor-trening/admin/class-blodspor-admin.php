<?php
/**
 * Admin-panel håndtering
 */

if (!defined('ABSPATH')) {
    exit;
}

class Blodspor_Admin {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        // Register settings for options.php processing
        add_action('admin_init', array($this, 'register_settings'));
    }
    
    /**
     * Legg til admin-meny
     */
    public function add_admin_menu() {
        add_menu_page(
            'Blodspor Trening',
            'Blodspor',
            'read',
            'blodspor-trening',
            array($this, 'render_main_page'),
            'dashicons-location-alt',
            30
        );
        
        add_submenu_page(
            'blodspor-trening',
            'Mine Hunder',
            'Mine Hunder',
            'read',
            'blodspor-dogs',
            array($this, 'render_dogs_page')
        );
        
        add_submenu_page(
            'blodspor-trening',
            'Mine Spor',
            'Mine Spor',
            'read',
            'blodspor-trails',
            array($this, 'render_trails_page')
        );
        
        add_submenu_page(
            'blodspor-trening',
            'Treningsøkter',
            'Treningsøkter',
            'read',
            'blodspor-sessions',
            array($this, 'render_sessions_page')
        );
        
        add_submenu_page(
            'blodspor-trening',
            'Treningsprogrammer',
            'Treningsprogram',
            'read',
            'blodspor-programs',
            array($this, 'render_programs_page')
        );

        if (current_user_can('manage_options')) {
            add_submenu_page(
                'blodspor-trening',
                'Reseed Treningsprogrammer',
                'Reseed Treningsprogrammer',
                'manage_options',
                'blodspor-reseed-programs',
                array($this, 'render_reseed_page')
            );
        }
        
        if (current_user_can('manage_options')) {
            add_submenu_page(
                'blodspor-trening',
                'Regenerer AI-Evalueringer',
                'Regenerer AI',
                'manage_options',
                'blodspor-regenerate-ai',
                array($this, 'render_regenerate_ai_page')
            );
        }
        
        if (current_user_can('manage_options')) {
            add_submenu_page(
                'blodspor-trening',
                'Innstillinger',
                'Innstillinger',
                'manage_options',
                'blodspor-settings',
                array($this, 'render_settings_page')
            );
        }
    }
    
    /**
     * Last inn admin scripts og styles
     */
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'blodspor') === false) {
            return;
        }
        
        // Leaflet for kart
        wp_enqueue_style('leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css');
        wp_enqueue_script('leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', array(), '1.9.4', true);
        
        // Plugin styles
        wp_enqueue_style('blodspor-admin', BLODSPOR_PLUGIN_URL . 'admin/css/admin-style.css', array(), BLODSPOR_VERSION);
        
        // Plugin scripts
        wp_enqueue_script('blodspor-admin', BLODSPOR_PLUGIN_URL . 'admin/js/admin-script.js', array('jquery', 'leaflet'), BLODSPOR_VERSION, true);
        
        // Lokaliser script med AJAX URL og nonce
        wp_localize_script('blodspor-admin', 'blodsporData', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('blodspor_nonce'),
            'user_id' => get_current_user_id()
        ));
    }
    
    /**
     * Hovedside
     */
    public function render_main_page() {
        include BLODSPOR_PLUGIN_DIR . 'admin/views/main-page.php';
    }
    
    /**
     * Hunder-side
     */
    public function render_dogs_page() {
        include BLODSPOR_PLUGIN_DIR . 'admin/views/dogs-page.php';
    }
    
    /**
     * Spor-side
     */
    public function render_trails_page() {
        include BLODSPOR_PLUGIN_DIR . 'admin/views/trails-page.php';
    }
    
    /**
     * Treningsøkter-side
     */
    public function render_sessions_page() {
        include BLODSPOR_PLUGIN_DIR . 'admin/views/sessions-page.php';
    }
    
    /**
     * Treningsprogrammer-side
     */
    public function render_programs_page() {
        include BLODSPOR_PLUGIN_DIR . 'admin/views/programs-page.php';
    }

    /**
     * Reseed treningsprogrammer
     */
    public function render_reseed_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('Du har ikke tilgang til dette', 'blodspor-trening'));
        }

        // Utfør reseed når siden lastes
        if (isset($_POST['blodspor_reseed_programs']) && check_admin_referer('blodspor_reseed_programs_action', 'blodspor_reseed_nonce')) {
            Blodspor_Database::reseed_training_programs();
            echo '<div class="notice notice-success"><p>Treningsprogrammer er reseedet.</p></div>';
        }

        ?>
        <div class="wrap blodspor-wrap">
            <h1>Reseed treningsprogrammer</h1>
            <p>Dette tømmer tabellen for treningsprogrammer og legger inn standard uke-for-uke plan på nytt.</p>
            <form method="post">
                <?php wp_nonce_field('blodspor_reseed_programs_action', 'blodspor_reseed_nonce'); ?>
                <p>
                    <button type="submit" name="blodspor_reseed_programs" class="button button-primary" onclick="return confirm('Dette vil slette eksisterende treningsprogrammer og legge inn standardprogrammet på nytt. Fortsette?');">
                        Reseed standardprogrammer
                    </button>
                </p>
            </form>
        </div>
        <?php
    }
    
    /**
     * Regenerer AI-Evalueringer side
     */
    public function render_regenerate_ai_page() {
        include BLODSPOR_PLUGIN_DIR . 'admin/regenerate-evaluations.php';
    }
    
    /**
     * Innstillinger-side
     */
    public function render_settings_page() {
        include BLODSPOR_PLUGIN_DIR . 'admin/views/settings-page.php';
    }

    /**
     * Register plugin settings used on the Settings page
     */
    public function register_settings() {
        // Option group must match settings_fields('blodspor_settings') in the form
        register_setting('blodspor_settings', 'blodspor_map_provider', array(
            'type' => 'string',
            'sanitize_callback' => function ($v) {
                $v = sanitize_text_field($v);
                return in_array($v, array('openstreetmap', 'google'), true) ? $v : 'openstreetmap';
            },
            'default' => 'openstreetmap',
            'show_in_rest' => false,
        ));

        register_setting('blodspor_settings', 'blodspor_google_api_key', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => '',
            'show_in_rest' => false,
        ));

        register_setting('blodspor_settings', 'blodspor_gps_interval', array(
            'type' => 'integer',
            'sanitize_callback' => 'absint',
            'default' => 5,
            'show_in_rest' => false,
        ));
        
        register_setting('blodspor_settings', 'blodspor_gemini_api_key', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => '',
            'show_in_rest' => false,
        ));
        
        register_setting('blodspor_settings', 'blodspor_gemini_enabled', array(
            'type' => 'boolean',
            'sanitize_callback' => function ($v) {
                return $v ? 1 : 0;
            },
            'default' => 0,
            'show_in_rest' => false,
        ));
    }
}
