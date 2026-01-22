<div class="wrap blodspor-wrap">
    <button id="back-to-sessions-btn" class="button">
        <span class="dashicons dashicons-arrow-left-alt"></span> Tilbake til økter
    </button>
    
    <h2>📊 Statistikk og Fremgang</h2>
    
    <div style="margin-bottom: 20px; display: flex; gap: 15px; align-items: flex-end;">
        <div>
            <label for="stats-dog-filter" style="display: block; margin-bottom: 5px; font-weight: 600;">Velg hund:</label>
            <select id="stats-dog-filter" style="padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
                <option value="">-- Alle hunder --</option>
            </select>
        </div>
        <button id="export-csv-btn" class="button">
            <span class="dashicons dashicons-download"></span> Eksporter treningslogg (CSV)
        </button>
    </div>
    
    <div class="stats-overview">
        <div class="stat-card">
            <h3>Totalt Fullførte</h3>
            <div class="stat-number" id="stat-total-sessions">0</div>
            <div class="stat-label">treningsøkter</div>
        </div>
        
        <div class="stat-card">
            <h3>Suksessrate</h3>
            <div class="stat-number" id="stat-success-rate">0%</div>
            <div class="stat-label">fant sårleie</div>
        </div>
        
        <div class="stat-card">
            <h3>Gjennomsnitt</h3>
            <div class="stat-number" id="stat-avg-duration">0</div>
            <div class="stat-label">minutter per økt</div>
        </div>
        
        <div class="stat-card">
            <h3>Total Distanse</h3>
            <div class="stat-number" id="stat-total-distance">0</div>
            <div class="stat-label">meter trent</div>
        </div>
    </div>
    
    <div class="blodspor-card">
        <h3>Utvikling Over Tid</h3>
        <canvas id="progress-chart" width="400" height="200"></canvas>
    </div>
    
    <div class="blodspor-card">
        <h3>Siste 10 økter - detaljer</h3>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Dato</th>
                    <th>Hund</th>
                    <th>Spor</th>
                    <th>Varighet</th>
                    <th>Resultat</th>
                    <th>Feil</th>
                    <th>Rating</th>
                    <th>Kart</th>
                    <th>AI</th>
                </tr>
            </thead>
            <tbody id="recent-sessions-table">
                <tr>
                    <td colspan="9" style="text-align:center;">Laster data...</td>
                </tr>
            </tbody>
        </table>
    </div>
    
    <div class="blodspor-card">
        <h3>Sertifiseringssjekkliste</h3>
        <div id="certification-checklist">
            <p>Analyserer treningshistorikk...</p>
        </div>
    </div>

    <!-- Kartmodal for å vise planlagt spor vs GPS-rute -->
    <div id="map-modal" style="display:none; position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); background:#fff; border-radius:8px; box-shadow:0 4px 20px rgba(0,0,0,0.35); z-index:10001; width:90%; max-width:1100px; max-height:90vh; overflow:hidden;">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:14px 18px; border-bottom:1px solid #ddd;">
            <h3 style="margin:0;">Spor og GPS-rute</h3>
            <button id="close-map-modal" style="background:#d63638; color:white; border:none; border-radius:4px; padding:6px 10px; cursor:pointer;">Lukk</button>
        </div>
        <div id="map-wrapper" style="width:100%; height:70vh;">
            <div id="session-map" style="width:100%; height:100%;"></div>
        </div>
        <div style="padding:12px 18px; border-top:1px solid #eee; font-size:13px; color:#555;">
            <span style="margin-right:16px;">🟥 Planlagt spor</span>
            <span style="margin-right:16px;">🟦 Gått rute (GPS)</span>
            <span>⭐ Start/Slutt markeres automatisk</span>
        </div>
    </div>
    <div id="map-modal-overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.55); z-index:10000;"></div>
</div>

