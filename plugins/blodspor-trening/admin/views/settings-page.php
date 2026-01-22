<div class="wrap blodspor-wrap">
    <h1>Innstillinger - Blodspor Trening</h1>
    
    <form method="post" action="options.php">
        <?php settings_fields('blodspor_settings'); ?>
        
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label>Kartleverandør</label>
                </th>
                <td>
                    <select name="blodspor_map_provider">
                        <?php $map_provider = get_option('blodspor_map_provider', 'openstreetmap'); ?>
                        <option value="openstreetmap" <?php selected($map_provider, 'openstreetmap'); ?>>OpenStreetMap (gratis)</option>
                        <option value="google" <?php selected($map_provider, 'google'); ?>>Google Maps (krever API-nøkkel)</option>
                    </select>
                    <p class="description">Velg hvilken kartleverandør som skal brukes.</p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label>Google Maps API-nøkkel</label>
                </th>
                <td>
                    <input type="text" name="blodspor_google_api_key" class="regular-text" value="<?php echo esc_attr(get_option('blodspor_google_api_key', '')); ?>">
                    <p class="description">Kun nødvendig hvis du bruker Google Maps.</p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label>GPS Oppdateringsintervall</label>
                </th>
                <td>
                    <input type="number" name="blodspor_gps_interval" value="<?php echo esc_attr((int) get_option('blodspor_gps_interval', 5)); ?>" min="1" max="60"> sekunder
                    <p class="description">Hvor ofte GPS-posisjonen skal lagres under tracking.</p>
                </td>
            </tr>
        </table>
        
        <h2>🤖 AI-Evaluering (Gemini API)</h2>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label>Gemini API-nøkkel</label>
                </th>
                <td>
                    <?php 
                    $api_key = get_option('blodspor_gemini_api_key', '');
                    $masked_key = !empty($api_key) ? substr($api_key, 0, 8) . '••••••••' . substr($api_key, -4) : '';
                    ?>
                    <input type="password" id="gemini-api-key" name="blodspor_gemini_api_key" class="regular-text code" value="<?php echo esc_attr($api_key); ?>" placeholder="AIza...">
                    <button type="button" class="button button-small" id="toggle-api-key">
                        <span class="dashicons dashicons-visibility"></span> Vis/Skjul
                    </button>
                    <?php if (!empty($api_key)) : ?>
                        <p class="description">Nåværende nøkkel: <code><?php echo esc_html($masked_key); ?></code></p>
                    <?php endif; ?>
                    <p class="description">
                        API-nøkkel fra <a href="https://makersuite.google.com/app/apikey" target="_blank">Google AI Studio</a> for automatiske treningsevalueringer.<br>
                        Når aktivert vil AI generere detaljerte evalueringer og treningsråd basert på GPS-data og resultater.
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label>Aktiver AI-evaluering</label>
                </th>
                <td>
                    <label>
                        <input type="checkbox" name="blodspor_gemini_enabled" value="1" <?php checked(get_option('blodspor_gemini_enabled', 0), 1); ?>>
                        Bruk Gemini AI til å generere automatiske evalueringer
                    </label>
                    <p class="description">AI vil analysere hver treningsøkt og gi konstruktive tilbakemeldinger.</p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label>Test API</label>
                </th>
                <td>
                    <button type="button" class="button" id="test-gemini-api">Test Gemini API-tilkobling</button>
                    <span id="gemini-test-result" style="margin-left: 10px;"></span>
                </td>
            </tr>
        </table>
        
        <h2>Eksportere/Importere data</h2>
        <table class="form-table">
            <tr>
                <th scope="row">Eksporter data</th>
                <td>
                    <button type="button" class="button button-primary" id="export-data">Last ned mine data (JSON)</button>
                    <p class="description">Eksporter alle dine hunder, spor og treningsøkter.</p>
                </td>
            </tr>
            <tr>
                <th scope="row">Importer data</th>
                <td>
                    <input type="file" id="import-file" accept=".json">
                    <button type="button" class="button button-primary" id="import-data">Importer data</button>
                    <p class="description">Importer data fra en tidligere eksportert JSON-fil.</p>
                </td>
            </tr>
        </table>
        
        <?php submit_button(); ?>
    </form>
    
    <hr>
    
    <h2>🔧 Database-administrasjon</h2>
    <table class="form-table">
        <tr>
            <th scope="row">Oppdater database</th>
            <td>
                <button type="button" class="button button-secondary" id="migrate-database">Kjør Database-migrering</button>
                <span id="migrate-result" style="margin-left: 10px;"></span>
                <p class="description">
                    Legger til manglende kolonner i database-tabeller. Kjør dette hvis du opplever feil med å lagre treningsøkter.<br>
                    <strong>Dette er trygt å kjøre</strong> - det legger bare til manglende kolonner, sletter ingen data.
                </p>
            </td>
        </tr>
    </table>
    
    <hr>
    
    <h2>Om Pluginen</h2>
    <p><strong>Versjon:</strong> <?php echo BLODSPOR_VERSION; ?></p>
    <p><strong>Beskrivelse:</strong> En komplett treningsapp for å lære hund å gå blodspor med GPS-tracking, kartvisning og analyser.</p>
    
    <h3>Funksjoner:</h3>
    <ul class="ul-disc">
        <li>✓ Registrer flere hunder med individuelle treningsprofiler</li>
        <li>✓ Planlegg og tegn blodspor på kart</li>
        <li>✓ GPS-tracking under treningsøkter</li>
        <li>✓ Sammenlign planlagt vs faktisk spor</li>
        <li>✓ Detaljerte analyser av hastighet og nøyaktighet</li>
        <li>✓ Treningsprogrammer fra nybegynner til godkjenningsnivå</li>
        <li>✓ Eksporter/importer data for backup</li>
    </ul>
    
    <h3>Shortcodes:</h3>
    <ul class="ul-disc">
        <li><code>[blodspor_dashboard]</code> - Viser dashbordet på en side</li>
        <li><code>[blodspor_tracker]</code> - Viser GPS-trackeren på en side</li>
    </ul>
