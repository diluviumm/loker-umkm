{{-- F8: widget Cloudflare Turnstile — HANYA dirender bila site key dikonfigurasi
     (TURNSTILE_SITE_KEY + TURNSTILE_SECRET_KEY di .env). Tanpa config, form
     berjalan normal tanpa widget (perilaku lama). Script eksternal dibolehkan
     CSP secara kondisional di SecurityHeaders. --}}
@if(config('loker.turnstile.site_key'))
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <div class="cf-turnstile" data-sitekey="{{ config('loker.turnstile.site_key') }}" data-theme="light" data-size="flexible"></div>
    @error('cf-turnstile-response')
        <p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>
    @enderror
@endif
