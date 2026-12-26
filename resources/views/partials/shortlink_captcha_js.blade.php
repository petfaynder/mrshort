<script>
(function() {
    window.__mrshortCaptchaToken = null;
    window.__mrshortCaptchaVerifying = false;

    function setCaptchaStatus(message, tone) {
        const el = document.getElementById('mrshort-captcha-status');
        if (!el) return;
        el.textContent = message;
        if (tone === 'success') el.style.color = '#34d399';
        else if (tone === 'error') el.style.color = '#f87171';
        else if (tone === 'warn') el.style.color = '#fbbf24';
        else el.style.color = '#94a3b8';
    }

    window.onMrShortCaptchaSuccess = function(token) {
        window.__mrshortCaptchaToken = token;
        setCaptchaStatus('✓ Security verification complete — you may continue.', 'success');
    };

    window.onMrShortCaptchaExpired = function() {
        window.__mrshortCaptchaToken = null;
        setCaptchaStatus('Verification expired. Refreshing security check...', 'warn');
        if (window.turnstile && typeof window.turnstile.reset === 'function') {
            try { window.turnstile.reset(); } catch (e) {}
        }
    };

    window.onMrShortCaptchaError = function() {
        window.__mrshortCaptchaToken = null;
        setCaptchaStatus('Security check could not load. Retrying...', 'error');
        if (window.turnstile && typeof window.turnstile.reset === 'function') {
            setTimeout(function() {
                try { window.turnstile.reset(); } catch (e) {}
            }, 1500);
        }
    };

    window.proceedToNextStep = function() {
        const requiresCaptcha = {{ $showCaptcha ? 'true' : 'false' }};
        if (!requiresCaptcha) {
            navigateToNext();
            return;
        }

        if (window.__mrshortCaptchaVerifying) {
            return;
        }

        const turnstileInput = document.querySelector('[name="cf-turnstile-response"]');
        const recaptchaInput = document.querySelector('[name="g-recaptcha-response"]');
        const hcaptchaInput = document.querySelector('[name="h-captcha-response"]');

        const turnstileVal = (turnstileInput && turnstileInput.value) || window.__mrshortCaptchaToken || '';
        const recaptchaVal = (recaptchaInput && recaptchaInput.value) || '';
        const hcaptchaVal = (hcaptchaInput && hcaptchaInput.value) || '';
        const activeToken = turnstileVal || recaptchaVal || hcaptchaVal;

        if (!activeToken) {
            setCaptchaStatus('Please wait for or complete the security check above.', 'warn');
            const wrapper = document.getElementById('mrshort-captcha-wrapper');
            if (wrapper) wrapper.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        window.__mrshortCaptchaVerifying = true;
        setCaptchaStatus('Confirming security token...', 'info');

        fetch('/go/{{ $link->code }}/captcha', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                'cf-turnstile-response': turnstileVal,
                'g-recaptcha-response': recaptchaVal,
                'h-captcha-response': hcaptchaVal
            })
        })
        .then(function(response) {
            return response.json().catch(function() {
                return { success: false, message: 'Verification failed. Please try again.' };
            });
        })
        .then(function(data) {
            window.__mrshortCaptchaVerifying = false;
            if (data && data.success) {
                setCaptchaStatus('✓ Verified! Redirecting...', 'success');
                navigateToNext();
            } else {
                window.__mrshortCaptchaToken = null;
                setCaptchaStatus((data && data.message) || 'Verification failed. Please try again.', 'error');
                if (window.turnstile && typeof window.turnstile.reset === 'function') {
                    try { window.turnstile.reset(); } catch (e) {}
                }
            }
        })
        .catch(function() {
            window.__mrshortCaptchaVerifying = false;
            window.__mrshortCaptchaToken = null;
            setCaptchaStatus('Network error while verifying. Please try again.', 'error');
            if (window.turnstile && typeof window.turnstile.reset === 'function') {
                try { window.turnstile.reset(); } catch (e) {}
            }
        });
    };
})();
</script>
