# Catatan Cloud — Laravel 12 di atas Docker Compose

Tugas mata kuliah **Virtualisasi Cloud**.

> **Nama:** `Krisna Edi Prihantoro` · **NIM:** `245314096` · **Kelas:** `VIRTEX`

Aplikasi web sederhana (CRUD catatan) berbasis **Laravel 12** yang dijalankan sebagai kumpulan container Docker. Seluruh kebutuhan (PHP, Composer, dependensi Laravel, MySQL, Nginx) sudah dibungkus di dalam image Docker, sehingga **penguji tidak perlu menginstal PHP, Composer, Node.js, ataupun MySQL** — cukup Docker.

---

## 1. Arsitektur

```
                        ┌──────────────────────────── Docker Compose ───────────────────────────┐
                        │                                                                        │
  Browser ──:8080──►  nginx (load balancer)  ──┬──►  app1 (Laravel + Apache) ──┐                 │
                        │                      │                                ├──►  db (MySQL)  │
                        │                      └──►  app2 (Laravel + Apache) ──┘        ▲        │
                        │                                                               │        │
  Browser ──:8081──►  adminer ──────────────────────────────────────────────────────────┘        │
                        └────────────────────────────────────────────────────────────────────────┘
```

| Service   | Fungsi                                                                 | Port di komputer Anda |
|-----------|------------------------------------------------------------------------|-----------------------|
| `nginx`   | Reverse proxy + load balancer (round-robin) ke `app1` dan `app2`       | **8080**              |
| `app1`    | Replika aplikasi Laravel #1 (PHP 8.3 + Apache)                         | – (internal)          |
| `app2`    | Replika aplikasi Laravel #2 (identik dengan `app1`)                    | – (internal)          |
| `migrate` | Menjalankan migrasi + data contoh satu kali, lalu berhenti             | –                     |
| `db`      | MySQL 8.0 dengan *named volume* `db_data` (data tidak hilang saat restart) | – (internal)      |
| `adminer` | Antarmuka web untuk melihat isi database                               | **8081**              |

Poin yang bisa didemokan: **load balancing**, **high availability** (satu container dimatikan, aplikasi tetap hidup), **session bersama** di database, **persistent volume**, dan **healthcheck + urutan start** (`depends_on` dengan kondisi).

---

## 2. Prasyarat

Hanya **Docker** dengan Compose v2:

