# Dokumentasi Integrasi API Laravel Cranial Lens → Unity

Dokumen ini menjelaskan seluruh endpoint REST API pada backend Laravel **Cranial Lens**, struktur JSON, daftar 12 Cranial Nerve, cara menjalankan server lokal/LAN, serta contoh script C# (`UnityWebRequest`) untuk menghubungkannya ke Unity.

---

## 1. Base URL & Menjalankan Server

### Jalankan backend (lokal)
```powershell
php artisan migrate --seed
php artisan serve --host=0.0.0.0 --port=8000
```

### Base URL
| Lingkungan | Base URL |
| --- | --- |
| Unity Editor (komputer yang sama) | `http://127.0.0.1:8000/api` |
| HP Android / komputer lain (1 Wi-Fi / LAN) | `http://<IP_LAPTOP>:8000/api` (cek dengan `ipconfig`) |
| Health check | `GET http://127.0.0.1:8000/up` |
| Panel Admin Web (kelola soal) | `http://127.0.0.1:8000/admin#soal` |

### Header Wajib
| Header | Nilai | Keterangan |
| --- | --- | --- |
| `Accept` | `application/json` | Agar Laravel selalu mengembalikan error dalam format JSON |
| `Content-Type` | `application/json` | Wajib untuk request `POST`, `PUT`, dan `PATCH` |

---

## 2. Ringkasan Endpoint API

| Resource | Method | Endpoint | Fungsi |
| --- | --- | --- | --- |
| Materi Otak | `GET` | `/api/materials` | Ambil semua materi otak (urut `id` naik) |
| Materi Otak | `GET` | `/api/materials/{id}` | Ambil detail 1 materi |
| Materi Otak | `POST` | `/api/materials` | Tambah materi baru |
| Materi Otak | `PUT` / `PATCH` | `/api/materials/{id}` | Ubah materi |
| Materi Otak | `DELETE` | `/api/materials/{id}` | Hapus materi |
| Bank Soal Publik (v2) | `GET` | `/api/v2/cards` | Ambil semua soal publik (**selalu tanpa `jawaban_benar`**) |
| Bank Soal (Cards legacy) | `GET` | `/api/cards`, `/api/cards/{id}` | Daftar/detail soal tanpa `jawaban_benar` secara default (dan selalu tanpa kunci di `staging`/`production`, termasuk bagi admin) |
| Export Bank Soal Admin | `GET` | `/api/admin/cards` | Export JSON berkunci khusus sesi web admin (`Cache-Control: no-store, private`) |
| Bank Soal (CRUD admin) | `POST`, `PUT`/`PATCH`, `DELETE` | `/api/cards`, `/api/cards/{id}` | Tambah/ubah/hapus soal (khusus sesi web admin + CSRF) |
| Leaderboard | `GET` | `/api/leaderboard` | Ambil **Top 10** skor tertinggi (`total_poin` desc, publik) |
| Leaderboard (admin) | `POST`, `DELETE` | `/api/leaderboard`, `/api/leaderboard/{id}` | Khusus sesi web admin + CSRF |

> **Catatan (pasca-Batch A1, A2, L1):**
> - Seluruh operasi tulis/hapus pada `materials`, `cards`, dan `leaderboard` serta `GET /api/admin/cards` dilindungi autentikasi sesi web admin (`auth:web` + `can:access-admin` + CSRF via grup `admin.api`).
> - `GET /api/v2/cards` selalu tanpa `jawaban_benar`. `GET /api/cards` dan `GET /api/cards/{id}` juga tanpa `jawaban_benar` kecuali **`APP_ENV=local` DAN `CRANIAL_EXPOSE_LEGACY_CARD_KEYS=true`** (disertai `Cache-Control: no-store, private`); di `staging` dan `production` selalu tanpa kunci termasuk bagi admin.
> - Endpoint room (`/api/rooms/*`) tetap memakai token anggota `Authorization: Bearer <token>`.
> - Fixture Unity Editor mengambil file JSON hasil export `GET /api/admin/cards` yang disimpan di luar `Assets/`.

---

## 3. Detail Resource & Contoh JSON

### A. Materi Otak (`/api/materials`)
Data materi deskriptif otak (12 data awal sudah disediakan oleh `BrainMaterialSeeder`).

