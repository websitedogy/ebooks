<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookContributor;
use App\Models\BookMaterial;
use App\Models\BookMedia;
use App\Models\BookNode;
use App\Models\CategorySeo;
use App\Models\PublisherSetting;
use App\Models\SeoRedirect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EndToEndApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_public_pages_render_with_expected_status_seo_meta_and_schema(): void
    {
        $book = $this->createPublishedBookWithChapter();

        $staticPages = [
            '/' => 'RASA',
            '/about' => 'About',
            '/books' => 'Browse',
            '/categories' => 'Categories',
            '/authors' => 'Authors',
            '/submit-proposal' => 'Proposal',
            '/faqs' => 'Frequently Asked Questions',
            '/policies' => 'Policies',
            '/contact' => 'Contact',
        ];

        foreach ($staticPages as $uri => $expectedTitleFragment) {
            $response = $this->get($uri)->assertOk();
            $html = $response->getContent();
            $this->assertStringContainsString('id="app"', $html, "Missing #app root on {$uri}");
            $this->assertStringContainsString('<meta name="description"', $html, "Missing meta description on {$uri}");
            $this->assertStringContainsString('<link rel="canonical"', $html, "Missing canonical link on {$uri}");
            $this->assertStringContainsString('application/ld+json', $html, "Missing JSON-LD on {$uri}");
            $this->assertStringContainsString('<h1>', $html, "Missing SSR H1 on {$uri}");
            $this->assertStringContainsString($expectedTitleFragment, $html, "Missing expected heading/title fragment on {$uri}");
        }

        $this->get('/categories/science')
            ->assertOk()
            ->assertSee($book->title);

        $this->get('/authors/dr-elena-vance')
            ->assertOk()
            ->assertSee('Dr. Elena Vance')
            ->assertSee($book->title);

        $this->get('/books/'.$book->slug)
            ->assertOk()
            ->assertSee($book->title)
            ->assertSee('<meta name="citation_title"', false)
            ->assertSee('"@type":"Book"', false);

        $this->get('/books/'.$book->slug.'/read')
            ->assertOk()
            ->assertSee($book->title);

        $this->get('/books/'.$book->slug.'/chapters/chapter-one')
            ->assertOk()
            ->assertSee('Chapter One')
            ->assertSee('"@type":"Chapter"', false);
    }

    public function test_public_error_statuses_redirects_and_seo_endpoints_work_end_to_end(): void
    {
        $published = $this->createPublishedBookWithChapter('published-a2z', 'Science');
        Book::create([
            'title' => 'Draft Hidden Book',
            'slug' => 'draft-hidden-book',
            'author' => 'Hidden Author',
            'published_year' => 2026,
            'category' => 'Science',
            'content_type' => 'Book',
            'description' => 'Draft description.',
            'publication_status' => 'draft',
        ]);
        Book::create([
            'title' => 'Archived Book',
            'slug' => 'archived-book',
            'author' => 'Old Author',
            'published_year' => 2020,
            'category' => 'Science',
            'content_type' => 'Book',
            'description' => 'Archived description.',
            'publication_status' => 'archived',
        ]);

        // 404 & 410 handling
        $this->get('/nonexistent-route-a2z')->assertNotFound()->assertSee('noindex, nofollow');
        $this->get('/books/draft-hidden-book')->assertNotFound();
        $this->get('/books/missing-slug-a2z')->assertNotFound();
        $this->get('/books/missing-slug-a2z/read')->assertNotFound();
        $this->get('/books/archived-book')->assertStatus(410);
        $this->get('/categories/missing-category-a2z')->assertNotFound();
        $this->get('/authors/missing-author-a2z')->assertNotFound();

        // Trailing slash 301 redirect (tested directly against middleware because Laravel TestCase::get() trims trailing slashes)
        $trailingResponse = app(\App\Http\Middleware\EnforceSeoHostAndRedirects::class)->handle(
            \Illuminate\Http\Request::create('/about/', 'GET'),
            fn () => response('OK'),
        );
        $this->assertSame(301, $trailingResponse->getStatusCode());
        $this->assertStringEndsWith('/about', (string) $trailingResponse->headers->get('Location'));

        // Dynamic SeoRedirect 301 & 410
        SeoRedirect::create([
            'source_path' => '/legacy-book-url',
            'target_path' => '/books/'.$published->slug,
            'status_code' => 301,
            'is_active' => true,
        ]);
        SeoRedirect::create([
            'source_path' => '/removed-book-url',
            'target_path' => null,
            'status_code' => 410,
            'is_active' => true,
        ]);

        $this->get('/legacy-book-url')->assertStatus(301)->assertRedirect(url('/books/'.$published->slug));
        $this->get('/removed-book-url')->assertStatus(410);

        // Sitemaps
        $this->get('/sitemap.xml')->assertOk()->assertSee('/pages-sitemap.xml')->assertSee('/ebooks-sitemap.xml');
        $this->get('/sitemap_index.xml')->assertOk()->assertSee('<sitemapindex', false);
        $this->get('/pages-sitemap.xml')->assertOk()->assertSee('/about')->assertSee('/categories')->assertSee('/authors');
        $this->get('/ebooks-sitemap.xml')
            ->assertOk()
            ->assertSee($published->slug)
            ->assertSee('/books/'.$published->slug.'/chapters/chapter-one')
            ->assertDontSee('draft-hidden-book')
            ->assertDontSee('archived-book');
        $this->get('/categories-sitemap.xml')->assertOk()->assertSee('/categories/science');
        $this->get('/authors-sitemap.xml')->assertOk()->assertSee('/authors/dr-elena-vance');
    }

    public function test_public_json_apis_and_pagination_endpoints_work_end_to_end(): void
    {
        $book = $this->createPublishedBookWithChapter('api-e2e-book', 'History');

        $this->getJson('/api/books/latest')->assertOk()->assertJsonFragment(['slug' => 'api-e2e-book']);
        $this->getJson('/api/books/popular')->assertOk()->assertJsonFragment(['slug' => 'api-e2e-book']);
        $this->getJson('/api/books')->assertOk()->assertJsonFragment(['slug' => 'api-e2e-book']);
        $this->getJson('/api/books?type=Invalid')->assertStatus(422);
        $this->getJson('/api/books/api-e2e-book')
            ->assertOk()
            ->assertJsonPath('data.slug', 'api-e2e-book')
            ->assertJsonStructure(['data', 'related']);
        $this->getJson('/api/categories')->assertOk()->assertJsonFragment(['slug' => 'history']);
        $this->getJson('/api/categories/history')->assertOk()->assertJsonPath('data.category.slug', 'history');
        $this->getJson('/api/categories/does-not-exist')->assertNotFound();
        $this->getJson('/api/authors')->assertOk()->assertJsonFragment(['slug' => 'dr-elena-vance']);
        $this->getJson('/api/authors/dr-elena-vance')->assertOk()->assertJsonPath('data.slug', 'dr-elena-vance');
        $this->getJson('/api/authors/does-not-exist')->assertNotFound();

        // Reader APIs
        $this->getJson('/api/books/api-e2e-book/reader')->assertOk()->assertJsonPath('data.book.slug', 'api-e2e-book');
        $this->getJson('/api/books/api-e2e-book/reader/search?q=x')->assertStatus(422);
        $this->getJson('/api/books/api-e2e-book/reader/search?q=Chapter')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'chapter-one']);
    }

    public function test_downloads_citations_covers_and_materials_work_with_access_control(): void
    {
        Storage::fake('publishing_private');
        $book = $this->createPublishedBookWithChapter('download-e2e-book', 'Science');

        $coverPath = UploadedFile::fake()->image('cover.png', 160, 220)->store('book-covers/'.$book->id, 'publishing_private');
        $book->update(['cover_image' => $coverPath, 'cover_alt_text' => 'Cover art']);

        $materialPath = UploadedFile::fake()->create('appendix.pdf', 10, 'application/pdf')->store('books/'.$book->id.'/materials/appendix', 'publishing_private');
        $material = BookMaterial::create([
            'book_id' => $book->id,
            'category' => 'appendix',
            'title' => 'Appendix',
            'storage_path' => $materialPath,
            'mime_type' => 'application/pdf',
            'original_name' => 'appendix.pdf',
            'size_bytes' => 10240,
            'sort_order' => 1,
        ]);

        $this->get(route('books.cover', $book))->assertOk()->assertHeader('Content-Type', 'image/png');
        if (function_exists('imagewebp')) {
            $this->get(route('books.cover', ['book' => $book, 'format' => 'webp']))
                ->assertOk()
                ->assertHeader('Content-Type', 'image/webp');
        }

        $this->get('/books/download-e2e-book/download/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get('/books/download-e2e-book/download/epub')->assertOk()->assertHeader('Content-Type', 'application/epub+zip');
        $this->get('/books/download-e2e-book/citation/bibtex')->assertOk()->assertSee($book->title);
        $this->get('/books/download-e2e-book/citation/ris')->assertOk()->assertSee($book->title);
        $this->get(route('books.materials.download', ['slug' => $book->slug, 'material' => $material->id]))->assertOk();

        // When unpublished, public downloads/covers must return 404
        $book->update(['publication_status' => 'review']);
        $this->get(route('books.cover', $book))->assertNotFound();
        $this->get('/books/download-e2e-book/download/pdf')->assertNotFound();
        $this->get(route('books.materials.download', ['slug' => $book->slug, 'material' => $material->id]))->assertNotFound();
    }

    public function test_authentication_account_and_admin_workflow_buttons_work_end_to_end(): void
    {
        Storage::fake('publishing_private');

        // Guest protections
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/account')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('noindex, nofollow')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/register')->assertNotFound();

        // Google redirect when unconfigured redirects cleanly with status
        config()->set('services.google.client_id', '');
        config()->set('services.google.client_secret', '');
        $this->get('/auth/google/redirect')->assertRedirect('/')->assertSessionHas('status');

        // Google OAuth callback creates reader account & logs in
        config()->set('services.google.client_id', 'cid');
        config()->set('services.google.client_secret', 'csec');
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok-123']),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'sub-999',
                'email' => 'reader.e2e@example.test',
                'email_verified' => true,
                'name' => 'Reader E2E',
            ]),
        ]);

        $oauthRedirect = $this->get('/auth/google/redirect?redirect=/books');
        $oauthRedirect->assertRedirect();
        parse_str((string) parse_url($oauthRedirect->headers->get('Location'), PHP_URL_QUERY), $oauthParams);
        $this->get('/auth/google/callback?code=abc&state='.$oauthParams['state'])->assertRedirect('/books');
        $this->assertAuthenticated();

        // Reader can access /account and cannot access /admin
        $this->get('/account')->assertOk()->assertSee('My reading')->assertSee('noindex, nofollow');
        $this->get('/admin')->assertForbidden();
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        // Admin login and full publishing workflow buttons
        $admin = User::factory()->create([
            'username' => 'e2e-admin',
            'password' => 'StrongPass123!',
            'is_admin' => true,
        ]);

        $this->post('/login', ['login' => 'e2e-admin', 'password' => 'StrongPass123!'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk()->assertSee('Dashboard');
        $this->get('/admin/chapters')->assertOk();
        $this->get('/admin/publisher-settings')->assertOk();
        $this->get('/admin/books/create')->assertOk();

        // Update publisher settings
        $this->put('/admin/publisher-settings', [
            'publisher_name' => 'RASA Academic Press',
            'imprint_name' => 'RASA Ebooks',
            'publisher_website' => 'https://rasaedu.org',
            'ebook_portal' => 'https://www.ebooks.rasaedu.org',
            'country' => 'India',
            'doi_prefix' => '10.67511',
            'default_license' => 'CC BY 4.0',
            'citation_styles' => ['APA 7', 'MLA 9'],
            'export_formats' => ['bibtex', 'ris'],
        ])->assertRedirect();

        // Create book -> workflow -> edit details -> add chapter -> edit node -> preview -> review -> publish -> unpublish -> archive -> delete node
        $this->post('/admin/books', [
            'book_type' => 'authored',
            'title' => 'E2E Lifecycle Book',
            'slug' => 'e2e-lifecycle-book',
            'published_year' => 2026,
            'category' => 'Science',
            'doi' => '10.67511/e2e-lifecycle-book',
            'publication_status' => 'draft',
            'book_contributors' => [
                ['full_name' => 'Dr. Test Author', 'contributor_order' => 1, 'corresponding_author' => 1],
            ],
        ])->assertRedirect();

        $book = Book::where('slug', 'e2e-lifecycle-book')->firstOrFail();
        $this->get(route('admin.books.workflow', $book))->assertOk();
        $this->get(route('admin.books.details.edit', $book))->assertOk();
        $this->get(route('admin.books.materials.edit', $book))->assertOk();
        $this->get(route('admin.books.history', $book))->assertOk();

        // Add Chapter
        $this->post(route('admin.nodes.store', $book), [
            'title' => 'Introduction',
            'slug' => 'introduction',
            'content_html' => '<h2>Overview</h2><p>Initial body paragraph.</p>',
        ])->assertRedirect();

        $node = $book->nodes()->firstOrFail();
        $this->get(route('admin.nodes.edit', $node))->assertOk();

        // Upload editor image
        $this->postJson(route('admin.books.editor-images.store', $book), [
            'image' => UploadedFile::fake()->image('figure.png', 100, 100),
        ])->assertOk()->assertJsonStructure(['location']);

        // Update node
        $this->put(route('admin.nodes.update', $node), [
            'title' => 'Introduction Revised',
            'slug' => 'introduction',
            'sort_order' => 1,
            'content_html' => '<h2>Overview</h2><p>Updated body paragraph.</p>',
            'references_html' => '<p>Reference 1</p>',
        ])->assertRedirect();

        // Preview
        $this->get(route('admin.books.preview', $book))->assertOk()->assertSee('Updated body paragraph.');

        // Submit for review & publish
        $this->post(route('admin.books.submit-review', $book))->assertRedirect();
        $this->post(route('admin.books.publish', $book))->assertRedirect();
        $this->assertSame('published', $book->fresh()->publication_status);
        $this->get('/books/e2e-lifecycle-book')->assertOk()->assertSee('E2E Lifecycle Book');

        // Unpublish & archive
        $this->post(route('admin.books.unpublish', $book))->assertRedirect();
        $this->assertSame('review', $book->fresh()->publication_status);
        $this->post(route('admin.books.archive', $book))->assertRedirect();
        $this->assertSame('archived', $book->fresh()->publication_status);
        $this->get('/books/e2e-lifecycle-book')->assertStatus(410);

        // Delete node
        $this->delete(route('admin.nodes.delete', $node))->assertRedirect();
        $this->assertDatabaseMissing('book_nodes', ['id' => $node->id]);
    }

    public function test_admin_seo_categories_route_works(): void
    {
        $this->createPublishedBookWithChapter('cat-seo-book', 'Science');
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->get('/admin/seo/categories')->assertOk()->assertSee('Science');

        $this->actingAs($admin)->put('/admin/seo/categories', [
            'name' => 'Science',
            'slug' => 'science',
            'seo_title' => 'Science Research eBooks | Custom SEO',
            'meta_description' => 'Custom SEO description for the Science category.',
            'meta_robots' => 'index, follow',
        ])->assertRedirect('/admin/seo/categories')->assertSessionHasNoErrors();

        $this->get('/categories/science')
            ->assertOk()
            ->assertSee('Science Research eBooks | Custom SEO');
    }

    public function test_public_book_and_author_pages_expose_contributor_contact_metadata(): void
    {
        $book = $this->createPublishedBookWithChapter('privacy-check-book', 'Science');

        $this->get('/books/'.$book->slug)
            ->assertOk()
            ->assertSee('elena.private@example.test');

        $this->get('/authors/dr-elena-vance')
            ->assertOk()
            ->assertSee('Dr. Elena Vance');

        $this->getJson('/api/categories/science')
            ->assertOk()
            ->assertJsonPath('data.books.0.author_profiles.0.email', 'elena.private@example.test');
    }

    private function createPublishedBookWithChapter(string $slug = 'e2e-test-book', string $category = 'Science'): Book
    {
        $book = Book::create([
            'title' => 'Enterprise Testing Monograph',
            'slug' => $slug,
            'author' => 'Dr. Elena Vance',
            'published_year' => 2026,
            'category' => $category,
            'content_type' => 'Book',
            'book_type' => 'authored',
            'description' => 'A comprehensive scholarly monograph used for end-to-end verification.',
            'isbn' => '978-1-23456-789-0',
            'doi' => '10.67511/'.$slug,
            'publication_status' => 'published',
            'is_featured' => true,
        ]);

        BookContributor::create([
            'book_id' => $book->id,
            'role' => 'author',
            'full_name' => 'Dr. Elena Vance',
            'institution' => 'RASA Institute',
            'email' => 'elena.private@example.test',
            'orcid_id' => '0000-0002-1825-0097',
            'contributor_order' => 1,
            'corresponding_author' => true,
        ]);

        BookNode::create([
            'book_id' => $book->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'node_type' => 'chapter',
            'sort_order' => 1,
            'depth' => 1,
            'content_html' => '<h2>Section 1</h2><p>Published chapter content.</p>',
        ]);

        return $book;
    }
}
