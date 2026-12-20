@if (config('turnstile.enabled'))
    @if (config('turnstile.site_key'))
        <div class="cf-turnstile mt-3"
            data-sitekey="{{ config('turnstile.site_key') }}"
            data-action="{{ $action }}"
            data-size="compact"
            data-language="{{ app()->getLocale() }}"
            data-appearance="interaction-only"></div>
        @once
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endonce
    @endif
    <noscript><p class="mt-3">{{ __('public.forms.turnstile_retry') }}</p></noscript>
@endif