#### Field
| Field | Tipe | Validasi (`POST`) | Keterangan |
| --- | --- | --- | --- |
| `id` | `int` | otomatis | Primary key |
| `name` | `string` | required, max 255, unique | Nama bagian otak |
| `category` | `string` | required, max 255 | Contoh: `Korteks`, `Limbik`, `Batang Otak` |
| `card_set` | `string` | required, max 20 | `"6 & 12"` (set inti) atau `"12"` (set tambahan) |
| `description` | `string` | required | Penjelasan ringkas materi |
| `created_at` | `string` | otomatis | Timestamp ISO-8601 |
| `updated_at` | `string` | otomatis | Timestamp ISO-8601 |

#### Contoh Response `GET /api/materials` (`200 OK`)
```json
{
  "status": "success",
  "data": [
    {
      "id": 1,
      "name": "Lobus Frontal",
      "category": "Korteks",
      "card_set": "6 & 12",
      "description": "Mengatur pengambilan keputusan, perencanaan, gerak sadar, dan ekspresi bahasa.",
      "created_at": "2026-12-25T10:00:00.000000Z",
      "updated_at": "2026-12-25T10:00:00.000000Z"
    }
  ]
}
```

#### Contoh Body `POST /api/materials` (`201 Created`)
```json
{
  "name": "Lobus Frontal",
  "category": "Korteks",
  "card_set": "6 & 12",
  "description": "Mengatur pengambilan keputusan dan gerak sadar."
}
```
Response:
```json
{
  "status": "success",
  "message": "Materi berhasil ditambahkan",
  "data": { "...": "..." }
}
```

*(Untuk `PUT`/`PATCH`, semua field bersifat `sometimes|required` — cukup kirim field yang ingin diubah. Response `DELETE`: `{ "status": "success", "message": "Materi berhasil dihapus" }`.)*

---

### B. Soal Kuis / Cards (`/api/cards`)
Soal pilihan ganda yang dikelola lewat Panel Admin (`/admin#soal`) atau API.

#### Field
| Field | Tipe | Validasi (`POST`) | Keterangan |
| --- | --- | --- | --- |
| `id` | `int` | otomatis | Primary key |
| `kode_saraf` | `string` | required | Kode saraf (`CN I` s.d. `CN XII`) |
| `nama_saraf` | `string` | required | Nama saraf kranial |
| `pertanyaan` | `string` | required | Teks pertanyaan |
| `pilihan_a` | `string?` | nullable | Teks pilihan A |
| `pilihan_b` | `string?` | nullable | Teks pilihan B |
| `pilihan_c` | `string?` | nullable | Teks pilihan C |
| `pilihan_d` | `string?` | nullable | Teks pilihan D |
| `jawaban_benar` | `string` | required | **Teks jawaban benar** (lihat catatan penting di bawah) |
| `poin` | `int` | required (DB default `10`) | Poin soal |
| `created_at` | `string` | otomatis | Timestamp ISO-8601 |
| `updated_at` | `string` | otomatis | Timestamp ISO-8601 |

> **PENTING untuk Unity:**
> Saat soal dibuat dari **Panel Admin Web** (`/admin#soal`), field `jawaban_benar` **menyimpan teks isi pilihan yang benar** (mis. `"Olfactory"`), **bukan** huruf `"a"`/`"b"`/`"c"`/`"d"`.
> Jadi di Unity, cocokkan **teks tombol pilihan yang diklik pemain** dengan `card.jawaban_benar` (mis. `selectedText == card.jawaban_benar`).

#### Contoh Response `GET /api/cards` (`200 OK`)
```json
{
  "status": "success",
  "data": [
    {
      "id": 1,
      "kode_saraf": "CN I",
      "nama_saraf": "Olfactory",
      "pertanyaan": "Saraf kranial apa yang berfungsi untuk penciuman?",
      "pilihan_a": "Optic",
      "pilihan_b": "Olfactory",
      "pilihan_c": "Facial",
      "pilihan_d": "Vagus",
      "jawaban_benar": "Olfactory",
      "poin": 10,
      "created_at": "2026-12-25T10:00:00.000000Z",
      "updated_at": "2026-12-25T10:00:00.000000Z"
    }
  ]
}
```

#### Contoh Body `POST /api/cards` (`201 Created`)
```json
{
  "kode_saraf": "CN I",
  "nama_saraf": "Olfactory",
  "pertanyaan": "Saraf kranial apa yang berfungsi untuk penciuman?",
  "pilihan_a": "Optic",
  "pilihan_b": "Olfactory",
  "pilihan_c": "Facial",
  "pilihan_d": "Vagus",
  "jawaban_benar": "Olfactory",
  "poin": 10
}
```

