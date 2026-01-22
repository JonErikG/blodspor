<div class="wrap blodspor-wrap">
    <h1>Treningsprogrammer for Blodspor</h1>
    
    <div class="notice notice-info">
        <p><strong>Om treningsprogrammene:</strong> Disse programmene er basert på anbefalte metoder for blodspor-trening. 
        Godkjenningsprøven (åpen klasse) krever 600 meter langt spor, minimum 12 timer gammelt (nattgammelt), 
        med 0,3 liter blod jevnt fordelt. Hunden skal føres i minimum 5 meter lang line.</p>
    </div>
    
    <div class="program-filter">
        <label>
            <strong>Filtrer etter nivå:</strong>
            <select id="level-filter">
                <option value="">Alle nivåer</option>
                <option value="beginner">Nybegynner</option>
                <option value="intermediate">Viderekommen</option>
                <option value="advanced">Avansert</option>
            </select>
        </label>
    </div>
    
    <div id="programs-list" class="blodspor-programs">
        <p>Laster...</p>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    
    // Last inn programmer
    function loadPrograms(level = null) {
        const data = {
            action: 'blodspor_get_training_programs',
            nonce: blodsporData.nonce
        };
        
        if (level) {
            data.level = level;
        }
        
        $.post(blodsporData.ajax_url, data, function(response) {
            if (response.success) {
                displayPrograms(response.data);
            }
        });
    }
    
    // Vis programmer
    function displayPrograms(programs) {
        if (programs.length === 0) {
            $('#programs-list').html('<p>Ingen treningsprogrammer funnet.</p>');
            return;
        }
        
        let currentLevel = '';
        let html = '';
        
        programs.forEach(function(program) {
            const levelText = {
                'beginner': '🟢 Nybegynner',
                'intermediate': '🟡 Viderekommen',
                'advanced': '🔴 Avansert'
            }[program.level] || program.level;
            
            // Ny seksjon for hvert nivå
            if (program.level !== currentLevel) {
                if (currentLevel !== '') {
                    html += '</div>'; // Lukk forrige seksjon
                }
                html += `<div class="program-level-section">
                    <h2>${levelText}</h2>
                    <div class="programs-grid">`;
                currentLevel = program.level;
            }
            
            html += `
                <div class="program-card">
                    <div class="program-header">
                        <h3>${program.name}</h3>
                        ${program.week_number ? '<span class="week-badge">Uke ' + program.week_number + '</span>' : ''}
                    </div>
                    <div class="program-body">
                        <p><strong>${program.description}</strong></p>
                        
                        <div class="program-specs">
                            <div class="spec-item">
                                <span class="dashicons dashicons-location-alt"></span>
                                <strong>Lengde:</strong> ${program.recommended_length_meters} meter
                            </div>
                            <div class="spec-item">
                                <span class="dashicons dashicons-clock"></span>
                                <strong>Alder:</strong> ${program.recommended_age_hours} timer
                            </div>
                        </div>
                        
                        <div class="program-instructions">
                            <h4>Instruksjoner:</h4>
                            <p>${program.instructions}</p>
                        </div>
                    </div>
                    <div class="program-footer">
                        <button class="button button-primary create-trail-from-program" 
                                data-length="${program.recommended_length_meters}"
                                data-age="${program.recommended_age_hours}"
                                data-name="${program.name}">
                            <span class="dashicons dashicons-plus"></span> Lag spor basert på dette
                        </button>
                    </div>
                </div>
            `;
        });
        
        html += '</div></div>'; // Lukk siste seksjon
        
        $('#programs-list').html(html);
        
        // Bind klikk-hendelse
        $('.create-trail-from-program').click(function() {
            const length = $(this).data('length');
            const age = $(this).data('age');
            const name = $(this).data('name');
            
            // Redirect til frontend spor-siden med forhåndsutfylte verdier
            const trailsUrl = '<?php 
                $trails_id = (int) get_option('blodspor_page_trails');
                $trails_link = $trails_id ? get_permalink($trails_id) : home_url('/blodspor-spor');
                echo esc_url($trails_link);
            ?>';
            const sep = trailsUrl.includes('?') ? '&' : '?';
            window.location.href = trailsUrl + sep + 'preset_length=' + length + 
                                   '&preset_age=' + age + '&preset_name=' + encodeURIComponent(name);
        });
    }
    
    // Filter etter nivå
    $('#level-filter').change(function() {
        const level = $(this).val();
        loadPrograms(level || null);
    });
    
    // Last inn ved oppstart
    loadPrograms();
});
</script>
