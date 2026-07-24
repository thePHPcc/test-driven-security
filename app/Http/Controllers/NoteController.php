<?php declare(strict_types=1);
namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoteController extends Controller
{
    public function index(): View
    {
        return view('notes.index', [
            'notes' => Note::latest()->get(),
        ]);
    }

    public function search(Request $request): View
    {
        $query   = (string) $request->query('q', '');
        $results = $query !== '' ? Note::search($query) : new Collection;

        return view('notes.search', [
            'query'   => $query,
            'results' => $results,
        ]);
    }

    public function show(Note $note): View
    {
        // Template uses {!! !!} on note.content — CWE-79 vulnerability
        return view('notes.show', [
            'note' => $note,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $note = Note::create([
            'title'   => $request->string('title')->toString(),
            'content' => $request->string('content')->toString(),
            'author'  => $request->string('author', 'Anonymous')->toString(),
        ]);

        return redirect()->route('notes.show', ['note' => $note]);
    }

    public function destroy(Request $request, Note $note): RedirectResponse
    {
        // VULNERABLE: No authorization check — does not verify the requester
        // is the note's author. Any user can delete any note. (CWE-285)
        $note->delete();

        return redirect()->route('notes.index');
    }
}
