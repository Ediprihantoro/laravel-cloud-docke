<?php

namespace App\Models;

use Database\Factories\NoteFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Note extends Model
{
    /** @use HasFactory<NoteFactory> */
    use HasFactory;

    use SoftDeletes;

    public const VALID_VIEWS = ['semua', 'arsip', 'sampah'];

    public const VALID_SORTS = ['updated_desc', 'updated_asc', 'title_asc'];

    /**
     * Kolom yang boleh diisi lewat mass assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'content',
        'is_pinned',
        'archived_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->orderBy('name');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /**
     * Filter catatan berdasarkan tampilan: semua, arsip, atau sampah.
     */
    public function scopeForView(Builder $query, string $view): Builder
    {
        return match ($view) {
            'arsip' => $query->whereNotNull('archived_at'),
            'sampah' => $query->onlyTrashed(),
            default => $query->whereNull('archived_at'),
        };
    }

    /**
     * Pencarian teks di judul dan isi catatan.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $clean = trim((string) $term);
        if ($clean === '') {
            return $query;
        }

        $escaped = str_replace(['%', '_'], ['\%', '\_'], $clean);
        $pattern = "%{$escaped}%";

        return $query->where(function (Builder $subQuery) use ($pattern): void {
            $subQuery->where('title', 'like', $pattern)
                ->orWhere('content', 'like', $pattern);
        });
    }

    /**
     * Filter catatan berdasarkan nama tag.
     */
    public function scopeWithTagName(Builder $query, ?string $tagName): Builder
    {
        $clean = trim((string) $tagName);
        if ($clean === '') {
            return $query;
        }

        return $query->whereHas('tags', function (Builder $tagQuery) use ($clean): void {
            $tagQuery->where('name', $clean);
        });
    }

    /**
     * Urutkan catatan dengan opsi memprioritaskan catatan yang disematkan.
     */
    public function scopeSorted(Builder $query, string $sort, bool $prioritizePinned = true): Builder
    {
        if ($prioritizePinned) {
            $query->orderByDesc('is_pinned');
        }

        return match ($sort) {
            'updated_asc' => $query->orderBy('updated_at', 'asc')->orderBy('id', 'asc'),
            'title_asc' => $query->orderBy('title', 'asc')->orderByDesc('updated_at'),
            default => $query->orderBy('updated_at', 'desc')->orderByDesc('id'),
        };
    }

    /**
     * Terapkan seluruh filter query string dari daftar catatan.
     *
     * @param  array{view?: string|null, q?: string|null, tag?: string|null, sort?: string|null}  $filters
     */
    public function scopeApplyFilters(Builder $query, array $filters): Builder
    {
        $view = in_array($filters['view'] ?? 'semua', self::VALID_VIEWS, true)
            ? (string) ($filters['view'] ?? 'semua')
            : 'semua';

        $sort = in_array($filters['sort'] ?? 'updated_desc', self::VALID_SORTS, true)
            ? (string) ($filters['sort'] ?? 'updated_desc')
            : 'updated_desc';

        return $query
            ->forView($view)
            ->search($filters['q'] ?? null)
            ->withTagName($filters['tag'] ?? null)
            ->sorted($sort, $view === 'semua');
    }

    /**
     * Sinkronisasi tag catatan (maksimal 5 tag, buat baru bila belum ada).
     *
     * @param  array<int, array{name?: string, color?: string|null}|string>  $rawTags
     */
    public function syncTagsFromInput(array $rawTags): void
    {
        $tagIds = [];
        $seenLower = [];

        foreach ($rawTags as $entry) {
            $name = is_array($entry) ? ($entry['name'] ?? '') : (string) $entry;
            $color = is_array($entry) ? ($entry['color'] ?? null) : null;

            $cleanName = Str::limit(trim(preg_replace('/\s+/', ' ', $name) ?? ''), 40, '');
            if ($cleanName === '') {
                continue;
            }

            $lower = mb_strtolower($cleanName);
            if (isset($seenLower[$lower])) {
                continue;
            }
            $seenLower[$lower] = true;

            $tag = Tag::query()
                ->whereRaw('LOWER(name) = ?', [$lower])
                ->first();

            if (! $tag) {
                $tag = Tag::create([
                    'name' => $cleanName,
                    'color' => Tag::normalizeColor($color, $cleanName),
                ]);
            }

            $tagIds[] = $tag->id;

            if (count($tagIds) >= Tag::MAX_PER_NOTE) {
                break;
            }
        }

        $this->tags()->sync($tagIds);
    }
}
