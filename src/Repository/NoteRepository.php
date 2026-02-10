<?php declare(strict_types=1);
namespace App\Repository;

use App\Entity\Note;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Note>
 */
class NoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Note::class);
    }

    /**
     * Search notes by keyword.
     *
     * VULNERABLE: Uses string concatenation instead of parameterized queries (CWE-89).
     *
     * @return Note[]
     */
    public function findBySearchQuery(string $query): array
    {
        $conn = $this->getEntityManager()->getConnection();

        // VULNERABLE: Direct string concatenation in SQL query
        $sql    = "SELECT * FROM note WHERE title LIKE '%{$query}%' OR content LIKE '%{$query}%'";
        $result = $conn->executeQuery($sql);

        return $result->fetchAllAssociative();
    }
}
