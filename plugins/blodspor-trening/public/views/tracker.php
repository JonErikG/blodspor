<div class="blodspor-public-wrap">
    <div class="blodspor-tracker">
        <h1>GPS Blodspor Tracker</h1>
        
        <?php
        // Get active dog from session or query param
        $dog_id = isset($_GET['dog_id']) ? intval($_GET['dog_id']) : 0;
        global $wpdb;
        $dogs_table = $wpdb->prefix . 'dogs';
        $dog = null;
        
        if ($dog_id > 0) {
            $dog = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $dogs_table WHERE id = %d AND user_id = %d",
                $dog_id,
                get_current_user_id()
            ));
        }
        
        // Store dog GPS source in JavaScript
        if ($dog) {
            echo '<script>';
            $config = array(
                'dog_id' => intval($dog->id),
                'gps_source' => $dog->gps_source ?: 'phone',
                'xexun_imei' => $dog->xexun_imei ?: '',
            );
            // Encode config with HTML-safe JSON to avoid injecting into script context
            echo 'var blodsporDogConfig = ' . wp_json_encode($config, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ';';
            echo '</script>';
        }
        ?>
        
        <div class="tracker-controls">
            <button class="tracker-button primary start-tracking">
                ▶️ Start Tracking
            </button>
            <button class="tracker-button danger stop-tracking" disabled>
                ⏹️ Stopp Tracking
            </button>
            <button class="tracker-button pause-tracking" disabled>
                ⏸️ Pause
            </button>
        </div>
        
        <div class="tracker-status">
            <div class="tracker-status-item">
                <span class="tracker-status-label">Status:</span>
                <span class="tracker-status-value gps-status">Inaktiv</span>
            </div>
            <div class="tracker-status-item">
                <span class="tracker-status-label">Nøyaktighet:</span>
                <span class="tracker-status-value gps-accuracy">-</span>
            </div>
            <div class="tracker-status-item">
                <span class="tracker-status-label">Hastighet:</span>
                <span class="tracker-status-value gps-speed">0 km/t</span>
            </div>
            <div class="tracker-status-item">
                <span class="tracker-status-label">Distanse:</span>
                <span class="tracker-status-value tracking-distance">0 m</span>
            </div>
            <div class="tracker-status-item">
                <span class="tracker-status-label">Varighet:</span>
                <span class="tracker-status-value tracking-duration">00:00</span>
            </div>
        </div>
        
        <div id="gps-map" class="tracker-map"></div>
        
        <div class="notice notice-info">
            <p><strong>Tips for best GPS-nøyaktighet:</strong></p>
            <ul>
                <li>Bruk enheten utendørs med fri sikt til himmelen</li>
                <li>Vent til nøyaktigheten er under 10 meter før du starter</li>
                <li>Hold enheten stabil under tracking</li>
                <li>Nettstedet må bruke HTTPS for GPS-funksjonalitet</li>
            </ul>
            
            <p style="margin-top: 15px;"><strong>⚠️ For å unngå tap av GPS-data:</strong></p>
            <ul style="color: #d63638;">
                <li><strong>Skru AV automatisk skjermlås</strong> på telefonen din før du starter</li>
                <li>Hold appen åpen og skjermen PÅ under hele tracking-økten</li>
                <li>Ikke bytt til andre apper eller åpne varsler</li>
                <li>Koble til lader hvis mulig - GPS bruker mye batteri</li>
            </ul>
        </div>
    </div>
</div>
