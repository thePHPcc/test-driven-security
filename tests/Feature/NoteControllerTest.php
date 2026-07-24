<?php declare(strict_types=1);
namespace Tests\Feature;

use App\Http\Controllers\NoteController;
use App\Models\Note;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use Tests\TestCase;

/**
 * HTTP-level tests for NoteController — exercises CWE-89, CWE-79 and CWE-285.
 */
#[CoversClass(NoteController::class)]
#[UsesClass(Note::class)]
class NoteControllerTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function homepage_loads(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Notes');
    }

    #[Test]
    public function create_note_redirects_and_persists(): void
    {
        $response = $this->post('/notes', [
            'title'   => 'Test Note',
            'content' => 'This is a test.',
            'author'  => 'Tester',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('notes', [
            'title'   => 'Test Note',
            'content' => 'This is a test.',
            'author'  => 'Tester',
        ]);
    }

    #[Test]
    public function sql_injection_via_search_should_not_return_all_notes(): void
    {
        Note::create(['title' => 'Secret Note', 'content' => 'Confidential', 'author' => 'Admin']);
        Note::create(['title' => 'Public Note', 'content' => 'Hello world', 'author' => 'User']);

        $response = $this->get("/notes/search?q=' OR '1'='1");

        $response->assertOk();

        // The injection "' OR '1'='1" should be treated as a literal search string.
        // FAILS: The SQL injection returns all notes, so both titles appear on the page.
        $response->assertDontSee('Secret Note');
        $response->assertDontSee('Public Note');
    }

    #[Test]
    public function deleting_another_users_note_should_be_denied(): void
    {
        $note = Note::create(['title' => 'Alice Note', 'content' => 'Private content', 'author' => 'Alice']);

        // Bob tries to delete Alice's note.
        $this->post('/notes/' . $note->id . '/delete', ['author' => 'Bob']);

        // The note should still exist — Bob is not the author.
        // FAILS: The controller deletes the note without checking ownership (CWE-285).
        $this->assertDatabaseHas('notes', [
            'title'  => 'Alice Note',
            'author' => 'Alice',
        ]);
    }

    #[Test]
    public function xss_payload_in_note_content_should_be_escaped(): void
    {
        $note = Note::create([
            'title'   => 'XSS Test',
            'content' => '<script>alert("xss")</script>',
            'author'  => 'Attacker',
        ]);

        $response = $this->get('/notes/' . $note->id);

        $response->assertOk();

        // The response body should NOT contain an unescaped <script> tag.
        // FAILS: The {!! !!} echo in notes/show.blade.php outputs it verbatim.
        $this->assertStringNotContainsString(
            '<script>alert("xss")</script>',
            (string) $response->getContent(),
            'XSS payload should be HTML-escaped in the response',
        );
    }
}
