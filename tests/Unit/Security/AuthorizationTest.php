<?php declare(strict_types=1);
namespace App\Tests\Unit\Security;

use App\Controller\NoteController;
use App\Entity\Note;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests that note deletion enforces ownership authorization (CWE-285).
 *
 * These tests FAIL because the controller deletes notes without checking
 * whether the requester is the note's author.
 */
#[CoversClass(NoteController::class)]
class AuthorizationTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private NoteController $controller;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->em   = self::getContainer()->get('doctrine.orm.entity_manager');
        $schemaTool = new SchemaTool($this->em);
        $schemaTool->createSchema($this->em->getMetadataFactory()->getAllMetadata());

        $this->controller = self::getContainer()->get(NoteController::class);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->em->close();
    }

    #[Test]
    public function deleting_another_users_note_should_be_denied(): void
    {
        // Seed two notes with different authors
        $aliceNote = new Note('Alice Secret', 'Private data', 'Alice');
        $bobNote   = new Note('Bob Note', 'Bob stuff', 'Bob');
        $this->em->persist($aliceNote);
        $this->em->persist($bobNote);
        $this->em->flush();

        $aliceNoteId = $aliceNote->getId();

        // Bob tries to delete Alice's note
        $request = new Request(request: ['author' => 'Bob']);
        $this->controller->delete($aliceNote, $request, $this->em);

        // Alice's note should still exist — Bob is not the author.
        // FAILS: The controller deletes the note without checking ownership.
        $note = $this->em->getRepository(Note::class)->find($aliceNoteId);
        $this->assertNotNull(
            $note,
            'Note should not be deleted by a user who is not the author (CWE-285)',
        );
    }

    #[Test]
    public function owner_can_delete_their_own_note(): void
    {
        $note = new Note('My Note', 'My content', 'Alice');
        $this->em->persist($note);
        $this->em->flush();

        $noteId = $note->getId();

        // Alice deletes her own note — this should succeed
        $request = new Request(request: ['author' => 'Alice']);
        $this->controller->delete($note, $request, $this->em);

        // This test PASSES even with the vulnerable code, because the note
        // is deleted regardless of who requests it.
        $deletedNote = $this->em->getRepository(Note::class)->find($noteId);
        $this->assertNull($deletedNote, 'Owner should be able to delete their own note');
    }
}
