@extends('layouts.master')

@section('title', 'Cranial Lens - Game Edukasi Anatomi Otak')

@section('content')
    {{-- Navigasi cepat --}}
    <nav class="cl-topbar" aria-label="Navigasi halaman">
        <a href="#beranda">Beranda</a>
        <a href="#tentang">Tentang</a>
        <a href="#download">Download</a>
        <a href="#tim">Tim</a>
    </nav>

    {{-- Bagian 1: Hero (mirip layar awal aplikasi) --}}
    <section id="beranda" class="cl-hero">
        <h1 class="cl-title">CRANIAL LENS</h1>
        <p class="cl-subtitle">
            Aplikasi game edukasi interaktif untuk mengenal struktur dan fungsi otak dengan cara yang seru dan ringan.
        </p>

        <div class="cl-brain-wrap">
            <img
                src="{{ asset('images/brain.png') }}"
                alt="Ilustrasi Otak Cranial Lens"
                class="cl-brain-img"
                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
            >
            <div class="cl-brain-fallback" aria-hidden="true">🧠</div>
        </div>

        <div class="cl-menu-stack">
            <a href="#tentang" class="cl-btn-yellow">TENTANG GAME</a>
            <a href="#download" class="cl-btn-yellow">DOWNLOAD</a>
            <a href="#tim" class="cl-btn-yellow">TIM</a>
        </div>
    </section>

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
                            <img
                                src="{{ asset('images/preview.png') }}"
                                alt="Tangkapan layar game Cranial Lens"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                            >
                            <div class="cl-preview-fallback">
                                <i class="bi bi-image fs-1 d-block mb-2"></i>
                                Simpan screenshot gameplay di <code>public/images/preview.png</code>
                            </div>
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
                    Unduh file APK berikut untuk mulai memainkan Cranial Lens di HP Android.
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
                                    <span class="cl-role-pill">Versi {{ $dl['version'] }}</span>
                                    <p class="small mb-0">{{ $dl['note'] }}</p>
                                </div>
                                <a
                                    href="{{ $dl['url'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="cl-btn-green w-100"
                                >
                                    <i class="bi bi-download"></i>
                                    {{ $dl['label'] }}
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Bagian 4: Orang yang Terlibat --}}
    <section id="tim" class="cl-section">
        <div class="cl-panel-navy">
            <div class="cl-panel-tab">Tim Cranial Lens</div>
            <div class="cl-panel-cream">
                <p class="text-center mb-4 fw-medium">
                    Berikut orang-orang yang terlibat dalam pengembangan game dan website Cranial Lens.
                </p>

                <div class="row g-3 justify-content-center">
                    @foreach ($team as $member)
                        <div class="col-sm-6 col-lg-3">
                            <div class="cl-inner-card">
                                <div class="cl-avatar">{{ $member['initials'] }}</div>
                                <h3 class="h6 fw-bold mb-1" style="color: var(--cl-text-navy);">{{ $member['name'] }}</h3>
                                <span class="cl-role-pill">{{ $member['role'] }}</span>
                                <p class="small mb-0">{{ $member['task'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <footer class="cl-footer-pill">
        &copy; {{ date('Y') }} Cranial Lens &middot; Dibuat oleh Tim Pengembang
    </footer>
@endsection