- Windows / macOS: [Docker Desktop](https://www.docker.com/products/docker-desktop/)
- Linux: Docker Engine + plugin Compose (`curl -fsSL https://get.docker.com | sudo sh`)

Cek instalasi:

```bash
docker --version
docker compose version
```

Port **8080** dan **8081** di komputer harus bebas (bisa diganti, lihat [bagian 6](#6-konfigurasi-opsional)).

---

## 3. Cara menjalankan

```bash
# 1. Unduh proyek
git clone https://github.com/<username-github>/laravel-cloud-docker.git
cd laravel-cloud-docker

# 2. Build image dan jalankan semua container
docker compose up -d --build
```

Build pertama membutuhkan beberapa menit (mengunduh image dan menginstal dependensi Laravel di dalam image). Build berikutnya jauh lebih cepat karena di-cache.

Pantau sampai semua service berstatus `healthy` / `running` (service `migrate` akan berstatus `Exited (0)` — itu normal):

```bash
docker compose ps
```

Lalu buka di browser:

| Alamat                         | Isi                                         |
|--------------------------------|---------------------------------------------|
| http://localhost:8080          | Aplikasi Catatan Cloud (lewat load balancer) |
| http://localhost:8080/info     | JSON: nama container yang melayani + status database |
| http://localhost:8081          | Adminer (lihat isi database)                |

**Login Adminer:** System `MySQL` · Server `db` · Username `laravel` · Password `secret` · Database `laravel_notes`

Menghentikan:

```bash
docker compose down        # hentikan container, DATA TETAP ADA
docker compose down -v     # hentikan + HAPUS data database (mulai dari nol)
```

> **Windows:** jalankan perintah di PowerShell / Terminal. Pastikan Docker Desktop sudah menyala.

### Alternatif: jalankan dari image Docker Hub (tanpa build)

Image aplikasi juga tersedia di Docker Hub, sehingga tidak perlu build. Cukup satu file:

```bash
docker compose -f docker-compose.hub.yml up -d
```

Alamat aplikasi dan Adminer sama seperti di atas (`8080` dan `8081`). Menghentikan: `docker compose -f docker-compose.hub.yml down`.

**Untuk pemilik proyek — cara membuat dan meng-upload image ke Docker Hub:**

```bash
# 1. Login (buat akun gratis di hub.docker.com bila belum punya)
docker login

# 2. Build image dengan nama <username-dockerhub>/laravel-cloud-docker:1.0
docker build -t <username-dockerhub>/laravel-cloud-docker:1.0 .

# 3. Upload (repositori di Docker Hub otomatis dibuat dan berstatus public)
docker push <username-dockerhub>/laravel-cloud-docker:1.0
```

Lalu ganti `username-dockerhub` di bagian `x-app-image` pada `docker-compose.hub.yml` dengan username Anda, dan commit ke GitHub. Uji dengan menghapus image lokal (`docker rmi <username-dockerhub>/laravel-cloud-docker:1.0`) lalu menjalankan perintah `up` di atas: image harus terunduh dari Docker Hub.

---

## 4. Fitur aplikasi

Aplikasi catatan modern dengan tema gelap/terang, font *self-hosted* (`@fontsource-variable/inter`), validasi Form Request berbahasa Indonesia, serta berjalan secara *stateless* di atas beberapa container.

| Fitur | Keterangan |
|-------|------------|
| CRUD & Modal | Tambah/ubah catatan lewat modal atau halaman `/notes/create` dan `/notes/{id}/edit`, konfirmasi hapus tanpa `confirm()` bawaan |
| Pencarian, Filter & Urutan | Pencarian server-side (`q`) dengan debounce 300ms, filter tag (`tag`), urutan (`sort`), tampilan (`Semua` / `Arsip` / `Sampah`), paginasi 12 item per halaman |
| Tag Berwarna | Palet 8 warna preset, maks. 5 tag per catatan, saran tag otomatis, klik tag untuk memfilter |
| Pin, Arsip & Sampah | Sematkan catatan di atas (AJAX + fallback form), arsipkan, *soft delete* + pulihkan + hapus permanen + kosongkan sampah |
| Markdown & Checklist | Rendering aman (`league/commonmark` dengan `html_input = strip`, `allow_unsafe_links = false`), tab Tulis/Pratinjau, checkbox interaktif |
| Pintasan Keyboard | `N` (baru), `/` (cari), `Ctrl/Cmd+Enter` (simpan), `Esc` (tutup modal), `?` (bantuan) |
| Ekspor | `/export?format=json\|md` (mengikuti filter aktif) dan `/notes/{id}/export?format=json\|md` |
| Dashboard `/info` & `/health` | Grafik request 60 menit per node via cache bersama, status aktif (≤ 30 detik), auto-refresh 5 detik, dan `/health` stateless (200/503) |

### Migrasi dan Scheduler Multi-Container

- **Migrasi aman & sekali jalan:** Migrasi baru bersifat *additive* dan *reversible* (`down()` lengkap) tanpa menghapus data catatan lama. Service `migrate` di `docker-compose.yml` menjalankan `sh docker/migrate.sh` (`php artisan migrate --force --seed`) **satu kali** sebelum `app1` dan `app2` menyala agar tidak terjadi balapan migrasi. Untuk menguji secara manual: `docker compose run --rm migrate` (atau rollback: `docker compose exec app1 php artisan migrate:rollback --step=1`).
- **Scheduler tanpa duplikasi:** Command `notes:prune-trash` (menghapus permanen catatan di sampah > 30 hari) didaftarkan di `routes/console.php` dengan `->daily()->onOneServer()->withoutOverlapping()` memakai lock cache database bersama. Untuk menjalankan scheduler secara berkala di satu container/host: `docker compose exec -d app1 php artisan schedule:work` (atau cron `php artisan schedule:run`).

Di pojok kanan atas setiap halaman ada lencana **“Dilayani oleh app1/app2”** yang menunjukkan container mana yang memproses request tersebut.

---

## 5. Skenario demo

**a. Load balancing** — muat ulang halaman http://localhost:8080 beberapa kali. Lencana di kanan atas bergantian antara `app1` dan `app2`. Lewat terminal:

```bash
curl -s http://localhost:8080/info          # lihat field "container"
curl -sI http://localhost:8080/ | grep -i x-upstream
```

> Di Windows PowerShell gunakan `curl.exe`, bukan `curl`.

**b. High availability (failover)** — matikan satu replika, lalu muat ulang browser:

```bash
docker compose stop app1      # aplikasi tetap jalan, semua dilayani app2
docker compose start app1     # app1 kembali ikut melayani
```

Jika setelah `start` lencana `app1` tidak kembali muncul, jalankan `docker compose restart nginx`.

**c. Session & data bersama** — tambah catatan, ubah, hapus. Pesan sukses tetap muncul walaupun redirect jatuh ke container yang berbeda, karena session disimpan di database, bukan di memori container.

**d. Persistensi data** — jalankan `docker compose down`, lalu `docker compose up -d`. Catatan yang sudah dibuat tetap ada karena database disimpan di volume `db_data`.

**e. Lihat database** — buka Adminer (http://localhost:8081), pilih tabel `notes`.

---

## 6. Konfigurasi (opsional)

Semua variabel punya nilai default di `docker-compose.yml`, jadi **tidak perlu membuat `.env`**. Jika ingin mengubah, salin `.env.example`:

```bash
cp .env.example .env
```

| Variabel           | Default         | Keterangan                                       |
|--------------------|-----------------|--------------------------------------------------|
| `HTTP_PORT`        | `8080`          | Port aplikasi di komputer Anda                   |
| `ADMINER_PORT`     | `8081`          | Port Adminer                                     |
| `DB_DATABASE`      | `laravel_notes` | Nama database                                    |
| `DB_USERNAME`      | `laravel`       | User database                                    |
| `DB_PASSWORD`      | `secret`        | Password user database                           |
| `DB_ROOT_PASSWORD` | `rootsecret`    | Password root MySQL (container `db`)             |
| `APP_DEBUG`        | `false`         | Ubah ke `true` untuk melihat detail error Laravel |
| `APP_KEY`          | kunci demo      | Kunci enkripsi Laravel (harus sama di app1 & app2) |

Setelah mengubah nilai: `docker compose up -d` (tambahkan `--build` bila kode berubah).

---

## 7. Struktur proyek

```
.
├── app/
│   ├── Http/Controllers/
│   │   ├── NoteController.php      # CRUD catatan + validasi
│   │   └── InfoController.php      # endpoint /info
│   └── Models/Note.php
├── database/
│   ├── migrations/…_create_notes_table.php
│   └── seeders/DatabaseSeeder.php  # data contoh (hanya jika tabel kosong)
├── resources/views/
│   ├── layouts/app.blade.php       # layout + lencana nama container
│   └── notes/                      # index, create, edit, _form
├── routes/web.php
├── docker/
│   ├── migrate.sh                  # migrasi (menunggu database siap)
│   └── nginx/
│       └── lb.conf                 # konfigurasi load balancer (Nginx)
├── Dockerfile                      # image Laravel: PHP 8.3 + Apache + Composer
├── docker-compose.yml              # build image dari source lalu jalankan semua service
├── docker-compose.hub.yml          # versi tanpa build: pull image dari Docker Hub
└── .env.example
```

---

## 8. Perintah berguna

```bash
docker compose ps                         # status service
docker compose logs -f app1               # log aplikasi (Ctrl+C untuk keluar)
docker compose logs migrate               # log migrasi
docker compose exec app1 php artisan about            # info Laravel
docker compose exec app1 php artisan migrate:status   # status migrasi
docker compose exec db mysql -ularavel -psecret laravel_notes   # shell MySQL
docker compose up -d --build              # bangun ulang setelah kode diubah
```

---

## 9. Troubleshooting

| Masalah | Penyebab / solusi |
|---------|-------------------|
| `port is already allocated` / `address already in use` | Port 8080/8081 dipakai program lain. Buat `.env` dan ubah `HTTP_PORT` / `ADMINER_PORT`. |
| Build gagal saat `composer install` | Koneksi internet terputus atau diblokir. Pastikan bisa mengakses `packagist.org` dan `github.com`, lalu ulangi `docker compose up -d --build`. |
| Halaman “419 Page Expired” | `APP_KEY` berbeda antara `app1` dan `app2`. Jangan mengisi `APP_KEY` berbeda per container; hapus nilai kustom di `.env` lalu `docker compose up -d`. |
| `migrate` gagal / `Exited (1)` | Database belum siap atau kredensial salah. Lihat `docker compose logs migrate`. Jika sebelumnya mengganti password DB, jalankan `docker compose down -v` agar volume lama dibuang. |
| Muncul “502 Bad Gateway” sesaat setelah start | App masih memulai. Tunggu sampai `docker compose ps` menunjukkan `healthy`. |
| `app1` tidak kembali menerima trafik setelah `start` | `docker compose restart nginx`. |
| Windows: error `sh: 1: …: not found` / `\r` | Skrip berakhiran baris CRLF. Jalankan `git config core.autocrlf false`, clone ulang proyek. |

---

## 10. Catatan keamanan

Proyek ini untuk **keperluan belajar/demo**. Password database dan `APP_KEY` bawaan sengaja dibuat sederhana dan tertulis di repositori publik. **Jangan dipakai untuk produksi** — buat kunci baru dengan `docker compose run --rm app1 php artisan key:generate --show` dan ganti semua password melalui `.env`.

---

## 11. Teknologi

Laravel 12 · PHP 8.3 (Apache) · MySQL 8.0 · Nginx · Adminer · Docker Compose
