/**
 * Xexun Platform Polling Service
 * Henter GPS-data automatisk fra Xexun-portalen hvert 3 sekund
 */

const https = require('https');
const http = require('http');
const { execSync } = require('child_process');

class XexunPlatformPoller {
    constructor(config = {}) {
        this.username = config.username || process.env.XEXUN_USERNAME || '';
        this.password = config.password || process.env.XEXUN_PASSWORD || '';
        this.webhookUrl = config.webhookUrl || process.env.WEBHOOK_URL || 'https://blodspor.orklavannstand.online/wp-admin/admin-ajax.php?action=blodspor_xexun_webhook';
        this.pollInterval = config.pollInterval || parseInt(process.env.POLL_INTERVAL) || 3000;
        this.devices = config.devices || (process.env.XEXUN_DEVICES ? JSON.parse(process.env.XEXUN_DEVICES) : []);
        
        this.baseUrl = 'https://tracker.xexun.com';
        this.token = null;
        this.tokenExpire = 0;
        this.isRunning = false;
        
        console.log('Xexun Platform Poller initialized');
        console.log(`Username: ${this.username ? this.username.substring(0, 3) + '***' : 'MISSING'}`);
        console.log(`Password: ${this.password ? '***' + this.password.substring(this.password.length - 3) : 'MISSING'}`);
        console.log(`Poll interval: ${this.pollInterval}ms`);
        console.log(`Devices to track: ${this.devices.length}`);
        
        if (!this.username || !this.password) {
            console.error('❌ ERROR: Username or password not set!');
            console.error('Environment variables:');
            console.error('  XEXUN_USERNAME:', process.env.XEXUN_USERNAME);
            console.error('  XEXUN_PASSWORD:', process.env.XEXUN_PASSWORD ? '***' : 'undefined');
        }
    }
    
    /**
     * Logg inn på Xexun-portalen (bruk curl som vi vet fungerer)
     */
    async login() {
        return new Promise((resolve, reject) => {
            try {
                // Encode password to Base64
                const passwordBase64 = Buffer.from(this.password).toString('base64');
                
                const payload = JSON.stringify({
                    userName: this.username,
                    password: passwordBase64
                });
                
                console.log('🔐 Login request to Xexun portal...');
                
                // Bruk curl som vi vet fungerer (avoid Node.js HTTPS quirks)
                const cmd = `curl -s -X POST https://tracker.xexun.com/web-manager/auth/login \\
                  -H "Content-Type: application/json" \\
                  -d '${payload.replace(/'/g, "'\\''")}'`;
                
                const result = execSync(cmd, { encoding: 'utf-8' });
                const response = JSON.parse(result);
                
                console.log('Login response status:', response.code);
                
                if (response.code === 200 && response.data?.token) {
                    console.log(`✅ Login successful, token: ${response.data.token.substring(0, 40)}...`);
                    this.token = response.data.token;
                    this.tokenExpire = Date.now() + (24 * 60 * 60 * 1000); // 24 timer
                    resolve(response.data.token);
                } else {
                    console.error('❌ Login failed:', response.message || response);
                    reject(new Error(`Login failed: ${response.message || 'Unknown error'}`));
                }
            } catch (e) {
                console.error('❌ Login error:', e.message);
                reject(e);
            }
        });
    }
    
    /**
     * Hent siste posisjon for en enhet fra portal
     */
    async getDevicePosition(imei, deviceId) {
        // Xexun bruker getPlatCmd endepunkt
        const timestamp = Date.now();
        const endpoint = `/web-manager/term4GTcp/getPlatCmd?imei=${imei}&_t=${timestamp}`;
        
        try {
            const data = await this.makeApiRequest(endpoint);
            
            if (data && data.data) {
                // Parse response
                const response = data.data;
                
                // Xexun returnerer sannsynligvis posisjon i response
                // Tilpass parsing etter faktisk respons-format
                return {
                    imei: imei,
                    latitude: response.lat || response.latitude || 0,
                    longitude: response.lng || response.lon || response.longitude || 0,
                    altitude: response.alt || response.altitude || 0,
                    speed: response.spd || response.speed || 0,
                    heading: response.dir || response.heading || response.course || 0,
                    accuracy: response.acc || response.accuracy || 10,
                    satellites: response.sat || response.satellites || 8,
                    signalQuality: response.csq || response.signal || 31,
                    battery: response.bat || response.battery || 100,
                    charging: response.chr === 1 || false,
                    timestamp: response.ts || response.timestamp || Math.floor(Date.now() / 1000)
                };
            }
            
            return null;
        } catch (e) {
            console.error(`  Error fetching position: ${e.message}`);
            return null;
        }
    }
    
