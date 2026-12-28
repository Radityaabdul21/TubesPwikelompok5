<?php

use App\Http\Controllers\Admin\QuizQuestionController;
use App\Models\BrainMaterial;
use App\Models\Card;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $features = [
        [
            'icon' => 'bi-controller',
            'title' => 'Mode Play',
            'desc' => 'Latihan interaktif untuk menguji pemahaman struktur dan fungsi bagian otak.',
        ],
        [
            'icon' => 'bi-book-half',
            'title' => 'Mode Learn',
            'desc' => 'Materi edukasi visual yang ringkas dan mudah dipelajari sebelum mulai kuis.',
        ],
        [
            'icon' => 'bi-trophy-fill',
            'title' => 'Leaderboard',
            'desc' => 'Catatan skor pemain untuk memantau progres belajar dan pencapaian terbaik.',
        ],
    ];

    $downloads = [
        [
            'platform' => 'Android Mobile',
            'icon' => 'bi-android2',
            'version' => 'v1.0',
            'note' => 'Paket instalasi (.apk) untuk dimainkan langsung di HP Android.',
            'url' => 'https://example.com/cranial-lens-android', // ganti dengan link asli
            'label' => 'Download Android',
        ],
    ];

    $team = [
        [
            'name' => 'Radot',
            'initials' => 'RD',
            'role' => 'Frontend Web',
            'task' => 'Merancang dan membangun antarmuka web Cranial Lens.',
        ],
        [
            'name' => 'Sugiono',
            'initials' => 'A2',
            'role' => 'Game Programmer',
            'task' => 'Logika permainan, kuis, dan sistem skor.',
        ],
        [
            'name' => 'Rezaoditore',
            'initials' => 'A3',
            'role' => 'UI/UX & Aset Visual',
            'task' => 'Desain tampilan aplikasi dan aset ilustrasi otak.',
        ],
        [
            'name' => 'GenderuwoXGenkx45',
            'initials' => 'A4',
            'role' => 'Materi & Audio',
            'task' => 'Penyusunan konten edukasi serta efek suara game.',
        ],
        [
            'name' => 'TuyulSalto27',
            'initials' => 'Kontolll',
            'role' => 'Materi & Audio',
            'task' => 'Penyusunan konten edukasi serta efek suara game.',
        ],
        [
            'name' => 'TimingPengapian74',
            'initials' => 'A4',
            'role' => 'Materi & Audio',
            'task' => 'Penyusunan konten edukasi serta efek suara game.',
        ],
    ];

    return view('pages.home', compact('features', 'downloads', 'team'));
})->name('home');

Route::post('/admin/questions', [QuizQuestionController::class, 'store'])
    ->name('admin.questions.store');

Route::get('/admin', function () {
    $kartuMateri = BrainMaterial::query()
        ->orderBy('id')
        ->get()
        ->map(fn (BrainMaterial $material) => [
            'id' => $material->id,
            'name' => $material->name,
            'category' => $material->category,
            'set' => $material->card_set,
            'desc' => $material->description,
        ])
        ->all();

    $questions = Card::query()
        ->latest()
        ->limit(50)
        ->get();

    $matches = [
        [
            'id' => 1,
            'date' => '20 Des 2026',
            'player1' => 'Raka',
            'score1' => 120,
            'player2' => 'Bima',
            'score2' => 80,
            'cards' => 6,
            'timer' => '01:45',
            'materials' => ['Lobus Frontal', 'Lobus Parietal', 'Lobus Temporal', 'Lobus Oksipital', 'Cerebellum', 'Brainstem'],
        ],
        [
            'id' => 2,
            'date' => '20 Des 2026',
            'player1' => 'Dina',
            'score1' => 180,
            'player2' => 'Sari',
            'score2' => 220,
            'cards' => 12,
            'timer' => '03:18',
            'materials' => array_column($kartuMateri, 'name'),
        ],
        [
            'id' => 3,
            'date' => '19 Des 2026',
            'player1' => 'Andi',
            'score1' => 100,
            'player2' => 'Fajar',
            'score2' => 100,
            'cards' => 6,
            'timer' => '02:05',
            'materials' => ['Lobus Frontal', 'Lobus Parietal', 'Lobus Temporal', 'Lobus Oksipital', 'Cerebellum', 'Brainstem'],
        ],
        [
            'id' => 4,
            'date' => '18 Des 2026',
            'player1' => 'Nadia',
            'score1' => 240,
            'player2' => 'Gilang',
            'score2' => 160,
            'cards' => 12,
            'timer' => '02:54',
            'materials' => array_column($kartuMateri, 'name'),
        ],
    ];

    $cranialNerves = QuizQuestionController::CRANIAL_NERVES;

    return view('pages.admin', compact('matches', 'kartuMateri', 'questions', 'cranialNerves'));
})->name('admin');
