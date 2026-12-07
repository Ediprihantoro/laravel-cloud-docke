<?php

namespace Database\Factories;

use App\Models\Note;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Note>
 */
class NoteFactory extends Factory
{
    protected $model = Note::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake('id_ID')->sentence(4),
            'content' => fake('id_ID')->paragraphs(2, true),
            'is_pinned' => false,
            'archived_at' => null,
        ];
    }

    public function pinned(): static
    {
        return $this->state(fn () => ['is_pinned' => true]);
    }

    public function archived(): static
    {
        return $this->state(fn () => [
            'is_pinned' => false,
            'archived_at' => now()->subDays(2),
        ]);
    }

    public function withChecklist(): static
    {
        return $this->state(fn () => [
            'content' => "## Daftar Tugas\n\n- [x] Siapkan container Docker\n- [ ] Uji failover antar node\n- [ ] Periksa dashboard status",
        ]);
    }

    /**
     * @param  list<string>  $tagNames
     */
    public function withTags(array $tagNames): static
    {
        return $this->afterCreating(function (Note $note) use ($tagNames): void {
            $tagIds = [];
            foreach (array_slice($tagNames, 0, Tag::MAX_PER_NOTE) as $name) {
                $tag = Tag::firstOrCreate(
                    ['name' => $name],
                    ['color' => Tag::colorForName($name)],
                );
                $tagIds[] = $tag->id;
            }
            $note->tags()->sync($tagIds);
        });
    }
}
