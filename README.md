# OmniShelf

OmniShelf adalah platform katalog dan pelacakan media lintas kategori (film, buku, musik, dan game) untuk mata kuliah Native Mobile Programming (UAS NMP). Satu repositori ini berisi tiga komponen yang terhubung ke basis data MySQL yang sama (`omnishelf_db`):

1. **Aplikasi Android (`OmniShelf/`)**: klien mobile native berbasis Kotlin dan Material 3.
2. **REST Web Service (`ws/`)**: 34 endpoint PHP 8.5 + MySQLi dalam format JSON yang dikonsumsi aplikasi Android.
3. **Aplikasi Web & Konsol Admin (`web/`)**: antarmuka web mandiri berbasis PHP, CSS, dan JavaScript untuk pengguna sekaligus pengelolaan katalog, akun, kurasi, dan moderasi oleh admin.

---

## Arsitektur Sistem

```text
+---------------------------+          +---------------------------------+
|   Android App (Kotlin)    |          |   Web App & Admin Console       |
|   OmniShelf/              |          |   web/ (PHP + CSS + JS)         |
|   Volley + Gson + Picasso |          |   Session + CSRF + Service Layer|
+-------------+-------------+          +----------------+----------------+
              | HTTP JSON                               |
              v                                         | MySQLi langsung
+---------------------------+                           | (tanpa via ws/)
|   REST API (PHP 8.5)      |                           |
|   ws/ (34 endpoint)       |                           |
+-------------+-------------+                           |
              | MySQLi (utf8mb4)                        |
              v                                         v
         +---------------------------------------------------+
         |             MySQL 8.0+ (omnishelf_db)             |
         |                  13 tabel InnoDB                  |
         +---------------------------------------------------+
```

---

## Struktur Repositori

```text
UAS_NMP/
├── OmniShelf/                        # Proyek Android (Kotlin, Gradle Kotlin DSL)
│   ├── app/
│   │   ├── build.gradle.kts          # minSdk 26, targetSdk/compileSdk 37, ViewBinding
│   │   └── src/main/
│   │       ├── AndroidManifest.xml
│   │       ├── java/com/logcat/omnishelf/
│   │       │   ├── activity/         # 16 Activity (auth, main, detail, profil, pengaturan)
│   │       │   ├── adapter/          # 16 Adapter RecyclerView & ViewPager2
│   │       │   ├── classes/          # 14 Model data, VolleySingleton, OmniShelfApp
│   │       │   └── fragment/         # 22 Fragment (5 tab utama, onboarding, dialog)
│   │       └── res/                  # Layout XML, tema Light/Dark, font Mali & Poppins
│   └── gradle/libs.versions.toml     # Katalog versi dependensi
├── ws/                               # Backend REST Web Service untuk Android
│   ├── koneksi.php                   # Koneksi MySQLi, header CORS/JSON, resolver URL asset & avatar
│   ├── *.php                         # 34 endpoint API
│   ├── omnishelf                     # Contoh konfigurasi virtual host Nginx
│   ├── API_DOCUMENTATION.md          # Dokumentasi lengkap seluruh endpoint API
│   ├── DEPLOYMENT_UBUNTU.md          # Panduan deployment Ubuntu + Nginx + PHP 8.5 + MySQL
│   ├── db_baru/                      # Skema database utama (1 schema.sql) & file seeder terbaru
│   ├── db_lama/                      # Skema & seeder versi awal (arsip)
│   └── example/                      # Contoh skrip referensi awal
├── web/                              # Website pengguna & Konsol Admin (mandiri)
│   ├── koneksi.php                   # Koneksi MySQLi & resolver asset khusus web
│   ├── includes/
│   │   ├── bootstrap.php             # Session, CSRF token, flash message, helper autentikasi
│   │   ├── layout.php                # Header, navigasi, footer, switch tema Light/Dark
│   │   ├── media_service.php         # Query katalog, genre, rentang tahun, curated list, metadata
│   │   ├── user_service.php          # Auth, profil, follow, shelf, koleksi, review, catatan, feed
│   │   └── admin_service.php         # Statistik dashboard, CRUD admin, reset sandi, moderasi
│   ├── admin/                        # 6 halaman konsol admin (index, media, users, genres, curated, moderation)
│   ├── assets/                       # CSS (app.css) & JavaScript (app.js)
│   └── *.php                         # 12 halaman pengguna (Explore, Browse, Shelf, Community, dll.)
└── README.md
```

---

## Fitur Utama

### 1. Aplikasi Android (`OmniShelf/`)

Aplikasi berjalan dengan 5 tab utama di `MainActivity` (Explore, Search, Shelf, Social, Profile) ditambah alur onboarding dan pengaturan akun:

