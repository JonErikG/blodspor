/**
 * Xexun TCP-to-HTTP Proxy
 * 
 * Mottar binær TCP-data fra Xexun GPS-trackere og sender til WordPress webhook
 * 
 * Bruk:
 * 1. Last opp til AppBox
 * 2. npm install
 * 3. node xexun-proxy.js
 * 4. I Xexun-portalen: Sett IP til din AppBox IP og port 8899
 */

const net = require('net');
const https = require('https');
const http = require('http');

// Konfigurasjon
const CONFIG = {
    // Port å lytte på (må være en tilgjengelig port på AppBox)
    TCP_PORT: process.env.TCP_PORT || 25366,
    
    // Din WordPress webhook URL
    WEBHOOK_URL: process.env.WEBHOOK_URL || 'https://blodspor.orklavannstand.online/wp-admin/admin-ajax.php?action=blodspor_xexun_webhook',
    
    // Logging
    DEBUG: true
};

// Hjelpefunksjoner for parsing
function parseIMEI(buffer, offset) {
    // BCD-kodet IMEI, 8 bytes, første siffer er 0
    let imei = '';
    for (let i = 0; i < 8; i++) {
        const byte = buffer[offset + i];
        const high = (byte >> 4) & 0x0F;
        const low = byte & 0x0F;
        imei += high.toString() + low.toString();
    }
    // Fjern første 0
    return imei.substring(1);
}

function parseDouble(buffer, offset) {
    // Big-endian double
    const bytes = buffer.slice(offset, offset + 8);
    const reversed = Buffer.from([...bytes].reverse());
    return reversed.readDoubleLE(0);
}

function parseFloat32(buffer, offset) {
    // Big-endian float
    const bytes = buffer.slice(offset, offset + 4);
    const reversed = Buffer.from([...bytes].reverse());
    return reversed.readFloatLE(0);
}

function parseU16(buffer, offset) {
    return buffer.readUInt16BE(offset);
}

function parseU32(buffer, offset) {
    return buffer.readUInt32BE(offset);
}

// CRC-16/CCITT-FALSE
function calculateCRC(data) {
    let crc = 0xFFFF;
    for (let i = 0; i < data.length; i++) {
        crc ^= (data[i] << 8);
        for (let j = 0; j < 8; j++) {
            if (crc & 0x8000) {
                crc = (crc << 1) ^ 0x1021;
            } else {
                crc <<= 1;
            }
            crc &= 0xFFFF;
        }
    }
    return crc;
}

// Generer ACK-respons
function generateACK(imei, sequenceNumber) {
    // Header: FC
    // Length: 00 0C (12 bytes for header + body)
    // Protocol: 03
    // Message type: 20
    // Sequence: samme som mottatt
    // IMEI: 8 bytes BCD
    // Body: 00 (fast)
    // CRC: 2 bytes
    // End: CF
    
    const header = Buffer.alloc(10);
    header[0] = 0x03; // Protocol version
    header[1] = 0x20; // Message type
    header[2] = sequenceNumber;
    
    // Encode IMEI to BCD
    const imeiPadded = '0' + imei;
    for (let i = 0; i < 8; i++) {
        const high = parseInt(imeiPadded[i * 2], 10);
        const low = parseInt(imeiPadded[i * 2 + 1], 10);
        header[3 + i] = (high << 4) | low;
    }
    
    // Body (fixed 00)
    const body = Buffer.from([0x00]);
    
    // Calculate CRC
    const headerAndBody = Buffer.concat([header, body]);
    const crc = calculateCRC(headerAndBody);
    
    // Build full message
    const length = headerAndBody.length;
    const message = Buffer.alloc(length + 5);
    message[0] = 0xFC; // Header flag
    message.writeUInt16BE(length, 1); // Length
    headerAndBody.copy(message, 3);
    message.writeUInt16BE(crc, 3 + length);
    message[message.length - 1] = 0xCF; // End flag
    
    return message;
}

// Parse meldingsinnhold
function parseMessage(buffer) {
    if (buffer.length < 5) {
        return { success: false, message: 'Buffer too short' };
    }
    
    // Sjekk header og end flags
    if (buffer[0] !== 0xFC || buffer[buffer.length - 1] !== 0xCF) {
        return { success: false, message: 'Invalid header/end flags' };
    }
    
    const totalLength = parseU16(buffer, 1);
    const protocolVersion = buffer[3];
    const messageType = buffer[4];
    const sequenceNumber = buffer[5];
    const imei = parseIMEI(buffer, 6);
    
    const result = {
        success: true,
        protocol_version: protocolVersion,
        message_type: messageType,
        sequence_number: sequenceNumber,
        imei: imei,
        gps: null,
        status: null,
        alarm: null
    };
    
    // Parse message bodies
    let offset = 14; // Start of message bodies
    const endOffset = buffer.length - 3; // Before CRC and end flag
    
    while (offset < endOffset) {
        const messageId = buffer[offset];
        const messageLength = buffer[offset + 1];
        const content = buffer.slice(offset + 2, offset + 2 + messageLength);
        
        if (CONFIG.DEBUG) {
            console.log(`  Message ID: 0x${messageId.toString(16)}, Length: ${messageLength}`);
        }
        
        switch (messageId) {
            case 0x64: // GPS
                result.gps = parseGPSMessage(content);
                break;
            case 0x69: // Alarm
                result.alarm = parseAlarmMessage(content);
                break;
            case 0x6A: // Status
                result.status = parseStatusMessage(content);
                break;
            case 0x6B: // Heartbeat
                // Just acknowledge
                break;
        }
        
        offset += 2 + messageLength;
    }
    
    return result;
}

