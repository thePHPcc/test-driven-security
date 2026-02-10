<?php declare(strict_types=1);
namespace App\Tests\Unit\Security;

use App\Entity\Note;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

/**
 * Tests that note content is properly HTML-escaped when rendered (CWE-79).
 *
 * These tests FAIL because the show.html.twig template uses the |raw filter,
 * which disables Twig's automatic output escaping.
 */
#[CoversClass(Note::class)]
class OutputEscapingTest extends KernelTestCase
{
    private Environment $twig;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->twig = self::getContainer()->get('twig');
    }

    #[Test]
    public function script_tags_in_note_content_are_escaped(): void
    {
        $note = new Note(
            title: 'Test Note',
            content: '<script>alert("xss")</script>',
            author: 'Attacker',
        );

        $html = $this->twig->render('note/show.html.twig', ['note' => $note]);

        // The rendered HTML should NOT contain an unescaped <script> tag.
        // FAILS: The |raw filter outputs the script tag verbatim.
        $this->assertStringNotContainsString(
            '<script>',
            $html,
            'Note content should be HTML-escaped to prevent XSS',
        );
    }

    #[Test]
    public function html_event_handlers_in_note_content_are_escaped(): void
    {
        $note = new Note(
            title: 'Another Note',
            content: '<img src=x onerror="alert(1)">',
            author: 'Attacker',
        );

        $html = $this->twig->render('note/show.html.twig', ['note' => $note]);

        // Should not contain an unescaped onerror attribute
        // FAILS: |raw passes the HTML through without escaping
        $this->assertStringNotContainsString(
            'onerror=',
            $html,
            'HTML event handlers in note content should be escaped',
        );
    }
}
