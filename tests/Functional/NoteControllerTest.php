<?php declare(strict_types=1);
namespace App\Tests\Functional;

use App\Controller\NoteController;
use App\Entity\Note;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for NoteController — tests CWE-89 and CWE-79 via HTTP.
 */
#[CoversClass(NoteController::class)]
class NoteControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = self::createClient();

        $this->em   = self::getContainer()->get('doctrine.orm.entity_manager');
        $schemaTool = new SchemaTool($this->em);
        $schemaTool->createSchema($this->em->getMetadataFactory()->getAllMetadata());
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->em->close();
    }

    #[Test]
    public function homepage_loads(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Notes');
    }

    #[Test]
    public function create_note_redirects(): void
    {
        $this->client->request('POST', '/notes', [
            'title'   => 'Test Note',
            'content' => 'This is a test.',
            'author'  => 'Tester',
        ]);

        self::assertResponseRedirects();

        // Verify the note was persisted
        $note = $this->em->getRepository(Note::class)->findOneBy(['title' => 'Test Note']);
        $this->assertNotNull($note);
        $this->assertSame('This is a test.', $note->getContent());
    }

    #[Test]
    public function sql_injection_via_search_should_not_return_all_notes(): void
    {
        // Seed notes
        $this->em->persist(new Note('Secret Note', 'Confidential', 'Admin'));
        $this->em->persist(new Note('Public Note', 'Hello world', 'User'));
        $this->em->flush();

        $this->client->request('GET', "/notes/search?q=' OR '1'='1");

        self::assertResponseIsSuccessful();

        // The injection "' OR '1'='1" should be treated as a literal search string.
        // FAILS: The SQL injection returns all notes, so we see both notes on the page.
        $crawler = $this->client->getCrawler();
        $this->assertCount(
            0,
            $crawler->filter('.note'),
            'SQL injection should not return all notes',
        );
    }

    #[Test]
    public function deleting_another_users_note_should_be_denied(): void
    {
        // Seed a note by Alice
        $this->em->persist(new Note('Alice Note', 'Private content', 'Alice'));
        $this->em->flush();

        $note = $this->em->getRepository(Note::class)->findOneBy(['title' => 'Alice Note']);

        // Bob tries to delete Alice's note
        $this->client->request('POST', '/notes/' . $note->getId() . '/delete', [
            'author' => 'Bob',
        ]);

        // The note should still exist — Bob is not the author.
        // FAILS: The controller deletes the note without checking ownership (CWE-285).
        $this->em->clear();
        $note = $this->em->getRepository(Note::class)->findOneBy(['title' => 'Alice Note']);
        $this->assertNotNull(
            $note,
            'Note should not be deleted by a user who is not the author (CWE-285)',
        );
    }

    #[Test]
    public function xss_payload_in_note_content_should_be_escaped(): void
    {
        $this->em->persist(new Note(
            title: 'XSS Test',
            content: '<script>alert("xss")</script>',
            author: 'Attacker',
        ));
        $this->em->flush();

        $note = $this->em->getRepository(Note::class)->findOneBy(['title' => 'XSS Test']);

        $this->client->request('GET', '/notes/' . $note->getId());

        self::assertResponseIsSuccessful();

        // The response body should NOT contain an unescaped <script> tag.
        // FAILS: The |raw filter in show.html.twig outputs it verbatim.
        $this->assertStringNotContainsString(
            '<script>alert("xss")</script>',
            $this->client->getResponse()->getContent(),
            'XSS payload should be HTML-escaped in the response',
        );
    }
}
