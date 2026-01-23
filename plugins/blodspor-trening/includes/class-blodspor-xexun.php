<?php
/**
 * Xexun GPS Tracker API Integration
 * Handles communication with Xexun GPS collars for dog tracking
 */

if (!defined('ABSPATH')) {
    exit;
}

class Blodspor_Xexun {
    
    private static $server_host = 'p.xexun.com';
    private static $server_port = 8899;
    
    // Protocol constants
    const HEADER_FLAG = 0xFC;
    const END_FLAG = 0xCF;
    const MSG_TYPE_DATA = 0x20;
    const MSG_TYPE_COMMAND = 0x21;
    
    // Message IDs
    const MSG_GPS = 0x64;       // 100
    const MSG_WIFI = 0x65;      // 101
    const MSG_LBS_STATION = 0x66; // 102
    const MSG_LBS_LOCATION = 0x67; // 103
    const MSG_BEACON = 0x68;    // 104
    const MSG_ALARM = 0x69;     // 105
    const MSG_STATUS = 0x6A;    // 106
    const MSG_HEARTBEAT = 0x6B; // 107
    
    /**
     * Parse incoming binary data from Xexun device
     */
    public static function parse_device_message($binary_data) {
        // unpack returnerer 1-basert array, konverter til 0-basert
        $data_1based = unpack('C*', $binary_data);
        $data = array_values($data_1based); // Konverter til 0-basert
        $pos = 0;
        
        // Check header flag
        if ($data[$pos] !== self::HEADER_FLAG) {
            return array('success' => false, 'message' => 'Invalid header flag');
        }
        $pos++;
        
        // Read total length (U16 big-endian)
        $total_length = ($data[$pos] << 8) | $data[$pos + 1];
        $pos += 2;
        
        // Read message header
        $protocol_version = $data[$pos++];
        $message_type = $data[$pos++];
        $sequence_number = $data[$pos++];
        
        // Read IMEI (BCD encoded, 8 bytes)
        $imei_bcd = array_slice($data, $pos, 8);
        $imei = self::parse_bcd_imei($imei_bcd);
        $pos += 8;
        
        // Calculate end of message body (before CRC and end flag)
        $body_end = 3 + $total_length - 3; // Start(3) + length - CRC(2) - End(1) = 3 + length - 3
        
        // Parse message body
        $parsed_data = array(
            'imei' => $imei,
            'protocol_version' => $protocol_version,
            'message_type' => $message_type,
            'sequence_number' => $sequence_number,
            'gps' => null,
            'wifi' => null,
            'lbs' => null,
            'status' => null,
            'alarm' => null
        );
        
        // Log for debugging
        error_log('Xexun parse: IMEI=' . $imei . ', total_length=' . $total_length . ', pos=' . $pos . ', body_end=' . $body_end);
        
        // Parse message body segments
        while ($pos < $body_end) {
            if (!isset($data[$pos]) || !isset($data[$pos + 1])) {
                error_log('Xexun parse: Out of bounds at pos ' . $pos);
                break;
            }
            $msg_id = $data[$pos++];
            $msg_length = $data[$pos++];
            
            error_log('Xexun parse: msg_id=0x' . dechex($msg_id) . ', msg_length=' . $msg_length);
            
            $msg_content = array_slice($data, $pos, $msg_length);
            
            switch ($msg_id) {
                case self::MSG_GPS:
                    $parsed_data['gps'] = self::parse_gps_message($msg_content);
                    error_log('Xexun parse: GPS data parsed - valid=' . ($parsed_data['gps']['valid'] ? 'true' : 'false'));
                    break;
                case self::MSG_WIFI:
                    $parsed_data['wifi'] = self::parse_wifi_message($msg_content);
                    break;
                case self::MSG_LBS_LOCATION:
                    $parsed_data['lbs'] = self::parse_lbs_location($msg_content);
                    break;
                case self::MSG_STATUS:
                    $parsed_data['status'] = self::parse_status_message($msg_content);
                    break;
                case self::MSG_ALARM:
                    $parsed_data['alarm'] = self::parse_alarm_message($msg_content);
                    break;
            }
            
            $pos += $msg_length;
        }
        
        return array('success' => true, 'data' => $parsed_data);
    }
    
