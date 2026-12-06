<?php

namespace Database\Seeders;

use App\Models\Note;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Mengisi data contoh. Hanya berjalan jika tabel notes masih kosong,
     * sehingga aman dipanggil berulang kali setiap container dijalankan.
     */
    public function run(): void
    {
        if (Note::query()->exists()) {
            return;
        }

        $samples = [
            [
                'title' => 'Selamat datang di Catatan Cloud',
                'content' => 'Ini aplikasi contoh Laravel 12 yang berjalan di dalam Docker. '
                    .'Coba tambah, ubah, dan hapus catatan.',
            ],
            [
                'title' => 'Perhatikan nama container di pojok kanan atas',
                'content' => 'Setiap kali halaman dimuat ulang, permintaan dibagi oleh load balancer '
                    .'ke app1 atau app2 secara bergantian.',
            ],
            [
                'title' => 'Uji ketahanan (high availability)',
                'content' => 'Hentikan salah satu container aplikasi, lalu muat ulang halaman. '
                    .'Aplikasi tetap berjalan karena dilayani container yang lain.',
            ],
        ];

        foreach ($samples as $sample) {
            Note::create($sample);
        }
    }
}
