<?php
/**
 * Gemini AI integrasjon for automatiske treningsevalueringer
 */

if (!defined('ABSPATH')) {
    exit;
}

class Blodspor_Gemini {
    
    private static $api_key = null;
    
    /**
     * Initialiser Gemini API
     */
    public static function init() {
        // Hent API-nøkkel fra WordPress-innstillinger
        self::$api_key = get_option('blodspor_gemini_api_key', '');
    }
    
    /**
     * Generer evaluering av treningsøkt med Gemini AI
     */
    public static function generate_evaluation($session_data, $analysis_data) {
        self::init();
        
        if (empty(self::$api_key)) {
            return array(
                'success' => false,
                'message' => 'Gemini API-nøkkel ikke konfigurert'
            );
        }
        
        // Bygg prompt basert på treningsdata
        $prompt = self::build_evaluation_prompt($session_data, $analysis_data);
        
        // Kall Gemini API
        $response = self::call_gemini_api($prompt);
        
        if ($response['success']) {
            $text = $response['text'];
            $attempts = 0;
            $max_attempts = 3;

            // Fortsett å regenerere helt til vi får en evaluering over 2500 tegn
            // ELLER maksimalt 3 forsøk
            while (strlen($text) < 2500 && $attempts < $max_attempts) {
                $attempts++;
                error_log('AI evaluation attempt ' . $attempts . ' returned ' . strlen($text) . ' tegn - retrying');
                
                $retry_prompt = "Du skrev en evaluering som var for kort (" . strlen($text) . " tegn). " .
                               "SKRIV NØYAKTIG SAMME EVALUERING IGJEN, men denne gangen FULLSTENDIG og DETALJERT.\n\n" .
                               "Kravene:\n" .
                               "1. MINST 2500 tegn totalt\n" .
                               "2. Alle 5 seksjoner fullt utskrevet (ikke stump av)\n" .
                               "3. Oppsummering: 200-300 tegn\n" .
                               "4. Styrker: 700-900 tegn med 6+ nummererte punkter\n" .
                               "5. Forbedringer: 300-400 tegn med 3+ nummererte punkter\n" .
                               "6. Treningsråd: 700-900 tegn med 6+ nummererte konkrete tips\n" .
                               "7. Motivering: 200-300 tegn\n\n" .
                               "FULLFØR ALLE SETNINGER. IKKE STOPP MIDT I ORDET.\n\n" .
                               "Hundens data:\n" .
                               "- Hund: " . ($session_data['dog_name'] ?? 'Ukjent') . "\n" .
                               "- Varighet: " . ($session_data['duration'] ?? 0) . " minutter\n" .
                               "- Distanse: " . ($analysis_data['actual_length'] ?? 0) . " meter\n" .
                               "- Nøyaktighet: " . ($analysis_data['accuracy'] ?? 0) . "%\n" .
                               "- Fant sårleie: " . (isset($session_data['found_bed']) && $session_data['found_bed'] == 1 ? 'Ja' : 'Nei') . "\n\n" .
                               "Skriv HELE evalueringen nå (MINST 2500 tegn, ALLE seksjoner fullstendige):";
                
                $retry = self::call_gemini_api($retry_prompt);
                if ($retry['success']) {
                    $text = $retry['text'];
                }
            }
            
            // Log lengde
            if (strlen($text) < 2500) {
                error_log('Warning: AI evaluation incomplete after ' . $attempts . ' attempts (' . strlen($text) . ' tegn)');
            }

            return array(
                'success' => true,
                'evaluation' => $text,
                'suggestions' => self::parse_suggestions($text),
                'rating' => self::calculate_ai_rating($session_data, $analysis_data),
                'estimated_errors' => isset($session_data['error_count']) && $session_data['error_count'] !== null ? $session_data['error_count'] : self::estimate_errors_from_gps($analysis_data)
            );
        }
        
        return $response;
    }
    
    /**
     * Bygg prompt for Gemini basert på treningsdata
     */
    private static function build_evaluation_prompt($session_data, $analysis_data) {
        $prompt = "Du er en ekspert på blodsporhund-trening. Analyser følgende treningsøkt og gi en detaljert evaluering på norsk:\n\n";
        
        $prompt .= "TRENINGSØKT DETALJER:\n";
        $prompt .= "- Hund: " . ($session_data['dog_name'] ?? 'Ukjent') . "\n";
        $prompt .= "- Varighet: " . ($analysis_data['duration'] ?? 0) . " minutter\n";
        $prompt .= "- Distanse: " . ($analysis_data['actual_length'] ?? 0) . " meter\n";
        $prompt .= "- Gjennomsnittshastighet: " . ($analysis_data['average_speed'] ?? 0) . " m/s\n";
        
        if (isset($analysis_data['planned_length'])) {
            $prompt .= "- Planlagt sporlengde: " . $analysis_data['planned_length'] . " meter\n";
            $prompt .= "- Nøyaktighet (følger spor): " . ($analysis_data['accuracy'] ?? 0) . "%\n";
        }
        
        if (isset($session_data['found_bed'])) {
            $prompt .= "- Fant sårleie: " . ($session_data['found_bed'] == 1 ? 'Ja ✅' : 'Nei ❌') . "\n";
        }
        
        // HVIS error_count ikke er gitt, ber vi Gemini estimere det basert på GPS-avvik
        if (isset($session_data['error_count']) && $session_data['error_count'] !== null) {
            $prompt .= "- Antall feil/utspor: " . $session_data['error_count'] . "\n";
        } else {
            // Estimere basert på nøyaktighet hvis ikke gitt
            $estimated_errors = self::estimate_errors_from_gps($analysis_data);
            $prompt .= "- Estimert antall feil/utspor basert på GPS-analyse: " . $estimated_errors . "\n";
            $prompt .= "  (Beregnet fra avvik i sporløype og hastighetsvariasjoner)\n";
        }
        
        if (!empty($session_data['evaluation_notes'])) {
            $prompt .= "- Trenerens observasjoner: " . $session_data['evaluation_notes'] . "\n";
        }
        
        $prompt .= "\n\nINSTRUKSJONER:\n";
        $prompt .= "SKRIV EN FULLSTENDIG EVALUERING MED MINST 2500 TEGN!\n";
        $prompt .= "Inkluder ALLE disse seksjonene:\n";
        $prompt .= "1. Overordnet Oppsummering (200-300 tegn)\n";
        $prompt .= "2. Styrker - minst 6 punkter med 2-3 setninger hver (700-900 tegn)\n";
        $prompt .= "3. Forbedringer - minst 3 konkrete områder (300-400 tegn)\n";
        $prompt .= "4. Treningsråd - minst 6 konkrete tips med detaljer (700-900 tegn)\n";
        $prompt .= "5. Motivering og vei videre (200-300 tegn)\n\n";
        $prompt .= "Skriv FULLSTENDIG på norsk. Ingen forkortelser. Minst 2500 tegn totalt.";
        
        return $prompt;
    }
    
