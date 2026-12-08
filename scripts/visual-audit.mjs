/**
 * Audit visual + fungsional LOKER-UMKM (lokal).
 * Peran: guest, pelamar, owner, admin. Viewport: 1440 (semua halaman),
 * 390 + 768 (subset utama). Kumpulkan: console error, pageerror, CSP
 * violation, HTTP >= 400, overflow horizontal. Screenshot per halaman.
 *
 * Jalankan: node scripts-audit/audit.mjs  (serve dulu di :8123)
 */
import { chromium } from 'playwright-core';
import fs from 'node:fs';
import path from 'node:path';
import os from 'node:os';

const EXEC = path.join(os.homedir(), '.cache/ms-playwright/chromium-1243/chrome-linux64/chrome');
const BASE = process.env.AUDIT_BASE || 'http://127.0.0.1:8123';
const OUT = '/home/mael/notes/audit/loker-20261209';
const SHOTS = path.join(OUT, 'shots');
fs.mkdirSync(SHOTS, { recursive: true });

const OWNER_SLUG_DEFAULT = 'kopi-sejahtera-umkm-hmvhqr';
const FIRST_JOB_DEFAULT = 'barista-staff-kopi-sejahtera';

// Konteks seed (slug publik.acak tiap reseed) — baca dari audit-context.json.
let OWNER_SLUG = process.env.OWNER_SLUG || OWNER_SLUG_DEFAULT;
let FIRST_JOB = process.env.FIRST_JOB || FIRST_JOB_DEFAULT;
let JOB_ID = process.env.FIRST_JOB_ID || '1';
{
    const ctxPath = '/home/mael/.hermes/cache/scratch/loker-gas/audit-context.json';
    if (fs.existsSync(ctxPath)) {
        const c = JSON.parse(fs.readFileSync(ctxPath, 'utf8'));
        OWNER_SLUG = c.owner_slug || OWNER_SLUG;
        FIRST_JOB = c.first_job_slug || FIRST_JOB;
        JOB_ID = String(c.first_job_id || JOB_ID);
    }
}

const PAGES = {
    guest: [
        ['/', 'home'],
        [`/loker/${FIRST_JOB}`, 'job-detail'],
        [`/loker/${FIRST_JOB}?lat=-0.502&lng=117.153`, 'job-detail-distance'],
        ['/kota/samarinda', 'landing-kota'],
        ['/kategori/kuliner-resto', 'landing-kategori'],
        ['/login', 'login'],
        ['/admin/login', 'admin-login'],
        ['/lupa-password', 'forgot'],
        ['/daftar', 'choose'],
        ['/daftar/pelamar', 'register-pelamar'],
        ['/daftar/usaha', 'register-usaha'],
        ['/login-wa', 'login-wa'],
        ['/faq', 'faq'],
        ['/kebijakan-privasi', 'privasi'],
        ['/syarat-ketentuan', 'syarat'],
        ['/halaman-tidak-ada-xyz', '404'],
    ],
    pelamar: [
        ['/pelamar/dashboard', 'pel-dash'],
        ['/pelamar/profil', 'pel-profile'],
        ['/pelamar/alert', 'pel-alerts'],
        ['/pelamar/lamaran', 'pel-lamaran'],
        ['/notifikasi', 'notif'],
    ],
    owner: [
        ['/usaha/dashboard', 'own-dash'],
        ['/usaha/profil', 'own-profile'],
        ['/usaha/pasang-loker', 'own-post'],
        [`/usaha/loker/${JOB_ID}/edit`, 'own-edit'],
        [`/usaha/loker/${JOB_ID}/laporan`, 'own-perf'],
        ['/usaha/staf', 'own-staf'],
        ['/usaha/template', 'own-tpl'],
        ['/usaha/bulk', 'own-bulk'],
        ['/usaha/kandidat', 'own-talent'],
        ['/usaha/pembayaran', 'own-inv'],
        ['/usaha/webhook', 'own-hook'],
        ['/usaha/api-token', 'own-api'],
        ['/usaha/lamaran', 'own-inbox'],
        [`/usaha/${OWNER_SLUG}`, 'own-public'],
    ],
    admin: [
        ['/admin/dashboard', 'adm-dash'],
        ['/admin/dashboard?status=pending', 'adm-dash-pending'],
        ['/admin/premium', 'adm-prem'],
        ['/admin/premium?tab=menunggu', 'adm-prem-wait'],
        ['/admin/premium?q=barista', 'adm-prem-q'],
        ['/admin/pengguna', 'adm-users'],
        ['/admin/laporan', 'adm-reports'],
        ['/admin/ulasan', 'adm-reviews'],
        ['/admin/pengaturan-premium', 'adm-settings'],
        ['/admin/audit-log', 'adm-audit'],
        ['/admin/keamanan', 'adm-2fa'],
        ['/admin/2fa', 'adm-2fa-challenge'],
    ],
};

const MOBILE_SUBSET = new Set(['home', 'job-detail', 'landing-kota', 'login', 'pel-dash', 'own-dash', 'own-profile', 'own-post', 'adm-dash', 'adm-users', 'privasi', 'faq', 'notif', 'own-perf', 'own-talent']);
const TABLET_SUBSET = new Set(['home', 'job-detail', 'own-dash', 'adm-dash', 'pel-dash', 'login']);

