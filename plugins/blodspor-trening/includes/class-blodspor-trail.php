<?php
/**
 * Håndterer spor (trails) - planlegging og lagring
 */

if (!defined('ABSPATH')) {
    exit;
}

class Blodspor_Trail {
    
    /**
     * Opprett nytt spor
     */
    public static function create_trail($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'trails';
        
        $trail_data = array(
            'user_id' => get_current_user_id(),
            'name' => sanitize_text_field($data['name']),
            'description' => sanitize_textarea_field($data['description']),
            'length_meters' => intval($data['length_meters']),
            'difficulty' => sanitize_text_field($data['difficulty']),
            'terrain_type' => sanitize_text_field($data['terrain_type']),
            'age_hours' => intval($data['age_hours']),
            'blood_amount_ml' => intval($data['blood_amount_ml']),
            'wind_direction' => sanitize_text_field($data['wind_direction']),
            'temperature' => floatval($data['temperature']),
            'weather_conditions' => sanitize_text_field($data['weather_conditions']),
            'notes' => sanitize_textarea_field($data['notes'])
        );

        // Optional desired age and alarm scheduling
        if (isset($data['desired_age_hours']) && $data['desired_age_hours'] !== '') {
            $desired = intval($data['desired_age_hours']);
            $trail_data['desired_age_hours'] = $desired;
            // Compute alarm_at using WordPress current time in site timezone
            $now_ts = current_time('timestamp');
            $alarm_ts = $now_ts + ($desired * 3600);
            $trail_data['alarm_at'] = date('Y-m-d H:i:s', $alarm_ts);
        }
        
        $wpdb->insert($table, $trail_data);
        $trail_id = $wpdb->insert_id;

        if (!empty($trail_data['desired_age_hours'])) {
            self::schedule_alarm($trail_id, intval($trail_data['desired_age_hours']));
        }

        return $trail_id;
    }
    
    /**
     * Lagre GPS-punkter for et spor
     */
    public static function save_trail_points($trail_id, $points) {
        global $wpdb;
        $table = $wpdb->prefix . 'trail_points';
        
        // Slett eksisterende punkter
        $wpdb->delete($table, array('trail_id' => $trail_id));
        
        // Sett inn nye punkter
        foreach ($points as $index => $point) {
            $wpdb->insert($table, array(
                'trail_id' => $trail_id,
                'point_order' => $index,
                'latitude' => floatval($point['lat']),
                'longitude' => floatval($point['lng']),
                'altitude' => isset($point['alt']) ? floatval($point['alt']) : null,
                'point_type' => sanitize_text_field($point['type']),
                'description' => sanitize_text_field($point['description'])
            ));
        }
        
        return true;
    }
    
