<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ExportController extends Controller
{
    public function index(Request $request): Response
    {
        $format = strtolower((string) $request->query('format', 'md'));
        abort_unless(in_array($format, ['json', 'md'], true), 422, 'Format ekspor harus json atau md.');

        $view = in_array($request->query('view'), Note::VALID_VIEWS, true)
            ? (string) $request->query('view')
            : 'semua';

        $sort = in_array($request->query('sort'), Note::VALID_SORTS, true)
            ? (string) $request->query('sort')
            : 'updated_desc';

        $filters = [
            'view' => $view,
            'q' => trim((string) $request->query('q', '')),
            'tag' => trim((string) $request->query('tag', '')),
            'sort' => $sort,
        ];

        $notes = Note::query()
            ->with('tags')
            ->applyFilters($filters)
            ->get();

        $timestamp = now()->format('Y-m-d-His');
        $filename = "catatan-cloud-{$timestamp}.{$format}";

        if ($format === 'json') {
            return $this->jsonDownload([
                'exported_at' => now()->toIso8601String(),
                'total' => $notes->count(),
                'filters' => $filters,
                'notes' => $notes->map(fn (Note $note) => $this->serializeNote($note))->values(),
            ], $filename);
        }

        return $this->markdownDownload($this->renderCollectionMarkdown($notes), $filename);
    }

    public function show(Request $request, Note $note): Response
    {
        $format = strtolower((string) $request->query('format', 'md'));
        abort_unless(in_array($format, ['json', 'md'], true), 422, 'Format ekspor harus json atau md.');

        $note->load('tags');

        $slug = Str::slug($note->title) ?: 'catatan';
        $timestamp = now()->format('Y-m-d-His');
        $filename = "catatan-{$slug}-{$timestamp}.{$format}";

        if ($format === 'json') {
            return $this->jsonDownload([
                'exported_at' => now()->toIso8601String(),
                'note' => $this->serializeNote($note),
            ], $filename);
        }

        return $this->markdownDownload($this->renderSingleMarkdown($note), $filename);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeNote(Note $note): array
    {
        return [
            'id' => $note->id,
            'title' => $note->title,
            'content' => $note->content ?? '',
            'is_pinned' => $note->is_pinned,
            'archived_at' => $note->archived_at?->toIso8601String(),
            'deleted_at' => $note->deleted_at?->toIso8601String(),
            'tags' => $note->tags->map(fn (Tag $tag) => [
                'name' => $tag->name,
                'color' => $tag->color,
            ])->values()->all(),
            'created_at' => $note->created_at?->toIso8601String(),
            'updated_at' => $note->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @param  Collection<int, Note>  $notes
     */
    private function renderCollectionMarkdown(Collection $notes): string
    {
        $lines = [
            '# Ekspor Catatan Cloud',
            '',
            '- **Diekspor pada:** '.now()->translatedFormat('l, d F Y H.i'),
            '- **Jumlah catatan:** '.$notes->count(),
            '',
            '---',
            '',
        ];

        if ($notes->isEmpty()) {
            $lines[] = '_Tidak ada catatan untuk diekspor._';

            return implode("\n", $lines)."\n";
        }

        foreach ($notes as $index => $note) {
            if ($index > 0) {
                $lines[] = '';
                $lines[] = '---';
                $lines[] = '';
            }
            $lines[] = trim($this->renderSingleMarkdown($note));
        }

        return implode("\n", $lines)."\n";
    }

    private function renderSingleMarkdown(Note $note): string
    {
        $tagNames = $note->tags->pluck('name')->implode(', ');

        $lines = [
            "# {$note->title}",
            '',
            '- **Tag:** '.($tagNames !== '' ? $tagNames : 'Tidak ada'),
            '- **Dibuat:** '.($note->created_at?->translatedFormat('d F Y H.i') ?? '-'),
            '- **Diperbarui:** '.($note->updated_at?->translatedFormat('d F Y H.i') ?? '-'),
        ];

        if ($note->is_pinned) {
            $lines[] = '- **Status:** Disematkan';
        }

        if ($note->isArchived()) {
            $lines[] = '- **Arsip:** Ya';
        }

        $lines[] = '';
        $lines[] = (string) ($note->content ?? '');

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function jsonDownload(array $payload, string $filename): Response
    {
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return response($json === false ? '{}' : $json."\n", 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function markdownDownload(string $markdown, string $filename): Response
    {
        return response($markdown, 200, [
            'Content-Type' => 'text/markdown; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
