# Panduan Deployment OmniShelf API ke Ubuntu Server (Nginx + PHP 8.5 + MySQL)

Dokumentasi langkah demi langkah untuk men-deploy seluruh Web Service PHP **OmniShelf** (`ws/`) ke server **Ubuntu** (22.04 LTS / 24.04 LTS) menggunakan **Nginx**, **PHP 8.5-FPM**, dan **MySQL 8.0+**.

---

## Daftar Isi

1. [Arsitektur Deployment](#1-arsitektur-deployment)
2. [Persiapan Server & Firewall](#2-persiapan-server--firewall)
3. [Instalasi Nginx](#3-instalasi-nginx)
4. [Instalasi PHP 8.5 & PHP-FPM](#4-instalasi-php-85--php-fpm)
5. [Instalasi & Setup Database MySQL](#5-instalasi--setup-database-mysql)
6. [Upload Source Code & Konfigurasi `koneksi.php`](#6-upload-source-code--konfigurasi-koneksi-php)
7. [Konfigurasi Virtual Host Nginx](#7-konfigurasi-virtual-host-nginx)
8. [Aktifkan HTTPS dengan Certbot (Opsional, Direkomendasikan)](#8-aktifkan-https-dengan-certbot-opsional-direkomendasikan)
9. [Pengujian & Verifikasi Deployment](#9-pengujian--verifikasi-deployment)
10. [Troubleshooting & Maintenance](#10-troubleshooting--maintenance)
11. [Instalasi & Konfigurasi phpMyAdmin (Opsional)](#11-instalasi--konfigurasi-phpmyadmin-opsional)

---

## 1. Arsitektur Deployment

```text
Android Client (Volley / Retrofit)
        │  HTTP / HTTPS (Port 80 / 443)
        ▼
     [ Nginx ]  ──► Blokir akses langsung ke koneksi.php, *.sql, *.md
        │  FastCGI (unix:/run/php/php8.5-fpm.sock)
        ▼
  [ PHP 8.5-FPM ]  ──► /var/www/omnishelf/*.php
        │  MySQLi (127.0.0.1:3306, utf8mb4)
        ▼
   [ MySQL 8.0+ ]  ──► Database: omnishelf_db
```

### Prasyarat

- Server Ubuntu 22.04 LTS atau 24.04 LTS dengan akses `sudo`.
- IP publik server (atau domain yang sudah diarahkan lewat A-record ke IP server jika ingin memasang HTTPS).

---

## 2. Persiapan Server & Firewall

Login ke server via SSH, lalu perbarui paket sistem dan aktifkan firewall (`ufw`):

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y curl unzip software-properties-common ca-certificates lsb-release apt-transport-https

# Konfigurasi Firewall UFW
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw enable
sudo ufw status
```

---

## 3. Instalasi Nginx

```bash
sudo apt install -y nginx
sudo systemctl enable --now nginx
sudo systemctl status nginx --no-pager
```

Pastikan status Nginx `active (running)`.

---

## 4. Instalasi PHP 8.5 & PHP-FPM

Ubuntu default belum selalu menyediakan PHP 8.5 di repositori bawaan, sehingga kita menggunakan PPA resmi **Ondřej Surý**:

```bash
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update

# Install PHP 8.5-FPM beserta ekstensi yang dibutuhkan API OmniShelf
sudo apt install -y php8.5-fpm php8.5-mysql php8.5-mbstring php8.5-curl php8.5-cli
```

Verifikasi versi PHP dan pastikan service `php8.5-fpm` berjalan serta socket-nya tersedia:

```bash
php -v
# Contoh output: PHP 8.5.x (cli) ...

sudo systemctl enable --now php8.5-fpm
sudo systemctl status php8.5-fpm --no-pager

# Pastikan file socket PHP-FPM ada
ls -la /run/php/php8.5-fpm.sock
```

### Pengaturan PHP-FPM untuk Produksi _(Direkomendasikan)_

Edit `/etc/php/8.5/fpm/php.ini`:

```bash
sudo nano /etc/php/8.5/fpm/php.ini
```

Pastikan nilai berikut sesuai:

```ini
expose_php = Off
display_errors = Off
log_errors = On
error_log = /var/log/php8.5-fpm-error.log
date.timezone = Asia/Jakarta
```

Lalu restart PHP-FPM:

```bash
sudo systemctl restart php8.5-fpm
```

---

## 5. Instalasi & Setup Database MySQL

### 5.1 Instalasi MySQL Server

```bash
sudo apt install -y mysql-server
sudo systemctl enable --now mysql
sudo systemctl status mysql --no-pager

# Amankan instalasi MySQL (opsional namun direkomendasikan)
sudo mysql_secure_installation
```

### 5.2 Buat User Khusus untuk Aplikasi

Hindari menggunakan user `root` di aplikasi PHP. Masuk ke shell MySQL:

```bash
sudo mysql
```

Jalankan perintah SQL berikut _(ganti `GantiPasswordKuat!123` dengan password yang kuat)_:

```sql
CREATE DATABASE IF NOT EXISTS omnishelf_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER 'omnishelf_user'@'localhost' IDENTIFIED BY 'GantiPasswordKuat!123';
CREATE USER 'omnishelf_user'@'127.0.0.1' IDENTIFIED BY 'GantiPasswordKuat!123';

GRANT ALL PRIVILEGES ON omnishelf_db.* TO 'omnishelf_user'@'localhost';
GRANT ALL PRIVILEGES ON omnishelf_db.* TO 'omnishelf_user'@'127.0.0.1';

FLUSH PRIVILEGES;
EXIT;
```

### 5.3 Import `schema.sql` dan `seeder.sql`

Upload terlebih dahulu file `schema.sql` dan `seeder.sql` ke folder sementara (misal `/home/[nama]`), lalu jalankan import dengan `utf8mb4`:

```bash
cd /home/[nama]
# 1. Buat seluruh tabel (11 tabel)
sudo mysql --default-character-set=utf8mb4 < schema.sql

# 2. (Opsional) Masukkan data sampel awal
sudo mysql --default-character-set=utf8mb4 < seeder.sql

# 3. Hapus file SQL dari /tmp setelah selesai
rm -f /tmp/schema.sql /tmp/seeder.sql
```

> **PERINGATAN**: Baris pertama `schema.sql` berisi `DROP DATABASE IF EXISTS omnishelf_db;`. **Jangan pernah** menjalankan ulang `schema.sql` pada server produksi yang sudah memiliki data user sungguhan!

Verifikasi bahwa seluruh tabel dan data berhasil masuk:

```bash
mysql -u omnishelf_user -p omnishelf_db -e "SHOW TABLES;"
mysql -u omnishelf_user -p omnishelf_db -e "SELECT COUNT(*) AS users FROM users; SELECT COUNT(*) AS media FROM media_items; SELECT COUNT(*) AS activities FROM activities;"
```

Tabel yang harus tersedia (11 tabel):
`activities`, `collection_items`, `collections`, `followers`, `genres`, `genres_media`, `media_items`, `personal_notes`, `reviews`, `shelf`, `users`.

---

## 6. Upload Source Code & Konfigurasi `koneksi.php`

### 6.1 Buat Direktori Aplikasi & Asset

```bash
sudo mkdir -p /var/www/omnishelf/assets/poster /var/www/omnishelf/assets/banner /var/www/omnishelf/assets/profile
```

### 6.2 Upload File PHP dari Komputer Lokal

Jalankan dari komputer lokal (PowerShell / Terminal) untuk mengunggah **hanya file `.php`** ke server _(jangan unggah folder `example/`, `.sql`, atau `.md` ke direktori web publik)_:

```bash
# Dari Windows PowerShell (folder UAS_NMP)
scp ws\*.php user_ubuntu@IP_SERVER:/tmp/ws_upload/
```

_(Pastikan folder `/tmp/ws_upload` sudah dibuat di server terlebih dahulu, atau gunakan `rsync` / `git clone`)._

Lalu di server Ubuntu, pindahkan file ke `/var/www/omnishelf`:

```bash
sudo mv /tmp/ws_upload/*.php /var/www/omnishelf/
rm -rf /tmp/ws_upload
```

### 6.3 Sesuaikan Kredensial di `koneksi.php`

Edit `/var/www/omnishelf/koneksi.php`:

```bash
sudo nano /var/www/omnishelf/koneksi.php
```

Ubah 4 properti kredensial sesuai user MySQL yang dibuat pada Langkah 5.2:

```php
private $servername = "127.0.0.1";
private $username = "omnishelf_user";
private $password = "GantiPasswordKuat!123";
private $dbname = "omnishelf_db";
```

### 6.4 Atur Kepemilikan & Permission File

```bash
sudo chown -R www-data:www-data /var/www/omnishelf
sudo find /var/www/omnishelf -type d -exec chmod 755 {} \;
sudo find /var/www/omnishelf -type f -exec chmod 644 {} \;

# Perketat izin koneksi.php agar tidak bisa dibaca user lain di sistem
sudo chmod 640 /var/www/omnishelf/koneksi.php
```

---

## 7. Konfigurasi Virtual Host Nginx

Buat file konfigurasi server block baru di `/etc/nginx/sites-available/omnishelf`:

```bash
sudo nano /etc/nginx/sites-available/omnishelf
```

Isi dengan konfigurasi berikut agar seluruh API dan asset lokal (`/omnishelf/assets/poster/...` & `/omnishelf/assets/banner/...`) diakses melalui prefix **`/omnishelf/`** (contoh: `http://IP_SERVER/omnishelf/get_genre.php?limit=5`) dengan file berada di `/var/www/omnishelf`:

```nginx
server {
    listen 80;
    listen [::]:80;

    server_name _; # atau ganti dengan api.domainkamu.com jika pakai domain

    # Root diarahkan ke /var/www agar URL /omnishelf/... otomatis memetakan ke /var/www/omnishelf/...
    root /var/www;
    index index.php;

    # Sembunyikan versi Nginx & matikan directory listing
    server_tokens off;
    autoindex off;

    access_log /var/log/nginx/omnishelf_access.log;
    error_log  /var/log/nginx/omnishelf_error.log;

    # Batas ukuran body request (cukup untuk payload JSON/form)
    client_max_body_size 5M;

    # Hanya izinkan akses API & asset di bawah prefix /omnishelf/
    location ^~ /omnishelf/ {
        # Blokir akses langsung ke file sensitif (koneksi.php, SQL, Markdown, hidden files, & example/)
        location ~* ^/omnishelf/(koneksi\.php|example/.*|.*\.sql|.*\.md|\..*)$ {
            deny all;
            return 404;
        }

        # Melayani file asset gambar lokal (/var/www/omnishelf/assets/poster & /assets/banner)
        location ^~ /omnishelf/assets/ {
            # Cegah eksekusi skrip PHP di dalam folder assets
            location ~ \.php$ {
                deny all;
                return 403;
            }

            try_files $uri =404;
            expires 30d;
            add_header Cache-Control "public, max-age=2592000";
            access_log off;
        }

        # Eksekusi file PHP di dalam /var/www/omnishelf/ melalui PHP 8.5-FPM
        location ~ \.php$ {
            include snippets/fastcgi-php.conf;
            fastcgi_pass unix:/run/php/php8.5-fpm.sock;
            fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;

            # Timeout agar request query berat tidak langsung putus
            fastcgi_read_timeout 60;
        }

        try_files $uri $uri/ =404;
    }

    # Tolak akses ke path lain di /var/www di luar /omnishelf/
    location / {
        return 404;
    }
}
```

### Aktifkan Konfigurasi & Reload Nginx

```bash
# Buat symlink ke sites-enabled
sudo ln -s /etc/nginx/sites-available/omnishelf /etc/nginx/sites-enabled/

# (Opsional) Nonaktifkan site default jika menggunakan server_name _
sudo rm -f /etc/nginx/sites-enabled/default

# Uji sintaks konfigurasi Nginx sebelum reload
sudo nginx -t

# Terapkan konfigurasi
sudo systemctl reload nginx
```

---

## 8. Aktifkan HTTPS dengan Certbot _(Opsional, Direkomendasikan)_

Jika kamu menggunakan **domain** (bukan IP mentah), pasang sertifikat SSL gratis dari Let's Encrypt agar komunikasi Android <-> Server terenkripsi dan Android tidak memerlukan `usesCleartextTraffic="true"`:

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d api.domainkamu.com
```

Ikuti petunjuk interaktif (masukkan email dan pilih redirect HTTP -> HTTPS). Uji perpanjangan otomatis:

```bash
sudo certbot renew --dry-run
```

> **Catatan Android (jika belum pakai HTTPS / masih pakai HTTP IP publik)**: tambahkan `android:usesCleartextTraffic="true"` pada tag `<application>` di `AndroidManifest.xml`, atau konfigurasi `network_security_config.xml` khusus untuk IP server tersebut.

---

## 9. Pengujian & Verifikasi Deployment

Jalankan serangkaian tes `curl` dari server maupun komputer lokal _(ganti `{HOST}` dengan `http://IP_SERVER` atau `https://api.domainkamu.com`)_:

```bash
# 1. Uji endpoint publik sederhana (get_genre)
curl -s "{HOST}/omnishelf/get_genre.php?limit=5"

# 2. Uji endpoint media dengan filter & sort
curl -s "{HOST}/omnishelf/get_media.php?type=movie,game&genre_id=1,2&sort_by=title&direction=ascending&limit=5"

# 3. Uji endpoint login (POST)
curl -s -X POST "{HOST}/omnishelf/login.php" \
  -d "username=rakha_dev" \
  -d "password=password"

# 4. Uji endpoint shelf dengan privasi viewer_id
curl -s "{HOST}/omnishelf/get_shelf.php?user_id=5&viewer_id=5"

# 5. Uji endpoint social feeds
curl -s "{HOST}/omnishelf/get_feeds.php?user_id=1&limit=5"

# 6. Uji keamanan: koneksi.php HARUS mengembalikan 404 Not Found
curl -I "{HOST}/omnishelf/koneksi.php"

# 7. Uji akses gambar lokal poster & banner (ganti nama file sesuai asset yang di-upload)
curl -I "{HOST}/omnishelf/assets/poster/blade_runner_2049.jpg"
curl -I "{HOST}/omnishelf/assets/banner/blade_runner_2049.jpg"
```

Hasil yang diharapkan:

- Tes 1–5 mengembalikan JSON valid dengan `"status":"SUCCESS"`.
- Tes 6 mengembalikan `HTTP/1.1 404 Not Found` (bukan `200 OK`).
- Tes 7 mengembalikan `HTTP/1.1 200 OK` beserta header `Cache-Control: public, max-age=2592000`.

---

## 10. Troubleshooting & Maintenance

### Masalah Umum & Solusinya

| Gejala                                          | Kemungkinan Penyebab                                                                                    | Cara Cek & Solusi                                                                                                   |
| ----------------------------------------------- | ------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------- |
| **502 Bad Gateway**                             | Service `php8.5-fpm` mati atau path socket di Nginx salah                                               | Cek `sudo systemctl status php8.5-fpm` dan pastikan `fastcgi_pass` sama persis dengan `ls /run/php/php8.5-fpm.sock` |
| **JSON `"Connection failed"`**                  | Kredensial di `koneksi.php` salah atau MySQL belum jalan                                                | Cek `sudo systemctl status mysql`, uji manual `mysql -h 127.0.0.1 -u omnishelf_user -p omnishelf_db`                |
| **403 Forbidden / 404 Not Found**               | Salah `root` di Nginx, izin file salah, atau huruf besar/kecil nama file salah (Linux _case-sensitive_) | Cek `ls -la /var/www/omnishelf/`, pastikan semua file milik `www-data` dan nama `koneksi.php` huruf kecil semua     |
| **500 Internal Server Error / Response Kosong** | Error fatal PHP (misal ekstensi `php8.5-mysql` belum terpasang)                                         | Cek log di `/var/log/nginx/omnishelf_error.log` dan `/var/log/php8.5-fpm-error.log`, cek `php -m \| grep mysqli`    |

### Perintah Monitoring Log

```bash
# Pantau error Nginx secara real-time
sudo tail -f /var/log/nginx/omnishelf_error.log

# Pantau error PHP-FPM
sudo tail -f /var/log/php8.5-fpm-error.log
```

### Backup Database Rutin

Untuk mencadangkan database `omnishelf_db` sewaktu-waktu:

```bash
mysqldump --single-transaction --default-character-set=utf8mb4 \
  -u omnishelf_user -p omnishelf_db > ~/backup_omnishelf_$(date +%F).sql
```

---

## 11. Instalasi & Konfigurasi phpMyAdmin _(Opsional)_

Karena server ini menggunakan **Nginx + PHP 8.5-FPM**, disarankan memasang **phpMyAdmin versi terbaru langsung dari rilis resmi `phpmyadmin.net`** alih-alih `apt install phpmyadmin` (yang secara default menarik Apache2 ke port 80 dan versi PHP lama).

### 11.1 Install Ekstensi PHP 8.5 yang Dibutuhkan

```bash
sudo apt update
sudo apt install -y php8.5-mbstring php8.5-zip php8.5-gd php8.5-xml php8.5-curl php8.5-mysql
sudo systemctl restart php8.5-fpm
```

### 11.2 Download & Ekstrak phpMyAdmin

```bash
cd /tmp
curl -LO https://www.phpmyadmin.net/downloads/phpMyAdmin-latest-all-languages.tar.gz

sudo mkdir -p /usr/share/phpmyadmin /var/lib/phpmyadmin/tmp
sudo tar -xzf phpMyAdmin-latest-all-languages.tar.gz --strip-components=1 -C /usr/share/phpmyadmin
rm -f phpMyAdmin-latest-all-languages.tar.gz
```

### 11.3 Konfigurasi `config.inc.php` & Permission

Buat file konfigurasi beserta `blowfish_secret` acak (32 karakter) dan direktori sementara:

```bash
sudo cp /usr/share/phpmyadmin/config.sample.inc.php /usr/share/phpmyadmin/config.inc.php

BLOWFISH=$(openssl rand -base64 24 | tr -dc 'A-Za-z0-9' | head -c 32)
sudo sed -i "s|\$cfg\['blowfish_secret'\] = '';|\$cfg['blowfish_secret'] = '${BLOWFISH}';|" /usr/share/phpmyadmin/config.inc.php

sudo tee -a /usr/share/phpmyadmin/config.inc.php > /dev/null <<'EOF'

$cfg['TempDir'] = '/var/lib/phpmyadmin/tmp';
$cfg['Servers'][1]['host'] = '127.0.0.1';
$cfg['Servers'][1]['AllowNoPassword'] = false;
EOF

sudo chown -R www-data:www-data /usr/share/phpmyadmin /var/lib/phpmyadmin
sudo chmod 750 /var/lib/phpmyadmin/tmp
sudo chmod 640 /usr/share/phpmyadmin/config.inc.php
```

### 11.4 Buat Symlink & Tambahkan ke Virtual Host Nginx

Gunakan **path kustom** (misal `pma-omnishelf`, bukan `phpmyadmin`) agar tidak mudah ditemukan bot scanner:

```bash
sudo ln -s /usr/share/phpmyadmin /var/www/pma-omnishelf
```

Edit `/etc/nginx/sites-available/omnishelf`:

```bash
sudo nano /etc/nginx/sites-available/omnishelf
```

Tambahkan blok `location` berikut **tepat di atas** `location / { return 404; }`:

```nginx
    # Redirect /pma-omnishelf (tanpa slash) ke /pma-omnishelf/
    location = /pma-omnishelf {
        return 301 /pma-omnishelf/;
    }

    # phpMyAdmin (path kustom agar lebih aman dari bot scanner)
    location ^~ /pma-omnishelf/ {
        index index.php;
        client_max_body_size 32M;

        # (Opsional, direkomendasikan) Aktifkan proteksi HTTP Basic Auth
        # auth_basic "Restricted Area - phpMyAdmin";
        # auth_basic_user_file /etc/nginx/.pma_htpasswd;

        # Blokir akses langsung ke folder internal phpMyAdmin
        location ~* ^/pma-omnishelf/(libraries|setup|templates|tmp|locale|sql)/ {
            deny all;
            return 404;
        }

        location ~ \.php$ {
            include snippets/fastcgi-php.conf;
            fastcgi_pass unix:/run/php/php8.5-fpm.sock;
            fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
            fastcgi_read_timeout 60;
        }

        try_files $uri $uri/ =404;
    }
```

Uji sintaks Nginx lalu reload:

```bash
sudo nginx -t
sudo systemctl reload nginx
```

### 11.5 Tambahan Keamanan: HTTP Basic Auth _(Direkomendasikan)_

Agar halaman login phpMyAdmin tidak terbuka langsung ke publik, pasang autentikasi tambahan di level Nginx:

```bash
sudo apt install -y apache2-utils
sudo htpasswd -c /etc/nginx/.pma_htpasswd admin_pma
sudo chmod 640 /etc/nginx/.pma_htpasswd
sudo chown root:www-data /etc/nginx/.pma_htpasswd
```

Lalu hapus tanda komentar (`#`) pada 2 baris `auth_basic` di blok `location ^~ /pma-omnishelf/`, kemudian jalankan:

```bash
sudo nginx -t && sudo systemctl reload nginx
```

### 11.6 Login & Akses phpMyAdmin

1. Buka browser ke `http://IP_SERVER/pma-omnishelf/` _(atau `https://api.domainkamu.com/pma-omnishelf/` jika sudah memakai HTTPS)_.
2. Login menggunakan akun database yang dibuat pada Langkah 5.2:
   - **Username**: `omnishelf_user`
   - **Password**: password `omnishelf_user` yang kamu atur di Langkah 5.2
   _(Catatan: user `root` MySQL 8 di Ubuntu default menggunakan plugin `auth_socket`, sehingga tidak bisa login via password di phpMyAdmin. Jika butuh akses penuh ke semua database, buat user admin terpisah lewat `sudo mysql`.)_
3. _(Opsional)_ Jika perlu import file `.sql` berukuran besar (> 2 MB), naikkan `upload_max_filesize = 32M` dan `post_max_size = 32M` di `/etc/php/8.5/fpm/php.ini`, lalu jalankan `sudo systemctl restart php8.5-fpm`.
