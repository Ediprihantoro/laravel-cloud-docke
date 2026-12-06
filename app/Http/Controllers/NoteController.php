<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoteController extends Controller
{
    public function index(): View
    {
        $notes = Note::query()->latest('updated_at')->paginate(10);

        return view('notes.index', compact('notes'));
    }

    public function create(): View
    {
        return view('notes.create', ['note' => new Note()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Note::create($this->validated($request));

        return redirect()
            ->route('notes.index')
            ->with('status', 'Catatan berhasil ditambahkan.');
    }

    public function edit(Note $note): View
    {
        return view('notes.edit', compact('note'));
    }

    public function update(Request $request, Note $note): RedirectResponse
    {
        $note->update($this->validated($request));

        return redirect()
            ->route('notes.index')
            ->with('status', 'Catatan berhasil diperbarui.');
    }

    public function destroy(Note $note): RedirectResponse
    {
        $note->delete();

        return redirect()
            ->route('notes.index')
            ->with('status', 'Catatan berhasil dihapus.');
    }

    /**
     * Aturan validasi dipakai bersama oleh store() dan update().
     *
     * @return array{title: string, content: string|null}
     */
    private function validated(Request $request): array
    {
        return $request->validate(
            [
                'title' => ['required', 'string', 'max:150'],
                'content' => ['nullable', 'string', 'max:5000'],
            ],
            [
                'required' => ':attribute wajib diisi.',
                'max' => ':attribute maksimal :max karakter.',
                'string' => ':attribute harus berupa teks.',
            ],
            [
                'title' => 'Judul',
                'content' => 'Isi catatan',
            ],
        );
    }
}