| Area | Cakupan Fitur |
|---|---|
| Autentikasi & Akun | Onboarding 3 halaman, registrasi, login, sesi via `SharedPreferences`, ubah profil dan upload avatar, ubah detail akun, ganti password, hapus akun, serta switch tema Gelap/Terang (default Dark Mode melalui `OmniShelfApp`) |
| Eksplorasi & Pencarian | Media terbaru, `top_rated`, `trending`, media mendatang (`future`), daftar kurasi editorial (`curated_lists`), pencarian judul atau kreator, serta filter multi-kategori, multi-genre, rentang tahun rilis, dan pengurutan |
| Detail Media | Poster, banner, sinopsis, genre, metadata khusus per tipe (`movie`, `book`, `music`, `game`), status rak (`wishlist`, `in_progress`, `finished`), checklist koleksi, ulasan & rating bintang 1 sampai 5, dan catatan pribadi (`personal_notes`) |
| Rak & Koleksi | Daftar media per status rak, ringkasan media selesai berdasarkan periode dan genre (`get_summary.php`), pengelolaan koleksi publik/privat (buat, ubah, hapus), dan pengaturan privasi visibilitas rak |
| Komunitas & Sosial | Linimasa aktivitas teman yang diikuti (`wishlist`, `in_progress`, `finished`, `review`) dengan aksi cepat simpan ke rak atau koleksi, pencarian pengguna lain, profil publik pengguna lain, status follow, serta daftar followers dan following |

### 2. REST Web Service (`ws/`)

Seluruh 34 endpoint mengembalikan JSON standar (`status`: `"SUCCESS"` atau `"ERROR"`) dengan prepared statements MySQLi dan charset `utf8mb4`.

| Kelompok | Jumlah | Endpoint |
|---|---|---|
| Autentikasi & Akun | 6 | `register.php`, `login.php`, `get_account_detail.php`, `update_profile.php`, `update_password.php`, `delete_account.php` |
| Media & Eksplorasi | 4 | `get_media.php`, `get_genre.php`, `get_year_range.php`, `get_curated_list.php` |
| Shelf & Ringkasan | 6 | `get_shelf.php`, `add_to_shelf.php`, `update_shelf.php`, `remove_shelf.php`, `update_shelf_visibility.php`, `get_summary.php` |
| Koleksi | 7 | `get_collection.php`, `create_collection.php`, `update_collection.php`, `delete_collection.php`, `add_to_collection.php`, `remove_from_collection.php`, `update_collection_item.php` |
| Ulasan & Catatan Pribadi | 7 | `get_reviews.php`, `add_reviews.php`, `update_reviews.php`, `delete_reviews.php`, `add_notes.php`, `update_notes.php`, `delete_notes.php` |
| Sosial & Feed | 4 | `get_profile.php`, `get_followers.php`, `check_follow.php`, `get_feeds.php` |

Detail parameter, contoh `cURL`, dan skema output JSON tiap endpoint tersedia di [ws/API_DOCUMENTATION.md](ws/API_DOCUMENTATION.md).

### 3. Aplikasi Web & Konsol Admin (`web/`)

Berjalan langsung di atas MySQL tanpa bergantung pada panggilan HTTP ke `ws/`. Seluruh aksi tulis dilindungi verifikasi CSRF token.

- **Halaman Pengguna (`web/*.php`)**: mencakup seluruh fitur utama aplikasi (`index.php`, `browse.php`, `curated.php`, `media.php`, `shelf.php`, `collection.php`, `community.php`, `profile.php`, `settings.php`, `login.php`, `register.php`, `logout.php`).
- **Konsol Admin (`web/admin/*.php`)**:
  - `admin/index.php`: ringkasan jumlah data, daftar media yang belum lengkap (tanpa poster, banner, atau genre), dan sinkronisasi ulang agregat rating seluruh media.
  - `admin/media.php`: tambah, ubah, dan hapus media beserta form metadata dinamis per kategori, tautan genre, serta upload atau URL poster/banner.
  - `admin/users.php`: pencarian dan pengelolaan pengguna, reset password akun user, sunting profil, dan hapus akun.
  - `admin/genres.php`: kelola taksonomi genre beserta jumlah media yang memakai tiap genre.
  - `admin/curated.php`: buat dan atur daftar kurasi editorial beserta item media di dalamnya.
  - `admin/moderation.php`: moderasi ulasan pengguna, koleksi publik maupun privat, serta entri aktivitas komunitas.

---

## Skema Database (`omnishelf_db`)

Skema utama berada di [ws/db_baru/1 schema.sql](ws/db_baru/1%20schema.sql) dengan 13 tabel InnoDB (`utf8mb4_unicode_ci`):

| Tabel | Peran |
|---|---|
| `users` | Akun pengguna, hash password bcrypt, avatar, bio, dan flag privasi rak (`show_wishlist`, `show_in_progress`, `show_completed`) |
| `followers` | Relasi follow antar pengguna (`id_user1` mengikuti `id_user2`) |
| `genres` | Daftar master genre media |
| `media_items` | Katalog media (`movie`, `book`, `music`, `game`), metadata JSON, URL poster/banner, dan agregat rating (`rating_sum`, `rating_count`, `avg_rating`) |
| `genres_media` | Relasi many-to-many antara `genres` dan `media_items` |
| `reviews` | Ulasan dan skor rating 1 sampai 5 (maksimal 1 review per pasangan user dan media) |
| `shelf` | Status pelacakan media per user (`wishlist`, `in_progress`, `finished`) beserta `completed_at` |
| `collections` | Koleksi kustom milik pengguna dengan visibilitas `public` atau `private` |
| `collection_items` | Relasi many-to-many media di dalam koleksi |
| `personal_notes` | Catatan pribadi user pada media tertentu |
| `activities` | Log aktivitas untuk social feed (`wishlist`, `in_progress`, `finished`, `review`) |
| `curated_lists` | Daftar kurasi editorial untuk layar eksplorasi |
| `curated_list_items` | Item media di dalam tiap curated list |

