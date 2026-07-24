<?php declare(strict_types=1);
namespace Tests\Feature;

use App\Models\Note;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Tests that note content is properly HTML-escaped when rendered (CWE-79).
 *
 * These tests FAIL because the notes/show.blade.php template uses {!! !!},
 * which disables Blade's automatic output escaping.
 */
#[CoversClass(Note::class)]
class OutputEscapingTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function script_tags_in_note_content_are_escaped(): void
    {
        $note = Note::create([
            'title'   => 'Test Note',
            'content' => '<script>alert("xss")</script>',
            'author'  => 'Attacker',
        ]);

        $html = view('notes.show', ['note' => $note])->render();

        // The rendered HTML should NOT contain an unescaped <script> tag.
        // FAILS: The {!! !!} echo outputs the script tag verbatim.
        $this->assertStringNotContainsString(
            '<script>',
            $html,
            'Note content should be HTML-escaped to prevent XSS',
        );
    }

    #[Test]
    public function html_event_handlers_in_note_content_are_escaped(): void
    {
        $note = Note::create([
            'title'   => 'Another Note',
            'content' => '<img src=x onerror="alert(1)">',
            'author'  => 'Attacker',
        ]);

        $html = view('notes.show', ['note' => $note])->render();

        // The rendered HTML should NOT contain the unescaped <img> tag; once escaped,
        // the leading "<" becomes "&lt;" and the browser treats it as inert text.
        // FAILS: {!! !!} passes the HTML through without escaping.
        $this->assertStringNotContainsString(
            '<img src=x onerror="alert(1)">',
            $html,
            'HTML event handlers in note content should be escaped',
        );
    }
}
