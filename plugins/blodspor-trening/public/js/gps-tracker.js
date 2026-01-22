// Blodspor GPS Tracker

(function($) {
    'use strict';
    
    class BlodsporGPSTracker {
        constructor() {
            this.watchId = null;
            this.isTracking = false;
            this.trackingPoints = [];
            this.trackingSegments = [[]];
            this.sessionId = null;
            this.startTime = null;
            this.map = null;
            this.polyline = null;
            this.polylines = [];
            this.currentMarker = null;
            this.lastUpdateTs = 0;
            this.wakeLock = null;
            this.visibilityChangeHandler = null;
            this.backgroundPointsQueue = [];
            
            this.init();
        }
        
        init() {
            console.log('GPS Tracker initialisert');
            console.log('blodsporData:', typeof blodsporData !== 'undefined' ? blodsporData : 'undefined');
            
            // Check if geolocation is supported
            if (!navigator.geolocation) {
                this.showError('GPS/geolocation støttes ikke av denne nettleseren.');
                return;
            }
            
            // Initialize map container if tracker view exists
            if ($('#gps-map').length) {
                this.initializeMapContainer();
            }
            
            this.bindEvents();
        }
        
        initializeMapContainer() {
            // Ensure the map container has proper height
            const mapEl = $('#gps-map');
            if (mapEl.length && !mapEl.height()) {
                mapEl.css('height', '500px');
                console.log('Map container height set');
            }
        }
        
        bindEvents() {
            // Start tracking button
            $(document).on('click', '.start-tracking', () => {
                this.startTracking();
            });
            
            // Stop tracking button
            $(document).on('click', '.stop-tracking', () => {
                this.stopTracking();
            });
            
            // Pause tracking button
            $(document).on('click', '.pause-tracking', () => {
                this.pauseTracking();
            });
        }
        
        startTracking() {
            if (this.isTracking) {
                console.warn('Tracking er allerede aktiv');
                return;
            }
            
            // Check if using Xexun GPS collar instead of phone GPS
            if (typeof blodsporDogConfig !== 'undefined' && blodsporDogConfig.gps_source === 'xexun') {
                console.log('GPS-kilde: Xexun halsbånd (ingen telefon GPS nødvendig)');
                this.startTrackingWithoutPhoneGPS();
                return;
            }
            
            console.log('Starter GPS tracking (telefon)...');
            this.isTracking = true;
            this.startTime = new Date();
            this.trackingPoints = [];
            this.backgroundPointsQueue = [];
            
            // Update UI
            $('.start-tracking').prop('disabled', true);
            $('.stop-tracking, .pause-tracking').prop('disabled', false);
            this.updateStatus('Starter GPS...', 'warning');
            
            // Show warning about keeping app active
            this.showBackgroundWarning();
            
            // Request high accuracy position
            const options = {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0
            };
            
            this.watchId = navigator.geolocation.watchPosition(
                (position) => this.handlePosition(position),
                (error) => this.handleError(error),
                options
            );
            
            this.acquireWakeLock();
            this.setupVisibilityHandler();
            this.saveTrackingState();
        }
        
        stopTracking() {
            if (!this.isTracking) {
                return;
            }
            
            console.log('Stopper GPS tracking');
            this.isTracking = false;
            
            if (this.watchId !== null) {
                navigator.geolocation.clearWatch(this.watchId);
                this.watchId = null;
            }
            
            // Stop Xexun polling if active
            if (this.xexunPollInterval) {
                clearInterval(this.xexunPollInterval);
                this.xexunPollInterval = null;
                console.log('Xexun polling stoppet');
            }
            
            // Update UI
            $('.start-tracking').prop('disabled', false);
            $('.stop-tracking, .pause-tracking').prop('disabled', true);
            this.updateStatus('Tracking stoppet', 'info');
            
            // Process any queued background points
            this.processBackgroundQueue();
            
            // Save session if there are points
            if (this.trackingPoints.length > 0) {
                this.saveSession();
            }

            this.releaseWakeLock();
            this.removeVisibilityHandler();
            this.clearTrackingState();
        }
        
        startTrackingWithoutPhoneGPS() {
            // For Xexun GPS collar - don't request phone GPS
            console.log('Starter tracking med Xexun GPS halsbånd');
            this.isTracking = true;
            this.startTime = new Date();
            this.trackingPoints = [];
            this.backgroundPointsQueue = [];
            this.xexunLastId = 0; // Track last received GPS ID for polling
            
            // Update UI
            $('.start-tracking').prop('disabled', true);
            $('.stop-tracking, .pause-tracking').prop('disabled', false);
            this.updateStatus('🐕 Venter på Xexun GPS...', 'warning');
            
            // Show info message about Xexun
            this.showMessage('GPS-data kommer fra Xexun halsbåndet. Data mottas automatisk fra enheten.', 'info');
            
            // Don't request watchPosition - GPS data comes from webhook instead
            // Start polling for new GPS data from Xexun device
            this.startXexunPolling();
            
            // Acquire wake lock if available
            this.acquireWakeLock();
        }
        
        startXexunPolling() {
            // Poll for new GPS data from Xexun device every 1 second
            if (this.xexunPollInterval) {
                clearInterval(this.xexunPollInterval);
            }
            
            this.xexunPollInterval = setInterval(() => {
                if (!this.isTracking) {
                    clearInterval(this.xexunPollInterval);
                    return;
                }
                
                this.fetchXexunGPSData();
            }, 1000); // Poll every 1 second
            
            console.log('Xexun polling startet (1 sekund intervall)');
        }
        
        fetchXexunGPSData() {
            if (typeof blodsporData === 'undefined') {
                console.error('blodsporData er ikke definert');
                return;
            }
            
            // Get current dog ID from session data
            const dogId = typeof blodsporDogConfig !== 'undefined' ? blodsporDogConfig.dog_id : null;
            if (!dogId) {
                console.warn('Hund-ID ikke funnet');
                return;
            }
            
            $.ajax({
                url: blodsporData.ajax_url,
                type: 'POST',
                data: {
                    action: 'blodspor_get_xexun_gps',
                    nonce: blodsporData.nonce,
                    dog_id: dogId,
                    last_id: this.xexunLastId
                },
                success: (response) => {
                    if (response.success && response.data && response.data.length > 0) {
                        console.log('Mottatt', response.data.length, 'nye Xexun GPS-punkter');
                        
                        response.data.forEach(gpsData => {
                            // Convert from database format to tracker format
                            const point = {
                                latitude: parseFloat(gpsData.latitude),
                                longitude: parseFloat(gpsData.longitude),
                                altitude: parseFloat(gpsData.altitude || 0),
                                accuracy: parseFloat(gpsData.accuracy || 10),
                                speed: parseFloat(gpsData.speed || 0),
                                heading: parseFloat(gpsData.heading || 0),
                                timestamp: gpsData.timestamp,
                                source: 'xexun'
                            };
                            
                            // Add to tracking
                            this.trackingPoints.push(point);
                            this.trackingSegments[this.trackingSegments.length - 1].push(point);
                            
                            // Update display
                            this.updateStatus('🐕 GPS aktiv fra halsbånd', 'success');
                            this.updateStats(point);
                            this.updateMap(point);
                            
                            // Update last received ID
                            if (gpsData.id) {
                                this.xexunLastId = gpsData.id;
                            }
                        });
                    }
                },
                error: (xhr, status, error) => {
                    console.error('Feil ved henting av Xexun GPS-data:', error);
                }
            });
        }
        
        pauseTracking() {
            if (!this.isTracking) {
                return;
            }
            
            console.log('Pauser GPS tracking');
            
            if (this.watchId !== null) {
                navigator.geolocation.clearWatch(this.watchId);
                this.watchId = null;
            }
            
            this.updateStatus('Tracking pauset', 'warning');
            this.releaseWakeLock();
        }
        
        handlePosition(position) {
            console.log('GPS posisjon mottatt:', position);
            const nowTs = Date.now();
            if (this.lastUpdateTs && (nowTs - this.lastUpdateTs) < 2000) {
                // Throttle to 2-second updates
                return;
            }
            this.lastUpdateTs = nowTs;
            
            const point = {
                latitude: position.coords.latitude,
                longitude: position.coords.longitude,
                altitude: position.coords.altitude,
                accuracy: position.coords.accuracy,
                speed: position.coords.speed,
                heading: position.coords.heading,
                timestamp: new Date().toISOString()
            };
            
            const last = this.trackingPoints.length > 0 ? this.trackingPoints[this.trackingPoints.length - 1] : null;
            const BREAK_DISTANCE = 75; // meters
            const BAD_ACCURACY = 50;   // meters
            if (last) {
                const jump = this.haversineDistance(last, point);
                const timeGap = Math.abs(new Date(point.timestamp).getTime() - new Date(last.timestamp || point.timestamp).getTime()) / 1000;
                const shouldBreak = (jump > BREAK_DISTANCE) || (point.accuracy && point.accuracy > BAD_ACCURACY) || (timeGap > 30);
                if (shouldBreak) {
                    // start a new segment
                    this.trackingSegments.push([]);
                }
            }
            this.trackingPoints.push(point);
            this.trackingSegments[this.trackingSegments.length - 1].push(point);
            
            // Update UI
            this.updateStatus('GPS aktiv', 'success');
            this.updateStats(point);
            this.updateMap(point);
            
            // Save point to server every 5 seconds
            if (this.trackingPoints.length % 5 === 0) {
                this.savePointToServer(point);
            }
        }
        
        handleError(error) {
            let errorMsg = 'GPS-feil: ';
            
            switch(error.code) {
                case error.PERMISSION_DENIED:
                    errorMsg += 'Tilgang til posisjon ble nektet. Gi nettleseren tillatelse til å bruke GPS.';
                    break;
                case error.POSITION_UNAVAILABLE:
                    errorMsg += 'Posisjon er ikke tilgjengelig. Sjekk GPS-innstillinger.';
                    break;
                case error.TIMEOUT:
                    errorMsg += 'Tidsavbrudd ved henting av posisjon.';
                    break;
                default:
                    errorMsg += 'Ukjent feil oppstod.';
            }
            
            console.error(errorMsg, error);
            this.showError(errorMsg);
        }
        
        updateStatus(message, type = 'info') {
            const statusEl = $('.gps-status');
            if (statusEl.length) {
                statusEl.text(message).removeClass().addClass('gps-status status-' + type);
            }
        }
        
        updateStats(point) {
            // Update accuracy
            if ($('.gps-accuracy').length) {
                $('.gps-accuracy').text(Math.round(point.accuracy) + ' meter');
            }
            
            // Update speed (m/s to km/h)
            if (point.speed && $('.gps-speed').length) {
                const speedKmh = (point.speed * 3.6).toFixed(1);
                $('.gps-speed').text(speedKmh + ' km/t');
            }
            
            // Update distance
            if (this.trackingPoints.length > 1) {
                const distance = this.calculateTotalDistance();
                if ($('.tracking-distance').length) {
                    $('.tracking-distance').text(Math.round(distance) + ' m');
                }
            }
            
            // Update duration
            if (this.startTime && $('.tracking-duration').length) {
                const duration = Math.floor((new Date() - this.startTime) / 1000);
                const minutes = Math.floor(duration / 60);
                const seconds = duration % 60;
                $('.tracking-duration').text(
                    String(minutes).padStart(2, '0') + ':' + 
                    String(seconds).padStart(2, '0')
                );
            }
        }
        
        updateMap(point) {
            // Initialize map if not exists
            if (!this.map && $('#gps-map').length) {
                try {
                    this.map = L.map('gps-map').setView(
                        [point.latitude, point.longitude], 
                        15
                    );
                    
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '© OpenStreetMap contributors'
                    }).addTo(this.map);
                    
                    console.log('Kart initialisert på posisjon:', point.latitude, point.longitude);
                } catch (e) {
                    console.error('Feil ved kartinitialisering:', e);
                    return;
                }
            }
            
            if (!this.map) {
                console.warn('Kart ikke tilgjengelig');
                return;
            }
            
            // Update marker
            if (this.currentMarker) {
                this.map.removeLayer(this.currentMarker);
            }
            
            this.currentMarker = L.marker([point.latitude, point.longitude])
                .addTo(this.map)
                .bindPopup('Nåværende posisjon<br>Nøyaktighet: ' + Math.round(point.accuracy) + 'm');
            
            // Update polyline
            // Draw segments, avoiding straight-line shortcuts
            this.polylines.forEach(pl => this.map.removeLayer(pl));
            this.polylines = [];
            this.trackingSegments.forEach(seg => {
                if (seg.length > 1) {
                    const coords = seg.map(p => [p.latitude, p.longitude]);
                    const pl = L.polyline(coords, { color: 'blue', weight: 3, opacity: 0.7 }).addTo(this.map);
                    this.polylines.push(pl);
                }
            });
            
            // Center map on current position
            try {
                this.map.setView([point.latitude, point.longitude]);
            } catch (e) {
                console.error('Feil ved kartoppdatering:', e);
            }
        }
        
        calculateTotalDistance() {
            let distance = 0;
            this.trackingSegments.forEach(seg => {
                for (let i = 0; i < seg.length - 1; i++) {
                    const p1 = seg[i];
                    const p2 = seg[i + 1];
                    distance += this.haversineDistance(p1, p2);
                }
            });
            
            return distance;
        }
        
        haversineDistance(point1, point2) {
            const R = 6371000; // Earth radius in meters
            const φ1 = point1.latitude * Math.PI / 180;
            const φ2 = point2.latitude * Math.PI / 180;
            const Δφ = (point2.latitude - point1.latitude) * Math.PI / 180;
            const Δλ = (point2.longitude - point1.longitude) * Math.PI / 180;
            
            const a = Math.sin(Δφ / 2) * Math.sin(Δφ / 2) +
                      Math.cos(φ1) * Math.cos(φ2) *
                      Math.sin(Δλ / 2) * Math.sin(Δλ / 2);
            
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            
            return R * c;
        }
        
        savePointToServer(point) {
            if (!this.sessionId) {
                console.warn('Ingen aktiv sesjon - kan ikke lagre GPS-punkt');
                return;
            }
            
            if (typeof blodsporData === 'undefined') {
                console.error('blodsporData er ikke definert');
                return;
            }
            
            $.ajax({
                url: blodsporData.ajax_url,
                type: 'POST',
                data: {
                    action: 'blodspor_save_gps_point',
                    nonce: blodsporData.nonce,
                    session_id: this.sessionId,
                    gps: JSON.stringify(point)
                },
                error: function(xhr, status, error) {
                    console.error('Kunne ikke lagre GPS-punkt til server:', error);
                }
            });
        }
        
        saveSession() {
            console.log('Lagrer treningsøkt...');
            
            // Here you would typically send all tracking data to the server
            // and create a complete session record
            
            const sessionData = {
                points: this.trackingPoints,
                duration: Math.floor((new Date() - this.startTime) / 60000), // minutes
                distance: this.calculateTotalDistance()
            };
            
            console.log('Økt data:', sessionData);
            
            // Reset
            this.trackingPoints = [];
            this.startTime = null;
        }
        
        showError(message) {
            console.error(message);
            this.updateStatus(message, 'error');
            
            if (typeof window.blodsporShowToast === 'function') {
                window.blodsporShowToast(message, 'error');
            } else {
                alert(message);
            }
        }

        async acquireWakeLock() {
            try {
                if ('wakeLock' in navigator) {
                    this.wakeLock = await navigator.wakeLock.request('screen');
                    console.log('Wake Lock aktivert');
                    
                    this.wakeLock.addEventListener('release', async () => {
                        console.log('Wake Lock frigjort');
                        // Prøv å gjenopprette når skjermen blir aktiv igjen
                        if (this.isTracking && document.visibilityState === 'visible') {
                            try {
                                this.wakeLock = await navigator.wakeLock.request('screen');
                                console.log('Wake Lock gjenopprettet');
                            } catch (e) {
                                console.warn('Kunne ikke gjenopprette Wake Lock', e);
                            }
                        }
                    });
                } else {
                    console.warn('Wake Lock API ikke støttet');
                    this.updateStatus('⚠️ Hold skjermen aktiv - auto-lås er ikke støttet', 'warning');
                }
            } catch (e) {
                console.error('Wake Lock feil:', e);
                this.updateStatus('⚠️ Kunne ikke låse skjerm - hold appen aktiv', 'warning');
            }
        }

        releaseWakeLock() {
            try {
                if (this.wakeLock) {
                    this.wakeLock.release();
                    console.log('Wake Lock frigjort manuelt');
                }
                this.wakeLock = null;
            } catch (e) {
                console.warn('Feil ved frigjøring av Wake Lock', e);
            }
        }
        
        setupVisibilityHandler() {
            this.visibilityChangeHandler = async () => {
                if (document.visibilityState === 'hidden') {
                    console.log('App gikk til bakgrunnen - fortsetter tracking');
                    this.saveTrackingState();
                } else {
                    console.log('App tilbake i forgrunnen');
                    if (this.isTracking && !this.wakeLock) {
                        await this.acquireWakeLock();
                    }
                    this.processBackgroundQueue();
                }
            };
            document.addEventListener('visibilitychange', this.visibilityChangeHandler);
        }
        
        removeVisibilityHandler() {
            if (this.visibilityChangeHandler) {
                document.removeEventListener('visibilitychange', this.visibilityChangeHandler);
                this.visibilityChangeHandler = null;
            }
        }
        
        saveTrackingState() {
            if (!this.isTracking) return;
            
            try {
                const state = {
                    isTracking: this.isTracking,
                    startTime: this.startTime,
                    sessionId: this.sessionId,
                    pointCount: this.trackingPoints.length,
                    lastUpdate: new Date().toISOString()
                };
                localStorage.setItem('blodspor_tracking_state', JSON.stringify(state));
            } catch (e) {
                console.warn('Kunne ikke lagre tracking state:', e);
            }
        }
        
        clearTrackingState() {
            try {
                localStorage.removeItem('blodspor_tracking_state');
            } catch (e) {
                console.warn('Kunne ikke slette tracking state:', e);
            }
        }
        
        processBackgroundQueue() {
            if (this.backgroundPointsQueue.length > 0) {
                console.log('Prosesserer', this.backgroundPointsQueue.length, 'køede GPS-punkter');
                this.backgroundPointsQueue.forEach(point => {
                    this.trackingPoints.push(point);
                });
                this.backgroundPointsQueue = [];
            }
        }
        
        showBackgroundWarning() {
            const warningHtml = `
                <div class="notice notice-warning background-tracking-warning" style="margin: 15px 0; padding: 12px; background: #fff3cd; border-left: 4px solid #ffc107;">
                    <p><strong>⚠️ Viktig for GPS-tracking:</strong></p>
                    <ul style="margin: 5px 0 5px 20px;">
                        <li><strong>Hold appen åpen</strong> og skjermen aktiv under tracking</li>
                        <li>Skru av <strong>automatisk skjermlås</strong> midlertidig</li>
                        <li>Ikke bytt til andre apper under tracking</li>
                        <li>På iPhone: Unngå å sveipe opp kontrollpanelet</li>
                        <li>Lad telefonen eller ha nok batteri (GPS bruker mye strøm)</li>
                    </ul>
                </div>
            `;
            
            if ($('.background-tracking-warning').length === 0) {
                $('.blodspor-tracker h1').after(warningHtml);
            }
        }
    }
    
    // Initialize on document ready
    $(document).ready(function() {
        window.blodsporTracker = new BlodsporGPSTracker();
    });
    
})(jQuery);
