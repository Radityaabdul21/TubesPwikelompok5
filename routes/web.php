<?php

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

Route::get('/admin', function () {
    $kartuMateri = [
        ['id' => 1, 'name' => 'Lobus Frontal', 'category' => 'Korteks', 'set' => '6 & 12', 'desc' => 'Mengatur pengambilan keputusan, perencanaan, gerak sadar, dan ekspresi bahasa.'],
        ['id' => 2, 'name' => 'Lobus Parietal', 'category' => 'Korteks', 'set' => '6 & 12', 'desc' => 'Memproses sentuhan, suhu, tekanan, dan orientasi ruang.'],
        ['id' => 3, 'name' => 'Lobus Temporal', 'category' => 'Korteks', 'set' => '6 & 12', 'desc' => 'Berperan dalam pendengaran, memori jangka panjang, dan pemahaman bahasa.'],
        ['id' => 4, 'name' => 'Lobus Oksipital', 'category' => 'Korteks', 'set' => '6 & 12', 'desc' => 'Pusat utama pemrosesan informasi visual dari mata.'],
        ['id' => 5, 'name' => 'Cerebellum', 'category' => 'Otak Belakang', 'set' => '6 & 12', 'desc' => 'Menjaga keseimbangan tubuh, postur, dan koordinasi gerakan halus.'],
        ['id' => 6, 'name' => 'Brainstem', 'category' => 'Batang Otak', 'set' => '6 & 12', 'desc' => 'Mengatur fungsi vital otomatis seperti napas, detak jantung, dan tekanan darah.'],
        ['id' => 7, 'name' => 'Hipokampus', 'category' => 'Limbik', 'set' => '12', 'desc' => 'Membantu pembentukan dan penyimpanan memori baru.'],
        ['id' => 8, 'name' => 'Amigdala', 'category' => 'Limbik', 'set' => '12', 'desc' => 'Mengolah emosi, terutama rasa takut dan respons terhadap ancaman.'],
        ['id' => 9, 'name' => 'Talamus', 'category' => 'Otak Tengah', 'set' => '12', 'desc' => 'Stasiun pengatur sinyal sensorik sebelum diteruskan ke korteks otak.'],
        ['id' => 10, 'name' => 'Hipotalamus', 'category' => 'Otak Tengah', 'set' => '12', 'desc' => 'Menjaga keseimbangan tubuh seperti suhu, rasa lapar, dan siklus tidur.'],
        ['id' => 11, 'name' => 'Korpus Kalosum', 'category' => 'Penghubung', 'set' => '12', 'desc' => 'Menghubungkan sinyal antara belahan otak kiri dan kanan.'],
        ['id' => 12, 'name' => 'Pons', 'category' => 'Batang Otak', 'set' => '12', 'desc' => 'Menghubungkan otak besar dengan cerebellum serta membantu kontrol napas dan tidur.'],
    ];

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

    return view('pages.admin', compact('matches', 'kartuMateri'));
})->name('admin');