<div id="sc-page-intro" aria-hidden="true">
    {{-- Trailing burnt-orange ribbon curtain with shallow organic arch along bottom edge --}}
    <div class="sc-intro-layer sc-intro-accent">
        <svg class="sc-intro-wave" viewBox="0 0 1440 96" preserveAspectRatio="none">
            <path fill="#f95716" d="M0,0 H1440 V28 Q720,108 0,28 Z" />
        </svg>
    </div>

    {{-- Primary warm obsidian stage curtain with soft concave/convex bottom curve --}}
    <div class="sc-intro-layer sc-intro-main">
        <svg class="sc-intro-wave" viewBox="0 0 1440 96" preserveAspectRatio="none">
            <path fill="#18181b" d="M0,0 H1440 V28 Q720,108 0,28 Z" />
        </svg>

        <div class="sc-intro-stage">
            <div class="sc-intro-emblem">
                <svg viewBox="0 0 256 256" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="SocialCare">
                    <path class="sc-intro-heart"
                          fill="#f95716"
                          d="M 128 50 C 142 22, 180 26, 180 64 C 180 94, 152 116, 128 136 C 104 116, 76 94, 76 64 C 76 26, 114 22, 128 50 Z" />
                    <path class="sc-intro-hands"
                          fill="#ffffff"
                          d="M 24 92 C 32 114, 42 126, 51 128 C 55 128, 57 120, 62 121 C 66 122, 68 134, 74 136 C 81 138, 86 132, 95 134 C 108 137, 118 156, 119 182 C 120 200, 117 214, 113 226 C 113 206, 102 194, 82 185 C 44 169, 27 136, 24 92 Z M 232 92 C 224 114, 214 126, 205 128 C 201 128, 199 120, 194 121 C 190 122, 188 134, 182 136 C 175 138, 170 132, 161 134 C 148 137, 138 156, 137 182 C 136 200, 139 214, 143 226 C 143 206, 154 194, 174 185 C 212 169, 229 136, 232 92 Z" />
                </svg>
            </div>

            <div class="sc-intro-wordmark-wrap">
                <span class="sc-intro-wordmark">SocialCare<span class="sc-intro-dot">.</span></span>
            </div>

            <p class="sc-intro-caption">Uluran Tangan &bull; Dampak Nyata</p>

            <div class="sc-intro-track">
                <span class="sc-intro-fill"></span>
            </div>
        </div>
    </div>
</div>

