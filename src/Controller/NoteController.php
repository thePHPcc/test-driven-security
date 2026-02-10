<?php declare(strict_types=1);
namespace App\Controller;

use App\Entity\Note;
use App\Repository\NoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class NoteController extends AbstractController
{
    #[Route('/', name: 'note_index', methods: ['GET'])]
    public function index(NoteRepository $repository): Response
    {
        return $this->render('note/index.html.twig', [
            'notes' => $repository->findAll(),
        ]);
    }

    #[Route('/notes/search', name: 'note_search', methods: ['GET'])]
    public function search(Request $request, NoteRepository $repository): Response
    {
        $query   = $request->query->getString('q');
        $results = $query ? $repository->findBySearchQuery($query) : [];

        return $this->render('note/search.html.twig', [
            'query'   => $query,
            'results' => $results,
        ]);
    }

    #[Route('/notes/{id}', name: 'note_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Note $note): Response
    {
        // Template uses |raw on note.content — CWE-79 vulnerability
        return $this->render('note/show.html.twig', [
            'note' => $note,
        ]);
    }

    #[Route('/notes', name: 'note_create', methods: ['POST'])]
    public function create(Request $request, EntityManagerInterface $em): Response
    {
        $note = new Note(
            title: $request->request->getString('title'),
            content: $request->request->getString('content'),
            author: $request->request->getString('author', 'Anonymous'),
        );

        $em->persist($note);
        $em->flush();

        return $this->redirectToRoute('note_show', ['id' => $note->getId()]);
    }

    #[Route('/notes/{id}/delete', name: 'note_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Note $note, Request $request, EntityManagerInterface $em): Response
    {
        // VULNERABLE: No authorization check — does not verify the requester
        // is the note's author. Any user can delete any note. (CWE-285)
        $em->remove($note);
        $em->flush();

        return $this->redirectToRoute('note_index');
    }
}
