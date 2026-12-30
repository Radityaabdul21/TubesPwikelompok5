@extends('layouts.master')

@section('title', 'Admin Panel - Cranial Lens')

@section('content')
    {{-- Navigasi frosted glass --}}
    <nav class="cl-topbar" aria-label="Navigasi admin">
        <a href="{{ route('home') }}"><i class="bi bi-house-fill me-1"></i>Beranda</a>
        <a href="#sesi">Data Match</a>
        <a href="#materi">Kartu Materi</a>
        <a href="#soal">Bank Soal</a>
        <form method="POST" action="{{ route('admin.logout') }}" class="d-inline">
            @csrf
            <button
                type="submit"
                class="btn btn-link text-white text-decoration-none fw-semibold px-3 py-1 rounded-pill"
                style="font-size: 0.95rem;"
            >
                <i class="bi bi-box-arrow-right me-1"></i>Keluar
            </button>
        </form>
    </nav>

    {{-- Header halaman admin --}}
    <header class="cl-admin-header">
        <h1 class="cl-title mb-2">PANEL ADMIN</h1>
        <p class="cl-subtitle mx-auto mb-0">
            Pantau hasil pertandingan yang tersimpan di server dan kelola bank soal serta materi.
        </p>
    </header>

    {{-- Panel 1: Riwayat pertandingan server, hanya-baca --}}
    <section id="sesi" class="cl-section">
        <div class="cl-panel-navy">
            <div class="cl-panel-tab">Data Pertandingan</div>
            <div class="cl-panel-cream">
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-4">
                        <div class="cl-stat-card">
                            <div class="cl-stat-value" id="statTotal">{{ $matches->total() }}</div>
                            <div class="cl-stat-label">Hasil Tersimpan</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="cl-stat-card">
                            <div class="cl-stat-value">{{ $drawCount }}</div>
                            <div class="cl-stat-label">Hasil Seri</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="cl-stat-card">
                            <div class="cl-stat-value" id="statShown">{{ $matches->count() }}</div>
                            <div class="cl-stat-label">Terlihat di Halaman Ini</div>
                        </div>
                    </div>
                </div>

                @if (session('leaderboard_success'))
                    <div class="alert alert-success" role="status">{{ session('leaderboard_success') }}</div>
                @endif

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                    <span class="cl-role-pill mb-0"><i class="bi bi-lock-fill me-1"></i>Riwayat hanya-baca</span>
                    @if ($leaderboardClearAvailable)
                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#clearLeaderboardModal">
                            Kosongkan Leaderboard
                        </button>
                    @endif
                    <div class="position-relative">
                        <label for="searchPlayer" class="visually-hidden">Cari nama pemain di halaman ini</label>
                        <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                        <input type="search" id="searchPlayer" class="cl-search-input" placeholder="Cari nama di halaman ini...">
                    </div>
                </div>

                <div class="cl-table-wrap">
                    <div class="table-responsive">
                        <table class="table cl-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Pemain 1 &amp; Skor</th>
                                    <th>Pemain 2 &amp; Skor</th>
                                    <th class="text-center">Durasi</th>
                                    <th class="text-center">Detail</th>
                                </tr>
                            </thead>
                            <tbody id="matchTableBody">
                                @forelse ($matches as $index => $match)
                                    <tr data-match-row data-search="{{ $match['players'][0]['name'].' '.$match['players'][1]['name'] }}">
                                        <td class="fw-semibold">{{ $matches->firstItem() + $index }}</td>
                                        @foreach ($match['players'] as $player)
                                            <td>
                                                <div class="fw-bold">{{ $player['name'] }}</div>
                                                <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                                    <span class="cl-score-num">{{ $player['score'] ?? '—' }}{{ $player['score'] !== null ? ' pts' : '' }}</span>
                                                    <span class="{{ match ($player['outcome']) { 'Menang' => 'cl-badge-win', 'Kalah' => 'cl-badge-lose', default => 'cl-badge-draw' } }}">{{ $player['outcome'] }}</span>
                                                </div>
                                            </td>
                                        @endforeach
                                        <td class="text-center">{{ $match['duration'] ?? 'Belum tercatat' }}</td>
                                        <td class="text-center">
                                            <button type="button" class="cl-btn-mini cl-btn-detail" data-match-template="match-detail-{{ $match['id'] }}" aria-label="Lihat detail pertandingan">
                                                <i class="bi bi-eye-fill"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada hasil pertandingan tersimpan.</td></tr>
                                @endforelse
                                <tr id="matchSearchEmpty" hidden><td colspan="5" class="text-center py-4 text-muted">Tidak ada nama yang cocok di halaman ini.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-3">{{ $matches->onEachSide(1)->links('pagination::bootstrap-5') }}</div>

                @foreach ($matches as $match)
                    <template id="match-detail-{{ $match['id'] }}">
                        <p class="small mb-2"><i class="bi bi-calendar3 me-1"></i>Tercatat: {{ $match['recorded_at'] }}</p>
                        <p class="small text-break mb-3">ID: {{ $match['id'] }} &middot; Pertandingan ke-{{ $match['match_index'] }}</p>
                        <p class="mb-3"><strong>Durasi pertandingan:</strong> {{ $match['duration'] ?? 'Belum tercatat' }}</p>
                        <div class="row g-3 mb-3">
                            @foreach ($match['players'] as $player)
                                <div class="col-md-6">
                                    <div class="cl-inner-card">
                                        <h4 class="h6 fw-bold text-break">{{ $player['name'] }}</h4>
                                        <div class="cl-stat-value">{{ $player['score'] ?? '—' }}{{ $player['score'] !== null ? ' pts' : '' }}</div>
                                        <span>{{ $player['outcome'] }}</span>
                                        <h5 class="h6 fw-bold mt-3">Materi yang dipindai</h5>
                                        @if ($player['scan_markers'] === null)
                                            <p class="small text-muted mb-0">Belum tercatat</p>
                                        @elseif ($player['scan_markers'] === [])
                                            <p class="small text-muted mb-0">Tidak memindai kartu.</p>
                                        @else
                                            <ol class="small mb-0 ps-3">
                                                @foreach ($player['scan_markers'] as $marker)
                                                    <li>{{ $marker }} &middot; {{ $cranialNerves[$marker] }}</li>
                                                @endforeach
                                            </ol>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </template>
                @endforeach
            </div>
        </div>
    </section>

    @if ($leaderboardClearAvailable)
        <div class="modal fade" id="clearLeaderboardModal" tabindex="-1" aria-labelledby="clearLeaderboardTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('admin.leaderboard.clear') }}" class="modal-content">
                    @csrf
                    @method('DELETE')
                    <div class="modal-header">
                        <h2 id="clearLeaderboardTitle" class="modal-title h5">Kosongkan Leaderboard?</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        Skor lama tidak lagi tampil di leaderboard publik, termasuk di Unity.
                        Riwayat pertandingan tetap tersimpan dan skor pertandingan baru tetap masuk.
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Kosongkan Leaderboard</button>
                    </div>
                </form>
            </div>
        </div>
    @endif


    {{-- Panel 2: Kartu Materi CN I–XII --}}
    <section id="materi" class="cl-section">
        <div class="cl-panel-navy">
            <h2 class="cl-panel-tab mb-0">Kartu Materi</h2>
            <div class="cl-panel-cream">
                <p class="cl-material-intro">
                    Kelola fungsi dan pengertian tambahan untuk 12 saraf kranial. Perubahan tampil di Learn saat Unity tersambung.
                </p>

                @if (session('material_success'))
                    <div class="alert alert-success" role="status">{{ session('material_success') }}</div>
                @endif

                @unless ($materialEditingAvailable)
                    <div class="alert alert-info">Katalog dapat dibaca. Pengeditan materi belum aktif.</div>
                @endunless

                <div class="cl-material-grid">
                    @foreach ($kartuMateri as $number => $card)
                        <article class="cl-material-tile" id="materi-{{ $number }}" aria-labelledby="materi-nama-{{ $number }}">
                            <span class="cl-material-code">{{ $card['code'] }}</span>
                            <h3 id="materi-nama-{{ $number }}">{{ $card['title'] }}</h3>
                            <p class="cl-material-excerpt">{{ $card['function'] }}</p>

                            @if ($card['explanation'] !== '')
                                <h4>Pengertian tambahan</h4>
                                <p class="cl-material-excerpt">{{ $card['explanation'] }}</p>
                            @endif

                            @if ($materialEditingAvailable)
                                <button type="button" class="btn cl-material-action" data-bs-toggle="modal"
                                    data-bs-target="#edit-materi-{{ $number }}" aria-haspopup="dialog"
                                    aria-label="Edit materi {{ $card['code'] }}">
                                    <i class="bi bi-pencil-square" aria-hidden="true"></i> Edit materi
                                </button>
                            @endif
                        </article>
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
                    Tambahkan, edit, atau hapus pertanyaan pilihan ganda di sini. Soal tersimpan dapat dibaca Unity melalui endpoint publik <code>GET /api/v2/cards</code> tanpa kunci jawaban.
                </p>

                <form method="POST" action="{{ $editingQuestion ? route('admin.questions.update', $editingQuestion) : route('admin.questions.store') }}" class="cl-materi-card mb-4" id="questionForm">
                    @csrf
                    @if ($editingQuestion)
                        @method('PUT')
                    @endif
                    <h2 class="h5 fw-bold mb-3">{{ $editingQuestion ? 'Edit Soal #'.$editingQuestion->id : 'Tambah Soal' }}</h2>
                    @if ($editingQuestion)
                        <p class="text-muted small">Minimal dua pilihan harus diisi. Jawaban benar harus menunjuk pilihan yang terisi.</p>
                    @endif

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="kode_saraf" class="form-label fw-semibold">Kode saraf</label>
                            <input
                                type="text"
                                id="kode_saraf"
                                name="kode_saraf"
                                class="form-control rounded-3 bg-light @error('kode_saraf') is-invalid @enderror"
                                value="{{ old('kode_saraf', $editingQuestion?->kode_saraf) }}"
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
                                        @selected(old('nama_saraf', $editingQuestion?->nama_saraf) === $name)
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
                            >{{ old('pertanyaan', $editingQuestion?->pertanyaan) }}</textarea>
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
                                    value="{{ old('pilihan_'.$key, $editingQuestion?->{'pilihan_'.$key}) }}"
                                    maxlength="255"
                                    @required(! $editingQuestion)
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
                                    <option value="{{ $key }}" @selected(old('jawaban_benar', $selectedAnswer) === $key)>Pilihan {{ $label }}</option>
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
                                value="{{ old('poin', $editingQuestion?->poin ?? 10) }}"
                                min="1"
                                max="1000000"
                                required
                            >
                            @error('poin')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="text-end mt-3">
                        @if ($editingQuestion)
                            <a href="{{ route('admin') }}#soal" class="btn btn-outline-secondary me-2">Batal Edit</a>
                        @endif
                        <button type="submit" class="cl-btn-green py-2 px-4">
                            <i class="bi bi-check-circle-fill"></i> {{ $editingQuestion ? 'Simpan Perubahan' : 'Simpan Soal' }}
                        </button>
                    </div>
                </form>

                <h2 class="h5 fw-bold mb-3">Soal Tersimpan ({{ $questions->total() }})</h2>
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
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($questions as $question)
                                    <tr>
                                        <td>{{ $questions->firstItem() + $loop->index }}</td>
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
                                        <td>
                                            <div class="d-flex gap-2 flex-nowrap">
                                                <a href="{{ route('admin', ['edit_question' => $question->id, 'questions_page' => $questions->currentPage()]) }}#soal"
                                                   class="btn btn-sm btn-outline-primary" aria-label="Edit soal {{ $question->id }}">Edit</a>
                                                <form method="POST" action="{{ route('admin.questions.destroy', $question) }}" data-delete-question="{{ $question->id }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Hapus soal {{ $question->id }}">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">
                                            Belum ada soal. Isi form di atas untuk menambahkan soal pertama.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="mt-3">{{ $questions->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
            </div>
        </div>
    </section>

    <footer class="cl-footer-pill">
        &copy; {{ date('Y') }} Cranial Lens &middot; Halaman Admin
    </footer>

    @if ($materialEditingAvailable)
        @foreach ($kartuMateri as $number => $card)
            @php($formErrors = $errors->getBag('material-'.$number))
            <div class="modal fade cl-modal-navy cl-material-dialog" id="edit-materi-{{ $number }}" tabindex="-1"
                aria-labelledby="edit-materi-judul-{{ $number }}" aria-hidden="true"
                @if ($formErrors->any()) data-material-errors @endif>
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                    <form class="modal-content" method="POST" action="{{ route('admin.materials.update', $number) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h2 class="modal-title fs-5" id="edit-materi-judul-{{ $number }}">Edit materi</h2>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="cl-material-identity">
                                <span class="cl-material-code">{{ $card['code'] }}</span>
                                <strong>{{ $card['title'] }}</strong>
                            </div>

                            <label class="form-label mt-3 mb-1" for="materi-fungsi-{{ $number }}">Fungsi</label>
                            <textarea class="form-control @if ($formErrors->has('function')) is-invalid @endif" id="materi-fungsi-{{ $number }}"
                                name="function" rows="4" maxlength="2000" required
                                @if ($formErrors->has('function')) aria-invalid="true" aria-describedby="materi-fungsi-galat-{{ $number }}" @endif>{{ $formErrors->any() ? old('function', $card['function']) : $card['function'] }}</textarea>
                            @if ($formErrors->has('function'))
                                <div id="materi-fungsi-galat-{{ $number }}" class="invalid-feedback">{{ $formErrors->first('function') }}</div>
                            @endif

                            <label class="form-label mt-3 mb-1" for="materi-pengertian-{{ $number }}">
                                Pengertian tambahan <span class="cl-material-optional">(opsional)</span>
                            </label>
                            <textarea class="form-control @if ($formErrors->has('explanation')) is-invalid @endif" id="materi-pengertian-{{ $number }}"
                                name="explanation" rows="4" maxlength="4000"
                                @if ($formErrors->has('explanation')) aria-invalid="true" aria-describedby="materi-pengertian-galat-{{ $number }}" @endif>{{ $formErrors->any() ? old('explanation', $card['explanation']) : $card['explanation'] }}</textarea>
                            @if ($formErrors->has('explanation'))
                                <div id="materi-pengertian-galat-{{ $number }}" class="invalid-feedback">{{ $formErrors->first('explanation') }}</div>
                            @endif
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn cl-material-save">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    @endif


    {{-- Modal: Detail sesi pertandingan --}}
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

@endsection

@push('scripts')
<script>
    const invalidMaterial = document.querySelector('[data-material-errors]');
    if (invalidMaterial) {
        invalidMaterial.addEventListener('shown.bs.modal', () => {
            invalidMaterial.querySelector('[aria-invalid="true"]')?.focus();
        }, { once: true });
        bootstrap.Modal.getOrCreateInstance(invalidMaterial).show();
    }

    document.querySelectorAll('form[data-delete-question]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm('Hapus soal #' + form.dataset.deleteQuestion + '? Tindakan ini tidak dapat dibatalkan.')) {
                event.preventDefault();
            }
        });
    });

    const matchTableBody = document.getElementById('matchTableBody');
    const matchRows = [...matchTableBody.querySelectorAll('[data-match-row]')];

    document.getElementById('searchPlayer').addEventListener('input', (event) => {
        const keyword = event.target.value.trim().toLocaleLowerCase();
        let visible = 0;
        matchRows.forEach((row) => {
            row.hidden = !row.dataset.search.toLocaleLowerCase().includes(keyword);
            if (!row.hidden) visible++;
        });
        document.getElementById('statShown').textContent = visible;
        document.getElementById('matchSearchEmpty').hidden = visible > 0 || matchRows.length === 0;
    });

    matchTableBody.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-match-template]');
        if (!button || !matchTableBody.contains(button)) return;
        const template = document.getElementById(button.dataset.matchTemplate);
        if (!(template instanceof HTMLTemplateElement)) return;
        document.getElementById('matchDetailBody').replaceChildren(template.content.cloneNode(true));
        bootstrap.Modal.getOrCreateInstance(document.getElementById('matchDetailModal')).show();
    });

    function syncCranialNerveCode() {
        const namaSelect = document.getElementById('nama_saraf');
        const kodeInput = document.getElementById('kode_saraf');
        if (!namaSelect || !kodeInput) return;
        const selected = namaSelect.options[namaSelect.selectedIndex];
        kodeInput.value = selected ? (selected.dataset.code || '') : '';
    }

    document.getElementById('nama_saraf')?.addEventListener('change', syncCranialNerveCode);
    syncCranialNerveCode();
</script>
@endpush
