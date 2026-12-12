// Bundle ringan untuk halaman auth standalone (login, lupa-password, reset-password,
// login-wa): halaman ini hanya memuat CSS + skrip kecil ini, bukan app.js penuh
// (yang membawa Alpine + Leaflet ~92 KB gzip). Tambahkan perilaku interaktif baru
// di sini bila dibutuhkan halaman auth.
import { initPasswordToggle } from './password-toggle';

initPasswordToggle();
