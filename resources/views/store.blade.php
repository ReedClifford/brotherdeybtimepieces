<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="bd-demo" content="{{ app()->environment('demo') ? '1' : '0' }}">
    <link rel="icon" href="/bd-logo-new.png"><title>Brother Deyb Timepieces</title>
    <style>
        #bd-start{position:fixed;inset:0;z-index:9999;display:grid;place-content:center;justify-items:center;background:#090909;color:#fff;font-family:Arial,sans-serif;pointer-events:none;transition:opacity .35s ease}
        #bd-start .splashDial{position:relative;display:grid;place-items:center;width:clamp(180px,58vw,250px);aspect-ratio:1}
        #bd-start svg{position:absolute;inset:0;width:100%;height:100%;pointer-events:none}
        #bd-start .splashLogo{width:88%;height:auto;display:block;mix-blend-mode:screen}
        #bd-start .sweep{transform-origin:60px 60px;animation:bd-tick 2.4s linear infinite}
        @keyframes bd-tick{to{transform:rotate(360deg)}}
        @media(prefers-reduced-motion:reduce){#bd-start{transition:none}#bd-start .sweep{animation:none}}
    </style>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body>
    <div id="bd-start" role="status" aria-label="Loading Brother Deyb Timepieces">
        <div class="splashDial"><img class="splashLogo" src="/bd-logo-new.png" alt="Brother Deyb Timepieces"><svg viewBox="0 0 120 120" fill="none" stroke="currentColor" aria-hidden="true">
            <circle cx="60" cy="60" r="52" stroke="#777" stroke-width="4" pathLength="60" stroke-dasharray=".15 .85"/>
            <circle cx="60" cy="60" r="51" stroke-width="8" pathLength="12" stroke-dasharray=".06 .94"/>
            <circle class="sweep" cx="60" cy="60" r="44" stroke-width="2" pathLength="100" stroke-dasharray="18 82" stroke-linecap="round"/>
            
        </svg></div>
    </div>
    <div id="app"></div>
    <script>
        (() => {
            const cover = document.getElementById('bd-start')
            const app = document.getElementById('app')
            // Splash is used on the home experience only; operations and order
            // details should be immediately usable after Vue renders.
            if (location.pathname !== '/') { cover.remove(); return }
            app.inert = true
            const timeout = setTimeout(reveal, 3500)
            function reveal() {
                clearTimeout(timeout)
                window.removeEventListener('bd:ready', reveal)
                app.inert = false
                cover.style.opacity = '0'
                cover.setAttribute('aria-hidden', 'true')
                setTimeout(() => cover.remove(), 360)
            }
            window.addEventListener('bd:ready', reveal)
        })()
    </script>
    <noscript><style>#bd-start{display:none}</style>Please enable JavaScript to browse Brother Deyb Timepieces.</noscript>
</body>
</html>