    /**
     * Parse BCD encoded IMEI
     */
    private static function parse_bcd_imei($bcd_bytes) {
        $imei = '';
        foreach ($bcd_bytes as $byte) {
            $high = ($byte >> 4) & 0x0F;
            $low = $byte & 0x0F;
            if ($high !== 0 || strlen($imei) > 0) {
                $imei .= $high;
            }
            $imei .= $low;
        }
        return $imei;
    }
    
    /**
     * Parse GPS message body
     */
    private static function parse_gps_message($content) {
        $pos = 0;
        
        // Timestamp (U32)
        $timestamp = ($content[$pos] << 24) | ($content[$pos+1] << 16) | 
                     ($content[$pos+2] << 8) | $content[$pos+3];
        $pos += 4;
        
        // Longitude first (DOUBLE, 8 bytes) - Xexun sends longitude before latitude
        $lon_bytes = array_slice($content, $pos, 8);
        $longitude = self::parse_double($lon_bytes);
        $pos += 8;
        
        // Latitude second (DOUBLE, 8 bytes) - Xexun sends latitude after longitude
        $lat_bytes = array_slice($content, $pos, 8);
        $latitude = self::parse_double($lat_bytes);
        $pos += 8;
        
        // Altitude (FLOAT, 4 bytes)
        $alt_bytes = array_slice($content, $pos, 4);
        $altitude = self::parse_float($alt_bytes);
        $pos += 4;
        
        // Additional GPS data
        $ephemeris = $content[$pos++];
        $satellites = $content[$pos++];
        $signal = $content[$pos++];
        $speed = ($content[$pos] << 8) | $content[$pos+1];
        $pos += 2;
        $angle = ($content[$pos] << 8) | $content[$pos+1];
        $pos += 2;
        $precision = ($content[$pos] << 8) | $content[$pos+1];
        $pos += 2;
        $duration = $content[$pos];
        
        return array(
            'timestamp' => $timestamp,
            'datetime' => gmdate('Y-m-d H:i:s', $timestamp),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'altitude' => $altitude,
            'satellites' => $satellites,
            'speed' => $speed,
            'angle' => $angle,
            'accuracy' => $precision,
            'valid' => ($latitude !== -1 && $longitude !== -1)
        );
    }
    
    /**
     * Parse DOUBLE (8 bytes big-endian)
     */
    private static function parse_double($bytes) {
        // Check for invalid marker (all FF)
        $invalid = true;
        foreach ($bytes as $byte) {
            if ($byte !== 0xFF) {
                $invalid = false;
                break;
            }
        }
        if ($invalid) {
            return -1;
        }
        
        // Pack bytes into binary string and unpack as double
        $binary = pack('C*', ...$bytes);
        $result = unpack('d', strrev($binary)); // Reverse for big-endian
        return $result[1];
    }
    
    /**
     * Parse FLOAT (4 bytes big-endian)
     */
    private static function parse_float($bytes) {
        $binary = pack('C*', ...$bytes);
        $result = unpack('f', strrev($binary));
        return $result[1];
    }
    
    /**
     * Parse status message
     */
    private static function parse_status_message($content) {
        return array(
            'battery' => $content[0],
            'network_duration' => ($content[1] << 8) | $content[2],
            'csq' => $content[3],
            'track_number' => $content[4],
            'motion_state' => $content[5],
            'charging' => $content[6],
            'step_count' => ($content[7] << 8) | $content[8]
        );
    }
    
    /**
     * Parse alarm message
     */
    private static function parse_alarm_message($content) {
        $pos = 0;
        
        $timestamp = ($content[$pos] << 24) | ($content[$pos+1] << 16) | 
                     ($content[$pos+2] << 8) | $content[$pos+3];
        $pos += 4;
        
        $alarm_id = $content[$pos++];
        $data_length = $content[$pos++];
        
        $alarm_data = null;
        if ($data_length > 0) {
            $alarm_data = array_slice($content, $pos, $data_length);
        }
        
        return array(
            'timestamp' => $timestamp,
            'datetime' => gmdate('Y-m-d H:i:s', $timestamp),
            'alarm_id' => $alarm_id,
            'alarm_name' => self::get_alarm_name($alarm_id),
            'data' => $alarm_data
        );
    }
    
