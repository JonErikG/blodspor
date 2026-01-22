<div class="wrap blodspor-wrap">
    <h1>Treningsøkter</h1>
    
    <div style="margin-bottom: 15px;">
        <button id="start-session-btn" class="button button-primary">
            <span class="dashicons dashicons-controls-play"></span> Start ny treningsøkt
        </button>
        <a href="<?php echo esc_url(home_url('/blodspor-statistikk')); ?>" class="button">
            <span class="dashicons dashicons-chart-bar"></span> Se statistikk og fremgang
        </a>
    </div>
    
    <div id="sessions-list" class="blodspor-list">
        <p>Laster...</p>
    </div>
    
    <!-- Modal for å starte økt -->
    <div id="session-modal" class="blodspor-modal" style="display:none;">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Start treningsøkt</h2>
            
            <form id="session-form">
                <table class="form-table">
                    <tr>
                        <th><label for="session-dog">Velg hund *</label></th>
                        <td>
                            <select id="session-dog" name="dog_id" required>
                                <option value="">-- Velg hund --</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="session-trail">Velg spor (valgfritt)</label></th>
                        <td>
                            <select id="session-trail" name="trail_id">
                                <option value="">-- Fritrening (uten planlagt spor) --</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="session-notes">Notater</label></th>
                        <td><textarea id="session-notes" name="notes" rows="4" class="large-text" placeholder="F.eks. værforhold, hundens form, etc."></textarea></td>
                    </tr>
                </table>
                
                <div class="notice notice-info">
                    <p><strong>Tips:</strong> Når du starter økten, vil GPS-tracking starte automatisk. Husk å ha GPS aktivert på enheten din.</p>
                </div>
                
                <p class="submit">
                    <button type="submit" class="button button-primary">Start økt og aktiver GPS</button>
                    <button type="button" class="button button-primary cancel-btn">Avbryt</button>
                </p>
            </form>
        </div>
    </div>
    
    <!-- Modal for aktiv treningsøkt -->
    <div id="active-session-modal" class="blodspor-modal" style="display:none;">
        <div class="modal-content modal-large">
            <h2>🏃 Treningsøkt pågår</h2>
            
            <div class="notice notice-warning" style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 10px; margin: 10px 0;">
                <p style="margin: 0;"><strong>⚠️ VIKTIG:</strong> Hold skjermen PÅ og appen åpen under hele økten! GPS-tracking stopper hvis skjermen låses eller du bytter app.</p>
            </div>
            
            <div id="session-info">
                <p><strong>Hund:</strong> <span id="active-dog-name"></span></p>
                <p><strong>Spor:</strong> <span id="active-trail-name"></span></p>
                <p><strong>Varighet:</strong> <span id="session-duration">00:00</span></p>
                <p><strong>Distanse:</strong> <span id="session-distance">0 m</span></p>
                <p><strong>GPS-status:</strong> <span id="gps-status">Venter...</span></p>
                <p><strong>Nøyaktighet:</strong> <span id="gps-accuracy">-</span></p>
            </div>
            
            <div id="session-map" style="height: 400px; width: 100%; margin: 20px 0;"></div>
            
            <p class="submit">
                <button id="complete-session-btn" class="button button-primary button-hero">
                    <span class="dashicons dashicons-yes"></span> Fullfør økt
                </button>
                <button id="cancel-session-btn" class="button button-primary button-hero">Avbryt økt</button>
            </p>
        </div>
    </div>
    
    <!-- Modal for å vise analyse -->
    <div id="analysis-modal" class="blodspor-modal" style="display:none;">
        <div class="modal-content modal-large">
            <span class="close">&times;</span>
            <h2>📊 Analyse av treningsøkt</h2>
            
            <div id="analysis-content"></div>
        </div>
    </div>
    
    <!-- Modal for evaluering før fullføring -->
    <div id="evaluation-modal" class="blodspor-modal" style="display:none;">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>📝 Evaluer treningsøkten</h2>
            
            <form id="evaluation-form">
                <table class="form-table">
                    <tr>
                        <th><label for="eval-found-bed">Fant hunden sårleiet?</label></th>
                        <td>
                            <select id="eval-found-bed" name="found_bed">
                                <option value="">-- Velg --</option>
                                <option value="1">✅ Ja</option>
                                <option value="0">❌ Nei</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="eval-errors">Antall utspor/feil</label></th>
                        <td>
                            <input type="number" id="eval-errors" name="error_count" min="0" value="0" class="small-text">
                            <p class="description">Hvor mange ganger mistet hunden sporet eller tok feil retning?</p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="eval-rating">Helhetsinntrykk</label></th>
                        <td>
                            <div class="star-rating">
                                <input type="radio" id="star5" name="rating" value="5"><label for="star5">⭐⭐⭐⭐⭐</label>
                                <input type="radio" id="star4" name="rating" value="4"><label for="star4">⭐⭐⭐⭐</label>
                                <input type="radio" id="star3" name="rating" value="3"><label for="star3">⭐⭐⭐</label>
                                <input type="radio" id="star2" name="rating" value="2"><label for="star2">⭐⭐</label>
                                <input type="radio" id="star1" name="rating" value="1"><label for="star1">⭐</label>
                            </div>
                            <p class="description">5 stjerner = Utmerket, 1 stjerne = Trenger mer øvelse</p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="eval-notes">Spesifikke observasjoner</label></th>
                        <td>
                            <textarea id="eval-notes" name="evaluation_notes" rows="4" class="large-text" placeholder="F.eks. God markering ved sving, usikker i starten, bra konsentrasjon..."></textarea>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" class="button button-primary">Fullfør økt med evaluering</button>
                    <button type="button" class="button cancel-eval-btn">Avbryt</button>
                </p>
            </form>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    let activeSessionId = null;
    let sessionStartTime = null;
    let gpsWatchId = null;
    let sessionMap = null;
    let sessionPolyline = null;
    let sessionPolylines = [];
    let plannedPolyline = null;
    let plannedMarkers = [];
    let wakeLock = null;
    let currentPosition = null;
    let trackingPoints = [];
    let lastGpsUpdateTs = 0;
    let xexunPollInterval = null;
    let xexunLastId = 0;
    let xexunDogId = null;
    const TRACK_BREAK_DISTANCE_M = 75; // break line if jump > 75m
    const TRACK_BAD_ACCURACY_M = 50;   // break line if accuracy too poor
    
    // Custom dog icon for Xexun GPS marker
    const dogIcon = L.divIcon({
        className: 'dog-marker',
        html: '<div style="background: #ff6b35; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 3px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.4); font-size: 20px;">🐕</div>',
        iconSize: [36, 36],
        iconAnchor: [18, 18],
        popupAnchor: [0, -18]
    });
    
    // Phone GPS marker (blue)
    const phoneIcon = L.divIcon({
        className: 'phone-marker',
        html: '<div style="background: #2271b1; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 3px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3); font-size: 16px;">📍</div>',
        iconSize: [30, 30],
        iconAnchor: [15, 15],
        popupAnchor: [0, -15]
    });
    
    // Start marker (green flag)
    const startIcon = L.divIcon({
        className: 'start-marker',
        html: '<div style="background: #00a32a; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 3px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.4); font-size: 18px;">🏁</div>',
        iconSize: [32, 32],
        iconAnchor: [16, 16],
        popupAnchor: [0, -16]
    });
    
    // End marker (red flag)
    const endIcon = L.divIcon({
        className: 'end-marker',
        html: '<div style="background: #d63638; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 3px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.4); font-size: 18px;">🎯</div>',
        iconSize: [32, 32],
        iconAnchor: [16, 16],
        popupAnchor: [0, -16]
    });
    
    const modal = $('#session-modal');
    const activeModal = $('#active-session-modal');
    const analysisModal = $('#analysis-modal');
    const evaluationModal = $('#evaluation-modal');
    
    // Vis modal
    $('#start-session-btn').click(function() {
        loadDogs();
        loadTrails();
        $('#session-form')[0].reset();
        modal.show();
    });
    
    // Lukk modaler
    $('.close, .cancel-btn, .cancel-eval-btn').click(function() {
        modal.hide();
        analysisModal.hide();
        evaluationModal.hide();
    });
    
    // Last inn hunder
    function loadDogs() {
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_get_dogs',
            nonce: blodsporData.nonce
        }, function(response) {
            if (response.success) {
                let options = '<option value="">-- Velg hund --</option>';
                response.data.forEach(function(dog) {
                    // Lagre GPS-kilde som data-attributt
                    const gpsSource = dog.gps_source || 'phone';
                    const imei = dog.xexun_imei || '';
                    options += `<option value="${dog.id}" data-gps-source="${gpsSource}" data-xexun-imei="${imei}">${dog.name}</option>`;
                });
                $('#session-dog').html(options);
            }
        });
    }
    
    // Last inn spor
    function loadTrails() {
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_get_trails',
            nonce: blodsporData.nonce
        }, function(response) {
            if (response.success) {
                let options = '<option value="">-- Fritrening (uten planlagt spor) --</option>';
                response.data.forEach(function(trail) {
                    options += `<option value="${trail.id}">${trail.name} (${trail.length_meters}m)</option>`;
                });
                $('#session-trail').html(options);
            }
        });
    }
    
    // Start økt
    $('#session-form').submit(function(e) {
        e.preventDefault();
        
        // Hent GPS-kilde direkte fra valgt option
        const selectedOption = $('#session-dog option:selected');
        const gpsSource = selectedOption.data('gps-source') || 'phone';
        const xexunImei = selectedOption.data('xexun-imei') || '';
        
        const sessionData = {
            dog_id: $('#session-dog').val(),
            trail_id: $('#session-trail').val(),
            notes: $('#session-notes').val()
        };
        
        // Start økten
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_start_session',
            nonce: blodsporData.nonce,
            session: sessionData
        }, function(response) {
            if (response.success) {
                activeSessionId = response.data.session_id;
                sessionStartTime = new Date();
                modal.hide();
                // Send GPS-informasjon til startActiveSession
                const dog = {
                    gps_source: gpsSource,
                    xexun_imei: xexunImei
                };
                startActiveSession(sessionData, dog);
            } else {
                alert('Feil: ' + response.data);
            }
        });
    });
    
    // Start aktiv økt
    function startActiveSession(sessionData, dog) {
        $('#active-dog-name').text($('#session-dog option:selected').text());
        $('#active-trail-name').text($('#session-trail option:selected').text());
        activeModal.show();
        
        // Initialiser kart
        setTimeout(function() {
            initSessionMap();
            // Hvis spor valgt, hent og tegn planlagt rute i rødt
            const trailId = $('#session-trail').val();
            if (trailId) {
                $.post(blodsporData.ajax_url, {
                    action: 'blodspor_get_trail',
                    nonce: blodsporData.nonce,
                    trail_id: trailId
                }, function(response) {
                    if (response.success && response.data && response.data.points && response.data.points.length) {
                        drawPlannedTrail(response.data);
                    }
                });
            }
        }, 100);
        
        // Start GPS tracking basert på GPS-kilde
        if (dog && dog.gps_source === 'xexun') {
            // Xexun GPS - ikke start telefon GPS
            $('#gps-status').html('🐕 Bruker Xexun GPS-halsbånd<br><small>Data mottas automatisk fra enheten</small>');
            console.log('GPS-kilde: Xexun (IMEI: ' + dog.xexun_imei + ')');
            xexunDogId = sessionData.dog_id;
            xexunLastId = 0;
            stopXexunPolling();
            startXexunPolling();
        } else {
            // Telefon GPS eller fallback
            stopXexunPolling();
            startGPSTracking();
        }
        
        acquireWakeLock();
        
        // Start tidtaker
        updateSessionDuration();
    }
    
    // Initialiser kart
    function initSessionMap() {
        if (sessionMap) {
            sessionMap.remove();
        }
        
        sessionMap = L.map('session-map').setView([59.9139, 10.7522], 13);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(sessionMap);
    }

    function drawPlannedTrail(trail) {
        // Fjern eksisterende planlagt visning
        if (plannedPolyline) {
            sessionMap.removeLayer(plannedPolyline);
            plannedPolyline = null;
        }
        plannedMarkers.forEach(m => sessionMap.removeLayer(m));
        plannedMarkers = [];

        // Polyline basert på ikke-sårleie-punkter
        const pathPts = trail.points.filter(p => p.point_type !== 'sarleie');
        const coords = pathPts.map(p => [parseFloat(p.latitude), parseFloat(p.longitude)]);
        if (coords.length === 0) return;
        plannedPolyline = L.polyline(coords, { color: 'red', weight: 3, opacity: 0.9 }).addTo(sessionMap);
        // Start/Slutt markører med egne ikoner
        plannedMarkers.push(L.marker(coords[0], { icon: startIcon }).bindPopup('🏁 Start').addTo(sessionMap));
        plannedMarkers.push(L.marker(coords[coords.length - 1], { icon: endIcon }).bindPopup('🎯 Slutt').addTo(sessionMap));
        // Sårleie-markører
        trail.points.filter(p => p.point_type === 'sarleie').forEach(function(p){
            plannedMarkers.push(
                L.circle([parseFloat(p.latitude), parseFloat(p.longitude)], { radius: 10, color: 'red', weight: 2, fillColor: '#f03', fillOpacity: 0.3 })
                  .bindPopup('Sårleie')
                  .addTo(sessionMap)
            );
        });
        sessionMap.fitBounds(plannedPolyline.getBounds());
    }
    
    // Start GPS tracking
    function startGPSTracking() {
        if (!navigator.geolocation) {
            $('#gps-status').text('❌ GPS ikke støttet av nettleseren');
            return;
        }
        
        $('#gps-status').text('🔄 Starter GPS...');
        
        gpsWatchId = navigator.geolocation.watchPosition(
            function(position) {
                updateGPSPosition(position);
            },
            function(error) {
                $('#gps-status').text('❌ GPS-feil: ' + error.message);
            },
            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0
            }
        );
    }

    // Start polling Xexun GPS via AJAX
    function startXexunPolling() {
        if (xexunPollInterval) {
            clearInterval(xexunPollInterval);
        }
        if (!xexunDogId) {
            return;
        }
        xexunPollInterval = setInterval(fetchXexunGPSData, 1000);
        fetchXexunGPSData();
    }

    function stopXexunPolling() {
        if (xexunPollInterval) {
            clearInterval(xexunPollInterval);
            xexunPollInterval = null;
        }
    }

    function fetchXexunGPSData() {
        if (!xexunDogId) {
            return;
        }
        $.ajax({
            url: blodsporData.ajax_url,
            type: 'POST',
            data: {
                action: 'blodspor_get_xexun_gps',
                nonce: blodsporData.nonce,
                dog_id: xexunDogId,
                last_id: xexunLastId
            },
            success: function(response) {
                if (!response.success || !response.data || !response.data.length) {
                    console.log('Xexun poll: ingen nye punkter');
                    return;
                }
                console.log('Xexun poll: mottok', response.data.length, 'punkter');
                response.data.forEach(function(gpsData) {
                    const point = {
                        latitude: parseFloat(gpsData.latitude),
                        longitude: parseFloat(gpsData.longitude),
                        altitude: parseFloat(gpsData.altitude || 0),
                        accuracy: parseFloat(gpsData.accuracy || 10),
                        speed: parseFloat(gpsData.speed || 0),
                        heading: parseFloat(gpsData.heading || 0),
                        timestamp: new Date(gpsData.timestamp || Date.now()).getTime()
                    };

                    const last = trackingPoints.length > 0 ? trackingPoints[trackingPoints.length - 1] : null;
                    if (last && last.latitude && last.longitude) {
                        const jump = calculateDistance(last.latitude, last.longitude, point.latitude, point.longitude);
                        const timeGap = (point.timestamp - (last.timestamp || Date.now())) / 1000;
                        const shouldBreak = (jump > TRACK_BREAK_DISTANCE_M) || (point.accuracy && point.accuracy > TRACK_BAD_ACCURACY_M) || (timeGap > 30);
                        if (shouldBreak) {
                            trackingPoints.push({ break: true });
                        }
                    }

                    trackingPoints.push(point);
                    $('#gps-status').text('🐕 GPS aktiv fra halsbånd');
                    $('#gps-accuracy').text(Math.round(point.accuracy) + ' meter');
                    updateSessionMap();
                    updateSessionDistance();

                    if (gpsData.id) {
                        xexunLastId = gpsData.id;
                    }
                });
            },
            error: function(xhr, status, error) {
                console.error('Feil ved henting av Xexun GPS-data:', error);
            }
        });
    }

    // Wake Lock to prevent screen sleep during tracking
    async function acquireWakeLock() {
        try {
            if ('wakeLock' in navigator) {
                wakeLock = await navigator.wakeLock.request('screen');
                console.log('Wake Lock aktivert for økt');
                
                wakeLock.addEventListener('release', async () => {
                    console.log('Wake Lock frigjort');
                    // Prøv å gjenopprette hvis tracking fortsatt er aktiv
                    if (gpsWatchId !== null && document.visibilityState === 'visible') {
                        try {
                            wakeLock = await navigator.wakeLock.request('screen');
                            console.log('Wake Lock gjenopprettet');
                        } catch (e) {
                            console.warn('Kunne ikke gjenopprette Wake Lock', e);
                        }
                    }
                });
            } else {
                console.warn('Wake Lock ikke støttet');
                alert('⚠️ VIKTIG: Skru av automatisk skjermlås på telefonen din for å unngå å miste GPS-data under tracking!');
            }
        } catch (e) {
            console.error('Wake Lock feil:', e);
            alert('⚠️ Kunne ikke låse skjerm. Hold appen aktiv og skjermen PÅ under hele økten!');
        }
    }

    function releaseWakeLock() {
        try {
            if (wakeLock) {
                wakeLock.release();
                console.log('Wake Lock frigjort manuelt');
            }
            wakeLock = null;
        } catch (e) {
            console.warn('Feil ved frigjøring av Wake Lock', e);
        }
    }
    
    // Oppdater GPS-posisjon
    function updateGPSPosition(position) {
        $('#gps-status').text('✅ GPS aktiv');
        $('#gps-accuracy').text(Math.round(position.coords.accuracy) + ' meter');
        const nowTs = Date.now();
        if (lastGpsUpdateTs && (nowTs - lastGpsUpdateTs) < 2000) {
            // Throttle updates to at least every 2 seconds
            return;
        }
        lastGpsUpdateTs = nowTs;
        
        currentPosition = {
            latitude: position.coords.latitude,
            longitude: position.coords.longitude,
            altitude: position.coords.altitude,
            accuracy: position.coords.accuracy,
            speed: position.coords.speed,
            heading: position.coords.heading,
            timestamp: Date.now()
        };
        
        // Decide whether to break the track to avoid drawing shortcuts
        const last = trackingPoints.length > 0 ? trackingPoints[trackingPoints.length - 1] : null;
        if (last) {
            const jump = calculateDistance(last.latitude, last.longitude, currentPosition.latitude, currentPosition.longitude);
            const timeGap = (currentPosition.timestamp - (last.timestamp || Date.now())) / 1000;
            const shouldBreak = (jump > TRACK_BREAK_DISTANCE_M) || (currentPosition.accuracy && currentPosition.accuracy > TRACK_BAD_ACCURACY_M) || (timeGap > 30);
            if (shouldBreak) {
                // Insert a sentinel to indicate a segment break
                trackingPoints.push({ break: true });
            }
        }
        trackingPoints.push(currentPosition);
        
        // Lagre GPS-punkt til database
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_save_gps_point',
            nonce: blodsporData.nonce,
            session_id: activeSessionId,
            gps: currentPosition
        });
        
        // Oppdater kart
        updateSessionMap();
        
        // Oppdater distanse
        updateSessionDistance();
    }
    
    // Oppdater kart
    function updateSessionMap() {
        if (!sessionMap || trackingPoints.length === 0) return;
        
        // Remove previous polylines
        if (sessionPolyline) {
            sessionMap.removeLayer(sessionPolyline);
            sessionPolyline = null;
        }
        sessionPolylines.forEach(pl => sessionMap.removeLayer(pl));
        sessionPolylines = [];
        
        // Build segments: split on entries with {break:true}
        let segment = [];
        const segments = [];
        trackingPoints.forEach(p => {
            if (p.break) {
                if (segment.length > 1) segments.push(segment);
                segment = [];
            } else if (p.latitude && p.longitude) {
                segment.push([p.latitude, p.longitude]);
            }
        });
        if (segment.length > 1) segments.push(segment);
        
        // Draw each segment
        segments.forEach(seg => {
            const pl = L.polyline(seg, { color: 'blue', weight: 3 }).addTo(sessionMap);
            sessionPolylines.push(pl);
        });
        
        // Center map on last valid position
        const lastPoint = [...trackingPoints].reverse().find(p => p.latitude && p.longitude);
        if (lastPoint) {
            const lastCoord = [lastPoint.latitude, lastPoint.longitude];
            sessionMap.setView(lastCoord, 15);
            // Current position marker - use dog icon for Xexun, phone icon otherwise
            if (window._currentPosMarker) {
                sessionMap.removeLayer(window._currentPosMarker);
            }
            const isXexun = xexunDogId !== null;
            const markerIcon = isXexun ? dogIcon : phoneIcon;
            window._currentPosMarker = L.marker(lastCoord, { icon: markerIcon })
                .addTo(sessionMap)
                .bindPopup(isXexun ? '🐕 Hundens posisjon (GPS-halsbånd)' : '📍 Din posisjon (telefon)');
        }
    }
    
    // Oppdater varighet
    function updateSessionDuration() {
        setInterval(function() {
            if (!sessionStartTime) return;
            
            const now = new Date();
            const diff = now - sessionStartTime;
            const minutes = Math.floor(diff / 60000);
            const seconds = Math.floor((diff % 60000) / 1000);
            
            $('#session-duration').text(
                String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0')
            );
        }, 1000);
    }
    
    // Oppdater distanse
    function updateSessionDistance() {
        let distance = 0;
        for (let i = 0; i < trackingPoints.length - 1; i++) {
            const p1 = trackingPoints[i];
            const p2 = trackingPoints[i + 1];
            if (!p1 || !p2 || p1.break || p2.break || !p1.latitude || !p2.latitude || !p1.longitude || !p2.longitude) {
                continue;
            }
            distance += calculateDistance(p1.latitude, p1.longitude, p2.latitude, p2.longitude);
        }
        $('#session-distance').text(Math.round(distance) + ' m');
    }
    
    // Haversine formula
    function calculateDistance(lat1, lon1, lat2, lon2) {
        const R = 6371000;
        const φ1 = lat1 * Math.PI / 180;
        const φ2 = lat2 * Math.PI / 180;
        const Δφ = (lat2 - lat1) * Math.PI / 180;
        const Δλ = (lon2 - lon1) * Math.PI / 180;
        
        const a = Math.sin(Δφ / 2) * Math.sin(Δφ / 2) +
                  Math.cos(φ1) * Math.cos(φ2) *
                  Math.sin(Δλ / 2) * Math.sin(Δλ / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        
        return R * c;
    }
    
    // Fullfør økt - vis evaluering først
    $('#complete-session-btn').click(function() {
        activeModal.hide();
        $('#evaluation-form')[0].reset();
        evaluationModal.show();
    });
    
    // Lagre evaluering og fullfør økt
    $('#evaluation-form').submit(function(e) {
        e.preventDefault();
        
        // Stopp GPS
        if (gpsWatchId) {
            navigator.geolocation.clearWatch(gpsWatchId);
        }
        stopXexunPolling();
        
        const evalData = {
            action: 'blodspor_complete_session',
            nonce: blodsporData.nonce,
            session_id: activeSessionId,
            found_bed: $('#eval-found-bed').val(),
            error_count: $('#eval-errors').val(),
            rating: $('input[name="rating"]:checked').val(),
            evaluation_notes: $('#eval-notes').val()
        };
        
        $.post(blodsporData.ajax_url, evalData, function(response) {
            if (response.success) {
                evaluationModal.hide();
                alert('Treningsøkt fullført med evaluering!');
                
                // Vis analyse hvis tilgjengelig
                if (response.data.analysis) {
                    showAnalysis(response.data.analysis);
                }
                
                // Reset
                resetSession();
                loadSessions();
            }
        });
    });
    
    // Avbryt økt
    $('#cancel-session-btn').click(function() {
        if (!confirm('Er du sikker på at du vil avbryte økten?')) return;
        
        if (gpsWatchId) {
            navigator.geolocation.clearWatch(gpsWatchId);
        }
        
        activeModal.hide();
        resetSession();
    });
    
    // Reset økt
    function resetSession() {
        activeSessionId = null;
        sessionStartTime = null;
        gpsWatchId = null;
        trackingPoints = [];
        xexunDogId = null;
        xexunLastId = 0;
        stopXexunPolling();
    }
    
    // Vis analyse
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
            html += '<h3>⚠️ Avvikspunkter</h3>';
            html += '<p>Punkter hvor hunden avvikte mer enn 10 meter fra planlagt spor:</p>';
            html += '<ul>';
            analysis.deviation_points.forEach(function(point, index) {
                html += `<li>Avvik ${index + 1}: ${Math.round(point.distance)} meter fra sporet</li>`;
            });
            html += '</ul>';
        }
        
        html += '</div>';
        
        $('#analysis-content').html(html);
        analysisModal.show();
    }
    
    // Generer AI-evaluering for en eksisterende økt
    window.generateAIEvaluation = function(sessionId) {
        if (!confirm('Vil du generere AI-evaluering for denne økten?\n\nDette vil overskrive eksisterende AI-evaluering hvis den finnes.')) {
            return;
        }
        
        const $button = $('[data-session-id="' + sessionId + '"]');
        const originalText = $button.text();
        $button.prop('disabled', true).text('Genererer...');
        
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_generate_ai_evaluation',
            nonce: blodsporData.nonce,
            session_id: sessionId
        }, function(response) {
            $button.prop('disabled', false).text(originalText);
            
            if (response.success) {
                alert('✅ AI-evaluering generert!');
                
                // Vis evalueringen
                const analysis = {
                    ai_evaluation: response.data.evaluation,
                    ai_rating: response.data.rating,
                    ai_suggestions: response.data.suggestions
                };
                showAnalysis(analysis);
                
                // Oppdater økt-listen
                loadSessions();
            } else {
                alert('❌ Feil: ' + response.data);
            }
        }).fail(function() {
            $button.prop('disabled', false).text(originalText);
            alert('❌ Feil ved generering av AI-evaluering');
        });
    };
    
    // Last inn økter
    function loadSessions() {
        $('#sessions-list').html('<p>Velg en hund for å se treningsøkter.</p>');
    }
    
    loadSessions();
});
</script>
