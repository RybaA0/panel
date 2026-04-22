const WebSocket = require('ws');
const axios = require('axios');
require('dotenv').config();

// ============================================================================
// KONFIGURACJA
// ============================================================================

const CONFIG = {
    // WebSocket Server
    WS_PORT: process.env.WS_PORT || 3001,
    WS_HOST: process.env.WS_HOST || '0.0.0.0',
    
    // Wings API
    WINGS_URL: process.env.WINGS_URL || 'http://localhost:8080',
    WINGS_TOKEN: process.env.WINGS_TOKEN || '',
    
    // Panel Webhook
    PANEL_WEBHOOK_URL: process.env.PANEL_WEBHOOK_URL || 'http://localhost/api/webhooks/wings/server-error',
    PANEL_WEBHOOK_TOKEN: process.env.PANEL_WEBHOOK_TOKEN || '',
    
    // Monitoring
    POLL_INTERVAL: parseInt(process.env.POLL_INTERVAL) || 3000, // 3 sekundy
    LOG_LINES: parseInt(process.env.LOG_LINES) || 50, // ile linii logów pobierać
};

// ============================================================================
// ERROR PATTERNS - Wzorce błędów do wykrywania
// ============================================================================

const ERROR_PATTERNS = [
    {
        type: 'eula_not_accepted',
        level: 'error',
        patterns: [
            /you need to agree to the eula/i,
            /eula\.txt/i,
            /go to eula/i
        ],
        message: 'EULA must be accepted to start the server'
    },
    {
        type: 'java_version_mismatch',
        level: 'error',
        patterns: [
            /unsupported.*java/i,
            /java version/i,
            /unsupported class version/i,
            /required java \d+/i,
            /requires running.*java \d+/i,
            /requires java \d+/i,
            /minecraft.*requires.*java/i,
            /download java \d+/i
        ],
        message: 'Incorrect Java version detected'
    },
    {
        type: 'port_in_use',
        level: 'error',
        patterns: [
            /address already in use/i,
            /failed to bind to port/i,
            /port.*already.*use/i,
            /bind.*failed/i
        ],
        message: 'Port is already in use'
    },
    {
        type: 'missing_files',
        level: 'error',
        patterns: [
            /no such file or directory/i,
            /file not found/i,
            /cannot find/i,
            /missing.*file/i
        ],
        message: 'Required files are missing'
    },
    {
        type: 'out_of_memory',
        level: 'warning',
        patterns: [
            /out of memory/i,
            /java\.lang\.outofmemoryerror/i,
            /killed/i,
            /oom/i
        ],
        message: 'Server ran out of memory'
    },
    {
        type: 'permission_error',
        level: 'error',
        patterns: [
            /permission denied/i,
            /access denied/i,
            /cannot access/i
        ],
        message: 'Permission denied'
    },
    {
        type: 'crash',
        level: 'error',
        patterns: [
            /exception/i,
            /fatal error/i,
            /crashed/i,
            /segmentation fault/i
        ],
        message: 'Server crashed unexpectedly'
    },
    {
        type: 'disk_full',
        level: 'error',
        patterns: [
            /no space left on device/i,
            /disk.*full/i,
            /quota exceeded/i
        ],
        message: 'Disk space full'
    }
];

// ============================================================================
// WEBSOCKET SERVER
// ============================================================================

const wss = new WebSocket.Server({ 
    host: CONFIG.WS_HOST,
    port: CONFIG.WS_PORT 
});

// Tracking połączonych klientów: { serverId: { ws, lastLogLine, interval } }
const clients = new Map();

console.log(`🚀 Wings Monitor WebSocket Server`);
console.log(`   Listening on: ws://${CONFIG.WS_HOST}:${CONFIG.WS_PORT}`);
console.log(`   Wings URL: ${CONFIG.WINGS_URL}`);
console.log(`   Panel Webhook: ${CONFIG.PANEL_WEBHOOK_URL}`);
console.log(`   Poll Interval: ${CONFIG.POLL_INTERVAL}ms`);
console.log('');

// ============================================================================
// FUNKCJE POMOCNICZE
// ============================================================================

/**
 * Pobierz logi z Wings API
 */
async function fetchServerLogs(serverId) {
    try {
        const response = await axios.get(
            `${CONFIG.WINGS_URL}/api/servers/${serverId}/logs`,
            {
                headers: {
                    'Authorization': `Bearer ${CONFIG.WINGS_TOKEN}`,
                    'Accept': 'application/json'
                },
                params: {
                    size: CONFIG.LOG_LINES
                },
                timeout: 5000
            }
        );

        return response.data.data || [];
    } catch (error) {
        console.error(`❌ Error fetching logs for ${serverId}:`, error.message);
        return null;
    }
}

/**
 * Analizuj logi i wykryj błędy
 */
function analyzeLogsForErrors(logs) {
    const detectedErrors = [];
    const logsText = Array.isArray(logs) ? logs.join('\n') : logs;

    for (const errorDef of ERROR_PATTERNS) {
        for (const pattern of errorDef.patterns) {
            if (pattern.test(logsText)) {
                detectedErrors.push({
                    type: errorDef.type,
                    level: errorDef.level,
                    message: errorDef.message,
                    matched_pattern: pattern.source
                });
                break; // Jeden błąd danego typu wystarczy
            }
        }
    }

    return detectedErrors;
}

/**
 * Wyślij błąd do Panel webhook
 */
