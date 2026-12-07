<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NoteCrudAndSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_notes_index_displays_empty_state_theme_script_and_node_badge(): void
    {
        $response = $this->get('/notes');

        $response->assertOk();
        $response->assertSee('Daftar Catatan');
        $response->assertSee('Dilayani oleh');
        $response->assertSee('Belum ada catatan');
        $response->assertSee('catatan-theme', false);
    }

    public function test_user_can_create_view_edit_and_validate_notes_in_indonesian(): void
    {
        // Validasi error berbahasa Indonesia
        $invalid = $this->post('/notes', [
            'title' => '',
            'content' => 'Isi tanpa judul',
        ]);
        $invalid->assertSessionHasErrors('title');

        $tooLong = $this->post('/notes', [
            'title' => str_repeat('a', 151),
            'content' => 'Isi',
        ]);
        $tooLong->assertSessionHasErrors('title');

        // Simpan catatan valid
        $created = $this->post('/notes', [
            'title' => 'Catatan Docker HA',
            'content' => "## Rencana\n\n- [ ] Cek replika",
            'is_pinned' => '1',
            'tags' => [
                ['name' => 'Docker', 'color' => 'blue'],
                ['name' => 'Cloud', 'color' => 'indigo'],
            ],
        ]);

        $created->assertRedirect(route('notes.index'));
        $created->assertSessionHas('status', 'Catatan berhasil ditambahkan.');

        $note = Note::with('tags')->firstOrFail();
        $this->assertSame('Catatan Docker HA', $note->title);
        $this->assertTrue($note->is_pinned);
        $this->assertCount(2, $note->tags);

        // Halaman detail
        $show = $this->get(route('notes.show', $note));
        $show->assertOk();
        $show->assertSee('Catatan Docker HA');
        $show->assertSee('Cek replika');

        // Halaman ubah & update
        $this->get(route('notes.edit', $note))->assertOk();

        $updated = $this->put(route('notes.update', $note), [
            'title' => 'Catatan Docker HA v2',
            'content' => 'Diperbarui dengan aman',
            'is_pinned' => '0',
            'tags_present' => '1',
            'tags' => [['name' => 'Docker', 'color' => 'blue']],
        ]);

        $updated->assertRedirect(route('notes.index'));
        $updated->assertSessionHas('status', 'Catatan berhasil diperbarui.');

        $note->refresh();
        $this->assertSame('Catatan Docker HA v2', $note->title);
        $this->assertFalse($note->is_pinned);
        $this->assertCount(1, $note->tags);
    }

    public function test_search_filter_sort_pagination_and_no_n_plus_one(): void
    {
        $tagA = Tag::create(['name' => 'Infrastruktur', 'color' => 'indigo']);
        $tagB = Tag::create(['name' => 'Backend', 'color' => 'emerald']);

        // Buat 15 catatan untuk menguji paginasi 12 per halaman
        foreach (range(1, 15) as $i) {
            $note = Note::factory()->create([
                'title' => sprintf('Catatan %02d', $i),
                'content' => $i === 7 ? 'Kata kunci rahasia kubernetes' : "Isi catatan nomor {$i}",
                'updated_at' => now()->subMinutes(20 - $i),
            ]);
            $note->tags()->attach($i <= 13 ? $tagA->id : $tagB->id);
        }

        DB::enableQueryLog();
        $pageOne = $this->get('/notes?tag=Infrastruktur');
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $pageOne->assertOk();
        $pageOne->assertSee('Halaman <strong>1</strong> dari 2', false);
        // Pastikan query string dipertahankan di link halaman berikutnya
        $pageOne->assertSee('tag=Infrastruktur', false);
        $pageOne->assertSee('page=2', false);
        // Eager load tags menjaga jumlah query tetap konstan (jauh di bawah 13+1)
        $this->assertLessThan(10, count($queries));

        // Halaman 2 berisi sisa 1 catatan bertag Infrastruktur
        $pageTwo = $this->get('/notes?tag=Infrastruktur&page=2');
        $pageTwo->assertOk();
        $pageTwo->assertSee('Catatan 01');

        // Pencarian di isi catatan
        $search = $this->get('/notes?q=kubernetes');
        $search->assertOk();
        $search->assertSee('Catatan 07');
        $search->assertDontSee('Catatan 01');

        // Urutan Judul A-Z
        $sorted = $this->get('/notes?sort=title_asc');
        $sorted->assertOk();
        $sorted->assertSeeInOrder(['Catatan 01', 'Catatan 02', 'Catatan 03']);
    }
}
