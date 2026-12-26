{{-- Unified Pop-under & JS Popup Renderer for Shortlink Transition Pages --}}
@if(!empty($popupsToShow) && is_array($popupsToShow))
    @foreach($popupsToShow as $popupItem)
        @if(($popupItem['type'] ?? null) === 'js' && !empty($popupItem['code']))
            @php
                $jsSnippet = trim($popupItem['code']);
                $isHtmlTag = preg_match('/^\s*<(script|iframe|div)/i', $jsSnippet);
            @endphp
            @if($isHtmlTag)
                {!! $jsSnippet !!}
            @else
                <script>
                    (function() {
                        try {
                            {!! $jsSnippet !!}
                        } catch (err) {
                            console.error('Popup JS execution error:', err);
                        }
                    })();
                </script>
            @endif
        @endif
    @endforeach
@endif

@if(isset($userPopupAd) && !empty($userPopupAd['ad_data']['url']))
<script>
    (function() {
        let popunderOpened = false;
        const popunderUrl = @json($userPopupAd['ad_data']['url'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);
        const popunderId = {{ (int) ($userPopupAd['id'] ?? 0) }};
        const popunderSource = @json($userPopupAd['ad_data']['source'] ?? 'admin');

        if (!popunderUrl) return;

        function triggerPopunder() {
            if (popunderOpened) return;
            popunderOpened = true;

            if (popunderSource === 'user' && popunderId > 0) {
                const trackUrl = `/ads/track-click/popup/${popunderId}?source=user&userPopupCampaignId=${popunderId}`;
                fetch(trackUrl, {
                    method: 'POST',
                    keepalive: true,
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({})
                }).catch(() => {});
            }

            const popunderWindow = window.open(popunderUrl, '_blank', 'noopener,noreferrer');
            if (popunderWindow) {
                try {
                    window.focus();
                    setTimeout(() => window.focus(), 100);
                } catch (e) {}
            }
            document.removeEventListener('click', handleDocumentClick);
        }

        function handleDocumentClick(e) {
            if (popunderOpened) return;
            const target = e.target;
            if (!target || typeof target.closest !== 'function') return;

            // Allow clicking an active (unlocked) #get-link-btn to fire the popunder before navigation,
            // while ignoring disabled buttons, links, inputs, captcha widget, and adblock modal
            const getLinkButtonEl = target.closest('#get-link-btn');
            const isGetLinkBtn = !!getLinkButtonEl;
            if (isGetLinkBtn && (getLinkButtonEl.disabled || (!getLinkButtonEl.classList.contains('active') && !getLinkButtonEl.classList.contains('btn-glow')))) {
                return;
            }
            if (!isGetLinkBtn && target.closest('a, input, select, textarea, #mrshort-captcha-wrapper, #shortlink-captcha-wrapper, #adblock-modal, .ad-block')) {
                return;
            }

            triggerPopunder();
        }

        document.addEventListener('click', handleDocumentClick, { once: false });
    })();
</script>
@endif
