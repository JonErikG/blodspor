<div class="blodspor-public-wrap">
    <div class="blodspor-dashboard">
        <h1>Dashboard</h1>
        
        <!-- Pågående økter (vises kun hvis det finnes pågående) -->
        <div id="active-sessions-section" class="dashboard-section active-sessions-section" style="display:none;">
            <h2>⏱️ Pågående Treningsøkter</h2>
            <div class="active-sessions-list" id="active-sessions-list">
                <!-- Fylles med JavaScript -->
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Mine Hunder</h3>
                <div class="stat-number" id="total-dogs">0</div>
                <div class="stat-label">registrerte hunder</div>
            </div>
            
            <div class="stat-card">
                <h3>Mine Spor</h3>
                <div class="stat-number" id="total-trails">0</div>
                <div class="stat-label">planlagte spor</div>
            </div>
            
            <div class="stat-card">
                <h3>Treningsøkter</h3>
                <div class="stat-number" id="total-sessions">0</div>
                <div class="stat-label">fullførte økter</div>
            </div>
            
            <div class="stat-card">
                <h3>Total Distanse</h3>
                <div class="stat-number" id="total-distance">0</div>
                <div class="stat-label">meter trent</div>
            </div>
        </div>
        
        <div class="dashboard-section">
            <h2>Siste Aktivitet</h2>
            <ul class="activity-list" id="recent-activity">
                <li class="activity-item">
                    <div class="activity-icon">📊</div>
                    <div class="activity-content">
                        <div class="activity-title">Laster aktivitet...</div>
                    </div>
                </li>
            </ul>
        </div>
        
        <div class="dashboard-section">
            <h2>Hurtigvalg</h2>
            <div class="tracker-controls">
                <a href="<?php echo esc_url( home_url('/blodspor-hunder') ); ?>" class="tracker-button">
                    🐕 Mine Hunder
                </a>
                <a href="<?php echo esc_url( home_url('/blodspor-spor') ); ?>" class="tracker-button">
                    🗺️ Mine Spor
                </a>
                <a href="<?php echo esc_url( home_url('/blodspor-okter') ); ?>" class="tracker-button primary">
                    ▶️ Start Treningsøkt
                </a>
                <a href="<?php echo esc_url( home_url('/blodspor-statistikk') ); ?>" class="tracker-button">
                    📊 Statistikk
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Modal for å fullføre pågående økt -->
<div id="complete-session-modal" class="blodspor-modal" style="display:none;">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h2>Fullfør Treningsøkt</h2>
        
        <div id="complete-session-info">
            <!-- Fylles dynamisk -->
        </div>
        
        <form id="complete-session-form">
            <input type="hidden" id="complete-session-id" name="session_id">
            
            <table class="form-table">
                <tr>
                    <th><label>Fant sårleie? *</label></th>
                    <td>
                        <label><input type="radio" name="found_bed" value="1" required> Ja</label>
                        <label><input type="radio" name="found_bed" value="0" required> Nei</label>
                    </td>
                </tr>
                <tr>
                    <th><label for="error-count">Antall feil/utspor (valgfritt)</label></th>
                    <td>
                        <input type="number" id="error-count" name="error_count" min="0" value="" class="small-text">
                        <small style="display:block; color:#666; margin-top:5px;">La stå blankt for at AI skal estimere basert på GPS-data</small>
                    </td>
                </tr>
                <tr>
                    <th><label for="rating">Stjerner</label></th>
                    <td>
                        <div style="color:#666;">
                            Settes automatisk av AI etter analyse (brukeren trenger ikke å velge)
                        </div>
                    </td>
                </tr>
                <tr>
                    <th><label for="eval-notes">Notater</label></th>
                    <td><textarea id="eval-notes" name="evaluation_notes" rows="4" class="large-text" placeholder="Hvordan gikk økten?"></textarea></td>
                </tr>
            </table>
            
            <div class="modal-actions">
                <button type="submit" class="tracker-button primary">Lagre og Fullfør</button>
                <button type="button" class="tracker-button cancel-complete">Avbryt</button>
            </div>
        </form>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    let activeSessions = [];
    
    // Last dashboard data
    function loadDashboardData() {
        // Hent hunder
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_get_dogs',
            nonce: blodsporData.nonce
        }, function(response) {
            if (response.success) {
                $('#total-dogs').text(response.data.length);
            }
        });
        
        // Hent spor
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_get_trails',
            nonce: blodsporData.nonce
        }, function(response) {
            if (response.success) {
                $('#total-trails').text(response.data.length);
            }
        });
        
        // Hent statistikk
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_get_user_stats',
            nonce: blodsporData.nonce
        }, function(response) {
            if (response.success) {
                $('#total-sessions').text(response.data.total_sessions);
                $('#total-distance').text(response.data.total_distance);
            }
        });
        
        // Hent alle økter (inkludert pågående)
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_get_user_sessions',
            nonce: blodsporData.nonce,
            limit: 20
        }, function(response) {
            if (response.success && response.data.length > 0) {
                // Separer pågående og fullførte økter
                activeSessions = response.data.filter(s => s.completed == 0);
                const completedSessions = response.data.filter(s => s.completed == 1).slice(0, 5);
                
                // Vis pågående økter
                if (activeSessions.length > 0) {
                    displayActiveSessions(activeSessions);
                } else {
                    $('#active-sessions-section').hide();
                }
                
                // Vis siste fullførte økter
                displayRecentActivity(completedSessions);
            } else {
                $('#active-sessions-section').hide();
                $('#recent-activity').html('<li class="activity-item"><div class="activity-content"><div class="activity-title">Ingen treningsøkter enda</div></div></li>');
            }
        });
    }
    
    // Vis pågående økter
    function displayActiveSessions(sessions) {
        let html = '';
        sessions.forEach(function(session) {
            const date = new Date(session.session_date);
            const dateStr = date.toLocaleDateString('nb-NO', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
            const elapsed = getElapsedTime(date);
            
            html += '<div class="active-session-card" data-session-id="' + session.id + '">';
            html += '<div class="active-session-header">';
            html += '<div class="active-session-icon">⏱️</div>';
            html += '<div class="active-session-info">';
            html += '<h3>' + (session.dog_name || 'Ukjent hund') + '</h3>';
            html += '<p class="active-session-trail">' + (session.trail_name || 'Fritrening') + '</p>';
            html += '<p class="active-session-time">Startet: ' + dateStr + ' (' + elapsed + ')</p>';
            html += '</div>';
            html += '</div>';
            html += '<div class="active-session-actions">';
            html += '<button class="tracker-button primary complete-active-session" data-session-id="' + session.id + '">✓ Fullfør og Evaluer</button>';
            html += '</div>';
            html += '</div>';
        });
        $('#active-sessions-list').html(html);
        $('#active-sessions-section').show();
    }
    
    // Vis siste aktivitet (kun fullførte)
    function displayRecentActivity(sessions) {
        if (sessions.length === 0) {
            $('#recent-activity').html('<li class="activity-item"><div class="activity-content"><div class="activity-title">Ingen fullførte økter enda</div></div></li>');
            return;
        }
        
        let html = '';
        sessions.forEach(function(session) {
            const date = new Date(session.session_date);
            const dateStr = date.toLocaleDateString('nb-NO', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
            const icon = session.found_bed == 1 ? '✅' : '📊';
            const status = session.found_bed == 1 ? 'Fant sårleie' : 'Fullført';
            
            html += '<li class="activity-item">';
            html += '<div class="activity-icon">' + icon + '</div>';
            html += '<div class="activity-content">';
            html += '<div class="activity-title"><strong>' + session.dog_name + '</strong> - ' + status + '</div>';
            html += '<div class="activity-meta">' + dateStr;
            if (session.trail_name) {
                html += ' | ' + session.trail_name;
            }
            if (session.duration_minutes) {
                html += ' | ' + session.duration_minutes + ' min';
            }
            if (session.rating) {
                html += ' | ' + '⭐'.repeat(session.rating);
            }
            html += '</div>';
            html += '</div>';
            html += '</li>';
        });
        $('#recent-activity').html(html);
    }
    
    // Beregn tid siden økt startet
    function getElapsedTime(startDate) {
        const now = new Date();
        const diff = Math.floor((now - startDate) / 1000); // sekunder
        
        if (diff < 60) return diff + ' sek siden';
        if (diff < 3600) return Math.floor(diff / 60) + ' min siden';
        if (diff < 86400) return Math.floor(diff / 3600) + ' t siden';
        return Math.floor(diff / 86400) + ' dager siden';
    }
    
    // Åpne modal for å fullføre økt
    $(document).on('click', '.complete-active-session', function() {
        const sessionId = $(this).data('session-id');
        const session = activeSessions.find(s => s.id == sessionId);
        
        if (!session) return;
        
        const date = new Date(session.session_date);
        const dateStr = date.toLocaleDateString('nb-NO', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
        
        let infoHtml = '<div class="session-summary">';
        infoHtml += '<p><strong>Hund:</strong> ' + (session.dog_name || 'Ukjent') + '</p>';
        infoHtml += '<p><strong>Spor:</strong> ' + (session.trail_name || 'Fritrening') + '</p>';
        infoHtml += '<p><strong>Startet:</strong> ' + dateStr + '</p>';
        infoHtml += '</div>';
        
        $('#complete-session-info').html(infoHtml);
        $('#complete-session-id').val(sessionId);
        $('#complete-session-modal').fadeIn();
    });
    
    // Lukk modal
    $('.close, .cancel-complete').on('click', function() {
        $('#complete-session-modal').fadeOut();
        $('#complete-session-form')[0].reset();
    });
    
    // Submit fullføring
    $('#complete-session-form').on('submit', function(e) {
        e.preventDefault();
        
        const sessionId = $('#complete-session-id').val();
        const userErrorCount = $('#error-count').val();
        const formData = {
            action: 'blodspor_complete_session',
            nonce: blodsporData.nonce,
            session_id: sessionId,
            found_bed: $('input[name="found_bed"]:checked').val(),
            error_count: userErrorCount,  // Sendes som tom streng hvis ikke fyllt inn
            rating: null,  // AI setter stjerner automatisk
            evaluation_notes: $('#eval-notes').val()
        };
        
        $.post(blodsporData.ajax_url, formData, function(response) {
            if (response.success) {
                let message = '✅ Treningsøkt fullført!';
                
                // Hvis AI estimerte antall feil
                if (response.data.analysis && response.data.analysis.estimated_errors !== undefined && !userErrorCount) {
                    message += '\n\n🤖 AI estimerte ' + response.data.analysis.estimated_errors + ' feil/utspor basert på GPS-data';
                }
                
                alert(message);
                $('#complete-session-modal').fadeOut();
                $('#complete-session-form')[0].reset();
                loadDashboardData(); // Refresh dashboard
            } else {
                alert('❌ Feil: ' + (response.data || 'Kunne ikke fullføre økt'));
            }
        });
    });
    
    loadDashboardData();
    
    // Refresh function
    window.blodsporRefreshDashboard = loadDashboardData;
});
</script>
