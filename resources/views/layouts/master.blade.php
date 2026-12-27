<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CranialLens')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/cranial.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="cl-canvas">

    {{-- Dekorasi gelembung sudut atas --}}
    <div class="cl-bubble cl-bubble-tl-1"></div>
    <div class="cl-bubble cl-bubble-tl-2"></div>
    <div class="cl-bubble cl-bubble-tr-1"></div>
    <div class="cl-bubble cl-bubble-tr-2"></div>
    <div class="cl-bubble cl-bubble-tr-3"></div>

    <main class="cl-stage">
        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')

    <script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/4.4.0/model-viewer.min.js"></script>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const topbar = document.getElementById('clTopbar');
        const hero = document.getElementById('beranda');
        if (!topbar || !hero) return;

        const updateTopbar = () => {
            const triggerPoint = hero.offsetHeight * 0.65;
            topbar.classList.toggle('is-scrolled', window.scrollY > triggerPoint);
        };

        window.addEventListener('scroll', updateTopbar, { passive: true });
        updateTopbar();
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (!('IntersectionObserver' in window)) return;

        const revealTargets = document.querySelectorAll(
            '.cl-section, .cl-team-heading, .cl-footer-pill'
        );
        const teamInner = document.querySelector('.cl-team-inner');

        revealTargets.forEach((el) => el.classList.add('cl-reveal'));
        if (teamInner) teamInner.classList.add('cl-team-ready');

        const observer = new IntersectionObserver(
            (entries, obs) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    entry.target.classList.add('is-inview');
                    obs.unobserve(entry.target); // animasi cukup 1x biar rapi pas scroll naik-turun
                });
            },
            {
                threshold: 0.1,
                rootMargin: '0px',
            }
        );

        requestAnimationFrame(() => {
            revealTargets.forEach((el) => observer.observe(el));
            if (teamInner) observer.observe(teamInner);
        });
    });
</script>

</body>
</html>