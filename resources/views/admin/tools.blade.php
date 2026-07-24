@extends('layouts.app')

@section('title', 'Admin Tools — NoteHub')

@section('body')
    <h1>Admin Tools</h1>

    <h2>DNS Lookup</h2>
    <form action="{{ route('admin.dns') }}" method="post">
        @csrf
        <input type="text" name="domain" placeholder="example.com" value="{{ $domain ?? '' }}">
        <button type="submit">Lookup</button>
    </form>

    @if (! empty($output))
        <h3>Result for {{ $domain }}:</h3>
        <pre>{{ $output }}</pre>
    @endif
@endsection