#### Daftar Referensi 12 Cranial Nerve (sesuai dropdown Panel Admin)
| `kode_saraf` | `nama_saraf` |
| --- | --- |
| `CN I` | `Olfactory` |
| `CN II` | `Optic` |
| `CN III` | `Oculomotor` |
| `CN IV` | `Trochlear` |
| `CN V` | `Trigeminal` |
| `CN VI` | `Abducens` |
| `CN VII` | `Facial` |
| `CN VIII` | `Vestibulocochlear` |
| `CN IX` | `Glossopharyngeal` |
| `CN X` | `Vagus` |
| `CN XI` | `Accessory` |
| `CN XII` | `Hypoglossal` |

#### Response Error `404 Not Found`
```json
{
  "status": "error",
  "message": "Kartu tidak ditemukan"
}
```

---

### C. Leaderboard (`/api/leaderboard`)
Menyimpan skor pemain dan menampilkan **10 skor tertinggi** (`orderBy('total_poin', 'desc')->take(10)`).

#### Field
| Field | Tipe | Validasi (`POST`) | Keterangan |
| --- | --- | --- | --- |
| `id` | `int` | otomatis | Primary key |
| `nama_pemain` | `string` | required, max 100 | Nama pemain |
| `total_poin` | `int` | required | Total skor akhir |
| `created_at` | `string` | otomatis | Timestamp ISO-8601 |
| `updated_at` | `string` | otomatis | Timestamp ISO-8601 |

#### Contoh Response `GET /api/leaderboard` (`200 OK`)
```json
{
  "status": "success",
  "data": [
    {
      "id": 1,
      "nama_pemain": "Raka",
      "total_poin": 240,
      "created_at": "2026-12-25T10:00:00.000000Z",
      "updated_at": "2026-12-25T10:00:00.000000Z"
    }
  ]
}
```

#### Contoh Body `POST /api/leaderboard` (`201 Created`)
```json
{
  "nama_pemain": "Raka",
  "total_poin": 240
}
```
Response:
```json
{
  "status": "success",
  "message": "Skor berhasil masuk leaderboard",
  "data": {
    "id": 1,
    "nama_pemain": "Raka",
    "total_poin": 240,
    "created_at": "2026-12-25T10:00:00.000000Z",
    "updated_at": "2026-12-25T10:00:00.000000Z"
  }
}
```

---

### D. Format Error Validasi (`422 Unprocessable Content`)
Saat mengirim payload yang tidak valid (dengan header `Accept: application/json`), Laravel mengembalikan:
```json
{
  "message": "The nama pemain field is required.",
  "errors": {
    "nama_pemain": [
      "The nama pemain field is required."
    ]
  }
}
```

---

## 4. Model C# untuk Unity (`JsonUtility`)

> Nama field di C# **harus sama persis** (snake_case) dengan JSON dari Laravel agar `JsonUtility` dapat mem-parsing data dengan benar.

```csharp
using System;

[Serializable]
public class ApiListResponse<T>
{
    public string status;
    public T[] data;
}

[Serializable]
public class ApiSingleResponse<T>
{
    public string status;
    public string message;
    public T data;
}

[Serializable]
public class BrainMaterialDto
{
    public int id;
    public string name;
    public string category;
    public string card_set;
    public string description;
}

[Serializable]
public class CardDto
{
    public int id;
    public string kode_saraf;
    public string nama_saraf;
    public string pertanyaan;
    public string pilihan_a;
    public string pilihan_b;
    public string pilihan_c;
    public string pilihan_d;
    public string jawaban_benar;
    public int poin;
}

[Serializable]
public class LeaderboardEntryDto
{
    public int id;
    public string nama_pemain;
    public int total_poin;
}

[Serializable]
public class LeaderboardSubmitPayload
{
    public string nama_pemain;
    public int total_poin;
}
```

---

## 5. Contoh Client `CranialLensApi.cs` (Unity)

