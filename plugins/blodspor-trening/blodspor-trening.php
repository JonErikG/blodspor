<?php
/**
 * Plugin Name: Blodspor Trening
 * Plugin URI: https://github.com/yourusername/blodspor-trening
 * Description: En komplett treningsapp for å lære hund å gå blodspor. Inkluderer GPS-tracking, kartvisning, sporplanlegging og analyser.
 * Version: 1.0.1
 * Author: Ditt Navn
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: blodspor-trening
 * Domain Path: /languages
 */

// Sikkerhet: Forhindre direkte tilgang
if (!defined('ABSPATH')) {
    exit;
}

// Plugin-konstanter
define('BLODSPOR_VERSION', '1.0.1');
define('BLODSPOR_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('BLODSPOR_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * Hovedklasse for Blodspor Trening plugin
 */
class Blodspor_Trening {
    
    private static $instance = null;
    
    /**
     * Singleton instance
     */
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }
    
    /**
     * Last inn avhengigheter
     */
    private function load_dependencies() {
        require_once BLODSPOR_PLUGIN_DIR . 'includes/class-blodspor-database.php';
        require_once BLODSPOR_PLUGIN_DIR . 'includes/class-blodspor-ajax.php';
        require_once BLODSPOR_PLUGIN_DIR . 'includes/class-blodspor-trail.php';
        require_once BLODSPOR_PLUGIN_DIR . 'includes/class-blodspor-training.php';
        require_once BLODSPOR_PLUGIN_DIR . 'includes/class-blodspor-analysis.php';
        require_once BLODSPOR_PLUGIN_DIR . 'includes/class-blodspor-gemini.php';
        require_once BLODSPOR_PLUGIN_DIR . 'includes/class-blodspor-xexun.php';
        require_once BLODSPOR_PLUGIN_DIR . 'admin/class-blodspor-admin.php';
        require_once BLODSPOR_PLUGIN_DIR . 'public/class-blodspor-public.php';
    }
    
    /**
     * Initialiser hooks
     */
    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        add_action('init', array($this, 'init'));
    }
    
    /**
     * Plugin aktivering
     */
    public function activate() {
        Blodspor_Database::create_tables();
        Blodspor_Database::migrate_add_missing_columns();
        flush_rewrite_rules();
    }
    
    /**
     * Plugin deaktivering
     */
    public function deactivate() {
        flush_rewrite_rules();
    }
    
    /**
     * Last språkfiler
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'blodspor-trening',
            false,
            dirname(plugin_basename(__FILE__)) . '/languages'
        );
    }
    
    /**
     * Initialiser plugin
     */
    public function init() {
        // Kjør database-migrering for å sikre at alle kolonner eksisterer
        Blodspor_Database::ensure_tables_exist();
        
        // Initialiser admin hvis i admin-panel
        if (is_admin()) {
            Blodspor_Admin::get_instance();
        }
        
        // Initialiser public-siden
        Blodspor_Public::get_instance();
        
        // Initialiser AJAX-håndtering
        Blodspor_Ajax::get_instance();

        // Registrer alarm-hook for spor
        add_action('blodspor_trail_alarm', array('Blodspor_Trail', 'handle_trail_alarm'));
    }
}

// Start plugin
function blodspor_trening_init() {
    return Blodspor_Trening::get_instance();
}

// Hook inn i WordPress init
add_action('plugins_loaded', 'blodspor_trening_init');
