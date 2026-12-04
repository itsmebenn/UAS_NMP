OmniShelf  
*The all in one hobby app*  
---

**Dirancang oleh Kelompok logcat**

* Abigail Evelyn Wong (160424040)  
* Andrea Samantha Jaolis (160424049)  
* Hans Bennett Visi Limantara (160424057)

**Link Github:** https\://github.com/itsmebenn/UAS\_NMP

**Akun Demo**

* **Username:** omnishelf  
* **Email:** user@omnishelf.app  
* **Password:** password

**Tentang OmniShelf**  
OmniShelf adalah aplikasi all-in-one hobby tracker serta komunitas sosial yang menyatukan pengelolaan berbagai media, yaitu Film, Buku, Musik, dan Game, dalam satu platform. Aplikasi ini dirancang untuk memberikan efisiensi kepada pengguna yang saat ini perlu berpindah-pindah antar platform terpisah (seperti Letterboxd untuk film, Goodreads untuk buku, Last.fm untuk musik, dan Backloggd untuk game) sekaligus membuka pengalaman baru berupa cross-media discovery.

**Teknologi yang Digunakan**

* Kotlin, Android Gradle Plugin 9.4.1, Java 11, ViewBinding, Material 3 (1.14.0), minSdk 26, targetSdk 37, Volley 1.2.1, Gson 2.13.2, Picasso 2.71828

**Persyaratan Sistem**

* Minimum API Level: 26 (Oreo)  
* Koneksi internet wajib aktif

**Fitur Aplikasi**  
Aplikasi berjalan dengan 5 tab utama di MainActivity (Explore, Search, Shelf, Social, Profile) ditambah alur onboarding dan pengaturan akun:

* **Authentication & Account:**  
  Onboarding 3 halaman, registrasi, login, sesi via SharedPreferences, edit profil, edit detail akun, ganti password, hapus akun, serta switch tema Gelap/Terang (default Dark Mode melalui OmniShelfApp).  
* **Explore & Search:**  
  Explore daftar media terbaru (new release), top rated media, trending, media mendatang (future), dan daftar kurasi editorial (curated\_lists). Fitur pencarian judul atau kreator, serta filter multi-kategori (film/buku/game/music), multi-genre, rentang tahun rilis, serta sorting.  
* **Media Detail:**  
  Poster, banner, sinopsis, genre, metadata khusus per tipe (movie, book, music, game), status shelf (wishlist, in progress, finished), checklist collection, ulasan & rating bintang 1 sampai 5, dan catatan pribadi (personal\_notes).  
* **Shelf & Collection**:  
  Ringkasan konsumsi media selama periode bulan ini atau tahun ini (jumlah media finished dan top genre yang diminati di periode tersebut). Melihat daftar media per status shelf (wishlist, in progress, finished), membuat custom collection baru, pengelolaan collection (ubah, hapus), serta pengaturan status visibility private/public dari collection.  
* **Social**:  
  Timeline feeds berupa aktivitas teman yang diikuti (wishlist, in progress, finished, review) dengan shortcut simpan ke shelf atau collection, pencarian pengguna lain, profil publik pengguna lain, status follow, serta daftar followers dan following.
* **Media Detail**:  
Poster, banner, sinopsis, genre, metadata khusus per tipe (movie, book, music, game), status shelf (wishlist, in progress, finished), checklist collection, ulasan & rating bintang 1 sampai 5, dan catatan pribadi (personal_notes).

**Penggunaan AI**  
**Tools AI yang digunakan:** ChatGPT, Gemini, Claude

* Menggunakan ChatGPT dan Gemini untuk melakukan web crawling mengumpulkan data-data media  
* Menggunakan Gemini untuk debugging bug NestedScrollView yang tidak mau terscroll otomatis saat menekan TextInputLayout pada activity Register yang menyebabkan input tertutup keyboard.  
* Menggunakan Gemini untuk merapikan dan memperbaiki bug layouting XML  
* Menggunakan Gemini untuk menjelaskan cara untuk mengirimkan balik data ke fragment yang dibuka sebelumnya  
* Menggunakan Claude untuk menjelaskan cara mengatur view pager pada fragment  
* Menggunakan Claude untuk menjelaskan cara menerapkan fragments dalam viewpager dalam tab layout  
* Menggunakan Gemini untuk mempelajari cara switching tampilan app dari dark theme menjadi light theme, maupun sebaliknya  
* Menggunakan Gemini untuk mempelajari cara membuat custom styling di theme.xml dengan mereferensi Material3 sebagai parent (contoh: membuat custom text style Display Large yang mengambil parent "TextAppearance.Material3.DisplayLarge" tetapi memodifikasi font family-nya agar sesuai dengan Visual Identity aplikasi)  
* Menggunakan Gemini untuk menjelaskan mengenai jenis-jenis Fragment Manager seperti supportFragmentManager dan childFragmentManager  
* Menggunakan Gemini untuk debugging error Volley di ShelfFragment  
* Menggunakan Gemini untuk mempelajari cara membuat edit text langsung fokus ketika membuka activity agar keyboard langsung terbuka  
* Menggunakan Gemini untuk mempelajari cara menggunakan attribute ellipsis di text view (membatasi jumlah baris dan mengganti selebihnya dengan …)

**Proses Pengembangan OmniShelf**

* Brainstorming ide  
* Desain layout: Wireframe layout di-desain menggunakan Figma kemudian diimplementasikan di Android Studio. [https\://www\.figma.com/design/5KnSxrJoa4hfqxyMfGxe4a/NMP-Wireframe-akun-edu?node-id=0-1\&t=3rDyj0nEIdkD4lQ3-1](https://www.figma.com/design/5KnSxrJoa4hfqxyMfGxe4a/NMP-Wireframe-akun-edu?node-id=0-1&t=3rDyj0nEIdkD4lQ3-1)  
* Rancangan visual: color palette, tipografi, design icon launcher  
* Pembuatan database & API  
* Pengembangan aplikasi di Android Studio