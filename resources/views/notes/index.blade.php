@extends('layouts.app')

@section('title', 'Notes — NoteHub')

@section('body')
    <h1>Notes</h1>

    <form action="{{ route('notes.search') }}" method="get">
        <input type="text" name="q" placeholder="Search notes...">
        <button type="submit">Search</button>
    </form>

    <h2>Create a Note</h2>
    <form action="{{ route('notes.store') }}" method="post">
        @csrf
        <div>
            <input type="text" name="title" placeholder="Title" required>
        </div>
        <div>
            <textarea name="content" placeholder="Content" required></textarea>
        </div>
        <div>
            <input type="text" name="author" placeholder="Author (optional)">
        </div>
        <button type="submit">Create Note</button>
    </form>

    <h2>All Notes</h2>
    @forelse ($notes as $note)
        <div class="note">
            <h3><a href="{{ route('notes.show', ['note' => $note->id]) }}">{{ $note->title }}</a></h3>
            <p class="meta">by {{ $note->author }} on {{ $note->created_at->format('Y-m-d H:i') }}</p>
        </div>
    @empty
        <p>No notes yet.</p>
    @endforelse
@endsection