    /**
     * Gjør HTTP-request til Xexun API (bruk curl for konsistens)
     */
    makeApiRequest(path) {
        return new Promise((resolve, reject) => {
            const url = new URL(`https://tracker.xexun.com${path}`);
            const options = {
                method: 'GET',
                headers: {
                    'Authorization': this.token,
                    'Accept': 'application/json'
                },
                timeout: 15000
            };

            const req = https.request(url, options, (res) => {
                let body = '';
                res.on('data', chunk => { body += chunk; });
                res.on('end', () => {
                    try {
                        resolve(JSON.parse(body || '{}'));
                    } catch (err) {
                        reject(err);
                    }
                });
            });

            req.on('error', reject);
            req.on('timeout', () => {
                req.destroy(new Error('Request timed out'));
            });

            req.end();
        });
    }
    
    /**
     * Send GPS-data til WordPress webhook
     */
    async sendToWebhook(gpsData, imei) {
        // Konverter Xexun format til binary format som WordPress webhook forventer
        const binaryData = this.convertToBinary(gpsData);
        
        return new Promise((resolve, reject) => {
            const url = new URL(this.webhookUrl);
            const isHttps = url.protocol === 'https:';
            const client = isHttps ? https : http;
            
            const options = {
                hostname: url.hostname,
                port: url.port || (isHttps ? 443 : 80),
                path: url.pathname + url.search,
                method: 'POST',
                headers: {
                    'Content-Type': 'application/octet-stream',
                    'Content-Length': binaryData.length,
                    'X-Xexun-IMEI': imei,
                    'X-Xexun-Source': 'platform-poller'
                }
            };
            
            const req = client.request(options, (res) => {
                let body = '';
                res.on('data', chunk => body += chunk);
                res.on('end', () => {
                    if (res.statusCode === 200) {
                        resolve({ statusCode: res.statusCode, body });
                    } else {
                        reject(new Error(`HTTP ${res.statusCode}: ${body}`));
                    }
                });
            });
            
            req.on('error', reject);
            req.write(binaryData);
            req.end();
        });
    }
    
    /**
     * Konverter Xexun JSON til binary TCP format
     */
    convertToBinary(gpsData) {
        // Lag minimal Xexun binary message
        // Format: FC [length] 03 20 [seq] [imei-bcd] 64 [gps-data] 6A [status-data] [crc] CF
        
        const message = [];
        
        // Header flag
        message.push(0xFC);
        
        // Placeholder for length
        const lengthPos = message.length;
        message.push(0x00, 0x00);
        
        // Protocol og message type
        message.push(0x03); // Protocol version
        message.push(0x20); // Message type (device data)
        message.push(0x01); // Sequence number
        
        // IMEI (BCD encoded)
        const imei = gpsData.imei || '000000000000000';
        const imeiPadded = '0' + imei;
        for (let i = 0; i < 8; i++) {
            const high = parseInt(imeiPadded[i * 2] || '0', 10);
            const low = parseInt(imeiPadded[i * 2 + 1] || '0', 10);
            message.push((high << 4) | low);
        }
        
        // GPS message (0x64)
        if (gpsData.latitude && gpsData.longitude) {
            const gpsMessage = this.buildGpsMessage(gpsData);
            message.push(...gpsMessage);
        }
        
        // Status message (0x6A) - hvis tilgjengelig
        if (gpsData.battery !== undefined) {
            const statusMessage = this.buildStatusMessage(gpsData);
            message.push(...statusMessage);
        }
        
        // Beregn og sett length
        const bodyLength = message.length - 3; // Ekskludert header og length felt
        message[lengthPos] = (bodyLength >> 8) & 0xFF;
        message[lengthPos + 1] = bodyLength & 0xFF;
        
        // Beregn CRC på alt bortsett fra header og end flag
        const crcData = message.slice(3);
        const crc = this.calculateCRC(crcData);
        
        // Legg til CRC
        message.push((crc >> 8) & 0xFF);
        message.push(crc & 0xFF);
        
        // End flag
        message.push(0xCF);
        
        return Buffer.from(message);
    }
    