```csharp
using System;
using System.Collections;
using System.Text;
using UnityEngine;
using UnityEngine.Networking;

public class CranialLensApi : MonoBehaviour
{
    [Header("Konfigurasi Server Laravel")]
    [Tooltip("Gunakan IP LAN laptop saat tes di HP Android, contoh: http://192.168.1.10:8000/api")]
    [SerializeField] private string baseUrl = "http://127.0.0.1:8000/api";

    // GET /api/materials
    public IEnumerator GetMaterials(Action<BrainMaterialDto[]> onSuccess, Action<string> onError)
    {
        yield return GetList("/materials", onSuccess, onError);
    }

    // GET /api/cards
    public IEnumerator GetCards(Action<CardDto[]> onSuccess, Action<string> onError)
    {
        yield return GetList("/cards", onSuccess, onError);
    }

    // GET /api/leaderboard
    public IEnumerator GetLeaderboard(Action<LeaderboardEntryDto[]> onSuccess, Action<string> onError)
    {
        yield return GetList("/leaderboard", onSuccess, onError);
    }

    // POST /api/leaderboard
    public IEnumerator SubmitScore(string playerName, int totalScore, Action<LeaderboardEntryDto> onSuccess, Action<string> onError)
    {
        var payload = new LeaderboardSubmitPayload
        {
            nama_pemain = playerName,
            total_poin = totalScore
        };

        string jsonBody = JsonUtility.ToJson(payload);
        byte[] bodyRaw = Encoding.UTF8.GetBytes(jsonBody);

        using var req = new UnityWebRequest($"{baseUrl.TrimEnd('/')}/leaderboard", "POST");
        req.uploadHandler = new UploadHandlerRaw(bodyRaw);
        req.downloadHandler = new DownloadHandlerBuffer();
        req.SetRequestHeader("Content-Type", "application/json");
        req.SetRequestHeader("Accept", "application/json");

        yield return req.SendWebRequest();

        if (req.result != UnityWebRequest.Result.Success)
        {
            onError?.Invoke($"HTTP {(long)req.responseCode}: {req.error}\n{req.downloadHandler.text}");
            yield break;
        }

        var res = JsonUtility.FromJson<ApiSingleResponse<LeaderboardEntryDto>>(req.downloadHandler.text);
        onSuccess?.Invoke(res.data);
    }

    private IEnumerator GetList<T>(string path, Action<T[]> onSuccess, Action<string> onError)
    {
        using var req = UnityWebRequest.Get($"{baseUrl.TrimEnd('/')}{path}");
        req.SetRequestHeader("Accept", "application/json");

        yield return req.SendWebRequest();

        if (req.result != UnityWebRequest.Result.Success)
        {
            onError?.Invoke($"HTTP {(long)req.responseCode}: {req.error}\n{req.downloadHandler.text}");
            yield break;
        }

        var res = JsonUtility.FromJson<ApiListResponse<T>>(req.downloadHandler.text);
        onSuccess?.Invoke(res.data);
    }
}
```

### Contoh Pemakaian Singkat
```csharp
public class GameApiExample : MonoBehaviour
{
    [SerializeField] private CranialLensApi api;

    private void Start()
    {
        StartCoroutine(api.GetCards(
            cards =>
            {
                Debug.Log($"Berhasil memuat {cards.Length} soal.");
                foreach (var card in cards)
                {
                    Debug.Log($"[{card.kode_saraf} - {card.nama_saraf}] {card.pertanyaan}");
                }
            },
            err => Debug.LogError($"Gagal load soal: {err}")
        ));
    }

    public void SendFinalScore(string playerName, int score)
    {
        StartCoroutine(api.SubmitScore(
            playerName,
            score,
            entry => Debug.Log($"Skor tersimpan! ID: {entry.id}, {entry.nama_pemain}: {entry.total_poin}"),
            err => Debug.LogError($"Gagal kirim skor: {err}")
        ));
    }
}
```

---

## 6. Checklist & Troubleshooting Koneksi Unity

1. **Android memblokir HTTP (`http://`)**
   - Di Unity: `Project Settings → Player → Android → Other Settings → Configuration → Allow downloads over HTTP` ubah ke **Allowed in development builds** atau **Always allowed** (untuk testing lokal).
   - Untuk produksi/publik, gunakan **HTTPS**.
2. **Tidak bisa connect dari HP Android ke laptop**
   - Pastikan server dijalankan dengan `--host=0.0.0.0` (bukan default `127.0.0.1`).
   - Pastikan HP dan laptop terhubung di jaringan Wi-Fi yang sama.
   - Ganti `baseUrl` di Unity ke IP IPv4 laptop (`ipconfig`), bukan `127.0.0.1` atau `localhost`.
   - Izinkan port `8000` (atau `php.exe`) di Windows Defender Firewall.
