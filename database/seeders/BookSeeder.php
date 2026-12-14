<?php

namespace Database\Seeders;

use App\Models\Book;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $books = [
            [
                'title' => 'The Shape of Shared Memory',
                'slug' => 'shape-of-shared-memory',
                'author' => 'Mara Ellison',
                'published_year' => 2024,
                'category' => 'History',
                'content_type' => 'Book',
                'description' => 'An intimate study of how communities preserve, revise, and pass down the stories that make a history their own.',
                'cover_color' => 'terracotta',
                'is_featured' => true,
            ],
            [
                'title' => 'Field Notes from a Changing Earth',
                'slug' => 'field-notes-changing-earth',
                'author' => 'Daniel Okafor',
                'published_year' => 2023,
                'category' => 'Science',
                'content_type' => 'Book',
                'description' => 'A field-led introduction to the people and ecosystems adapting to a rapidly changing climate.',
                'cover_color' => 'forest',
                'is_featured' => true,
            ],
            [
                'title' => 'The Art of the Everyday City',
                'slug' => 'art-of-everyday-city',
                'author' => 'Leonie Park',
                'published_year' => 2022,
                'category' => 'Art & Architecture',
                'content_type' => 'Book',
                'description' => 'What street corners, public squares, and ordinary buildings reveal about the lives of a city.',
                'cover_color' => 'ochre',
                'is_featured' => true,
            ],
            [
                'title' => 'Language, Place, and Belonging',
                'slug' => 'language-place-belonging',
                'author' => 'Asha Menon',
                'published_year' => 2024,
                'category' => 'Literature',
                'content_type' => 'Journal',
                'description' => 'New essays on language, migration, and the many ways people make a place feel like home.',
                'cover_color' => 'plum',
                'is_featured' => true,
            ],
            [
                'title' => 'A Brief Atlas of Public Health',
                'slug' => 'brief-atlas-public-health',
                'author' => 'Samuel Reyes',
                'published_year' => 2021,
                'category' => 'Social Sciences',
                'content_type' => 'Book',
                'description' => 'A clear, visual guide to the ideas and institutions that shape public health around the world.',
                'cover_color' => 'blue',
                'is_featured' => false,
            ],
            [
                'title' => 'Patterns in the Natural World',
                'slug' => 'patterns-natural-world',
                'author' => 'Nina Laurent',
                'published_year' => 2020,
                'category' => 'Science',
                'content_type' => 'Journal',
                'description' => 'Interdisciplinary research on the patterns that connect living systems, from cells to landscapes.',
                'cover_color' => 'sage',
                'is_featured' => false,
            ],
            [
                'title' => 'Reading the Modern Archive',
                'slug' => 'reading-modern-archive',
                'author' => 'Elliot Greene',
                'published_year' => 2023,
                'category' => 'History',
                'content_type' => 'Book',
                'description' => 'A practical and thoughtful introduction to working with the records of the recent past.',
                'cover_color' => 'slate',
                'is_featured' => false,
            ],
            [
                'title' => 'Designing for the Common Good',
                'slug' => 'designing-common-good',
                'author' => 'Priya Iyer',
                'published_year' => 2022,
                'category' => 'Art & Architecture',
                'content_type' => 'Journal',
                'description' => 'Case studies in architecture and design that put access, care, and public life first.',
                'cover_color' => 'rose',
                'is_featured' => false,
            ],
        ];

        foreach ($books as $book) {
            Book::updateOrCreate(['slug' => $book['slug']], $book);
        }
    }
}
