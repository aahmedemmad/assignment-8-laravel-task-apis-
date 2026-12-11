<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * AUDIT FIX: firstOrCreate() makes the seeder re-runnable —
     * a second `php artisan db:seed` used to fail on the unique
     * `name` constraint.
     */
    public function run(): void
    {
        Category::firstOrCreate(
            ['name' => 'Programming'],
            ['description' => 'Books about programming languages, frameworks and software engineering.']
        );

        Category::firstOrCreate(
            ['name' => 'Science Fiction'],
            ['description' => 'Science fiction novels and stories.']
        );

        Category::firstOrCreate(
            ['name' => 'History'],
            ['description' => 'Books about world history and historical events.']
        );
    }
}