</div>

<script>
jQuery(document).ready(function($) {
    // Toggle API-nøkkel synlighet
    $('#toggle-api-key').click(function() {
        const $input = $('#gemini-api-key');
        const $icon = $(this).find('.dashicons');
        
        if ($input.attr('type') === 'password') {
            $input.attr('type', 'text');
            $icon.removeClass('dashicons-visibility').addClass('dashicons-hidden');
        } else {
            $input.attr('type', 'password');
            $icon.removeClass('dashicons-hidden').addClass('dashicons-visibility');
        }
    });
    
    // Kjør database-migrering
    $('#migrate-database').click(function() {
        const $button = $(this);
        const $result = $('#migrate-result');
        
        if (!confirm('Kjør database-migrering?\n\nDette legger til manglende kolonner i tabellene. Trygt å kjøre.')) {
            return;
        }
        
        $button.prop('disabled', true).text('Kjører migrering...');
        $result.html('<span class="spinner is-active" style="float:none;"></span>');
        
        $.post(ajaxurl, {
            action: 'blodspor_migrate_database',
            nonce: '<?php echo wp_create_nonce("blodspor_migrate"); ?>'
        }, function(response) {
            $button.prop('disabled', false).text('Kjør Database-migrering');
            
            if (response.success) {
                $result.html('<span style="color: green;">✓ ' + response.data + '</span>');
            } else {
                $result.html('<span style="color: red;">✗ ' + (response.data || 'Feil ved migrering') + '</span>');
            }
        });
    });
    
    // Test Gemini API
    $('#test-gemini-api').click(function() {
        const $button = $(this);
        const $result = $('#gemini-test-result');
        
        $button.prop('disabled', true).text('Tester...');
        $result.html('<span class="spinner is-active" style="float:none;"></span>');
        
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_test_gemini_api',
            nonce: blodsporData.nonce
        }, function(response) {
            $button.prop('disabled', false).text('Test Gemini API-tilkobling');
            
            if (response.success) {
                $result.html('<span style="color: green;">✓ API fungerer! Respons: ' + response.data.text.substring(0, 100) + '...</span>');
            } else {
                $result.html('<span style="color: red;">✗ Feil: ' + response.data + '</span>');
            }
        }).fail(function() {
            $button.prop('disabled', false).text('Test Gemini API-tilkobling');
            $result.html('<span style="color: red;">✗ Feil ved API-kall</span>');
        });
    });
});
</script>
