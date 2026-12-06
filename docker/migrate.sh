#!/bin/sh
# Menjalankan migrasi + seeder. Diulang sampai database siap (maksimal 30 kali).
# Dijalankan oleh service "migrate" di docker-compose, satu kali sebelum app1/app2 hidup.

i=0
until php artisan migrate --force --seed; do
    i=$((i + 1))
    if [ "$i" -ge 30 ]; then
        echo "Migrasi gagal setelah $i percobaan. Periksa koneksi database." >&2
        exit 1
    fi
    echo "Database belum siap atau migrasi gagal, mencoba lagi dalam 3 detik... ($i/30)"
    sleep 3
done

echo "Migrasi selesai."
