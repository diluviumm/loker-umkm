{{-- F11: Cookie consent — hanya cookie esensial (sesi + CSRF), tanpa tracking iklan.
     Disclosure pihak ketiga sesuai kondisi fitur (peta OSM, Fonnte WA, Turnstile, Midtrans). --}}
<div x-data="{ show: false, init() { this.show = !localStorage.getItem('lokerumkm_cookie_consent'); } }"
     x-show="show" x-cloak
     class="fixed bottom-0 inset-x-0 z-[60] p-3 sm:p-4"
     data-cookie-banner-root
     role="region" aria-label="Pemberitahuan cookie">
    <div class="max-w-3xl mx-auto bg-slate-900 text-slate-100 rounded-2xl shadow-2xl border border-slate-700 p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center gap-3">
        <div class="flex-1">
            <p class="text-sm font-bold flex items-center gap-2">
                <i class="fa-solid fa-cookie-bite text-amber-400"></i> Cookie &amp; privasi
            </p>
            <p class="text-xs font-medium text-slate-300 mt-1 leading-relaxed">
                Situs ini hanya memakai cookie esensial (sesi login &amp; keamanan CSRF) — tanpa tracking iklan.
                <details class="mt-1 inline-block">
                    <summary class="text-[11px] font-bold text-pink-300 cursor-pointer hover:text-pink-200 select-none">Rincian layanan pihak ketiga</summary>
                    <span class="block text-[11px] text-slate-300 mt-1 leading-relaxed">Saat kamu memakai peta, tile Peta OpenStreetMap dimuat; layanan lain (notifikasi WhatsApp Fonnte, captcha Cloudflare Turnstile, pembayaran Midtrans) hanya aktif bila fitur terkait diaktifkan admin. <a href="{{ route('legal.privacy') }}" class="underline font-bold text-pink-300 hover:text-pink-200">Kebijakan Privasi</a>.</span>
                </details>
            </p>
        </div>
        <button type="button"
                data-cookie-consent-btn
                @click="localStorage.setItem('lokerumkm_cookie_consent', '1'); show = false"
                class="shrink-0 px-5 py-2.5 bg-gradient-to-r from-pink-600 to-rose-600 hover:from-pink-700 hover:to-rose-700 text-white text-xs font-black rounded-xl transition-all">
            Mengerti
        </button>
    </div>
</div>