async function sendErrorToPanel(serverId, error, logContext) {
    try {
        await axios.post(
            CONFIG.PANEL_WEBHOOK_URL,
            {
                server_id: serverId,
                level: error.level,
                type: error.type,
                message: error.message,
                details: {
                    matched_pattern: error.matched_pattern,
                    log_context: logContext,
                    timestamp: new Date().toISOString()
                }
            },
            {
                headers: {
                    'Authorization': `Bearer ${CONFIG.PANEL_WEBHOOK_TOKEN}`,
                    'Content-Type': 'application/json'
                },
                timeout: 5000
            }
        );

        console.log(`✅ Sent ${error.type} error to panel for server ${serverId}`);
        return true;
    } catch (err) {
        console.error(`❌ Failed to send error to panel:`, err.message);
        return false;
    }
}

/**
 * Rozpocznij monitorowanie serwera
 */
function startMonitoring(serverId, ws) {
    console.log(`🔍 Started monitoring server: ${serverId}`);

    // Tracking ostatniej linii logu (aby nie duplikować alertów)
    const monitorState = {
        ws: ws,
        lastLogLine: '',
        detectedErrors: new Set(), // Set typów błędów już wykrytych
        interval: null
    };

    // Polling loop
    monitorState.interval = setInterval(async () => {
        if (ws.readyState !== WebSocket.OPEN) {
            stopMonitoring(serverId);
            return;
        }

        const logs = await fetchServerLogs(serverId);
        
        if (logs === null) {
            ws.send(JSON.stringify({
                type: 'error',
                message: 'Failed to fetch logs from Wings'
            }));
            return;
        }

        // Wyślij logi do klienta
        ws.send(JSON.stringify({
            type: 'logs',
            server_id: serverId,
            logs: logs,
            timestamp: new Date().toISOString()
        }));

        // Sprawdź czy są nowe logi (porównaj ostatnią linię)
        if (logs.length > 0) {
            const currentLastLine = logs[logs.length - 1];
            
            if (currentLastLine !== monitorState.lastLogLine) {
                monitorState.lastLogLine = currentLastLine;

                // Analizuj błędy
                const errors = analyzeLogsForErrors(logs);

                for (const error of errors) {
                    // Sprawdź czy ten typ błędu już był wykryty (anti-spam)
                    const errorKey = `${error.type}_${error.level}`;
                    
                    if (!monitorState.detectedErrors.has(errorKey)) {
                        monitorState.detectedErrors.add(errorKey);

                        // Wyślij alert do klienta WebSocket
                        ws.send(JSON.stringify({
                            type: 'alert',
                            server_id: serverId,
                            error: error,
                            timestamp: new Date().toISOString()
                        }));

                        // Wyślij do panel webhook
                        await sendErrorToPanel(serverId, error, logs.slice(-10).join('\n'));

                        console.log(`⚠️  Detected ${error.type} for server ${serverId}`);
                    }
                }
            }
        }
    }, CONFIG.POLL_INTERVAL);

    clients.set(serverId, monitorState);
}

/**
 * Zatrzymaj monitorowanie serwera
 */
function stopMonitoring(serverId) {
    const client = clients.get(serverId);
    if (client) {
        if (client.interval) {
            clearInterval(client.interval);
        }
        clients.delete(serverId);
        console.log(`🛑 Stopped monitoring server: ${serverId}`);
    }
}

// ============================================================================
// WEBSOCKET HANDLERS
// ============================================================================

wss.on('connection', (ws, req) => {
    console.log(`🔌 New WebSocket connection from ${req.socket.remoteAddress}`);

    ws.on('message', (data) => {
        try {
            const message = JSON.parse(data.toString());

            switch (message.action) {
                case 'start_monitoring':
                    const serverId = message.server_id;
                    if (!serverId) {
                        ws.send(JSON.stringify({
                            type: 'error',
                            message: 'server_id is required'
                        }));
                        return;
                    }

                    // Zatrzymaj poprzednie monitorowanie jeśli istniało
                    stopMonitoring(serverId);

                    // Rozpocznij nowe
                    startMonitoring(serverId, ws);

                    ws.send(JSON.stringify({
                        type: 'success',
                        message: `Started monitoring server ${serverId}`
                    }));
                    break;

                case 'stop_monitoring':
                    const stopServerId = message.server_id;
                    stopMonitoring(stopServerId);

                    ws.send(JSON.stringify({
                        type: 'success',
                        message: `Stopped monitoring server ${stopServerId}`
                    }));
                    break;

                case 'ping':
                    ws.send(JSON.stringify({ type: 'pong' }));
                    break;

                default:
                    ws.send(JSON.stringify({
                        type: 'error',
                        message: `Unknown action: ${message.action}`
                    }));
            }
        } catch (error) {
            console.error('❌ Error processing message:', error);
            ws.send(JSON.stringify({
                type: 'error',
                message: 'Invalid message format'
            }));
        }
    });

    ws.on('close', () => {
        console.log('🔌 Client disconnected');
        
        // Zatrzymaj wszystkie monitoringi tego klienta
        for (const [serverId, client] of clients.entries()) {
            if (client.ws === ws) {
                stopMonitoring(serverId);
            }
        }
    });

    ws.on('error', (error) => {
        console.error('❌ WebSocket error:', error);
    });
});

// ============================================================================
// GRACEFUL SHUTDOWN
// ============================================================================

process.on('SIGINT', () => {
    console.log('\n🛑 Shutting down gracefully...');
    
    // Zatrzymaj wszystkie monitoringi
    for (const serverId of clients.keys()) {
        stopMonitoring(serverId);
    }
    
    wss.close(() => {
        console.log('✅ Server closed');
        process.exit(0);
    });
});

console.log('✅ Server ready!\n');