<script>
jQuery(document).ready(function($) {

    // Kart (Leaflet)
    let sessionMap = null;
    let plannedLayer = null;
    let gpsLayer = null;
    let startMarker = null;
    let endMarker = null;

    function openMapModal() {
        $('#map-modal, #map-modal-overlay').fadeIn(120, function() {
            if (sessionMap) {
                sessionMap.invalidateSize();
            }
        });
    }

    function closeMapModal() {
        $('#map-modal, #map-modal-overlay').fadeOut(120);
    }

    $('#close-map-modal, #map-modal-overlay').on('click', closeMapModal);

    function initMapIfNeeded() {
        if (sessionMap) return;
        sessionMap = L.map('session-map');
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(sessionMap);
    }
    
    // Tilbake-knapp
    $('#back-to-sessions-btn').click(function() {
        window.location.href = '<?php echo esc_url(home_url('/blodspor-okter')); ?>';
    });
    
    // Eksport CSV
    $('#export-csv-btn').click(function() {
        window.location.href = blodsporData.ajax_url + '?action=blodspor_export_sessions_csv&nonce=' + blodsporData.nonce;
    });
    
    // Last statistikk
    function loadStatistics() {
        // Hent statistikk
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_get_user_stats',
            nonce: blodsporData.nonce
        }, function(response) {
            if (response.success) {
                $('#stat-total-sessions').text(response.data.total_sessions);
                $('#stat-success-rate').text(response.data.success_rate + '%');
                $('#stat-avg-duration').text(response.data.average_duration);
                $('#stat-total-distance').text(response.data.total_distance + 'm');
            }
        });
        
        // Hent siste økter for tabell
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_get_user_sessions',
            nonce: blodsporData.nonce,
            limit: 10
        }, function(response) {
            if (response.success && response.data.length > 0) {
                let html = '';
                response.data.forEach(function(session) {
                    const date = new Date(session.session_date);
                    const dateStr = date.toLocaleDateString('nb-NO', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
                    const result = session.found_bed == 1 ? '✅ Fant' : (session.found_bed == 0 ? '❌ Fant ikke' : '-');
                    const rating = session.rating ? '⭐'.repeat(session.rating) : '-';
                    
                    // AI-knapp (sjekk om det er en fullført økt)
                    let aiButton = '-';
                    if (session.completed == 1) {
                        if (session.ai_evaluation && session.ai_evaluation.trim() !== '') {
                            aiButton = '<button type="button" class="button button-small view-ai-btn" data-session-id="' + session.id + '" title="Vis AI-evaluering">🤖 Vis</button>';
                        } else {
                            aiButton = '<button type="button" class="button button-small button-primary generate-ai-btn" data-session-id="' + session.id + '" title="Generer AI-evaluering">🤖 Generer</button>';
                        }
                    }
                    
                    html += '<tr>';
                    html += '<td>' + dateStr + '</td>';
                    html += '<td>' + (session.dog_name || '-') + '</td>';
                    html += '<td>' + (session.trail_name || 'Fritrening') + '</td>';
                    html += '<td>' + (session.duration_minutes || '-') + ' min</td>';
                    html += '<td>' + result + '</td>';
                    html += '<td>' + (session.error_count || 0) + '</td>';
                    html += '<td>' + rating + '</td>';
                    html += '<td><button type="button" class="button button-small view-map-btn" data-session-id="' + session.id + '" data-trail-id="' + (session.trail_id || '') + '">🗺️ Kart</button></td>';
                    html += '<td>' + aiButton + '</td>';
                    html += '</tr>';
                });
                $('#recent-sessions-table').html(html);
                
                // Tegn graf
                drawProgressChart(response.data);
                
                // Analyser for sertifisering
                analyzeCertificationReadiness(response.data);
            } else {
                $('#recent-sessions-table').html('<tr><td colspan="9" style="text-align:center;">Ingen økter enda</td></tr>');
            }
        });
    }
    
    // Tegn fremgangs-graf
    function drawProgressChart(sessions) {
        const canvas = document.getElementById('progress-chart');
        const ctx = canvas.getContext('2d');
        
        if (sessions.length === 0) {
            ctx.font = '16px Arial';
            ctx.fillText('Ingen data å vise enda', 10, 50);
            return;
        }
        
        // Forbered data (siste 10 økter, omvendt rekkefølge)
        const data = sessions.slice(0, 10).reverse();
        const maxY = 100;
        const padding = 40;
        const chartWidth = canvas.width - padding * 2;
        const chartHeight = canvas.height - padding * 2;
        
        // Clear
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        
        // Tegn akser
        ctx.strokeStyle = '#ccc';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(padding, padding);
        ctx.lineTo(padding, canvas.height - padding);
        ctx.lineTo(canvas.width - padding, canvas.height - padding);
        ctx.stroke();
        
        // Tegn grid
        ctx.strokeStyle = '#f0f0f0';
        for (let i = 0; i <= 5; i++) {
            const y = padding + (chartHeight / 5) * i;
            ctx.beginPath();
            ctx.moveTo(padding, y);
            ctx.lineTo(canvas.width - padding, y);
            ctx.stroke();
            
            // Y-akse labels
            ctx.fillStyle = '#666';
            ctx.font = '12px Arial';
            ctx.textAlign = 'right';
            ctx.fillText(Math.round(maxY - (maxY / 5) * i) + '%', padding - 5, y + 4);
        }
        
        // Tegn linje for suksessrate
        ctx.strokeStyle = '#2271b1';
        ctx.lineWidth = 2;
        ctx.beginPath();
        
        data.forEach((session, index) => {
            const x = padding + (chartWidth / (data.length - 1)) * index;
            const successValue = session.found_bed == 1 ? 100 : 0;
            const y = padding + chartHeight - (successValue / maxY) * chartHeight;
            
            if (index === 0) {
                ctx.moveTo(x, y);
            } else {
                ctx.lineTo(x, y);
            }
            
            // Punkter
            ctx.fillStyle = session.found_bed == 1 ? '#00a32a' : '#d63638';
            ctx.beginPath();
            ctx.arc(x, y, 4, 0, 2 * Math.PI);
            ctx.fill();
        });
        
        ctx.strokeStyle = '#2271b1';
        ctx.stroke();
        
        // Tittel
        ctx.fillStyle = '#000';
        ctx.font = 'bold 14px Arial';
        ctx.textAlign = 'center';
        ctx.fillText('Suksessrate per økt (grønn = fant sårleie)', canvas.width / 2, 20);
    }
    
    // Analyser sertifiseringsklarhet
    function analyzeCertificationReadiness(sessions) {
        const requirements = {
            minSessions: 20,
            minSuccessRate: 80,
            minLength: 600,
            minAge: 12
        };
        
        const completed = sessions.filter(s => s.completed == 1);
        const successful = completed.filter(s => s.found_bed == 1);
        const successRate = completed.length > 0 ? Math.round((successful.length / completed.length) * 100) : 0;
        
        let html = '<div class="certification-requirements">';
        
        // Antall økter
        const sessionsOk = completed.length >= requirements.minSessions;
        html += '<div class="cert-item ' + (sessionsOk ? 'cert-ok' : 'cert-pending') + '">';
        html += sessionsOk ? '✅' : '⏳';
        html += ' <strong>Antall økter:</strong> ' + completed.length + ' / ' + requirements.minSessions;
        if (!sessionsOk) {
            html += ' <span class="cert-note">(Trenger ' + (requirements.minSessions - completed.length) + ' til)</span>';
        }
        html += '</div>';
        
        // Suksessrate
        const rateOk = successRate >= requirements.minSuccessRate;
        html += '<div class="cert-item ' + (rateOk ? 'cert-ok' : 'cert-pending') + '">';
        html += rateOk ? '✅' : '⏳';
        html += ' <strong>Suksessrate:</strong> ' + successRate + '% / ' + requirements.minSuccessRate + '%';
        if (!rateOk) {
            html += ' <span class="cert-note">(Trenger bedre resultat)</span>';
        }
        html += '</div>';
        
        // Sporlengde (sjekker om noen spor er 600m+)
        // Dette ville kreve mer data fra trails, forenkler her
        html += '<div class="cert-item cert-info">';
        html += 'ℹ️ <strong>Sporlengde:</strong> Minst ett spor må være 600m+ ';
        html += '<span class="cert-note">(Sjekk dine spor)</span>';
        html += '</div>';
        
        // Sporalder
        html += '<div class="cert-item cert-info">';
        html += 'ℹ️ <strong>Sporalder:</strong> Minst 12 timer gammelt spor ';
        html += '<span class="cert-note">(Praktiser med gamle spor)</span>';
        html += '</div>';
        
        html += '</div>';
        
        // Konklusjon
        if (sessionsOk && rateOk) {
            html += '<div class="cert-summary cert-ready">';
            html += '<h4>🎉 Gratulerer!</h4>';
            html += '<p>Basert på treningshistorikken din er du godt forberedt for sporprøve. Husk å øve på minst ett 600m langt spor med 12+ timer alder før prøven.</p>';
            html += '</div>';
        } else {
            html += '<div class="cert-summary cert-not-ready">';
            html += '<h4>📚 Fortsett treningen</h4>';
            html += '<p>Du er på god vei! Fortsett å trene jevnlig og fokuser på å bygge konsistens og sikkerhet hos hunden.</p>';
            html += '</div>';
        }
        
        $('#certification-checklist').html(html);
    }
    
    // Last hunder for filter
    function loadDogsForFilter() {
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_get_dogs',
            nonce: blodsporData.nonce
        }, function(response) {
            if (response.success && response.data.length > 0) {
                let options = '<option value="">-- Alle hunder --</option>';
                response.data.forEach(function(dog) {
                    options += '<option value="' + dog.id + '">' + dog.name + '</option>';
                });
                $('#stats-dog-filter').html(options);
            }
        });
    }
    
    // Hund-filter endring
    $('#stats-dog-filter').on('change', function() {
        loadStatistics($(this).val());
    });
    
    // Modifiser loadStatistics for å ta hund-parameter
    const originalLoadStatistics = loadStatistics;
    loadStatistics = function(dogId) {
        const dogFilter = dogId || $('#stats-dog-filter').val() || '';
        
        // Hent statistikk
        const statsData = {
            action: 'blodspor_get_user_stats',
            nonce: blodsporData.nonce
        };
        if (dogFilter) {
            statsData.dog_id = dogFilter;
        }
        
        $.post(blodsporData.ajax_url, statsData, function(response) {
            if (response.success) {
                $('#stat-total-sessions').text(response.data.total_sessions);
                $('#stat-success-rate').text(response.data.success_rate + '%');
                $('#stat-avg-duration').text(response.data.average_duration);
                $('#stat-total-distance').text(response.data.total_distance + 'm');
            }
        });
        
        // Hent siste økter for tabell
        const sessionsData = {
            action: 'blodspor_get_user_sessions',
            nonce: blodsporData.nonce,
            limit: 10
        };
        if (dogFilter) {
            sessionsData.dog_id = dogFilter;
        }
        
        $.post(blodsporData.ajax_url, sessionsData, function(response) {
            if (response.success && response.data.length > 0) {
                let html = '';
                response.data.forEach(function(session) {
                    const date = new Date(session.session_date);
                    const dateStr = date.toLocaleDateString('nb-NO', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
                    const result = session.found_bed == 1 ? '✅ Fant' : (session.found_bed == 0 ? '❌ Fant ikke' : '-');
                    const rating = session.rating ? '⭐'.repeat(session.rating) : '-';
                    
                    // AI-knapp (sjekk om det er en fullført økt)
                    let aiButton = '-';
                    if (session.completed == 1) {
                        if (session.ai_evaluation && session.ai_evaluation.trim() !== '') {
                            aiButton = '<button type="button" class="button button-small view-ai-btn" data-session-id="' + session.id + '" title="Vis AI-evaluering">🤖 Vis</button>';
                        } else {
                            aiButton = '<button type="button" class="button button-small button-primary generate-ai-btn" data-session-id="' + session.id + '" title="Generer AI-evaluering">🤖 Generer</button>';
                        }
                    }

                    const mapButton = '<button type="button" class="button button-small view-map-btn" data-session-id="' + session.id + '" data-trail-id="' + (session.trail_id || '') + '">🗺️ Kart</button>';
                    
                    html += '<tr>';
                    html += '<td>' + dateStr + '</td>';
                    html += '<td>' + (session.dog_name || '-') + '</td>';
                    html += '<td>' + (session.trail_name || 'Fritrening') + '</td>';
                    html += '<td>' + (session.duration_minutes || '-') + ' min</td>';
                    html += '<td>' + result + '</td>';
                    html += '<td>' + (session.error_count || 0) + '</td>';
                    html += '<td>' + rating + '</td>';
                    html += '<td>' + mapButton + '</td>';
                    html += '<td>' + aiButton + '</td>';
                    html += '</tr>';
                });
                $('#recent-sessions-table').html(html);
                
                // Tegn graf
                drawProgressChart(response.data);
                
                // Analyser for sertifisering
                analyzeCertificationReadiness(response.data);
            } else {
                $('#recent-sessions-table').html('<tr><td colspan="9" style="text-align:center;">Ingen økter for denne hunden</td></tr>');
            }
        });
    };
    
    // Last hunder først
    loadDogsForFilter();
    
    // Last statistikk
    loadStatistics();

    // Vis kart for økt
    $(document).on('click', '.view-map-btn', function() {
        const sessionId = $(this).data('session-id');
        initMapIfNeeded();
        $('#session-map').css('height', '70vh');

        $.post(blodsporData.ajax_url, {
            action: 'blodspor_get_session_map',
            nonce: blodsporData.nonce,
            session_id: sessionId
        }, function(response) {
            if (!response.success) {
                alert('Kunne ikke hente kartdata: ' + (response.data || '')); 
                return;
            }
            const data = response.data;

            // Fjern gamle lag
            [plannedLayer, gpsLayer, startMarker, endMarker].forEach(layer => {
                if (layer && sessionMap.hasLayer(layer)) {
                    sessionMap.removeLayer(layer);
                }
            });

            const bounds = [];

            if (data.planned && data.planned.length > 0) {
                const plannedLatLngs = data.planned.map(p => [p.lat, p.lng]);
                plannedLayer = L.polyline(plannedLatLngs, {color: '#d63638', weight: 4, opacity: 0.8}).addTo(sessionMap);
                plannedLatLngs.forEach(ll => bounds.push(ll));
            }

            if (data.gps && data.gps.length > 0) {
                const gpsLatLngs = data.gps.map(p => [p.lat, p.lng]);
                gpsLayer = L.polyline(gpsLatLngs, {color: '#2271b1', weight: 4, opacity: 0.85}).addTo(sessionMap);
                gpsLatLngs.forEach(ll => bounds.push(ll));

                // Start/slutt markører
                const first = gpsLatLngs[0];
                const last = gpsLatLngs[gpsLatLngs.length - 1];
                startMarker = L.marker(first, {title: 'Start'}).addTo(sessionMap).bindPopup('Start');
                endMarker = L.marker(last, {title: 'Slutt'}).addTo(sessionMap).bindPopup('Slutt');
            }

            if (bounds.length > 0) {
                sessionMap.fitBounds(bounds, {padding: [20, 20]});
            } else {
                sessionMap.setView([60.4720, 8.4689], 5); // fallback Norge
            }

            openMapModal();
        });
    });
    
    // Funksjon for å vise analyse (delt fra sessions-page.php)
    function showAnalysis(analysis) {
        let html = '<div class="analysis-summary" style="line-height:1.6; overflow:visible;">';
        
        // AI-evaluering først hvis tilgjengelig
        if (analysis.ai_evaluation) {
            html += '<div class="ai-evaluation" style="background: #f0f7ff; border-left: 4px solid #2271b1; padding: 20px; margin-bottom: 25px; border-radius:4px; overflow:visible;">';
            html += '<h3 style="margin-top: 0; color:#2271b1; display:flex; align-items:center; gap:10px;"><span style="font-size:24px;">🤖</span> AI-Evaluering</h3>';
            
            // Formater evalueringsteksten - vis hele teksten uten kutting
            let formattedEval = String(analysis.ai_evaluation)
                .replace(/###\s+(.+)/g, '<h4 style="color:#333; margin-top:15px; margin-bottom:8px;">$1</h4>')
                .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
                .split('\n\n').map(para => '<p style="margin:10px 0;">' + para.replace(/\n/g, '<br>') + '</p>').join('');
            
            html += '<div style="color:#333; overflow:visible; word-wrap:break-word; white-space:normal;">';
            html += formattedEval;
            html += '</div>';
            
            if (analysis.ai_rating) {
                html += '<p style="margin-top: 20px; padding-top:15px; border-top:1px solid #ccc;"><strong style="font-size:16px;">AI Vurdering:</strong> <span style="font-size:20px;">' + '⭐'.repeat(analysis.ai_rating) + '</span> <span style="color:#666;">(' + analysis.ai_rating + '/5)</span></p>';
            }
            html += '</div>';
        }
        
        // Teknisk sammendrag
        html += '<h3 style="color:#333; margin-top:25px; margin-bottom:15px;">📊 Teknisk Sammendrag</h3>';
        html += '<table class="widefat" style="border-collapse:collapse; width:100%;"><tbody>';
        
        // Vis alle tilgjengelige data
        if (analysis.duration) {
            html += `<tr style="border-bottom:1px solid #eee;"><th style="padding:10px; text-align:left; width:200px;">Varighet:</th><td style="padding:10px;">${analysis.duration} minutter</td></tr>`;
        }
        
        if (analysis.planned_length) {
            html += `<tr style="border-bottom:1px solid #eee;"><th style="padding:10px; text-align:left; width:200px;">Planlagt sporlengde:</th><td style="padding:10px;">${analysis.planned_length} meter</td></tr>`;
        }
        
        if (analysis.actual_length) {
            html += `<tr style="border-bottom:1px solid #eee;"><th style="padding:10px; text-align:left; width:200px;">Faktisk distanse (GPS):</th><td style="padding:10px;">${analysis.actual_length} meter</td></tr>`;
        }
        
        if (analysis.average_speed) {
            html += `<tr style="border-bottom:1px solid #eee;"><th style="padding:10px; text-align:left; width:200px;">Gjennomsnittshastighet:</th><td style="padding:10px;">${Number(analysis.average_speed).toFixed(2)} m/s</td></tr>`;
        }
        
        if (analysis.accuracy !== undefined && analysis.accuracy !== null) {
            html += `<tr style="border-bottom:1px solid #eee;"><th style="padding:10px; text-align:left; width:200px;">Nøyaktighet (sporholder):</th><td style="padding:10px;">${Math.round(analysis.accuracy)}%</td></tr>`;
        }
        
        if (analysis.error_count !== undefined && analysis.error_count !== null) {
            html += `<tr style="border-bottom:1px solid #eee;"><th style="padding:10px; text-align:left; width:200px;">Antall feil/utspor:</th><td style="padding:10px;">${analysis.error_count}</td></tr>`;
        }
        
        if (analysis.found_bed !== undefined && analysis.found_bed !== null) {
            const foundBedText = analysis.found_bed == 1 ? '✅ Ja' : '❌ Nei';
            html += `<tr style="border-bottom:1px solid #eee;"><th style="padding:10px; text-align:left; width:200px;">Fant sårleie:</th><td style="padding:10px;">${foundBedText}</td></tr>`;
        }
        
        html += '</tbody></table>';
        
        // AI-forslag hvis tilgjengelig
        if (analysis.ai_suggestions && analysis.ai_suggestions.length > 0) {
            html += '<h3 style="color:#333; margin-top:25px; margin-bottom:15px;">💡 Treningsforslag for neste gang</h3><ul style="line-height:1.8;">';
            analysis.ai_suggestions.forEach(function(suggestion) {
                html += '<li style="margin-bottom:8px;">' + suggestion + '</li>';
            });
            html += '</ul>';
        }
        
        // Avviksanalyse
        if (analysis.deviation_points && analysis.deviation_points.length > 0) {
            html += '<h3 style="color:#333; margin-top:25px; margin-bottom:15px;">⚠️ Avvikspunkter</h3>';
            html += '<p style="margin-bottom:10px;">Punkter hvor hunden avvikte mer enn 10 meter fra planlagt spor:</p>';
            html += '<ul style="line-height:1.8;">';
            analysis.deviation_points.forEach(function(point, index) {
                html += `<li style="margin-bottom:8px;">Avvik ${index + 1}: ${Math.round(point.distance)} meter fra sporet</li>`;
            });
            html += '</ul>';
        }
        
        html += '</div>';
        
        // Show in modal (reuse analysis modal from sessions page if available, or alert)
        if (typeof analysisModal !== 'undefined' && analysisModal.show) {
            $('#analysis-content').html(html);
            analysisModal.show();
        } else {
            // Fallback: create a simple modal
            // Fjern eksisterende modal først
            $('#temp-analysis-modal, #temp-modal-overlay').remove();
            
            const modalHtml = '<div id="temp-analysis-modal" style="position:fixed; top:0; left:50%; transform:translateX(-50%); background:white; border-radius:8px; box-shadow:0 4px 20px rgba(0,0,0,0.3); max-width:900px; width:95%; max-height:95vh; overflow-y:auto; z-index:9999; margin-top:20px; margin-bottom:20px;">' +
                '<button class="close-temp-modal" style="position:sticky; top:10px; right:15px; background:#f44336; color:white; border:none; border-radius:50%; width:32px; height:32px; font-size:20px; cursor:pointer; line-height:1; float:right; margin-bottom:-32px; z-index:10000;">&times;</button>' +
                html + '</div>' +
                '<div id="temp-modal-overlay" style="position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:9998;"></div>';
            $('body').append(modalHtml);
            
            // Legg til event handlers for å lukke modal
            $('.close-temp-modal, #temp-modal-overlay').on('click', function() {
                $('#temp-analysis-modal, #temp-modal-overlay').remove();
            });
        }
    }
    
    // Event handlers for AI buttons (delegated)
    $(document).on('click', '.generate-ai-btn', function() {
        const sessionId = $(this).data('session-id');
        const $btn = $(this);
        
        if (!confirm('Vil du generere en AI-evaluering for denne treningsøkten?')) {
            return;
        }
        
        $btn.prop('disabled', true).text('⏳ Genererer...');
        
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_generate_ai_evaluation',
            nonce: blodsporData.nonce,
            session_id: sessionId
        }, function(response) {
            if (response.success) {
                alert('✅ AI-evaluering generert!\n\nRating: ' + response.data.rating + '/5\n\nKlikk "Vis" for å se hele evalueringen.');
                // Refresh the table to show new evaluation
                loadStatistics();
            } else {
                alert('❌ Feil: ' + (response.data || 'Kunne ikke generere evaluering'));
                $btn.prop('disabled', false).text('🤖 Generer');
            }
        }).fail(function() {
            alert('❌ Nettverksfeil. Prøv igjen.');
            $btn.prop('disabled', false).text('🤖 Generer');
        });
    });
    
    $(document).on('click', '.view-ai-btn', function() {
        const sessionId = $(this).data('session-id');
        
        // Load session data and show in analysis modal
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_get_session_analysis',
            nonce: blodsporData.nonce,
            session_id: sessionId
        }, function(response) {
            if (response.success) {
                showAnalysis(response.data);
            } else {
                alert('❌ Kunne ikke laste økt-data');
            }
        });
    });
});
</script>

