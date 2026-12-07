<?php

namespace App\Services;

use Illuminate\Support\Str;
use League\CommonMark\GithubFlavoredMarkdownConverter;

class MarkdownService
{
    private ?GithubFlavoredMarkdownConverter $converter = null;

    /**
     * Render Markdown menjadi HTML aman (mencegah XSS).
     */
    public function toHtml(?string $markdown, bool $interactiveChecklists = false, ?int $noteId = null): string
    {
        $source = (string) $markdown;
        if (trim($source) === '') {
            return '';
        }

        $html = $this->converter()->convert($source)->getContent();

        if ($interactiveChecklists && $noteId !== null) {
            $html = $this->makeChecklistsInteractive($html, $noteId);
        }

        return $html;
    }

    /**
     * Konversi Markdown menjadi cuplikan teks polos tanpa sintaks Markdown.
     */
    public function toPlainExcerpt(?string $markdown, int $limit = 160): string
    {
        $source = (string) $markdown;
        if (trim($source) === '') {
            return '';
        }

        $html = $this->converter()->convert($source)->getContent();
        $spaced = preg_replace('/<\/(?:p|h[1-6]|li|tr|blockquote|pre|div)>|<br\s*\/?>/i', ' ', $html) ?? $html;
        $plain = strip_tags($spaced);
        $decoded = html_entity_decode($plain, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = trim(preg_replace('/\s+/u', ' ', $decoded) ?? '');

        return Str::limit($normalized, $limit);
    }

    /**
     * Ekstrak daftar item checklist (- [ ] / - [x]) di luar blok kode.
     *
     * @return array{
     *     items: list<array{index: int, checked: bool, text: string}>,
     *     total: int,
     *     completed: int
     * }
     */
    public function extractChecklists(?string $markdown): array
    {
        $source = (string) $markdown;
        if (trim($source) === '') {
            return ['items' => [], 'total' => 0, 'completed' => 0];
        }

        $lines = preg_split('/\r\n|\r|\n/', $source) ?: [];
        $items = [];
        $completed = 0;
        $index = 0;
        $inFence = false;
        $fenceChar = '';

        foreach ($lines as $line) {
            if (preg_match('/^\s*(`{3,}|~{3,})/', $line, $fenceMatch)) {
                $char = $fenceMatch[1][0];
                if (! $inFence) {
                    $inFence = true;
                    $fenceChar = $char;
                } elseif ($char === $fenceChar) {
                    $inFence = false;
                    $fenceChar = '';
                }

                continue;
            }

            if ($inFence) {
                continue;
            }

            if (preg_match('/^\s*(?:[-*+]|\d+[.)])\s+\[([ xX])\]\s+(.*)$/', $line, $match)) {
                $isChecked = strtolower($match[1]) === 'x';
                if ($isChecked) {
                    $completed++;
                }

                $items[] = [
                    'index' => $index,
                    'checked' => $isChecked,
                    'text' => $this->stripInlineMarkdown($match[2]),
                ];
                $index++;
            }
        }

        return [
            'items' => $items,
            'total' => count($items),
            'completed' => $completed,
        ];
    }

    /**
     * Toggle status item checklist ke-$targetIndex di luar blok kode.
     *
     * @return array{
     *     content: string,
     *     checked: bool,
     *     checklists: array{
     *         items: list<array{index: int, checked: bool, text: string}>,
     *         total: int,
     *         completed: int
     *     }
     * }|null
     */
    public function toggleChecklistItem(string $markdown, int $targetIndex, ?bool $desiredState = null): ?array
    {
        if ($targetIndex < 0) {
            return null;
        }

        $eol = str_contains($markdown, "\r\n") ? "\r\n" : "\n";
        $lines = preg_split('/\r\n|\r|\n/', $markdown) ?: [];

        $currentIndex = 0;
        $inFence = false;
        $fenceChar = '';
        $updated = false;
        $newState = false;

        foreach ($lines as $lineNo => $line) {
            if (preg_match('/^\s*(`{3,}|~{3,})/', $line, $fenceMatch)) {
                $char = $fenceMatch[1][0];
                if (! $inFence) {
                    $inFence = true;
                    $fenceChar = $char;
                } elseif ($char === $fenceChar) {
                    $inFence = false;
                    $fenceChar = '';
                }

                continue;
            }

            if ($inFence) {
                continue;
            }

            if (preg_match('/^(\s*(?:[-*+]|\d+[.)])\s+\[)([ xX])(\]\s+.*)$/', $line, $match)) {
                if ($currentIndex === $targetIndex) {
                    $wasChecked = strtolower($match[2]) === 'x';
                    $newState = $desiredState ?? ! $wasChecked;
                    $marker = $newState ? 'x' : ' ';
                    $lines[$lineNo] = $match[1].$marker.$match[3];
                    $updated = true;
                    break;
                }
                $currentIndex++;
            }
        }

        if (! $updated) {
            return null;
        }

        $updatedContent = implode($eol, $lines);

        return [
            'content' => $updatedContent,
            'checked' => $newState,
            'checklists' => $this->extractChecklists($updatedContent),
        ];
    }

    private function converter(): GithubFlavoredMarkdownConverter
    {
        if ($this->converter === null) {
            $this->converter = new GithubFlavoredMarkdownConverter([
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
                'max_nesting_level' => 25,
            ]);
        }

        return $this->converter;
    }

    /**
     * Aktifkan checkbox task-list hasil CommonMark agar bisa dicentang langsung.
     * Aman karena html_input = 'strip' sudah membuang tag <input> mentah dari user.
     */
    private function makeChecklistsInteractive(string $html, int $noteId): string
    {
        $index = 0;

        return preg_replace_callback(
            '/(<li)([^>]*>)(\s*(?:<p>\s*)?)(<input\s+)([^>]*?type="checkbox"[^>]*?)>/i',
            function (array $matches) use (&$index, $noteId): string {
                $liAttrs = $matches[2];
                if (! str_contains($matches[2], 'task-list-item')) {
                    $liAttrs = ' class="task-list-item"'.$matches[2];
                }

                $attrs = str_replace(['disabled=""', 'disabled'], '', $matches[5]);
                $attrs = trim(preg_replace('/\s+/', ' ', $attrs) ?? '');

                $extra = sprintf(
                    'data-checklist-toggle data-note-id="%d" data-checklist-index="%d" aria-label="Ubah status item daftar tugas #%d"',
                    $noteId,
                    $index,
                    $index + 1,
                );
                $index++;

                return $matches[1].$liAttrs.$matches[3].$matches[4].$attrs.' '.$extra.'>';
            },
            $html,
        ) ?? $html;
    }

    private function stripInlineMarkdown(string $text): string
    {
        $html = $this->converter()->convert($text)->getContent();
        $plain = strip_tags($html);

        return trim(preg_replace('/\s+/u', ' ', html_entity_decode($plain, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    }
}
