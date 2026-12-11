<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * AUDIT FIX: categories are resolved with firstOrCreate(), so
     * this seeder no longer fatals if run standalone or if a
     * category is missing (the old code called ->id on a possibly
     * null model). Books are firstOrCreate()d by title, so the
     * seeder is re-runnable.
     */
    public function run(): void
    {
        $programming = Category::firstOrCreate(
            ['name' => 'Programming'],
            ['description' => 'Books about programming languages, frameworks and software engineering.']
        );
        $sciFi = Category::firstOrCreate(
            ['name' => 'Science Fiction'],
            ['description' => 'Science fiction novels and stories.']
        );
        $history = Category::firstOrCreate(
            ['name' => 'History'],
            ['description' => 'Books about world history and historical events.']
        );

        $books = [
            ['title' => 'Laravel Up & Running', 'author' => 'Matt Stauffer', 'price' => 39.99, 'category_id' => $programming->id],
            ['title' => 'Clean Code', 'author' => 'Robert C. Martin', 'price' => 45.50, 'category_id' => $programming->id],
            ['title' => 'PHP for Beginners', 'author' => 'John Doe', 'price' => 29.99, 'category_id' => $programming->id],
            ['title' => 'Dune', 'author' => 'Frank Herbert', 'price' => 24.99, 'category_id' => $sciFi->id],
            ['title' => 'Foundation', 'author' => 'Isaac Asimov', 'price' => 19.99, 'category_id' => $sciFi->id],
            ['title' => 'A Brief History of Time', 'author' => 'Stephen Hawking', 'price' => 34.00, 'category_id' => $history->id],
        ];

        foreach ($books as $book) {
            Book::firstOrCreate(
                ['title' => $book['title']],
                $book
            );
        }
    }
}
