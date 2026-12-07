<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    use HasFactory;

    public const MAX_PER_NOTE = 5;

    /**
     * Palet 8 warna preset untuk tag.
     *
     * @var array<string, array{label: string, hex: string}>
     */
    public const PALETTE = [
        'indigo' => ['label' => 'Indigo', 'hex' => '#6366f1'],
        'blue' => ['label' => 'Biru', 'hex' => '#3b82f6'],
        'emerald' => ['label' => 'Zamrud', 'hex' => '#10b981'],
        'amber' => ['label' => 'Kuning', 'hex' => '#f59e0b'],
        'rose' => ['label' => 'Mawar', 'hex' => '#f43f5e'],
        'purple' => ['label' => 'Ungu', 'hex' => '#8b5cf6'],
        'cyan' => ['label' => 'Sian', 'hex' => '#06b6d4'],
        'slate' => ['label' => 'Abu-abu', 'hex' => '#64748b'],
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'color',
    ];

    /**
     * @return BelongsToMany<Note, $this>
     */
    public function notes(): BelongsToMany
    {
        return $this->belongsToMany(Note::class);
    }

    /**
     * Pilih warna default yang konsisten berdasarkan nama tag.
     */
    public static function colorForName(string $name): string
    {
        $keys = array_keys(self::PALETTE);
        $index = abs(crc32(mb_strtolower(trim($name)))) % count($keys);

        return $keys[$index];
    }

    /**
     * Pastikan warna termasuk dalam 8 palet yang valid.
     */
    public static function normalizeColor(?string $color, string $fallbackName = ''): string
    {
        if (is_string($color) && array_key_exists($color, self::PALETTE)) {
            return $color;
        }

        return $fallbackName !== '' ? self::colorForName($fallbackName) : 'indigo';
    }
}
