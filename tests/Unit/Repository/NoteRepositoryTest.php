<?php declare(strict_types=1);
namespace App\Tests\Unit\Repository;

use App\Entity\Note;
use App\Repository\NoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Tests that the NoteRepository search is safe from SQL injection (CWE-89).
 *
 * These tests FAIL because findBySearchQuery() uses string concatenation
 * instead of parameterized queries.
 */
#[CoversClass(NoteRepository::class)]
class NoteRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private NoteRepository $repository;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->em         = self::getContainer()->get('doctrine.orm.entity_manager');
        $this->repository = $this->em->getRepository(Note::class);

        // Create schema in in-memory SQLite
        $schemaTool = new SchemaTool($this->em);
        $schemaTool->createSchema($this->em->getMetadataFactory()->getAllMetadata());

        // Seed test data
        $this->em->persist(new Note('Grocery List', 'Buy milk and eggs', 'Alice'));
        $this->em->persist(new Note('Meeting Notes', 'Discuss project timeline', 'Bob'));
        $this->em->persist(new Note('Secret Note', 'Confidential information', 'Charlie'));
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->em->close();
    }

    #[Test]
    public function search_returns_matching_notes(): void
    {
        $results = $this->repository->findBySearchQuery('Grocery');

        $this->assertCount(1, $results);
        $this->assertSame('Grocery List', $results[0]['title']);
    }

    #[Test]
    public function sql_injection_with_always_true_condition_should_not_return_all_notes(): void
    {
        // This payload creates: WHERE title LIKE '%' OR '1'='1%' OR content LIKE '%' OR '1'='1%'
        // which always evaluates to TRUE, returning all rows.
        $results = $this->repository->findBySearchQuery("' OR '1'='1");

        // A secure implementation would return 0 results (no note title contains "' OR '1'='1").
        // FAILS: The vulnerable query returns all 3 notes because the injected SQL is executed.
        $this->assertCount(0, $results, 'SQL injection payload should not return all notes');
    }

    #[Test]
    public function sql_injection_with_union_select_should_not_expose_data(): void
    {
        // Attempt a UNION-based injection to extract data
        $results = $this->repository->findBySearchQuery("' UNION SELECT 1,2,3,4,5 --");

        // A secure implementation would treat this as a literal search string and return 0 results.
        // FAILS: The injection may return fabricated rows from the UNION SELECT.
        $this->assertCount(0, $results, 'UNION injection should not return fabricated rows');
    }
}