---

## Teknologi yang Digunakan

| Komponen | Teknologi & Versi |
|---|---|
| Android App | Kotlin, Android Gradle Plugin 9.4.1, Java 11, ViewBinding, Material 3 (`1.14.0`), `minSdk 26`, `targetSdk 37`, Volley `1.2.1`, Gson `2.13.2`, Picasso `2.71828` |
| REST Web Service | PHP 8.5, MySQLi, Nginx + PHP-FPM |
| Web App & Admin | PHP 8.5, MySQLi, HTML5, CSS3 (Light/Dark theme), Vanilla JavaScript |
| Database | MySQL 8.0+ (`omnishelf_db`, InnoDB, `utf8mb4`) |

---

## Cara Menjalankan Secara Lokal

### 1. Siapkan Database MySQL

1. Jalankan MySQL 8.0+ (via Laragon, XAMPP, atau instalasi MySQL lokal).
2. Buat database dan tabel dari skema utama:
   ```bash
   mysql -u root -p < "ws/db_baru/1 schema.sql"
   ```
3. Impor data awal sesuai kebutuhan:
   - Untuk memakai URL poster/banner eksternal: impor file `*_external.sql` (`2 omnishelf_combine_external.sql`, `3 omnishelf_additional_external.sql`, `5 omnishelf_additional_v2_external.sql`).
   - Untuk memakai file gambar lokal di folder `assets/`: impor file `*_local.sql` dengan urutan nomor `2`, `3`, `4.sql`, `5`, lalu opsional `6_omnishelf_users_1500.sql`, `7_omnishelf_reviews_5000.sql` (atau `8_omnishelf_reviews_100k.sql`), `9.sql`, dan `10.sql` jika asset lokal sudah dikonversi ke `.webp`.
   - Alternatif ringan untuk uji coba cepat: gunakan `ws/db_lama/schema.sql` dan `ws/db_lama/seeder.sql` (6 akun dummy dengan password default `password`).

### 2. Konfigurasi & Jalankan Web Service (`ws/`)

1. Sesuaikan kredensial database pada [ws/koneksi.php](ws/koneksi.php) (`$servername`, `$username`, `$password`, `$dbname`, dan opsional `$baseUrl`).
2. Jalankan dengan Apache/Nginx lokal atau built-in server PHP dari folder `ws/`:
   ```bash
   php -S 127.0.0.1:8080 -t ws
   ```
3. Uji salah satu endpoint di browser atau `curl`:
   ```bash
   curl "http://127.0.0.1:8080/get_media.php?limit=5"
   ```

Untuk deployment produksi di Ubuntu Server menggunakan Nginx, PHP 8.5-FPM, dan MySQL, ikuti panduan di [ws/DEPLOYMENT_UBUNTU.md](ws/DEPLOYMENT_UBUNTU.md) beserta templat konfigurasi [ws/omnishelf](ws/omnishelf).

### 3. Konfigurasi & Jalankan Aplikasi Web (`web/`)

1. Sesuaikan kredensial database dan opsional `$assetBaseUrl` pada [web/koneksi.php](web/koneksi.php).
2. Jalankan server lokal dari folder `web/`:
   ```bash
   php -S 127.0.0.1:8088 -t web
   ```
3. Buka `http://127.0.0.1:8088` di browser. Setelah masuk, Konsol Admin dapat diakses di `http://127.0.0.1:8088/admin/`.

### 4. Jalankan Aplikasi Android (`OmniShelf/`)

1. Buka folder `OmniShelf/` di Android Studio (dengan JDK 11+ / JBR bawaan Android Studio dan Android SDK 37).
2. Jika ingin mengarahkan aplikasi ke server API lokal alih-alih server produksi (`http://70.153.25.84/omnishelf/`), sesuaikan base URL request pada file Activity/Fragment terkait (gunakan `http://10.0.2.2:<port>/` untuk Android Emulator).
3. Jalankan Gradle sync lalu build/run ke emulator atau perangkat Android (minimal Android 8.0 / API 26).

---

## Dokumentasi Terkait

- [ws/API_DOCUMENTATION.md](ws/API_DOCUMENTATION.md): spesifikasi parameter, mekanisme internal, dan contoh respons JSON seluruh endpoint API.
- [ws/DEPLOYMENT_UBUNTU.md](ws/DEPLOYMENT_UBUNTU.md): langkah deployment server Ubuntu dengan Nginx, PHP 8.5-FPM, MySQL 8.0+, SSL Certbot, dan phpMyAdmin.