    /**
     * Get alarm name by ID
     */
    private static function get_alarm_name($alarm_id) {
        $alarms = array(
            1 => 'SOS Alarm',
            2 => 'Low Battery',
            3 => 'Wearing Alarm',
            4 => 'Not Wearing',
            5 => 'Mobile Alarm',
            6 => 'Static Alarm',
            7 => 'Fall Alarm',
            8 => 'Impact Alarm',
            9 => 'Beacon Detected',
            10 => 'Beacon Not Detected'
        );
        return isset($alarms[$alarm_id]) ? $alarms[$alarm_id] : 'Unknown';
    }
    
    /**
     * Parse LBS location message
     */
    private static function parse_lbs_location($content) {
        $pos = 0;
        
        $timestamp = ($content[$pos] << 24) | ($content[$pos+1] << 16) | 
                     ($content[$pos+2] << 8) | $content[$pos+3];
        $pos += 4;
        
        $lon_bytes = array_slice($content, $pos, 8);
        $longitude = self::parse_double($lon_bytes);
        $pos += 8;
        
        $lat_bytes = array_slice($content, $pos, 8);
        $latitude = self::parse_double($lat_bytes);
        
        return array(
            'timestamp' => $timestamp,
            'datetime' => gmdate('Y-m-d H:i:s', $timestamp),
            'latitude' => $latitude,
            'longitude' => $longitude
        );
    }
    
    /**
     * Parse WiFi message (not used for tracking without Google API)
     */
    private static function parse_wifi_message($content) {
        // Implementation if needed
        return null;
    }
    
    /**
     * Generate ACK response
     */
    public static function generate_ack($imei, $sequence_number) {
        $message = array();
        
        // Header flag
        $message[] = self::HEADER_FLAG;
        
        // Total length (0x000C = 12 bytes)
        $message[] = 0x00;
        $message[] = 0x0C;
        
        // Protocol version
        $message[] = 0x03;
        
        // Message type
        $message[] = self::MSG_TYPE_DATA;
        
        // Sequence number
        $message[] = $sequence_number;
        
        // IMEI (BCD encoded)
        $imei_bcd = self::encode_bcd_imei($imei);
        foreach ($imei_bcd as $byte) {
            $message[] = $byte;
        }
        
        // Body (always 0x00 for ACK)
        $message[] = 0x00;
        
        // Calculate CRC
        $crc = self::calculate_crc(array_slice($message, 3)); // CRC on header + body
        $message[] = ($crc >> 8) & 0xFF;
        $message[] = $crc & 0xFF;
        
        // End flag
        $message[] = self::END_FLAG;
        
        return pack('C*', ...$message);
    }
    
    /**
     * Encode IMEI to BCD format
     */
    private static function encode_bcd_imei($imei) {
        $imei = '0' . $imei; // Add leading zero
        $bcd = array();
        
        for ($i = 0; $i < 16; $i += 2) {
            $high = intval($imei[$i]);
            $low = intval($imei[$i + 1]);
            $bcd[] = ($high << 4) | $low;
        }
        
        return $bcd;
    }
    
