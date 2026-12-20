@if (config('turnstile.enabled'))
    @if (config('turnstile.site_key'))
        <div class="cf-turnstile mt-3 overflow-auto"
            data-sitekey="{{ config('turnstile.site_key') }}"
            data-action="{{ $action }}"
            data-size="compact"
            data-language="{{ app()->getLocale() }}"
            data-appearance="always"></div>
        @once
            <script>
                (() => {
                    // The standard widget is 300 × 65. Keep the compact size
                    // when form padding leaves less than 300 px on a phone.
                    for (const widget of document.querySelectorAll('.cf-turnstile')) {
                        widget.dataset.size = widget.clientWidth >= 300 ? 'normal' : 'compact';
                    }
                    const script = document.createElement('script');
                    script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js';
                    script.async = true;
                    document.head.appendChild(script);
                })();
            </script>
        @endonce
    @endif
    <noscript><p class="mt-3">{{ __('public.forms.turnstile_retry') }}</p></noscript>
@endif
