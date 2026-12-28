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
| Bank Soal (Cards) | `GET` | `/api/cards` | Ambil semua soal kuis |
| Bank Soal (Cards) | `GET` | `/api/cards/{id}` | Ambil detail 1 soal |
| Bank Soal (Cards) | `POST` | `/api/cards` | Tambah soal baru |
| Bank Soal (Cards) | `PUT` / `PATCH` | `/api/cards/{id}` | Ubah soal |
| Bank Soal (Cards) | `DELETE` | `/api/cards/{id}` | Hapus soal |
| Leaderboard | `GET` | `/api/leaderboard` | Ambil **Top 10** skor tertinggi (`total_poin` desc) |
| Leaderboard | `POST` | `/api/leaderboard` | Kirim skor pemain selesai bermain |
| Leaderboard | `DELETE` | `/api/leaderboard/{id}` | Hapus 1 entri skor |

> **Catatan:** Saat ini semua endpoint `/api/*` belum memakai autentikasi (tanpa token). Cocok untuk pengembangan lokal/demo, namun sebelum rilis publik sebaiknya ditambahkan autentikasi serta validasi skor di sisi server.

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
