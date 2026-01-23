<?php
/**
 * Xexun Platform API Client
 * Henter GPS-data fra tracker.xexun.com portalen
 */

if (!defined('ABSPATH')) {
    exit;
}

class Blodspor_Xexun_Platform {
    
    private static $base_url = 'https://tracker.xexun.com';
    
    /**
     * Logg inn på Xexun-portalen og lagre session
     */
    public static function login($username, $password) {
        // Xexun bruker sannsynligvis standard login
        $url = self::$base_url . '/api/user/login';
        
        $response = wp_remote_post($url, array(
            'body' => json_encode(array(
                'account' => $username,
                'password' => $password
            )),
            'headers' => array(
                'Content-Type' => 'application/json',
                'Accept' => 'application/json'
            ),
            'timeout' => 30
        ));
        
        if (is_wp_error($response)) {
            error_log('Xexun login error: ' . $response->get_error_message());
            return array('success' => false, 'message' => $response->get_error_message());
        }
        
        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        error_log('Xexun login response: ' . $body);
        
        // Lagre token/session
        if (isset($data['token']) || isset($data['data']['token'])) {
            $token = $data['token'] ?? $data['data']['token'];
            update_option('blodspor_xexun_token', $token);
            update_option('blodspor_xexun_token_time', time());
            return array('success' => true, 'token' => $token);
        }
        
        // Prøv å lagre cookies
        $cookies = wp_remote_retrieve_cookies($response);
        if (!empty($cookies)) {
            update_option('blodspor_xexun_cookies', serialize($cookies));
            return array('success' => true, 'cookies' => true);
        }
        
        return array('success' => false, 'message' => 'Kunne ikke logge inn', 'response' => $body);
    }
    
    /**
     * Hent siste posisjon for en enhet
     */
    public static function get_latest_position($imei) {
        $token = get_option('blodspor_xexun_token');
        
        // Prøv forskjellige API-endepunkter
        $endpoints = array(
            '/api/device/lastLocation?imei=' . $imei,
            '/api/target/lastLocation?imei=' . $imei,
            '/api/position/last?imei=' . $imei
        );
        
        foreach ($endpoints as $endpoint) {
            $url = self::$base_url . $endpoint;
            
            $response = wp_remote_get($url, array(
                'headers' => array(
                    'Authorization' => 'Bearer ' . $token,
                    'Accept' => 'application/json'
                ),
                'timeout' => 30
            ));
            
            if (!is_wp_error($response)) {
                $code = wp_remote_retrieve_response_code($response);
                if ($code == 200) {
                    $body = json_decode(wp_remote_retrieve_body($response), true);
                    if ($body && !isset($body['error'])) {
                        return array('success' => true, 'data' => $body);
                    }
                }
            }
        }
        
        return array('success' => false, 'message' => 'Kunne ikke hente posisjon');
    }
    
    /**
     * Synkroniser GPS-data for aktive økter
     */
    public static function sync_active_sessions() {
        global $wpdb;
        
        // Finn alle aktive økter med Xexun GPS
        $dogs_table = $wpdb->prefix . 'dogs';
        $sessions_table = $wpdb->prefix . 'training_sessions';
        
        $active_sessions = $wpdb->get_results("
            SELECT s.id as session_id, s.session_date, d.id as dog_id, d.name as dog_name, d.xexun_imei
            FROM $sessions_table s
            JOIN $dogs_table d ON s.dog_id = d.id
            WHERE s.completed = 0 
            AND d.gps_source = 'xexun'
            AND d.xexun_imei IS NOT NULL
            AND d.xexun_imei != ''
        ");
        
        if (empty($active_sessions)) {
            return array('success' => true, 'message' => 'Ingen aktive Xexun-økter');
        }
        
        $synced = 0;
        foreach ($active_sessions as $session) {
            $result = self::get_latest_position($session->xexun_imei);
            
            if ($result['success'] && isset($result['data'])) {
                $gps = $result['data'];
                
                // Lagre GPS-punkt
                $tracking_table = $wpdb->prefix . 'gps_tracking';
                
                $latitude = $gps['latitude'] ?? $gps['lat'] ?? $gps['y'] ?? 0;
                $longitude = $gps['longitude'] ?? $gps['lng'] ?? $gps['lon'] ?? $gps['x'] ?? 0;

                $wpdb->insert($tracking_table, array(
                    'session_id' => $session->session_id,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'altitude' => $gps['altitude'] ?? 0,
                    'accuracy' => $gps['accuracy'] ?? 10,
                    'speed' => $gps['speed'] ?? 0,
                    'heading' => $gps['heading'] ?? $gps['course'] ?? 0,
                    'timestamp' => current_time('mysql'),
                    'source' => 'xexun'
                ));
                
                $synced++;
                error_log("Xexun sync: Saved GPS for session {$session->session_id} - {$session->dog_name}");
            }
        }
        
        return array('success' => true, 'synced' => $synced);
    }
}