    /**
     * Bygg GPS-message
     */
    buildGpsMessage(gpsData) {
        const msg = [0x64]; // Message ID
        let content = [];
        
        // Timestamp (U32)
        const ts = Math.floor(Date.now() / 1000);
        content.push((ts >> 24) & 0xFF, (ts >> 16) & 0xFF, (ts >> 8) & 0xFF, ts & 0xFF);
        
        // Latitude (DOUBLE, 8 bytes big-endian)
        const latBuffer = Buffer.allocUnsafe(8);
        latBuffer.writeDoubleLE(gpsData.latitude, 0);
        for (let i = 7; i >= 0; i--) content.push(latBuffer[i]);
        
        // Longitude (DOUBLE, 8 bytes big-endian)
        const lonBuffer = Buffer.allocUnsafe(8);
        lonBuffer.writeDoubleLE(gpsData.longitude, 0);
        for (let i = 7; i >= 0; i--) content.push(lonBuffer[i]);
        
        // Altitude (FLOAT, 4 bytes)
        const altBuffer = Buffer.allocUnsafe(4);
        altBuffer.writeFloatLE(gpsData.altitude || 0, 0);
        for (let i = 3; i >= 0; i--) content.push(altBuffer[i]);
        
        // Ephemeris, satellites, signal
        content.push(1); // Ephemeris
        content.push(gpsData.satellites || 8); // Number of satellites
        content.push(31); // Signal quality (0-31)
        
        // Speed (U16)
        const speed = gpsData.speed || 0;
        content.push((speed >> 8) & 0xFF, speed & 0xFF);
        
        // Angle (U16)
        const angle = gpsData.heading || 0;
        content.push((angle >> 8) & 0xFF, angle & 0xFF);
        
        // Accuracy (U16)
        const accuracy = (gpsData.accuracy || 10) * 10; // meters to decimeters
        content.push((accuracy >> 8) & 0xFF, accuracy & 0xFF);
        
        // Duration
        content.push(0);
        
        // Length of GPS message
        msg.push(content.length);
        msg.push(...content);
        
        return msg;
    }
    
    /**
     * Bygg Status-message
     */
    buildStatusMessage(gpsData) {
        const msg = [0x6A]; // Message ID (Status)
        const content = [
            gpsData.battery || 100,         // Battery %
            0x00, 0x00,                      // Network duration
            gpsData.signalQuality || 31,    // CSQ
            0x00,                            // Track number
            0x00,                            // Motion state
            gpsData.charging ? 1 : 0,       // Charging
            0x00, 0x00                       // Step count
        ];
        
        msg.push(content.length);
        msg.push(...content);
        
        return msg;
    }
    
    /**
     * Beregn CRC-16/CCITT-FALSE
     */
    calculateCRC(data) {
        let crc = 0xFFFF;
        for (let i = 0; i < data.length; i++) {
            crc ^= (data[i] << 8);
            for (let j = 0; j < 8; j++) {
                if (crc & 0x8000) {
                    crc = ((crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    crc = (crc << 1) & 0xFFFF;
                }
            }
        }
        return crc;
    }
    
    /**
     * Start polling
     */
    async start() {
        if (this.isRunning) {
            console.log('Poller already running');
            return;
        }
        
        // Logg inn først
        try {
            await this.login();
        } catch (e) {
            console.error('Failed to login:', e.message);
            process.exit(1);
        }
        
        this.isRunning = true;
        console.log('✅ Poller started, polling every ' + this.pollInterval + 'ms');
        
        // Starta polling-løkken
        this.pollLoop();
    }
    
    /**
     * Polling-løkke
     */
    async pollLoop() {
        while (this.isRunning) {
            // Sjekk om token er utgått
            if (Date.now() > this.tokenExpire) {
                try {
                    await this.login();
                } catch (e) {
                    console.error('Token refresh failed:', e.message);
                }
            }
            
            // Poll alle enheter
            for (const device of this.devices) {
                try {
                    console.log(`\n[${new Date().toISOString()}] Polling device: ${device.imei}`);
                    
                    const position = await this.getDevicePosition(device.imei, device.deviceId);
                    
                    if (position) {
                        console.log(`  GPS: ${position.latitude}, ${position.longitude}`);
                        
                        // Send til webhook
                        try {
                            await this.sendToWebhook(position, device.imei);
                            console.log(`  ✅ Sent to webhook`);
                        } catch (e) {
                            console.error(`  ❌ Webhook error: ${e.message}`);
                        }
                    } else {
                        console.log(`  ⚠️ No position data received`);
                    }
                } catch (e) {
                    console.error(`  ❌ Poll error: ${e.message}`);
                }
            }
            
            // Vent før neste poll
            await new Promise(resolve => setTimeout(resolve, this.pollInterval));
        }
    }
    
    /**
     * Stopp polling
     */
    stop() {
        this.isRunning = false;
        console.log('Poller stopped');
    }
}

// Hvis kjørt direkte
if (require.main === module) {
    // Les fra miljøvariabler
    const poller = new XexunPlatformPoller({
        username: process.env.XEXUN_USERNAME || '',
        password: process.env.XEXUN_PASSWORD || '',
        pollInterval: process.env.POLL_INTERVAL ? parseInt(process.env.POLL_INTERVAL) : 3000,
        devices: process.env.XEXUN_DEVICES ? JSON.parse(process.env.XEXUN_DEVICES) : [
            // Eksempel:
            // { imei: '863957075583382', deviceId: '12345' }
        ]
    });
    
    poller.start().catch(e => {
        console.error('Fatal error:', e);
        process.exit(1);
    });
    
    // Håndter Ctrl+C
    process.on('SIGINT', () => {
        console.log('\nShutting down...');
        poller.stop();
        process.exit(0);
    });
}

module.exports = XexunPlatformPoller;