    /**
     * Hent spor for bruker
     */
    public static function get_user_trails($user_id = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'trails';
        
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        $trails = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE user_id = %d ORDER BY created_at DESC",
            $user_id
        ));
        
        return $trails;
    }
    
    /**
     * Hent enkelt spor med GPS-punkter
     */
    public static function get_trail_with_points($trail_id) {
        global $wpdb;
        $trails_table = $wpdb->prefix . 'trails';
        $points_table = $wpdb->prefix . 'trail_points';
        
        $trail = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $trails_table WHERE id = %d",
            $trail_id
        ));
        
        if ($trail) {
            $points = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM $points_table WHERE trail_id = %d ORDER BY point_order ASC",
                $trail_id
            ));
            
            $trail->points = $points;
        }
        
        return $trail;
    }
    
    /**
     * Slett spor
     */
    public static function delete_trail($trail_id, $user_id = null) {
        global $wpdb;
        
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        // Verifiser eierskap
        $trails_table = $wpdb->prefix . 'trails';
        $owner = $wpdb->get_var($wpdb->prepare(
            "SELECT user_id FROM $trails_table WHERE id = %d",
            $trail_id
        ));
        
        if ($owner != $user_id && !current_user_can('manage_options')) {
            return false;
        }
        
        // Slett punkter
        $points_table = $wpdb->prefix . 'trail_points';
        $wpdb->delete($points_table, array('trail_id' => $trail_id));
        
        // Slett spor
        $wpdb->delete($trails_table, array('id' => $trail_id));
        
        return true;
    }
    
    /**
     * Beregn faktisk lengde fra GPS-punkter
     */
    public static function calculate_trail_length($points) {
        $total_distance = 0;
        
        for ($i = 0; $i < count($points) - 1; $i++) {
            $total_distance += self::haversine_distance(
                $points[$i]['lat'],
                $points[$i]['lng'],
                $points[$i + 1]['lat'],
                $points[$i + 1]['lng']
            );
        }
        
        return round($total_distance);
    }
    
    /**
     * Beregn distanse mellom to GPS-punkter (Haversine formula)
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
     * Planlegg alarm via WP-Cron når spor når ønsket alder
     */
    public static function schedule_alarm($trail_id, $desired_hours) {
        if (!$trail_id || !$desired_hours) return;

        $timestamp = current_time('timestamp') + ($desired_hours * 3600);
        // Unik event med argument trail_id
        if (!wp_next_scheduled('blodspor_trail_alarm', array($trail_id))) {
            wp_schedule_single_event($timestamp, 'blodspor_trail_alarm', array($trail_id));
        }
    }

    /**
     * Håndter alarm: send e-post og marker som sendt
     */
    public static function handle_trail_alarm($trail_id) {
        global $wpdb;
        $trails_table = $wpdb->prefix . 'trails';
        $trail = $wpdb->get_row($wpdb->prepare("SELECT * FROM $trails_table WHERE id = %d", $trail_id));
        if (!$trail) return;

        // Unngå dobbeltsending
        if (!empty($trail->alarm_sent)) return;

        $user = get_userdata($trail->user_id);
        if ($user && !empty($user->user_email)) {
            $subject = sprintf('Blodspor-klart: %s har nådd %d timer', $trail->name, intval($trail->desired_age_hours));
            $message = sprintf(
                "Hei %s,\n\nSpor '%s' er nå ca. %d timer gammelt og klart for bruk.\n\nLengde: %d m\nØnsket alder: %d t\nOpprettet: %s\n\nLykke til med treningen!\n",
                $user->display_name,
                $trail->name,
                intval($trail->desired_age_hours),
                intval($trail->length_meters),
                intval($trail->desired_age_hours),
                $trail->created_at
            );
            // Send e-post
            wp_mail($user->user_email, $subject, $message);
        }

        // Send push-varsling til brukerens abonnementer (best effort)
        self::send_push_notifications($trail);

        // Marker som sendt (for e-post/push)
        $wpdb->update(
            $trails_table,
            array('alarm_sent' => 1),
            array('id' => $trail_id)
        );
    }

    /**
     * Send Web Push varsler til alle brukerens abonnementer
     */
    private static function send_push_notifications($trail) {
        $publicKey = get_option('blodspor_vapid_public');
        $privateKey = get_option('blodspor_vapid_private');
        if (!$publicKey || !$privateKey) return; // Ikke konfigurert

        global $wpdb;
        $subs_table = $wpdb->prefix . 'push_subscriptions';
        $subs = $wpdb->get_results($wpdb->prepare("SELECT * FROM $subs_table WHERE user_id = %d", $trail->user_id));
        if (!$subs) return;

        foreach ($subs as $sub) {
            self::send_push_no_payload($sub->endpoint, $publicKey, $privateKey, array(
                'title' => 'Sporalarm klart',
                'body' => sprintf("Spor '%s' er nå %d timer gammelt og klart.", $trail->name, intval($trail->desired_age_hours)),
                'data' => array('url' => home_url('/blodspor-spor'))
            ));
        }
    }

    /**
     * Send push uten payload (service worker viser standard melding), med VAPID auth
     */
    private static function send_push_no_payload($endpoint, $vapidPublic, $vapidPrivate, $payload = null) {
        // Best practice er å sende payload, men for enkelhet bruker vi tom body.
        $aud = self::vapid_audience_from_endpoint($endpoint);
        if (!$aud) return false;

        $jwt = self::vapid_jwt($aud, $vapidPublic, $vapidPrivate);
        if (!$jwt) return false;

        $headers = array(
            'TTL: 2419200',
            'Authorization: WebPush ' . $jwt,
            'Crypto-Key: p256ecdsa=' . self::base64url($vapidPublic)
        );

        $context = stream_context_create(array(
            'http' => array(
                'method' => 'POST',
                'ignore_errors' => true,
                'header' => implode("\r\n", $headers),
                'content' => $payload ? json_encode($payload) : ''
            )
        ));

        @file_get_contents($endpoint, false, $context);
        return true;
    }

    private static function vapid_audience_from_endpoint($endpoint) {
        $parts = parse_url($endpoint);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) return null;
        $aud = $parts['scheme'] . '://' . $parts['host'];
        if (!empty($parts['port'])) $aud .= ':' . $parts['port'];
        return $aud;
    }

    private static function vapid_jwt($aud, $publicKey, $privateKey) {
        $header = array('typ' => 'JWT', 'alg' => 'ES256');
        $claims = array(
            'aud' => $aud,
            'exp' => time() + 12 * 60 * 60,
            'sub' => 'mailto:' . get_bloginfo('admin_email')
        );
        $segments = array(
            self::base64url(json_encode($header)),
            self::base64url(json_encode($claims))
        );
        $signing_input = implode('.', $segments);

        // Last privat nøkkel (PEM) og signer ES256
        $pkey = openssl_pkey_get_private($privateKey);
        if (!$pkey) return null;
        $signature = '';
        $ok = openssl_sign($signing_input, $signature, $pkey, 'sha256');
        openssl_pkey_free($pkey);
        if (!$ok) return null;
        $segments[] = self::base64url($signature);
        return implode('.', $segments);
    }

    private static function base64url($data) {
        $b64 = is_string($data) ? base64_encode($data) : base64_encode($data);
        return rtrim(strtr($b64, '+/', '-_'), '=');
    }

    /**
     * Oppdater alarm for et spor (angi ønsket alder i timer)
     */
    public static function update_trail_alarm($trail_id, $desired_hours) {
        global $wpdb;
        $trails_table = $wpdb->prefix . 'trails';
        $trail = $wpdb->get_row($wpdb->prepare("SELECT user_id FROM $trails_table WHERE id = %d", $trail_id));
        if (!$trail) return false;
        if ($trail->user_id != get_current_user_id() && !current_user_can('manage_options')) return false;

        $desired = intval($desired_hours);
        $now_ts = current_time('timestamp');
        $alarm_ts = $now_ts + ($desired * 3600);
        $wpdb->update(
            $trails_table,
            array(
                'desired_age_hours' => $desired,
                'alarm_at' => date('Y-m-d H:i:s', $alarm_ts),
                'alarm_sent' => 0
            ),
            array('id' => $trail_id)
        );

        // Fjern tidligere planlagte eventer for dette sporet og planlegg ny
        self::cancel_trail_alarm($trail_id);
        self::schedule_alarm($trail_id, $desired);
        return true;
    }

    /**
     * Avbryt alarm for et spor
     */
    public static function cancel_trail_alarm($trail_id) {
        // Avplanlegg cron for dette trail_id
        $timestamp = wp_next_scheduled('blodspor_trail_alarm', array($trail_id));
        if ($timestamp) {
            wp_unschedule_event($timestamp, 'blodspor_trail_alarm', array($trail_id));
        }

        global $wpdb;
        $trails_table = $wpdb->prefix . 'trails';
        $wpdb->update(
            $trails_table,
            array('desired_age_hours' => null, 'alarm_at' => null, 'alarm_sent' => 0),
            array('id' => $trail_id)
        );
        return true;
    }
}
