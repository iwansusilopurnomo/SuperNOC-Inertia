import express from 'express';
import makeWASocket, {
    Browsers,
    DisconnectReason,
    fetchLatestBaileysVersion,
    useMultiFileAuthState,
} from '@whiskeysockets/baileys';
import QRCode from 'qrcode';
import pino from 'pino';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const PORT = Number(process.env.WA_GATEWAY_PORT || 3005);
const HOST = process.env.WA_GATEWAY_HOST || '127.0.0.1';
const SECRET = process.env.WA_GATEWAY_SECRET || '';
const LARAVEL_WEBHOOK_URL = process.env.LARAVEL_WEBHOOK_URL || 'http://127.0.0.1:8000/api/webhook/wa-gateway';
const SESSIONS_DIR = path.join(__dirname, 'sessions');

fs.mkdirSync(SESSIONS_DIR, { recursive: true });

const logger = pino({ level: process.env.WA_LOG_LEVEL || 'silent' });
const app = express();
app.use(express.json({ limit: '5mb' }));

// Optional shared secret check
app.use((req, res, next) => {
    if (!SECRET || req.path === '/health') return next();
    const header = req.headers['x-gateway-secret'] || '';
    if (header !== SECRET) {
        return res.status(401).json({ ok: false, message: 'Unauthorized gateway secret.' });
    }
    next();
});

/**
 * In-memory session registry:
 * sessionId -> {
 *   sock, status: 'disconnected'|'connecting'|'qr'|'connected',
 *   qr: string|null, qrUpdatedAt: number|null,
 *   phone: string|null, jid: string|null, pushName: string|null,
 *   lastError: string|null, reconnectTimer: NodeJS.Timeout|null,
 *   manualStop: boolean
 * }
 */
const sessions = new Map();
const sentByApiMessageIds = new Set();
const groupNameCache = new Map();

function rememberApiMessageId(id) {
    if (!id) return;
    sentByApiMessageIds.add(id);
    if (sentByApiMessageIds.size > 2000) {
        const first = sentByApiMessageIds.values().next().value;
        if (first) sentByApiMessageIds.delete(first);
    }
}

async function resolveChatName(sock, remoteJid) {
    if (!remoteJid || !remoteJid.endsWith('@g.us')) return null;
    if (groupNameCache.has(remoteJid)) return groupNameCache.get(remoteJid);
    try {
        const meta = await sock.groupMetadata(remoteJid);
        const subject = meta?.subject || null;
        if (subject) {
            groupNameCache.set(remoteJid, subject);
        }
        return subject;
    } catch {
        return null;
    }
}

function sanitizeSessionId(raw) {
    return String(raw || '')
        .toLowerCase()
        .replace(/[^a-z0-9_-]/g, '')
        .slice(0, 64);
}

function getSessionDir(sessionId) {
    return path.join(SESSIONS_DIR, sessionId);
}

function getSessionSnapshot(sessionId) {
    const s = sessions.get(sessionId);
    if (!s) {
        return {
            session_id: sessionId,
            status: 'disconnected',
            qr: null,
            qr_updated_at: null,
            phone: null,
            jid: null,
            push_name: null,
            last_error: null,
        };
    }
    return {
        session_id: sessionId,
        status: s.status,
        qr: s.qr,
        qr_updated_at: s.qrUpdatedAt,
        phone: s.phone,
        jid: s.jid,
        push_name: s.pushName,
        last_error: s.lastError,
    };
}

function normalizeJid(rawTarget) {
    const target = String(rawTarget || '').trim();
    if (!target) return null;
    if (target.includes('@')) return target;
    let digits = target.replace(/[^0-9+]/g, '');
    if (digits.startsWith('+')) digits = digits.slice(1);
    if (digits.startsWith('0')) digits = '62' + digits.slice(1);
    if (!digits) return null;
    return `${digits}@s.whatsapp.net`;
}

function extractPhoneFromJid(jid) {
    if (!jid) return null;
    const base = String(jid).split('@')[0] || '';
    return base.split(':')[0] || null;
}

async function notifyLaravelWebhook(payload) {
    if (!LARAVEL_WEBHOOK_URL) return;
    try {
        await fetch(LARAVEL_WEBHOOK_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                ...(SECRET ? { 'X-Gateway-Secret': SECRET } : {}),
            },
            body: JSON.stringify(payload),
        });
    } catch {
        // Ignore webhook failures if Laravel server is restarting
    }
}

