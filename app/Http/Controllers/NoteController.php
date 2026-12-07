<?php

namespace App\Http\Controllers;

use App\Http\Requests\PreviewMarkdownRequest;
use App\Http\Requests\SaveNoteRequest;
use App\Http\Requests\ToggleChecklistRequest;
use App\Models\Note;
use App\Models\Tag;
use App\Services\MarkdownService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoteController extends Controller
{
    public function __construct(private readonly MarkdownService $markdown)
    {
    }

    public function index(Request $request): View
    {
        $view = in_array($request->query('view'), Note::VALID_VIEWS, true)
            ? (string) $request->query('view')
            : 'semua';

        $sort = in_array($request->query('sort'), Note::VALID_SORTS, true)
            ? (string) $request->query('sort')
            : 'updated_desc';

        $q = trim((string) $request->query('q', ''));
        $tag = trim((string) $request->query('tag', ''));

        $notes = Note::query()
            ->with('tags')
            ->applyFilters([
                'view' => $view,
                'q' => $q,
                'tag' => $tag,
                'sort' => $sort,
            ])
            ->paginate(12)
            ->withQueryString();

        $countsRow = Note::withTrashed()
            ->selectRaw('
                SUM(CASE WHEN deleted_at IS NULL AND archived_at IS NULL THEN 1 ELSE 0 END) as active_count,
                SUM(CASE WHEN deleted_at IS NULL AND archived_at IS NOT NULL THEN 1 ELSE 0 END) as archived_count,
                SUM(CASE WHEN deleted_at IS NOT NULL THEN 1 ELSE 0 END) as trashed_count
            ')
            ->first();

        $counts = [
            'semua' => (int) ($countsRow->active_count ?? 0),
            'arsip' => (int) ($countsRow->archived_count ?? 0),
            'sampah' => (int) ($countsRow->trashed_count ?? 0),
        ];

        $allTags = Tag::query()->orderBy('name')->get(['id', 'name', 'color']);
        $cardMeta = $this->buildCardMeta($notes->getCollection());

        return view('notes.index', [
            'notes' => $notes,
            'cardMeta' => $cardMeta,
            'counts' => $counts,
            'allTags' => $allTags,
            'filters' => [
                'view' => $view,
                'q' => $q,
                'tag' => $tag,
                'sort' => $sort,
            ],
        ]);
    }

    public function create(): View
    {
        return view('notes.create', [
            'note' => new Note(),
            'allTags' => Tag::query()->orderBy('name')->get(['id', 'name', 'color']),
        ]);
    }

    public function store(SaveNoteRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $note = Note::create([
            'title' => $data['title'],
            'content' => $data['content'] ?? null,
            'is_pinned' => (bool) ($data['is_pinned'] ?? false),
        ]);

        if (isset($data['tags'])) {
            $note->syncTagsFromInput($data['tags']);
        }

        return redirect()
            ->route('notes.index')
            ->with('status', 'Catatan berhasil ditambahkan.');
    }

    public function show(Request $request, Note $note): View|JsonResponse
    {
        $note->load('tags');

        if ($request->wantsJson()) {
            return response()->json([
                'id' => $note->id,
                'title' => $note->title,
                'content' => $note->content ?? '',
                'is_pinned' => $note->is_pinned,
                'is_archived' => $note->isArchived(),
                'tags' => $note->tags->map(fn (Tag $t) => ['name' => $t->name, 'color' => $t->color])->values(),
                'rendered_html' => $this->markdown->toHtml($note->content, true, $note->id),
                'checklists' => $this->markdown->extractChecklists($note->content),
                'updated_human' => $note->updated_at->diffForHumans(),
                'updated_full' => $note->updated_at->translatedFormat('l, d F Y \\p\\u\\k\\u\\l H.i'),
            ]);
        }

        return view('notes.show', [
            'note' => $note,
            'renderedHtml' => $this->markdown->toHtml($note->content, true, $note->id),
            'checklists' => $this->markdown->extractChecklists($note->content),
        ]);
    }

    public function edit(Note $note): View
    {
        $note->load('tags');

        return view('notes.edit', [
            'note' => $note,
            'allTags' => Tag::query()->orderBy('name')->get(['id', 'name', 'color']),
        ]);
    }

    public function update(SaveNoteRequest $request, Note $note): RedirectResponse
    {
        $data = $request->validated();

        $note->update([
            'title' => $data['title'],
            'content' => $data['content'] ?? null,
            'is_pinned' => (bool) ($data['is_pinned'] ?? false),
        ]);

        if (array_key_exists('tags', $data)) {
            $note->syncTagsFromInput($data['tags']);
        }

        $redirectTo = $note->isArchived()
            ? route('notes.index', ['view' => 'arsip'])
            : route('notes.index');

        return redirect($redirectTo)
            ->with('status', 'Catatan berhasil diperbarui.');
    }

    public function destroy(Request $request, Note $note): RedirectResponse
    {
        $wasArchived = $note->isArchived();
        $note->delete();

        $fallback = route('notes.index', $wasArchived ? ['view' => 'arsip'] : []);
        $previous = url()->previous();

        if ($previous && ! str_contains($previous, "/notes/{$note->id}")) {
            return redirect($previous)->with('status', 'Catatan dipindahkan ke sampah.');
        }

        return redirect($fallback)->with('status', 'Catatan dipindahkan ke sampah.');
    }

    public function togglePin(Request $request, Note $note): RedirectResponse|JsonResponse
    {
        $note->is_pinned = ! $note->is_pinned;
        $note->save();

        $message = $note->is_pinned
            ? 'Catatan disematkan di atas.'
            : 'Sematan catatan dilepaskan.';

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'id' => $note->id,
                'is_pinned' => $note->is_pinned,
                'message' => $message,
                'container' => gethostname() ?: 'app',
            ]);
        }

        return back(fallback: route('notes.index'))->with('status', $message);
    }

    public function archive(Note $note): RedirectResponse
    {
        $note->update([
            'archived_at' => now(),
            'is_pinned' => false,
        ]);

        $previous = url()->previous();
        if ($previous && ! str_contains($previous, "/notes/{$note->id}")) {
            return redirect($previous)->with('status', 'Catatan dipindahkan ke arsip.');
        }

        return redirect()->route('notes.index')->with('status', 'Catatan dipindahkan ke arsip.');
    }

    public function unarchive(Note $note): RedirectResponse
    {
        $note->update([
            'archived_at' => null,
        ]);

        return back(fallback: route('notes.index', ['view' => 'arsip']))
            ->with('status', 'Catatan dikeluarkan dari arsip.');
    }

    public function restore(int $id): RedirectResponse
    {
        $note = Note::onlyTrashed()->findOrFail($id);
        $note->restore();

        return redirect()
            ->route('notes.index', ['view' => 'sampah'])
            ->with('status', 'Catatan berhasil dipulihkan.');
    }

    public function forceDestroy(int $id): RedirectResponse
    {
        $note = Note::onlyTrashed()->findOrFail($id);
        $note->forceDelete();

        return redirect()
            ->route('notes.index', ['view' => 'sampah'])
            ->with('status', 'Catatan dihapus secara permanen.');
    }

    public function emptyTrash(): RedirectResponse
    {
        Note::onlyTrashed()->forceDelete();

        return redirect()
            ->route('notes.index', ['view' => 'sampah'])
            ->with('status', 'Tempat sampah berhasil dikosongkan.');
    }

    public function toggleChecklist(ToggleChecklistRequest $request, Note $note): JsonResponse
    {
        $data = $request->validated();
        $desired = array_key_exists('checked', $data) && $data['checked'] !== null
            ? (bool) $data['checked']
            : null;

        $result = $this->markdown->toggleChecklistItem(
            (string) ($note->content ?? ''),
            (int) $data['index'],
            $desired,
        );

        if ($result === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Item daftar tugas tidak ditemukan.',
            ], 404);
        }

        $note->update(['content' => $result['content']]);

        $total = $result['checklists']['total'];
        $completed = $result['checklists']['completed'];

        return response()->json([
            'ok' => true,
            'id' => $note->id,
            'index' => (int) $data['index'],
            'checked' => $result['checked'],
            'content' => $result['content'],
            'progress' => [
                'completed' => $completed,
                'total' => $total,
                'percent' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
                'label' => "{$completed}/{$total} selesai",
            ],
            'container' => gethostname() ?: 'app',
        ]);
    }

    public function preview(PreviewMarkdownRequest $request): JsonResponse
    {
        $content = (string) ($request->validated()['content'] ?? '');

        return response()->json([
            'html' => $this->markdown->toHtml($content),
        ]);
    }

    /**
     * @param  iterable<int, Note>  $notes
     * @return array<int, array{
     *     excerpt: string,
     *     checklists: array{items: list<array{index: int, checked: bool, text: string}>, total: int, completed: int},
     *     rendered_html: string
     * }>
     */
    private function buildCardMeta(iterable $notes): array
    {
        $meta = [];

        foreach ($notes as $note) {
            $meta[$note->id] = [
                'excerpt' => $this->markdown->toPlainExcerpt($note->content, 160),
                'checklists' => $this->markdown->extractChecklists($note->content),
                'rendered_html' => $this->markdown->toHtml($note->content, true, $note->id),
            ];
        }

        return $meta;
    }
}
