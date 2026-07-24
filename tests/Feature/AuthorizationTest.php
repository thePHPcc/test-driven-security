<?php declare(strict_types=1);
namespace Tests\Feature;

use App\Http\Controllers\NoteController;
use App\Models\Note;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Tests that note deletion enforces ownership authorization (CWE-285).
 *
 * These tests FAIL because the controller deletes notes without checking
 * whether the requester is the note's author.
 */
#[CoversClass(NoteController::class)]
#[UsesClass(Note::class)]
class AuthorizationTest extends TestCase
{
    use RefreshDatabase;
    private NoteController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->controller = $this->app->make(NoteController::class);
    }

    #[Test]
    public function deleting_another_users_note_should_be_denied(): void
    {
        $aliceNote = Note::create(['title' => 'Alice Secret', 'content' => 'Private data', 'author' => 'Alice']);
        Note::create(['title' => 'Bob Note', 'content' => 'Bob stuff', 'author' => 'Bob']);

        // Bob tries to delete Alice's note.
        $request = Request::create('/notes/' . $aliceNote->id . '/delete', 'POST', ['author' => 'Bob']);

        try {
            $this->controller->destroy($request, $aliceNote);
        } catch (HttpException) {
            // Expected once the authorization fix aborts with a 403 response.
        }

        // Alice's note should still exist — Bob is not the author.
        // FAILS: The vulnerable controller deletes the note without checking ownership.
        $this->assertDatabaseHas('notes', [
            'title'  => 'Alice Secret',
            'author' => 'Alice',
        ]);
    }

    #[Test]
    public function owner_can_delete_their_own_note(): void
    {
        $note = Note::create(['title' => 'My Note', 'content' => 'My content', 'author' => 'Alice']);

        // Alice deletes her own note — this should succeed.
        $request = Request::create('/notes/' . $note->id . '/delete', 'POST', ['author' => 'Alice']);
        $this->controller->destroy($request, $note);

        // This test PASSES even with the vulnerable code, because the note
        // is deleted regardless of who requests it.
        $this->assertDatabaseMissing('notes', ['title' => 'My Note']);
    }
}
