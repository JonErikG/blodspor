<?php
/**
 * AJAX håndtering for frontend-interaksjoner
 */

if (!defined('ABSPATH')) {
    exit;
}

class Blodspor_Ajax {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Sørg for at tabellene eksisterer
        add_action('init', array($this, 'ensure_database'));
        
        // AJAX actions for logged in users
        add_action('wp_ajax_blodspor_create_trail', array($this, 'create_trail'));
        add_action('wp_ajax_blodspor_get_trails', array($this, 'get_trails'));
        add_action('wp_ajax_blodspor_get_trail', array($this, 'get_trail'));
        add_action('wp_ajax_blodspor_delete_trail', array($this, 'delete_trail'));
        add_action('wp_ajax_blodspor_update_trail_alarm', array($this, 'update_trail_alarm'));
        add_action('wp_ajax_blodspor_cancel_trail_alarm', array($this, 'cancel_trail_alarm'));
        
        add_action('wp_ajax_blodspor_create_dog', array($this, 'create_dog'));
        add_action('wp_ajax_blodspor_get_dogs', array($this, 'get_dogs'));
        add_action('wp_ajax_blodspor_get_dog', array($this, 'get_dog'));
        add_action('wp_ajax_blodspor_update_dog', array($this, 'update_dog'));
        add_action('wp_ajax_blodspor_delete_dog', array($this, 'delete_dog'));
        
        add_action('wp_ajax_blodspor_start_session', array($this, 'start_session'));
        add_action('wp_ajax_blodspor_save_gps_point', array($this, 'save_gps_point'));
        add_action('wp_ajax_blodspor_complete_session', array($this, 'complete_session'));
        add_action('wp_ajax_blodspor_get_sessions', array($this, 'get_sessions'));
        add_action('wp_ajax_blodspor_get_user_sessions', array($this, 'get_user_sessions'));
        add_action('wp_ajax_blodspor_get_session_map', array($this, 'get_session_map'));
        add_action('wp_ajax_blodspor_get_user_stats', array($this, 'get_user_stats'));
        add_action('wp_ajax_blodspor_export_sessions_csv', array($this, 'export_sessions_csv'));
        
        add_action('wp_ajax_blodspor_analyze_session', array($this, 'analyze_session'));
        add_action('wp_ajax_blodspor_get_session_analysis', array($this, 'get_session_analysis'));
        add_action('wp_ajax_blodspor_get_training_programs', array($this, 'get_training_programs'));

        // Push subscription management
        add_action('wp_ajax_blodspor_push_save_subscription', array($this, 'push_save_subscription'));
        add_action('wp_ajax_blodspor_push_delete_subscription', array($this, 'push_delete_subscription'));
        
        // Gemini AI
        add_action('wp_ajax_blodspor_test_gemini_api', array($this, 'test_gemini_api'));
        add_action('wp_ajax_blodspor_generate_ai_evaluation', array($this, 'generate_ai_evaluation'));
        
        // Database admin
        add_action('wp_ajax_blodspor_migrate_database', array($this, 'migrate_database'));
        
        // Xexun GPS webhook (no auth needed - public endpoint)
        add_action('wp_ajax_nopriv_blodspor_xexun_webhook', array($this, 'xexun_webhook'));
        add_action('wp_ajax_blodspor_xexun_webhook', array($this, 'xexun_webhook'));

        // Xexun JSON push (portal data push, HTTP JSON)
        add_action('wp_ajax_nopriv_blodspor_xexun_push', array($this, 'xexun_push_json'));
        add_action('wp_ajax_blodspor_xexun_push', array($this, 'xexun_push_json'));
        
        // Xexun GPS data polling (logged in users only)
        add_action('wp_ajax_blodspor_get_xexun_gps', array($this, 'get_xexun_gps'));