async function startSession(sessionId, options = {}) {
    const cleanId = sanitizeSessionId(sessionId);
    if (!cleanId) throw new Error('Invalid session ID.');

    const existing = sessions.get(cleanId);
    if (existing?.reconnectTimer) {
        clearTimeout(existing.reconnectTimer);
        existing.reconnectTimer = null;
    }

    if (existing?.sock && existing.status === 'connected' && !options.forceRestart) {
        return existing;
    }

    if (existing?.sock) {
        existing.manualStop = true;
        try {
            existing.sock.end(undefined);
        } catch {
            // ignore
        }
    }

    const sessionDir = getSessionDir(cleanId);
    fs.mkdirSync(sessionDir, { recursive: true });

    const { state, saveCreds } = await useMultiFileAuthState(sessionDir);
    let version;
    try {
        const latest = await fetchLatestBaileysVersion();
        version = latest.version;
    } catch {
        version = undefined;
    }

    const entry = {
        sock: null,
        status: 'connecting',
        qr: null,
        qrUpdatedAt: null,
        phone: state.creds?.me?.id ? extractPhoneFromJid(state.creds.me.id) : null,
        jid: state.creds?.me?.id || null,
        pushName: state.creds?.me?.name || null,
        lastError: null,
        reconnectTimer: null,
        manualStop: false,
    };
    sessions.set(cleanId, entry);

    const sock = makeWASocket({
        ...(version ? { version } : {}),
        auth: state,
        logger,
        printQRInTerminal: false,
        browser: Browsers.ubuntu('SuperNOC Gateway'),
        syncFullHistory: false,
        markOnlineOnConnect: false,
        generateHighQualityLinkPreview: false,
    });

    entry.sock = sock;

    sock.ev.on('creds.update', saveCreds);

    sock.ev.on('connection.update', async (update) => {
        const { connection, lastDisconnect, qr } = update;

        if (qr) {
            try {
                entry.qr = await QRCode.toDataURL(qr, {
                    width: 280,
                    margin: 2,
                    color: { dark: '#111827', light: '#ffffff' },
                });
                entry.qrUpdatedAt = Date.now();
                entry.status = 'qr';
                entry.lastError = null;
            } catch (err) {
                entry.lastError = String(err?.message || err);
            }
        }

        if (connection === 'open') {
            entry.status = 'connected';
            entry.qr = null;
            entry.qrUpdatedAt = null;
            entry.lastError = null;
            entry.jid = sock.user?.id || entry.jid;
            entry.phone = extractPhoneFromJid(entry.jid);
            entry.pushName = sock.user?.name || entry.pushName;
            console.log(`[WA-GW] Connected: ${cleanId} (${entry.phone || entry.jid})`);

            await notifyLaravelWebhook({
                event: 'device.status',
                session_id: cleanId,
                status: 'connected',
                phone: entry.phone,
                jid: entry.jid,
                push_name: entry.pushName,
            });
        }

        if (connection === 'close') {
            const statusCode = lastDisconnect?.error?.output?.statusCode;
            const loggedOut = statusCode === DisconnectReason.loggedOut;
            entry.qr = null;
            entry.lastError = lastDisconnect?.error?.message || null;

            if (entry.manualStop) {
                entry.status = 'disconnected';
                return;
            }

            if (loggedOut) {
                entry.status = 'disconnected';
                entry.phone = null;
                entry.jid = null;
                try {
                    fs.rmSync(sessionDir, { recursive: true, force: true });
                } catch {
                    // ignore
                }
                console.log(`[WA-GW] Logged out: ${cleanId}`);
                await notifyLaravelWebhook({
                    event: 'device.status',
                    session_id: cleanId,
                    status: 'disconnected',
                    phone: null,
                    jid: null,
                });
            } else {
                entry.status = 'connecting';
                console.log(`[WA-GW] Reconnecting ${cleanId} in 3s (code=${statusCode})...`);
                entry.reconnectTimer = setTimeout(() => {
                    startSession(cleanId, { forceRestart: true }).catch(() => {});
                }, 3000);
            }
        }
    });

    sock.ev.on('messages.upsert', async ({ messages, type }) => {
        if (type !== 'notify') return;
        for (const msg of messages) {
            if (!msg.message) continue;
            const remoteJid = msg.key.remoteJid || '';
            if (!remoteJid || remoteJid === 'status@broadcast') continue;

            const body =
                msg.message.conversation ||
                msg.message.extendedTextMessage?.text ||
                msg.message.imageMessage?.caption ||
                msg.message.videoMessage?.caption ||
                msg.message.documentMessage?.caption ||
                '';

            if (!body.trim()) continue;

            const msgId = msg.key.id || null;
            const isGroup = remoteJid.endsWith('@g.us');
            const chatName = isGroup ? await resolveChatName(sock, remoteJid) : null;
            const timestamp = msg.messageTimestamp ? Number(msg.messageTimestamp) : Math.floor(Date.now() / 1000);

            if (msg.key.fromMe) {
                // Skip echo of messages already sent via POST /send API
                if (msgId && sentByApiMessageIds.has(msgId)) {
                    sentByApiMessageIds.delete(msgId);
                    continue;
                }

                await notifyLaravelWebhook({
                    event: 'message.outgoing',
                    session_id: cleanId,
                    message_id: msgId,
                    to: isGroup ? remoteJid : (extractPhoneFromJid(remoteJid) || remoteJid),
                    chat_jid: remoteJid,
                    chat_name: chatName,
                    is_group: isGroup,
                    device_phone: entry.phone,
                    body: body.trim(),
                    timestamp,
                });
                continue;
            }

            const senderJid = msg.key.participant || remoteJid;
            await notifyLaravelWebhook({
                event: 'message.incoming',
                session_id: cleanId,
                message_id: msgId,
                from: extractPhoneFromJid(senderJid) || senderJid,
                from_jid: senderJid,
                chat_jid: remoteJid,
                chat_name: chatName,
                is_group: isGroup,
                push_name: msg.pushName || null,
                body: body.trim(),
                timestamp,
            });
        }
    });

    return entry;
}

