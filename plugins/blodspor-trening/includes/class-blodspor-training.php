<?php
/**
 * Håndterer treningsøkter og hunder
 */

if (!defined('ABSPATH')) {
    exit;
}

class Blodspor_Training {
    
    /**
     * Opprett ny hund
     */
    public static function create_dog($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'dogs';
        
        $dog_data = array(
            'user_id' => get_current_user_id(),
            'name' => sanitize_text_field($data['name']),
            'breed' => sanitize_text_field($data['breed']),
            'birth_date' => sanitize_text_field($data['birth_date']),
            'training_level' => sanitize_text_field($data['training_level']),
            'notes' => sanitize_textarea_field($data['notes']),
            'gps_source' => sanitize_text_field($data['gps_source'] ?? 'phone'),
            'xexun_imei' => sanitize_text_field($data['xexun_imei'] ?? '')
        );
        
        $wpdb->insert($table, $dog_data);
        return $wpdb->insert_id;
    }

    /**
     * Oppdater hund for gjeldende bruker
     */
    public static function update_dog($dog_id, $data) {
        global $wpdb;
        $table = $wpdb->prefix . 'dogs';

        $dog_id = intval($dog_id);
        $user_id = get_current_user_id();

        // Tillatbare felter
        $update_data = array(
            'name' => sanitize_text_field($data['name']),
            'breed' => sanitize_text_field($data['breed']),
            'birth_date' => sanitize_text_field($data['birth_date']),
            'training_level' => sanitize_text_field($data['training_level']),
            'notes' => sanitize_textarea_field($data['notes']),
            'gps_source' => sanitize_text_field($data['gps_source'] ?? 'phone'),
            'xexun_imei' => sanitize_text_field($data['xexun_imei'] ?? '')
        );

        // Oppdater kun hvis hunden tilhører brukeren
        $updated = $wpdb->update(
            $table,
            $update_data,
            array('id' => $dog_id, 'user_id' => $user_id)
        );

        return $updated !== false;
    }

    /**
     * Slett hund for gjeldende bruker
     */
    public static function delete_dog($dog_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'dogs';

        $dog_id = intval($dog_id);
        $user_id = get_current_user_id();

        $deleted = $wpdb->delete(
            $table,
            array('id' => $dog_id, 'user_id' => $user_id)
        );

        return $deleted !== false && $deleted > 0;
    }
    
