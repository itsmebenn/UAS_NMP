# Dokumentasi Web Service API — OmniShelf

Dokumentasi lengkap untuk seluruh endpoint PHP Web Service pada proyek **OmniShelf** (`ws/`). Dokumentasi ini mencakup arsitektur kode, cara kerja internal, parameter, cara penggunaan (`cURL` / Postman / Android Volley), serta contoh output JSON yang dihasilkan.

---

## Daftar Isi

1. [Gambaran Umum & Arsitektur Kode](#1-gambaran-umum--arsitektur-kode)
2. [Ringkasan Endpoint](#2-ringkasan-endpoint)
3. [Skema JSON `metadata`](#3-skema-json-metadata)
4. [Detail Endpoint](#4-detail-endpoint)
   - [4.1 Register User (`register.php`)](#41-register-user-registerphp)
   - [4.2 Login User (`login.php`)](#42-login-user-loginphp)
   - [4.3 Ambil Profil Publik User (`get_profile.php`)](#43-ambil-profil-publik-user-get_profilephp)
   - [4.4 Ambil Data Followers / Following (`get_followers.php`)](#44-ambil-data-followers--following-get_followersphp)
   - [4.5 Ambil Daftar Genre (`get_genre.php`)](#45-ambil-daftar-genre-get_genrephp)
   - [4.6 Ambil Data & Detail Media (`get_media.php`)](#46-ambil-data--detail-media-get_mediaphp)
   - [4.7 Ambil Daftar Review (`get_reviews.php`)](#47-ambil-daftar-review-get_reviewsphp)
   - [4.9 Tambah Review (`add_reviews.php`)](#49-tambah-review-add_reviewsphp)
   - [4.10 Update Review (`update_reviews.php`)](#410-update-review-update_reviewsphp)
   - [4.11 Hapus Review (`delete_reviews.php`)](#411-hapus-review-delete_reviewsphp)
   - [4.12 Ambil Daftar Shelf (`get_shelf.php`)](#412-ambil-daftar-shelf-get_shelfphp)
   - [4.13 Tambah Item ke Shelf (`add_to_shelf.php`)](#413-tambah-item-ke-shelf-add_to_shelfphp)
   - [4.14 Update Status Shelf (`update_shelf.php`)](#414-update-status-shelf-update_shelfphp)
   - [4.15 Buat Collection (`create_collection.php`)](#415-buat-collection-create_collectionphp)
   - [4.16 Ambil Daftar Collection (`get_collection.php`)](#416-ambil-daftar-collection-get_collectionphp)
   - [4.17 Update Collection (`update_collection.php`)](#417-update-collection-update_collectionphp)
   - [4.18 Hapus Collection (`delete_collection.php`)](#418-hapus-collection-delete_collectionphp)
   - [4.19 Tambah Media ke Collection (`add_to_collection.php`)](#419-tambah-media-ke-collection-add_to_collectionphp)
   - [4.20 Hapus Media dari Collection (`remove_from_collection.php`)](#420-hapus-media-dari-collection-remove_from_collectionphp)
   - [4.21 Ambil Social Feeds (`get_feeds.php`)](#421-ambil-social-feeds-get_feedsphp)
   - [4.22 Ganti Password (`update_password.php`)](#422-ganti-password-update_passwordphp)
   - [4.23 Ambil Detail Akun Lengkap (`get_account_detail.php`)](#423-ambil-detail-akun-lengkap-get_account_detailphp)
   - [4.24 Update Profil User (`update_profile.php`)](#424-update-profil-user-update_profilephp)
   - [4.25 Ambil Curated List (`get_curated_list.php`)](#425-ambil-curated-list-get_curated_listphp)
   - [4.26 Tambah Personal Note (`add_notes.php`)](#426-tambah-personal-note-add_notesphp)
   - [4.27 Update Personal Note (`update_notes.php`)](#427-update-personal-note-update_notesphp)
   - [4.28 Hapus Item dari Shelf (`remove_shelf.php`)](#428-hapus-item-dari-shelf-remove_shelfphp)
   - [4.29 Sinkronisasi Item Collection (`update_collection_item.php`)](#429-sinkronisasi-item-collection-update_collection_itemphp)
   - [4.30 Ringkasan Finished & Genre Shelf (`get_summary.php`)](#430-ringkasan-finished--genre-shelf-get_summaryphp)
   - [4.31 Ambil Rentang Tahun Rilis Media (`get_year_range.php`)](#431-ambil-rentang-tahun-rilis-media-get_year_rangephp)
   - [4.32 Update Visibilitas Shelf User (`update_shelf_visibility.php`)](#432-update-visibilitas-shelf-user-update_shelf_visibilityphp)
   - [4.33 Hapus Akun User (`delete_account.php`)](#433-hapus-akun-user-delete_accountphp)
   - [4.34 Hapus Personal Note (`delete_notes.php`)](#434-hapus-personal-note-delete_notesphp)
   - [4.35 Cek Status Follow (`check_follow.php`)](#435-cek-status-follow-check_followphp)
5. [Panduan Integrasi Android (Volley)](#5-panduan-integrasi-android-volley)

---

## 1. Gambaran Umum & Arsitektur Kode

### Base URL
Ganti `{BASE_URL}` sesuai environment tempat file PHP dijalankan:
- **Lokal (XAMPP/Laragon)**: `http://localhost/UAS_NMP/ws`
- **Emulator Android (AVD)**: `http://10.0.2.2/UAS_NMP/ws`
- **Hosting UBAYA**: `https://ubaya.xyz/native/160424057` *(sesuaikan dengan path folder upload Anda)*

### Pola Standar & Class `Koneksi` (`koneksi.php`)
Seluruh pengaturan header CORS/JSON, error reporting, dan koneksi MySQL dipusatkan di class **`Koneksi`** (`ws/koneksi.php`) sehingga tidak perlu ditulis ulang di setiap endpoint:

```php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();
```

1. **Header CORS & JSON**: Diatur otomatis di constructor `Koneksi`, mengizinkan akses lintas domain (`*`) dan memastikan seluruh output bertipe `application/json` dengan encoding `UTF-8`.
2. **Error Suppression + Strict MySQLi**: `error_reporting(0)` mencegah *PHP warning/notice* merusak struktur JSON, sedangkan `MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT` mengubah error SQL menjadi `mysqli_sql_exception` agar dapat ditangkap oleh blok `try/catch` dan dikembalikan sebagai JSON error yang rapi.
3. **Koneksi & Charset (Terpusat di `koneksi.php`)**:
   - Menggunakan `new mysqli(...)` diikuti `$this->conn->set_charset("utf8mb4");` agar karakter Unicode/emoji pada bio, review, dan judul media tersimpan dan terbaca utuh.
   - Untuk berpindah antara server hosting (`hybrid_160424057`) dan database lokal (`omnishelf_db`), cukup ubah konfigurasi kredensial di satu file saja: **`ws/koneksi.php`**.
4. **Prepared Statements**: Seluruh parameter input diikat menggunakan `?` dan `$stmt->bind_param(...)` untuk mencegah *SQL Injection*.
5. **Type Casting & Auto JSON Decode**:
   - Kolom numerik (`id`, `rating`, `release_year`, `followers_count`, `avg_rating`, dll.) di-cast ke `int` atau `float` sehingga tidak terkirim sebagai string pada JSON.
   - Kolom `metadata` (tabel `media_items`) yang tersimpan sebagai JSON string di MySQL otomatis di-decode menggunakan `json_decode(..., true)` bila valid JSON, dan tetap dikembalikan sebagai string bila bukan JSON.

### Format Response Standar

Semua endpoint mengembalikan JSON dengan key utama `"status"`:

- **Sukses (GET / Read)**:
  ```json
  {
    "status": "SUCCESS",
    "data": [ ... ]
  }
  ```
- **Sukses (POST / Write / Auth)**:
  ```json
  {
    "status": "SUCCESS",
    "message": "Pesan keberhasilan",
    "data": { ... }
  }
  ```
- **Gagal / Error**:
  ```json
  {
    "status": "ERROR",
    "message": "Penjelasan error"
  }
  ```

### Akun Dummy dari `seeder.sql`
Database seeder menyediakan 6 akun siap pakai (`rakha_dev`, `nadia_reads`, `dimas_play`, `clara_cine`, `bagas_beats`, `siti_lit`) dengan password default: **`password`** (tersimpan dalam bentuk hash bcrypt `$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi`).

---

## 2. Ringkasan Endpoint

| No | Endpoint | Method | Fungsi | Parameter Utama |
|---|---|---|---|---|
| 1 | `register.php` | `POST` | Mendaftarkan user baru | `username`, `password`, `name`, `email`, *(opsional)* `avatar_url`, `bio` |
| 2 | `login.php` | `POST` | Autentikasi user | `username` (atau `email`), `password` |
| 3 | `get_profile.php` | `GET` / `POST` | Profil publik user (tanpa `email`/`created_at`) + jumlah followers, review, & collection public | *(opsional)* `id` (`user_id`), `username`, `search`, `limit` |
| 4 | `get_followers.php` | `GET` / `POST` | Daftar followers / following user | *(opsional)* `id_user`, `type` (`followers`/`following`), `limit` |
| 5 | `get_genre.php` | `GET` / `POST` | Daftar seluruh genre, genre milik media, atau genre sesuai tipe media | *(opsional)* `id`, `id_media`, `type`/`category` (multi), `sort_by`, `direction`, `limit` |
| 6 | `get_media.php` | `GET` / `POST` | Katalog media ringkas (`show_extended=false`) atau detail lengkap + data personal user (`show_extended=true`) | *(opsional)* `id`, `type`/`category` (multi), `genre_id`/`genre_ids` (multi), `search`, `release_year`, `year_min`, `year_max`, `future` (`true`/`false`), `special` (`top_rated`/`trending`), `avg_rating`, `sort_by`, `direction`, `limit`, `user_id`, `show_extended` (default `false`) |
| 8 | `get_reviews.php` | `GET` / `POST` | Daftar review beserta info user & media | *(opsional)* `id_media`, `id_user`, `limit` |
| 9 | `add_reviews.php` | `POST` | Menambahkan review baru + sinkronisasi rating media | `id_user` (`user_id`), `id_media` (`media_id`), `rating` (1–5), *(opsional)* `comment` |
| 10 | `update_reviews.php` | `POST` | Mengubah rating/komentar review + sinkronisasi rating media | `id` atau (`id_user` + `id_media`), serta `rating` (1–5) dan/atau `comment` |
| 11 | `delete_reviews.php` | `POST` / `GET` | Menghapus review + sinkronisasi rating media | `id` atau (`id_user` + `id_media`) |
| 12 | `get_shelf.php` | `GET` / `POST` | Daftar shelf per status (`wishlist`, `in_progress`, `finished`) dengan struktur seragam seperti `get_collection.php` + kontrol privasi `viewer_id` | `user_id` (`id_user`), *(opsional)* `viewer_id`, `status`, `visibility`, `show_extended` (default `false`), `include_items`, plus filter/sort item (`type`/`category`, `genre_id`/`genre_ids`, `item_search`, `release_year`, `avg_rating`, `sort_by`, `direction`, `item_limit`) |
| 13 | `add_to_shelf.php` | `POST` | Menambahkan media ke shelf user | `id_user`, `id_media`, *(opsional)* `status` |
| 14 | `update_shelf.php` | `POST` | Mengubah status media di shelf user | `id_user`, `id_media`, `status` |
| 15 | `create_collection.php` | `POST` | Membuat koleksi baru | `user_id`, `name`, *(opsional)* `description`, `visibility` (`public`/`private`) |
| 16 | `get_collection.php` | `GET` / `POST` | Daftar koleksi ringkas (`show_extended=false`) atau lengkap beserta `items` (dengan kontrol privasi `viewer_id`) | *(opsional)* `id`, `user_id`, `viewer_id`, `visibility`, `search`, `show_extended` (default `false`), `include_items`, `limit`, plus filter/sort item (`type`/`category`, `genre_id`/`genre_ids`, `item_search`, `release_year`, `avg_rating`, `sort_by`, `direction`, `item_limit`) |
| 17 | `update_collection.php` | `POST` | Mengubah nama, deskripsi, atau visibility koleksi | `id`, *(opsional)* `user_id`, `name`, `description`, `visibility` |
| 18 | `delete_collection.php` | `POST` / `GET` | Menghapus koleksi beserta seluruh item di dalamnya | `id`, *(opsional)* `user_id` |
| 19 | `add_to_collection.php` | `POST` | Menambahkan media ke dalam koleksi | `collection_id`, `media_id`, *(opsional)* `user_id` |
| 20 | `remove_from_collection.php` | `POST` / `GET` | Menghapus media dari koleksi | `collection_id`, `media_id`, *(opsional)* `user_id` |
| 21 | `get_feeds.php` | `GET` / `POST` | Social feed aktivitas teman yang di-follow (`wishlist`, `in_progress`, `finished`, `review`) | `user_id`, *(opsional)* `action_type` (multi), `include_self`, `limit`, `offset` |
| 22 | `update_password.php` | `POST` | Mengubah password akun user | `user_id` (atau `username`/`email`), `old_password`, `new_password`, *(opsional)* `confirm_password` |
| 23 | `get_account_detail.php` | `GET` / `POST` | Detail akun lengkap milik user (termasuk `email`, `created_at`, & statistik lengkap) | `user_id` (`id_user`/`id`), atau `username`, atau `email` |
| 24 | `update_profile.php` | `POST` | Memperbarui profil, upload avatar (`avatar_base64` / `avatar_url`), dan pengaturan privasi shelf user | `user_id` (`id_user`/`id`), *(opsional, min. 1)* `username`, `name`, `email`, `avatar_base64`, `avatar_url`, `bio`, `show_wishlist`, `show_in_progress`, `show_completed` |
| 25 | `get_curated_list.php` | `GET` / `POST` | Daftar curated list editorial untuk layar Browse (`show_extended=false` ringkas / `true` beserta `items`) | *(opsional)* `id`, `media_type` (multi), `search`, `list_sort_by`, `list_direction`, `limit`, `show_extended` (default `false`), `include_items`, plus filter/sort item (`type`/`category`, `genre_id`/`genre_ids`, `item_search`, `release_year`, `avg_rating`, `sort_by`, `direction`, `item_limit`) |
| 26 | `add_notes.php` | `POST` | Menambahkan catatan pribadi user pada media tertentu | `user_id` (`id_user`), `media_id` (`id_media`), `notes` (`note`) |
| 27 | `update_notes.php` | `POST` | Memperbarui isi catatan pribadi user | `id` (`note_id`) atau (`user_id` + `media_id`), dan `notes` (`note`) |
| 28 | `remove_shelf.php` | `POST` / `GET` | Menghapus media dari shelf user | `id_user` (`user_id`), `id_media` (`media_id`) |
| 29 | `update_collection_item.php` | `POST` | Menyinkronkan keanggotaan 1 media pada koleksi milik user (pola checkbox + submit: tambah baru, hapus yang di-uncheck, biarkan yang tetap) | `user_id`, `media_id`, *(opsional/bisa kosong)* `collection_id` (tunggal/CSV/JSON array/array POST) |
| 30 | `get_summary.php` | `GET` / `POST` | Ringkasan total media `finished` di shelf user beserta rincian jumlah per genre sesuai periode | `user_id` (`id_user`), *(opsional)* `period`/`filter` (`this_week`, `this_month`, `this_year`, `all_time`), `type`/`category`, `limit` |
| 31 | `get_year_range.php` | `GET` / `POST` | Mengambil tahun rilis paling tua (`min_year`) dan paling baru (`max_year`) dari tabel `media_items` | *(opsional)* `type`/`category` (multi), `future` (`true`/`false`) |
| 32 | `update_shelf_visibility.php` | `POST` | Mengubah visibilitas shelf user (`show_wishlist`, `show_in_progress`, `show_finished`/`show_completed`) | `user_id`, *(min. 1)* `show_wishlist`, `show_in_progress`, `show_finished` (`show_completed`) atau `status` + `visibility` |
| 33 | `delete_account.php` | `POST` | Menghapus akun user beserta seluruh data terkait (cascade) & menyinkronkan ulang rating media yang pernah direview | `user_id` (atau `username`/`email`), *(opsional)* `password` |
| 34 | `delete_notes.php` | `POST` / `GET` | Menghapus catatan pribadi user | `id` (`note_id`) atau (`user_id` + `media_id`) |
| 35 | `check_follow.php` | `GET` / `POST` | Mengecek apakah user `me` sudah mengikuti user `other` | `me` (`id_user1`/`follower_id`), `other` (`id_user2`/`following_id`) |

---

## 3. Skema JSON `metadata`

### `media_items.metadata` (berbeda per `type`)
- **`movie`**: `duration_minutes`, `external_url`, `trailer_url`, `cast`, `age_rating`, `studio`
- **`book`**: `publisher`, `page_count`, `isbn`, `external_url`
- **`music`**: `duration_seconds`, `external_url`, `record_label`
- **`game`**: `external_url`, `publisher`, `platform`, `estimated_hours`

---

## 4. Detail Endpoint

### 4.1 Register User (`register.php`)

- **File**: `ws/register.php`
- **Method**: `POST` (`application/x-www-form-urlencoded`)

#### Cara Kerja Kode
1. Memastikan 4 field wajib (`username`, `password`, `name`, `email`) dikirim dan tidak kosong.
2. Memvalidasi format `email` menggunakan `filter_var($email, FILTER_VALIDATE_EMAIL)`.
3. Mengecek tabel `users` (`WHERE username = ? OR email = ? LIMIT 1`) untuk membedakan pesan error apakah `username` atau `email` yang sudah terpakai.
4. Melakukan hashing password menggunakan `password_hash($passInput, PASSWORD_DEFAULT)` lalu menjalankan `INSERT INTO users`.
5. Mengambil `$c->insert_id` dan mengembalikan data profil user baru (tanpa `password`) dengan `followers_count: 0` dan `following_count: 0`.

#### Parameter Request (`POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `username` | string | Ya | Username unik (maks. 50 karakter) |
| `password` | string | Ya | Password plain text (otomatis di-hash di server) |
| `name` | string | Ya | Nama lengkap (maks. 100 karakter) |
| `email` | string | Ya | Email valid dan unik (maks. 100 karakter) |
| `avatar_url` | string | Tidak | URL foto profil (default `NULL`) |
| `bio` | string | Tidak | Bio singkat user (default `NULL`) |

#### Cara Penggunaan
```bash
curl -X POST "{BASE_URL}/register.php" \
  -d "username=budi_nmp" \
  -d "password=rahasia123" \
  -d "name=Budi Santoso" \
  -d "email=budi@omnishelf.app"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  {
    "status": "SUCCESS",
    "message": "Registration successful",
    "data": {
      "id": 7,
      "username": "budi_nmp",
      "name": "Budi Santoso",
      "email": "budi@omnishelf.app",
      "avatar_url": null,
      "bio": null,
      "show_wishlist": true,
      "show_in_progress": true,
      "show_completed": true,
      "followers_count": 0,
      "following_count": 0
    }
  }
  ```
- **Error** (field kosong / format email salah / duplikat):
  ```json
  { "status": "ERROR", "message": "username, password, name, and email are required" }
  { "status": "ERROR", "message": "Invalid email format" }
  { "status": "ERROR", "message": "Username already exists" }
  { "status": "ERROR", "message": "Email already exists" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan hasil registrasi |
| `data` | object | Objek profil user yang baru terdaftar |
| `data.id` | int | ID user hasil auto-increment |
| `data.username` | string | Username unik user |
| `data.name` | string | Nama lengkap user |
| `data.email` | string | Alamat email user |
| `data.avatar_url` | string \| null | URL foto profil user (`null` jika tidak diisi) |
| `data.bio` | string \| null | Bio singkat user (`null` jika tidak diisi) |
| `data.show_wishlist` | boolean | Pengaturan visibilitas aktivitas/shelf `wishlist` (default `true`) |
| `data.show_in_progress` | boolean | Pengaturan visibilitas aktivitas/shelf `in_progress` (default `true`) |
| `data.show_completed` | boolean | Pengaturan visibilitas aktivitas/shelf `completed` (default `true`) |
| `data.followers_count` | int | Jumlah follower awal (`0`) |
| `data.following_count` | int | Jumlah following awal (`0`) |

---

### 4.2 Login User (`login.php`)

- **File**: `ws/login.php`
- **Method**: `POST` (`application/x-www-form-urlencoded`)

#### Cara Kerja Kode
1. Membaca identifier login dari `$_POST['username']` (atau fallback ke `$_POST['email']`) serta `$_POST['password']`.
2. Mencari user dengan query `SELECT id, username, password, name, avatar_url FROM users WHERE username = ? OR email = ? LIMIT 1`.
3. Memverifikasi password dengan:
   ```php
   $isPasswordValid = password_verify($passInput, $user["password"]) || $passInput === $user["password"];
   ```
   Mendukung password ter-hash (`password_hash`/seeder bcrypt) maupun plain text untuk kebutuhan testing.
4. Jika cocok, hanya mengembalikan 4 field sesi inti pada `data`: `id`, `username`, `name`, dan `avatar_url`.

#### Parameter Request (`POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `username` | string | Ya* | Dapat diisi **username** maupun **email** |
| `email` | string | Opsional* | Alternatif jika client mengirim key `email` alih-alih `username` |
| `password` | string | Ya | Password akun |

#### Cara Penggunaan
```bash
curl -X POST "{BASE_URL}/login.php" \
  -d "username=rakha_dev" \
  -d "password=password"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  {
    "status": "SUCCESS",
    "message": "Login successful",
    "data": {
      "id": 1,
      "username": "rakha_dev",
      "name": "Rakha Pratama",
      "avatar_url": "https://ui-avatars.com/api/?name=Rakha+Pratama&background=1E293B&color=fff&size=256"
    }
  }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "Invalid username or password" }
  { "status": "ERROR", "message": "username and password are required" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan hasil autentikasi (`"Login successful"`) |
| `data` | object | Objek ringkas user yang berhasil login |
| `data.id` | int | ID unik user |
| `data.username` | string | Username user |
| `data.name` | string | Nama lengkap user |
| `data.avatar_url` | string \| null | URL foto profil user |

---

### 4.3 Ambil Profil Publik User (`get_profile.php`)

- **File**: `ws/get_profile.php`
- **Method**: `GET` atau `POST` (membaca dari `$_REQUEST`)

#### Cara Kerja Kode
1. Mengambil data profil publik user tanpa informasi pribadi (`password`, `email`, dan `created_at` tidak disertakan).
2. Menambahkan empat subquery statistik per user:
   - `followers_count`: jumlah user yang mengikuti (`f.id_user2 = u.id`).
   - `following_count`: jumlah user yang diikuti (`f.id_user1 = u.id`).
   - `reviews_count`: total review yang ditulis user (`r.id_user = u.id`).
   - `public_collections_count`: jumlah koleksi berstatus `visibility = 'public'` milik user ditambah `+1` untuk masing-masing `show_wishlist`, `show_in_progress`, dan `show_completed` yang bernilai `true` (`1`).
3. Mendukung filter berdasarkan `id` (`user_id`/`id_user`), `username`, atau pencarian `search` (`username`/`name`), serta opsional `limit`.

#### Parameter Request (`GET` / `POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` / `user_id` / `id_user` | int | Tidak | Filter berdasarkan ID user tertentu |
| `username` | string | Tidak | Filter berdasarkan username tertentu (diabaikan jika `id` diisi) |
| `search` | string | Tidak | Pencarian kata kunci pada `username` atau `name` (diabaikan jika `id`/`username` diisi) |
| `sort_by` | string | Tidak | Kolom pengurutan: `id` (default), `name`, `username`, `followers_count`, atau `reviews_count` |
| `direction` | string | Tidak | Arah pengurutan: `ascending` (`asc`) atau `descending` (`desc`) — default `ASC` untuk `id`/`name`/`username`, `DESC` untuk count |
| `limit` | int | Tidak | Membatasi jumlah maksimum profil yang dikembalikan (`LIMIT ?`, harus > 0) |

#### Cara Penggunaan
```bash
# Ambil semua profil publik
curl "{BASE_URL}/get_profile.php"

# Ambil profil publik user dengan id = 1
curl "{BASE_URL}/get_profile.php?id=1"

# Cari user berdasarkan nama/username
curl "{BASE_URL}/get_profile.php?search=rakha&limit=10"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  {
    "status": "SUCCESS",
    "data": [
      {
        "id": 1,
        "username": "rakha_dev",
        "name": "Rakha Pratama",
        "avatar_url": "https://ui-avatars.com/api/?name=Rakha+Pratama&background=1E293B&color=fff&size=256",
        "bio": "Penggemar berat Sci-Fi, Cyberpunk, dan RPG dengan cerita mendalam.",
        "show_wishlist": true,
        "show_in_progress": true,
        "show_completed": true,
        "followers_count": 4,
        "following_count": 4,
        "reviews_count": 17,
        "public_collections_count": 4
      }
    ]
  }
  ```
- **Data kosong**:
  ```json
  { "status": "ERROR", "message": "No data found" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `data` | array\<object\> | Daftar profil publik user |
| `data[].id` | int | ID unik user |
| `data[].username` | string | Username user |
| `data[].name` | string | Nama lengkap user |
| `data[].avatar_url` | string \| null | URL foto profil user |
| `data[].bio` | string \| null | Bio singkat user |
| `data[].show_wishlist` | boolean | Pengaturan visibilitas `wishlist` user |
| `data[].show_in_progress` | boolean | Pengaturan visibilitas `in_progress` user |
| `data[].show_completed` | boolean | Pengaturan visibilitas `completed` user |
| `data[].followers_count` | int | Jumlah follower user |
| `data[].following_count` | int | Jumlah following user |
| `data[].reviews_count` | int | Jumlah total review yang ditulis user |
| `data[].public_collections_count` | int | Jumlah koleksi publik (`visibility = 'public'`) + 1 per flag `show_wishlist`, `show_in_progress`, `show_completed` yang bernilai `true` |

---

### 4.4 Ambil Data Followers / Following (`get_followers.php`)

- **File**: `ws/get_followers.php`
- **Method**: `GET` atau `POST`

#### Cara Kerja Kode
Mengacu pada definisi tabel `followers` di `schema.sql`: `id_user1` adalah **follower** (yang mengikuti) dan `id_user2` adalah **following** (yang diikuti).
1. **Jika `id_user` dikirim dan `type` = `followers` (default)**:
   - Melakukan `JOIN users u ON f.id_user1 = u.id WHERE f.id_user2 = ?` untuk mengambil profil seluruh user yang mengikuti `id_user`, diurutkan dari yang terbaru (`f.created_at DESC`).
2. **Jika `id_user` dikirim dan `type` = `following`**:
   - Melakukan `JOIN users u ON f.id_user2 = u.id WHERE f.id_user1 = ?` untuk mengambil profil seluruh user yang diikuti oleh `id_user`.
3. **Jika `id_user` tidak dikirim**:
   - Mengambil seluruh pasangan relasi pada tabel `followers` dengan 2 kali `JOIN users` (`u1` sebagai follower, `u2` sebagai following).

#### Parameter Request (`GET` / `POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id_user` | int | Tidak | ID user target |
| `type` | string | Tidak | `followers` (default) atau `following` (berlaku jika `id_user` diisi) |
| `sort_by` | string | Tidak | Kolom pengurutan: `followed_at`/`created_at` (default), `id`, `name`, atau `username` (tanpa `id_user`: juga mendukung `follower_id`, `following_id`, `follower_name`, `following_name`) |
| `direction` | string | Tidak | Arah pengurutan: `ascending` (`asc`) atau `descending` (`desc`) — default `ASC` untuk `id`/`name`/`username`, `DESC` untuk tanggal |
| `limit` | int | Tidak | Membatasi jumlah maksimum data yang dikembalikan (`LIMIT ?`, harus > 0) |

#### Cara Penggunaan
```bash
# Daftar follower milik user id=1
curl "{BASE_URL}/get_followers.php?id_user=1"

# Daftar user yang diikuti oleh user id=1 (maksimal 5 data)
curl "{BASE_URL}/get_followers.php?id_user=1&type=following&limit=5"

# Seluruh relasi followers di database
curl "{BASE_URL}/get_followers.php"
```

#### Output yang Dihasilkan
- **Sukses (dengan `id_user=1`)**:
  ```json
  {
    "status": "SUCCESS",
    "data": [
      {
        "id": 2,
        "username": "nadia_reads",
        "name": "Nadia Kusuma",
        "avatar_url": "https://ui-avatars.com/api/?name=Nadia+Kusuma&background=6D28D9&color=fff&size=256",
        "bio": "Pembaca novel fiksi sejarah & fantasi. Sering dengerin lagu pop dan indie lokal sambil baca.",
        "followed_at": "2026-11-25 06:39:19"
      }
    ]
  }
  ```
- **Sukses (tanpa `id_user`)**:
  ```json
  {
    "status": "SUCCESS",
    "data": [
      {
        "follower_id": 1,
        "follower_username": "rakha_dev",
        "follower_name": "Rakha Pratama",
        "follower_avatar_url": "https://ui-avatars.com/api/?name=Rakha+Pratama&background=1E293B&color=fff&size=256",
        "following_id": 2,
        "following_username": "nadia_reads",
        "following_name": "Nadia Kusuma",
        "following_avatar_url": "https://ui-avatars.com/api/?name=Nadia+Kusuma&background=6D28D9&color=fff&size=256",
        "created_at": "2026-11-25 06:39:19"
      }
    ]
  }
  ```
- **Data kosong**:
  ```json
  { "status": "ERROR", "message": "No data found" }
  ```

#### Struktur Variabel Output (Sukses)
**Jika parameter `id_user` dikirim (`type=followers` atau `type=following`)**:
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `data` | array\<object\> | Daftar user follower atau following |
| `data[].id` | int | ID user terkait |
| `data[].username` | string | Username user terkait |
| `data[].name` | string | Nama lengkap user terkait |
| `data[].avatar_url` | string \| null | URL foto profil user terkait |
| `data[].bio` | string \| null | Bio singkat user terkait |
| `data[].followed_at` | string | Waktu mulai follow (`YYYY-MM-DD HH:MM:SS`) |

**Jika parameter `id_user` tidak dikirim**:
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `data` | array\<object\> | Seluruh pasangan relasi follow di database |
| `data[].follower_id` | int | ID user yang mengikuti (`id_user1`) |
| `data[].follower_username` | string | Username follower |
| `data[].follower_name` | string | Nama lengkap follower |
| `data[].follower_avatar_url` | string \| null | URL avatar follower |
| `data[].following_id` | int | ID user yang diikuti (`id_user2`) |
| `data[].following_username` | string | Username user yang diikuti |
| `data[].following_name` | string | Nama lengkap user yang diikuti |
| `data[].following_avatar_url` | string \| null | URL avatar user yang diikuti |
| `data[].created_at` | string | Waktu relasi follow dibuat |

---

### 4.5 Ambil Daftar Genre (`get_genre.php`)

- **File**: `ws/get_genre.php`
- **Method**: `GET` atau `POST`

#### Cara Kerja Kode
1. Jika `id_media` dikirim (> 0), memfilter genre milik media tersebut melalui `EXISTS` pada `genres_media`.
2. Jika `id` dikirim (> 0), mengambil satu genre berdasarkan `id` (diabaikan jika `id_media` diisi).
3. Jika `type` (alias `category`) dikirim, hanya mengambil genre yang dimiliki minimal 1 media dengan tipe tersebut (`movie`, `book`, `music`, `game`; mendukung tunggal maupun banyak dipisah koma/array) menggunakan `EXISTS` pada `genres_media JOIN media_items` agar tidak terjadi duplikasi.
4. Mendukung pengurutan `sort_by` (`name` default atau `id`) dan `direction` (`asc` default atau `desc`), serta `limit`.

#### Parameter Request (`GET` / `POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id_media` | int | Tidak | Mengambil daftar genre dari media tertentu |
| `id` | int | Tidak | Mengambil satu genre berdasarkan ID (diabaikan jika `id_media` diisi) |
| `type` / `category` | string / array | Tidak | Filter genre berdasarkan tipe media (`movie`, `book`, `music`, `game`), dipisah koma (`movie,game`) atau array (`type[]=movie&type[]=game`) |
| `sort_by` | string | Tidak | Kolom pengurutan: `name` (default) atau `id` |
| `direction` | string | Tidak | Arah pengurutan: `ascending` (`asc`, default) atau `descending` (`desc`) |
| `limit` | int | Tidak | Membatasi jumlah maksimum data yang dikembalikan (`LIMIT ?`, harus > 0) |

#### Cara Penggunaan
```bash
# Semua genre
curl "{BASE_URL}/get_genre.php"

# Genre khusus untuk kategori movie
curl "{BASE_URL}/get_genre.php?type=movie"

# Genre untuk movie dan game, urut berdasarkan id
curl "{BASE_URL}/get_genre.php?type=movie,game&sort_by=id&direction=asc"

# Genre milik media id=1
curl "{BASE_URL}/get_genre.php?id_media=1"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  {
    "status": "SUCCESS",
    "data": [
      { "id": 8, "name": "Action" },
      { "id": 9, "name": "Adventure" },
      { "id": 19, "name": "Animation" }
    ]
  }
  ```
- **Data kosong**:
  ```json
  { "status": "ERROR", "message": "No data found" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `data` | array\<object\> | Daftar genre |
| `data[].id` | int | ID unik genre |
| `data[].name` | string | Nama genre |

---

### 4.6 Ambil Data & Detail Media (`get_media.php`)

- **File**: `ws/get_media.php`
- **Method**: `GET` atau `POST`

#### Cara Kerja Kode
1. Membangun klausa `WHERE` secara dinamis berdasarkan parameter filter opsional (`id`, `type`/`category`, `genre_id`/`genre_ids`, `search`, `release_year`, `future`, `special`, `avg_rating`) menggunakan prepared statement dengan spread operator (`$stmt->bind_param($types, ...$params)`).
   - **Multiple category (`type` atau `category`)**: Memecah string dipisah koma (misal `movie,game`) maupun array (`type[]=movie&type[]=game`), lalu memfilter dengan `m.type IN (?, ...)`.
   - **Multiple genre (`genre_id` atau `genre_ids`)**: Memecah string dipisah koma (misal `1,2,3`) maupun array (`genre_id[]=1&genre_id[]=2`), memfilter dengan `EXISTS (SELECT 1 FROM genres_media gm WHERE gm.media_items_id = m.id AND gm.genre_id IN (?, ...))` sehingga tidak menghasilkan duplikasi baris.
   - Jika `search` dikirim, mencocokkan `%search%` pada kolom `m.title` maupun `m.creator`.
   - Jika `release_year` dikirim (> 0), memfilter media yang rilis tepat pada tahun tersebut (`m.release_year = ?`).
   - Jika `year_min` (alias `min_year`) dan/atau `year_max` (alias `max_year`) dikirim (> 0), memfilter rentang tahun rilis (`m.release_year >= ?` dan/atau `m.release_year <= ?`).
   - Jika `future` dikirim:
     - `future=true` / `1`: hanya mengambil media yang belum rilis (`m.release_year > tahun saat ini`).
     - `future=false` / `0`: hanya mengambil media yang sudah rilis (`m.release_year <= tahun saat ini`).
     - Tidak dikirim: tidak memfilter (mengembalikan semua media).
   - Jika `special` dikirim (dapat digabung dengan seluruh filter lain seperti `type`, `genre_id`, `future`, `limit`, `show_extended`, dll.):
     - `top_rated`: mengambil media yang memiliki rating (`m.rating_count > 0 OR m.avg_rating > 0`) dan secara default mengurutkannya dari `m.avg_rating DESC, m.rating_count DESC, m.id DESC`.
     - `trending`: mengambil media yang pernah disimpan ke wishlist (`shelf.status = 'wishlist'`) atau `collection_items` oleh seluruh pengguna (`total_saves > 0`) dan secara default mengurutkannya dari total simpan terbanyak (`(wishlist_count + collection_save_count) DESC, m.avg_rating DESC, m.id DESC`).
   - Jika `avg_rating` dikirim (numerik), memfilter media dengan rata-rata rating minimal sebesar nilai tersebut (`m.avg_rating >= ?`).
2. Mengurutkan hasil secara aman menggunakan whitelist kolom `sort_by` (`title` -> `m.title`, `year`/`release_year` -> `m.release_year`, `avg_rating` -> `m.avg_rating`) dan `direction` (`ascending`/`asc` -> `ASC`, `descending`/`desc` -> `DESC`, default `DESC`). Jika `sort_by` tidak dikirim, urutan mengikuti mode `special` (`top_rated` / `trending`) atau default `m.avg_rating`.
3. **Mode Ringkas (`show_extended=false`, default)**:
   - Mengambil dan mengembalikan 12 field: `id`, `title`, `type`, `creator`, `release_year`, `description`, `poster_url`, `banner_url`, `avg_rating`, `rating_count`, `shelf_status`, dan `collection_ids`.
   - Jika `user_id` dikirim (> 0), melampirkan `shelf_status` (dari tabel `shelf`) dan `collection_ids` (array integer ID koleksi milik `user_id` yang menyimpan media ini, atau `null` jika tidak ada). Jika `user_id` tidak dikirim, keduanya bernilai `null`.
4. **Mode Lengkap (`show_extended=true` atau `1`)**:
   - Mengambil seluruh field `media_items` (dengan `metadata` otomatis di-decode JSON) + daftar `genres`.
   - Jika `user_id` dikirim (> 0), melampirkan data personal milik user tersebut:
     - `my_rating` & `my_review`: dari tabel `reviews` (`id_user = user_id AND id_media = media_id`), atau `null` jika belum pernah review.
     - `shelf_status`: dari tabel `shelf` (`wishlist`, `in_progress`, `finished`), atau `null` jika belum masuk shelf.
     - `collection_ids`: JSON array berisi integer `collection_id` milik `user_id` (`collections.user_id = user_id`) yang menyimpan media ini, atau `null` jika tidak ada.
     - `personal_notes`: JSON array berisi catatan pribadi milik `user_id` pada media ini (`id`, `notes`, `created_at`, `updated_at`), atau `null` jika tidak ada.
   - Jika `user_id` tidak dikirim, kelima field personal di atas dikembalikan sebagai `null`.

#### Parameter Request (`GET` / `POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | int | Tidak | Filter 1 media berdasarkan ID |
| `type` / `category` | string / array | Tidak | Filter satu atau beberapa kategori (`movie`, `book`, `music`, `game`), dipisah koma (`movie,game`) atau array (`type[]=movie&type[]=game`) |
| `genre_id` / `genre_ids` | string / array | Tidak | Filter satu atau beberapa ID genre, dipisah koma (`1,2,3`) atau array (`genre_id[]=1&genre_id[]=2`) |
| `search` | string | Tidak | Pencarian kata kunci pada `title` atau `creator` |
| `release_year` | int | Tidak | Filter berdasarkan tahun rilis persis (`m.release_year = ?`) |
| `year_min` / `min_year` | int | Tidak | Filter batas bawah tahun rilis (`m.release_year >= ?`) |
| `year_max` / `max_year` | int | Tidak | Filter batas atas tahun rilis (`m.release_year <= ?`) |
| `future` | boolean | Tidak | `true`/`1` untuk hanya media belum rilis (`m.release_year > tahun saat ini`); `false`/`0` untuk hanya media sudah rilis (`m.release_year <= tahun saat ini`); kosongkan untuk semua |
| `special` | string | Tidak | Mode khusus: `top_rated` (rating tertinggi, `rating_count > 0`) atau `trending` (paling banyak disimpan ke wishlist / collection seluruh pengguna). Dapat digabung dengan semua parameter lain |
| `avg_rating` | float | Tidak | Filter rating rata-rata minimal (`m.avg_rating >= ?`), misal `4` atau `4.5` |
| `sort_by` | string | Tidak | Kolom pengurutan: `id`, `title`/`name`, `year` (`release_year`), atau `avg_rating` (default `avg_rating` jika tanpa `special`) |
| `direction` | string | Tidak | Arah pengurutan: `ascending` (`asc`) atau `descending` (`desc`) — default `ASC` untuk `id`/`title`/`name`, `DESC` untuk lainnya |
| `limit` | int | Tidak | Membatasi jumlah maksimum data yang dikembalikan (`LIMIT ?`, harus > 0) |
| `show_extended` | boolean | Tidak | `false` (default) untuk daftar/preview ringkas (12 field termasuk `shelf_status` & `collection_ids`); `true` / `1` untuk detail lengkap + `genres` + `metadata` + seluruh data personal user |
| `user_id` / `id_user` | int | Tidak | ID user yang sedang login: pada `show_extended=false` mengambil `shelf_status` & `collection_ids`; pada `show_extended=true` juga mengambil `my_rating`, `my_review`, dan `personal_notes` |

#### Cara Penggunaan
```bash
# Daftar ringkas media (default show_extended=false, tanpa user_id -> shelf_status & collection_ids bernilai null)
curl "{BASE_URL}/get_media.php"

# Daftar ringkas media beserta shelf_status & collection_ids milik user_id=1
curl "{BASE_URL}/get_media.php?show_extended=false&user_id=1"

# Filter multiple category (movie & game) dan multiple genre (Sci-Fi=1 & Cyberpunk=2), urut judul A-Z, maks 10 hasil
curl "{BASE_URL}/get_media.php?type=movie,game&genre_id=1,2&sort_by=title&direction=ascending&limit=10"

# Detail lengkap media id=1 untuk user_id=1
curl "{BASE_URL}/get_media.php?id=1&user_id=1&show_extended=true"

# Hanya media yang belum rilis (release_year > tahun saat ini)
curl "{BASE_URL}/get_media.php?future=true&sort_by=year&direction=ascending"

# Hanya media yang sudah rilis (release_year <= tahun saat ini)
curl "{BASE_URL}/get_media.php?future=false"

# Top rated movies (maks 10)
curl "{BASE_URL}/get_media.php?special=top_rated&type=movie&limit=10"

# Trending media yang paling banyak disimpan ke wishlist atau collection
curl "{BASE_URL}/get_media.php?special=trending&limit=10"

# Trending media upcoming (kombinasi special + future + type)
curl "{BASE_URL}/get_media.php?special=trending&future=true&type=movie,game"

# Filter rentang tahun rilis (2015–2024)
curl "{BASE_URL}/get_media.php?year_min=2015&year_max=2024&sort_by=year&direction=descending"
```

#### Output yang Dihasilkan
- **Sukses (`show_extended=false`, default — contoh dengan `user_id=1`; tanpa `user_id`, `shelf_status` & `collection_ids` bernilai `null`)**:
  ```json
  {
    "status": "SUCCESS",
    "data": [
      {
        "id": 1,
        "title": "Blade Runner 2049",
        "type": "movie",
        "creator": "Denis Villeneuve",
        "release_year": 2017,
        "description": "Seorang Blade Runner muda bernama K menemukan rahasia lama yang terkubur dan berpotensi menjerumuskan sisa peradaban manusia ke dalam kekacauan, membawanya mencari Rick Deckard yang telah hilang selama 30 tahun.",
        "poster_url": "https://image.tmdb.org/t/p/w500/gajva2L0rPYkEWjzgFlBXCAVBE5.jpg",
        "banner_url": "https://image.tmdb.org/t/p/original/ilRyazdMJwN05exqhwK4tMKBYZs.jpg",
        "avg_rating": 0,
        "rating_count": 0,
        "shelf_status": "finished",
        "collection_ids": [1]
      }
    ]
  }
  ```
- **Sukses (`show_extended=true`, `id=1&user_id=1`)**:
  ```json
  {
    "status": "SUCCESS",
    "data": [
      {
        "id": 1,
        "title": "Blade Runner 2049",
        "type": "movie",
        "creator": "Denis Villeneuve",
        "release_year": 2017,
        "metadata": {
          "duration_minutes": 164,
          "external_url": "https://www.netflix.com/search?q=Blade%20Runner%202049",
          "trailer_url": "https://www.youtube.com/results?search_query=Blade+Runner+2049+Official+Trailer",
          "cast": "Ryan Gosling, Harrison Ford, Ana de Armas, Jared Leto",
          "age_rating": "R",
          "studio": "Warner Bros., Alcon Entertainment"
        },
        "description": "Seorang Blade Runner muda bernama K menemukan rahasia lama yang terkubur dan berpotensi menjerumuskan sisa peradaban manusia ke dalam kekacauan, membawanya mencari Rick Deckard yang telah hilang selama 30 tahun.",
        "poster_url": "https://image.tmdb.org/t/p/w500/gajva2L0rPYkEWjzgFlBXCAVBE5.jpg",
        "banner_url": "https://image.tmdb.org/t/p/original/ilRyazdMJwN05exqhwK4tMKBYZs.jpg",
        "rating_sum": 0,
        "rating_count": 0,
        "avg_rating": 0,
        "created_at": "2026-11-25 06:39:19",
        "genres": [
          { "id": 2, "name": "Cyberpunk" },
          { "id": 5, "name": "Drama" },
          { "id": 11, "name": "Dystopian" },
          { "id": 7, "name": "Melancholic" },
          { "id": 1, "name": "Sci-Fi" }
        ],
        "my_rating": 5,
        "my_review": "Sinematografi Roger Deakins dan atmosfer cyberpunk-nya benar-benar magis. Cocok banget dilanjut baca Neuromancer!",
        "shelf_status": "finished",
        "collection_ids": [1],
        "personal_notes": [
          {
            "id": 1,
            "notes": "Perhatikan transisi warna oranye Las Vegas di babak ketiga — referensi palet warna bagus buat proyek UI tema cyberpunk.",
            "created_at": "2026-11-28 08:11:25",
            "updated_at": "2026-11-28 08:11:25"
          }
        ]
      }
    ]
  }
  ```
- **Data kosong**:
  ```json
  { "status": "ERROR", "message": "No data found" }
  ```

#### Struktur Variabel Output (Sukses)
**Mode `show_extended=false` *(default)***:
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `data` | array\<object\> | Daftar media ringkas |
| `data[].id` | int | ID unik media |
| `data[].title` | string | Judul media |
| `data[].type` | string | Kategori media (`movie`, `book`, `music`, `game`) |
| `data[].creator` | string | Kreator media |
| `data[].release_year` | int | Tahun rilis |
| `data[].description` | string \| null | Sinopsis/deskripsi media |
| `data[].poster_url` | string \| null | URL gambar poster media |
| `data[].banner_url` | string \| null | URL gambar banner/backdrop media |
| `data[].avg_rating` | float | Rata-rata rating media (`0.00`–`5.00`) |
| `data[].rating_count` | int | Jumlah total review media |
| `data[].shelf_status` | string \| null | Status shelf milik `user_id` (`wishlist`, `in_progress`, `finished`, atau `null` jika belum masuk shelf / tanpa `user_id`) |
| `data[].collection_ids` | array\<int\> \| null | Array ID koleksi milik `user_id` yang menyimpan media ini (`null` jika tidak ada / tanpa `user_id`) |

**Mode `show_extended=true`**:
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `data` | array\<object\> | Daftar detail lengkap media |
| `data[].id` | int | ID unik media |
| `data[].title` | string | Judul media |
| `data[].type` | string | Kategori media (`movie`, `book`, `music`, `game`) |
| `data[].creator` | string | Kreator media |
| `data[].release_year` | int | Tahun rilis |
| `data[].metadata` | object \| string \| null | Informasi tambahan per tipe media (otomatis di-decode dari JSON) |
| `data[].description` | string \| null | Sinopsis/deskripsi media |
| `data[].poster_url` | string \| null | URL gambar poster media |
| `data[].banner_url` | string \| null | URL gambar banner/backdrop media |
| `data[].rating_sum` | int | Total akumulasi seluruh skor rating |
| `data[].rating_count` | int | Jumlah total review yang masuk |
| `data[].avg_rating` | float | Rata-rata rating media (`0.00`–`5.00`) |
| `data[].created_at` | string | Waktu media ditambahkan ke database |
| `data[].genres` | array\<object\> | Daftar genre media |
| `data[].genres[].id` | int | ID genre |
| `data[].genres[].name` | string | Nama genre |
| `data[].my_rating` | int \| null | Rating (`1`–`5`) milik `user_id` (`null` jika belum review / tanpa `user_id`) |
| `data[].my_review` | string \| null | Komentar review milik `user_id` (`null` jika tidak ada) |
| `data[].shelf_status` | string \| null | Status shelf milik `user_id` (`wishlist`, `in_progress`, `finished`, atau `null`) |
| `data[].collection_ids` | array\<int\> \| null | Array ID koleksi milik `user_id` yang menyimpan media ini (`null` jika tidak ada) |
| `data[].personal_notes` | array\<object\> \| null | Daftar catatan pribadi milik `user_id` pada media ini (`null` jika tidak ada) |
| `data[].personal_notes[].id` | int | ID catatan pribadi |
| `data[].personal_notes[].notes` | string | Isi teks catatan pribadi |
| `data[].personal_notes[].created_at` | string | Waktu catatan dibuat |
| `data[].personal_notes[].updated_at` | string | Waktu terakhir catatan diperbarui |

---

### 4.7 Ambil Daftar Review (`get_reviews.php`)

- **File**: `ws/get_reviews.php`
- **Method**: `GET` atau `POST`

#### Cara Kerja Kode
1. Mengambil data dari tabel `reviews r` yang di-`JOIN` dengan tabel `users u` (mengambil `username`, `user_name`, `avatar_url`) dan `media_items m` (mengambil `media_title`, `media_type`, `media_creator`, `media_year`, `media_poster_url`, `media_banner_url`).
2. Mendukung filter dinamis berdasarkan `id_media`, `id_user`, atau kombinasi keduanya.
3. Mengurutkan hasil dari review paling baru diperbarui (`ORDER BY r.updated_at DESC`), memanfaatkan index `idx_reviews_media_updated (id_media, updated_at)`.

#### Parameter Request (`GET` / `POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id_media` | int | Tidak | Filter seluruh review untuk media tertentu |
| `id_user` | int | Tidak | Filter seluruh review yang ditulis oleh user tertentu |
| `sort_by` | string | Tidak | Kolom pengurutan: `updated_at` (default), `id`, `rating`, `name`/`user_name`, atau `media_title` |
| `direction` | string | Tidak | Arah pengurutan: `ascending` (`asc`) atau `descending` (`desc`) — default `ASC` untuk `id`/`name`/`media_title`, `DESC` untuk `updated_at`/`rating` |
| `limit` | int | Tidak | Membatasi jumlah maksimum review yang dikembalikan (`LIMIT ?`, harus > 0) |

#### Cara Penggunaan
```bash
# 5 review terbaru untuk media id=1
curl "{BASE_URL}/get_reviews.php?id_media=1&limit=5"

# Semua review yang ditulis oleh user id=1
curl "{BASE_URL}/get_reviews.php?id_user=1"

# Cek review spesifik user id=1 pada media id=1
curl "{BASE_URL}/get_reviews.php?id_user=1&id_media=1"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  {
    "status": "SUCCESS",
    "data": [
      {
        "id": 1,
        "id_user": 1,
        "id_media": 1,
        "rating": 5,
        "comment": "Sinematografi Roger Deakins dan atmosfer cyberpunk-nya benar-benar magis. Cocok banget dilanjut baca Neuromancer!",
        "updated_at": "2026-11-25 06:39:19",
        "username": "rakha_dev",
        "user_name": "Rakha Pratama",
        "avatar_url": "https://ui-avatars.com/api/?name=Rakha+Pratama&background=1E293B&color=fff&size=256",
        "media_title": "Blade Runner 2049",
        "media_type": "movie",
        "media_creator": "Denis Villeneuve",
        "media_year": 2017,
        "media_poster_url": "https://image.tmdb.org/t/p/w500/gajva2L0rPYkEWjzgFlBXCAVBE5.jpg",
        "media_banner_url": "https://image.tmdb.org/t/p/original/ilRyazdMJwN05exqhwK4tMKBYZs.jpg"
      }
    ]
  }
  ```
- **Data kosong**:
  ```json
  { "status": "ERROR", "message": "No data found" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `data` | array\<object\> | Daftar review |
| `data[].id` | int | ID unik review |
| `data[].id_user` | int | ID user penulis review |
| `data[].id_media` | int | ID media yang direview |
| `data[].rating` | int | Nilai rating (`1`–`5`) |
| `data[].comment` | string \| null | Isi komentar ulasan |
| `data[].updated_at` | string | Waktu terakhir review dibuat/diperbarui |
| `data[].username` | string | Username penulis review |
| `data[].user_name` | string | Nama lengkap penulis review |
| `data[].avatar_url` | string \| null | URL avatar penulis review |
| `data[].media_title` | string | Judul media yang direview |
| `data[].media_type` | string | Kategori media (`movie`, `book`, `music`, `game`) |
| `data[].media_creator` | string | Kreator media yang direview |
| `data[].media_year` | int | Tahun rilis media yang direview |
| `data[].media_poster_url` | string \| null | URL poster media yang direview |
| `data[].media_banner_url` | string \| null | URL banner media yang direview |

---

### 4.9 Tambah Review (`add_reviews.php`)

- **File**: `ws/add_reviews.php`
- **Method**: `POST` (`application/x-www-form-urlencoded`)

#### Cara Kerja Kode
1. Memvalidasi parameter wajib `id_user` (atau alias `user_id`), `id_media` (atau alias `media_id`), dan `rating` (`1`–`5`).
2. Membuka transaksi database (`begin_transaction()`), lalu menjalankan `INSERT INTO reviews (id_user, id_media, rating, comment)`.
3. Menghitung ulang dan menyinkronkan kolom `rating_sum`, `rating_count`, dan `avg_rating` pada tabel `media_items` untuk `id_media` terkait.
4. Mencatat aktivitas baru ke tabel `activities` (`action_type = 'review'`, `review_id = $newId`) untuk social feed, lalu `commit()`.
5. Menangani error duplikat `unique_user_media_review` (kode `1062`) dan foreign key tidak valid (kode `1452`) dengan `rollback()`.

#### Parameter Request (`POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id_user` / `user_id` | int | Ya | ID user yang memberi review |
| `id_media` / `media_id` | int | Ya | ID media yang direview |
| `rating` | int | Ya | Nilai rating antara `1` hingga `5` |
| `comment` | string | Tidak | Komentar ulasan (default `NULL`) |

#### Cara Penggunaan
```bash
curl -X POST "{BASE_URL}/add_reviews.php" \
  -d "id_user=1" \
  -d "id_media=10" \
  -d "rating=5" \
  -d "comment=Film drama musik paling menegangkan!"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  {
    "status": "SUCCESS",
    "message": "Review added",
    "data": {
      "id": 86,
      "id_user": 1,
      "id_media": 10,
      "rating": 5,
      "comment": "Film drama musik paling menegangkan!"
    }
  }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "id_user, id_media, and rating are required" }
  { "status": "ERROR", "message": "rating must be between 1 and 5" }
  { "status": "ERROR", "message": "User has already reviewed this media" }
  { "status": "ERROR", "message": "Invalid id_user or id_media" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan keberhasilan (`"Review added"`) |
| `data` | object | Data review yang baru dibuat |
| `data.id` | int | ID review hasil auto-increment |
| `data.id_user` | int | ID user penulis review |
| `data.id_media` | int | ID media yang direview |
| `data.rating` | int | Nilai rating (`1`–`5`) |
| `data.comment` | string \| null | Komentar review (`null` jika tidak diisi) |

---

### 4.10 Update Review (`update_reviews.php`)

- **File**: `ws/update_reviews.php`
- **Method**: `POST` (`application/x-www-form-urlencoded`)

#### Cara Kerja Kode
1. Mencari review yang akan diperbarui berdasarkan `id` review (jika `id_user` ikut dikirim, sekaligus memverifikasi kepemilikan `AND id_user = ?`) **atau** pasangan `id_user` + `id_media`.
2. Memastikan minimal salah satu dari `rating` (validasi `1`–`5`) atau `comment` dikirim; field yang tidak dikirim mempertahankan nilai sebelumnya.
3. Dalam satu transaksi, menjalankan `UPDATE reviews` lalu menyinkronkan ulang `rating_sum`, `rating_count`, dan `avg_rating` pada `media_items`.

#### Parameter Request (`POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | int | Ya* | ID review (*atau kirim pasangan `id_user` + `id_media`) |
| `id_user` / `user_id` | int | Opsional* | ID user (wajib jika tanpa `id`; atau untuk verifikasi kepemilikan bersama `id`) |
| `id_media` / `media_id` | int | Opsional* | ID media (wajib jika tanpa `id`) |
| `rating` | int | Opsional** | Nilai rating baru (`1`–`5`) |
| `comment` | string | Opsional** | Komentar baru (kirim string kosong untuk menghapus komentar menjadi `NULL`) |

> **Minimal salah satu dari `rating` atau `comment` wajib dikirim.

#### Cara Penggunaan
```bash
# Update menggunakan id_user & id_media
curl -X POST "{BASE_URL}/update_reviews.php" \
  -d "id_user=1" \
  -d "id_media=10" \
  -d "rating=4" \
  -d "comment=Setelah nonton ulang, tetap keren banget!"

# Atau update menggunakan id review
curl -X POST "{BASE_URL}/update_reviews.php" \
  -d "id=86" \
  -d "id_user=1" \
  -d "rating=5"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  {
    "status": "SUCCESS",
    "message": "Review updated",
    "data": {
      "id": 86,
      "id_user": 1,
      "id_media": 10,
      "rating": 4,
      "comment": "Setelah nonton ulang, tetap keren banget!"
    }
  }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "rating or comment is required to update" }
  { "status": "ERROR", "message": "rating must be a number between 1 and 5" }
  { "status": "ERROR", "message": "rating must be between 1 and 5" }
  { "status": "ERROR", "message": "Provide review id, or both id_user and id_media" }
  { "status": "ERROR", "message": "Review not found" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan keberhasilan (`"Review updated"`) |
| `data` | object | Data review setelah diperbarui |
| `data.id` | int | ID review yang diperbarui |
| `data.id_user` | int | ID user pemilik review |
| `data.id_media` | int | ID media yang direview |
| `data.rating` | int | Nilai rating terbaru (`1`–`5`) |
| `data.comment` | string \| null | Komentar terbaru (`null` jika dikosongkan) |

---

### 4.11 Hapus Review (`delete_reviews.php`)

- **File**: `ws/delete_reviews.php`
- **Method**: `POST` atau `GET` (membaca dari `$_REQUEST`)

#### Cara Kerja Kode
1. Mencari review berdasarkan `id` (plus opsional `id_user` untuk verifikasi kepemilikan) atau pasangan `id_user` + `id_media`.
2. Dalam satu transaksi, menghapus baris dari `reviews` (`DELETE FROM reviews WHERE id = ?`) dan menyinkronkan ulang `rating_sum`, `rating_count`, serta `avg_rating` pada `media_items` (kembali ke `0` / `0.00` jika tidak ada review tersisa).

#### Parameter Request (`POST` / `GET`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | int | Ya* | ID review (*atau kirim pasangan `id_user` + `id_media`) |
| `id_user` / `user_id` | int | Opsional* | ID user (wajib jika tanpa `id`; atau untuk verifikasi kepemilikan bersama `id`) |
| `id_media` / `media_id` | int | Opsional* | ID media (wajib jika tanpa `id`) |

#### Cara Penggunaan
```bash
# Hapus berdasarkan id_user & id_media
curl -X POST "{BASE_URL}/delete_reviews.php" \
  -d "id_user=1" \
  -d "id_media=10"

# Atau hapus berdasarkan id review
curl -X POST "{BASE_URL}/delete_reviews.php" \
  -d "id=86" \
  -d "id_user=1"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  { "status": "SUCCESS", "message": "Review deleted" }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "Provide review id, or both id_user and id_media" }
  { "status": "ERROR", "message": "Review not found" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan keberhasilan (`"Review deleted"`) |

---

### 4.12 Ambil Daftar Shelf (`get_shelf.php`)

- **File**: `ws/get_shelf.php`
- **Method**: `GET` atau `POST`

#### Cara Kerja Kode
1. Mengelompokkan shelf milik `user_id` (`id_user`, wajib) per status (`wishlist`, `in_progress`, `finished`; juga menerima alias filter `completed` -> `finished`) sehingga formatnya seragam dengan `get_collection.php`.
2. **Kontrol Privasi (`viewer_id`)**:
   - Menentukan `visibility` tiap status shelf dari tabel `users` (`show_wishlist`, `show_in_progress`, `show_completed`: `1` = `"public"`, `0` = `"private"`).
   - Jika `viewer_id == user_id` (pemilik melihat shelf sendiri): seluruh status (`public` & `private`) dapat diakses.
   - Jika `viewer_id != user_id` atau `viewer_id` tidak dikirim: hanya status shelf yang ber-visibility `"public"` yang dikembalikan.
3. **Mode Ringkas (`show_extended=false`, default)**:
   - Hanya mengembalikan 5 field per grup status: `status`, `item_count`, `visibility`, `poster_url`, dan `banner_url` dari 1 item terakhir yang ditambahkan (`ORDER BY s.created_at DESC, s.id_media DESC LIMIT 1`, bernilai `null` jika kosong).
4. **Mode Lengkap (`show_extended=true` atau `1`)**:
   - Mengembalikan struktur seperti `get_collection.php` (`user_id`, `visibility`, `updated_at`, `owner_username`, `owner_name`, `owner_avatar_url`, `item_count`, `items`) dengan `id` diganti menjadi `status` serta tanpa `name`, `description`, dan `created_at`.
   - Array `items` hanya berisi `id`, `title`, `poster_url`, dan `banner_url`, serta mendukung filter (`type`/`category` multi, `genre_id`/`genre_ids` multi, `item_search`/`search`, `release_year`, `avg_rating`), sorting (`sort_by`: `added_at`/`created_at`, `title`, `year`, `avg_rating`; `direction`: `ascending`/`descending`), dan `item_limit`/`limit`.

#### Parameter Request (`GET` / `POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `user_id` / `id_user` | int | Ya | ID pemilik shelf yang ingin dilihat |
| `viewer_id` | int | Tidak | ID user yang sedang login/melihat; wajib sama dengan `user_id` untuk melihat status yang flag `show_*`-nya `false` |
| `status` | string / array | Tidak | Filter status shelf: `wishlist`, `in_progress`, `finished` (alias `completed`), bisa dipisah koma atau array |
| `visibility` | string | Tidak | Filter `public` atau `private` (status `private` tetap hanya tampil bila `viewer_id == user_id`) |
| `show_extended` | boolean | Tidak | `false` (default) untuk output ringkas (`status`, `item_count`, `visibility`, `poster_url`, `banner_url`); `true`/`1` untuk detail lengkap + `items` (`id`, `title`, `poster_url`, `banner_url`) |
| `include_items` | boolean | Tidak | Hanya berlaku saat `show_extended=true`: `true` (default) untuk menyertakan array `items`, `false`/`0` untuk tanpa `items` |
| `type` / `category` | string / array | Tidak | *(Filter item, saat `show_extended=true`)* Filter satu atau beberapa kategori media (`movie,game` atau array) |
| `genre_id` / `genre_ids` | string / array | Tidak | *(Filter item, saat `show_extended=true`)* Filter satu atau beberapa ID genre (`1,2` atau array) |
| `item_search` / `search` | string | Tidak | *(Filter item, saat `show_extended=true`)* Pencarian kata kunci pada `title` atau `creator` media |
| `release_year` | int | Tidak | *(Filter item, saat `show_extended=true`)* Filter tahun rilis media (`m.release_year = ?`) |
| `avg_rating` | float | Tidak | *(Filter item, saat `show_extended=true`)* Filter rating rata-rata minimal media (`m.avg_rating >= ?`) |
| `sort_by` | string | Tidak | *(Sort item, saat `show_extended=true`)* `added_at` / `created_at` (default), `id`, `title`/`name`, `year` (`release_year`), atau `avg_rating` |
| `direction` | string | Tidak | *(Sort item, saat `show_extended=true`)* `ascending` (`asc`) atau `descending` (`desc`) — default `ASC` untuk `id`/`title`/`name`, `DESC` untuk lainnya |
| `item_limit` / `limit` | int | Tidak | *(Limit item, saat `show_extended=true`)* Membatasi jumlah maksimum item per status shelf (`LIMIT ?`, harus > 0) |

#### Cara Penggunaan
```bash
# Ringkasan shelf milik user 5 dilihat oleh user 5 sendiri (show_extended=false)
curl "{BASE_URL}/get_shelf.php?user_id=5&viewer_id=5"

# Ringkasan shelf milik user 5 dilihat oleh user 10 (hanya status public; in_progress tersembunyi karena show_in_progress=0)
curl "{BASE_URL}/get_shelf.php?user_id=5&viewer_id=10"

# Detail lengkap shelf status finished milik user 5 beserta items (filter & sort)
curl "{BASE_URL}/get_shelf.php?user_id=5&viewer_id=5&status=finished&show_extended=true&sort_by=title&direction=ascending"
```

#### Output yang Dihasilkan
- **Sukses (`show_extended=false`, default)**:
  ```json
  {
    "status": "SUCCESS",
    "data": [
      {
        "status": "wishlist",
        "item_count": 1,
        "visibility": "public",
        "poster_url": "https://cdn.cloudflare.steamstatic.com/steam/apps/1030300/library_600x900.jpg",
        "banner_url": "https://cdn.cloudflare.steamstatic.com/steam/apps/1030300/header.jpg"
      },
      {
        "status": "in_progress",
        "item_count": 2,
        "visibility": "private",
        "poster_url": "https://cdn.cloudflare.steamstatic.com/steam/apps/413150/library_600x900.jpg",
        "banner_url": "https://cdn.cloudflare.steamstatic.com/steam/apps/413150/header.jpg"
      },
      {
        "status": "finished",
        "item_count": 5,
        "visibility": "public",
        "poster_url": "https://cdn.cloudflare.steamstatic.com/steam/apps/1145350/library_600x900.jpg",
        "banner_url": "https://cdn.cloudflare.steamstatic.com/steam/apps/1145350/header.jpg"
      }
    ]
  }
  ```
- **Sukses (`show_extended=true`, `user_id=5&viewer_id=5&status=finished`)**:
  ```json
  {
    "status": "SUCCESS",
    "data": [
      {
        "status": "finished",
        "user_id": 5,
        "visibility": "public",
        "updated_at": "2026-05-02 22:15:00",
        "owner_username": "bagas_beats",
        "owner_name": "Bagas Mahendra",
        "owner_avatar_url": "https://ui-avatars.com/api/?name=Bagas+Mahendra&background=B45309&color=fff&size=256",
        "item_count": 5,
        "items": [
          {
            "id": 64,
            "title": "Hades II",
            "poster_url": "https://cdn.cloudflare.steamstatic.com/steam/apps/1145350/library_600x900.jpg",
            "banner_url": "https://cdn.cloudflare.steamstatic.com/steam/apps/1145350/header.jpg"
          }
        ]
      }
    ]
  }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "user_id (or id_user) is required" }
  { "status": "ERROR", "message": "User not found" }
  { "status": "ERROR", "message": "No data found" }
  ```

#### Struktur Variabel Output (Sukses)
**Mode `show_extended=false` *(default)***:
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `data` | array\<object\> | Daftar ringkas grup shelf per status |
| `data[].status` | string | Status shelf (`"wishlist"`, `"in_progress"`, atau `"finished"`) |
| `data[].item_count` | int | Jumlah total media pada status shelf tersebut |
| `data[].visibility` | string | Visibilitas status shelf (`"public"` atau `"private"`, mengikuti kolom `show_*` user) |
| `data[].poster_url` | string \| null | URL poster dari 1 item terakhir yang ditambahkan (`null` jika kosong) |
| `data[].banner_url` | string \| null | URL banner dari 1 item terakhir yang ditambahkan (`null` jika kosong) |

**Mode `show_extended=true`**:
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `data` | array\<object\> | Daftar detail grup shelf per status |
| `data[].status` | string | Status shelf (`"wishlist"`, `"in_progress"`, atau `"finished"`) |
| `data[].user_id` | int | ID user pemilik shelf |
| `data[].visibility` | string | Visibilitas status shelf (`"public"` atau `"private"`, mengikuti kolom `show_*` user) |
| `data[].updated_at` | string \| null | Waktu aktivitas terakhir pada status shelf (`null` jika kosong) |
| `data[].owner_username` | string | Username pemilik shelf |
| `data[].owner_name` | string | Nama lengkap pemilik shelf |
| `data[].owner_avatar_url` | string \| null | URL avatar pemilik shelf |
| `data[].item_count` | int | Jumlah total media pada status shelf tersebut |
| `data[].items` | array\<object\> | Daftar item media pada status shelf *(muncul jika `include_items=true`)* |
| `data[].items[].id` | int | ID media |
| `data[].items[].title` | string | Judul media |
| `data[].items[].poster_url` | string \| null | URL gambar poster media |
| `data[].items[].banner_url` | string \| null | URL gambar banner media |

---

### 4.13 Tambah Item ke Shelf (`add_to_shelf.php`)

- **File**: `ws/add_to_shelf.php`
- **Method**: `POST` (`application/x-www-form-urlencoded`)

#### Cara Kerja Kode
1. Memastikan parameter wajib `id_user` dan `id_media` tersedia.
2. Mengambil `status` (jika tidak dikirim atau kosong, default ke `"wishlist"`) dan memvalidasinya terhadap whitelist `["wishlist", "in_progress", "finished"]`.
3. Dalam transaksi database (`begin_transaction()`), menjalankan `INSERT INTO shelf` (`completed_at = NOW()` jika `status === "finished"`, selain itu `NULL`) sekaligus mencatat aktivitas ke tabel `activities` (`action_type = $status`), lalu `commit()`.
4. Menangkap `mysqli_sql_exception` dengan `rollback()` berdasarkan kode error MySQL:
   - Kode `1062` (Duplicate Primary Key `(id_user, id_media)`) -> `"Media is already in shelf"`.
   - Kode `1452` (Foreign Key constraint gagal) -> `"Invalid id_user or id_media"`.

#### Parameter Request (`POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id_user` | int | Ya | ID user pemilik shelf |
| `id_media` | int | Ya | ID media yang akan ditambahkan |
| `status` | string | Tidak | `wishlist` (default), `in_progress`, atau `finished` |

#### Cara Penggunaan
```bash
curl -X POST "{BASE_URL}/add_to_shelf.php" \
  -d "id_user=1" \
  -d "id_media=10" \
  -d "status=wishlist"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  { "status": "SUCCESS", "message": "Media added to shelf" }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "id_user and id_media are required" }
  { "status": "ERROR", "message": "Invalid status. Allowed values: wishlist, in_progress, finished" }
  { "status": "ERROR", "message": "Media is already in shelf" }
  { "status": "ERROR", "message": "Invalid id_user or id_media" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan keberhasilan (`"Media added to shelf"`) |

---

### 4.14 Update Status Shelf (`update_shelf.php`)

- **File**: `ws/update_shelf.php`
- **Method**: `POST` (`application/x-www-form-urlencoded`)

#### Cara Kerja Kode
1. Memastikan ketiga parameter wajib (`id_user`, `id_media`, `status`) dikirim.
2. Memvalidasi nilai `status` terhadap whitelist `["wishlist", "in_progress", "finished"]`.
3. Mengecek terlebih dahulu keberadaan pasangan `(id_user, id_media)` di tabel `shelf` (`SELECT status FROM shelf WHERE id_user = ? AND id_media = ? LIMIT 1`). Jika tidak ditemukan, langsung mengembalikan error `"Shelf item not found"`.
4. Dalam transaksi database, menjalankan `UPDATE shelf` (`completed_at = NOW()` saat `finished`, atau `NULL` saat status lain) dan mencatat aktivitas baru ke tabel `activities` **hanya jika status berubah** (`$status !== $oldStatus`), lalu `commit()`.

#### Parameter Request (`POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id_user` | int | Ya | ID user pemilik shelf |
| `id_media` | int | Ya | ID media di dalam shelf |
| `status` | string | Ya | Status baru: `wishlist`, `in_progress`, atau `finished` |

#### Cara Penggunaan
```bash
curl -X POST "{BASE_URL}/update_shelf.php" \
  -d "id_user=1" \
  -d "id_media=10" \
  -d "status=finished"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  { "status": "SUCCESS", "message": "Shelf updated" }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "id_user, id_media, and status are required" }
  { "status": "ERROR", "message": "Invalid status. Allowed values: wishlist, in_progress, finished" }
  { "status": "ERROR", "message": "Shelf item not found" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan keberhasilan (`"Shelf updated"`) |

---

### 4.15 Buat Collection (`create_collection.php`)

- **File**: `ws/create_collection.php`
- **Method**: `POST` (`application/x-www-form-urlencoded`)

#### Cara Kerja Kode
1. Memvalidasi parameter wajib `user_id` (alias `id_user`) dan `name`.
2. Memvalidasi `visibility` terhadap whitelist `["public", "private"]` (default `"private"` sesuai `schema.sql`).
3. Menjalankan `INSERT INTO collections (name, description, user_id, visibility)` dan mengembalikan objek koleksi baru dengan `item_count: 0` dan `items: []`.

#### Parameter Request (`POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `user_id` / `id_user` | int | Ya | ID user pembuat koleksi |
| `name` | string | Ya | Nama koleksi (maks. 100 karakter) |
| `description` | string | Tidak | Deskripsi koleksi (default `NULL`) |
| `visibility` | string | Tidak | `private` (default) atau `public` |

#### Cara Penggunaan
```bash
curl -X POST "{BASE_URL}/create_collection.php" \
  -d "user_id=1" \
  -d "name=Film Sci-Fi 2026" \
  -d "description=Daftar tontonan fiksi ilmiah terbaik tahun 2026" \
  -d "visibility=public"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  {
    "status": "SUCCESS",
    "message": "Collection created",
    "data": {
      "id": 8,
      "name": "Film Sci-Fi 2026",
      "description": "Daftar tontonan fiksi ilmiah terbaik tahun 2026",
      "user_id": 1,
      "visibility": "public",
      "item_count": 0,
      "items": []
    }
  }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "user_id and name are required" }
  { "status": "ERROR", "message": "Invalid visibility. Allowed values: public, private" }
  { "status": "ERROR", "message": "Invalid user_id" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan keberhasilan (`"Collection created"`) |
| `data` | object | Objek koleksi yang baru dibuat |
| `data.id` | int | ID koleksi hasil auto-increment |
| `data.name` | string | Nama koleksi |
| `data.description` | string \| null | Deskripsi koleksi (`null` jika tidak diisi) |
| `data.user_id` | int | ID user pemilik koleksi |
| `data.visibility` | string | Visibilitas koleksi (`"public"` atau `"private"`) |
| `data.item_count` | int | Jumlah item awal (`0`) |
| `data.items` | array | Daftar item awal (`[]`) |

---

### 4.16 Ambil Daftar Collection (`get_collection.php`)

- **File**: `ws/get_collection.php`
- **Method**: `GET` atau `POST`

#### Cara Kerja Kode
1. **Kontrol Privasi (`viewer_id`)**:
   - Jika `viewer_id` dikirim (> 0), server menerapkan `(col.visibility = 'public' OR col.user_id = viewer_id)`. Artinya pemilik (`viewer_id == user_id`) dapat melihat koleksi `public` maupun `private`, sedangkan user lain (`viewer_id != user_id`) hanya dapat melihat koleksi `public` (termasuk saat mengakses koleksi langsung via `id`).
   - Jika `viewer_id` tidak dikirim, server otomatis hanya mengembalikan `col.visibility = 'public'`.
2. Mendukung filter opsional: `id` (atau `collection_id`), `user_id` (atau `id_user`), `viewer_id`, `visibility` (`public`/`private`), `search` (`name` atau `description`), `show_extended`, `include_items`, dan `limit`.
3. **Mode Ringkas (`show_extended=false`, default)**:
   - Hanya mengembalikan 6 field: `id`, `name`, `item_count`, `visibility`, `poster_url`, dan `banner_url` dari 1 item terakhir yang ditambahkan ke koleksi tersebut (`ORDER BY ci.added_at DESC, ci.media_id DESC LIMIT 1`, bernilai `null` jika koleksi kosong).
4. **Mode Lengkap (`show_extended=true` atau `1`)**:
   - Mengembalikan seluruh informasi koleksi + pemilik (`owner_username`, `owner_name`, `owner_avatar_url`) + `item_count`, dan jika `include_items=true` (default), melampirkan array `items` yang masing-masing hanya berisi `id`, `title`, `poster_url`, dan `banner_url`.
   - Array `items` mendukung filter (`type`/`category` multi, `genre_id`/`genre_ids` multi via `EXISTS`, `item_search`, `release_year`, `avg_rating`), pengurutan aman dengan whitelist (`sort_by`: `added_at`, `title`, `year`, `avg_rating`; `direction`: `ascending`/`descending`), serta `item_limit`.

#### Parameter Request (`GET` / `POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` / `collection_id` | int | Tidak | Filter 1 koleksi berdasarkan ID |
| `user_id` / `id_user` | int | Tidak | ID pemilik koleksi yang ingin dilihat |
| `viewer_id` | int | Tidak | ID user yang sedang login/melihat; wajib sama dengan `user_id` pemilik untuk melihat koleksi `private` |
| `visibility` | string | Tidak | Filter `public` atau `private` (koleksi `private` tetap hanya tampil bila `viewer_id == pemilik`) |
| `search` | string | Tidak | Pencarian kata kunci pada `name` atau `description` koleksi |
| `list_sort_by` | string | Tidak | Urutan koleksi: `updated_at` (default), `id`, `name`, `created_at`, atau `item_count` *(saat `show_extended=false`, `sort_by` juga dapat digunakan sebagai fallback)* |
| `list_direction` | string | Tidak | Arah urutan koleksi: `ascending` (`asc`) atau `descending` (`desc`) — default `ASC` untuk `id`/`name`, `DESC` untuk lainnya |
| `show_extended` | boolean | Tidak | `false` (default) untuk output ringkas (`id`, `name`, `item_count`, `visibility`, `poster_url`, `banner_url` item terakhir); `true`/`1` untuk detail lengkap + `items` (`id`, `title`, `poster_url`, `banner_url`) |
| `include_items` | boolean | Tidak | Hanya berlaku saat `show_extended=true`: `true` (default) untuk menyertakan array `items`, `false`/`0` untuk tanpa `items` |
| `limit` | int | Tidak | Membatasi jumlah maksimum koleksi (`LIMIT ?`, harus > 0) |
| `type` / `category` | string / array | Tidak | *(Filter item, saat `show_extended=true`)* Filter satu atau beberapa kategori media (`movie,game` atau array) |
| `genre_id` / `genre_ids` | string / array | Tidak | *(Filter item, saat `show_extended=true`)* Filter satu atau beberapa ID genre (`1,2` atau array) |
| `item_search` | string | Tidak | *(Filter item, saat `show_extended=true`)* Pencarian kata kunci pada `title` atau `creator` media di dalam koleksi |
| `release_year` | int | Tidak | *(Filter item, saat `show_extended=true`)* Filter tahun rilis media (`m.release_year = ?`) |
| `avg_rating` | float | Tidak | *(Filter item, saat `show_extended=true`)* Filter rating rata-rata minimal media (`m.avg_rating >= ?`) |
| `sort_by` | string | Tidak | *(Sort item, saat `show_extended=true`)* `added_at` (default), `id`, `title`/`name`, `year` (`release_year`), atau `avg_rating` *(saat `show_extended=false` dan `list_sort_by` kosong, mengurutkan daftar koleksi)* |
| `direction` | string | Tidak | *(Sort item, saat `show_extended=true`)* `ascending` (`asc`) atau `descending` (`desc`) — default `ASC` untuk `id`/`title`/`name`, `DESC` untuk lainnya |
| `item_limit` | int | Tidak | *(Limit item, saat `show_extended=true`)* Membatasi jumlah maksimum item per koleksi (`LIMIT ?`, harus > 0) |

#### Cara Penggunaan
```bash
# User 1 melihat semua koleksinya sendiri (public + private)
curl "{BASE_URL}/get_collection.php?user_id=1&viewer_id=1"

# User 10 melihat koleksi milik user 1 (otomatis hanya yang public)
curl "{BASE_URL}/get_collection.php?user_id=1&viewer_id=10"

# Detail lengkap koleksi id=1 beserta daftar items (id, title, poster_url, banner_url)
curl "{BASE_URL}/get_collection.php?id=1&viewer_id=1&show_extended=true"

# Detail koleksi id=1 dengan filter item (movie & game, genre 1/2) dan urut judul A-Z
curl "{BASE_URL}/get_collection.php?id=1&viewer_id=1&show_extended=true&type=movie,game&genre_id=1,2&sort_by=title&direction=ascending"
```

#### Output yang Dihasilkan
- **Sukses (`show_extended=false`, default)**:
  ```json
  {
    "status": "SUCCESS",
    "data": [
      {
        "id": 1,
        "name": "Cyberpunk & Sci-Fi Essentials",
        "item_count": 6,
        "visibility": "public",
        "poster_url": "https://cdn.cloudflare.steamstatic.com/steam/apps/1091500/library_600x900.jpg",
        "banner_url": "https://cdn.cloudflare.steamstatic.com/steam/apps/1091500/header.jpg"
      }
    ]
  }
  ```
- **Sukses (`show_extended=true`)**:
  ```json
  {
    "status": "SUCCESS",
    "data": [
      {
        "id": 1,
        "name": "Cyberpunk & Sci-Fi Essentials",
        "description": "Kumpulan film, buku, dan game bertema cyberpunk serta fiksi ilmiah wajib dinikmati.",
        "user_id": 1,
        "visibility": "public",
        "created_at": "2026-11-28 08:00:00",
        "updated_at": "2026-11-28 08:00:00",
        "owner_username": "rakha_dev",
        "owner_name": "Rakha Pratama",
        "owner_avatar_url": "https://ui-avatars.com/api/?name=Rakha+Pratama&background=1E293B&color=fff&size=256",
        "item_count": 6,
        "items": [
          {
            "id": 31,
            "title": "Cyberpunk 2077",
            "poster_url": "https://cdn.cloudflare.steamstatic.com/steam/apps/1091500/library_600x900.jpg",
            "banner_url": "https://cdn.cloudflare.steamstatic.com/steam/apps/1091500/header.jpg"
          },
          {
            "id": 18,
            "title": "Project Hail Mary",
            "poster_url": "https://covers.openlibrary.org/b/isbn/9780593135204-L.jpg",
            "banner_url": "https://covers.openlibrary.org/b/isbn/9780593135204-L.jpg"
          }
        ]
      }
    ]
  }
  ```
- **Data kosong**:
  ```json
  { "status": "ERROR", "message": "No data found" }
  ```

#### Struktur Variabel Output (Sukses)
**Mode `show_extended=false` *(default)***:
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `data` | array\<object\> | Daftar koleksi ringkas |
| `data[].id` | int | ID unik koleksi |
| `data[].name` | string | Nama koleksi |
| `data[].item_count` | int | Jumlah total media di dalam koleksi |
| `data[].visibility` | string | Visibilitas koleksi (`"public"` atau `"private"`) |
| `data[].poster_url` | string \| null | URL poster dari 1 item terakhir yang ditambahkan (`null` jika koleksi kosong) |
| `data[].banner_url` | string \| null | URL banner dari 1 item terakhir yang ditambahkan (`null` jika koleksi kosong) |

**Mode `show_extended=true`**:
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `data` | array\<object\> | Daftar koleksi lengkap |
| `data[].id` | int | ID unik koleksi |
| `data[].name` | string | Nama koleksi |
| `data[].description` | string \| null | Deskripsi koleksi |
| `data[].user_id` | int | ID user pemilik koleksi |
| `data[].visibility` | string | Visibilitas koleksi (`"public"` atau `"private"`) |
| `data[].created_at` | string | Waktu koleksi dibuat |
| `data[].updated_at` | string | Waktu terakhir koleksi/isinya diperbarui |
| `data[].owner_username` | string | Username pemilik koleksi |
| `data[].owner_name` | string | Nama lengkap pemilik koleksi |
| `data[].owner_avatar_url` | string \| null | URL avatar pemilik koleksi |
| `data[].item_count` | int | Jumlah total media di dalam koleksi |
| `data[].items` | array\<object\> | Daftar item media di dalam koleksi *(muncul jika `include_items=true`)* |
| `data[].items[].id` | int | ID media |
| `data[].items[].title` | string | Judul media |
| `data[].items[].poster_url` | string \| null | URL gambar poster media |
| `data[].items[].banner_url` | string \| null | URL gambar banner media |

---

### 4.17 Update Collection (`update_collection.php`)

- **File**: `ws/update_collection.php`
- **Method**: `POST` (`application/x-www-form-urlencoded`)

#### Cara Kerja Kode
1. Memastikan `id` (atau `collection_id`) dan minimal salah satu field (`name`, `description`, `visibility`) dikirim.
2. Jika `user_id` ikut dikirim, sekaligus memverifikasi kepemilikan (`WHERE id = ? AND user_id = ?`).
3. Mempertahankan nilai lama untuk field yang tidak dikirim, lalu menjalankan `UPDATE collections` (`updated_at` diperbarui otomatis oleh MySQL).

#### Parameter Request (`POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` / `collection_id` | int | Ya | ID koleksi yang akan diubah |
| `user_id` / `id_user` | int | Tidak | Opsional untuk memverifikasi pemilik koleksi |
| `name` | string | Opsional* | Nama koleksi baru (tidak boleh kosong jika dikirim) |
| `description` | string | Opsional* | Deskripsi baru (kirim kosong untuk mengubah menjadi `NULL`) |
| `visibility` | string | Opsional* | `public` atau `private` |

> *Minimal salah satu dari `name`, `description`, atau `visibility` wajib dikirim.

#### Cara Penggunaan
```bash
curl -X POST "{BASE_URL}/update_collection.php" \
  -d "id=2" \
  -d "user_id=1" \
  -d "visibility=public"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  {
    "status": "SUCCESS",
    "message": "Collection updated",
    "data": {
      "id": 2,
      "name": "RPG Epik dengan Cerita Dalam",
      "description": "Daftar game RPG favorit dengan world-building kuat dan pilihan cerita bermakna.",
      "user_id": 1,
      "visibility": "public"
    }
  }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "id (or collection_id) is required" }
  { "status": "ERROR", "message": "At least one of name, description, or visibility is required" }
  { "status": "ERROR", "message": "name cannot be empty" }
  { "status": "ERROR", "message": "Invalid visibility. Allowed values: public, private" }
  { "status": "ERROR", "message": "Collection not found" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan keberhasilan (`"Collection updated"`) |
| `data` | object | Objek koleksi setelah diperbarui |
| `data.id` | int | ID koleksi |
| `data.name` | string | Nama koleksi terbaru |
| `data.description` | string \| null | Deskripsi koleksi terbaru |
| `data.user_id` | int | ID user pemilik koleksi |
| `data.visibility` | string | Visibilitas koleksi terbaru (`"public"` atau `"private"`) |

---

### 4.18 Hapus Collection (`delete_collection.php`)

- **File**: `ws/delete_collection.php`
- **Method**: `POST` atau `GET`

#### Cara Kerja Kode
1. Memverifikasi keberadaan koleksi berdasarkan `id` (atau `collection_id`), serta kepemilikan jika `user_id` dikirim.
2. Menghapus koleksi dari `collections`; seluruh baris terkait di `collection_items` otomatis ikut terhapus berkat `ON DELETE CASCADE`.

#### Parameter Request (`POST` / `GET`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` / `collection_id` | int | Ya | ID koleksi yang akan dihapus |
| `user_id` / `id_user` | int | Tidak | Opsional untuk verifikasi pemilik koleksi |

#### Cara Penggunaan
```bash
curl -X POST "{BASE_URL}/delete_collection.php" \
  -d "id=8" \
  -d "user_id=1"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  { "status": "SUCCESS", "message": "Collection deleted" }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "id (or collection_id) is required" }
  { "status": "ERROR", "message": "Collection not found" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan keberhasilan (`"Collection deleted"`) |

---

### 4.19 Tambah Media ke Collection (`add_to_collection.php`)

- **File**: `ws/add_to_collection.php`
- **Method**: `POST` (`application/x-www-form-urlencoded`)

#### Cara Kerja Kode
1. Memvalidasi parameter wajib `collection_id` (alias `collection_ids` atau `id_collection`) dan `media_id` (alias `id_media`).
2. `collection_id` mendukung input **tunggal** maupun **banyak sekaligus** dalam beberapa format:
   - Tunggal: `collection_id=1`
   - Dipisah koma (CSV): `collection_id=1,2,3`
   - JSON array: `collection_id=[1,2,3]`
   - Array POST: `collection_id[]=1&collection_id[]=2`
   Nilai duplikat otomatis dihapus dan hanya ID positif yang diproses.
3. Memverifikasi bahwa seluruh `collection_id` valid (dan dimiliki oleh `user_id` jika parameter `user_id` ikut dikirim) serta `media_id` ada di `media_items`.
4. Dalam satu transaksi, menjalankan `INSERT IGNORE INTO collection_items (collection_id, media_id)` untuk setiap koleksi dan memperbarui `collections.updated_at = CURRENT_TIMESTAMP` hanya pada koleksi yang benar-benar bertambah item.
5. Jika seluruh koleksi sudah berisi media tersebut, mengembalikan `"ERROR"` (`"Media is already in collection"` untuk tunggal, `"Media is already in all specified collections"` untuk banyak). Jika minimal 1 koleksi berhasil ditambahkan, mengembalikan `"SUCCESS"` beserta rincian `added_collection_ids` dan `skipped_collection_ids`.

#### Parameter Request (`POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `collection_id` / `collection_ids` / `id_collection` | int / string / array | Ya | Satu atau beberapa ID koleksi tujuan (`1`, `1,2,3`, `[1,2,3]`, atau `collection_id[]=1&collection_id[]=2`) |
| `media_id` / `id_media` | int | Ya | ID media yang akan dimasukkan |
| `user_id` / `id_user` | int | Tidak | Opsional untuk verifikasi pemilik semua koleksi tujuan |

#### Cara Penggunaan
```bash
# Tambah ke 1 collection (tunggal)
curl -X POST "{BASE_URL}/add_to_collection.php" \
  -d "collection_id=1" \
  -d "media_id=42" \
  -d "user_id=1"

# Tambah ke banyak collection sekaligus (CSV)
curl -X POST "{BASE_URL}/add_to_collection.php" \
  -d "collection_id=1,2,3" \
  -d "media_id=42" \
  -d "user_id=1"

# Tambah ke banyak collection sekaligus (Array POST)
curl -X POST "{BASE_URL}/add_to_collection.php" \
  -d "collection_id[]=1" \
  -d "collection_id[]=2" \
  -d "media_id=42" \
  -d "user_id=1"
```

#### Output yang Dihasilkan
- **Sukses (tunggal)**:
  ```json
  {
    "status": "SUCCESS",
    "message": "Media added to collection",
    "data": {
      "media_id": 42,
      "added_collection_ids": [1],
      "skipped_collection_ids": [],
      "added_count": 1,
      "skipped_count": 0
    }
  }
  ```
- **Sukses (banyak, sebagian sudah ada)**:
  ```json
  {
    "status": "SUCCESS",
    "message": "Media added to 2 collection(s) (1 already existed)",
    "data": {
      "media_id": 42,
      "added_collection_ids": [2, 3],
      "skipped_collection_ids": [1],
      "added_count": 2,
      "skipped_count": 1
    }
  }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "collection_id and media_id are required" }
  { "status": "ERROR", "message": "Collection not found or access denied" }
  { "status": "ERROR", "message": "Media is already in collection" }
  { "status": "ERROR", "message": "Media is already in all specified collections" }
  { "status": "ERROR", "message": "Invalid collection_id or media_id" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan ringkasan hasil penambahan |
| `data` | object | Ringkasan hasil per koleksi |
| `data.media_id` | int | ID media yang ditambahkan |
| `data.added_collection_ids` | array\<int\> | Daftar ID koleksi yang berhasil ditambahkan item |
| `data.skipped_collection_ids` | array\<int\> | Daftar ID koleksi yang dilewati karena media sudah ada di dalamnya |
| `data.added_count` | int | Jumlah koleksi yang berhasil ditambahkan |
| `data.skipped_count` | int | Jumlah koleksi yang dilewati |

---

### 4.20 Hapus Media dari Collection (`remove_from_collection.php`)

- **File**: `ws/remove_from_collection.php`
- **Method**: `POST` atau `GET`

#### Cara Kerja Kode
1. Memvalidasi parameter wajib `collection_id` (alias `collection_ids` atau `id_collection`) dan `media_id` (alias `id_media`).
2. `collection_id` mendukung input **tunggal** maupun **banyak sekaligus** dalam beberapa format:
   - Tunggal: `collection_id=1`
   - Dipisah koma (CSV): `collection_id=1,2,3`
   - JSON array: `collection_id=[1,2,3]`
   - Array: `collection_id[]=1&collection_id[]=2`
   Nilai duplikat otomatis dihapus dan hanya ID positif yang diproses.
3. Jika `user_id` dikirim, memverifikasi bahwa seluruh `collection_id` tujuan dimiliki oleh `user_id` tersebut.
4. Dalam satu transaksi, menghapus baris `(collection_id, media_id)` dari `collection_items` untuk setiap koleksi dan memperbarui `collections.updated_at = CURRENT_TIMESTAMP` hanya pada koleksi yang benar-benar terhapus item-nya.
5. Jika media tidak ditemukan di seluruh koleksi yang diminta, mengembalikan `"ERROR"` (`"Item not found in collection"` untuk tunggal, `"Item not found in any specified collections"` untuk banyak). Jika minimal 1 berhasil dihapus, mengembalikan `"SUCCESS"` beserta rincian `removed_collection_ids` dan `skipped_collection_ids`.

#### Parameter Request (`POST` / `GET`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `collection_id` / `collection_ids` / `id_collection` | int / string / array | Ya | Satu atau beberapa ID koleksi (`1`, `1,2,3`, `[1,2,3]`, atau `collection_id[]=1&collection_id[]=2`) |
| `media_id` / `id_media` | int | Ya | ID media yang akan dikeluarkan |
| `user_id` / `id_user` | int | Tidak | Opsional untuk verifikasi pemilik semua koleksi tujuan |

#### Cara Penggunaan
```bash
# Hapus dari 1 collection (tunggal)
curl -X POST "{BASE_URL}/remove_from_collection.php" \
  -d "collection_id=1" \
  -d "media_id=42" \
  -d "user_id=1"

# Hapus dari banyak collection sekaligus (CSV)
curl -X POST "{BASE_URL}/remove_from_collection.php" \
  -d "collection_id=1,2,3" \
  -d "media_id=42" \
  -d "user_id=1"

# Hapus dari banyak collection sekaligus (Array)
curl -X POST "{BASE_URL}/remove_from_collection.php" \
  -d "collection_id[]=1" \
  -d "collection_id[]=2" \
  -d "media_id=42" \
  -d "user_id=1"
```

#### Output yang Dihasilkan
- **Sukses (tunggal)**:
  ```json
  {
    "status": "SUCCESS",
    "message": "Media removed from collection",
    "data": {
      "media_id": 42,
      "removed_collection_ids": [1],
      "skipped_collection_ids": [],
      "removed_count": 1,
      "skipped_count": 0
    }
  }
  ```
- **Sukses (banyak, sebagian tidak ditemukan)**:
  ```json
  {
    "status": "SUCCESS",
    "message": "Media removed from 2 collection(s) (1 not found)",
    "data": {
      "media_id": 42,
      "removed_collection_ids": [1, 2],
      "skipped_collection_ids": [3],
      "removed_count": 2,
      "skipped_count": 1
    }
  }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "collection_id and media_id are required" }
  { "status": "ERROR", "message": "Collection not found or access denied" }
  { "status": "ERROR", "message": "Item not found in collection" }
  { "status": "ERROR", "message": "Item not found in any specified collections" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan ringkasan hasil penghapusan |
| `data` | object | Ringkasan hasil per koleksi |
| `data.media_id` | int | ID media yang dihapus |
| `data.removed_collection_ids` | array\<int\> | Daftar ID koleksi yang berhasil dihapus item-nya |
| `data.skipped_collection_ids` | array\<int\> | Daftar ID koleksi yang dilewati karena media tidak ada di dalamnya |
| `data.removed_count` | int | Jumlah koleksi yang berhasil dihapus item-nya |
| `data.skipped_count` | int | Jumlah koleksi yang dilewati |

---

### 4.21 Ambil Social Feeds (`get_feeds.php`)

- **File**: `ws/get_feeds.php`
- **Method**: `GET` atau `POST`

#### Cara Kerja Kode
1. Mengambil timeline aktivitas dari tabel `activities` milik user-user yang di-follow oleh `user_id` (`followers.id_user1 = user_id AND followers.id_user2 = activities.user_id`). Jika `include_self=true`, aktivitas milik `user_id` sendiri juga disertakan.
2. Aktivitas tercatat otomatis oleh:
   - `add_to_shelf.php` (`wishlist`, `in_progress`, atau `finished`)
   - `update_shelf.php` (hanya saat status berubah)
   - `add_reviews.php` (`review` beserta `review_id`)
   - Penghapusan review di `delete_reviews.php` otomatis menghapus entri feed terkait via `ON DELETE CASCADE`.
3. Melakukan `LEFT JOIN reviews` (untuk detail `rating` dan `comment` bila `action_type = 'review'`), `LEFT JOIN shelf my_s` untuk mengetahui status media di shelf milik `user_id` (`my_shelf_status`), serta mengecek `collection_items JOIN collections` untuk mengembalikan daftar ID koleksi milik `user_id` yang menyimpan media tersebut (`my_collection_id`), sehingga client bisa menentukan tombol **"Add to my Shelf"** / koleksi vs badge status.
4. Otomatis memfilter aktivitas shelf teman sesuai pengaturan privasi di tabel `users` (`show_wishlist`, `show_in_progress`, `show_completed`): jika teman mematikan salah satunya (`0`), aktivitas bertipe tersebut tidak ditampilkan di feed follower.
5. Diurutkan dari aktivitas terbaru (`ORDER BY a.created_at DESC, a.id DESC`) dengan dukungan *pagination* `limit` (default `20`) dan `offset` (default `0`).

#### Parameter Request (`GET` / `POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `user_id` / `id_user` | int | Ya | ID user yang sedang login |
| `action_type` | string / array | Tidak | Filter satu atau beberapa jenis aktivitas: `wishlist`, `in_progress`, `finished` (alias `completed`), `review` (dipisah koma atau array) |
| `include_self` | boolean | Tidak | `false` (default, hanya teman yang di-follow) atau `true`/`1` (sertakan aktivitas sendiri) |
| `limit` | int | Tidak | Jumlah maksimum item feed (default `20`) |
| `offset` | int | Tidak | Offset pagination (default `0`) |

#### Cara Penggunaan
```bash
# Ambil 20 aktivitas terbaru dari teman yang di-follow oleh user_id=1
curl "{BASE_URL}/get_feeds.php?user_id=1"

# Pagination halaman berikutnya (item ke-11 sampai 20)
curl "{BASE_URL}/get_feeds.php?user_id=1&limit=10&offset=10"

# Filter hanya aktivitas review dan finished
curl "{BASE_URL}/get_feeds.php?user_id=1&action_type=review,finished"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  {
    "status": "SUCCESS",
    "data": [
      {
        "id": 1,
        "action_type": "wishlist",
        "created_at": "2026-11-27 18:45:00",
        "user": {
          "id": 2,
          "username": "nadia_reads",
          "name": "Nadia Kusuma",
          "avatar_url": "https://ui-avatars.com/api/?name=Nadia+Kusuma&background=6D28D9&color=fff&size=256"
        },
        "media": {
          "id": 69,
          "title": "Sunrise on the Reaping",
          "type": "book",
          "creator": "Suzanne Collins",
          "release_year": 2025,
          "poster_url": "https://covers.openlibrary.org/b/isbn/9781546171461-L.jpg",
          "banner_url": "https://covers.openlibrary.org/b/isbn/9781546171461-L.jpg"
        },
        "review": null,
        "my_shelf_status": null,
        "my_collection_id": null
      },
      {
        "id": 2,
        "action_type": "review",
        "created_at": "2026-11-27 17:30:00",
        "user": {
          "id": 2,
          "username": "nadia_reads",
          "name": "Nadia Kusuma",
          "avatar_url": "https://ui-avatars.com/api/?name=Nadia+Kusuma&background=6D28D9&color=fff&size=256"
        },
        "media": {
          "id": 16,
          "title": "Laut Bercerita",
          "type": "book",
          "creator": "Leila S. Chudori",
          "release_year": 2017,
          "poster_url": "https://covers.openlibrary.org/b/isbn/9786024246945-L.jpg",
          "banner_url": "https://covers.openlibrary.org/b/isbn/9786024246945-L.jpg"
        },
        "review": {
          "id": 20,
          "rating": 5,
          "comment": "Salah satu novel sejarah Indonesia terbaik. Menguras air mata sekaligus membuka mata tentang masa lalu."
        },
        "my_shelf_status": null,
        "my_collection_id": [1, 3]
      }
    ]
  }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "user_id is required" }
  { "status": "ERROR", "message": "No data found" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `data` | array\<object\> | Daftar aktivitas social feed terurut dari yang terbaru |
| `data[].id` | int | ID unik aktivitas |
| `data[].action_type` | string | Jenis aksi (`"wishlist"`, `"in_progress"`, `"finished"`, atau `"review"`) |
| `data[].created_at` | string | Waktu terjadinya aktivitas (`YYYY-MM-DD HH:MM:SS`) |
| `data[].user` | object | Profil singkat user pelaku aktivitas |
| `data[].user.id` | int | ID user pelaku aktivitas |
| `data[].user.username` | string | Username pelaku aktivitas |
| `data[].user.name` | string | Nama lengkap pelaku aktivitas |
| `data[].user.avatar_url` | string \| null | URL avatar pelaku aktivitas |
| `data[].media` | object | Ringkasan media terkait aktivitas |
| `data[].media.id` | int | ID media |
| `data[].media.title` | string | Judul media |
| `data[].media.type` | string | Kategori media (`movie`, `book`, `music`, `game`) |
| `data[].media.creator` | string | Kreator media |
| `data[].media.release_year` | int | Tahun rilis media |
| `data[].media.poster_url` | string \| null | URL gambar poster media |
| `data[].media.banner_url` | string \| null | URL gambar banner media |
| `data[].review` | object \| null | Detail review (`null` jika `action_type` bukan `"review"`) |
| `data[].review.id` | int | ID review |
| `data[].review.rating` | int | Nilai rating (`1`–`5`) |
| `data[].review.comment` | string \| null | Isi komentar ulasan |
| `data[].my_shelf_status` | string \| null | Status media ini di shelf milik `user_id` (`"wishlist"`, `"in_progress"`, `"finished"`, atau `null` jika belum masuk shelf) |
| `data[].my_collection_id` | array\<int\> \| null | Array ID koleksi milik `user_id` yang menyimpan media ini (`null` jika tidak ada) |

---

### 4.22 Ganti Password (`update_password.php`)

- **File**: `ws/update_password.php`
- **Method**: `POST` (`application/x-www-form-urlencoded`)

#### Cara Kerja Kode
1. Memastikan identitas user (`user_id`/`id_user`/`id`, atau `username`/`email`) serta `old_password` dan `new_password` dikirim.
2. Jika `confirm_password` ikut dikirim, memastikan nilainya sama dengan `new_password`; juga memastikan `new_password` berbeda dari `old_password`.
3. Mengambil hash password user dari tabel `users` lalu memverifikasi `old_password` menggunakan `password_verify()` (dengan dukungan plain text untuk data dummy).
4. Meng-hash `new_password` dengan `password_hash(..., PASSWORD_DEFAULT)` dan memperbarui kolom `users.password`.

#### Parameter Request (`POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `user_id` / `id_user` / `id` | int | Ya* | ID user (*atau kirim `username` / `email`) |
| `username` / `email` | string | Opsional* | Alternatif identifikasi user jika tidak mengirim `user_id` |
| `old_password` | string | Ya | Password lama saat ini |
| `new_password` | string | Ya | Password baru (harus berbeda dari `old_password`) |
| `confirm_password` | string | Tidak | Konfirmasi password baru (jika dikirim, wajib cocok dengan `new_password`) |

#### Cara Penggunaan
```bash
curl -X POST "{BASE_URL}/update_password.php" \
  -d "user_id=1" \
  -d "old_password=password" \
  -d "new_password=passwordBaru123" \
  -d "confirm_password=passwordBaru123"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  { "status": "SUCCESS", "message": "Password changed successfully" }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "user_id (or username/email), old_password, and new_password are required" }
  { "status": "ERROR", "message": "New password and confirm password do not match" }
  { "status": "ERROR", "message": "New password must be different from old password" }
  { "status": "ERROR", "message": "User not found" }
  { "status": "ERROR", "message": "Old password is incorrect" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan keberhasilan (`"Password changed successfully"`) |

---

### 4.23 Ambil Detail Akun Lengkap (`get_account_detail.php`)

- **File**: `ws/get_account_detail.php`
- **Method**: `GET` atau `POST` (membaca dari `$_REQUEST`)

#### Cara Kerja Kode
1. Khusus untuk halaman detail/pengaturan akun milik user sendiri; mewajibkan salah satu identitas (`user_id`/`id_user`/`id`, `username`, atau `email`).
2. Mengambil seluruh informasi akun user (termasuk `email`, `created_at`, serta pengaturan privasi `show_wishlist`, `show_in_progress`, `show_completed`) tanpa menyertakan `password`.
3. Melampirkan statistik lengkap akun: `followers_count`, `following_count`, `reviews_count`, `collections_count` (total public + private), `public_collections_count`, dan `shelf_count`.

#### Parameter Request (`GET` / `POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `user_id` / `id_user` / `id` | int | Ya* | ID user (*atau kirim `username` / `email`) |
| `username` | string | Opsional* | Username user (diabaikan jika `user_id` diisi) |
| `email` | string | Opsional* | Email user (diabaikan jika `user_id`/`username` diisi) |

#### Cara Penggunaan
```bash
# Ambil detail akun lengkap milik user_id=1
curl "{BASE_URL}/get_account_detail.php?user_id=1"

# Alternatif menggunakan username
curl "{BASE_URL}/get_account_detail.php?username=rakha_dev"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  {
    "status": "SUCCESS",
    "data": {
      "id": 1,
      "username": "rakha_dev",
      "name": "Rakha Pratama",
      "email": "rakha@omnishelf.app",
      "avatar_url": "https://ui-avatars.com/api/?name=Rakha+Pratama&background=1E293B&color=fff&size=256",
      "bio": "Penggemar berat Sci-Fi, Cyberpunk, dan RPG dengan cerita mendalam.",
      "show_wishlist": true,
      "show_in_progress": true,
      "show_completed": true,
      "created_at": "2026-11-25 06:39:19",
      "followers_count": 4,
      "following_count": 4,
      "reviews_count": 17,
      "collections_count": 2,
      "public_collections_count": 4,
      "shelf_count": 12
    }
  }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "user_id (or username/email) is required" }
  { "status": "ERROR", "message": "User not found" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `data` | object | Objek detail akun lengkap user |
| `data.id` | int | ID unik user |
| `data.username` | string | Username user |
| `data.name` | string | Nama lengkap user |
| `data.email` | string | Alamat email user |
| `data.avatar_url` | string \| null | URL foto profil user |
| `data.bio` | string \| null | Bio singkat user |
| `data.show_wishlist` | boolean | Pengaturan visibilitas `wishlist` |
| `data.show_in_progress` | boolean | Pengaturan visibilitas `in_progress` |
| `data.show_completed` | boolean | Pengaturan visibilitas `completed` |
| `data.created_at` | string | Waktu pendaftaran akun (`YYYY-MM-DD HH:MM:SS`) |
| `data.followers_count` | int | Jumlah follower |
| `data.following_count` | int | Jumlah following |
| `data.reviews_count` | int | Jumlah total review yang ditulis user |
| `data.collections_count` | int | Total seluruh koleksi milik user (`public` + `private`) |
| `data.public_collections_count` | int | Jumlah koleksi publik (`visibility = 'public'`) + 1 per flag `show_wishlist`, `show_in_progress`, `show_completed` yang bernilai `true` |
| `data.shelf_count` | int | Total media yang tersimpan di shelf user |

---

### 4.24 Update Profil User (`update_profile.php`)

- **File**: `ws/update_profile.php`
- **Method**: `POST` (`application/x-www-form-urlencoded`)

#### Cara Kerja Kode
1. Memastikan `user_id` (`id_user`/`id`) dan minimal salah satu field yang akan diubah dikirim.
2. Melakukan validasi per field yang dikirim: `username` dan `name` tidak boleh kosong, `email` harus valid, serta `show_wishlist`/`show_in_progress`/`show_completed` harus bernilai `true`/`false`/`1`/`0`.
3. Pengelolaan avatar mendukung 2 cara (`avatar_base64` maupun `avatar_url`):
   - **`avatar_base64` (prioritas utama jika tidak kosong)**: string Base64 gambar (dengan atau tanpa prefix `data:image/...;base64,`) didekode, divalidasi (maks. 5 MB), dikonversi ke JPG (via GD jika tersedia), disimpan ke `assets/profile/{user_id}.jpg`, dan kolom `users.avatar_url` disimpan sebagai `"omnishelf/assets/profile/{user_id}.jpg"`.
   - **`avatar_url` (jika tidak kosong)**: divalidasi sebagai URL `http://` atau `https://`, disimpan langsung ke kolom `users.avatar_url`, dan file lokal lama `assets/profile/{user_id}.jpg` (jika ada) dibersihkan.
   - **Reset avatar**: jika `avatar_base64` atau `avatar_url` dikirim sebagai string kosong (`""`) tanpa yang lain terisi, file lokal dihapus dan `users.avatar_url` diset `NULL` (otomatis kembali menggunakan avatar default `ui-avatars.com`).
4. Mengecek keberadaan user serta mengecek duplikasi `username`/`email` terhadap user lain (`id != ?`).
5. Mempertahankan nilai lama untuk field yang tidak dikirim, lalu menjalankan `UPDATE users` dan mengembalikan objek `data` profil terbaru dengan `avatar_url` yang sudah di-resolve oleh `resolveAvatarUrl()`.

#### Parameter Request (`POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `user_id` / `id_user` / `id` | int | Ya | ID user yang profilnya akan diperbarui |
| `username` | string | Opsional* | Username baru (unik, tidak boleh kosong jika dikirim) |
| `name` | string | Opsional* | Nama lengkap baru (tidak boleh kosong jika dikirim) |
| `email` | string | Opsional* | Email baru (valid & unik) |
| `avatar_base64` | string | Opsional* | Gambar avatar dalam format Base64 (maks. 5 MB, disimpan ke `assets/profile/{id}.jpg`; kirim string kosong `""` untuk reset ke default `ui-avatars.com`) |
| `avatar_url` | string | Opsional* | URL gambar (`http://` / `https://`) untuk dijadikan avatar (kirim string kosong `""` untuk reset ke default `ui-avatars.com`) |
| `bio` | string | Opsional* | Bio baru (kirim string kosong untuk mengubah jadi `NULL`) |
| `show_wishlist` | boolean | Opsional* | `true`/`1` atau `false`/`0` |
| `show_in_progress` | boolean | Opsional* | `true`/`1` atau `false`/`0` |
| `show_completed` | boolean | Opsional* | `true`/`1` atau `false`/`0` |

> *Minimal salah satu field opsional di atas wajib dikirim.

#### Cara Penggunaan
```bash
curl -X POST "{BASE_URL}/update_profile.php" \
  -d "user_id=1" \
  -d "name=Rakha Pratama Putra" \
  -d "bio=Sci-Fi & RPG enthusiast." \
  --data-urlencode "avatar_base64=/9j/4AAQSkZJRgABAQAAAQABAAD..."
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  {
    "status": "SUCCESS",
    "message": "Profile updated",
    "data": {
      "id": 1,
      "username": "rakha_dev",
      "name": "Rakha Pratama Putra",
      "email": "rakha@omnishelf.app",
      "avatar_url": "http://IP_SERVER/omnishelf/assets/profile/1.jpg?v=1733194800",
      "bio": "Sci-Fi & RPG enthusiast.",
      "show_wishlist": false,
      "show_in_progress": true,
      "show_completed": true
    }
  }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "user_id is required" }
  { "status": "ERROR", "message": "At least one field to update is required" }
  { "status": "ERROR", "message": "Invalid email format" }
  { "status": "ERROR", "message": "Invalid avatar_base64 encoding" }
  { "status": "ERROR", "message": "Avatar image is too large (max 5MB)" }
  { "status": "ERROR", "message": "Invalid avatar image data" }
  { "status": "ERROR", "message": "Username already exists" }
  { "status": "ERROR", "message": "Email already exists" }
  { "status": "ERROR", "message": "User not found" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan keberhasilan (`"Profile updated"`) |
| `data` | object | Objek profil user setelah diperbarui |
| `data.id` | int | ID user |
| `data.username` | string | Username terbaru |
| `data.name` | string | Nama lengkap terbaru |
| `data.email` | string | Alamat email terbaru |
| `data.avatar_url` | string \| null | URL foto profil terbaru |
| `data.bio` | string \| null | Bio terbaru |
| `data.show_wishlist` | boolean | Pengaturan visibilitas `wishlist` terbaru |
| `data.show_in_progress` | boolean | Pengaturan visibilitas `in_progress` terbaru |
| `data.show_completed` | boolean | Pengaturan visibilitas `finished` terbaru |

---

### 4.25 Ambil Curated List (`get_curated_list.php`)

- **File**: `ws/get_curated_list.php`
- **Method**: `GET` atau `POST`

#### Cara Kerja Kode
1. Mengambil daftar kurasi editorial dari tabel `curated_lists` (diurutkan default berdasarkan `sort_order ASC, id ASC` agar sesuai urutan layar *Browse*).
2. Mendukung filter & sorting di **level list**: `id` (`curated_list_id`), `media_type` (single/multi: `all`, `movie`, `book`, `music`, `game`), `search` (`title`/`description`), `list_sort_by` (`sort_order`, `title`, `created_at`, `item_count`), `list_direction`, dan `limit`.
3. **Mode Ringkas (`show_extended=false`, default)**:
   - Mengembalikan info kartu kurasi (`id`, `title`, `description`, `media_type`, `sort_order`, `item_count`, serta `poster_url` dan `banner_url` dari 1 media teratas dalam daftar tersebut).
4. **Mode Lengkap (`show_extended=true` atau `1`)**:
   - Mengembalikan detail list (`id`, `title`, `description`, `media_type`, `sort_order`, `created_at`, `item_count`) ditambah array `items` (`id`, `title`, `type`, `creator`, `release_year`, `poster_url`, `banner_url`, `avg_rating`) apabila `include_items=true` (default).
   - Array `items` mendukung filter (`type`/`category` multi, `genre_id`/`genre_ids` multi via `EXISTS`, `item_search`, `release_year`, `avg_rating`), sorting (`sort_by`: `avg_rating` default, `title`, `year`/`release_year`; `direction`: `ascending`/`descending`), dan `item_limit`.

#### Parameter Request (`GET` / `POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` / `curated_list_id` | int | Tidak | Ambil 1 curated list berdasarkan ID |
| `media_type` | string / array | Tidak | Filter satu atau beberapa `media_type` list: `all`, `movie`, `book`, `music`, `game` (dipisah koma atau array) |
| `search` | string | Tidak | Pencarian pada `title` atau `description` curated list |
| `list_sort_by` | string | Tidak | Urutan list: `sort_order` (default), `id`, `title`/`name`, `created_at`, atau `item_count` *(saat `show_extended=false`, `sort_by` juga dapat digunakan sebagai fallback)* |
| `list_direction` | string | Tidak | Arah urutan list: `ascending` (`asc`) atau `descending` (`desc`) — default `ASC` untuk `id`/`sort_order`/`title`/`name`, `DESC` untuk lainnya |
| `limit` | int | Tidak | Membatasi jumlah maksimum curated list (`LIMIT ?`, harus > 0) |
| `show_extended` | boolean | Tidak | `false` (default) untuk ringkasan kartu + `poster_url`/`banner_url`; `true`/`1` untuk detail + array `items` |
| `include_items` | boolean | Tidak | Berlaku saat `show_extended=true`: `true` (default) menyertakan `items`, `false`/`0` tanpa `items` |
| `type` / `category` | string / array | Tidak | *(Filter item, saat `show_extended=true`)* Filter kategori media (`movie,game` atau array) |
| `genre_id` / `genre_ids` | string / array | Tidak | *(Filter item, saat `show_extended=true`)* Filter ID genre (`1,2` atau array) |
| `item_search` | string | Tidak | *(Filter item, saat `show_extended=true`)* Pencarian pada `title` atau `creator` media di dalam list |
| `release_year` | int | Tidak | *(Filter item, saat `show_extended=true`)* Filter tahun rilis media |
| `avg_rating` | float | Tidak | *(Filter item, saat `show_extended=true`)* Filter rata-rata rating minimal media |
| `sort_by` | string | Tidak | *(Sort item, saat `show_extended=true`)* `avg_rating` (default), `id`, `title`/`name`, atau `year` (`release_year`) *(saat `show_extended=false` dan `list_sort_by` kosong, mengurutkan daftar curated list)* |
| `direction` | string | Tidak | *(Sort item, saat `show_extended=true`)* `ascending` (`asc`) atau `descending` (`desc`) — default `ASC` untuk `id`/`title`/`name`, `DESC` untuk lainnya |
| `item_limit` | int | Tidak | *(Limit item, saat `show_extended=true`)* Membatasi jumlah maksimum item per list (`LIMIT ?`, harus > 0) |

#### Cara Penggunaan
```bash
# Daftar ringkas seluruh curated list untuk layar Browse (urut sort_order ASC)
curl "{BASE_URL}/get_curated_list.php"

# Daftar curated list bertipe 'all' dan 'movie' beserta item-itemnya (maks 5 item per list)
curl "{BASE_URL}/get_curated_list.php?media_type=all,movie&show_extended=true&item_limit=5"

# Detail 1 curated list (id=1) dengan filter kategori game & urut judul A-Z
curl "{BASE_URL}/get_curated_list.php?id=1&show_extended=true&type=game&sort_by=title&direction=ascending"
```

#### Output yang Dihasilkan
- **Sukses (`show_extended=false`, default)**:
  ```json
  {
    "status": "SUCCESS",
    "data": [
      {
        "id": 1,
        "title": "New Releases 2025–2026",
        "description": "Pilihan film, buku, lagu, dan game rilisan terbaru paling ramai dibicarakan sepanjang 2025–2026.",
        "media_type": "all",
        "sort_order": 1,
        "item_count": 8,
        "poster_url": "https://www.rockstargames.com/VI/_next/static/media/Official_Cover_Art_landscape.12.uu2irr.2_a.jpg",
        "banner_url": "https://www.rockstargames.com/VI/_next/static/media/Official_Cover_Art_landscape.12.uu2irr.2_a.jpg"
      }
    ]
  }
  ```
- **Sukses (`show_extended=true`, `id=1`)**:
  ```json
  {
    "status": "SUCCESS",
    "data": [
      {
        "id": 1,
        "title": "New Releases 2025–2026",
        "description": "Pilihan film, buku, lagu, dan game rilisan terbaru paling ramai dibicarakan sepanjang 2025–2026.",
        "media_type": "all",
        "sort_order": 1,
        "created_at": "2026-11-28 12:11:00",
        "item_count": 8,
        "items": [
          {
            "id": 41,
            "title": "The Odyssey",
            "type": "movie",
            "creator": "Christopher Nolan",
            "release_year": 2026,
            "poster_url": "https://dx35vtwkllhj9.cloudfront.net/universalstudios/the-odyssey/images/regions/ca/onesheet.jpg",
            "banner_url": "https://dx35vtwkllhj9.cloudfront.net/universalstudios/the-odyssey/images/regions/ca/onesheet.jpg",
            "avg_rating": 0
          }
        ]
      }
    ]
  }
  ```
- **Data kosong**:
  ```json
  { "status": "ERROR", "message": "No data found" }
  ```

#### Struktur Variabel Output (Sukses)
**Mode `show_extended=false` *(default)***:
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `data` | array\<object\> | Daftar ringkas curated list |
| `data[].id` | int | ID unik curated list |
| `data[].title` | string | Judul curated list |
| `data[].description` | string \| null | Deskripsi singkat curated list |
| `data[].media_type` | string | Kategori list (`"all"`, `"movie"`, `"book"`, `"music"`, atau `"game"`) |
| `data[].sort_order` | int | Urutan tampil pada layar Browse |
| `data[].item_count` | int | Jumlah total media dalam curated list |
| `data[].poster_url` | string \| null | URL poster 1 media representatif (`null` jika list kosong) |
| `data[].banner_url` | string \| null | URL banner 1 media representatif (`null` jika list kosong) |

**Mode `show_extended=true`**:
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `data` | array\<object\> | Daftar detail curated list |
| `data[].id` | int | ID unik curated list |
| `data[].title` | string | Judul curated list |
| `data[].description` | string \| null | Deskripsi curated list |
| `data[].media_type` | string | Kategori list (`"all"`, `"movie"`, `"book"`, `"music"`, atau `"game"`) |
| `data[].sort_order` | int | Urutan tampil pada layar Browse |
| `data[].created_at` | string | Waktu curated list dibuat |
| `data[].item_count` | int | Jumlah total media dalam curated list |
| `data[].items` | array\<object\> | Daftar media di dalam curated list *(muncul jika `include_items=true`)* |
| `data[].items[].id` | int | ID media |
| `data[].items[].title` | string | Judul media |
| `data[].items[].type` | string | Kategori media (`movie`, `book`, `music`, `game`) |
| `data[].items[].creator` | string | Kreator media |
| `data[].items[].release_year` | int | Tahun rilis media |
| `data[].items[].poster_url` | string \| null | URL gambar poster media |
| `data[].items[].banner_url` | string \| null | URL gambar banner media |
| `data[].items[].avg_rating` | float | Rata-rata rating media (`0.00`–`5.00`) |

---

### 4.26 Tambah Personal Note (`add_notes.php`)

- **File**: `ws/add_notes.php`
- **Method**: `POST` (`application/x-www-form-urlencoded`)

#### Cara Kerja Kode
1. Memvalidasi parameter wajib `user_id` (alias `id_user`), `media_id` (alias `id_media`), dan `notes` (alias `note`, tidak boleh kosong).
2. Menjalankan `INSERT INTO personal_notes (user_id, media_id, notes)`, lalu mengambil baris yang baru tersimpan (`id`, `user_id`, `media_id`, `notes`, `created_at`, `updated_at`) untuk dikembalikan pada `data`.
3. Menangani error foreign key (`1452` -> `"Invalid user_id or media_id"`).

#### Parameter Request (`POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `user_id` / `id_user` | int | Ya | ID user pemilik catatan |
| `media_id` / `id_media` | int | Ya | ID media yang diberi catatan |
| `notes` / `note` | string | Ya | Isi teks catatan pribadi |

#### Cara Penggunaan
```bash
curl -X POST "{BASE_URL}/add_notes.php" \
  -d "user_id=1" \
  -d "media_id=1" \
  -d "notes=Tonton ulang adegan pembuka untuk referensi lighting."
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  {
    "status": "SUCCESS",
    "message": "Note added",
    "data": {
      "id": 11,
      "user_id": 1,
      "media_id": 1,
      "notes": "Tonton ulang adegan pembuka untuk referensi lighting.",
      "created_at": "2026-11-29 21:43:00",
      "updated_at": "2026-11-29 21:43:00"
    }
  }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "user_id, media_id, and notes are required" }
  { "status": "ERROR", "message": "Invalid user_id or media_id" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan keberhasilan (`"Note added"`) |
| `data` | object | Objek catatan yang baru dibuat |
| `data.id` | int | ID catatan hasil auto-increment |
| `data.user_id` | int | ID user pemilik catatan |
| `data.media_id` | int | ID media terkait |
| `data.notes` | string | Isi teks catatan pribadi |
| `data.created_at` | string | Waktu catatan dibuat (`YYYY-MM-DD HH:MM:SS`) |
| `data.updated_at` | string | Waktu terakhir catatan diperbarui |

---

### 4.27 Update Personal Note (`update_notes.php`)

- **File**: `ws/update_notes.php`
- **Method**: `POST` (`application/x-www-form-urlencoded`)

#### Cara Kerja Kode
1. Memastikan `notes` (alias `note`) tidak kosong dan pengidentifikasi catatan dikirim (`id`/`note_id`, atau pasangan `user_id` + `media_id`).
2. Jika `id` dikirim bersama `user_id`, sekaligus memverifikasi kepemilikan (`WHERE id = ? AND user_id = ?`). Jika hanya mengirim `user_id` + `media_id`, memperbarui catatan terbaru milik user pada media tersebut.
3. Menjalankan `UPDATE personal_notes SET notes = ? WHERE id = ?` lalu mengembalikan objek catatan terbaru beserta `updated_at`.

#### Parameter Request (`POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` / `note_id` | int | Ya* | ID catatan (*atau kirim pasangan `user_id` + `media_id`) |
| `user_id` / `id_user` | int | Opsional* | Wajib jika tanpa `id`; atau untuk verifikasi kepemilikan bersama `id` |
| `media_id` / `id_media` | int | Opsional* | Wajib jika tanpa `id` |
| `notes` / `note` | string | Ya | Isi teks catatan terbaru (tidak boleh kosong) |

#### Cara Penggunaan
```bash
# Update berdasarkan id catatan (+ opsional user_id untuk verifikasi)
curl -X POST "{BASE_URL}/update_notes.php" \
  -d "id=1" \
  -d "user_id=1" \
  -d "notes=Catatan sudah diperbarui setelah menonton ulang."

# Atau update berdasarkan pasangan user_id + media_id
curl -X POST "{BASE_URL}/update_notes.php" \
  -d "user_id=1" \
  -d "media_id=1" \
  -d "notes=Catatan terbaru untuk Blade Runner 2049."
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  {
    "status": "SUCCESS",
    "message": "Note updated",
    "data": {
      "id": 1,
      "user_id": 1,
      "media_id": 1,
      "notes": "Catatan sudah diperbarui setelah menonton ulang.",
      "created_at": "2026-11-28 08:11:25",
      "updated_at": "2026-11-29 21:44:00"
    }
  }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "notes is required and cannot be empty" }
  { "status": "ERROR", "message": "Provide note id, or both user_id and media_id" }
  { "status": "ERROR", "message": "Note not found" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan keberhasilan (`"Note updated"`) |
| `data` | object | Objek catatan setelah diperbarui |
| `data.id` | int | ID catatan |
| `data.user_id` | int | ID user pemilik catatan |
| `data.media_id` | int | ID media terkait |
| `data.notes` | string | Isi teks catatan terbaru |
| `data.created_at` | string | Waktu catatan pertama kali dibuat |
| `data.updated_at` | string | Waktu terakhir catatan diperbarui |

---

### 4.28 Hapus Item dari Shelf (`remove_shelf.php`)

- **File**: `ws/remove_shelf.php`
- **Method**: `POST` atau `GET` (membaca dari `$_REQUEST`)

#### Cara Kerja Kode
1. Memvalidasi parameter wajib `id_user` (alias `user_id`) dan `id_media` (alias `media_id`).
2. Mengecek keberadaan `(id_user, id_media)` pada tabel `shelf`; jika tidak ditemukan, mengembalikan `"Shelf item not found"`.
3. Dalam transaksi database, menghapus baris dari `shelf` sekaligus membersihkan entri log aktivitas shelf terkait (`wishlist`, `in_progress`, `finished`) di tabel `activities` agar feed tetap sinkron (aktivitas `review` tetap dipertahankan).

#### Parameter Request (`POST` / `GET`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id_user` / `user_id` | int | Ya | ID user pemilik shelf |
| `id_media` / `media_id` | int | Ya | ID media yang akan dihapus dari shelf |

#### Cara Penggunaan
```bash
curl -X POST "{BASE_URL}/remove_shelf.php" \
  -d "id_user=1" \
  -d "id_media=10"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  { "status": "SUCCESS", "message": "Media removed from shelf" }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "id_user and id_media are required" }
  { "status": "ERROR", "message": "Shelf item not found" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan keberhasilan (`"Media removed from shelf"`) |

---

### 4.29 Sinkronisasi Item Collection (`update_collection_item.php`)

- **File**: `ws/update_collection_item.php`
- **Method**: `POST` (`application/x-www-form-urlencoded`)

#### Cara Kerja Kode
1. Memvalidasi parameter wajib `user_id` (alias `id_user`) dan `media_id` (alias `id_media`).
2. Mem-parsing parameter `collection_id` (alias `collection_ids` atau `id_collection`) sebagai **state akhir** koleksi milik user yang harus berisi media tersebut. Mendukung:
   - Kosong (`collection_id=` atau `[]` atau tidak dikirim) untuk menghapus media dari seluruh koleksi milik user tersebut
   - Tunggal (`collection_id=1`)
   - CSV (`collection_id=1,2,3`)
   - JSON array (`collection_id=[1,2,3]`)
   - Array POST (`collection_id[]=1&collection_id[]=2`)
   Token non-angka/negatif ditolak dengan `"Invalid collection_id format"` untuk mencegah penghapusan tak sengaja.
3. Memverifikasi `user_id` ada di `users`, `media_id` ada di `media_items`, serta seluruh `collection_id` yang dikirim valid dan dimiliki oleh `user_id`.
4. Membaca koleksi milik `user_id` yang saat ini berisi `media_id` (`existing`), lalu menghitung diff:
   - `to_add = desired - existing` → di-`INSERT`
   - `to_remove = existing - desired` → di-`DELETE`
   - `unchanged = desired ∩ existing` → **tidak disentuh** sehingga `added_at` aslinya tetap utuh
5. Menjalankan penambahan dan penghapusan dalam **1 transaksi**, serta memperbarui `collections.updated_at = CURRENT_TIMESTAMP` hanya pada koleksi yang berubah. Bersifat idempotent (jika tidak ada perubahan, tetap mengembalikan `"SUCCESS"`).

#### Parameter Request (`POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `user_id` / `id_user` | int | Ya | ID user pemilik koleksi |
| `media_id` / `id_media` | int | Ya | ID media yang disinkronkan |
| `collection_id` / `collection_ids` / `id_collection` | int / string / array | Tidak | Daftar ID koleksi final yang tercentang (`1`, `1,2,3`, `[1,2,3]`, `collection_id[]=1`, atau kosong `""` untuk uncheck semua) |

#### Cara Penggunaan
```bash
# Sinkronkan media 42 agar hanya ada di koleksi 1, 2, dan 3 (sebelumnya 3, 4 -> tambah 1 & 2, hapus 4, biarkan 3)
curl -X POST "{BASE_URL}/update_collection_item.php" \
  -d "user_id=1" \
  -d "media_id=42" \
  -d "collection_id=1,2,3"

# Hapus media 42 dari seluruh koleksi milik user 1 (uncheck semua)
curl -X POST "{BASE_URL}/update_collection_item.php" \
  -d "user_id=1" \
  -d "media_id=42" \
  -d "collection_id="
```

#### Output yang Dihasilkan
- **Sukses (ada perubahan)**:
  ```json
  {
    "status": "SUCCESS",
    "message": "Collection items updated",
    "data": {
      "user_id": 1,
      "media_id": 42,
      "collection_ids": [1, 2, 3],
      "added_collection_ids": [1, 2],
      "removed_collection_ids": [4],
      "unchanged_collection_ids": [3],
      "added_count": 2,
      "removed_count": 1
    }
  }
  ```
- **Sukses (tidak ada perubahan)**:
  ```json
  {
    "status": "SUCCESS",
    "message": "No changes made to collection items",
    "data": {
      "user_id": 1,
      "media_id": 42,
      "collection_ids": [3, 4],
      "added_collection_ids": [],
      "removed_collection_ids": [],
      "unchanged_collection_ids": [3, 4],
      "added_count": 0,
      "removed_count": 0
    }
  }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "user_id and media_id are required" }
  { "status": "ERROR", "message": "Invalid collection_id format" }
  { "status": "ERROR", "message": "User not found" }
  { "status": "ERROR", "message": "Media not found" }
  { "status": "ERROR", "message": "Collection not found or access denied" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | `"Collection items updated"` atau `"No changes made to collection items"` |
| `data` | object | Ringkasan hasil sinkronisasi |
| `data.user_id` | int | ID user pemilik koleksi |
| `data.media_id` | int | ID media yang disinkronkan |
| `data.collection_ids` | array\<int\> | Daftar final ID koleksi yang berisi media setelah sinkronisasi |
| `data.added_collection_ids` | array\<int\> | Daftar ID koleksi yang baru ditambahkan |
| `data.removed_collection_ids` | array\<int\> | Daftar ID koleksi yang dihapus |
| `data.unchanged_collection_ids` | array\<int\> | Daftar ID koleksi yang tetap (tidak disentuh) |
| `data.added_count` | int | Jumlah koleksi yang baru ditambahkan |
| `data.removed_count` | int | Jumlah koleksi yang dihapus |

---

### 4.30 Ringkasan Finished & Genre Shelf (`get_summary.php`)

- **File**: `ws/get_summary.php`
- **Method**: `GET` atau `POST`

#### Cara Kerja Kode
1. Memvalidasi parameter wajib `user_id` (alias `id_user` / `id`) dan memastikan user tersebut ada di tabel `users`.
2. Mem-parsing parameter periode `period` (alias `filter` / `range`, default `all_time`), mendukung variasi spasi/hyphen/underscore:
   - `this_week` (`this week` / `week`): memfilter `YEARWEEK(COALESCE(s.completed_at, s.created_at), 1) = YEARWEEK(CURDATE(), 1)` (minggu ISO dimulai hari Senin).
   - `this_month` (`this month` / `month`): memfilter bulan & tahun berjalan.
   - `this_year` (`this year` / `year`): memfilter tahun berjalan.
   - `all_time` (`all time` / `all`): tanpa batas waktu.
3. Menjalankan 2 query atas entri `shelf` milik `user_id` yang berstatus `'finished'` (plus filter opsional `type`/`category`):
   - `total_finished`: jumlah media unik berstatus `finished` pada periode tersebut.
   - `genres`: rincian genre (`id`, `name`, `total_finished`) diurutkan dari `total_finished DESC, g.name ASC` (dengan opsional `limit`).
4. Tetap mengembalikan `"status": "SUCCESS"` dengan `total_finished: 0` dan `genres: []` apabila belum ada media yang selesai pada periode terpilih.

#### Parameter Request (`GET` / `POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `user_id` / `id_user` / `id` | int | Ya | ID user yang ingin dilihat ringkasan shelf-nya |
| `period` / `filter` / `range` | string | Tidak | `this_week`, `this_month`, `this_year`, atau `all_time` (default `all_time`; juga menerima format berspasi seperti `this month`) |
| `type` / `category` | string / array | Tidak | Opsional filter satu atau beberapa kategori media (`movie`, `book`, `music`, `game`) |
| `limit` | int | Tidak | Membatasi jumlah maksimum genre yang dikembalikan pada `data.genres` (`LIMIT ?`, harus > 0) |

#### Cara Penggunaan
```bash
# Ringkasan all time user id=1
curl "{BASE_URL}/get_summary.php?user_id=1"

# Ringkasan bulan ini (this_month)
curl "{BASE_URL}/get_summary.php?user_id=1&period=this_month"

# Ringkasan minggu ini khusus movie & game, top 5 genre
curl "{BASE_URL}/get_summary.php?user_id=1&period=this_week&type=movie,game&limit=5"

# Ringkasan tahun ini (this_year)
curl "{BASE_URL}/get_summary.php?user_id=1&period=this_year"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  {
    "status": "SUCCESS",
    "data": {
      "user_id": 1,
      "period": "this_month",
      "total_finished": 6,
      "genres": [
        {
          "id": 1,
          "name": "Sci-Fi",
          "total_finished": 4
        },
        {
          "id": 8,
          "name": "Action",
          "total_finished": 2
        }
      ]
    }
  }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "user_id (or id_user) is required" }
  { "status": "ERROR", "message": "Invalid period. Allowed values: this_week, this_month, this_year, all_time" }
  { "status": "ERROR", "message": "User not found" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `data` | object | Ringkasan shelf `finished` user |
| `data.user_id` | int | ID user |
| `data.period` | string | Periode yang diterapkan (`"this_week"`, `"this_month"`, `"this_year"`, atau `"all_time"`) |
| `data.total_finished` | int | Total media unik berstatus `finished` pada periode tersebut |
| `data.genres` | array\<object\> | Daftar genre dari media `finished`, diurutkan dari jumlah terbanyak |
| `data.genres[].id` | int | ID genre |
| `data.genres[].name` | string | Nama genre |
| `data.genres[].total_finished` | int | Jumlah media `finished` yang memiliki genre tersebut |

---

### 4.31 Ambil Rentang Tahun Rilis Media (`get_year_range.php`)

- **File**: `ws/get_year_range.php`
- **Method**: `GET` atau `POST`

#### Cara Kerja Kode
1. Menjalankan `SELECT MIN(release_year) AS min_year, MAX(release_year) AS max_year FROM media_items WHERE release_year IS NOT NULL`.
2. Mendukung filter opsional `type` / `category` (tunggal atau multi) dan `future` (`true`/`false`) agar rentang tahun bisa menyesuaikan filter yang sedang aktif di aplikasi.
3. Mengembalikan `"status": "ERROR"` (`"No data found"`) apabila tidak ada media yang cocok.

#### Parameter Request (`GET` / `POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `type` / `category` | string / array | Tidak | Filter satu atau beberapa kategori media (`movie`, `book`, `music`, `game`) |
| `future` | boolean | Tidak | `true`/`1` untuk hanya media belum rilis (`release_year > tahun saat ini`); `false`/`0` untuk hanya media sudah rilis (`release_year <= tahun saat ini`); kosongkan untuk semua |

#### Cara Penggunaan
```bash
# Rentang tahun dari seluruh media
curl "{BASE_URL}/get_year_range.php"

# Rentang tahun khusus movie & game yang sudah rilis
curl "{BASE_URL}/get_year_range.php?type=movie,game&future=false"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  {
    "status": "SUCCESS",
    "data": {
      "min_year": 1982,
      "max_year": 2027
    }
  }
  ```
- **Data kosong**:
  ```json
  { "status": "ERROR", "message": "No data found" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `data` | object | Rentang tahun rilis media |
| `data.min_year` | int | Tahun rilis paling tua |
| `data.max_year` | int | Tahun rilis paling baru |

---

### 4.32 Update Visibilitas Shelf User (`update_shelf_visibility.php`)

- **File**: `ws/update_shelf_visibility.php`
- **Method**: `POST` (`application/x-www-form-urlencoded`)

#### Cara Kerja Kode
1. Memvalidasi parameter wajib `user_id` (alias `id_user` / `id`) dan minimal 1 pengaturan visibilitas.
2. Mendukung 2 cara pengiriman parameter:
   - **Per-flag**: `show_wishlist`, `show_in_progress`, dan/atau `show_finished` (alias `show_completed` — memetakan ke kolom DB `users.show_completed`).
   - **Per-status**: `status` (`wishlist`, `in_progress`, `finished`/`completed`) + `visibility` (`public`/`private`/`true`/`false`/`1`/`0`).
3. Nilai setiap flag menerima `true`/`1`/`public` (= `1`) dan `false`/`0`/`private` (= `0`). Flag yang tidak dikirim tetap mempertahankan nilai sebelumnya di tabel `users`.

#### Parameter Request (`POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `user_id` / `id_user` / `id` | int | Ya | ID user pemilik shelf |
| `show_wishlist` | boolean / string | Opsional* | `true`/`1`/`public` atau `false`/`0`/`private` |
| `show_in_progress` | boolean / string | Opsional* | `true`/`1`/`public` atau `false`/`0`/`private` |
| `show_finished` / `show_completed` | boolean / string | Opsional* | `true`/`1`/`public` atau `false`/`0`/`private` (menyimpan ke kolom `users.show_completed`) |
| `status` + `visibility` | string | Opsional* | Alternatif untuk mengubah 1 status sekaligus (`status`: `wishlist`/`in_progress`/`finished`, `visibility`: `public`/`private`/`true`/`false`) |

> *Minimal salah satu flag (`show_wishlist`, `show_in_progress`, `show_finished`/`show_completed`) atau pasangan `status` + `visibility` wajib dikirim.

#### Cara Penggunaan
```bash
# Ubah 1 atau beberapa flag sekaligus
curl -X POST "{BASE_URL}/update_shelf_visibility.php" \
  -d "user_id=1" \
  -d "show_wishlist=true" \
  -d "show_in_progress=false" \
  -d "show_finished=true"

# Atau ubah 1 status shelf tertentu dengan status + visibility
curl -X POST "{BASE_URL}/update_shelf_visibility.php" \
  -d "user_id=1" \
  -d "status=finished" \
  -d "visibility=private"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  {
    "status": "SUCCESS",
    "message": "Shelf visibility updated",
    "data": {
      "user_id": 1,
      "show_wishlist": true,
      "show_in_progress": false,
      "show_completed": true,
      "show_finished": true
    }
  }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "user_id is required" }
  { "status": "ERROR", "message": "At least one of show_wishlist, show_in_progress, show_finished (or status + visibility) is required" }
  { "status": "ERROR", "message": "Invalid show_finished. Allowed values: true, false, 1, 0, public, private" }
  { "status": "ERROR", "message": "User not found" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan keberhasilan (`"Shelf visibility updated"`) |
| `data` | object | Status visibilitas shelf terbaru milik user |
| `data.user_id` | int | ID user |
| `data.show_wishlist` | boolean | Visibilitas shelf `wishlist` (`true` = public, `false` = private) |
| `data.show_in_progress` | boolean | Visibilitas shelf `in_progress` |
| `data.show_completed` | boolean | Visibilitas shelf `finished` (sesuai nama kolom DB `show_completed`) |
| `data.show_finished` | boolean | Alias dari `show_completed` |

---

### 4.33 Hapus Akun User (`delete_account.php`)

- **File**: `ws/delete_account.php`
- **Method**: `POST` (`application/x-www-form-urlencoded`)

#### Cara Kerja Kode
1. Mencari akun target berdasarkan `user_id` (alias `id_user` / `id`), atau `username`, atau `email`.
2. Jika parameter opsional `password` dikirim, memverifikasinya terhadap `users.password` (`password_verify()` maupun plain text untuk data testing) sebelum menghapus akun.
3. Mengambil daftar `id_media` yang pernah di-review oleh user tersebut sebelum penghapusan.
4. Dalam satu transaksi:
   - Menghapus baris pada tabel `users` (seluruh data terkait di `followers`, `reviews`, `shelf`, `collections`, `collection_items`, `personal_notes`, dan `activities` otomatis terhapus melalui `ON DELETE CASCADE`).
   - Menyinkronkan ulang `rating_sum`, `rating_count`, dan `avg_rating` pada `media_items` untuk setiap media yang terdampak.

#### Parameter Request (`POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `user_id` / `id_user` / `id` | int | Salah satu* | ID user yang akan dihapus |
| `username` | string | Salah satu* | Username user (jika `user_id` tidak dikirim) |
| `email` | string | Salah satu* | Email user (jika `user_id` & `username` tidak dikirim) |
| `password` | string | Tidak | Opsional untuk verifikasi konfirmasi password sebelum penghapusan akun |

> *Minimal salah satu identitas user (`user_id`, `username`, atau `email`) wajib dikirim.

#### Cara Penggunaan
```bash
# Hapus akun dengan verifikasi password (direkomendasikan)
curl -X POST "{BASE_URL}/delete_account.php" \
  -d "user_id=6" \
  -d "password=password"

# Hapus akun langsung dengan user_id (konfirmasi dialog tanpa password)
curl -X POST "{BASE_URL}/delete_account.php" \
  -d "user_id=6"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  { "status": "SUCCESS", "message": "Account deleted" }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "user_id (or username/email) is required" }
  { "status": "ERROR", "message": "User not found" }
  { "status": "ERROR", "message": "Password is incorrect" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan keberhasilan (`"Account deleted"`) |

---

### 4.34 Hapus Personal Note (`delete_notes.php`)

- **File**: `ws/delete_notes.php`
- **Method**: `POST` atau `GET`

#### Cara Kerja Kode
1. Mencari catatan target di tabel `personal_notes` berdasarkan:
   - `id` (alias `note_id`) — jika `user_id` ikut dikirim, sekaligus memverifikasi kepemilikan (`WHERE id = ? AND user_id = ?`).
   - Atau pasangan `user_id` (alias `id_user`) + `media_id` (alias `id_media`), memilih catatan terbaru (`ORDER BY updated_at DESC, id DESC LIMIT 1`).
2. Jika tidak ditemukan, mengembalikan `"Note not found"`.
3. Menghapus catatan dari tabel `personal_notes` berdasarkan `id`.

#### Parameter Request (`POST` / `GET`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` / `note_id` | int | Opsional* | ID catatan pribadi yang akan dihapus |
| `user_id` / `id_user` | int | Opsional* | ID pemilik catatan (wajib jika lookup tanpa `id`, atau opsional untuk verifikasi pemilik saat mengirim `id`) |
| `media_id` / `id_media` | int | Opsional* | ID media (wajib jika lookup tanpa `id`) |

> *Kirim `id` (`note_id`) **atau** pasangan `user_id` + `media_id`.

#### Cara Penggunaan
```bash
# Hapus berdasarkan id catatan (dengan verifikasi pemilik)
curl -X POST "{BASE_URL}/delete_notes.php" \
  -d "id=5" \
  -d "user_id=1"

# Hapus catatan terbaru milik user_id=1 pada media_id=42
curl -X POST "{BASE_URL}/delete_notes.php" \
  -d "user_id=1" \
  -d "media_id=42"
```

#### Output yang Dihasilkan
- **Sukses**:
  ```json
  { "status": "SUCCESS", "message": "Note deleted" }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "Provide note id, or both user_id and media_id" }
  { "status": "ERROR", "message": "Note not found" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `message` | string | Pesan keberhasilan (`"Note deleted"`) |

---

### 4.35 Cek Status Follow (`check_follow.php`)

- **File**: `ws/check_follow.php`
- **Method**: `GET` atau `POST`

#### Cara Kerja Kode
1. Memvalidasi parameter wajib `me` (alias `id_user1` / `follower_id` / `user_id`) dan `other` (alias `id_user2` / `following_id` / `target_id` / `other_id`).
2. Mengecek tabel `followers` (`WHERE id_user1 = ? AND id_user2 = ? LIMIT 1`) apakah `me` sudah mengikuti `other`.
3. Mengembalikan `"status": "SUCCESS"` dengan `is_following` (`true` / `false`) beserta `followed_at` (atau `null` bila belum mengikuti).

#### Parameter Request (`GET` / `POST`)
| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `me` / `id_user1` / `follower_id` / `user_id` | int | Ya | ID user yang dicek (yang mengikuti) |
| `other` / `id_user2` / `following_id` / `target_id` / `other_id` | int | Ya | ID user target (yang diikuti) |

#### Cara Penggunaan
```bash
# Cek apakah user 1 sudah follow user 2
curl "{BASE_URL}/check_follow.php?me=1&other=2"
```

#### Output yang Dihasilkan
- **Sukses (sudah follow)**:
  ```json
  {
    "status": "SUCCESS",
    "data": {
      "me": 1,
      "other": 2,
      "is_following": true,
      "followed_at": "2026-11-25 06:39:19"
    }
  }
  ```
- **Sukses (belum follow)**:
  ```json
  {
    "status": "SUCCESS",
    "data": {
      "me": 1,
      "other": 5,
      "is_following": false,
      "followed_at": null
    }
  }
  ```
- **Error**:
  ```json
  { "status": "ERROR", "message": "me and other are required" }
  ```

#### Struktur Variabel Output (Sukses)
| Variabel | Tipe | Keterangan |
|---|---|---|
| `status` | string | Status eksekusi (`"SUCCESS"` atau `"ERROR"`) |
| `data` | object | Status relasi follow antara `me` dan `other` |
| `data.me` | int | ID user `me` (`id_user1`) |
| `data.other` | int | ID user `other` (`id_user2`) |
| `data.is_following` | boolean | `true` jika `me` sudah mengikuti `other`, `false` jika belum |
| `data.followed_at` | string \| null | Waktu mulai follow (`null` jika belum follow) |

---

## 5. Panduan Integrasi Android (Volley)

### Contoh Request `POST` (misal: `login.php` / `add_to_shelf.php` / `update_shelf.php`)
```kotlin
val url = "http://10.0.2.2/UAS_NMP/ws/login.php"
val request = object : StringRequest(
    Method.POST, url,
    { response ->
        val json = JSONObject(response)
        if (json.getString("status") == "SUCCESS") {
            val user = json.getJSONObject("data")
            val userId = user.getInt("id")
            val name = user.getString("name")
        } else {
            val errorMsg = json.getString("message")
        }
    },
    { error ->
        // Tangani error jaringan
    }
) {
    override fun getParams(): MutableMap<String, String> {
        return hashMapOf(
            "username" to "rakha_dev",
            "password" to "password"
        )
    }
}
queue.add(request)
```

### Contoh Request `GET` (daftar ringkas `get_media.php`)
```kotlin
val url = "http://10.0.2.2/UAS_NMP/ws/get_media.php?type=movie,game&genre_id=1,2&sort_by=avg_rating&direction=descending"
val request = StringRequest(
    Request.Method.GET, url,
    { response ->
        val json = JSONObject(response)
        if (json.getString("status") == "SUCCESS") {
            val mediaArray = json.getJSONArray("data")
            for (i in 0 until mediaArray.length()) {
                val item = mediaArray.getJSONObject(i)
                val id = item.getInt("id")
                val title = item.getString("title")
                val type = item.getString("type")
                val posterUrl = item.optString("poster_url")
                val bannerUrl = item.optString("banner_url")
                val avgRating = item.getDouble("avg_rating")
            }
        }
    },
    { error ->
        // Tangani error jaringan
    }
)
queue.add(request)
```

### Contoh Request `GET` (detail lengkap `get_media.php?show_extended=true`)
```kotlin
val url = "http://10.0.2.2/UAS_NMP/ws/get_media.php?id=1&user_id=1&show_extended=true"
val request = StringRequest(
    Request.Method.GET, url,
    { response ->
        val json = JSONObject(response)
        if (json.getString("status") == "SUCCESS") {
            val item = json.getJSONArray("data").getJSONObject(0)
            val metadata = item.optJSONObject("metadata")
            val genres = item.getJSONArray("genres")
            val shelfStatus = if (item.isNull("shelf_status")) null else item.getString("shelf_status")
            val collectionIds = item.optJSONArray("collection_ids") // null jika belum masuk koleksi
            val personalNotes = item.optJSONArray("personal_notes") // null jika belum ada catatan
        }
    },
    { error ->
        // Tangani error jaringan
    }
)
queue.add(request)
```
