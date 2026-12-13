import './bootstrap';
import Alpine from 'alpinejs';
import L from 'leaflet';
import { initPasswordToggle } from './password-toggle';

window.Alpine = Alpine;
window.L = L; // dipakai modul peta (map picker + display) di bawah
Alpine.start();

/* =========================================================================
 * F36/CSP: SEMUA handler interaktif hidup di bundle ini (script-src 'self').
 * Tidak ada <script> inline / on* attribute di view — interpolasi lewat
 * atribut data-*.
 * ========================================================================= */

// ── 1) Analitik klik WhatsApp (dipakai semua halaman; perilaku lama) ─────
document.addEventListener('click', function (event) {
    const trigger = event.target.closest('[data-track-job]');
    if (!trigger) return;

    const jobId = trigger.getAttribute('data-track-job');
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    if (!jobId || !token) return;

    fetch(`/loker/${jobId}/track-click`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': token,
            'Content-Type': 'application/json',
            'Accept': 'application/json',
        },
        keepalive: true,
    }).catch(() => {});
});

// ── 2) Konfirmasi destruct/aksi (pengganti onsubmit/onclick confirm) ─────
document.addEventListener('submit', function (event) {
    const form = event.target.closest('form[data-confirm]');
    if (form && !window.confirm(form.getAttribute('data-confirm'))) {
        event.preventDefault();
    }
}, true);

document.addEventListener('click', function (event) {
    const control = event.target.closest('[data-confirm-click]');
    if (control && !window.confirm(control.getAttribute('data-confirm-click'))) {
        event.preventDefault();
        event.stopPropagation();
    }
}, true);

// ── 3) Auto-submit select filter (pengganti onchange="this.form.submit()") ─
document.addEventListener('change', function (event) {
    const select = event.target.closest('[data-auto-submit]');
    if (select && select.form) {
        select.form.submit();
    }
});

// ── 4) Preview nama file upload (data-filename-target="#id") ──────────────
document.addEventListener('change', function (event) {
    const input = event.target.closest('input[type="file"][data-filename-target]');
    if (!input) return;

    const target = document.getElementById(input.getAttribute('data-filename-target'));
    if (target) {
        target.textContent = input.files && input.files[0] ? '📎 ' + input.files[0].name : '';
    }
});

// ── 5) Tombol "mulai dari template" (data-template-select) ────────────────
document.addEventListener('change', function (event) {
    const select = event.target.closest('[data-template-select]');
    if (select && select.value) {
        window.location.href = select.value;
    }
});

// ── 6) Berbagi loker: WhatsApp / Telegram / LinkedIn / Salin tautan (F20) ─
document.addEventListener('click', function (event) {
    const btn = event.target.closest('[data-share]');
    if (!btn) return;

    event.preventDefault();

    const kind = btn.getAttribute('data-share');
    const url = btn.getAttribute('data-share-url') || window.location.href;
    const text = btn.getAttribute('data-share-text') || document.title;

    const open = (link) => window.open(link, '_blank', 'noopener,noreferrer');

    if (kind === 'whatsapp') {
        open('https://api.whatsapp.com/send?text=' + encodeURIComponent(text + '\n' + url));
    } else if (kind === 'telegram') {
        open('https://t.me/share/url?url=' + encodeURIComponent(url) + '&text=' + encodeURIComponent(text));
    } else if (kind === 'linkedin') {
        open('https://www.linkedin.com/sharing/share-offsite/?url=' + encodeURIComponent(url));
    } else if (kind === 'copy') {
        const done = () => {
            const original = btn.innerHTML;
            btn.innerHTML = '<i class="fa-solid fa-check"></i> Tersalin';
            setTimeout(() => { btn.innerHTML = original; }, 1600);
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(done).catch(() => fallbackCopy(url, done));
        } else {
            fallbackCopy(url, done);
        }
    }
});

function fallbackCopy(text, done) {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); done(); } catch (e) { /* diabaikan */ }
    document.body.removeChild(ta);
}

// ── 7) Peta: picker pin (profil/loker) + display loker + jarak (F12) ──────
const TILE_ATTRIBUTION_DEFAULT = '&copy; OpenStreetMap';

