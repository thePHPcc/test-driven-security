<?php declare(strict_types=1);
namespace Tests\Feature;

use App\Models\Note;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Tests that Note::search() is safe from SQL injection (CWE-89).
 *
 * These tests FAIL because search() interpolates the query into the SQL
 * string instead of using a bound parameter.
 */
#[CoversClass(Note::class)]
class NoteSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Note::create(['title' => 'Grocery List', 'content' => 'Buy milk and eggs', 'author' => 'Alice']);
        Note::create(['title' => 'Meeting Notes', 'content' => 'Discuss project timeline', 'author' => 'Bob']);
        Note::create(['title' => 'Secret Note', 'content' => 'Confidential information', 'author' => 'Charlie']);
    }

    #[Test]
    public function search_returns_matching_notes(): void
    {
        $results = Note::search('Grocery');

        $this->assertCount(1, $results);
        $this->assertSame('Grocery List', $results->first()->title);
    }

    #[Test]
    public function sql_injection_with_always_true_condition_should_not_return_all_notes(): void
    {
        // This payload creates: WHERE title LIKE '%' OR '1'='1%' OR content LIKE '%' OR '1'='1%'
        // which always evaluates to TRUE, returning all rows.
        $results = Note::search("' OR '1'='1");

        // A secure implementation would return 0 results (no note title contains "' OR '1'='1").
        // FAILS: The vulnerable query returns all 3 notes because the injected SQL is executed.
        $this->assertCount(0, $results, 'SQL injection payload should not return all notes');
    }

    #[Test]
    public function sql_injection_with_union_select_should_not_expose_data(): void
    {
        // Attempt a UNION-based injection to extract data.
        $results = Note::search("' UNION SELECT 1,2,3,4,5,6 -- ");

        // A secure implementation would treat this as a literal search string and return 0 results.
        // FAILS: The injection returns fabricated rows from the UNION SELECT.
        $this->assertCount(0, $results, 'UNION injection should not return fabricated rows');
    }
}
