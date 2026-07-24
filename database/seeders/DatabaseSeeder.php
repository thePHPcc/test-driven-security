<?php declare(strict_types=1);
namespace Database\Seeders;

use App\Models\Note;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Note::create([
            'title'   => 'Welcome to NoteHub',
            'content' => 'This is a demo application. Create your own notes using the form above.',
            'author'  => 'Admin',
        ]);

        Note::create([
            'title'   => 'Grocery List',
            'content' => 'Buy milk and eggs',
            'author'  => 'Alice',
        ]);

        Note::create([
            'title'   => 'Meeting Notes',
            'content' => 'Discuss project timeline',
            'author'  => 'Bob',
        ]);
    }
}
