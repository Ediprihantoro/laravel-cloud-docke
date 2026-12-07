<?php

namespace App\Console\Commands;

use App\Models\Note;
use Illuminate\Console\Command;

class PruneTrashedNotesCommand extends Command
{
    protected $signature = 'notes:prune-trash {--days=30 : Jumlah hari maksimum catatan berada di sampah}';

    protected $description = 'Hapus permanen catatan yang sudah berada di sampah lebih dari jumlah hari tertentu.';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $deleted = Note::onlyTrashed()
            ->where('deleted_at', '<=', $cutoff)
            ->forceDelete();

        $this->info("Berhasil menghapus permanen {$deleted} catatan yang berada di sampah lebih dari {$days} hari.");

        return self::SUCCESS;
    }
}