3. **Unity WebGL kena error CORS**
   - Native Android/PC umumnya tidak terkena aturan CORS browser.
   - Jika build ke **WebGL**, publikasikan dan konfigurasi CORS di Laravel (`php artisan config:publish cors`) untuk mengizinkan origin web tempat WebGL di-host.
4. **Cek jawaban di kuis selalu dianggap salah**
   - Pastikan membandingkan **teks isi pilihan** dengan `card.jawaban_benar` (mis. `"Olfactory"`), bukan huruf `"b"`.
5. **Data materi masih kosong (`[]`)**
   - Jalankan `php artisan db:seed` di backend Laravel agar 12 data `BrainMaterial` terisi.

---

## 7. API room dua pemain — implementasi 28 Desember 2026

API konten lama tetap dipertahankan. Rute baru di `routes/rooms.php` dipanggil dari `routes/api.php`.

| Method | Endpoint | Fungsi |
| --- | --- | --- |
| POST | `/api/rooms` | Membuat room kapasitas dua pemain |
| POST | `/api/rooms/join` | Bergabung dengan kode room |
| GET | `/api/rooms/{room}/state` | Snapshot privat milik anggota terautentikasi |
| POST | `/api/rooms/{room}/actions` | Aksi idempotent, termasuk UNO, scan, jawab dan rematch |

### Identitas dan envelope

Create: `{"name":"Alpha","total_cards":6}`. Join: `{"name":"Beta","code":"ABC123"}`; jangan mengirim mode 6/12 pada join. `total_cards: 0` di DTO join lama diterima sebagai bukan override.

Create/join mengembalikan `{"data":{"room_id":"uuid","player_id":"uuid","access_token":"token-anggota","state":{...}}}`. Nama pemain bukan kredensial. Gunakan `Authorization: Bearer <access_token>` untuk state/actions. Token asli hanya dikembalikan saat penerimaan anggota; database menyimpan hash. Bukan sistem registrasi/login atau upload profil/foto.

State/actions sukses: `{"data": snapshot}`. Snapshot memakai field Unity yang sudah ada: `room_id`, `code`, `version`, `server_time_ms`, `phase_ends_at_ms`, `phase`, `round_id`, `host_player_id`, `active_player_id`, `total_cards`, `players`, `uno`, `question`, `result_id`, `winner_player_id`, dan `notice`. Snapshot tangan memakai `Cache-Control: no-store`.

### Aksi dan kebijakan pertandingan

Setiap aksi membawa `action_id`, `expected_version`, `round_id` dan `type`. `answer`/`pass` juga membawa `question_instance_id`; `answer` memilih ID opsi A–D. Aksi yang tersedia:

`ready`, `start`, `uno_play`, `uno_draw`, `uno_pass`, `scan`, `answer`, `pass`, `next_round`, `rematch`, `leave`.

Contoh start: `{"action_id":"id-unik","expected_version":4,"round_id":null,"type":"start","total_cards":12,"question_limit":N}`. Ganti N dengan batas soal yang disepakati; N bukan literal JSON dan bukan jumlah kartu.

- `6/12` adalah kartu awal **masing-masing pemain**. Create memakai default kompatibilitas 6; host memilih pembagian final pada start sesudah kedua pemain siap.
- **Pembaruan 29 Desember 2026 (`scan_packages_v1`, dikonfirmasi pengguna):** pertandingan memakai **5 sesi scan berhasil × 2 soal berbeda = 10 soal total pertandingan bersama** (`config/cranial_game.php`: `match_policy = 'scan_packages_v1'`, `scan_session_limit = 5`, `questions_per_scan = 2`, `question_limit = 10`). `start.question_limit` kosong/`0` mengikuti policy server; nilai eksplisit yang bertentangan ditolak `422`.
  - Snapshot publik menambahkan: `match_policy`, `scan_session_limit`, `questions_per_scan`, `question_limit`, `scan_sessions_completed` (0–5), `question_in_session` (0/1/2), `questions_completed` (0–10). Data paket privat (`session_questions`, `session_primary_player_id`, `session_marker_id`, `session_resolved_instances`, `correct_option`) tidak dikirim ke client.
  - Alur: UNO hanya sebelum setiap sesi scan. Saat `scan` diterima, server menyalin 2 soal valid berbeda belum terpakai untuk CN tersebut dalam satu transaksi; bila kurang dari 2 soal valid tersedia, scan ditolak `422` tanpa mengubah progres/skor/`used_questions`.
  - Pemilik hak scan (`session_primary_player_id`) menjadi penjawab utama kedua soal. Lemparan per soal tidak menambah hitungan soal dan tidak mengubah penjawab utama soal ke-2. `round_id` tetap sama untuk kedua soal; setiap soal punya `question_instance_id` berbeda.
  - Pada `least_cards_only`, hanya penjawab sesi yang boleh memakai `next_round`, baik untuk soal 1→2 (tanpa UNO/scan ulang) maupun dari hasil soal 2 menuju sesi UNO berikutnya (`round_id` baru). Hak ini tetap miliknya setelah salah, lewati, atau waktu habis. Snapshot mengirim `can_continue_round` sesuai peminta. Room lama yang tidak memakai kebijakan ini tetap dilanjutkan host. Soal ke-10 langsung berstatus `finished` dan menyimpan satu `cranial_match_results`.
  - Room lama yang sudah aktif tanpa `match_policy = 'scan_packages_v1'` tetap memakai cabang legacy sampai selesai; `rematch` berikutnya menggunakan policy baru.
