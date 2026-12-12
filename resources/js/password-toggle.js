// Toggle tampilkan/sembunyikan password untuk setiap [data-password-toggle="<input-id>"].
// Modul bersama: dipakai app.js (halaman ber-layout) dan auth.js (halaman auth
// standalone yang tidak memuat app.js). Tanpa dependensi.
export function initPasswordToggle() {
    document.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-password-toggle]');
        if (!btn) return;
        const input = document.getElementById(btn.getAttribute('data-password-toggle'));
        if (!input) return;
        const showing = input.type === 'text';
        input.type = showing ? 'password' : 'text';
        const icon = btn.querySelector('i');
        if (icon) icon.className = showing ? 'fa-solid fa-eye' : 'fa-solid fa-eye-slash';
        btn.setAttribute('aria-label', showing ? 'Tampilkan password' : 'Sembunyikan password');
    });
}
