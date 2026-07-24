@extends('layouts.app')

@section('title', 'Search: ' . $query . ' — NoteHub')

@section('body')
    <h1>Search Results</h1>

    <form action="{{ route('notes.search') }}" method="get">
        <input type="text" name="q" value="{{ $query }}" placeholder="Search notes...">
        <button type="submit">Search</button>
    </form>

    @if ($query !== '')
        <p>Results for "<strong>{{ $query }}</strong>":</p>

        @if ($results->count() > 0)
            @foreach ($results as $row)
                <div class="note">
                    <h3>{{ $row->title }}</h3>
                    <p>{{ str($row->content)->limit(200) }}</p>
                </div>
            @endforeach
        @else
            <p>No results found.</p>
        @endif
    @endif
@endsection