function initMapPickers() {
    document.querySelectorAll('[data-map-picker]').forEach((el) => {
        const latInput = document.getElementById(el.dataset.latInput);
        const lngInput = document.getElementById(el.dataset.lngInput);
        const mapEl = el.querySelector('[data-map]');
        if (!mapEl || !latInput || !lngInput || mapEl.dataset.mapReady) return;

        mapEl.dataset.mapReady = '1';

        const startLat = parseFloat(latInput.value);
        const startLng = parseFloat(lngInput.value);
        const centerLat = Number.isFinite(startLat) ? startLat : parseFloat(el.dataset.defaultLat ?? -0.502);
        const centerLng = Number.isFinite(startLng) ? startLng : parseFloat(el.dataset.defaultLng ?? 117.153);

        const map = L.map(mapEl).setView([centerLat, centerLng], parseInt(el.dataset.zoom ?? '13', 10));
        L.tileLayer(el.dataset.tileUrl, {
            attribution: el.dataset.attribution || TILE_ATTRIBUTION_DEFAULT,
            maxZoom: 19,
        }).addTo(map);

        const output = el.querySelector('[data-map-output]');
        let marker = null;

        const setPos = (lat, lng) => {
            latInput.value = Number(lat).toFixed(7);
            lngInput.value = Number(lng).toFixed(7);

            if (marker) {
                marker.setLatLng([lat, lng]);
            } else {
                marker = L.circleMarker([lat, lng], {
                    radius: 9, color: '#db2777', weight: 2, fillColor: '#f472b6', fillOpacity: 0.9,
                }).addTo(map);
            }

            if (output) output.textContent = 'Pin: ' + Number(lat).toFixed(5) + ', ' + Number(lng).toFixed(5);
        };

        if (Number.isFinite(startLat) && Number.isFinite(startLng)) {
            setPos(startLat, startLng);
        }

        map.on('click', (e) => setPos(e.latlng.lat, e.latlng.lng));

        el.querySelector('[data-map-clear]')?.addEventListener('click', () => {
            latInput.value = '';
            lngInput.value = '';
            if (marker) { map.removeLayer(marker); marker = null; }
            if (output) output.textContent = 'Belum ada pin (opsional).';
        });

        el.querySelector('[data-map-locate]')?.addEventListener('click', (ev) => {
            ev.preventDefault();
            if (!navigator.geolocation) {
                window.alert('Browser tidak mendukung geolocation.');
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    map.setView([pos.coords.latitude, pos.coords.longitude], 16);
                    setPos(pos.coords.latitude, pos.coords.longitude);
                },
                () => window.alert('Izin lokasi ditolak atau gagal. Kamu bisa klik peta manual.'),
                { timeout: 10000 }
            );
        });
    });
}

function initJobMaps() {
    document.querySelectorAll('[data-job-map]').forEach((el) => {
        const lat = parseFloat(el.dataset.lat);
        const lng = parseFloat(el.dataset.lng);
        if (!Number.isFinite(lat) || !Number.isFinite(lng) || el.dataset.mapReady) return;

        el.dataset.mapReady = '1';

        const map = L.map(el, { scrollWheelZoom: false }).setView([lat, lng], 15);
        L.tileLayer(el.dataset.tileUrl, {
            attribution: el.dataset.attribution || TILE_ATTRIBUTION_DEFAULT,
            maxZoom: 19,
        }).addTo(map);

        L.circleMarker([lat, lng], {
            radius: 10, color: '#db2777', weight: 2, fillColor: '#f472b6', fillOpacity: 0.9,
        }).addTo(map).bindPopup(el.dataset.popup || 'Lokasi usaha');
    });
}

// Tombol "ukur jarak dari lokasi saya" (F12 — hanya atas klik user, tanpa tracking).
document.addEventListener('click', function (event) {
    const btn = event.target.closest('[data-geo-distance]');
    if (!btn) return;

    event.preventDefault();

    const out = document.getElementById(btn.getAttribute('data-geo-distance'));
    const jobLat = parseFloat(btn.dataset.lat);
    const jobLng = parseFloat(btn.dataset.lng);

    if (!out || !Number.isFinite(jobLat) || !Number.isFinite(jobLng)) return;

    if (!navigator.geolocation) {
        out.textContent = 'Browser tidak mendukung geolocation.';
        return;
    }

    out.textContent = 'Menghitung jarak…';

    navigator.geolocation.getCurrentPosition((pos) => {
        const R = 6371.0088;
        const toRad = (d) => (d * Math.PI) / 180;
        const dLat = toRad(jobLat - pos.coords.latitude);
        const dLng = toRad(jobLng - pos.coords.longitude);
        const a = Math.sin(dLat / 2) ** 2
            + Math.cos(toRad(pos.coords.latitude)) * Math.cos(toRad(jobLat)) * Math.sin(dLng / 2) ** 2;
        const km = R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        out.textContent = '± ' + km.toFixed(1) + ' km dari lokasi Anda';
    }, () => {
        out.textContent = 'Izin lokasi ditolak — jarak tidak dihitung.';
    }, { timeout: 10000 });
});

// Tombol "urutkan terdekat" di beranda: minta lokasi sekali, lalu reload
// dengan parameter lat/lng (server mengurutkan haversine).
document.addEventListener('click', function (event) {
    const btn = event.target.closest('[data-nearest-sort]');
    if (!btn) return;

    event.preventDefault();

    if (!navigator.geolocation) {
        window.alert('Browser tidak mendukung geolocation.');
        return;
    }

    const original = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mencari lokasi…';

    navigator.geolocation.getCurrentPosition((pos) => {
        const url = new URL(window.location.href);
        url.searchParams.set('lat', pos.coords.latitude.toFixed(6));
        url.searchParams.set('lng', pos.coords.longitude.toFixed(6));
        window.location.href = url.toString();
    }, () => {
        btn.innerHTML = original;
        window.alert('Izin lokasi ditolak — pengurutan terdekat tidak tersedia.');
    }, { timeout: 10000 });
});