    /**
     * Hent brukerens hunder
     */
    public static function get_user_dogs($user_id = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'dogs';
        
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        $dogs = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE user_id = %d ORDER BY created_at DESC",
            $user_id
        ));
        
        return $dogs;
    }
    
    /**
     * Start ny treningsøkt
     */
    public static function start_session($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'training_sessions';
        
        $session_data = array(
            'user_id' => get_current_user_id(),
            'dog_id' => intval($data['dog_id']),
            'trail_id' => isset($data['trail_id']) ? intval($data['trail_id']) : null,
            'session_date' => current_time('mysql'),
            'notes' => sanitize_textarea_field($data['notes'])
        );
        
        $wpdb->insert($table, $session_data);
        return $wpdb->insert_id;
    }
    
    /**
     * Lagre GPS tracking punkt
     */
    public static function save_gps_point($session_id, $gps_data) {
        global $wpdb;
        $table = $wpdb->prefix . 'gps_tracking';

        // Hent hund-id for sesjonen slik at vi kan filtrere på hund senere
        $sessions_table = $wpdb->prefix . 'training_sessions';
        $dog_id = $wpdb->get_var($wpdb->prepare(
            "SELECT dog_id FROM $sessions_table WHERE id = %d",
            $session_id
        ));
        
        $point_data = array(
            'session_id' => intval($session_id),
            'dog_id' => $dog_id ? intval($dog_id) : null,
            'timestamp' => current_time('mysql'),
            'latitude' => floatval($gps_data['latitude']),
            'longitude' => floatval($gps_data['longitude']),
            'altitude' => isset($gps_data['altitude']) ? floatval($gps_data['altitude']) : null,
            'accuracy' => isset($gps_data['accuracy']) ? floatval($gps_data['accuracy']) : null,
            'speed' => isset($gps_data['speed']) ? floatval($gps_data['speed']) : null,
            'heading' => isset($gps_data['heading']) ? floatval($gps_data['heading']) : null,
            'source' => 'phone'
        );
        
        $wpdb->insert($table, $point_data);
        return $wpdb->insert_id;
    }
    
    /**
     * Avslutt treningsøkt med analyse
     */
    public static function complete_session($session_id, $analysis_data) {
        global $wpdb;
        $table = $wpdb->prefix . 'training_sessions';
        
        $update_data = array(
            'completed' => 1,
            'duration_minutes' => intval($analysis_data['duration_minutes']),
            'success_rate' => floatval($analysis_data['success_rate']),
            'average_speed' => floatval($analysis_data['average_speed']),
            'accuracy_percentage' => floatval($analysis_data['accuracy_percentage'])
        );
        
        // Legg til evalueringsdata hvis tilgjengelig
        if (isset($analysis_data['found_bed'])) {
            $update_data['found_bed'] = intval($analysis_data['found_bed']);
        }
        if (isset($analysis_data['error_count'])) {
            $update_data['error_count'] = intval($analysis_data['error_count']);
        }
        if (isset($analysis_data['rating'])) {
            $update_data['rating'] = intval($analysis_data['rating']);
        }
        if (isset($analysis_data['evaluation_notes'])) {
            $update_data['evaluation_notes'] = sanitize_textarea_field($analysis_data['evaluation_notes']);
        }
        
        $wpdb->update(
            $table,
            $update_data,
            array('id' => $session_id)
        );
        
        return true;
    }
    
    /**
     * Hent treningsøkter for en hund
     */
    public static function get_dog_sessions($dog_id, $limit = 20) {
        global $wpdb;
        $table = $wpdb->prefix . 'training_sessions';
        
        $sessions = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table 
            WHERE dog_id = %d 
            ORDER BY session_date DESC 
            LIMIT %d",
            $dog_id,
            $limit
        ));
        
        return $sessions;
    }
    
    /**
     * Hent alle treningsøkter for en bruker
     */
    public static function get_user_sessions($dog_id = null, $limit = 20, $user_id = null) {
        global $wpdb;
        $sessions_table = $wpdb->prefix . 'training_sessions';
        $dogs_table = $wpdb->prefix . 'dogs';
        $trails_table = $wpdb->prefix . 'trails';
        
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        $query = "SELECT s.*, d.name as dog_name, t.name as trail_name 
                  FROM $sessions_table s
                  LEFT JOIN $dogs_table d ON s.dog_id = d.id
                  LEFT JOIN $trails_table t ON s.trail_id = t.id
                  WHERE s.user_id = %d";
        
        $params = array($user_id);
        
        if ($dog_id) {
            $query .= " AND s.dog_id = %d";
            $params[] = $dog_id;
        }
        
        $query .= " ORDER BY s.session_date DESC LIMIT %d";
        $params[] = $limit;
        
        $sessions = $wpdb->get_results($wpdb->prepare($query, ...$params));
        
        return $sessions;
    }
    
    /**
     * Hent statistikk for bruker
     */
    public static function get_user_stats($dog_id = null, $user_id = null) {
        global $wpdb;
        $sessions_table = $wpdb->prefix . 'training_sessions';
        $trails_table = $wpdb->prefix . 'trails';
        $dogs_table = $wpdb->prefix . 'dogs';
        $gps_table = $wpdb->prefix . 'gps_tracking';
        
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        // Totalt antall økter
        $query = "SELECT COUNT(*) FROM $sessions_table WHERE user_id = %d AND completed = 1";
        $params = array($user_id);
        
        if ($dog_id) {
            $query .= " AND dog_id = %d";
            $params[] = $dog_id;
        }
        
        $total_sessions = $wpdb->get_var($wpdb->prepare($query, ...$params));
        
        // Beregn total distanse fra GPS tracking
        $sessions_query = "SELECT id FROM $sessions_table WHERE user_id = %d AND completed = 1";
        $sessions_params = array($user_id);
        
        if ($dog_id) {
            $sessions_query .= " AND dog_id = %d";
            $sessions_params[] = $dog_id;
        }
        
        $sessions = $wpdb->get_results($wpdb->prepare($sessions_query, ...$sessions_params));
        
        $total_distance = 0;
        foreach ($sessions as $session) {
            $points = self::get_session_tracking($session->id);
            if (count($points) > 1) {
                for ($i = 1; $i < count($points); $i++) {
                    $total_distance += self::calculate_distance(
                        $points[$i-1]->latitude, $points[$i-1]->longitude,
                        $points[$i]->latitude, $points[$i]->longitude
                    );
                }
            }
        }
        
        // Suksessrate (økter med found_bed = 1)
        $success_query = "SELECT COUNT(*) FROM $sessions_table WHERE user_id = %d AND completed = 1 AND found_bed = 1";
        $success_params = array($user_id);
        
        if ($dog_id) {
            $success_query .= " AND dog_id = %d";
            $success_params[] = $dog_id;
        }
        
        $successful = $wpdb->get_var($wpdb->prepare($success_query, ...$success_params));
        
        $success_rate = $total_sessions > 0 ? round(($successful / $total_sessions) * 100) : 0;
        
        // Gjennomsnittlig varighet
        $avg_query = "SELECT AVG(duration_minutes) FROM $sessions_table WHERE user_id = %d AND completed = 1 AND duration_minutes > 0";
        $avg_params = array($user_id);
        
        if ($dog_id) {
            $avg_query .= " AND dog_id = %d";
            $avg_params[] = $dog_id;
        }
        
        $avg_duration = $wpdb->get_var($wpdb->prepare($avg_query, ...$avg_params));
        
        return array(
            'total_sessions' => intval($total_sessions),
            'total_distance' => round($total_distance),
            'success_rate' => $success_rate,
            'average_duration' => round($avg_duration ?: 0)
        );
    }
    
    /**
     * Beregn distanse mellom to GPS-punkter (i meter)
     */
    private static function calculate_distance($lat1, $lon1, $lat2, $lon2) {
        $earth_radius = 6371000; // meter
        
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        
        $a = sin($dLat/2) * sin($dLat/2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon/2) * sin($dLon/2);
        
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        $distance = $earth_radius * $c;
        
        return $distance;
    }
    
    /**
     * Hent GPS-tracking for en økt
     */
    public static function get_session_tracking($session_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'gps_tracking';
        
        $tracking = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table 
            WHERE session_id = %d 
            ORDER BY timestamp ASC",
            $session_id
        ));
        
        return $tracking;
    }
    
    /**
     * Hent anbefalte treningsprogrammer basert på nivå
     */
    public static function get_training_programs($level = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'training_programs';
        
        if ($level) {
            $programs = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM $table WHERE level = %s ORDER BY week_number ASC",
                $level
            ));
        } else {
            $programs = $wpdb->get_results(
                "SELECT * FROM $table ORDER BY FIELD(level, 'beginner','intermediate','advanced'), week_number ASC"
            );
        }
        
        return $programs;
    }
}