function parseGPSMessage(content) {
    if (content.length < 32) {
        return { valid: false };
    }
    
    const timestamp = parseU32(content, 0);
    const latitude = parseDouble(content, 4);
    const longitude = parseDouble(content, 12);
    const altitude = parseFloat32(content, 20);
    const ephemeris = content[24];
    const satellites = content[25];
    const signalQuality = content[26];
    const speed = parseU16(content, 27);
    const angle = parseU16(content, 29);
    const accuracy = parseU16(content, 31);
    
    // Sjekk om koordinatene er gyldige (ikke 0xFF bytes)
    const valid = latitude !== 0 && longitude !== 0 && 
                  !isNaN(latitude) && !isNaN(longitude) &&
                  Math.abs(latitude) <= 90 && Math.abs(longitude) <= 180;
    
    return {
        valid: valid,
        timestamp: timestamp,
        latitude: latitude,
        longitude: longitude,
        altitude: altitude,
        satellites: satellites,
        signal_quality: signalQuality,
        speed: speed,
        angle: angle,
        accuracy: accuracy / 10 // Decimeter to meters
    };
}

function parseStatusMessage(content) {
    return {
        battery: content[0],
        network_duration: parseU16(content, 1),
        csq: content[3],
        motion_state: content[5] === 1,
        charging: content[6] === 1,
        step_count: content.length > 8 ? parseU16(content, 7) : 0
    };
}

function parseAlarmMessage(content) {
    const alarmNames = {
        1: 'SOS',
        2: 'Low Battery',
        3: 'Wearing',
        4: 'Not Wearing',
        5: 'Motion',
        6: 'Static',
        7: 'Fall',
        8: 'Impact',
        9: 'Beacon Detected',
        10: 'Beacon Not Detected'
    };
    
    const timestamp = parseU32(content, 0);
    const alarmId = content[4];
    
    return {
        timestamp: timestamp,
        alarm_id: alarmId,
        alarm_name: alarmNames[alarmId] || 'Unknown'
    };
}

// Send data til WordPress webhook
function sendToWebhook(data, rawBuffer) {
    return new Promise((resolve, reject) => {
        const url = new URL(CONFIG.WEBHOOK_URL);
        const isHttps = url.protocol === 'https:';
        const client = isHttps ? https : http;
        
        const options = {
            hostname: url.hostname,
            port: url.port || (isHttps ? 443 : 80),
            path: url.pathname + url.search,
            method: 'POST',
            headers: {
                'Content-Type': 'application/octet-stream',
                'Content-Length': rawBuffer.length,
                'X-Xexun-IMEI': data.imei
            }
        };
        
        const req = client.request(options, (res) => {
            let responseData = [];
            res.on('data', chunk => responseData.push(chunk));
            res.on('end', () => {
                const body = Buffer.concat(responseData);
                if (CONFIG.DEBUG) {
                    console.log(`  Webhook response: ${res.statusCode}`);
                }
                resolve({ statusCode: res.statusCode, body: body });
            });
        });
        
        req.on('error', (e) => {
            console.error(`  Webhook error: ${e.message}`);
            reject(e);
        });
        
        req.write(rawBuffer);
        req.end();
    });
}

// TCP Server
const server = net.createServer((socket) => {
    const clientAddress = `${socket.remoteAddress}:${socket.remotePort}`;
    console.log(`[${new Date().toISOString()}] Client connected: ${clientAddress}`);
    
    socket.on('data', async (data) => {
        console.log(`[${new Date().toISOString()}] Received ${data.length} bytes from ${clientAddress}`);
        
        if (CONFIG.DEBUG) {
            console.log(`  Hex: ${data.toString('hex').substring(0, 100)}...`);
        }
        
        try {
            // Parse melding
            const parsed = parseMessage(data);
            
            if (parsed.success) {
                console.log(`  IMEI: ${parsed.imei}`);
                
                if (parsed.gps && parsed.gps.valid) {
                    console.log(`  GPS: ${parsed.gps.latitude}, ${parsed.gps.longitude} (${parsed.gps.satellites} sats)`);
                }
                
                if (parsed.status) {
                    console.log(`  Status: Battery ${parsed.status.battery}%, CSQ ${parsed.status.csq}`);
                }
                
                if (parsed.alarm) {
                    console.log(`  ALARM: ${parsed.alarm.alarm_name}`);
                }
                
                // Send til WordPress webhook
                try {
                    await sendToWebhook(parsed, data);
                } catch (e) {
                    console.error(`  Failed to send to webhook: ${e.message}`);
                }
                
                // Send ACK tilbake
                const ack = generateACK(parsed.imei, parsed.sequence_number);
                socket.write(ack);
                console.log(`  ACK sent`);
                
            } else {
                console.log(`  Parse error: ${parsed.message}`);
            }
            
        } catch (e) {
            console.error(`  Error processing data: ${e.message}`);
        }
    });
    
    socket.on('close', () => {
        console.log(`[${new Date().toISOString()}] Client disconnected: ${clientAddress}`);
    });
    
    socket.on('error', (err) => {
        console.error(`[${new Date().toISOString()}] Socket error from ${clientAddress}: ${err.message}`);
    });
});

server.listen(CONFIG.TCP_PORT, () => {
    console.log('='.repeat(60));
    console.log('Xexun TCP-to-HTTP Proxy');
    console.log('='.repeat(60));
    console.log(`Listening on TCP port: ${CONFIG.TCP_PORT}`);
    console.log(`Webhook URL: ${CONFIG.WEBHOOK_URL}`);
    console.log('='.repeat(60));
    console.log('Waiting for connections...');
});

server.on('error', (err) => {
    console.error(`Server error: ${err.message}`);
});
