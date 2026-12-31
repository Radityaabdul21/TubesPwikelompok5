@extends('layouts.master')

@section('title', 'Cranial Lens - Game Edukasi Anatomi Otak')

@push('styles')
<style>
    @media (max-width: 575.98px) {
        #clTopbar {
            max-width: 100%;
            flex-wrap: wrap;
            justify-content: center;
        }
        #clTopbar .cl-topbar-links {
            min-width: 0;
            max-width: 100%;
            flex-wrap: wrap;
            justify-content: center;
        }
        #clTopbar .cl-topbar-links a,
        #clTopbar.is-scrolled .cl-topbar-links a {
            font-size: 0.875rem;
            padding: 0.5rem 0.65rem;
        }
        #clTopbar.is-scrolled .cl-topbar-brand {
            max-width: 100%;
            padding: 0.4rem 0.75rem;
        }
    }
</style>
@endpush
@section('content')
    {{-- Navigasi cepat --}}
    <nav class="cl-topbar" id="clTopbar" aria-label="Navigasi halaman">
        <a href="#beranda" class="cl-topbar-brand" aria-label="Cranial Lens">
            <img
                src="{{ asset('images/navbarbrand.png') }}"
                alt="Cranial Lens"
                draggable="false"
            >
        </a>

        <div class="cl-topbar-links">
            <a href="#beranda">Beranda</a>
            <a href="#tentang">Tentang</a>
            <a href="#download">Download</a>
            <a href="#tim">Tim</a>
        </div>
    </nav>
        

    {{-- Bagian 1: Hero Split + Animasi Otak Floating --}}
    <header id="beranda" class="cl-hero-split">
        <div class="row align-items-center g-5">
            {{-- Kolom Kiri: Teks & Tombol --}}
            <div class="col-lg-6 text-center text-lg-start">
                <span class="cl-hero-eyebrow">Boardgame Edukasi Otak</span>

                <h1 class="cl-hero-title">
                    CRANIAL<br>LENS
                </h1>

                <div class="mb-3">
                    <span class="cl-hero-subpill">Anatomi &amp; Fungsi Otak</span>
                </div>

                <p class="cl-hero-desc mx-auto mx-lg-0">
                    Kenali <strong>12 saraf kranial (CN I–XII)</strong> lewat Learn dan kartu AR.
                    Dalam pertandingan dua perangkat, setiap pemain mulai dengan <strong>6 atau 12 kartu UNO</strong>.
                </p>

                <div class="d-flex flex-wrap justify-content-center justify-content-lg-start gap-3 mt-4">
                    <a href="#tentang" class="cl-hero-btn-primary">
                        <i class="bi bi-controller"></i> Tentang Game
                    </a>
                    <a href="#download" class="cl-hero-btn-glass">
                        <i class="bi bi-download"></i> Download APK
                    </a>
                </div>
            </div>

            {{-- Kolom Kanan: Panggung Animasi Floating --}}
            {{-- Kolom Kanan: Panggung AR Scanner 3D --}}
            <div class="col-lg-6">
    <div class="lens-hero">
        {{-- Kiri atas: Kartu Marker Trigger AR --}}
<img
    src="{{ asset('images/cards/kartumarker.png') }}"
    alt="Kartu Marker AR Cranial Lens"
    class="lens-card-ar"
    draggable="false"
>

{{-- Kanan atas: 2 Kartu Angka ditumpuk kayak kipas --}}
<div class="lens-card-stack">
    <img
        src="{{ asset('images/cards/kartukuning.png') }}"
        alt="Kartu Permainan Kuning"
        class="lens-stack-item lens-stack-back"
        draggable="false"
    >
    <img
        src="{{ asset('images/cards/kartumerah.png') }}"
        alt="Kartu Permainan Merah"
        class="lens-stack-item lens-stack-front"
        draggable="false"
    >
</div>
        {{-- Kartu melayang di pinggir lensa --}}
        <div class="lens-float-card lens-float-tl">
            <i class="bi bi-suit-spade-fill text-warning"></i>
            <span>Mode 6 &amp; 12 Kartu</span>
        </div>

        <div class="lens-float-card lens-float-tr">
            <span class="lens-dot-live"></span>
            <span>3D Interactive</span>
        </div>

        {{-- Lensa Bulat + Garis Scan --}}
        <div class="lens-circle">
            <div class="lens-ring"></div>
            <div class="lens-scanline"></div>

            <model-viewer
                src="{{ asset('models/kraniallens.glb') }}"
                alt="Model 3D Otak dan 12 Saraf Kranial"
                auto-rotate
                auto-rotate-delay="0"
                rotation-per-second="18deg"
                camera-controls
                disable-zoom
                disable-pan
                interaction-prompt="none"
                shadow-intensity="0"
                exposure="0.85"
                touch-action="pan-y"
                class="lens-viewer">
            </model-viewer>
        </div>

        {{-- Badge bawah + petunjuk geser --}}
        <div class="lens-bottom-bar">
            <span class="lens-badge">AR SCANNER</span>
            <span class="lens-hint"><i class="bi bi-hand-index-thumb"></i> Geser 360°</span>
        </div>
    </div>
