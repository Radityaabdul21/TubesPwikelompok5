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

        const revealTargets = Array.from(document.querySelectorAll(
            '.cl-section, .cl-team-heading, .cl-footer-pill'
        ));
        const teamInner = document.querySelector('.cl-team-inner');

        const getHashTarget = () => {
            if (!window.location.hash) return null;
            try {
                return document.getElementById(decodeURIComponent(window.location.hash.slice(1)));
            } catch {
                return null;
            }
        };

        const revealNow = (el) => {
            if (el) el.classList.add('is-inview');
        };

        revealTargets.forEach((el) => el.classList.add('cl-reveal'));
        if (teamInner) teamInner.classList.add('cl-team-ready');

        const observer = new IntersectionObserver(
            (entries, obs) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    revealNow(entry.target);
                    obs.unobserve(entry.target); // animasi cukup 1x biar rapi pas scroll naik-turun
                });
            },
            {
                threshold: 0,
                rootMargin: '0px',
            }
        );

        const revealVisibleOrHashed = () => {
            const hashTarget = getHashTarget();
            const viewportHeight = window.innerHeight || document.documentElement.clientHeight;

            revealTargets.forEach((el) => {
                const alreadyPassedOrVisible = el.getBoundingClientRect().top < viewportHeight;
                if (el === hashTarget || alreadyPassedOrVisible) {
                    revealNow(el);
                    observer.unobserve(el);
                } else {
                    observer.observe(el);
                }
            });

            if (teamInner) {
                const teamVisible = teamInner.getBoundingClientRect().top < viewportHeight;
                if (teamVisible || (hashTarget && (hashTarget === teamInner || hashTarget.contains(teamInner)))) {
                    revealNow(teamInner);
                    observer.unobserve(teamInner);
                } else {
                    observer.observe(teamInner);
                }
            }
        };

        requestAnimationFrame(revealVisibleOrHashed);
        window.addEventListener('hashchange', () => {
            const target = getHashTarget();
            if (!target) return;
            if (target.classList.contains('cl-reveal') || target.classList.contains('cl-team-ready')) {
                revealNow(target);
                observer.unobserve(target);
            }
            target.querySelectorAll('.cl-reveal, .cl-team-ready').forEach((child) => {
                revealNow(child);
                observer.unobserve(child);
            });
        });
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Hanya menyasar link di navbar dan tombol hero (aman kalau master dipakai halaman /admin)
        document.querySelectorAll('#clTopbar a[href^="#"], .cl-hero-split a[href^="#"]').forEach((link) => {
            link.addEventListener('click', (e) => {
                const targetId = link.getAttribute('href');
                if (!targetId || targetId === '#') return;

                const targetEl = document.querySelector(targetId);
                if (!targetEl) return;

                e.preventDefault(); // Mencegah #beranda / #tentang tertulis di URL bar

                if (targetId === '#beranda') {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else {
                    targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }

                // Bersihkan kalau sebelumnya sudah terlanjur ada # di URL bar
                if (window.location.hash) {
                    history.replaceState(null, '', window.location.pathname + window.location.search);
                }
            });
        });

        // Bersihkan #beranda saat halaman dibuka langsung / di-refresh dengan #beranda
        if (window.location.hash === '#beranda') {
            history.replaceState(null, '', window.location.pathname + window.location.search);
        }
    });
</script>

</body>
</html>