<style>
    html.sc-intro-active {
        overflow: hidden !important;
    }

    #sc-page-intro {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 99999;
        pointer-events: auto;
    }

    html.sc-intro-active #sc-page-intro {
        display: block;
    }

    #sc-page-intro .sc-intro-layer {
        position: fixed;
        inset: 0;
        will-change: transform;
        transform: translate3d(0, 0, 0);
    }

    #sc-page-intro .sc-intro-accent {
        background: #f95716;
        z-index: 1;
        transition: transform 0.82s cubic-bezier(0.76, 0, 0.24, 1) 0.14s;
    }

    #sc-page-intro .sc-intro-main {
        background: #18181b;
        z-index: 2;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.5rem;
        transition: transform 0.82s cubic-bezier(0.76, 0, 0.24, 1);
    }

    #sc-page-intro .sc-intro-wave {
        position: absolute;
        left: 0;
        top: calc(100% - 1px);
        width: 100%;
        height: clamp(64px, 12vh, 130px);
        display: block;
        pointer-events: none;
    }

    #sc-page-intro .sc-intro-stage {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        transition: opacity 0.26s ease, transform 0.34s cubic-bezier(0.22, 1, 0.36, 1);
    }

    #sc-page-intro .sc-intro-emblem {
        width: 78px;
        height: 78px;
        margin-bottom: 1rem;
    }

    #sc-page-intro .sc-intro-emblem svg {
        width: 100%;
        height: 100%;
        display: block;
        overflow: visible;
    }

    #sc-page-intro .sc-intro-hands {
        transform-origin: 128px 170px;
        animation: scIntroHands 0.56s cubic-bezier(0.22, 1, 0.36, 1) both;
    }

    #sc-page-intro .sc-intro-heart {
        transform-origin: 128px 86px;
        animation: scIntroHeart 0.58s cubic-bezier(0.22, 1.28, 0.36, 1) 0.12s both;
    }

    #sc-page-intro .sc-intro-wordmark-wrap {
        overflow: hidden;
        padding: 0 0.25rem;
    }

    #sc-page-intro .sc-intro-wordmark {
        display: inline-block;
        font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
        font-size: clamp(1.75rem, 4vw, 2.35rem);
        font-weight: 900;
        letter-spacing: -0.03em;
        line-height: 1.1;
        color: #ffffff;
        animation: scIntroRise 0.5s cubic-bezier(0.22, 1, 0.36, 1) 0.16s both;
    }

    #sc-page-intro .sc-intro-dot {
        color: #f95716;
    }

    #sc-page-intro .sc-intro-caption {
        margin: 0.45rem 0 0;
        font-size: 0.6875rem;
        font-weight: 700;
        letter-spacing: 0.22em;
        text-transform: uppercase;
        color: #a8a29e;
        animation: scIntroFade 0.45s ease 0.26s both;
    }

    #sc-page-intro .sc-intro-track {
        margin-top: 1.25rem;
        width: 132px;
        height: 2.5px;
        border-radius: 9999px;
        background: rgba(255, 255, 255, 0.12);
        overflow: hidden;
        animation: scIntroFade 0.35s ease 0.2s both;
    }

    #sc-page-intro .sc-intro-fill {
        display: block;
        width: 100%;
        height: 100%;
        border-radius: 9999px;
        background: #f95716;
        transform-origin: left center;
        transform: scaleX(0);
        animation: scIntroProgress 0.78s cubic-bezier(0.22, 1, 0.36, 1) 0.08s forwards;
    }

    #sc-page-intro.is-leaving {
        pointer-events: none;
    }

    #sc-page-intro.is-leaving .sc-intro-stage {
        opacity: 0;
        transform: translate3d(0, -18px, 0) scale(0.96);
    }

    #sc-page-intro.is-leaving .sc-intro-main,
    #sc-page-intro.is-leaving .sc-intro-accent {
        transform: translate3d(0, calc(-100% - 140px), 0);
    }

    @keyframes scIntroHands {
        from {
            opacity: 0;
            transform: translate3d(0, 16px, 0) scale(0.92);
        }
        to {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
        }
    }

    @keyframes scIntroHeart {
        from {
            opacity: 0;
            transform: translate3d(0, -14px, 0) scale(0.62);
        }
        to {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
        }
    }

    @keyframes scIntroRise {
        from {
            opacity: 0;
            transform: translate3d(0, 100%, 0);
        }
        to {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }
    }

    @keyframes scIntroFade {
        from {
            opacity: 0;
            transform: translate3d(0, 6px, 0);
        }
        to {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }
    }

    @keyframes scIntroProgress {
        from {
            transform: scaleX(0);
        }
        to {
            transform: scaleX(1);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        html.sc-intro-active {
            overflow: auto !important;
        }
        #sc-page-intro {
            display: none !important;
        }
    }
</style>

<script>
    (function () {
        var el = document.getElementById('sc-page-intro');
        if (!el || !document.documentElement.classList.contains('sc-intro-active')) {
            return;
        }

        var done = false;
        function finishIntro() {
            if (done) return;
            done = true;
            document.documentElement.classList.remove('sc-intro-active');
            if (el && el.parentNode) {
                el.parentNode.removeChild(el);
            }
        }

        function startExit() {
            if (done || el.classList.contains('is-leaving')) return;
            el.style.display = 'block';
            void el.offsetHeight;
            document.documentElement.style.overflow = '';
            document.documentElement.classList.remove('sc-intro-active');
            el.classList.add('is-leaving');
            window.setTimeout(finishIntro, 1020);
        }

        var minHoldMs = 950;
        var startedAt = (window.performance && performance.now) ? performance.now() : Date.now();

        function scheduleExit() {
            var now = (window.performance && performance.now) ? performance.now() : Date.now();
            var remaining = Math.max(0, minHoldMs - (now - startedAt));
            window.setTimeout(startExit, remaining);
        }

        if (document.readyState === 'complete') {
            scheduleExit();
        } else {
            window.addEventListener('load', scheduleExit, { once: true });
        }

        // Fallback safety so slow assets or third-party scripts never keep the curtain locked
        window.setTimeout(startExit, 1550);
        window.setTimeout(finishIntro, 2800);
    })();
</script>