    /**
     * Calculate CRC-16/CCITT-FALSE
     */
    private static function calculate_crc($data) {
        $crc = 0xFFFF;
        
        foreach ($data as $byte) {
            $crc ^= ($byte << 8);
            for ($i = 0; $i < 8; $i++) {
                if ($crc & 0x8000) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }
        
        return $crc;
    }
    
    /**
     * Send command to device
     */
    public static function send_command($imei, $command_text) {
        $message = array();
        
        // Header flag
        $message[] = self::HEADER_FLAG;
        
        // Length placeholder (will calculate)
        $length_pos = count($message);
        $message[] = 0x00;
        $message[] = 0x00;
        
        // Protocol version
        $message[] = 0x03;
        
        // Message type (command)
        $message[] = self::MSG_TYPE_COMMAND;
        
        // Sequence number (increment per command)
        $sequence = get_option('blodspor_xexun_sequence', 1);
        $message[] = $sequence;
        update_option('blodspor_xexun_sequence', $sequence + 1);
        
        // IMEI (BCD encoded)
        $imei_bcd = self::encode_bcd_imei($imei);
        foreach ($imei_bcd as $byte) {
            $message[] = $byte;
        }
        
        // Command text (ASCII + null terminator)
        for ($i = 0; $i < strlen($command_text); $i++) {
            $message[] = ord($command_text[$i]);
        }
        $message[] = 0x00; // Null terminator
        
        // Calculate and set length
        $total_length = count($message) - 3 + 3; // -3 for header/length, +3 for CRC and end
        $message[$length_pos] = ($total_length >> 8) & 0xFF;
        $message[$length_pos + 1] = $total_length & 0xFF;
        
        // Calculate CRC
        $crc = self::calculate_crc(array_slice($message, 3));
        $message[] = ($crc >> 8) & 0xFF;
        $message[] = $crc & 0xFF;
        
        // End flag
        $message[] = self::END_FLAG;
        
        return pack('C*', ...$message);
    }
    
    /**
     * Store received GPS data in database
     */
    public static function store_gps_data($session_id, $gps_data) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'gps_tracking';

        // Finn hund-id for sesjonen slik at polling kan filtrere på hund
        $sessions_table = $wpdb->prefix . 'training_sessions';
        $dog_id = $wpdb->get_var($wpdb->prepare(
            "SELECT dog_id FROM $sessions_table WHERE id = %d",
            $session_id
        ));
        
        if (!$gps_data || !$gps_data['valid']) {
            error_log('Xexun store_gps_data: Invalid GPS data');
            return false;
        }
        
        $coords = self::normalize_coordinates($gps_data['latitude'], $gps_data['longitude']);
        $gps_data['latitude'] = $coords['latitude'];
        $gps_data['longitude'] = $coords['longitude'];

        error_log('Xexun store_gps_data: Saving GPS for session ' . $session_id . ' - lat: ' . $gps_data['latitude'] . ', lon: ' . $gps_data['longitude']);
        
        $wpdb->insert(
            $table_name,
            array(
                'session_id' => $session_id,
                'dog_id' => $dog_id ? intval($dog_id) : null,
                'latitude' => $gps_data['latitude'],
                'longitude' => $gps_data['longitude'],
                'accuracy' => $gps_data['accuracy'],
                'altitude' => $gps_data['altitude'],
                'speed' => $gps_data['speed'],
                'heading' => $gps_data['angle'],
                'timestamp' => gmdate('Y-m-d H:i:s', $gps_data['timestamp']),
                'source' => 'xexun'
            ),
            array('%d', '%d', '%f', '%f', '%f', '%f', '%f', '%f', '%s', '%s')
        );
        
        if ($wpdb->last_error) {
            error_log('Xexun store_gps_data DB error: ' . $wpdb->last_error);
        }
        
        return $wpdb->insert_id;
    }

    /**
     * Normalize coordinates. If they look swapped, fix them.
     * Norway bounding box heuristic: lat 55..72, lon 4..32.
     */
    private static function normalize_coordinates($latitude, $longitude) {
        $lat = floatval($latitude);
        $lon = floatval($longitude);

        $norway = ($lat >= 55 && $lat <= 72 && $lon >= 4 && $lon <= 32);
        $norway_swapped = ($lon >= 55 && $lon <= 72 && $lat >= 4 && $lat <= 32);

        if (!$norway && $norway_swapped) {
            error_log('Xexun normalize: Swapping coordinates (lat=' . $lat . ', lon=' . $lon . ')');
            return array('latitude' => $lon, 'longitude' => $lat);
        }

        return array('latitude' => $lat, 'longitude' => $lon);
    }
}
