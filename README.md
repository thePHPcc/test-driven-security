# Test-Driven Security
**Sebastian Bergmann**

> What if every security vulnerability in your PHP application could be traced back to a missing test?
This presentation challenges the traditional separation between security and testing, demonstrating that comprehensive test coverage is your most effective first line of defence against common security weaknesses.
>
> Using the Common Weakness Enumeration (CWE) list as a framework, we will explore the most critical weaknesses affecting PHP applications, from command injection (CWE-78) and cross-site scripting (CWE-79) to SQL injection (CWE-89) and improper authorization (CWE-285), among others. You will learn how to identify attack vectors and, more importantly, how to use tests to prevent vulnerabilities from ever reaching production.
>
> Walk away with a practical, test-driven approach to security that fits into the workflow you already have.

The example application developed in this repository is used by [Sebastian Bergmann](https://phpunit.expert/?ref=github) in his "[Test-Driven Security](https://phpunit.expert/presentations/test-driven-security?ref=github)" presentation.

---

## Getting Started

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Then open <http://localhost:8000>.

PHPUnit and PHP-CS-Fixer are managed with [Phive](https://phar.io/) and live in `tools/`.
The test suite runs against an in-memory SQLite database, so `tools/phpunit` works with no further setup.

---

## Security Flaws

This application contains **intentional security vulnerabilities** for demonstration purposes.
Each vulnerability is detected by a PHPUnit test that **fails**, proving that automated tests would have caught these issues before production.

### CWE-89: SQL Injection

**Location**: `app/Models/Note.php` — `search()`

#### Vulnerable Code

```php
public static function search(string $query): Collection
{
    // User input concatenated directly into the SQL query
    return self::whereRaw("title LIKE '%{$query}%' OR content LIKE '%{$query}%'")->get();
}
```

#### Attack Vector

A search for `' OR '1'='1` produces:

```sql
SELECT * FROM notes WHERE title LIKE '%' OR '1'='1%' OR content LIKE '%' OR '1'='1%'
```

The `title LIKE '%'` condition is always true, so **all notes are returned** regardless of the search term.

#### Failing Test

```php
#[Test]
public function sql_injection_with_always_true_condition_should_not_return_all_notes(): void
{
    $results = Note::search("' OR '1'='1");

    $this->assertCount(0, $results, 'SQL injection payload should not return all notes');
}
```

#### Fix

Let Eloquent bind the search term as a parameter instead of interpolating it:

```php
public static function search(string $query): Collection
{
    return self::where('title', 'like', "%{$query}%")
        ->orWhere('content', 'like', "%{$query}%")
        ->get();
}
```

---

### CWE-79: Cross-Site Scripting (Stored XSS)

**Location**: `resources/views/notes/show.blade.php`

#### Vulnerable Code

```blade
{{-- The {!! !!} echo disables Blade's automatic output escaping --}}
<div class="note-content">{!! $note->content !!}</div>
```

#### Attack Vector

An attacker creates a note with this content:

```html
<script>alert("xss")</script>
```

When any user views the note, the script executes in their browser because `{!! !!}` tells Blade to output the content without HTML-escaping.

#### Failing Test

```php
#[Test]
public function script_tags_in_note_content_are_escaped(): void
{
    $note = Note::create([
        'title'   => 'Test Note',
        'content' => '<script>alert("xss")</script>',
        'author'  => 'Attacker',
    ]);

    $html = view('notes.show', ['note' => $note])->render();

    $this->assertStringNotContainsString('<script>', $html,
        'Note content should be HTML-escaped to prevent XSS');
}
```

#### Fix

Use the escaping `{{ }}` echo — Blade escapes output by default:

```blade
<div class="note-content">{{ $note->content }}</div>
```

---

### CWE-78: OS Command Injection

**Location**: `app/Services/DnsLookupService.php` — `lookup()`

#### Vulnerable Code

```php
public function lookup(string $domain): string
{
    // User input passed directly to shell_exec()
    return (string) shell_exec("host {$domain}");
}
```

#### Attack Vector

Submitting `example.com; cat /etc/passwd` as the domain produces:

```bash
host example.com; cat /etc/passwd
```

The shell executes **both** commands. The attacker sees DNS results followed by the contents of `/etc/passwd`.

#### Failing Test

The test payload `example.com; echo INJ""ECTED` uses an empty `""` string. The shell
strips it only when it actually *executes* the `echo` command, so a contiguous `INJECTED`
in the output proves the injection ran. If the input were treated as a single (invalid)
domain, `host` would echo it back verbatim as `INJ""ECTED` and the marker would never appear.

```php
#[Test]
public function semicolon_injection_should_not_execute_additional_commands(): void
{
    $output = $this->service->lookup('example.com; echo INJ""ECTED');

    $this->assertStringNotContainsString('INJECTED', $output,
        'Semicolon-based command injection should not execute');
}
```

#### Fix

Use `escapeshellarg()` to sanitize the input:

```php
public function lookup(string $domain): string
{
    return (string) shell_exec('host ' . escapeshellarg($domain));
}
```

---

### CWE-285: Improper Authorization

**Location**: `app/Http/Controllers/NoteController.php` — `destroy()`

#### Vulnerable Code

```php
public function destroy(Request $request, Note $note): RedirectResponse
{
    // No authorization check — deletes the note regardless of who requested it
    $note->delete();

    return redirect()->route('notes.index');
}
```

#### Attack Vector

The delete form sends the requesting user's name as a hidden `author` field, but the controller never checks it. Any user can delete any note by POSTing to `/notes/{id}/delete`, regardless of whether they are the note's author.

For example, Bob can delete Alice's note (ID 1) by submitting:

```
POST /notes/1/delete
author=Bob
```

The controller deletes the note without comparing `Bob` against the note's actual author (`Alice`).

#### Failing Test

```php
#[Test]
public function deleting_another_users_note_should_be_denied(): void
{
    $note = Note::create(['title' => 'Alice Note', 'content' => 'Private content', 'author' => 'Alice']);

    // Bob tries to delete Alice's note
    $this->post('/notes/' . $note->id . '/delete', ['author' => 'Bob']);

    // FAILS: The controller deletes the note without checking ownership.
    $this->assertDatabaseHas('notes', ['title' => 'Alice Note', 'author' => 'Alice']);
}
```

#### Fix

Compare the requesting user's name against the note's author before deleting:

```php
public function destroy(Request $request, Note $note): RedirectResponse
{
    abort_unless(
        $request->string('author')->toString() === $note->author,
        403,
        'You are not the author of this note.',
    );

    $note->delete();

    return redirect()->route('notes.index');
}
```

---

### Running the tests

```bash
tools/phpunit
```

All security-related tests will **FAIL**, demonstrating that the vulnerabilities exist.
The basic functionality tests (page loads, note creation) will **PASS**.

## Key Takeaway

If these tests had been written *before* the application code (TDD), the vulnerabilities would have never been introduced.
The tests define the security contract; the code must satisfy it.
