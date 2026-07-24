<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'NoteHub')</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
    <nav>
        <a href="{{ route('notes.index') }}">Notes</a>
        <a href="{{ route('admin.tools') }}">Admin Tools</a>
    </nav>
    @yield('body')
</body>
</html>