- **Aturan aktif (giliran 10 detik, soal 40 detik, `least_cards_only`, kartu 0 langsung scan):**
  - `uno.turn_ends_at_ms`: setiap giliran UNO berbatas **10 detik** (`UNO_TURN_MS = 10000`); saat habis, server menarik satu kartu bila tersedia dan pemain belum menarik manual, lalu langsung memindahkan giliran tanpa mereset timer global 70/15 detik.
  - Kartu `0`: bila tepat satu pemain mencapai **0 kartu**, fase UNO langsung berakhir ke `await_scan` (kedua timer dinolkan) dan pemain tersebut menjadi pemilik hak scan serta penjawab kedua soal; kondisi kedua tangan kosong masuk `rules_pending`.
  - `answer_policy = 'least_cards_only'`: pada pertandingan baru hanya `session_primary_player_id` (pemenang hak scan) yang dapat menjawab kedua soal; salah/pass/timeout 40 detik langsung menyelesaikan soal tanpa poin dan **tanpa lemparan**. Pemain lain melihat panel `MENUNGGU` beserta hitung mundur. Room lama tanpa `answer_policy` tetap kompatibel pada jalur lemparan lama sampai selesai.
- Baseline UNO mengikuti fixture yang sudah ada: deck klasik 108, pembuka angka, host mulai, Skip/Reverse dua pemain kembali ke pemain yang sama, penalti +2/+4 langsung tanpa stacking, +4 hanya jika tidak memegang warna aktif. Efek custom, deklarasi UNO/challenge belum ditambahkan. Kartu tengah **terbuka untuk kedua pemain** sejak awal; tangan lawan dan urutan draw pile tidak dikirim.
- `uno_play` membawa `card_id`; Wild juga membawa `chosen_color`. `uno_draw` mengambil satu dari draw pile, bukan discard. Hanya kartu tarikan yang boleh dimainkan setelah draw; jika tidak cocok giliran pindah, jika cocok boleh main/lewati. Draw pile habis mendaur ulang discard kecuali top.
- Timer kartu global 70 detik; jumlah seri menghasilkan perpanjangan 15 detik berulang. Setiap giliran UNO memiliki **10 detik**, ditentukan `uno.turn_ends_at_ms`. Saat habis, server menarik satu kartu jika pemain belum menarik manual dan kartu tersedia, lalu langsung memindahkan giliran. Kartu yang ditarik otomatis tidak bisa langsung dimainkan. Pemilihan kartu di layar tidak mereset waktu. Unity menampilkan dua bar dengan palet hijau/kuning yang sama, berlabel **Waktu permainan** dan **Waktu pilih kartu** di atas masing-masing track. Keduanya mengikuti jam server.
- **Jika tepat satu tangan mencapai 0 kartu, fase UNO langsung selesai**: snapshot aksi kartu terakhir masuk `await_scan`, kedua deadline UNO nol, dan pemain yang habis kartunya menjadi penjawab utama paket. Tidak menunggu 70/15 detik dan tidak menarik kartu otomatis untuk mengisi ulang tangan kosong. GET state juga mengenali tangan kosong pada room yang sudah tersimpan. Scan/OCR tetap diperlukan untuk memilih dua soal sesuai CN; tidak mengarang soal atau melewati scan. Ini menyelesaikan fase UNO, bukan pertandingan 5×2: hasil akhir tetap setelah soal 10, dan baseline pembagian ulang pada sesi UNO berikutnya dipertahankan. Kondisi tidak wajar kedua tangan nol tidak memilih pemenang secara acak (`rules_pending`).
- `scan.marker_id` adalah kode CN I–CN XII. Hanya pemain aktif dapat memindai; server mengambil soal valid yang belum dipakai dari tabel `cards` sesuai kode/nama. Tidak menerima `demo-optic` pada produksi atau mengganti soal kosong dengan soal palsu. Dua sampai empat opsi yang valid, kunci teks, dan poin positif diperlukan.
- Pertandingan paket baru menyimpan `answer_policy: least_cards_only`: **hanya pemilik hak scan/pemain dengan kartu paling sedikit** yang menjawab kedua soal, masing-masing maksimal **40 detik**. Lawan hanya menunggu; UI lawan menyembunyikan soal/pilihan saat fase jawab dan menampilkan hitungan mundur dari `phase_ends_at_ms`. Salah/pass/timeout langsung menyelesaikan satu soal tanpa poin, **tanpa lemparan**. Resolusi soal ke-10 langsung menyimpan hasil akhir. GET/POST sama-sama menegakkan deadline. Room lama tanpa `answer_policy` tetap memakai jalur lemparan lama; rematch/start baru memakai aturan tanpa lemparan. Deadline yang sudah tersimpan tidak ditulis ulang.
- Jawaban, poin dan hasil ditentukan server. Client tidak dapat mengirim skor bebas melalui aksi room. Hasil akhir disimpan sekali di tabel `cranial_match_results` beserta kolom opsional `answer_reviews` (migrasi baru `2026_12_30_000001_add_answer_reviews_to_cranial_match_results_table.php`, **belum dijalankan ke DB aktif**; diuji di SQLite `:memory:`).
- **Ulasan Jawaban Pribadi:** `GET /api/rooms/{room}/results/{result}/review` (Bearer token anggota room, `Cache-Control: no-store`, khusus saat `phase === 'finished'` dan `result_id` cocok). Mengembalikan snapshot pertanyaan/pilihan saat soal dijawab, status (`correct`/`wrong`/`skipped`/`timeout`), `selected_option_id`, `correct_option_id`, dan `points_awarded` **hanya untuk soal yang menjadi tanggung jawab pemain peminta**. Kunci jawaban tidak pernah dikirim selama pertandingan. Pertandingan lama tanpa `answer_reviews` mengembalikan `reviews_available: false` dengan pesan `"Rincian jawaban tidak tersedia."` tanpa mengarang statistik.
- **Snapshot `finished`:** respons `GET /api/rooms/{room}/state` dan hasil aksi terakhir menyertakan `result_summary` pribadi (`available`, `correct`, `wrong`, `skipped`, `timeout`) tanpa kunci jawaban.
- **Leaderboard Publik (Opsi B — skor per pertandingan):** `GET /api/leaderboard` kini membaca langsung dari `cranial_match_results` (Top 10 skor individu dari kedua pemain pada pertandingan yang selesai). Tidak menggabungkan nama dan tidak mengakumulasi skor; nama yang sama boleh muncul berkali-kali. Urutan: `total_poin` tertinggi, lalu `created_at` terbaru, lalu urutan deterministik tetap (`id` DESC, `slot` ASC). Hanya menerbitkan `{ id, nama_pemain, total_poin, created_at }` (`id` = integer positif `1..10`, tanpa ID room internal, token, atau rincian jawaban) dengan `Cache-Control: no-store`. **Tabel `leaderboards` lama tetap dipertahankan tanpa perubahan data, namun pengelolaan manual pada tabel tersebut tidak lagi mengubah leaderboard publik.**
- Rematch oleh host kembali ke lobby, mengosongkan skor/ready, tetapi versi room tetap meningkat. `leave` membatalkan pertandingan yang belum selesai tanpa mengarang pemenang forfeit. Disconnect/rejoin setelah proses aplikasi mati, expiry/retensi room dan forfeit tetap memerlukan kebijakan lanjutan.