const CREDS = {
    pelamar: ['pelamar@loker.com', process.env.SEEKER_PASS || 'password123', '/login'],
    owner: ['umkm@loker.com', process.env.OWNER_PASS || 'password123', '/login'],
    admin: ['admin@loker.com', null, '/admin/login'], // password dibaca dari .env di bawah
};

// Baca ADMIN_PASSWORD dari .env repo tanpa pernah menampilkannya.
{
    const envPath = path.join(process.cwd(), '.env');
    if (fs.existsSync(envPath)) {
        const m = fs.readFileSync(envPath, 'utf8').match(/^ADMIN_PASSWORD=(.*)$/m);
        if (m && m[1].trim() !== '') CREDS.admin[1] = m[1].trim();
    }
}

const findings = [];
const log = (role, page, kind, detail) => {
    const item = { role, page, kind, detail: String(detail).slice(0, 300) };
    findings.push(item);
    console.log(`[${kind.toUpperCase()}] ${role}/${page}: ${item.detail}`);
};

async function login(page, cred) {
    const [email, pass, url] = cred;
    await page.goto(BASE + url, { waitUntil: 'domcontentloaded' });
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', pass);
    await page.click('button[type="submit"]');
    await page.waitForLoadState('domcontentloaded');
    await page.waitForTimeout(700);
}

async function visit(context, role, entry, viewport, tag) {
    const [url, name] = entry;
    const page = await context.newPage();
    const consoleErrors = [];

    page.on('console', (msg) => {
        const t = msg.text();
        if (msg.type() === 'error' || /content security policy/i.test(t)) consoleErrors.push(t);
    });
    page.on('pageerror', (err) => consoleErrors.push('PAGEERROR: ' + err.message));

    const resp = await page.goto(BASE + url, { waitUntil: 'domcontentloaded', timeout: 20000 }).catch((e) => null);
    await page.waitForTimeout(450);

    if (resp && resp.status() >= 400) log(role, name, 'http', `status ${resp.status()} untuk ${url}`);

    for (const ce of consoleErrors.slice(0, 4)) log(role, name, 'console', ce);

    // Overflow horizontal
    const overflow = await page.evaluate(() => {
        const de = document.documentElement;
        const wide = [];
        if (de.scrollWidth > window.innerWidth + 2) {
            document.querySelectorAll('body *').forEach((el) => {
                const r = el.getBoundingClientRect();
                if (r.right > window.innerWidth + 3 && r.width > 40 && wide.length < 3) {
                    wide.push(`${el.tagName.toLowerCase()}.${(el.className || '').toString().split(' ').slice(0, 2).join('.')} right=${Math.round(r.right)} vw=${window.innerWidth}`);
                }
            });
        }
        return { scrollWidth: de.scrollWidth, innerWidth: window.innerWidth, wide };
    }).catch(() => null);

    if (overflow && overflow.scrollWidth > overflow.innerWidth + 2) {
        log(role, name, 'overflow', `${viewport}: scrollWidth ${overflow.scrollWidth} > ${overflow.innerWidth} :: ${overflow.wide.join(' | ')}`);
    }

    const shotName = `${role}-${name}-${tag}.png`;
    await page.screenshot({ path: path.join(SHOTS, shotName), fullPage: tag === 'desktop' }).catch((e) => log(role, name, 'shot', e.message));

    await page.close();
}

const browser = await chromium.launch({ executablePath: EXEC, args: ['--no-sandbox', '--disable-gpu'] });

// ── GUEST ──
{
    const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    for (const entry of PAGES.guest) await visit(ctx, 'guest', entry, 1440, 'desktop');
    await ctx.close();
    const ctxM = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
    for (const entry of PAGES.guest) if (MOBILE_SUBSET.has(entry[1])) await visit(ctxM, 'guest', entry, 390, 'mobile');
    await ctxM.close();
}

// ── ROLE LOGIN ──
for (const role of ['pelamar', 'owner', 'admin']) {
    if (!CREDS[role][1]) { findings.push({ role, page: '-', kind: 'skip', detail: 'password tidak tersedia' }); continue; }

    const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const boot = await ctx.newPage();
    await login(boot, CREDS[role]);
    const afterLogin = boot.url();
    if (/login/.test(afterLogin)) log(role, '-', 'login', `gagal login, masih di ${afterLogin}`);
    await boot.close();

    for (const entry of PAGES[role]) await visit(ctx, role, entry, 1440, 'desktop');
    await ctx.close();

    const ctxM = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
    const bootM = await ctxM.newPage();
    await login(bootM, CREDS[role]);
    await bootM.close();
    for (const entry of PAGES[role]) if (MOBILE_SUBSET.has(entry[1])) await visit(ctxM, role, entry, 390, 'mobile');
    await ctxM.close();

    const ctxT = await browser.newContext({ viewport: { width: 768, height: 1024 } });
    const bootT = await ctxT.newPage();
    await login(bootT, CREDS[role]);
    await bootT.close();
    for (const entry of PAGES[role]) if (TABLET_SUBSET.has(entry[1])) await visit(ctxT, role, entry, 768, 'tablet');
    await ctxT.close();
}

await browser.close();

fs.writeFileSync(path.join(OUT, 'audit-findings.json'), JSON.stringify(findings, null, 2));
const counts = {};
for (const f of findings) counts[f.kind] = (counts[f.kind] || 0) + 1;
console.log('\n=== RINGKASAN AUDIT ===');
console.log(JSON.stringify(counts));
console.log('Temuan detail: ' + path.join(OUT, 'audit-findings.json'));
console.log('Screenshot: ' + SHOTS);
