<?php
/**
 * Analyse av treningsøkter - sammenligning av planlagt vs faktisk spor
 */

if (!defined('ABSPATH')) {
    exit;
}

class Blodspor_Analysis {
    
    /**
     * Analyser en treningsøkt mot planlagt spor
     */
    public static function analyze_session($session_id) {
        global $wpdb;
        
        // Hent økt-data
        $sessions_table = $wpdb->prefix . 'training_sessions';
        $session = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $sessions_table WHERE id = %d",
            $session_id
        ));
        
        if (!$session || !$session->trail_id) {
            return array('error' => 'Session eller trail ikke funnet');
        }
        
        // Hent planlagt spor
        $planned_trail = Blodspor_Trail::get_trail_with_points($session->trail_id);
        
        // Hent faktisk GPS-tracking
        $actual_tracking = Blodspor_Training::get_session_tracking($session_id);
        
        // Utfør analyse
        $analysis = array(
            'session_id' => $session_id,
            'planned_length' => $planned_trail->length_meters,
            'actual_length' => self::calculate_actual_distance($actual_tracking),
            'accuracy' => self::calculate_accuracy($planned_trail->points, $actual_tracking),
            'average_speed' => self::calculate_average_speed($actual_tracking),
            'duration' => self::calculate_duration($actual_tracking),
            'deviation_points' => self::find_deviation_points($planned_trail->points, $actual_tracking),
            'speed_variations' => self::analyze_speed_variations($actual_tracking)
        );
        
        return $analysis;
    }
    
    /**
     * Beregn faktisk distanse fra GPS-tracking
     */
    private static function calculate_actual_distance($tracking) {
        if (empty($tracking) || count($tracking) < 2) {
            return 0;
        }
        
        $total_distance = 0;
        
        for ($i = 0; $i < count($tracking) - 1; $i++) {
            $total_distance += self::haversine_distance(
                $tracking[$i]->latitude,
                $tracking[$i]->longitude,
                $tracking[$i + 1]->latitude,
                $tracking[$i + 1]->longitude
            );
        }
        
        return round($total_distance);
    }
    
    /**
     * Beregn nøyaktighet - hvor nært faktisk spor følger planlagt spor
     */
    private static function calculate_accuracy($planned_points, $actual_tracking) {
        if (empty($planned_points) || empty($actual_tracking)) {
            return 0;
        }
        
        $total_deviation = 0;
        $comparison_count = 0;
        
        // For hvert faktisk punkt, finn nærmeste planlagte punkt
        foreach ($actual_tracking as $actual_point) {
            $min_distance = PHP_FLOAT_MAX;
            
            foreach ($planned_points as $planned_point) {
                $distance = self::haversine_distance(
                    $actual_point->latitude,
                    $actual_point->longitude,
                    $planned_point->latitude,
                    $planned_point->longitude
                );
                
                if ($distance < $min_distance) {
                    $min_distance = $distance;
                }
            }
            
            $total_deviation += $min_distance;
            $comparison_count++;
        }
        
        $average_deviation = $total_deviation / $comparison_count;
        
        // Konverter til prosent (100% = perfekt, 0m avvik)
        // Antar at 10m avvik = 90%, 20m = 80%, osv
        $accuracy_percentage = max(0, 100 - ($average_deviation / 2));
        
        return round($accuracy_percentage, 2);
    }
    
    /**
     * Beregn gjennomsnittlig hastighet (m/s)
     */
    private static function calculate_average_speed($tracking) {
        if (empty($tracking)) {
            return 0;
        }
        
        $speeds = array();
        
        foreach ($tracking as $point) {
            if ($point->speed !== null && $point->speed > 0) {
                $speeds[] = $point->speed;
            }
        }
        
        if (empty($speeds)) {
            // Beregn fra distanse og tid
            if (count($tracking) < 2) {
                return 0;
            }
            
            $total_distance = self::calculate_actual_distance($tracking);
            $duration_seconds = self::calculate_duration_seconds($tracking);
            
            if ($duration_seconds > 0) {
                return round($total_distance / $duration_seconds, 2);
            }
            
            return 0;
        }
        
        return round(array_sum($speeds) / count($speeds), 2);
    }
    
    /**
     * Beregn varighet i minutter
     */
    private static function calculate_duration($tracking) {
        return round(self::calculate_duration_seconds($tracking) / 60, 2);
    }
    
    /**
     * Beregn varighet i sekunder
     */
    private static function calculate_duration_seconds($tracking) {
        if (empty($tracking) || count($tracking) < 2) {
            return 0;
        }
        
        $start = strtotime($tracking[0]->timestamp);
        $end = strtotime($tracking[count($tracking) - 1]->timestamp);
        
        return $end - $start;
    }
    
    /**
     * Finn punkter der hunden avvek betydelig fra sporet
     */
    private static function find_deviation_points($planned_points, $actual_tracking, $threshold = 10) {
        $deviations = array();
        
        foreach ($actual_tracking as $actual_point) {
            $min_distance = PHP_FLOAT_MAX;
            $nearest_planned = null;
            
            foreach ($planned_points as $planned_point) {
                $distance = self::haversine_distance(
                    $actual_point->latitude,
                    $actual_point->longitude,
                    $planned_point->latitude,
                    $planned_point->longitude
                );
                
                if ($distance < $min_distance) {
                    $min_distance = $distance;
                    $nearest_planned = $planned_point;
                }
            }
            
            // Hvis avviket er over terskel, registrer det
            if ($min_distance > $threshold) {
                $deviations[] = array(
                    'timestamp' => $actual_point->timestamp,
                    'latitude' => $actual_point->latitude,
                    'longitude' => $actual_point->longitude,
                    'deviation_meters' => round($min_distance, 2),
                    'nearest_planned' => $nearest_planned
                );
            }
        }
        
        return $deviations;
    }
    
    /**
     * Analyser hastighetsvariationer
     */
    private static function analyze_speed_variations($tracking) {
        $speeds = array();
        
        foreach ($tracking as $point) {
            if ($point->speed !== null) {
                $speeds[] = $point->speed;
            }
        }
        
        if (empty($speeds)) {
            return array(
                'min' => 0,
                'max' => 0,
                'average' => 0,
                'variance' => 0
            );
        }
        
        $min_speed = min($speeds);
        $max_speed = max($speeds);
        $avg_speed = array_sum($speeds) / count($speeds);
        
        // Beregn varians
        $variance = 0;
        foreach ($speeds as $speed) {
            $variance += pow($speed - $avg_speed, 2);
        }
        $variance = $variance / count($speeds);
        
        return array(
            'min' => round($min_speed, 2),
            'max' => round($max_speed, 2),
            'average' => round($avg_speed, 2),
            'variance' => round($variance, 2),
            'standard_deviation' => round(sqrt($variance), 2)
        );
    }
    
    /**
     * Haversine formula for å beregne distanse mellom GPS-punkter
     */
    private static function haversine_distance($lat1, $lon1, $lat2, $lon2) {
        $earth_radius = 6371000; // meter
        
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        
        return $earth_radius * $c;
    }
    
    /**
     * Generer rapport for treningsøkt
     */
    public static function generate_session_report($session_id) {
        $analysis = self::analyze_session($session_id);
        
        if (isset($analysis['error'])) {
            return $analysis;
        }
        
        $report = array(
            'sammendrag' => array(
                'Planlagt lengde' => $analysis['planned_length'] . ' meter',
                'Faktisk lengde' => $analysis['actual_length'] . ' meter',
                'Nøyaktighet' => $analysis['accuracy'] . '%',
                'Gjennomsnittlig hastighet' => $analysis['average_speed'] . ' m/s',
                'Varighet' => $analysis['duration'] . ' minutter'
            ),
            'hastighetsanalyse' => $analysis['speed_variations'],
            'avvik' => array(
                'antall_avvik' => count($analysis['deviation_points']),
                'avvikspunkter' => $analysis['deviation_points']
            ),
            'evaluering' => self::generate_evaluation($analysis)
        );
        
        return $report;
    }
    
    /**
     * Generer evaluering basert på analyse
     */
    private static function generate_evaluation($analysis) {
        $evaluation = array();
        
        // Evaluer nøyaktighet
        if ($analysis['accuracy'] >= 90) {
            $evaluation[] = '✓ Utmerket nøyaktighet! Hunden holder seg godt til sporet.';
        } elseif ($analysis['accuracy'] >= 75) {
            $evaluation[] = '○ God nøyaktighet, men det er rom for forbedring.';
        } else {
            $evaluation[] = '✗ Lav nøyaktighet. Fokuser på å holde hunden til sporet.';
        }
        
        // Evaluer hastighet
        $speed = $analysis['speed_variations']['average'];
        if ($speed > 0.5 && $speed < 1.5) {
            $evaluation[] = '✓ Bra tempo. Hunden tar seg god tid til å lukte.';
        } elseif ($speed >= 1.5) {
            $evaluation[] = '○ For høy hastighet. Hunden bør arbeide roligere.';
        } else {
            $evaluation[] = '○ Lav hastighet. Hunden kan trenge mer selvtillit.';
        }
        
        // Evaluer avvik
        $deviations = count($analysis['deviation_points']);
        if ($deviations === 0) {
            $evaluation[] = '✓ Ingen betydelige avvik fra sporet!';
        } elseif ($deviations <= 3) {
            $evaluation[] = '○ Noen få avvik. Fortsett å jobbe med spornøyhet.';
        } else {
            $evaluation[] = '✗ Mange avvik. Vurder kortere spor eller mer trening på grunnleggende sporarb eid.';
        }
        
        return $evaluation;
    }
}
