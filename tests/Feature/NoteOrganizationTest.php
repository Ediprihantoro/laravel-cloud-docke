<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoteOrganizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tags_reuse_case_insensitively_and_enforce_limit_of_five(): void
    {
        Tag::create(['name' => 'Docker', 'color' => 'blue']);

        // Maksimal 5 tag per catatan
        $tooMany = $this->post('/notes', [
            'title' => 'Terlalu banyak tag',
            'tags' => ['Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam'],
        ]);
        $tooMany->assertSessionHasErrors('tags');

        $ok = $this->post('/notes', [
            'title' => 'Tag valid',
            'tags' => ['docker', 'Laravel', 'PHP'],
        ]);
        $ok->assertRedirect(route('notes.index'));

        $this->assertSame(3, Tag::query()->count());
        $note = Note::firstOrFail();
        $this->assertEqualsCanonicalizing(['Docker', 'Laravel', 'PHP'], $note->tags->pluck('name')->all());
    }

    public function test_pin_toggle_works_via_json_and_form_fallback(): void
    {
        $unpinned = Note::factory()->create(['title' => 'Biasa', 'is_pinned' => false, 'updated_at' => now()]);
        $pinned = Note::factory()->pinned()->create(['title' => 'Prioritas', 'updated_at' => now()->subHour()]);

        // Catatan tersemat tampil di atas meski updated_at lebih lama
        $this->get('/notes')->assertSeeInOrder(['Prioritas', 'Biasa']);

        // Toggle via JSON (fetch)
        $jsonResp = $this->patchJson(route('notes.pin', $unpinned));
        $jsonResp->assertOk()->assertJson([
            'ok' => true,
            'is_pinned' => true,
        ]);
        $this->assertTrue($unpinned->fresh()->is_pinned);

        // Toggle via form fallback biasa
        $formResp = $this->from('/notes')->patch(route('notes.pin', $pinned));
        $formResp->assertRedirect('/notes');
        $formResp->assertSessionHas('status');
        $this->assertFalse($pinned->fresh()->is_pinned);
    }

    public function test_archive_soft_delete_restore_force_delete_and_prune_command(): void
    {
        $note = Note::factory()->pinned()->create(['title' => 'Untuk Diarsipkan']);

        // Arsipkan
        $this->patch(route('notes.archive', $note))->assertRedirect();
        $note->refresh();
        $this->assertNotNull($note->archived_at);
        $this->assertFalse($note->is_pinned);

        $this->get('/notes')->assertDontSee('Untuk Diarsipkan');
        $this->get('/notes?view=arsip')->assertSee('Untuk Diarsipkan');

        // Keluarkan dari arsip
        $this->patch(route('notes.unarchive', $note))->assertRedirect();
        $this->assertNull($note->fresh()->archived_at);

        // Pindahkan ke sampah (SoftDeletes)
        $this->delete(route('notes.destroy', $note))->assertRedirect();
        $this->assertSoftDeleted('notes', ['id' => $note->id]);
        $this->get('/notes?view=sampah')->assertSee('Untuk Diarsipkan');

        // Pulihkan dari sampah
        $this->patch(route('notes.restore', $note->id))->assertRedirect(route('notes.index', ['view' => 'sampah']));
        $this->assertNotSoftDeleted('notes', ['id' => $note->id]);

        // Hapus permanen satu catatan
        $note->delete();
        $this->delete(route('notes.force-destroy', $note->id))->assertRedirect(route('notes.index', ['view' => 'sampah']));
        $this->assertDatabaseMissing('notes', ['id' => $note->id]);

        // Uji command prune-trash (> 30 hari dihapus, <= 30 hari dipertahankan)
        $expired = Note::factory()->create(['title' => 'Kadaluarsa', 'deleted_at' => now()->subDays(31)]);
        $recent = Note::factory()->create(['title' => 'Masih Baru', 'deleted_at' => now()->subDays(10)]);

        $this->artisan('notes:prune-trash')->assertSuccessful();

        $this->assertDatabaseMissing('notes', ['id' => $expired->id]);
        $this->assertSoftDeleted('notes', ['id' => $recent->id]);

        // Kosongkan sampah
        $this->delete(route('notes.trash.empty'))->assertRedirect(route('notes.index', ['view' => 'sampah']));
        $this->assertDatabaseMissing('notes', ['id' => $recent->id]);
    }
}
