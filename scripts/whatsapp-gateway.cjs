const express = require('express');
const fs = require('fs');
const path = require('path');
const qrcode = require('qrcode-terminal');
const QRCode = require('qrcode');
const { Client, LocalAuth } = require('whatsapp-web.js');

function loadLocalEnv() {
    const envPath = path.resolve(__dirname, '..', '.env');

    if (!fs.existsSync(envPath)) {
        return;
    }

    const lines = fs.readFileSync(envPath, 'utf8').split(/\r?\n/);

    for (const line of lines) {
        const trimmed = line.trim();

        if (!trimmed || trimmed.startsWith('#') || !trimmed.includes('=')) {
            continue;
        }

        const separatorIndex = trimmed.indexOf('=');
        const key = trimmed.slice(0, separatorIndex).trim();
        let value = trimmed.slice(separatorIndex + 1).trim();

        if ((value.startsWith('"') && value.endsWith('"')) || (value.startsWith("'") && value.endsWith("'"))) {
            value = value.slice(1, -1);
        }

        if (key && process.env[key] === undefined) {
            process.env[key] = value;
        }
    }
}

loadLocalEnv();

const app = express();
const port = Number(process.env.WA_GATEWAY_PORT || 3001);
const authClientId = process.env.WA_AUTH_CLIENT_ID || 'cellcom-admin';

let isReady = false;
let lastQrAt = null;
let lastQrString = null;
let lastDisconnectReason = null;

app.use(express.json({ limit: '1mb' }));

const client = new Client({
    authStrategy: new LocalAuth({
        clientId: authClientId,
        dataPath: './storage/whatsapp-session',
    }),
    puppeteer: {
        headless: true,
        args: [
            '--no-sandbox',
            '--disable-setuid-sandbox',
            '--disable-dev-shm-usage',
        ],
    },
});

function normalizePhone(phone) {
    let digits = String(phone || '').replace(/\D/g, '');

    if (digits.startsWith('0')) {
        digits = `62${digits.slice(1)}`;
    } else if (!digits.startsWith('62')) {
        digits = `62${digits}`;
    }

    return digits;
}

client.on('qr', (qr) => {
    isReady = false;
    lastQrAt = new Date().toISOString();
    lastQrString = qr;
    console.log('\nScan QR berikut dari WhatsApp > Perangkat tertaut:\n');
    qrcode.generate(qr, { small: true });
});

client.on('ready', () => {
    isReady = true;
    lastQrString = null;
    lastDisconnectReason = null;
    console.log('WhatsApp gateway siap dipakai.');
});

client.on('authenticated', () => {
    console.log('WhatsApp berhasil login.');
});

client.on('auth_failure', (message) => {
    isReady = false;
    console.error('Autentikasi WhatsApp gagal:', message);
});

client.on('disconnected', (reason) => {
    isReady = false;
    lastDisconnectReason = reason;
    console.log('WhatsApp gateway terputus:', reason);
});

app.get('/status', (_req, res) => {
    res.json({
        success: true,
        ready: isReady,
        lastQrAt,
        lastDisconnectReason,
    });
});

app.get('/qr', async (_req, res) => {
    if (!lastQrString) {
        return res.json({ qrImage: null, lastQrAt: null });
    }

    try {
        const dataUrl = await QRCode.toDataURL(lastQrString, {
            width: 280,
            margin: 2,
            color: { dark: '#000000', light: '#ffffff' },
        });

        res.json({ qrImage: dataUrl, lastQrAt });
    } catch (err) {
        res.status(500).json({ qrImage: null, message: err.message });
    }
});

app.post('/send-message', async (req, res) => {
    try {
        const { phone, message } = req.body || {};

        if (!phone || !message) {
            return res.status(422).json({
                success: false,
                message: 'phone dan message wajib diisi.',
            });
        }

        if (!isReady) {
            return res.status(503).json({
                success: false,
                message: 'WhatsApp gateway belum ready. Jalankan gateway dan scan QR terlebih dahulu.',
            });
        }

        const target = `${normalizePhone(phone)}@c.us`;
        const numberId = await client.getNumberId(target.replace('@c.us', ''));

        if (!numberId) {
            return res.status(404).json({
                success: false,
                message: 'Nomor WhatsApp tidak terdaftar.',
            });
        }

        const sent = await client.sendMessage(numberId._serialized, message);

        return res.json({
            success: true,
            message: 'Sent',
            id: sent.id?._serialized,
        });
    } catch (error) {
        console.error('Gagal kirim WhatsApp:', error);

        return res.status(500).json({
            success: false,
            message: error.message || 'Unknown error',
        });
    }
});

app.listen(port, () => {
    console.log(`WhatsApp gateway berjalan di http://127.0.0.1:${port}`);
    console.log('Menyiapkan WhatsApp client...');
    client.initialize();
});