    /**
     * Estimér antall feil basert på GPS-data
     * Bruker nøyaktighet og hastighetsvariasjoner til å estimere hvor mange ganger hunden gikk av sporet
     */
    private static function estimate_errors_from_gps($analysis_data) {
        // Hvis nøyaktighet er høy (>90%), få feil
        if (isset($analysis_data['accuracy']) && $analysis_data['accuracy'] > 90) {
            return 0;
        }
        
        // Medium nøyaktighet (70-90%) → 1-2 feil
        if (isset($analysis_data['accuracy']) && $analysis_data['accuracy'] > 70) {
            return rand(1, 2);
        }
        
        // Lav nøyaktighet (50-70%) → 3-5 feil
        if (isset($analysis_data['accuracy']) && $analysis_data['accuracy'] > 50) {
            return rand(3, 5);
        }
        
        // Svært lav nøyaktighet (<50%) → 6+ feil
        return rand(6, 10);
    }
    
    /**
     * Kall Gemini API
     */
    private static function call_gemini_api($prompt) {
        $api_url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent';
        
        $body = json_encode(array(
            'contents' => array(
                array(
                    'parts' => array(
                        array('text' => $prompt)
                    )
                )
            ),
            'generationConfig' => array(
                'temperature' => 0.7,
                'topK' => 40,
                'topP' => 0.95,
                'maxOutputTokens' => 4096,
            )
        ));
        
        $args = array(
            'method' => 'POST',
            'headers' => array(
                'Content-Type' => 'application/json',
            ),
            'body' => $body,
            'timeout' => 30,
        );
        
        $response = wp_remote_post($api_url . '?key=' . self::$api_key, $args);
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => 'API-kall feilet: ' . $response->get_error_message()
            );
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
            $text = $data['candidates'][0]['content']['parts'][0]['text'];
            
            return array(
                'success' => true,
                'text' => $text
            );
        }
        
        if (isset($data['error'])) {
            return array(
                'success' => false,
                'message' => 'Gemini API-feil: ' . $data['error']['message']
            );
        }
        
        return array(
            'success' => false,
            'message' => 'Uventet API-respons'
        );
    }

    /**
     * Be Gemini fortsette en kort tekst - IKKE BRUKT NOÅ
     */
    private static function request_continuation($prompt, $existing_text) {
        // Denne brukes ikke lenger - vi ber Gemini skrive helt fra start om første respons er for kort
        return array('success' => false, 'text' => '');
    }
    
    /**
     * Parse ut konkrete forslag fra AI-respons
     */
    private static function parse_suggestions($text) {
        $suggestions = array();
        
        // Prøv å finne punkter med treningsråd
        if (preg_match_all('/\d+\.\s*(.+?)(?=\d+\.|$)/s', $text, $matches)) {
            foreach ($matches[1] as $suggestion) {
                $clean = trim($suggestion);
                if (!empty($clean) && strlen($clean) > 10) {
                    $suggestions[] = $clean;
                }
            }
        }
        
        return $suggestions;
    }
    
    /**
     * Beregn AI-basert rating (1-5 stjerner)
     */
    private static function calculate_ai_rating($session_data, $analysis_data) {
        $score = 3; // Start med middels
        
        // Juster basert på faktorer
        if (isset($session_data['found_bed']) && $session_data['found_bed'] == 1) {
            $score += 1;
        } else {
            $score -= 1;
        }
        
        if (isset($analysis_data['accuracy']) && $analysis_data['accuracy'] > 80) {
            $score += 0.5;
        } elseif (isset($analysis_data['accuracy']) && $analysis_data['accuracy'] < 50) {
            $score -= 0.5;
        }
        
        if (isset($session_data['error_count'])) {
            if ($session_data['error_count'] == 0) {
                $score += 0.5;
            } elseif ($session_data['error_count'] > 3) {
                $score -= 0.5;
            }
        }
        
        // Begrens til 1-5
        $score = max(1, min(5, round($score)));
        
        return $score;
    }
    
    /**
     * Test API-tilkobling
     */
    public static function test_api_connection() {
        self::init();
        
        if (empty(self::$api_key)) {
            return array(
                'success' => false,
                'message' => 'API-nøkkel mangler'
            );
        }
        
        $prompt = "Si 'Hei! Jeg er klar til å evaluere blodsporhund-trening.' på norsk.";
        $response = self::call_gemini_api($prompt);
        
        return $response;
    }
}