// =========================================================================
// HTTP API Routes
// =========================================================================

app.get('/health', (_req, res) => {
    const list = Array.from(sessions.keys()).map((id) => getSessionSnapshot(id));
    res.json({
        ok: true,
        engine: 'SuperNOC Built-in WhatsApp Gateway (Baileys)',
        uptime_seconds: Math.floor(process.uptime()),
        total_sessions: list.length,
        connected_sessions: list.filter((s) => s.status === 'connected').length,
    });
});

app.get('/sessions', (_req, res) => {
    const list = Array.from(sessions.keys()).map((id) => getSessionSnapshot(id));
    res.json({ ok: true, sessions: list });
});

app.get('/sessions/:sessionId', (req, res) => {
    const cleanId = sanitizeSessionId(req.params.sessionId);
    res.json({ ok: true, session: getSessionSnapshot(cleanId) });
});

app.post('/sessions/:sessionId/connect', async (req, res) => {
    const cleanId = sanitizeSessionId(req.params.sessionId);
    if (!cleanId) return res.status(422).json({ ok: false, message: 'Session ID tidak valid.' });

    try {
        await startSession(cleanId, { forceRestart: Boolean(req.body?.force) });
        // Give Baileys up to 3.5s to emit QR or open immediately
        const startedAt = Date.now();
        while (Date.now() - startedAt < 3500) {
            const snap = getSessionSnapshot(cleanId);
            if (snap.status === 'qr' || snap.status === 'connected') {
                return res.json({ ok: true, session: snap });
            }
            await new Promise((r) => setTimeout(r, 250));
        }
        return res.json({ ok: true, session: getSessionSnapshot(cleanId) });
    } catch (err) {
        return res.status(500).json({ ok: false, message: String(err?.message || err) });
    }
});

app.post('/sessions/:sessionId/pair-code', async (req, res) => {
    const cleanId = sanitizeSessionId(req.params.sessionId);
    const rawPhone = String(req.body?.phone || '').replace(/[^0-9]/g, '');
    if (!cleanId || rawPhone.length < 8) {
        return res.status(422).json({ ok: false, message: 'Nomor telepon tidak valid (contoh: 6281234567890).' });
    }
    const phone = rawPhone.startsWith('0') ? '62' + rawPhone.slice(1) : rawPhone;

    try {
        const entry = await startSession(cleanId, { forceRestart: true });
        if (entry.status === 'connected') {
            return res.json({ ok: true, already_connected: true, session: getSessionSnapshot(cleanId) });
        }
        // Wait briefly for socket initialization before requesting pairing code
        await new Promise((r) => setTimeout(r, 1800));
        const code = await entry.sock.requestPairingCode(phone);
        const formatted = code?.length === 8 ? `${code.slice(0, 4)}-${code.slice(4)}` : code;
        return res.json({ ok: true, pair_code: formatted, session: getSessionSnapshot(cleanId) });
    } catch (err) {
        return res.status(500).json({ ok: false, message: String(err?.message || err) });
    }
});

