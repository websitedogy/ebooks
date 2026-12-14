<?php

namespace Tests\Feature;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_about_page_returns_the_application_shell(): void
    {
        $response = $this->get('/about');

        $response->assertStatus(200);
        $response->assertSee('id="app"', false);
    }

    public function test_book_catalog_and_slug_pages_return_the_application_shell(): void
    {
        Book::create([
            'title' => 'Example Title',
            'slug' => 'example-title',
            'author' => 'Example Author',
            'published_year' => 2026,
            'category' => 'Science',
            'content_type' => 'Book',
            'book_type' => 'authored',
            'description' => 'Example published book used to verify the book shell.',
            'publication_status' => 'published',
        ]);

        $this->get('/books')
            ->assertOk()
            ->assertSee('id="app"', false);

        $this->get('/books/example-title')
            ->assertOk()
            ->assertSee('id="app"', false);

        $this->get('/books/missing-example-title')
            ->assertNotFound();
    }

    public function test_submit_proposal_page_returns_the_application_shell(): void
    {
        $this->get('/submit-proposal')
            ->assertOk()
            ->assertSee('id="app"', false);
    }

    public function test_faqs_page_returns_the_application_shell(): void
    {
        $this->get('/faqs')
            ->assertOk()
            ->assertSee('id="app"', false);
    }

    public function test_policies_page_returns_the_application_shell(): void
    {
        $this->get('/policies')
            ->assertOk()
            ->assertSee('id="app"', false);
    }

    public function test_contact_page_returns_the_application_shell(): void
    {
        $this->get('/contact')
            ->assertOk()
            ->assertSee('id="app"', false);
    }
}