// ── 8) Service worker PWA (F21) — hanya build produksi ────────────────────
if (import.meta.env.PROD && 'serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // gagal registrasi SW tidak boleh mengganggu aplikasi
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initMapPickers();
    initJobMaps();
});

// ── 9) bfcache guard (bug 9 Des: tombol mundur → halaman login dari cache) ──
// Halaman ber-Cache-Control no-store tidak masuk back/forward cache di
// Chrome/Safari, tetapi browser lain bisa saja menyimpannya; listener ini
// memaksa revalidasi saat halaman dipulihkan dari bfcache (event.persisted).
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        location.reload();
    }
});

// ── 10) Web Push loker baru (A5, 9 Des 2026) ─────────────────────────────
// Tombol [data-push-enable] di halaman alerts: minta izin → subscribe
// ServiceWorker → kirim endpoint+keys ke server (upsert per endpoint).
function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
}

document.addEventListener('click', async (event) => {
    const btn = event.target.closest('[data-push-enable]');
    if (!btn) return;

    const status = btn.closest('[data-push-card]')?.querySelector('[data-push-status]');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

    try {
        btn.disabled = true;
        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
            throw new Error('Browser ini tidak mendukung notifikasi push.');
        }

        const permission = await Notification.requestPermission();
        if (permission !== 'granted') {
            throw new Error('Izin notifikasi ditolak — aktifkan dulu di pengaturan situs.');
        }

        const registration = await navigator.serviceWorker.ready;
        let sub = await registration.pushManager.getSubscription();
        if (!sub) {
            sub = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(btn.getAttribute('data-push-key')),
            });
        }

        const json = sub.toJSON();
        const res = await fetch(btn.getAttribute('data-push-url'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf || '',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                endpoint: json.endpoint,
                keys: { p256dh: json.keys?.p256dh, auth: json.keys?.auth },
            }),
        });
        if (!res.ok) throw new Error('Server menolak subscription (HTTP ' + res.status + ').');

        if (status) {
            status.textContent = 'Push AKTIF ✓ — loker baru yang cocok dengan pencarianmu akan diberi tahu.';
            status.classList.remove('text-rose-600');
            status.classList.add('text-emerald-700');
        }
        btn.classList.add('hidden');
    } catch (err) {
        if (status) {
            status.textContent = 'Gagal: ' + err.message;
            status.classList.remove('text-emerald-700');
            status.classList.add('text-rose-600');
        }
        btn.disabled = false;
    }
});

// ── 11) G1/G3 (9 Des): password reveal + pencarian FAQ ────────────────────
// Handler toggle dipindah ke modul bersama password-toggle.js (dipakai juga
// oleh auth.js di halaman login standalone yang tidak memuat bundle ini).
initPasswordToggle();

const faqSearchInput = document.getElementById('faq-search');
if (faqSearchInput) {
    // QA-v2 (9 Des): scope filter hanya ke kontainer FAQ — jangan ikut
    // menyembunyikan <details> cookie banner di semua halaman.
    const faqContainer = faqSearchInput.parentElement?.parentElement;
    faqSearchInput.addEventListener('input', () => {
        const q = faqSearchInput.value.trim().toLowerCase();
        (faqContainer ?? document).querySelectorAll('details').forEach((d) => {
            d.style.display = !q || d.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
}

// ── 12) QA-v2 #2 (9 Des): sticky bar di ATAS cookie banner kunjungan pertama ──
// Tinggi banner → CSS var --cookie-banner-h; bar jobs/show memakai
// bottom-[var(--cookie-banner-h,0px)] → otomatis turun setelah consent.
const syncCookieBannerOffset = () => {
    const banner = document.querySelector('[data-cookie-banner-root]');
    const visible = banner && getComputedStyle(banner).display !== 'none';
    document.documentElement.style.setProperty('--cookie-banner-h', visible ? banner.offsetHeight + 'px' : '0px');
};
document.addEventListener('DOMContentLoaded', () => {
    syncCookieBannerOffset();
    setTimeout(syncCookieBannerOffset, 400); // setelah Alpine init + x-cloak dilepas
    const banner = document.querySelector('[data-cookie-banner-root]');
    banner?.querySelector('details')?.addEventListener('toggle', syncCookieBannerOffset);
});
window.addEventListener('resize', syncCookieBannerOffset);
document.addEventListener('click', (event) => {
    if (event.target.closest('[data-cookie-consent-btn]')) {
        setTimeout(syncCookieBannerOffset, 250); // banner sedang transisi show=false
    }
});

// ── N) Konfirmasi & auto-submit (pengganti atribut on* yang diblokir CSP) ──
// script-src 'self' tanpa 'unsafe-inline' membuat onsubmit/onchange/onclick
// tidak pernah dieksekusi; semua view memakai data-confirm / data-auto-submit.
document.addEventListener('submit', function (event) {
    const form = event.target;
    const message = form.dataset.confirm || event.submitter?.dataset.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
}, true);

document.addEventListener('change', function (event) {
    const el = event.target.closest('[data-auto-submit]');
    if (el && el.form) {
        el.form.submit();
    }
});
