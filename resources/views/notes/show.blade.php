@extends('layouts.app')

@section('title', $note->title . ' — NoteHub')

@section('body')
    <h1>{{ $note->title }}</h1>
    <p class="meta">by {{ $note->author }} on {{ $note->created_at->format('Y-m-d H:i') }}</p>

    {{-- VULNERABLE: {!! !!} disables Blade's automatic output escaping (CWE-79) --}}
    <div class="note-content">{!! $note->content !!}</div>

    @if ($note->id)
        <form action="{{ route('notes.destroy', ['note' => $note->id]) }}" method="post">
            @csrf
            <input type="hidden" name="author" value="{{ $note->author }}">
            <button type="submit">Delete Note</button>
        </form>
    @endif

    <p><a href="{{ route('notes.index') }}">Back to notes</a></p>
@endsection