### Retry, otorisasi dan rate-limit

Urutan aksi: token/keanggotaan → receipt pemain+action_id → versi/ronde/deadline → aturan → commit snapshot+receipt. Retry payload sama mengembalikan acknowledgement yang sama meskipun expected_version lama; payload berbeda dengan ID lama ditolak 409. Fingerprint receipt menormalisasi key opsional bernilai `null` dan nilai default `0` pada `total_cards`/`question_limit` agar payload yang semantik sama tetap idempoten, sementara perubahan nilai nyata tetap ditolak 409. Seluruh respons error `/api/rooms*` (termasuk `401`/`403`/`404`/`409`/`422`/`429`) menyertakan `Cache-Control: no-store`. Aksi `leave` pada status `cancelled`/`finished` bersifat idempoten no-op (tidak menaikkan `version` atau mengubah pemenang/hasil).

- 401: token hilang/tidak valid; 403: token bukan anggota room tersebut.
- 409: room penuh, versi/ronde berubah, atau ID aksi dipakai untuk payload berbeda.
- 422: payload/aksi/fase tidak sah atau kebijakan akhir belum ditetapkan. Penolakan giliran anggota sah memakai 422 sehingga Unity tidak salah mengunci autentikasinya.
- 429: rate limit. Budget per IP dipisah: entry 30/menit, state 240/menit, action 120/menit; polling tidak menghabiskan budget create/join.
- Perubahan room memakai transaksi dan row lock; slot anggota, receipt dan hasil mempunyai constraint unik. Uji konkurensi MySQL/dua HP masih diperlukan; tes SQLite tidak membuktikan semua perilaku locking mesin database produksi.