<style>
.stats-overview {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin: 20px 0;
}

.stat-card {
    background: white;
    padding: 20px;
    border: 1px solid #ddd;
    border-radius: 4px;
    text-align: center;
}

.stat-card h3 {
    margin: 0 0 10px 0;
    font-size: 14px;
    color: #666;
}

.stat-number {
    font-size: 36px;
    font-weight: bold;
    color: #2271b1;
    margin: 10px 0;
}

.stat-label {
    font-size: 12px;
    color: #666;
}

.blodspor-card {
    background: white;
    padding: 20px;
    margin: 20px 0;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.blodspor-card h3 {
    margin-top: 0;
}

#progress-chart {
    display: block;
    margin: 20px auto;
    max-width: 100%;
}

.certification-requirements {
    margin: 15px 0;
}

.cert-item {
    padding: 12px;
    margin: 10px 0;
    border-left: 4px solid #ccc;
    background: #f9f9f9;
}

.cert-item.cert-ok {
    border-left-color: #00a32a;
    background: #f0f6f0;
}

.cert-item.cert-pending {
    border-left-color: #dba617;
    background: #fcf9e8;
}

.cert-item.cert-info {
    border-left-color: #2271b1;
    background: #f0f6fc;
}

.cert-note {
    font-size: 12px;
    color: #666;
    font-style: italic;
}

.cert-summary {
    padding: 20px;
    margin: 20px 0;
    border-radius: 4px;
}

.cert-summary.cert-ready {
    background: #e7f7e7;
    border: 2px solid #00a32a;
}

.cert-summary.cert-not-ready {
    background: #fcf9e8;
    border: 2px solid #dba617;
}

.cert-summary h4 {
    margin-top: 0;
}

.star-rating {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.star-rating input[type="radio"] {
    display: none;
}

.star-rating label {
    cursor: pointer;
    padding: 5px 10px;
    border: 1px solid #ddd;
    border-radius: 3px;
    transition: all 0.2s;
}

.star-rating label:hover {
    background: #f0f0f0;
}

.star-rating input[type="radio"]:checked + label {
    background: #2271b1;
    color: white;
    border-color: #2271b1;
}
</style>