</div>
        </div> {{-- Penutup untuk <div class="row align-items-center g-5"> --}}
    </header>

    {{-- Bagian 2: Konten Tentang Game --}}
    <section id="tentang" class="cl-section">
        <div class="cl-panel-navy">
            <div class="cl-panel-tab">Tentang Game</div>
            <div class="cl-panel-cream">
                <div class="row align-items-center g-4 mb-4">
                    <div class="col-lg-6">
                        <h2 class="fw-bold mb-3" style="color: var(--cl-text-navy);">Kenalan dengan Cranial Lens</h2>
                        <p class="mb-3" style="line-height: 1.7;">
                            Cranial Lens dirancang agar pembelajaran mengenai otak terasa seperti bermain. Pemain bisa
                            mempelajari materi ringkas terlebih dahulu, lalu menguji pemahamannya lewat permainan
                            interaktif dengan papan skor.
                        </p>
                        <p class="mb-0 small fw-semibold" style="color: var(--cl-text-navy);">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            Cocok untuk belajar mandiri maupun presentasi kelas.
                        </p>
                    </div>
                    <div class="col-lg-6">
                        <div class="cl-preview-box">
                            @if (!empty($gameplayYoutubeId))
                                <div class="ratio ratio-16x9 rounded-4 overflow-hidden">
                                    <iframe
                                        src="https://www.youtube.com/embed/{{ $gameplayYoutubeId }}?autoplay=1&mute=1&loop=1&playlist={{ $gameplayYoutubeId }}&rel=0"
                                        title="Gameplay Preview Cranial Lens"
                                        loading="lazy"
                                        referrerpolicy="strict-origin-when-cross-origin"
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                        allowfullscreen
                                        style="border: 0;"
                                    ></iframe>
                                </div>
                            @elseif ($gameplayPreviewUrl)
                                <img src="{{ $gameplayPreviewUrl }}" alt="Gameplay Preview Cranial Lens" class="img-fluid rounded-4">
                            @else
                                {{-- Biarkan placeholder lama kalau sebelumnya ada blok @else --}}
                            @endif
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    @foreach ($features as $item)
                        <div class="col-md-4">
                            <div class="cl-inner-card">
                                <div class="cl-icon-badge">
                                    <i class="bi {{ $item['icon'] }}"></i>
                                </div>
                                <h3 class="h5 fw-bold mb-2" style="color: var(--cl-text-navy);">{{ $item['title'] }}</h3>
                                <p class="small mb-0">{{ $item['desc'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Bagian 3: Link Download --}}
    <section id="download" class="cl-section">
        <div class="cl-panel-navy">
            <div class="cl-panel-tab">Download Game</div>
            <div class="cl-panel-cream">
                <p class="text-center mb-4 fw-medium">
                    Unduh aplikasi di sini.
                </p>

                <div class="row g-4 justify-content-center">
                    @foreach ($downloads as $dl)
                        <div class="col-md-6">
                            <div class="cl-download-card">
                                <div>
                                    <div class="cl-icon-badge">
                                        <i class="bi {{ $dl['icon'] }}"></i>
                                    </div>
                                    <h3 class="h5 fw-bold mb-1" style="color: var(--cl-text-navy);">{{ $dl['platform'] }}</h3>
                                    <span class="cl-role-pill">{{ $dl['version'] ? 'Versi '. $dl['version'] : 'Belum dirilis' }}</span>
                                    <p class="small mb-0">{{ $dl['note'] }}</p>
                                </div>
                                @if ($dl['url'])
                                    <a href="{{ $dl['url'] }}" target="_blank" rel="noopener noreferrer" class="cl-btn-green w-100">
                                        <i class="bi bi-download"></i>{{ $dl['label'] }}
                                    </a>
                                @else
                                    <button type="button" class="cl-btn-green w-100" disabled aria-disabled="true">
                                        <i class="bi bi-clock-history"></i>Unduh di sini
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    @php
    /*
     * x, y, w, z = posisi & ukuran foto PNG (%)
     * tx, ty     = posisi kotak nama/peran di dalam panggung (%)
     * is_lead    = true untuk gaya khusus si orang besar di puncak
     */
    $anggota = [
        // Orang besar di belakang -> kotak melayang di atas kepala (tx: 50, ty: 94)
        // Mau pindah ke tengah dada hoodie? Ubah ty jadi 47
        [
            'id' => 1, 'nama' => 'Raditya Abdul Rafid', 'peran' => 'Project Lead, Frontend Game, API, UI Game',
            'foto' => 'anggota-1.png',
            'x' => 50, 'y' => 18, 'w' => 76, 'z' => 1,
            'tx' => 50, 'ty' => 94, 'is_lead' => true,
        ],

        // 5 orang depan (kotak di pinggang masing-masing)
        [
            'id' => 2, 'nama' => 'Jimmi Purba', 'peran' => 'Desain Boardgame & Ilustrasi, Frontend Website',
            'foto' => 'anggota-2.png',
            'x' => 14, 'y' => 0, 'w' => 22, 'z' => 2,
            'tx' => 14, 'ty' => 8, 'is_lead' => false,
        ],
        [
            'id' => 3, 'nama' => 'Tengku Fathsyamil Shahputra', 'peran' => 'Game Programmer, Backend Game, API, & Backend Website',
            'foto' => 'anggota-3.png',
            'x' => 32, 'y' => 0, 'w' => 23, 'z' => 3,
            'tx' => 32, 'ty' => 5, 'is_lead' => false,
        ],
        [
            'id' => 4, 'nama' => 'Faaris Muhammad Syafiq', 'peran' => '3D, Augmentasi Realitas, & Aset Visual',
            'foto' => 'anggota-4.png',
            'x' => 50, 'y' => 0, 'w' => 27, 'z' => 4,
            'tx' => 50, 'ty' => 2, 'is_lead' => false,
        ],
        [
            'id' => 5, 'nama' => 'Andika Ilham Inayah', 'peran' => 'Game Programmer, & Ide Konsep Permainan',
            'foto' => 'anggota-5.png',
            'x' => 68, 'y' => 0, 'w' => 23, 'z' => 3,
            'tx' => 68, 'ty' => 5, 'is_lead' => false,
        ],
        [
            'id' => 6, 'nama' => 'Farris Hadrian Sancoko', 'peran' => 'Frontend Website, & Audio Engineer',
            'foto' => 'anggota-6.png',
            'x' => 86, 'y' => 0, 'w' => 22, 'z' => 2,
            'tx' => 86, 'ty' => 8, 'is_lead' => false,
        ],
    ];
@endphp

<section id="tim" class="cl-team-full cl-team-wrap">
    <!-- Layer hiasan background (aman, tidak bisa diklik & tidak bikin scrollbar) -->
    <div class="cl-team-bg" aria-hidden="true">
        <div class="cl-team-glow"></div>
        <div class="cl-team-ring"></div>
        <div class="cl-team-ring is-outer"></div>
        <div class="cl-team-watermark">KELOMPOK 5</div>
        <span class="cl-team-spark s1">✦</span>
        <span class="cl-team-spark s2">✦</span>
        <span class="cl-team-spark s3">•</span>
    </div>

    <div id="clTeamWrap" class="cl-team-wrap-inner">
        <div class="cl-team-heading">
            <h2>Tim Pengembang</h2>
            <p>Orang-orang di balik game dan website Cranial Lens.</p>
        </div>

        <div class="cl-team-inner">
            <!-- Layer foto PNG -->
            <div class="cl-team-stage">
                @foreach ($anggota as $m)
                    <img
                        src="{{ asset('images/team/' . $m['foto']) }}"
                        alt="{{ $m['nama'] }} - {{ $m['peran'] }}"
                        class="cl-member-cutout"
                        data-member="{{ $m['id'] }}"
                        draggable="false"
                        style="--x: {{ $m['x'] }}%; --y: {{ $m['y'] }}%; --w: {{ $m['w'] }}%; --z: {{ $m['z'] }};"
                    >
                @endforeach
            </div>

            <!-- Layer kotak nama & peran (desktop: nempel di pinggang/atas kepala, HP: otomatis jadi grid) -->
            <div class="cl-team-tags">
                @foreach ($anggota as $m)
                    <div
                        class="cl-member-tag {{ $m['is_lead'] ? 'is-lead' : '' }}"
                        data-member="{{ $m['id'] }}"
                        style="--tx: {{ $m['tx'] }}%; --ty: {{ $m['ty'] }}%;"
                    >
                        <div class="cl-tag-name">{{ $m['nama'] }}</div>
                        <span class="cl-tag-role">{{ $m['peran'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

    <footer class="cl-footer-pill">
        &copy; {{ date('Y') }} Cranial Lens &middot; Kelompok 5
    </footer>
@endsection
