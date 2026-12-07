<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Services\MarkdownService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarkdownAndExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_markdown_rendering_strips_xss_and_unsafe_links(): void
    {
        $markdown = <<<'MD'
# Judul Aman

Teks **tebal** dan [tautan bahaya](javascript:alert(1)) serta [tautan aman](https://example.com).

<script>alert('xss')</script>
<img src="x" onerror="alert(1)">
<iframe src="https://evil.example"></iframe>

| Kolom A | Kolom B |
| --- | --- |
| 1 | 2 |

- [ ] Tugas satu
- [x] Tugas dua
MD;

        $service = app(MarkdownService::class);
        $html = $service->toHtml($markdown, true, 99);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('onerror=', $html);
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringContainsString('<h1>Judul Aman</h1>', $html);
        $this->assertStringContainsString('<strong>tebal</strong>', $html);
        $this->assertStringContainsString('<table>', $html);
        $this->assertStringContainsString('href="https://example.com"', $html);
        $this->assertStringContainsString('data-checklist-toggle', $html);

        // Cuplikan teks polos tanpa sintaks markdown
        $excerpt = $service->toPlainExcerpt("# Heading\n\nHalo **dunia** [cek](https://example.com)");
        $this->assertSame('Heading Halo dunia cek', $excerpt);

        // Endpoint pratinjau juga membersihkan XSS
        $preview = $this->postJson(route('notes.preview'), [
            'content' => '**Aman** <script>alert(1)</script>',
        ]);
        $preview->assertOk();
        $this->assertStringContainsString('<strong>Aman</strong>', $preview->json('html'));
        $this->assertStringNotContainsString('<script>', $preview->json('html'));
    }

    public function test_interactive_checklist_endpoint_toggles_outside_code_fences(): void
    {
        $note = Note::factory()->create([
            'title' => 'Checklist Uji',
            'content' => "```md\n- [ ] di dalam kode\n```\n\n- [ ] Tugas pertama\n- [x] Tugas kedua",
        ]);

        $response = $this->patchJson(route('notes.checklist', $note), [
            'index' => 0,
            'checked' => true,
        ]);

        $response->assertOk()->assertJson([
            'ok' => true,
            'index' => 0,
            'checked' => true,
            'progress' => [
                'completed' => 2,
                'total' => 2,
                'label' => '2/2 selesai',
            ],
        ]);

        $freshContent = (string) $note->fresh()->content;
        $this->assertStringContainsString('- [ ] di dalam kode', $freshContent);
        $this->assertStringContainsString('- [x] Tugas pertama', $freshContent);
    }

    public function test_export_endpoints_support_json_and_markdown_with_filters(): void
    {
        $match = Note::factory()
            ->withTags(['Docker'])
            ->create(['title' => 'Panduan Docker', 'content' => 'Isi panduan docker']);

        Note::factory()
            ->withTags(['Lainnya'])
            ->create(['title' => 'Catatan Lain', 'content' => 'Tidak boleh ikut']);

        // Ekspor JSON terfilter
        $jsonExport = $this->get('/export?format=json&tag=Docker');
        $jsonExport->assertOk();
        $jsonExport->assertHeader('Content-Type', 'application/json; charset=utf-8');
        $this->assertStringContainsString('attachment; filename="catatan-cloud-', (string) $jsonExport->headers->get('Content-Disposition'));
        $payload = json_decode((string) $jsonExport->getContent(), true);
        $this->assertSame(1, $payload['total']);
        $this->assertSame('Panduan Docker', $payload['notes'][0]['title']);

        // Ekspor Markdown semua aktif
        $mdExport = $this->get('/export?format=md');
        $mdExport->assertOk();
        $mdExport->assertHeader('Content-Type', 'text/markdown; charset=utf-8');
        $this->assertStringContainsString('# Panduan Docker', (string) $mdExport->getContent());
        $this->assertStringContainsString('# Catatan Lain', (string) $mdExport->getContent());

        // Ekspor satu catatan
        $singleMd = $this->get(route('notes.export', ['note' => $match, 'format' => 'md']));
        $singleMd->assertOk();
        $this->assertStringContainsString('# Panduan Docker', (string) $singleMd->getContent());
        $this->assertStringContainsString('**Tag:** Docker', (string) $singleMd->getContent());
    }
}