        // Xexun debug log fetch (admins only)
        add_action('wp_ajax_blodspor_get_xexun_debug_log', array($this, 'get_xexun_debug_log'));
    }

    /**
     * Lokal logging til wp-content/xexun.log + PHP error_log
     */
    private static function xexun_log($message) {
        $line = '[' . current_time('mysql') . '] ' . $message . PHP_EOL;

        // Primary target: wp-content/xexun.log if possible
        if (defined('WP_CONTENT_DIR')) {
            $file = trailingslashit(WP_CONTENT_DIR) . 'xexun.log';
            $ok = file_put_contents($file, $line, FILE_APPEND);
            if ($ok === false) {
                error_log('Xexun log write failed to ' . $file);
            }
        }

        // Fallback: plugin-mappen (for tilfeller der WP_CONTENT_DIR peker annet sted)
        if (defined('BLODSPOR_PLUGIN_DIR')) {
            $fallback = trailingslashit(BLODSPOR_PLUGIN_DIR) . 'xexun.log';
            $ok2 = file_put_contents($fallback, $line, FILE_APPEND);
            if ($ok2 === false) {
                error_log('Xexun log write failed to fallback ' . $fallback);
            }
        }

        // Lagre siste 50 linjer i wp_options for debug
        $opt_key = 'blodspor_xexun_debug_log';
        $history = get_option($opt_key, array());
        if (!is_array($history)) {
            $history = array();
        }
        $history[] = $line;
        if (count($history) > 50) {
            $history = array_slice($history, -50);
        }
        update_option($opt_key, $history, false);

        // Alltid til PHP error_log
        error_log($message);
    }

    /**
     * Oppdater alarm for spor (ønsket alder i timer)
     */
    public function update_trail_alarm() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        $trail_id = intval($_POST['trail_id']);
        $desired = intval($_POST['desired_age_hours']);
        $ok = Blodspor_Trail::update_trail_alarm($trail_id, $desired);
        if ($ok) {
            wp_send_json_success('Alarm oppdatert');
        }
        wp_send_json_error('Kunne ikke oppdatere alarm');
    }

    /**
     * Avbryt alarm for spor
     */
    public function cancel_trail_alarm() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        $trail_id = intval($_POST['trail_id']);
        $ok = Blodspor_Trail::cancel_trail_alarm($trail_id);
        if ($ok) {
            wp_send_json_success('Alarm avbrutt');
        }
        wp_send_json_error('Kunne ikke avbryte alarm');
    }
    
    /**
     * Sørg for at databasen er satt opp
     */
    public function ensure_database() {
        Blodspor_Database::ensure_tables_exist();
    }
    
    /**
     * Opprett nytt spor
     */
    public function create_trail() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        
        $trail_data = $_POST['trail'];
        $points = json_decode(stripslashes($_POST['points']), true);
        
        $trail_id = Blodspor_Trail::create_trail($trail_data);
        
        if ($trail_id && !empty($points)) {
            Blodspor_Trail::save_trail_points($trail_id, $points);
        }
        
        wp_send_json_success(array(
            'trail_id' => $trail_id,
            'message' => 'Spor opprettet'
        ));
    }
    
    /**
     * Hent brukerens spor
     */
    public function get_trails() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        
        $trails = Blodspor_Trail::get_user_trails();
        wp_send_json_success($trails);
    }
    
    /**
     * Hent enkelt spor med punkter
     */
    public function get_trail() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        
        $trail_id = intval($_POST['trail_id']);
        $trail = Blodspor_Trail::get_trail_with_points($trail_id);
        
        wp_send_json_success($trail);
    }
    
    /**
     * Slett spor
     */
    public function delete_trail() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        
        $trail_id = intval($_POST['trail_id']);
        $result = Blodspor_Trail::delete_trail($trail_id);
        
        if ($result) {
            wp_send_json_success('Spor slettet');
        } else {
            wp_send_json_error('Kunne ikke slette spor');
        }
    }
    
    /**
     * Opprett ny hund
     */
    public function create_dog() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        
        $dog_data = $_POST['dog'];
        $dog_id = Blodspor_Training::create_dog($dog_data);
        
        wp_send_json_success(array(
            'dog_id' => $dog_id,
            'message' => 'Hund registrert'
        ));
    }
    
    /**
     * Hent brukerens hunder
     */
    public function get_dogs() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        
        $dogs = Blodspor_Training::get_user_dogs();
        wp_send_json_success($dogs);
    }

    /**
     * Hent enkelt hund
     */
    public function get_dog() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        
        $dog_id = intval($_POST['dog_id']);
        $user_id = get_current_user_id();
        
        // Hent hund ved hjelp av Training-klassen
        $dog = Blodspor_Training::get_user_dogs();
        
        // Finn hunden med matchende ID
        $found_dog = null;
        foreach ($dog as $d) {
            if ($d->id == $dog_id) {
                $found_dog = $d;
                break;
            }
        }
        
        if ($found_dog) {
            // Sikre at gps_source og xexun_imei finnes
            if (!isset($found_dog->gps_source)) {
                $found_dog->gps_source = 'phone';
            }
            if (!isset($found_dog->xexun_imei)) {
                $found_dog->xexun_imei = '';
            }
            wp_send_json_success($found_dog);
        } else {
            error_log("get_dog: Hund $dog_id ikke funnet for bruker $user_id");
            wp_send_json_error('Hund ikke funnet');
        }
    }

    /**
     * Oppdater hund
     */
    public function update_dog() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }

        $dog_id = intval($_POST['dog_id']);
        $dog_data = $_POST['dog'];

        $ok = Blodspor_Training::update_dog($dog_id, $dog_data);
        if ($ok) {
            wp_send_json_success('Hund oppdatert');
        }
        wp_send_json_error('Kunne ikke oppdatere hund');
    }

    /**
     * Slett hund
     */
    public function delete_dog() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }

        $dog_id = intval($_POST['dog_id']);
        $ok = Blodspor_Training::delete_dog($dog_id);
        if ($ok) {
            wp_send_json_success('Hund slettet');
        }
        wp_send_json_error('Kunne ikke slette hund');
    }
    
    /**
     * Start treningsøkt
     */
    public function start_session() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        
        $session_data = $_POST['session'];
        $session_id = Blodspor_Training::start_session($session_data);
        
        // Hent hundens GPS-informasjon
        $dog_id = intval($session_data['dog_id']);
        $dog = Blodspor_Training::get_user_dogs();
        $dog_info = null;
        foreach ($dog as $d) {
            if ($d->id == $dog_id) {
                $dog_info = array(
                    'id' => $d->id,
                    'name' => $d->name,
                    'gps_source' => isset($d->gps_source) ? $d->gps_source : 'phone',
                    'xexun_imei' => isset($d->xexun_imei) ? $d->xexun_imei : ''
                );
                break;
            }
        }
        
        wp_send_json_success(array(
            'session_id' => $session_id,
            'message' => 'Treningsøkt startet',
            'dog' => $dog_info
        ));
    }
    
    /**
     * Lagre GPS-punkt
     */
    public function save_gps_point() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        
        $session_id = intval($_POST['session_id']);
        $gps_data = $_POST['gps'];
        
        Blodspor_Training::save_gps_point($session_id, $gps_data);
        
        wp_send_json_success('GPS-punkt lagret');
    }
    
    /**
     * Avslutt treningsøkt
     */
    public function complete_session() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        
        $session_id = intval($_POST['session_id']);
        
        // Analyser økten
        $analysis = Blodspor_Analysis::analyze_session($session_id);
        
        // Hent evaluering fra bruker (hvis sendt)
        $found_bed = isset($_POST['found_bed']) ? intval($_POST['found_bed']) : null;
        $error_count = isset($_POST['error_count']) && $_POST['error_count'] !== '' ? intval($_POST['error_count']) : null;  // null = la AI estimere
        $rating = isset($_POST['rating']) ? intval($_POST['rating']) : null;
        $evaluation_notes = isset($_POST['evaluation_notes']) ? sanitize_textarea_field($_POST['evaluation_notes']) : '';
        
        // Oppdater økten med analyse-data og evaluering
        $analysis_data = array(
            'duration_minutes' => $analysis['duration'],
            'success_rate' => $analysis['accuracy'],
            'average_speed' => $analysis['average_speed'],
            'accuracy_percentage' => $analysis['accuracy'],
            'found_bed' => $found_bed,
            'error_count' => $error_count,  // null hvis bruker ikke fylte inn
            'rating' => $rating,
            'evaluation_notes' => $evaluation_notes
        );
        
        Blodspor_Training::complete_session($session_id, $analysis_data);
        
        // Generer AI-evaluering hvis aktivert
        $ai_evaluation = null;
        $gemini_enabled = get_option('blodspor_gemini_enabled', 0);
        
        if ($gemini_enabled && !empty(get_option('blodspor_gemini_api_key', ''))) {
            global $wpdb;
            $sessions_table = $wpdb->prefix . 'training_sessions';
            $dogs_table = $wpdb->prefix . 'dogs';
            
            $session_data = $wpdb->get_row($wpdb->prepare(
                "SELECT s.*, d.name as dog_name 
                FROM $sessions_table s
                LEFT JOIN $dogs_table d ON s.dog_id = d.id
                WHERE s.id = %d",
                $session_id
            ), ARRAY_A);
            
            $session_data['found_bed'] = $found_bed;
            $session_data['error_count'] = $error_count;
            $session_data['evaluation_notes'] = $evaluation_notes;
            
            $ai_result = Blodspor_Gemini::generate_evaluation($session_data, $analysis);
            
            if ($ai_result['success']) {
                $ai_evaluation = $ai_result['evaluation'];
                
                // Lagre AI-evaluering i databasen
                $wpdb->update(
                    $sessions_table,
                    array('ai_evaluation' => $ai_evaluation),
                    array('id' => $session_id),
                    array('%s'),
                    array('%d')
                );
                
                // Hvis bruker ikke fylte inn error_count, lagre Geminis estimat
                if ($error_count === null && isset($ai_result['estimated_errors'])) {
                    $wpdb->update(
                        $sessions_table,
                        array('error_count' => $ai_result['estimated_errors']),
                        array('id' => $session_id),
                        array('%d'),
                        array('%d')
                    );
                    $error_count = $ai_result['estimated_errors'];
                }
                
                // Oppdater rating hvis ikke satt manuelt
                if (empty($rating) && isset($ai_result['rating'])) {
                    $wpdb->update(
                        $sessions_table,
                        array('rating' => $ai_result['rating']),
                        array('id' => $session_id),
                        array('%d'),
                        array('%d')
                    );
                }
                
                // Legg til AI-evaluering i analyse-responsen
                $analysis['ai_evaluation'] = $ai_evaluation;
                $analysis['ai_rating'] = $ai_result['rating'];
                $analysis['ai_suggestions'] = $ai_result['suggestions'];
                $analysis['estimated_errors'] = $error_count;  // Vis estimat på frontend
            }
        }
        
        wp_send_json_success(array(
            'message' => 'Treningsøkt fullført',
            'analysis' => $analysis,
            'ai_evaluation' => $ai_evaluation
        ));
    }
    
    /**
     * Hent treningsøkter
     */
    public function get_sessions() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        
        $dog_id = intval($_POST['dog_id']);
        $sessions = Blodspor_Training::get_dog_sessions($dog_id);
        
        wp_send_json_success($sessions);
    }
    
    /**
     * Hent alle brukerens økter
     */
    public function get_user_sessions() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        
        $limit = isset($_POST['limit']) ? intval($_POST['limit']) : 10;
        $dog_id = isset($_POST['dog_id']) ? intval($_POST['dog_id']) : null;
        $sessions = Blodspor_Training::get_user_sessions($dog_id, $limit);
        
        wp_send_json_success($sessions);
    }

    /**
     * Hent kartdata for en økt (planlagt spor + faktisk GPS)
     */
    public function get_session_map() {
        check_ajax_referer('blodspor_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }

        $session_id = intval($_POST['session_id']);
        $user_id = get_current_user_id();

        global $wpdb;
        $sessions_table = $wpdb->prefix . 'training_sessions';

        // Sørg for at brukeren eier økten
        $session = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $sessions_table WHERE id = %d AND user_id = %d",
            $session_id,
            $user_id
        ));

        if (!$session) {
            wp_send_json_error('Økt ikke funnet');
        }

        // Faktisk GPS-rute
        $gps_points = Blodspor_Training::get_session_tracking($session_id);
        $gps = array_map(function($p) {
            return array(
                'lat' => floatval($p->latitude),
                'lng' => floatval($p->longitude),
                'time' => $p->timestamp,
                'speed' => isset($p->speed) ? floatval($p->speed) : null,
            );
        }, $gps_points);

        // Planlagt spor (trail) hvis tilgjengelig
        $planned = array();
        if (!empty($session->trail_id)) {
            $trail = Blodspor_Trail::get_trail_with_points($session->trail_id);
            if ($trail && !empty($trail->points)) {
                foreach ($trail->points as $point) {
                    $planned[] = array(
                        'lat' => floatval($point->latitude),
                        'lng' => floatval($point->longitude),
                        'type' => $point->point_type,
                        'description' => $point->description,
                    );
                }
            }
        }

        wp_send_json_success(array(
            'planned' => $planned,
            'gps' => $gps,
            'has_trail' => !empty($planned)
        ));
    }
    
    /**
     * Hent brukerstatistikk
     */
    public function get_user_stats() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        
        $dog_id = isset($_POST['dog_id']) ? intval($_POST['dog_id']) : null;
        $stats = Blodspor_Training::get_user_stats($dog_id);
        
        wp_send_json_success($stats);
    }
    
    /**
     * Analyser treningsøkt
     */
    public function analyze_session() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        
        $session_id = intval($_POST['session_id']);
        $report = Blodspor_Analysis::generate_session_report($session_id);
        
        wp_send_json_success($report);
    }
    
    /**
     * Hent analyse-data for en spesifikk økt
     */
    public function get_session_analysis() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        
        global $wpdb;
        $session_id = intval($_POST['session_id']);
        $user_id = get_current_user_id();
        
        $sessions_table = $wpdb->prefix . 'training_sessions';
        
        // Hent økten (sjekk at bruker eier den)
        $session = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $sessions_table WHERE id = %d AND user_id = %d",
            $session_id,
            $user_id
        ));
        
        if (!$session) {
            wp_send_json_error('Økt ikke funnet');
        }
        
        // Generer analyse-rapport
        $analysis = Blodspor_Analysis::generate_session_report($session_id);
        
        // Hvis analyse-data mangler, bruk fallback fra session
        if (!is_array($analysis) || empty($analysis)) {
            $analysis = array(
                'duration' => $session->duration_minutes ?? 0,
                'accuracy' => $session->accuracy_percentage ?? 0,
                'average_speed' => $session->average_speed ?? 0,
                'actual_length' => 0,
                'planned_length' => 0,
                'success_rate' => $session->success_rate ?? 0,
                'error_count' => $session->error_count ?? 0,
                'found_bed' => $session->found_bed,
            );
        } else {
            // Hvis analyse finnes, sikre at alle nødvendige felt er satt
            if (!isset($analysis['error_count'])) {
                $analysis['error_count'] = $session->error_count ?? 0;
            }
            if (!isset($analysis['found_bed'])) {
                $analysis['found_bed'] = $session->found_bed;
            }
            if (!isset($analysis['duration'])) {
                $analysis['duration'] = $session->duration_minutes ?? 0;
            }
        }
        
        // Legg til AI-evaluering og rating fra databasen
        $analysis['ai_evaluation'] = $session->ai_evaluation;
        $analysis['ai_rating'] = $session->ai_rating;
        
        wp_send_json_success($analysis);
    }
    
    /**
     * Hent treningsprogrammer
     */
    public function get_training_programs() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        
        $level = isset($_POST['level']) ? sanitize_text_field($_POST['level']) : null;
        $programs = Blodspor_Training::get_training_programs($level);
        
        wp_send_json_success($programs);
    }

    /**
     * Eksporter treningsøkter til CSV
     */
    public function export_sessions_csv() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        
        $sessions = Blodspor_Training::get_user_sessions(null, 1000); // Alle økter
        
        // Generer CSV
        $csv_output = "Dato;Hund;Spor;Varighet (min);Fant sårleie;Antall feil;Rating;Notater\n";
        
        foreach ($sessions as $session) {
            $date = date('d.m.Y H:i', strtotime($session->session_date));
            $dog_name = $session->dog_name ?: '-';
            $trail_name = $session->trail_name ?: 'Fritrening';
            $duration = $session->duration_minutes ?: '-';
            $found = $session->found_bed === '1' ? 'Ja' : ($session->found_bed === '0' ? 'Nei' : '-');
            $errors = $session->error_count ?: '0';
            $rating = $session->rating ? str_repeat('*', $session->rating) : '-';
            $notes = str_replace(array("\r", "\n", ";"), array(' ', ' ', ','), $session->evaluation_notes ?: '');
            
            $csv_output .= "$date;$dog_name;$trail_name;$duration;$found;$errors;$rating;$notes\n";
        }
        
        // Send CSV som fil
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="blodspor_treningslogg_' . date('Y-m-d') . '.csv"');
        echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel
        echo $csv_output;
        exit;
    }

    /**
     * Lagre/oppdater Web Push subscription for bruker
     */
    public function push_save_subscription() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        $user_id = get_current_user_id();
        $sub = isset($_POST['subscription']) ? wp_unslash($_POST['subscription']) : null;
        if (!is_array($sub) || empty($sub['endpoint'])) {
            wp_send_json_error('Ugyldig abonnement');
        }
        // Sanitize all incoming subscription fields before using them in SQL
        $endpoint = sanitize_text_field($sub['endpoint']);
        $p256dh = isset($sub['keys']['p256dh']) ? sanitize_text_field($sub['keys']['p256dh']) : null;
        $auth = isset($sub['keys']['auth']) ? sanitize_text_field($sub['keys']['auth']) : null;

        global $wpdb;
        $table = $wpdb->prefix . 'push_subscriptions';
        // Sjekk om finnes fra før
        $existing_id = $wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE user_id = %d AND endpoint = %s", $user_id, $endpoint));
        $data = array(
            'user_id' => $user_id,
            'endpoint' => $endpoint,
            'p256dh' => $p256dh,
            'auth' => $auth,
        );
        if ($existing_id) {
            $wpdb->update($table, $data, array('id' => $existing_id));
        } else {
            $wpdb->insert($table, $data);
        }
        wp_send_json_success('Abonnement lagret');
    }

    /**
     * Slett Web Push subscription
     */
    public function push_delete_subscription() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        $user_id = get_current_user_id();
        $endpoint = isset($_POST['endpoint']) ? sanitize_text_field(wp_unslash($_POST['endpoint'])) : '';
        if (!$endpoint || !is_string($endpoint)) {
            wp_send_json_error('Mangler endpoint');
        }
        global $wpdb;
        $table = $wpdb->prefix . 'push_subscriptions';
        // Bruk en eksplisitt prepare for å unngå SQL-injeksjon og sikre korrekt datatyper
        $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE user_id = %d AND endpoint = %s", $user_id, $endpoint));
        wp_send_json_success('Abonnement slettet');
    }
    
    /**
     * Test Gemini API-tilkobling
     */
    public function test_gemini_api() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in() || !current_user_can('manage_options')) {
            wp_send_json_error('Du må være administrator');
        }
        
        $result = Blodspor_Gemini::test_api_connection();
        
        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result['message']);
        }
    }
    
    /**
     * Generer AI-evaluering for en eksisterende økt
     */
    public function generate_ai_evaluation() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        
        $session_id = intval($_POST['session_id']);
        
        // Sjekk at økten tilhører brukeren
        global $wpdb;
        $sessions_table = $wpdb->prefix . 'training_sessions';
        $dogs_table = $wpdb->prefix . 'dogs';
        
        $session_data = $wpdb->get_row($wpdb->prepare(
            "SELECT s.*, d.name as dog_name 
            FROM $sessions_table s
            LEFT JOIN $dogs_table d ON s.dog_id = d.id
            WHERE s.id = %d AND s.user_id = %d",
            $session_id,
            get_current_user_id()
        ), ARRAY_A);
        
        if (!$session_data) {
            wp_send_json_error('Økt ikke funnet');
        }
        
        // Sjekk at Gemini er aktivert
        if (!get_option('blodspor_gemini_enabled', 0) || empty(get_option('blodspor_gemini_api_key', ''))) {
            wp_send_json_error('Gemini AI er ikke aktivert. Aktiver det i innstillingene.');
        }
        
        // Analyser økten hvis den ikke allerede er analysert
        $analysis = Blodspor_Analysis::analyze_session($session_id);
        
        if (isset($analysis['error'])) {
            // Hvis det er en fritrening uten planlagt spor, bruk grunnleggende data
            $analysis = array(
                'duration' => $session_data['duration_minutes'] ?? 0,
                'accuracy' => $session_data['accuracy_percentage'] ?? 0,
                'average_speed' => $session_data['average_speed'] ?? 0,
                'actual_length' => 0
            );
        }
        
        // Generer AI-evaluering
        $ai_result = Blodspor_Gemini::generate_evaluation($session_data, $analysis);
        
        if ($ai_result['success']) {
            // Lagre i databasen
            $ai_text = $ai_result['evaluation'];
            
            // Log lengde for debugging
            error_log('AI Evaluation Length: ' . strlen($ai_text) . ' tegn');
            error_log('AI Evaluation Start: ' . substr($ai_text, 0, 100) . '...');
            error_log('AI Evaluation End: ...' . substr($ai_text, -100));
            
            $update_result = $wpdb->update(
                $sessions_table,
                array('ai_evaluation' => $ai_text),
                array('id' => $session_id),
                array('%s'),
                array('%d')
            );
            
            // Debug logging
            error_log('AI Evaluation Update Result: ' . print_r($update_result, true));
            error_log('WPDB Error: ' . $wpdb->last_error);
            
            // Oppdater rating hvis ikke satt
            if (empty($session_data['rating']) && isset($ai_result['rating'])) {
                $wpdb->update(
                    $sessions_table,
                    array('ai_rating' => $ai_result['rating']),
                    array('id' => $session_id),
                    array('%d'),
                    array('%d')
                );
            }
            
            wp_send_json_success(array(
                'evaluation' => $ai_result['evaluation'],
                'rating' => $ai_result['rating'],
                'suggestions' => $ai_result['suggestions'],
                'length' => strlen($ai_text)
            ));
        } else {
            wp_send_json_error($ai_result['message']);
        }
    }
    
    /**
     * Kjør database-migrering (admin)
     */
    public function migrate_database() {
        check_ajax_referer('blodspor_migrate', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Du må være administrator');
        }
        
        try {
            Blodspor_Database::migrate_add_missing_columns();
            wp_send_json_success('Database-migrering fullført! Alle nødvendige kolonner er lagt til.');
        } catch (Exception $e) {
            wp_send_json_error('Feil ved migrering: ' . $e->getMessage());
        }
    }
    
    /**
     * Webhook for å motta data fra Xexun GPS-trackere
     * Publikt tilgjengelig endpoint - ingen autentisering
     */
    public function xexun_webhook() {
        // Få rå binær data fra request body
        $binary_data = file_get_contents('php://input');
        
        error_log('Xexun webhook: Received ' . strlen($binary_data) . ' bytes');
        error_log('Xexun webhook hex: ' . bin2hex(substr($binary_data, 0, 50)) . '...');
        
        if (empty($binary_data)) {
            error_log('Xexun webhook: No data received');
            status_header(400);
            echo 'No data received';
            exit;
        }
        
        // Parse melding fra Xexun-enhet
        $result = Blodspor_Xexun::parse_device_message($binary_data);
        
        if (!$result['success']) {
            error_log('Xexun parse error: ' . $result['message']);
            status_header(400);
            echo $result['message'];
            exit;
        }
        
        $data = $result['data'];
        
        // Logg mottatt data
        error_log('Xexun webhook received data from IMEI: ' . $data['imei']);
        
        // Finn hund basert på IMEI
        global $wpdb;
        $dogs_table = $wpdb->prefix . 'dogs';
        $dog = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $dogs_table WHERE xexun_imei = %s",
            $data['imei']
        ));
        
        if (!$dog) {
            error_log('Xexun: Unknown IMEI ' . $data['imei'] . ' - no matching dog found');
            // Send ACK likevel
            $ack = Blodspor_Xexun::generate_ack($data['imei'], $data['sequence_number']);
            status_header(200);
            header('Content-Type: application/octet-stream');
            echo $ack;
            exit;
        }
        
        error_log('Xexun: Found dog ' . $dog->name . ' (ID: ' . $dog->id . ') for IMEI ' . $data['imei']);
        
        // Finn aktiv treningsøkt for denne hunden
        $sessions_table = $wpdb->prefix . 'training_sessions';
        $active_session = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $sessions_table 
             WHERE dog_id = %d AND completed = 0 
             ORDER BY session_date DESC 
             LIMIT 1",
            $dog->id
        ));
        
        error_log('Xexun: Active session check - dog_id=' . $dog->id . ', found=' . ($active_session ? 'YES (ID ' . $active_session->id . ')' : 'NO'));
        error_log('Xexun: GPS data check - has_gps=' . ($data['gps'] ? 'YES' : 'NO') . ', valid=' . ($data['gps'] && $data['gps']['valid'] ? 'YES' : 'NO'));
        
        // Hvis GPS-data finnes og vi har en aktiv økt, lagre den
        if ($data['gps'] && $data['gps']['valid'] && $active_session) {
            $saved_id = Blodspor_Xexun::store_gps_data($active_session->id, $data['gps']);
            error_log('Xexun: Saved GPS data for session ' . $active_session->id . ' - insert_id=' . $saved_id);
        } else {
            error_log('Xexun: NOT saving GPS - gps=' . ($data['gps'] ? 'yes' : 'no') . ', valid=' . ($data['gps'] && $data['gps']['valid'] ? 'yes' : 'no') . ', session=' . ($active_session ? 'yes' : 'no'));
        }
        
        // Lagre status-data hvis tilgjengelig
        if ($data['status']) {
            update_post_meta($dog->id, '_xexun_last_status', json_encode($data['status']));
            update_post_meta($dog->id, '_xexun_last_update', current_time('mysql'));
        }
        
        // Håndter alarmer
        if ($data['alarm']) {
            error_log('Xexun alarm from ' . $dog->name . ': ' . $data['alarm']['alarm_name']);
            // TODO: Send push-notifikasjon til eier
        }
        
        // Send ACK tilbake til enheten
        $ack = Blodspor_Xexun::generate_ack($data['imei'], $data['sequence_number']);
        
        status_header(200);
        header('Content-Type: application/octet-stream');
        echo $ack;
        exit;
    }
    
    /**
     * Hent Xexun GPS-data for sanntid tracking på kartvisning
     */
    public function get_xexun_gps() {
        check_ajax_referer('blodspor_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Du må være innlogget');
        }
        
        $dog_id = intval($_POST['dog_id']);
        $last_id = intval($_POST['last_id']);
        
        if (!$dog_id) {
            wp_send_json_error('Ugyldig hund-ID');
        }
        
        global $wpdb;
        
        // Verify user owns this dog
        $dogs_table = $wpdb->prefix . 'dogs';
        $dog = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $dogs_table WHERE id = %d AND user_id = %d",
            $dog_id,
            get_current_user_id()
        ));
        
        if (!$dog) {
            wp_send_json_error('Du har ikke tilgang til denne hunden');
        }
        
        // Get new GPS points since last_id (join sessions to ensure dog match even if dog_id is null in tracking table)
        $gps_table = $wpdb->prefix . 'gps_tracking';
        $sessions_table = $wpdb->prefix . 'training_sessions';
        $gps_points = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT gt.id, gt.latitude, gt.longitude, gt.altitude, gt.speed, gt.heading, gt.accuracy, gt.timestamp
                 FROM $gps_table gt
                 LEFT JOIN $sessions_table ts ON ts.id = gt.session_id
                 WHERE (gt.dog_id = %d OR ts.dog_id = %d)
                 AND gt.source = 'xexun'
                 AND gt.id > %d
                 ORDER BY gt.id ASC
                 LIMIT 50",
                $dog_id,
                $dog_id,
                $last_id
            )
        );
        
        if (!$gps_points) {
            wp_send_json_success(array());
        }
        
        // Format response
        $formatted_points = array();
        foreach ($gps_points as $point) {
            $formatted_points[] = array(
                'id' => intval($point->id),
                'latitude' => floatval($point->latitude),
                'longitude' => floatval($point->longitude),
                'altitude' => floatval($point->altitude),
                'speed' => floatval($point->speed),
                'heading' => floatval($point->heading),
                'accuracy' => floatval($point->accuracy),
                'timestamp' => $point->timestamp
            );
        }
        
        wp_send_json_success($formatted_points);
    }

    /**
     * Returner siste Xexun debug-log (lagret i wp_options)
     */
    public function get_xexun_debug_log() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Access denied');
        }
        $log = get_option('blodspor_xexun_debug_log', array());
        if (!is_array($log)) {
            $log = array();
        }
        wp_send_json_success(array_reverse($log));
    }

    /**
     * Xexun portal JSON push handler (Data push address)
     * Forventer Content-Type: application/json
     */
    public function xexun_push_json() {
        $raw_body = file_get_contents('php://input');
        if (!$raw_body) {
            status_header(400);
            echo 'Missing body';
            exit;
        }

        $payload = json_decode($raw_body, true);
        if (!is_array($payload)) {
            status_header(400);
            echo 'Invalid JSON';
            exit;
        }

        // Portal kan sende ett objekt eller en liste av objekter
        $records = isset($payload[0]) && is_array($payload[0]) ? $payload : array($payload);

        global $wpdb;
        $dogs_table = $wpdb->prefix . 'dogs';
        $sessions_table = $wpdb->prefix . 'training_sessions';

        $saved = 0;
        $skipped = 0;

        foreach ($records as $rec) {
            $imei = isset($rec['imei']) ? sanitize_text_field($rec['imei']) : (isset($rec['IMEI']) ? sanitize_text_field($rec['IMEI']) : '');
            if (!$imei) {
                $skipped++;
                continue;
            }

            // Logging: hver mottatt datapakke fra portal
            $log_x = isset($rec['x']) ? $rec['x'] : null; // longitude when coordinate system is lat/lon
            $log_y = isset($rec['y']) ? $rec['y'] : null; // latitude when coordinate system is lat/lon
            $log_lat = isset($rec['lat']) ? $rec['lat'] : (isset($rec['latitude']) ? $rec['latitude'] : $log_y);
            $log_lon = isset($rec['lng']) ? $rec['lng'] : (isset($rec['lon']) ? $rec['lon'] : (isset($rec['longitude']) ? $rec['longitude'] : $log_x));
            $log_ts  = isset($rec['ts']) ? $rec['ts'] : (isset($rec['timestamp']) ? $rec['timestamp'] : time());
            $log_age = time() - (intval($log_ts > 2000000000 ? $log_ts / 1000 : $log_ts));
            self::xexun_log('Xexun JSON push: imei=' . $imei . ' lat=' . $log_lat . ' lon=' . $log_lon . ' ts=' . $log_ts . ' age_s=' . $log_age);

            $dog = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $dogs_table WHERE xexun_imei = %s",
                $imei
            ));

            if (!$dog) {
                self::xexun_log('Xexun JSON: Unknown IMEI ' . $imei);
                $skipped++;
                continue;
            }

            $active_session = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $sessions_table 
                 WHERE dog_id = %d AND completed = 0 
                 ORDER BY session_date DESC 
                 LIMIT 1",
                $dog->id
            ));

            if (!$active_session) {
                self::xexun_log('Xexun JSON: No active session for dog ' . $dog->id . ' (imei ' . $imei . ')');
                $skipped++;
                continue;
            }

            // Felt-navn fra portalen kan variere; støtt vanlige aliaser
            $x = isset($rec['x']) ? $rec['x'] : null; // longitude when coordinate system is lat/lon
            $y = isset($rec['y']) ? $rec['y'] : null; // latitude when coordinate system is lat/lon
            $lat = isset($rec['lat']) ? $rec['lat'] : (isset($rec['latitude']) ? $rec['latitude'] : $y);
            $lon = isset($rec['lng']) ? $rec['lng'] : (isset($rec['lon']) ? $rec['lon'] : (isset($rec['longitude']) ? $rec['longitude'] : $x));
            
            // Sjekk om lat/lon er tomme strenger eller null eller ikke-numeriske
            if (empty($lat) || empty($lon) || !is_numeric($lat) || !is_numeric($lon)) {
                self::xexun_log('Xexun JSON: Empty/invalid coordinates - imei=' . $imei . ' lat=' . var_export($lat, true) . ' lon=' . var_export($lon, true));
                $skipped++;
                continue;
            }

            $alt = isset($rec['alt']) ? $rec['alt'] : (isset($rec['altitude']) ? $rec['altitude'] : 0);
            $speed = isset($rec['speed']) ? $rec['speed'] : (isset($rec['spd']) ? $rec['spd'] : 0);
            $heading = isset($rec['heading']) ? $rec['heading'] : (isset($rec['dir']) ? $rec['dir'] : (isset($rec['course']) ? $rec['course'] : 0));
            $accuracy = isset($rec['accuracy']) ? $rec['accuracy'] : (isset($rec['acc']) ? $rec['acc'] : 10);
            $timestamp = isset($rec['ts']) ? $rec['ts'] : (isset($rec['timestamp']) ? $rec['timestamp'] : time());
            // Håndter millisekunder
            if ($timestamp > 2000000000) {
                $timestamp = intval($timestamp / 1000);
            }

            // Filtrer ut punkter som er for gamle (> 6 timer) eller for nye (> 1 time i fremtiden)
            $age_s = time() - $timestamp;
            if ($age_s > 21600) {
                self::xexun_log('Xexun JSON: Skipping old point (age_s=' . $age_s . ') imei=' . $imei);
                $skipped++;
                continue;
            }
            if ($age_s < -3600) {
                self::xexun_log('Xexun JSON: Skipping future point (age_s=' . $age_s . ') imei=' . $imei);
                $skipped++;
                continue;
            }

            $gps = array(
                'timestamp' => $timestamp,
                'datetime' => gmdate('Y-m-d H:i:s', $timestamp),
                'latitude' => floatval($lat),
                'longitude' => floatval($lon),
                'altitude' => floatval($alt),
                'accuracy' => floatval($accuracy),
                'speed' => floatval($speed),
                'angle' => floatval($heading),
                'valid' => true
            );

            $insert_id = Blodspor_Xexun::store_gps_data($active_session->id, $gps);
            if ($insert_id) {
                $saved++;
            } else {
                $skipped++;
            }
        }

        wp_send_json_success(array('saved' => $saved, 'skipped' => $skipped));
    }
}