**Batas kompatibilitas (diperbarui pasca-Batch L1):** `GET /api/v2/cards` selalu tanpa kunci jawaban. `GET /api/cards` dan `GET /api/cards/{id}` kini juga tanpa kunci jawaban secara default (dan selalu tanpa kunci di `staging`/`production`, termasuk bagi admin yang sedang login); kunci hanya dapat diakses melalui `GET /api/admin/cards` (sesi web admin + `no-store`) atau pengecualian lokal eksplisit (`APP_ENV=local` **dan** `CRANIAL_EXPOSE_LEGACY_CARD_KEYS=true`). Operasi tulis/hapus `materials`, `cards`, dan `leaderboard` juga sudah dilindungi `admin.api`. Hasil room tetap disimpan sekali pada `cranial_match_results` dan tidak otomatis dipublikasikan ke leaderboard lama.

### Migrasi dan pengujian

Migrasi baru `2026_12_28_083820_create_cranial_room_tables.php` hanya menambahkan empat tabel room/member/receipt/result. Tidak mengubah data `cards`, `brain_materials`, `leaderboards`, atau file `.env`. Menjalankan rollback migrasi baru akan menghapus data pada empat tabel tersebut; jangan rollback sembarangan.

Dependensi yang terpasang memerlukan **PHP >=8.4** menurut Composer platform check. Laragon yang ditemukan menyediakan PHP 8.3; pengujian menggunakan runtime PHP 8.4 portable, tanpa mengganti Laragon/PATH atau menonaktifkan platform check. Gunakan PHP yang kompatibel untuk server dan Artisan.

Verifikasi: 35 tes Laravel/613 assertion dan formatter Pint lulus. Smoke HTTP nyata memakai SQLite sementara khusus tes; snapshot host/guest diterima DTO/validator Unity. Setelah izin tool, migrasi empat tabel baru sudah diterapkan pada database aktif dan tercatat Ran, tanpa seed; GET bank soal tetap 59. Smoke test pertandingan tidak menulis data ke database aktif. Server PHP 8.4 lokal telah dinyalakan hanya di loopback untuk Unity Editor, tanpa membuka LAN/firewall. Dua HP, HTTPS/LAN, kamera/OCR sesudah UNO, restart/resume dan MySQL concurrency belum diuji.

Migrasi baru pada database lokal yang dikonfigurasi sudah dijalankan secara sengaja setelah izin. Pada instalasi lain, tinjau/backup dahulu sebelum menjalankan migrasi tersebut dengan PHP >=8.4. Origin room untuk Editor sudah diisi pada `Assets/Data/CranialPollingConfig.asset`; jangan menggandakan `/api`. Transport room Unity saat ini menerima HTTPS (HTTP loopback hanya pada Editor), sehingga akses dua HP membutuhkan endpoint HTTPS yang sesuai atau perubahan kebijakan HTTP development yang eksplisit—bukan memakai localhost HP sebagai laptop.
