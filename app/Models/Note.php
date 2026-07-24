<?php declare(strict_types=1);
namespace App\Models;

use Database\Factories\NoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'content', 'author'])]
class Note extends Model
{
    /** @use HasFactory<NoteFactory> */
    use HasFactory;

    /**
     * Search notes by keyword.
     *
     * VULNERABLE: The search term is interpolated directly into the SQL
     * string instead of being passed as a bound parameter (CWE-89).
     *
     * @return Collection<int, self>
     */
    public static function search(string $query): Collection
    {
        // VULNERABLE: user input concatenated directly into the SQL query
        return self::whereRaw("title LIKE '%{$query}%' OR content LIKE '%{$query}%'")->get();
    }
}