app.post('/sessions/:sessionId/logout', async (req, res) => {
    const cleanId = sanitizeSessionId(req.params.sessionId);
    const entry = sessions.get(cleanId);
    const sessionDir = getSessionDir(cleanId);

    if (entry) {
        entry.manualStop = true;
        if (entry.reconnectTimer) {
            clearTimeout(entry.reconnectTimer);
            entry.reconnectTimer = null;
        }
        try {
            if (entry.sock && entry.status === 'connected') {
                await entry.sock.logout();
            } else if (entry.sock) {
                entry.sock.end(undefined);
            }
        } catch {
            // ignore
        }
        entry.status = 'disconnected';
        entry.qr = null;
        entry.phone = null;
        entry.jid = null;
    }

    try {
        fs.rmSync(sessionDir, { recursive: true, force: true });
    } catch {
        // ignore
    }

    return res.json({ ok: true, message: 'Device berhasil logout dan sesi dihapus.' });
});

app.delete('/sessions/:sessionId', async (req, res) => {
    const cleanId = sanitizeSessionId(req.params.sessionId);
    const entry = sessions.get(cleanId);
    const sessionDir = getSessionDir(cleanId);

    if (entry) {
        entry.manualStop = true;
        if (entry.reconnectTimer) clearTimeout(entry.reconnectTimer);
        try {
            if (entry.sock && entry.status === 'connected') {
                await entry.sock.logout();
            } else if (entry.sock) {
                entry.sock.end(undefined);
            }
        } catch {
            // ignore
        }
        sessions.delete(cleanId);
    }

    try {
        fs.rmSync(sessionDir, { recursive: true, force: true });
    } catch {
        // ignore
    }

    return res.json({ ok: true, message: 'Sesi device dihapus.' });
});

app.post('/send', async (req, res) => {
    const requestedSession = sanitizeSessionId(req.body?.session_id || '');
    const toRaw = String(req.body?.to || '').trim();
    const message = String(req.body?.message || '').trim();

    if (!toRaw || !message) {
        return res.status(422).json({ ok: false, message: 'Nomor tujuan dan isi pesan wajib diisi.' });
    }

    // Pick requested session or fallback to first connected session
    let activeId = requestedSession;
    let entry = activeId ? sessions.get(activeId) : null;
    if (!entry || entry.status !== 'connected') {
        for (const [id, s] of sessions.entries()) {
            if (s.status === 'connected') {
                activeId = id;
                entry = s;
                break;
            }
        }
    }

    if (!entry || entry.status !== 'connected' || !entry.sock) {
        return res.status(503).json({
            ok: false,
            message: 'Tidak ada device WhatsApp yang terhubung di WA Gateway. Silakan scan QR terlebih dahulu.',
        });
    }

    const targets = toRaw
        .split(',')
        .map((t) => normalizeJid(t))
        .filter(Boolean);

    if (targets.length === 0) {
        return res.status(422).json({ ok: false, message: 'Format nomor tujuan tidak valid.' });
    }

    const results = [];
    let allOk = true;

    for (const jid of targets) {
        try {
            const sent = await entry.sock.sendMessage(jid, { text: message });
            const sentId = sent?.key?.id || null;
            rememberApiMessageId(sentId);
            results.push({ to: jid, ok: true, message_id: sentId });
        } catch (err) {
            allOk = false;
            results.push({ to: jid, ok: false, error: String(err?.message || err) });
        }
    }

    return res.status(allOk ? 200 : 207).json({
        ok: allOk,
        session_id: activeId,
        device_phone: entry.phone,
        results,
    });
});

// Auto-restore existing sessions from disk on startup
async function restoreExistingSessions() {
    try {
        const dirs = fs.readdirSync(SESSIONS_DIR, { withFileTypes: true }).filter((d) => d.isDirectory());
        for (const dir of dirs) {
            const credsFile = path.join(SESSIONS_DIR, dir.name, 'creds.json');
            if (fs.existsSync(credsFile)) {
                console.log(`[WA-GW] Restoring session: ${dir.name}`);
                startSession(dir.name).catch((err) => {
                    console.error(`[WA-GW] Failed restoring ${dir.name}:`, err?.message || err);
                });
            }
        }
    } catch {
        // ignore
    }
}

app.listen(PORT, HOST, () => {
    console.log(`[WA-GW] SuperNOC Built-in WhatsApp Gateway listening on http://${HOST}:${PORT}`);
    restoreExistingSessions();
});
