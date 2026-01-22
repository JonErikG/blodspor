<div class="wrap blodspor-wrap">
    <button id="add-trail-btn" class="button button-primary">
        <span class="dashicons dashicons-plus"></span> Legg nytt spor
    </button>
    
    <div id="trails-list" class="blodspor-list">
        <p>Laster...</p>
    </div>
    
    <!-- Modal for å legge til spor -->
    <div id="trail-modal" class="blodspor-modal" style="display:none;">
        <div class="modal-content modal-large">
            <span class="close">&times;</span>
            <h2>Legg nytt blodspor</h2>
            
            <form id="trail-form">
                <div class="trail-form-container">
                    <div class="trail-form-left">
                        <table class="form-table">
                            <tr>
                                <th><label for="trail-name">Spornavn *</label></th>
                                <td><input type="text" id="trail-name" name="name" required class="regular-text"></td>
                            </tr>
                            <tr>
                                <th><label for="trail-description">Beskrivelse</label></th>
                                <td><textarea id="trail-description" name="description" rows="3" class="large-text"></textarea></td>
                            </tr>
                            <tr>
                                <th><label for="trail-difficulty">Vanskelighetsgrad</label></th>
                                <td>
                                    <select id="trail-difficulty" name="difficulty">
                                        <option value="easy">Lett</option>
                                        <option value="medium">Middels</option>
                                        <option value="hard">Vanskelig</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th><label for="trail-terrain">Terrengtype</label></th>
                                <td>
                                    <select id="trail-terrain" name="terrain_type">
                                        <option value="forest">Skog</option>
                                        <option value="field">Mark/eng</option>
                                        <option value="mixed">Blandet</option>
                                        <option value="rocky">Steinete</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th><label for="trail-age">Sporets alder (timer)</label></th>
                                <td><input type="number" id="trail-age" name="age_hours" min="0" value="12"></td>
                            </tr>
                            <tr>
                                <th><label for="trail-desired-age">Alarm ved alder (timer)</label></th>
                                <td><input type="number" id="trail-desired-age" name="desired_age_hours" min="1" placeholder="F.eks. 8 eller 12"></td>
                            </tr>
                            <tr>
                                <th><label for="trail-blood">Blodmengde (ml)</label></th>
                                <td><input type="number" id="trail-blood" name="blood_amount_ml" min="0" value="300"></td>
                            </tr>
                            <tr>
                                <th><label for="trail-wind">Vindretning</label></th>
                                <td><input type="text" id="trail-wind" name="wind_direction" placeholder="F.eks. nord, medvind"></td>
                            </tr>
                            <tr>
                                <th><label for="trail-temp">Temperatur (°C)</label></th>
                                <td><input type="number" id="trail-temp" name="temperature" step="0.1"></td>
                            </tr>
                            <tr>
                                <th><label for="trail-weather">Værforhold</label></th>
                                <td><input type="text" id="trail-weather" name="weather_conditions" placeholder="F.eks. sol, regn, tørr"></td>
                            </tr>
                            <tr>
                                <th><label for="trail-notes">Notater</label></th>
                                <td><textarea id="trail-notes" name="notes" rows="3" class="large-text"></textarea></td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="trail-form-right">
                        <div id="trail-gps-section">
                            <h3>📍 Legg spor med GPS</h3>
                            <p><strong>Bruk telefonens GPS mens du legger blodsporet.</strong><br>
                            Krever at nettleseren har posisjonstilgang (må være HTTPS).</p>
                            <div class="gps-toolbar" style="margin:8px 0; display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                                <span class="gps-status status-info">Klar</span>
                                <span>| Nøyaktighet: <strong class="gps-accuracy">–</strong></span>
                                <span>| Distanse: <strong class="gps-distance">0 m</strong></span>
                                <span>| Varighet: <strong class="gps-duration">00:00</strong></span>
                            </div>
                            <div style="margin-bottom:8px; display:flex; gap:8px; flex-wrap:wrap;">
                                <button type="button" class="button button-primary gps-start">Start sporlegging</button>
                                <button type="button" class="button button-primary gps-clear">Start på nytt</button>
                                <button type="button" class="button button-primary add-sarleie">Lag sårleie</button>
                            </div>
                            <div id="gps-trail-map" style="height: 500px; width: 100%;"></div>
                        </div>

                        <p id="trail-length-display" style="margin-top:10px;">Lengde: <strong>0 meter</strong></p>
                    </div>
                </div>
                
                <p class="submit">
                    <button type="submit" class="button button-primary">Avslutt spor og lagre</button>
                    <button type="button" class="button button-primary cancel-btn">Avbryt</button>
                </p>
            </form>
        </div>
    </div>
    
    <!-- Modal for å vise spor -->
    <div id="view-trail-modal" class="blodspor-modal" style="display:none;">
        <div class="modal-content modal-large">
            <span class="close">&times;</span>
            <h2 id="view-trail-title">Spor</h2>
            
            <div id="view-trail-content"></div>
            <div id="view-trail-map" style="height: 500px; width: 100%; margin-top: 20px;"></div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    let viewMap;
    // GPS mode state
    let gpsMap, gpsWatchId = null, gpsTracking = false, gpsPoints = [], trailPoints = [], gpsPolyline = null, gpsMarker = null, gpsStartTime = null;
    let gpsPolylines = [];
    let gpsSegments = [[]];
    let gpsLastUpdateTs = 0;
    let wakeLock = null;
    // Start/Slutt markører og sårleie
    let gpsStartMarker = null, gpsEndMarker = null;
    let sarleiePoints = []; // {lat, lng}
    let sarleieLayers = []; // Leaflet lag for sårleie
    let placingSarleie = false;
    const modal = $('#trail-modal');
    const viewModal = $('#view-trail-modal');
    
    // Sjekk om vi kommer fra treningsprogram med forhåndsutfylte verdier
    const urlParams = new URLSearchParams(window.location.search);
    const presetLength = urlParams.get('preset_length');
    const presetAge = urlParams.get('preset_age');
    const presetName = urlParams.get('preset_name');
    
    // Hvis vi har preset verdier, åpne modal automatisk
    if (presetLength || presetAge || presetName) {
        setTimeout(function() {
            $('#add-trail-btn').click();
            if (presetName) $('#trail-name').val(decodeURIComponent(presetName));
            if (presetAge) $('#trail-desired-age').val(presetAge);
            // Fjern URL parametere etter at vi har lest dem
            window.history.replaceState({}, document.title, window.location.pathname);
        }, 500);
    }
    
    // Vis modal
    $('#add-trail-btn').click(function() {
        $('#trail-form')[0].reset();
        gpsPoints = [];
        trailPoints = [];
        modal.show();
        
        // Behold preset verdier hvis de finnes
        if (presetName) $('#trail-name').val(presetName);
        if (presetAge) $('#trail-desired-age').val(presetAge);
        
        setTimeout(function() {
            initGpsMap();
        }, 100);
    });
    
    // Lukk modaler
    $('.close, .cancel-btn').click(function() {
        modal.hide();
        viewModal.hide();
        stopGpsTracking(true);
    });
    
    // Haversine formula
    function calculateDistance(lat1, lon1, lat2, lon2) {
        const R = 6371000; // meter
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
    
    // Tøm spor
    $('#clear-trail').click(function() {
        gpsPoints = [];
        trailPoints = [];
        clearGpsMap();
        $('#trail-length-display strong').text('0 meter');
    });

    // GPS controls
    $('.gps-start').on('click', function() { startGpsTracking(); });
    $('.gps-clear').on('click', function() { gpsPoints = []; trailPoints = []; updateGpsPolyline(); updateGpsStats(null); $('#trail-length-display strong').text('0 meter'); });
    // Legg sårleie-knapp
    $('.add-sarleie').on('click', function() {
        if (gpsTracking && gpsPoints.length > 0) {
            const last = gpsPoints[gpsPoints.length - 1];
            sarleiePoints.push({ lat: last.latitude, lng: last.longitude });
            updateGpsPolyline();
            updateGpsStatus('Sårleie lagt til ved nåværende posisjon', 'success');
        } else if (gpsMap) {
            placingSarleie = true;
            updateGpsStatus('Klikk på kartet for å plassere sårleie', 'info');
        }
    });
    
    // Last inn spor
    function loadTrails() {
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_get_trails',
            nonce: blodsporData.nonce
        }, function(response) {
            if (response.success) {
                displayTrails(response.data);
            }
        });
    }

    // ===== GPS MODE IMPLEMENTATION =====
    function initGpsMap() {
        if (gpsMap) return;
        gpsMap = L.map('gps-trail-map').setView([59.9139, 10.7522], 16);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(gpsMap);
        
        // Prøv å sentrere på brukerens posisjon
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(position) {
                gpsMap.setView([position.coords.latitude, position.coords.longitude], 16);
            }, function() {
                // Feil eller ingen tillatelse, behold standardposisjon
            }, { timeout: 5000 });
        }
        // Klikk for å plassere sårleie når aktivert
        gpsMap.on('click', function(e) {
            if (placingSarleie) {
                sarleiePoints.push({ lat: e.latlng.lat, lng: e.latlng.lng });
                placingSarleie = false;
                updateGpsPolyline();
                updateGpsStatus('Sårleie lagt til', 'success');
            }
        });
    }

    function startGpsTracking() {
        if (!navigator.geolocation) {
            updateGpsStatus('GPS støttes ikke i denne nettleseren', 'error');
            return;
        }
        if (gpsTracking) return;
        gpsTracking = true;
        gpsStartTime = new Date();
        updateGpsStatus('Starter GPS...', 'warning');
        $('.gps-start').prop('disabled', true);

        const options = { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 };
        gpsWatchId = navigator.geolocation.watchPosition(onGpsPosition, onGpsError, options);
        acquireWakeLock();
    }

    function pauseGpsTracking() {
        if (!gpsTracking) return;
        if (gpsWatchId !== null) {
            navigator.geolocation.clearWatch(gpsWatchId);
            gpsWatchId = null;
        }
        updateGpsStatus('GPS pauset', 'warning');
    }

    function stopGpsTracking(silent = false, applyToTrail = false) {
        if (gpsWatchId !== null) {
            navigator.geolocation.clearWatch(gpsWatchId);
            gpsWatchId = null;
        }
        if (!gpsTracking && !silent) return;
        gpsTracking = false;
        $('.gps-start').prop('disabled', false);
        if (!silent) updateGpsStatus('GPS stoppet', 'info');
        releaseWakeLock();

        if (applyToTrail && gpsPoints.length > 1) {
            // Map GPS points into trailPoints and update length
            trailPoints = gpsPoints.map(p => ({ lat: p.latitude, lng: p.longitude, type: 'gps', description: '' }));
            updateTrailLength();
        }
    }

    // Wake Lock to prevent screen sleep during trail laying
    async function acquireWakeLock() {
        try {
            if ('wakeLock' in navigator) {
                wakeLock = await navigator.wakeLock.request('screen');
                console.log('Wake Lock aktivert for spor-legging');
                
                wakeLock.addEventListener('release', async () => {
                    console.log('Wake Lock frigjort');
                    // Prøv å gjenopprette hvis GPS tracking fortsatt er aktiv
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
                alert('⚠️ VIKTIG: Skru av automatisk skjermlås på telefonen din for å unngå å miste GPS-data under spor-legging!');
            }
        } catch (e) {
            console.error('Wake Lock feil:', e);
            alert('⚠️ Kunne ikke låse skjerm. Hold appen aktiv og skjermen PÅ under hele spor-leggingen!');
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

    function onGpsPosition(position) {
        const nowTs = Date.now();
        if (gpsLastUpdateTs && (nowTs - gpsLastUpdateTs) < 2000) {
            // Throttle to 2-second updates
            return;
        }
        gpsLastUpdateTs = nowTs;
        const point = {
            latitude: position.coords.latitude,
            longitude: position.coords.longitude,
            altitude: position.coords.altitude,
            accuracy: position.coords.accuracy,
            speed: position.coords.speed,
            heading: position.coords.heading,
            timestamp: new Date().toISOString()
        };
        // Segment handling to avoid straight-line shortcuts
        const BREAK_DISTANCE = 75; // meters
        const BAD_ACCURACY = 50;   // meters
        const last = gpsPoints.length > 0 ? gpsPoints[gpsPoints.length - 1] : null;
        if (last) {
            const jump = calculateDistance(last.latitude, last.longitude, point.latitude, point.longitude);
            const timeGap = Math.abs(new Date(point.timestamp).getTime() - new Date(last.timestamp || point.timestamp).getTime()) / 1000;
            const shouldBreak = (jump > BREAK_DISTANCE) || (point.accuracy && point.accuracy > BAD_ACCURACY) || (timeGap > 30);
            if (shouldBreak) {
                gpsSegments.push([]);
            }
        }
        gpsPoints.push(point);
        gpsSegments[gpsSegments.length - 1].push(point);
        updateGpsStatus('GPS aktiv', 'success');
        updateGpsStats(point);
        updateGpsMap(point);

        // Update calculated length display live
        if (gpsPoints.length > 1) {
            const dist = calculateGpsTotalDistance();
            $('#trail-length-display strong').text(Math.round(dist) + ' meter');
        }
    }

    function onGpsError(error) {
        let msg = 'GPS-feil: ';
        switch (error.code) {
            case error.PERMISSION_DENIED: msg += 'Tilgang nektet'; break;
            case error.POSITION_UNAVAILABLE: msg += 'Posisjon utilgjengelig'; break;
            case error.TIMEOUT: msg += 'Tidsavbrudd'; break;
            default: msg += 'Ukjent feil';
        }
        updateGpsStatus(msg, 'error');
    }

    function updateGpsStatus(message, type) {
        $('.gps-status').text(message).removeClass().addClass('gps-status status-' + (type || 'info'));
    }

    function updateGpsStats(point) {
        if (point && $('.gps-accuracy').length) {
            $('.gps-accuracy').text(Math.round(point.accuracy) + ' m');
        }
        if (gpsStartTime && $('.gps-duration').length) {
            const duration = Math.floor((new Date() - gpsStartTime) / 1000);
            const minutes = Math.floor(duration / 60);
            const seconds = duration % 60;
            $('.gps-duration').text(String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0'));
        }
        if ($('.gps-distance').length) {
            const dist = calculateGpsTotalDistance();
            $('.gps-distance').text(Math.round(dist) + ' m');
        }
    }

    function updateGpsMap(point) {
        if (!gpsMap) return;
        if (gpsMarker) {
            gpsMap.removeLayer(gpsMarker);
        }
        gpsMarker = L.marker([point.latitude, point.longitude]).addTo(gpsMap);
        updateGpsPolyline();
        gpsMap.setView([point.latitude, point.longitude], 16);
    }

    function updateGpsPolyline() {
        if (!gpsMap) return;
        // Remove previous polylines
        if (gpsPolyline) { gpsMap.removeLayer(gpsPolyline); gpsPolyline = null; }
        gpsPolylines.forEach(pl => gpsMap.removeLayer(pl));
        gpsPolylines = [];
        if (gpsPoints.length > 1) {
            // Draw segments
            gpsSegments.forEach(seg => {
                if (seg.length > 1) {
                    const coords = seg.map(p => [p.latitude, p.longitude]);
                    const pl = L.polyline(coords, { color: 'blue', weight: 3, opacity: 0.7 }).addTo(gpsMap);
                    gpsPolylines.push(pl);
                }
            });
            // Start/Slutt markører
            if (gpsStartMarker) { gpsMap.removeLayer(gpsStartMarker); gpsStartMarker = null; }
            if (gpsEndMarker) { gpsMap.removeLayer(gpsEndMarker); gpsEndMarker = null; }
            const firstPoint = gpsSegments[0] && gpsSegments[0][0];
            const lastPoint = (gpsSegments[gpsSegments.length - 1] || []).slice(-1)[0];
            if (firstPoint) gpsStartMarker = L.marker([firstPoint.latitude, firstPoint.longitude]).bindPopup('Start').addTo(gpsMap);
            if (lastPoint) gpsEndMarker = L.marker([lastPoint.latitude, lastPoint.longitude]).bindPopup('Stopp').addTo(gpsMap);
        }
        // Tegn sårleie på nytt
        sarleieLayers.forEach(l => gpsMap.removeLayer(l));
        sarleieLayers = sarleiePoints.map(p =>
            L.circle([p.lat, p.lng], { radius: 10, color: 'red', weight: 2, fillColor: '#f03', fillOpacity: 0.3 })
             .bindPopup('Sårleie')
             .addTo(gpsMap)
        );
    }

    function clearGpsMap() {
        if (!gpsMap) return;
        if (gpsMarker) { gpsMap.removeLayer(gpsMarker); gpsMarker = null; }
        if (gpsPolyline) { gpsMap.removeLayer(gpsPolyline); gpsPolyline = null; }
        if (gpsStartMarker) { gpsMap.removeLayer(gpsStartMarker); gpsStartMarker = null; }
        if (gpsEndMarker) { gpsMap.removeLayer(gpsEndMarker); gpsEndMarker = null; }
        sarleieLayers.forEach(l => gpsMap.removeLayer(l));
        sarleieLayers = [];
    }

    function calculateGpsTotalDistance() {
        let distance = 0;
        for (let i = 0; i < gpsPoints.length - 1; i++) {
            distance += calculateDistance(
                gpsPoints[i].latitude, gpsPoints[i].longitude,
                gpsPoints[i + 1].latitude, gpsPoints[i + 1].longitude
            );
        }
        return distance;
    }
    
    // Vis spor
    function displayTrails(trails) {
        if (trails.length === 0) {
            $('#trails-list').html('<p>Ingen spor lagt ennå. Klikk på "Legg nytt spor" for å komme i gang.</p>');
            return;
        }
        
        let html = '<div class="trails-grid">';
        trails.forEach(function(trail) {
            const difficultyText = {
                'easy': 'Lett',
                'medium': 'Middels',
                'hard': 'Vanskelig'
            }[trail.difficulty] || trail.difficulty;
            // Beregn nåværende alder
            let nowAge = '';
            if (trail.created_at) {
                const created = new Date(trail.created_at.replace(' ', 'T'));
                const diffMs = Date.now() - created.getTime();
                const diffH = Math.floor(diffMs / 3600000);
                const diffM = Math.floor((diffMs % 3600000) / 60000);
                nowAge = diffH + 't ' + String(diffM).padStart(2, '0') + 'm';
            }
            
            html += `
                <div class="trail-card">
                    <h3>🗺️ ${trail.name}</h3>
                    <p><strong>Lengde:</strong> ${trail.length_meters}m</p>
                    <p><strong>Vanskelighetsgrad:</strong> ${difficultyText}</p>
                    <p><strong>Planlagt alder:</strong> ${trail.age_hours} timer</p>
                    ${nowAge ? `<p><strong>Alder nå:</strong> ${nowAge}</p>` : ''}
                    ${trail.desired_age_hours ? `<p><strong>Alarm:</strong> ${trail.desired_age_hours}t ${trail.alarm_sent ? '(sendt)' : (trail.alarm_at ? 'planlagt ' + trail.alarm_at : '')}</p>` : ''}
                    <p><strong>Blod:</strong> ${trail.blood_amount_ml}ml</p>
                    ${trail.description ? '<p>' + trail.description + '</p>' : ''}
                    <div class="trail-actions">
                        <button class="button button-primary view-trail" data-id="${trail.id}">Se spor</button>
                        <button class="button button-primary delete-trail" data-id="${trail.id}">Slett</button>
                    </div>
                </div>
            `;
        });
        html += '</div>';
        
        $('#trails-list').html(html);
        
        // Bind klikk-hendelser
        $('.view-trail').click(function() {
            viewTrail($(this).data('id'));
        });
        
        $('.delete-trail').click(function() {
            if (confirm('Er du sikker på at du vil slette dette sporet?')) {
                deleteTrail($(this).data('id'));
            }
        });
    }
    
    // Vis spor
    function viewTrail(trailId) {
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_get_trail',
            nonce: blodsporData.nonce,
            trail_id: trailId
        }, function(response) {
            if (response.success) {
                const trail = response.data;
                $('#view-trail-title').text(trail.name);
                
                let html = '<table class="widefat"><tbody>';
                html += `<tr><th>Lengde:</th><td>${trail.length_meters} meter</td></tr>`;
                html += `<tr><th>Vanskelighetsgrad:</th><td>${trail.difficulty}</td></tr>`;
                html += `<tr><th>Terreng:</th><td>${trail.terrain_type}</td></tr>`;
                html += `<tr><th>Planlagt alder:</th><td>${trail.age_hours} timer</td></tr>`;
                // Alder nå
                if (trail.created_at) {
                    const created = new Date(trail.created_at.replace(' ', 'T'));
                    const ageStr = formatAge(created);
                    html += `<tr><th>Alder nå:</th><td><span id="trail-age-now">${ageStr}</span></td></tr>`;
                }
                // Alarm/del
                const desired = trail.desired_age_hours ? parseInt(trail.desired_age_hours, 10) : '';
                const alarmAt = trail.alarm_at ? trail.alarm_at : '';
                const alarmSent = trail.alarm_sent == 1;
                html += `<tr><th>Alarm ved alder:</th><td>
                    <input type="number" id="edit-desired-age" value="${desired}" min="1" style="width:120px;" placeholder="timer"> 
                    <button class="button button-primary" id="save-alarm" data-id="${trail.id}">Lagre</button>
                    <button class="button button-primary" id="cancel-alarm" data-id="${trail.id}" ${desired ? '' : 'disabled'}>Avbryt alarm</button>
                    <div style="margin-top:6px;">
                        ${alarmAt ? `Planlagt: <strong id="alarm-at">${alarmAt}</strong>` : ''}
                        <span id="alarm-countdown" style="margin-left:8px;"></span>
                        ${alarmSent ? '<span class="status-info" style="margin-left:8px;">(sendt)</span>' : ''}
                    </div>
                </td></tr>`;
                html += `<tr><th>Blodmengde:</th><td>${trail.blood_amount_ml} ml</td></tr>`;
                if (trail.description) html += `<tr><th>Beskrivelse:</th><td>${trail.description}</td></tr>`;
                html += '</tbody></table>';
                
                $('#view-trail-content').html(html);
                
                viewModal.show();
                
                // Vis kart
                setTimeout(function() {
                    displayTrailOnMap(trail);
                    // Start levende oppdatering av alder og nedtelling
                    if (trail.created_at) startAgeTicker(trail.created_at);
                    if (trail.alarm_at) startAlarmCountdown(trail.alarm_at);
                    bindAlarmButtons(trail.id);
                }, 100);
            }
        });
    }
    
    // Vis spor på kart
    function displayTrailOnMap(trail) {
        if (viewMap) {
            viewMap.remove();
        }
        
        viewMap = L.map('view-trail-map');
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(viewMap);
        
        if (trail.points && trail.points.length > 0) {
            // Polyline skal ikke inkludere sårleie-punkter
            const pathPts = trail.points.filter(p => p.point_type !== 'sarleie');
            const coords = pathPts.map(p => [parseFloat(p.latitude), parseFloat(p.longitude)]);
            if (coords.length > 0) {
                const line = L.polyline(coords, {color: 'red', weight: 3}).addTo(viewMap);
                // Start/Slutt
                L.marker(coords[0]).bindPopup('Start').addTo(viewMap);
                L.marker(coords[coords.length - 1]).bindPopup('Slutt').addTo(viewMap);
                viewMap.fitBounds(line.getBounds());
            }
            // Tegn sårleie
            trail.points.filter(p => p.point_type === 'sarleie').forEach(function(p) {
                L.circle([parseFloat(p.latitude), parseFloat(p.longitude)], { radius: 10, color: 'red', weight: 2, fillColor: '#f03', fillOpacity: 0.3 })
                    .bindPopup('Sårleie')
                    .addTo(viewMap);
            });
        }
    }

    // Formater alder
    function formatAge(createdDate) {
        const diffMs = Date.now() - createdDate.getTime();
        const h = Math.floor(diffMs / 3600000);
        const m = Math.floor((diffMs % 3600000) / 60000);
        return h + 't ' + String(m).padStart(2, '0') + 'm';
    }

    // Oppdater alder kontinuerlig
    function startAgeTicker(createdAtStr) {
        const created = new Date(createdAtStr.replace(' ', 'T'));
        const el = $('#trail-age-now');
        if (!el.length) return;
        setInterval(function(){ el.text(formatAge(created)); }, 60000);
    }

    // Nedtelling til alarm
    function startAlarmCountdown(alarmAtStr) {
        const el = $('#alarm-countdown');
        if (!el.length) return;
        const alarmTs = new Date(alarmAtStr.replace(' ', 'T')).getTime();
        function tick() {
            const now = Date.now();
            const diff = alarmTs - now;
            if (diff <= 0) {
                el.text('Tid for økt!');
                return;
            }
            const h = Math.floor(diff / 3600000);
            const m = Math.floor((diff % 3600000) / 60000);
            el.text('Tid igjen: ' + h + 't ' + String(m).padStart(2,'0') + 'm');
        }
        tick();
        setInterval(tick, 60000);
    }

    // Lagre/avbryt alarm-knapper
    function bindAlarmButtons(trailId) {
        $('#save-alarm').off('click').on('click', function(){
            const desired = parseInt($('#edit-desired-age').val(), 10);
            if (!desired || desired < 1) { alert('Oppgi antall timer'); return; }
            $.post(blodsporData.ajax_url, {
                action: 'blodspor_update_trail_alarm',
                nonce: blodsporData.nonce,
                trail_id: trailId,
                desired_age_hours: desired
            }, function(resp){
                if (resp.success) {
                    // Reload details
                    viewTrail(trailId);
                    loadTrails();
                    alert('Alarm oppdatert');
                } else {
                    alert('Feil: ' + resp.data);
                }
            });
        });

        $('#cancel-alarm').off('click').on('click', function(){
            if (!confirm('Avbryte alarm?')) return;
            $.post(blodsporData.ajax_url, {
                action: 'blodspor_cancel_trail_alarm',
                nonce: blodsporData.nonce,
                trail_id: trailId
            }, function(resp){
                if (resp.success) {
                    viewTrail(trailId);
                    loadTrails();
                } else {
                    alert('Feil: ' + resp.data);
                }
            });
        });
    }
    
    // Slett spor
    function deleteTrail(trailId) {
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_delete_trail',
            nonce: blodsporData.nonce,
            trail_id: trailId
        }, function(response) {
            if (response.success) {
                loadTrails();
            }
        });
    }
    
    // Lagre spor
    $('#trail-form').submit(function(e) {
        e.preventDefault();
        // If GPS points exist but not yet applied, apply them
        if (trailPoints.length < 2 && typeof gpsPoints !== 'undefined' && gpsPoints.length >= 2) {
            trailPoints = gpsPoints.map(p => ({ lat: p.latitude, lng: p.longitude, type: 'gps', description: '' }));
            updateTrailLength();
        }

        if (trailPoints.length < 2) {
            alert('Du må legge til minst 2 punkter i sporet');
            return;
        }
        
        const trailData = {
            name: $('#trail-name').val(),
            description: $('#trail-description').val(),
            difficulty: $('#trail-difficulty').val(),
            terrain_type: $('#trail-terrain').val(),
            age_hours: $('#trail-age').val(),
            desired_age_hours: $('#trail-desired-age').val(),
            blood_amount_ml: $('#trail-blood').val(),
            wind_direction: $('#trail-wind').val(),
            temperature: $('#trail-temp').val(),
            weather_conditions: $('#trail-weather').val(),
            notes: $('#trail-notes').val(),
            length_meters: $('input[name="length_meters"]').val()
        };
        
        // Kombiner sårleie-punkter for lagring (som egen point_type)
        const pointsToSave = trailPoints.concat(sarleiePoints.map(p => ({ lat: p.lat, lng: p.lng, type: 'sarleie', description: 'sårleie' })));

        $.post(blodsporData.ajax_url, {
            action: 'blodspor_create_trail',
            nonce: blodsporData.nonce,
            trail: trailData,
            points: JSON.stringify(pointsToSave)
        }, function(response) {
            if (response.success) {
                modal.hide();
                loadTrails();
                alert('Spor lagret!');
            } else {
                alert('Feil: ' + response.data);
            }
        });
    });
    
    // Last inn ved oppstart
    loadTrails();
});
</script>
