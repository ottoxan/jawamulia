<x-filament-panels::page.simple>
    {{-- Immediate pre-paint stage flag so the box starts as the loader orb without flicker --}}
    <script>
        (function () {
            if (!window.__authIntroPlayed) {
                var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                document.documentElement.dataset.authStage = reduced ? 'ready' : 'loading';
            }
        })();
    </script>

    {{-- Morphing Loader Overlay (lives inside .fi-simple-main while stage = loading) --}}
    <div wire:ignore class="auth-morph-loader" aria-hidden="true">
        <div class="auth-orb-ring">
            <span class="auth-orb-arc auth-orb-arc-outer"></span>
            <span class="auth-orb-arc auth-orb-arc-inner"></span>
            <span class="auth-orb-dot"></span>
        </div>
    </div>

    {{-- Actual Filament Login Form Content --}}
    <div class="auth-form-shell">
        {{ $this->content }}
    </div>

    {{-- Full-Page Transfer Box Overlay (expands from login box on successful login) --}}
    <div wire:ignore id="auth-transfer-overlay" class="auth-transfer-overlay" aria-hidden="true">
        <div id="auth-transfer-box" class="auth-transfer-box">
            <div class="auth-transfer-content">
                <div class="auth-transfer-check">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <div class="auth-transfer-title">Berhasil Masuk</div>
                <div class="auth-transfer-subtitle">Memuat dasbor...</div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var root = document.documentElement;
            var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            function runIntroMorph() {
                if (window.__authIntroPlayed || reducedMotion) {
                    root.dataset.authStage = 'ready';
                    window.__authIntroPlayed = true;
                    return;
                }

                window.__authIntroPlayed = true;
                root.dataset.authStage = 'loading';

                window.setTimeout(function () {
                    root.dataset.authStage = 'morphing';

                    window.setTimeout(function () {
                        root.dataset.authStage = 'ready';
                    }, 520);
                }, 850);
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', runIntroMorph, { once: true });
            } else {
                runIntroMorph();
            }

            if (!window.__authSuccessListenerBound) {
                window.__authSuccessListenerBound = true;

                window.addEventListener('login-success-transition', function (event) {
                    var detail = event.detail || {};
                    var targetUrl = detail.url || (Array.isArray(detail) && detail[0] && detail[0].url) || '/admin';

                    if (reducedMotion) {
                        window.location.assign(targetUrl);
                        return;
                    }

                    var submitBtn = document.querySelector('.fi-simple-main button[type="submit"]');
                    var originEl = submitBtn || document.querySelector('.fi-simple-main');
                    var overlay = document.getElementById('auth-transfer-overlay');
                    var transferBox = document.getElementById('auth-transfer-box');

                    if (!originEl || !overlay || !transferBox) {
                        window.location.assign(targetUrl);
                        return;
                    }

                    var rect = originEl.getBoundingClientRect();
                    var startRadius = submitBtn ? '0.75rem' : '1.5rem';

                    // Teleport overlay directly to document.body so .fi-simple-main's overflow:hidden & opacity:0 never clip or hide it
                    if (overlay.parentElement !== document.body) {
                        document.body.appendChild(overlay);
                    }

                    // Position transfer box directly over the Masuk button so the button itself expands full-screen
                    transferBox.style.transition = 'none';
                    transferBox.style.top = rect.top + 'px';
                    transferBox.style.left = rect.left + 'px';
                    transferBox.style.width = rect.width + 'px';
                    transferBox.style.height = rect.height + 'px';
                    transferBox.style.borderRadius = startRadius;

                    overlay.classList.add('is-active');
                    root.dataset.authStage = 'transferring';

                    // Force layout reflow so browser commits starting coordinates
                    transferBox.getBoundingClientRect();

                    requestAnimationFrame(function () {
                        transferBox.style.transition = '';
                        transferBox.classList.add('is-expanding');
                        transferBox.style.top = '0px';
                        transferBox.style.left = '0px';
                        transferBox.style.width = '100vw';
                        transferBox.style.height = '100dvh';
                        transferBox.style.borderRadius = '0px';
                    });

                    try {
                        sessionStorage.setItem('auth_transfer_entering', '1');
                    } catch (e) {}

                    var navigated = false;
                    var finishAndNavigate = function () {
                        if (navigated) {
                            return;
                        }
                        navigated = true;

                        // Let the full-screen check + message settle clearly before navigating
                        window.setTimeout(function () {
                            window.location.assign(targetUrl);
                        }, 450);
                    };

                    transferBox.addEventListener('transitionend', function onEnd(e) {
                        if (e.target === transferBox && (e.propertyName === 'width' || e.propertyName === 'height')) {
                            transferBox.removeEventListener('transitionend', onEnd);
                            finishAndNavigate();
                        }
                    });

                    // Safety fallback in case transitionend does not fire
                    window.setTimeout(finishAndNavigate, 720);
                });
            }
        })();
    </script>
</x-filament-panels::page.simple>
