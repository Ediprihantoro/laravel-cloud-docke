<?php

namespace Database\Seeders;

use App\Models\Note;
use App\Models\Tag;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Mengisi data contoh. Hanya berjalan jika tabel notes masih kosong,
     * sehingga aman dipanggil berulang kali setiap container dijalankan.
     */
    public function run(): void
    {
        if (Note::withTrashed()->exists()) {
            return;
        }

        $tagDefinitions = [
            'Panduan' => 'indigo',
            'Docker' => 'blue',
            'High Availability' => 'emerald',
            'Checklist' => 'amber',
            'Arsitektur' => 'purple',
        ];

        $tags = [];
        foreach ($tagDefinitions as $name => $color) {
            $tags[$name] = Tag::firstOrCreate(['name' => $name], ['color' => $color]);
        }

        $samples = [
            [
                'title' => 'Selamat datang di Catatan Cloud',
                'is_pinned' => true,
                'tags' => ['Panduan', 'Checklist'],
                'content' => <<<'MD'
Aplikasi catatan **stateless** berbasis Laravel 12 yang berjalan di atas dua replika container (`app1` dan `app2`) di belakang load balancer Nginx.

### Fitur Utama
- Dukungan format **Markdown** lengkap (heading, tabel, blok kode, dan tautan aman)
- Daftar tugas interaktif yang tersimpan langsung ke MySQL
- Session & cache bersama sehingga toast dan metrik tetap sinkron antar node

- [x] Jalankan container `app1`, `app2`, dan `nginx`
- [x] Pastikan session & cache memakai driver database
- [ ] Coba centang tugas ini langsung dari kartu catatan
MD,
            ],
            [
                'title' => 'Pantau Load Balancing & Failover Node',
                'is_pinned' => true,
                'tags' => ['Docker', 'High Availability'],
                'content' => <<<'MD'
Perhatikan lencana **"Dilayani oleh app1/app2"** di pojok kanan atas setiap halaman.

| Komponen | Peran | Endpoint |
| --- | --- | --- |
| `nginx` | Load balancer round-robin | `:8080` |
| `app1` / `app2` | Replika Laravel 12 + PHP 8.3 | `/health` |
| `db` | MySQL 8.0 persistent volume | `:3306` |

Buka halaman `/info` untuk melihat grafik trafik per menit secara langsung (auto-refresh setiap 5 detik).
MD,
            ],
            [
                'title' => 'Daftar Uji Ketahanan Multi-Container',
                'is_pinned' => false,
                'tags' => ['High Availability', 'Checklist'],
                'content' => <<<'MD'
Gunakan skenario berikut untuk memverifikasi sifat *high availability*:

- [x] Muat ulang `/notes` dan amati pergantian `app1` ↔ `app2`
- [ ] Buat catatan baru dan cek toast muncul lintas node
- [ ] Jalankan `docker compose stop app1` lalu cek `/info`
- [ ] Nyalakan kembali `docker compose start app1` dan pastikan pulih
MD,
            ],
            [
                'title' => 'Catatan Arsitektur & Keamanan',
                'is_pinned' => false,
                'tags' => ['Arsitektur', 'Docker'],
                'content' => <<<'MD'
Seluruh aset CSS/JS di-build saat pembuatan image Docker (`npm run build`) sehingga `app1` dan `app2` selalu menyajikan aset yang identik.

```bash
docker compose up -d --build
docker compose ps
```

> Semua input Markdown dirender aman dengan `html_input = strip` dan `allow_unsafe_links = false`.
MD,
            ],
        ];

        foreach ($samples as $sample) {
            $note = Note::create([
                'title' => $sample['title'],
                'content' => $sample['content'],
                'is_pinned' => $sample['is_pinned'],
            ]);

            $note->tags()->sync(
                collect($sample['tags'])->map(fn (string $name) => $tags[$name]->id)->all()
            );
        }
    }
}
