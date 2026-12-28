@extends('layouts.master')

@section('title', 'Admin Panel - Cranial Lens')

@section('content')
    {{-- Navigasi frosted glass --}}
    <nav class="cl-topbar" aria-label="Navigasi admin">
        <a href="{{ route('home') }}"><i class="bi bi-house-fill me-1"></i>Beranda</a>
        <a href="#sesi">Data Match</a>
        <a href="#materi">Kartu Materi</a>
        <a href="#soal">Bank Soal</a>
    </nav>

    {{-- Header halaman admin --}}
    <header class="cl-admin-header">
        <h1 class="cl-title mb-2">PANEL ADMIN</h1>
        <p class="cl-subtitle mx-auto mb-0">
            Pantau nama Player 1 &amp; Player 2, total skor, mode kartu (6 / 12), timer, kartu materi, serta status WIN / LOSE.
        </p>
    </header>

    {{-- Panel 1: Riwayat Pertandingan & Kontrol Sesi --}}
    <section id="sesi" class="cl-section">
        <div class="cl-panel-navy">
            <div class="cl-panel-tab">Data Pertandingan</div>
            <div class="cl-panel-cream">

                {{-- Ringkasan angka --}}
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3">
                        <div class="cl-stat-card">
                            <div class="cl-stat-value" id="statTotal">0</div>
                            <div class="cl-stat-label">Total Sesi</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="cl-stat-card">
                            <div class="cl-stat-value" id="statMode6">0</div>
                            <div class="cl-stat-label">Mode 6 Kartu</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="cl-stat-card">
                            <div class="cl-stat-value" id="statMode12">0</div>
                            <div class="cl-stat-label">Mode 12 Kartu</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="cl-stat-card">
                            <div class="cl-stat-value">{{ count($kartuMateri) }}</div>
                            <div class="cl-stat-label">Bank Kartu Materi</div>
                        </div>
                    </div>
                </div>

                {{-- Bar kontrol: filter kartu 6/12, cari nama, tombol tambah --}}
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <button type="button" class="cl-filter-pill active" data-filter="all">Semua</button>
                        <button type="button" class="cl-filter-pill" data-filter="6">6 Kartu</button>
                        <button type="button" class="cl-filter-pill" data-filter="12">12 Kartu</button>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="position-relative">
                            <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                            <input
                                type="text"
                                id="searchPlayer"
                                class="cl-search-input"
                                placeholder="Cari nama player..."
                            >
                        </div>
                        <button
                            type="button"
                            class="cl-btn-green py-2 px-3"
                            style="min-height: 42px; font-size: 0.95rem;"
                            data-bs-toggle="modal"
                            data-bs-target="#addMatchModal"
                        >
                            <i class="bi bi-plus-circle-fill"></i>
                            Tambah Sesi
                        </button>
                    </div>
                </div>

                {{-- Tabel data pertandingan --}}
                <div class="cl-table-wrap">
                    <div class="table-responsive">
                        <table class="table cl-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Player 1 &amp; Skor</th>
                                    <th>Player 2 &amp; Skor</th>
                                    <th class="text-center">Kartu</th>
                                    <th class="text-center">Timer</th>
                                    <th>Kartu Materi</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="matchTableBody"></tbody>
                        </table>
                    </div>
                </div>

                <p class="small text-center mt-3 mb-0 opacity-75">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    Data di atas masih simulasi lokal di frontend; perubahan dari tombol Tambah/Hapus akan kembali ke awal saat halaman di-refresh sebelum disambungkan ke database/API.
                </p>
            </div>
        </div>
    </section>

    {{-- Panel 2: Bank Kartu Materi (Set 6 & Set 12) --}}
    <section id="materi" class="cl-section">
        <div class="cl-panel-navy">
            <div class="cl-panel-tab">Kartu Materi</div>
            <div class="cl-panel-cream">
                <p class="text-center mb-4 fw-medium">
                    Daftar kartu materi anatomi otak. Mode <strong>6 Kartu</strong> menggunakan 6 kartu inti, sedangkan mode <strong>12 Kartu</strong> memuat seluruh kartu.
                </p>

                <div class="row g-3">
                    @foreach ($kartuMateri as $index => $card)
                        <div class="col-sm-6 col-lg-4">
                            <div class="cl-materi-card {{ $card['set'] === '12' ? 'is-extra' : '' }}">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <span class="cl-role-pill mb-0">#{{ $index + 1 }} &middot; {{ $card['category'] }}</span>
                                    <span class="{{ $card['set'] === '12' ? 'cl-mode-12' : 'cl-mode-6' }}">
                                        {{ $card['set'] === '12' ? 'Set 12' : 'Set 6 & 12' }}
                                    </span>
                                </div>
                                <h3 class="h6 fw-bold mb-1" style="color: var(--cl-text-navy);">{{ $card['name'] }}</h3>
                                <p class="small mb-0" style="color: var(--cl-text-body); line-height: 1.5;">
                                    {{ $card['desc'] }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section id="soal" class="cl-section">
        <div class="cl-panel-navy">
            <div class="cl-panel-tab">Bank Soal Kuis</div>
            <div class="cl-panel-cream">
                @if (session('success'))
                    <div class="alert alert-success" role="status">{{ session('success') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <p class="fw-semibold mb-1">Periksa kembali data soal:</p>
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <p class="text-center mb-4 fw-medium">
                    Tambahkan pertanyaan pilihan ganda di sini. Soal akan tersimpan di database dan dapat diambil Unity melalui endpoint <code>GET /api/cards</code>.
                </p>

                <form method="POST" action="{{ route('admin.questions.store') }}" class="cl-materi-card mb-4">
                    @csrf
                    <h2 class="h5 fw-bold mb-3">Tambah Soal</h2>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="kode_saraf" class="form-label fw-semibold">Kode saraf</label>
                            <input
                                type="text"
                                id="kode_saraf"
                                name="kode_saraf"
                                class="form-control rounded-3 bg-light @error('kode_saraf') is-invalid @enderror"
                                value="{{ old('kode_saraf') }}"
                                placeholder="Otomatis dari pilihan saraf"
                                readonly
                            >
                            @error('kode_saraf')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-8">
                            <label for="nama_saraf" class="form-label fw-semibold">Nama saraf / materi</label>
                            <select
                                id="nama_saraf"
                                name="nama_saraf"
                                class="form-select rounded-3 @error('nama_saraf') is-invalid @enderror"
                                required
                            >
                                <option value="">Pilih cranial nerve (1–12)</option>
                                @foreach ($cranialNerves as $code => $name)
                                    <option
                                        value="{{ $name }}"
                                        data-code="{{ $code }}"
                                        @selected(old('nama_saraf') === $name)
                                    >
                                        {{ $code }} - {{ $name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('nama_saraf')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="pertanyaan" class="form-label fw-semibold">Pertanyaan</label>
                            <textarea
                                id="pertanyaan"
                                name="pertanyaan"
                                class="form-control rounded-3 @error('pertanyaan') is-invalid @enderror"
                                rows="3"
                                placeholder="Tulis pertanyaan kuis..."
                                required
                            >{{ old('pertanyaan') }}</textarea>
                            @error('pertanyaan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        @foreach (['a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D'] as $key => $label)
                            <div class="col-md-6">
                                <label for="pilihan_{{ $key }}" class="form-label fw-semibold">Pilihan {{ $label }}</label>
                                <input
                                    type="text"
                                    id="pilihan_{{ $key }}"
                                    name="pilihan_{{ $key }}"
                                    class="form-control rounded-3 @error('pilihan_'.$key) is-invalid @enderror"
                                    value="{{ old('pilihan_'.$key) }}"
                                    maxlength="255"
                                    required
                                >
                                @error('pilihan_'.$key)<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        @endforeach

                        <div class="col-md-8">
                            <label for="jawaban_benar" class="form-label fw-semibold">Jawaban benar</label>
                            <select
                                id="jawaban_benar"
                                name="jawaban_benar"
                                class="form-select rounded-3 @error('jawaban_benar') is-invalid @enderror"
                                required
                            >
                                <option value="">Pilih jawaban yang benar</option>
                                @foreach (['a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D'] as $key => $label)
                                    <option value="{{ $key }}" @selected(old('jawaban_benar') === $key)>Pilihan {{ $label }}</option>
                                @endforeach
                            </select>
                            @error('jawaban_benar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="poin" class="form-label fw-semibold">Poin</label>
                            <input
                                type="number"
                                id="poin"
                                name="poin"
                                class="form-control rounded-3 @error('poin') is-invalid @enderror"
                                value="{{ old('poin', 10) }}"
                                min="0"
                                required
                            >
                            @error('poin')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="text-end mt-3">
                        <button type="submit" class="cl-btn-green py-2 px-4">
                            <i class="bi bi-plus-circle-fill"></i> Simpan Soal
                        </button>
                    </div>
                </form>

                <h2 class="h5 fw-bold mb-3">Soal Tersimpan (terbaru 50)</h2>
                <div class="cl-table-wrap">
                    <div class="table-responsive">
                        <table class="table cl-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Materi</th>
                                    <th>Pertanyaan &amp; pilihan</th>
                                    <th>Jawaban benar</th>
                                    <th class="text-center">Poin</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($questions as $question)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            <strong>{{ $question->kode_saraf }}</strong><br>
                                            <span>{{ $question->nama_saraf }}</span>
                                        </td>
                                        <td>
                                            <div class="fw-semibold mb-2">{{ $question->pertanyaan }}</div>
                                            <ol type="A" class="mb-0 ps-3">
                                                @foreach (['pilihan_a', 'pilihan_b', 'pilihan_c', 'pilihan_d'] as $option)
                                                    <li>{{ $question->{$option} }}</li>
                                                @endforeach
                                            </ol>
                                        </td>
                                        <td>{{ $question->jawaban_benar }}</td>
                                        <td class="text-center">{{ $question->poin }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">
                                            Belum ada soal. Isi form di atas untuk menambahkan soal pertama.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="cl-footer-pill">
        &copy; {{ date('Y') }} Cranial Lens &middot; Halaman Admin
    </footer>

    {{-- Modal: Detail Sesi & Kartu Materi --}}
    <div class="modal fade cl-modal-navy" id="matchDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-trophy-fill text-warning me-2"></i>Detail Pertandingan
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4" id="matchDetailBody"></div>
            </div>
        </div>
    </div>

    {{-- Modal: Tambah Sesi (Simulasi Form Admin) --}}
    <div class="modal fade cl-modal-navy" id="addMatchModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-plus-circle-fill text-warning me-2"></i>Tambah Data Pertandingan
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form id="addMatchForm">
                    <div class="modal-body p-4">
                        <div class="row g-3 mb-3">
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">Nama Player 1</label>
                                <input type="text" id="inputP1Name" class="form-control rounded-3" placeholder="Contoh: Raka" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Skor Player 1</label>
                                <input type="number" id="inputP1Score" class="form-control rounded-3" min="0" value="100" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">Nama Player 2</label>
                                <input type="text" id="inputP2Name" class="form-control rounded-3" placeholder="Contoh: Bima" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Skor Player 2</label>
                                <input type="number" id="inputP2Score" class="form-control rounded-3" min="0" value="80" required>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold d-block">Pemilihan Kartu</label>
                                <div class="d-flex gap-2">
                                    <input type="radio" class="btn-check" name="cardMode" id="modeCard6" value="6" checked>
                                    <label class="btn btn-outline-primary rounded-pill fw-semibold px-4" for="modeCard6">6 Kartu</label>

                                    <input type="radio" class="btn-check" name="cardMode" id="modeCard12" value="12">
                                    <label class="btn btn-outline-primary rounded-pill fw-semibold px-4" for="modeCard12">12 Kartu</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Timer (Menit:Detik)</label>
                                <input
                                    type="text"
                                    id="inputTimer"
                                    class="form-control rounded-3"
                                    placeholder="02:15"
                                    value="02:00"
                                    pattern="^\d{2}:\d{2}$"
                                    required
                                >
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-semibold d-block">Kartu Materi yang Dimainkan</label>
                            <div class="row g-2" id="materialCheckList">
                                @foreach ($kartuMateri as $index => $card)
                                    <div class="col-6 col-md-4">
                                        <div class="form-check">
                                            <input
                                                class="form-check-input materi-check"
                                                type="checkbox"
                                                value="{{ $card['name'] }}"
                                                id="materiCheck{{ $card['id'] }}"
                                                data-index="{{ $index }}"
                                                {{ $index < 6 ? 'checked' : '' }}
                                            >
                                            <label class="form-check-label small" for="materiCheck{{ $card['id'] }}">
                                                {{ $card['name'] }}
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="alert alert-light border mt-3 mb-0 small">
                            Status <strong>WIN</strong>, <strong>LOSE</strong>, atau <strong>DRAW</strong> otomatis ditentukan dari perbandingan total skor Player 1 dan Player 2.
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0 px-4 pb-4">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="cl-btn-green py-2 px-4" style="min-height: 44px; font-size: 1rem;">
                            <i class="bi bi-check-circle-fill"></i> Simpan Sesi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    let matchesData = @json($matches);
    let activeFilter = 'all';

    function esc(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function getStatus(scoreA, scoreB) {
        if (scoreA > scoreB) {
            return { cls: 'cl-badge-win', icon: 'bi-trophy-fill', label: 'WIN' };
        }
        if (scoreA < scoreB) {
            return { cls: 'cl-badge-lose', icon: 'bi-x-circle-fill', label: 'LOSE' };
        }
        return { cls: 'cl-badge-draw', icon: 'bi-dash-circle-fill', label: 'DRAW' };
    }

    function updateStats() {
        document.getElementById('statTotal').textContent = matchesData.length;
        document.getElementById('statMode6').textContent = matchesData.filter(m => Number(m.cards) === 6).length;
        document.getElementById('statMode12').textContent = matchesData.filter(m => Number(m.cards) === 12).length;
    }

    function renderTable() {
        const tbody = document.getElementById('matchTableBody');
        const keyword = document.getElementById('searchPlayer').value.trim().toLowerCase();

        const filtered = matchesData.filter(m => {
            const passMode = activeFilter === 'all' || String(m.cards) === activeFilter;
            const passName = !keyword
                || m.player1.toLowerCase().includes(keyword)
                || m.player2.toLowerCase().includes(keyword);
            return passMode && passName;
        });

        updateStats();

        if (filtered.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center py-4 text-muted">
                        Belum ada data pertandingan yang cocok dengan filter ini.
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = filtered.map((m, i) => {
            const st1 = getStatus(m.score1, m.score2);
            const st2 = getStatus(m.score2, m.score1);
            const modeClass = Number(m.cards) === 12 ? 'cl-mode-12' : 'cl-mode-6';
            const previewChips = m.materials.slice(0, 2)
                .map(name => `<span class="cl-materi-chip">${esc(name)}</span>`)
                .join(' ');
            const extraCount = m.materials.length > 2
                ? `<span class="cl-materi-chip">+${m.materials.length - 2} lainnya</span>`
                : '';

            return `
                <tr>
                    <td class="fw-semibold">${i + 1}</td>
                    <td>
                        <div class="fw-bold">${esc(m.player1)}</div>
                        <div class="d-flex align-items-center gap-2 mt-1">
                            <span class="cl-score-num">${Number(m.score1)} pts</span>
                            <span class="${st1.cls}"><i class="bi ${st1.icon}"></i>${st1.label}</span>
                        </div>
                    </td>
                    <td>
                        <div class="fw-bold">${esc(m.player2)}</div>
                        <div class="d-flex align-items-center gap-2 mt-1">
                            <span class="cl-score-num">${Number(m.score2)} pts</span>
                            <span class="${st2.cls}"><i class="bi ${st2.icon}"></i>${st2.label}</span>
                        </div>
                    </td>
                    <td class="text-center">
                        <span class="${modeClass}"><i class="bi bi-grid-3x3-gap-fill"></i>${Number(m.cards)} Kartu</span>
                    </td>
                    <td class="text-center">
                        <span class="cl-timer-pill"><i class="bi bi-stopwatch-fill"></i>${esc(m.timer)}</span>
                    </td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">${previewChips}${extraCount}</div>
                    </td>
                    <td class="text-center text-nowrap">
                        <button type="button" class="cl-btn-mini cl-btn-detail me-1" onclick="showMatchDetail(${m.id})" title="Detail">
                            <i class="bi bi-eye-fill"></i>
                        </button>
                        <button type="button" class="cl-btn-mini cl-btn-delete" onclick="deleteMatch(${m.id})" title="Hapus">
                            <i class="bi bi-trash-fill"></i>
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    function showMatchDetail(id) {
        const m = matchesData.find(item => item.id === id);
        if (!m) return;

        const st1 = getStatus(m.score1, m.score2);
        const st2 = getStatus(m.score2, m.score1);
        const modeClass = Number(m.cards) === 12 ? 'cl-mode-12' : 'cl-mode-6';

        const materiList = m.materials
            .map(name => `<span class="cl-materi-chip py-1 px-3">${esc(name)}</span>`)
            .join('');

        document.getElementById('matchDetailBody').innerHTML = `
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <span class="small fw-semibold"><i class="bi bi-calendar3 me-1"></i>${esc(m.date)}</span>
                <div class="d-flex gap-2">
                    <span class="${modeClass}"><i class="bi bi-grid-3x3-gap-fill"></i>${Number(m.cards)} Kartu</span>
                    <span class="cl-timer-pill"><i class="bi bi-stopwatch-fill"></i>${esc(m.timer)}</span>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="cl-inner-card">
                        <div class="small fw-semibold text-muted mb-1">Player 1</div>
                        <h4 class="fw-bold mb-2">${esc(m.player1)}</h4>
                        <div class="cl-stat-value mb-2">${Number(m.score1)} <span class="fs-6 fw-semibold">pts</span></div>
                        <span class="${st1.cls} fs-6 px-3 py-1"><i class="bi ${st1.icon}"></i>${st1.label}</span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="cl-inner-card">
                        <div class="small fw-semibold text-muted mb-1">Player 2</div>
                        <h4 class="fw-bold mb-2">${esc(m.player2)}</h4>
                        <div class="cl-stat-value mb-2">${Number(m.score2)} <span class="fs-6 fw-semibold">pts</span></div>
                        <span class="${st2.cls} fs-6 px-3 py-1"><i class="bi ${st2.icon}"></i>${st2.label}</span>
                    </div>
                </div>
            </div>

            <div class="cl-inner-card text-start">
                <h6 class="fw-bold mb-2"><i class="bi bi-journal-bookmark-fill me-1"></i>Kartu Materi (${m.materials.length})</h6>
                <div class="d-flex flex-wrap gap-2">${materiList}</div>
            </div>
        `;

        bootstrap.Modal.getOrCreateInstance(document.getElementById('matchDetailModal')).show();
    }

    function deleteMatch(id) {
        if (!confirm('Hapus data pertandingan ini dari tampilan?')) return;
        matchesData = matchesData.filter(item => item.id !== id);
        renderTable();
    }

    // Filter mode kartu 6 / 12
    document.querySelectorAll('.cl-filter-pill').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.cl-filter-pill').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            activeFilter = btn.dataset.filter;
            renderTable();
        });
    });

    // Pencarian nama pemain
    document.getElementById('searchPlayer').addEventListener('input', renderTable);

    // Otomatis centang 6 atau 12 kartu materi di modal tambah
    function syncMaterialCheckboxes(count) {
        document.querySelectorAll('.materi-check').forEach(cb => {
            cb.checked = Number(cb.dataset.index) < count;
        });
    }
    document.getElementById('modeCard6').addEventListener('change', () => syncMaterialCheckboxes(6));
    document.getElementById('modeCard12').addEventListener('change', () => syncMaterialCheckboxes(12));

    // Simpan sesi simulasi ke tabel
    document.getElementById('addMatchForm').addEventListener('submit', function (e) {
        e.preventDefault();

        const selectedMaterials = Array.from(document.querySelectorAll('.materi-check:checked'))
            .map(cb => cb.value);

        if (selectedMaterials.length === 0) {
            alert('Pilih minimal 1 kartu materi.');
            return;
        }

        const nextId = matchesData.length ? Math.max(...matchesData.map(m => m.id)) + 1 : 1;
        const cardMode = Number(document.querySelector('input[name="cardMode"]:checked').value);
        const today = new Date().toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

        matchesData.unshift({
            id: nextId,
            date: today,
            player1: document.getElementById('inputP1Name').value.trim(),
            score1: Number(document.getElementById('inputP1Score').value) || 0,
            player2: document.getElementById('inputP2Name').value.trim(),
            score2: Number(document.getElementById('inputP2Score').value) || 0,
            cards: cardMode,
            timer: document.getElementById('inputTimer').value.trim(),
            materials: selectedMaterials,
        });

        this.reset();
        syncMaterialCheckboxes(6);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('addMatchModal')).hide();
        renderTable();
    });

    function syncCranialNerveCode() {
        const namaSelect = document.getElementById('nama_saraf');
        const kodeInput = document.getElementById('kode_saraf');
        if (!namaSelect || !kodeInput) return;

        const selected = namaSelect.options[namaSelect.selectedIndex];
        kodeInput.value = selected ? (selected.dataset.code || '') : '';
    }

    const namaSarafSelect = document.getElementById('nama_saraf');
    if (namaSarafSelect) {
        namaSarafSelect.addEventListener('change', syncCranialNerveCode);
    }

    document.addEventListener('DOMContentLoaded', () => {
        renderTable();
        syncCranialNerveCode();
    });
</script>
@endpush