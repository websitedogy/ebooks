<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookContributor;
use App\Models\BookMedia;
use App\Models\BookNode;
use App\Models\BookNodeRevision;
use App\Models\BookReadingProgress;
use App\Models\PublisherSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublishingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_or_unpublished_books_are_not_exposed_in_public_catalog_or_reader_apis(): void
    {
        Book::create($this->bookAttributes('published-title', 'published'));
        Book::create($this->bookAttributes('draft-title', 'review'));

        $this->getJson('/api/books')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonMissingPath('data.0.source_document_path');

        $this->getJson('/api/books/draft-title')->assertNotFound();
        $this->getJson('/api/books/draft-title/reader')->assertNotFound();
    }

    public function test_long_book_code_is_valid_and_used_to_build_legacy_chapter_urls(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        $initialBookCode = str_repeat('long-book-code-', 20).'inclusive-development';
        $this->post(route('admin.books.store'), [
            'title' => 'The Future of Human Civilization',
            'slug' => $initialBookCode,
            'book_type' => 'authored',
            'published_year' => 2026,
            'category' => 'Social Sciences',
            'book_contributors' => [
                ['full_name' => 'A. Researcher', 'contributor_order' => 1],
            ],
        ])->assertRedirect();

        $book = Book::where('slug', $initialBookCode)->firstOrFail();
        $this->get(route('admin.books.details.edit', $book))
            ->assertOk()
            ->assertDontSee('id="edit-slug" name="slug" value="'.$initialBookCode.'" required maxlength=', false)
            ->assertSee($initialBookCode.'.01');
        $bookCode = $initialBookCode.'-updated';
        $this->put(route('admin.books.update', $book), [
            'title' => 'The Future of Human Civilization',
            'slug' => $bookCode,
            'book_type' => 'authored',
            'published_year' => 2026,
            'category' => 'Social Sciences',
            'book_contributors' => [
                ['full_name' => 'A. Researcher', 'contributor_order' => 1],
            ],
        ])->assertRedirect(route('admin.books.details.edit', $book));

        $this->post(route('admin.nodes.store', $book), [
            'title' => 'Introduction',
            'content_html' => '<p>Chapter content.</p>',
        ])->assertRedirect();

        $book->update(['publication_status' => 'published']);
        $this->assertSame($bookCode.'.01', $book->nodes()->firstOrFail()->slug);
        $this->get('/chapter-view.php?'.$bookCode.'.01')
            ->assertOk()
            ->assertSee('Chapter content.');
    }

    public function test_admin_login_does_not_offer_google_sign_in(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Administrator Sign In')
            ->assertDontSee('Continue with Google');
    }

    public function test_my_reading_link_is_not_shown_in_the_authenticated_header(): void
    {
        $reader = User::factory()->create();

        $this->actingAs($reader)
            ->get(route('account'))
            ->assertOk()
            ->assertDontSee('href="'.route('account').'"', false);
    }

    public function test_admin_can_save_an_orcid_profile_link_and_public_author_names_link_to_orcid(): void
    {
        Storage::fake('publishing_private');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        $this->get(route('admin.books.create'))
            ->assertOk()
            ->assertSee('ORCID iD or profile link')
            ->assertSee('https://orcid.org/0000-0000-0000-0000');

        $orcidId = '0000-0002-1825-0097';
        $this->post(route('admin.books.store'), [
            'title' => 'ORCID Author Book',
            'author' => 'ORCID Author',
            'published_year' => 2026,
            'category' => 'Science',
            'book_contributors' => [
                [
                    'full_name' => 'ORCID Author',
                    'contributor_order' => 1,
                    'orcid_id' => 'https://orcid.org/'.$orcidId,
                ],
            ],
        ])->assertRedirect();

        $book = Book::where('slug', '101')->firstOrFail();
        $this->assertDatabaseHas('book_contributors', [
            'book_id' => $book->id,
            'full_name' => 'ORCID Author',
            'orcid_id' => $orcidId,
        ]);

        $book->update(['publication_status' => 'published']);
        $this->get(route('books.show', ['slug' => $book->slug]))
            ->assertOk()
            ->assertSee('href="https://orcid.org/'.$orcidId.'"', false)
            ->assertSee('ORCID Author');
        $this->get(route('authors.index'))
            ->assertOk()
            ->assertSee('href="https://orcid.org/'.$orcidId.'"', false);

        $this->post(route('admin.books.store'), [
            'title' => 'Invalid ORCID Link Book',
            'author' => 'Another Author',
            'published_year' => 2026,
            'category' => 'Science',
            'book_contributors' => [
                [
                    'full_name' => 'Another Author',
                    'contributor_order' => 1,
                    'orcid_id' => 'https://example.com/0000-0002-1825-0097',
                ],
            ],
        ])->assertSessionHasErrors(['book_contributors.0.orcid_id']);
    }

    public function test_reader_uses_google_sign_in_without_register_or_admin_privileges(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Reader Example',
            'email' => 'reader@example.test',
            'password' => 'SecurePassword123',
            'password_confirmation' => 'SecurePassword123',
        ])->assertNotFound();

        $existingReader = User::factory()->create(['email' => 'existing-reader@example.test']);
        $this->post('/login', [
            'login' => $existingReader->email,
            'password' => 'password',
        ])->assertSessionHasErrors(['login']);
        $this->assertGuest();

        config()->set('services.google.client_id', 'test-google-client-id');
        config()->set('services.google.client_secret', 'test-google-client-secret');

        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'test-google-client-id',
                'iss' => 'https://accounts.google.com',
                'email_verified' => 'true',
                'exp' => time() + 3600,
                'sub' => 'google-user-123',
                'email' => 'reader@example.test',
                'name' => 'Google Reader',
                'picture' => 'https://lh3.googleusercontent.com/a/avatar',
            ]),
        ]);

        $this->postJson(route('auth.google.one_tap'), [
            'credential' => 'fake-id-token',
            'is_admin' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.authenticated', true)
            ->assertJsonPath('data.user.email', 'reader@example.test')
            ->assertJsonPath('data.user.is_admin', false);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'reader@example.test',
            'google_id' => 'google-user-123',
            'is_admin' => false,
        ]);
    }

    public function test_admin_creates_book_details_then_edits_chapters_before_publication(): void
    {
        Storage::fake('publishing_private');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        $this->get(route('admin.books.create'))
            ->assertOk()
            ->assertSee('Book Title')
            ->assertDontSee('name="front_matter[title_page]"', false)
            ->assertSee('Book Cover Image')
            ->assertDontSee('Word manuscript')
            ->assertDontSee('source_document');

        $this->post(route('admin.books.store'), [
            'title' => 'Journal Upload Attempt',
            'author' => 'A. Researcher',
            'published_year' => 2026,
            'category' => 'History',
            'content_type' => 'Journal',
        ])->assertSessionHasErrors(['content_type']);
        $this->assertDatabaseMissing('books', ['title' => 'Journal Upload Attempt']);

        $this->post(route('admin.books.store'), [
            'title' => 'Book Without Cover Description',
            'author' => 'A. Researcher',
            'published_year' => 2026,
            'category' => 'History',
            'cover_image' => UploadedFile::fake()->image('missing-alt.png', 100, 150),
        ])->assertSessionHasErrors(['cover_alt_text']);
        $this->assertDatabaseMissing('books', ['title' => 'Book Without Cover Description']);

        $aboutBookText = 'This book examines the future of human civilization through inclusive development.';
        $response = $this->post(route('admin.books.store'), [
            'title' => 'A Research Book',
            'subtitle' => 'Research Book Subtitle',
            'subtitle_color' => '#A855F7',
            'author' => 'A. Researcher',
            'published_year' => 2026,
            'category' => 'History',
            'about_book' => $aboutBookText,
            'isbn' => '978-1-23456-789-0',
            'doi' => '10.67511/research-book',
            'cover_alt_text' => 'A blue cover with a white open-book illustration',
            'cover_image' => UploadedFile::fake()->image('research-cover.png', 100, 150),
        ]);

        $book = Book::where('slug', '101')->firstOrFail();
        $response->assertRedirect(route('admin.books.workflow', $book));
        $this->assertSame('review', $book->fresh()->publication_status);
        $this->assertSame('A blue cover with a white open-book illustration', $book->fresh()->cover_alt_text);
        $this->assertSame('Book', $book->fresh()->content_type);
        $this->assertSame('', $book->fresh()->description);
        $this->assertSame($aboutBookText, $book->fresh()->about_book);
        $this->assertSame('#A855F7', $book->fresh()->subtitle_color);
        $this->assertNull($book->fresh()->source_document_path);
        $this->get(route('admin.books.details.edit', $book))
            ->assertOk()
            ->assertSee('name="about_book"', false)
            ->assertSee($aboutBookText);
        $updatedAboutBookText = 'This updated overview is managed in the admin book details.';
        $this->put(route('admin.books.update', $book), [
            'title' => $book->title,
            'author' => $book->author,
            'book_type' => $book->book_type,
            'published_year' => $book->published_year,
            'category' => $book->category,
            'about_book' => $updatedAboutBookText,
            'subtitle_color' => '#C2410C',
        ])->assertRedirect(route('admin.books.details.edit', $book));
        $this->assertSame($updatedAboutBookText, $book->fresh()->about_book);
        $this->assertSame('#C2410C', $book->fresh()->subtitle_color);
        $this->put(route('admin.books.update', $book), [
            'title' => $book->title,
            'author' => $book->author,
            'book_type' => $book->book_type,
            'published_year' => $book->published_year,
            'category' => $book->category,
            'about_book' => $updatedAboutBookText,
            'subtitle_color' => null,
        ])->assertRedirect(route('admin.books.details.edit', $book));
        $this->assertNull($book->fresh()->subtitle_color);
        $this->assertStringStartsWith('book-covers/'.$book->id.'/', $book->fresh()->cover_image);
        Storage::disk('publishing_private')->assertExists($book->fresh()->cover_image);
        $this->assertDatabaseMissing('book_processing_runs', ['book_id' => $book->id]);
        $this->get(route('books.cover', $book))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->getJson('/api/books/101')->assertNotFound();
        $this->get(route('admin.chapters.index', ['book_id' => $book->id]))
            ->assertOk()
            ->assertSee('Add Chapters')
            ->assertSee('A Research Book')
            ->assertSee('Add Chapter 1');
        $this->get(route('admin.books.workflow', $book))
            ->assertOk()
            ->assertSee('STEP 1')
            ->assertSee('Preliminary Pages & Book Files')
            ->assertSee('Chapters & Content')
            ->assertSee(route('admin.books.details.edit', $book), false)
            ->assertSee(route('admin.books.materials.edit', $book), false);
        $this->get(route('admin.books.details.edit', $book))
            ->assertOk()
            ->assertSee('Book Details and Contributors')
            ->assertDontSee('name="front_matter[title_page]"', false);
        $this->get(route('admin.books.materials.edit', $book))
            ->assertOk()
            ->assertSee('Preliminary PDF — '.$book->title)
            ->assertSee('3. Bibliography')
            ->assertSee('separately')
            ->assertSee('Save Preliminary Pages & Book Files')
            ->assertDontSee('name="front_matter[title_page]"', false)
            ->assertDontSee('name="book_type"', false);
        $this->get(route('admin.books.edit', $book))
            ->assertOk()
            ->assertSee('Book Outline')
            ->assertSee('+ Add Chapter 1')
            ->assertDontSee('name="front_matter[title_page]"', false)
            ->assertDontSee('Book Details and Contributors');
        $this->get(route('admin.nodes.create', $book))
            ->assertOk()
            ->assertSee('Will be added as Chapter 1')
            ->assertSee('Add Under')
            ->assertSee('Where this item should go')
            ->assertSee('Leave content blank for a heading-only entry')
            ->assertSee('Body content below this heading')
            ->assertSee('name="references_html"', false)
            ->assertSee('Chapter References')
            ->assertSee('Chapter authors and DOI inherit from the authored book.')
            ->assertSee('Publication Date')
            ->assertSee('Upload DOC or DOCX')
            ->assertSee('name="chapter_document"', false)
            ->assertDontSee('name="front_matter[title_page]"', false)
            ->assertDontSee('Book Details and Contributors')
            ->assertDontSee('Upload chapter PDF');

        $this->post(route('admin.nodes.store', $book), [
            'title' => 'Invalid PDF chapter',
            'chapter_document' => UploadedFile::fake()->createWithContent('chapter.pdf', "%PDF-1.4\nNot a Word document"),
        ])->assertSessionHasErrors(['chapter_document']);
        $this->assertDatabaseMissing('book_nodes', ['book_id' => $book->id, 'title' => 'Invalid PDF chapter']);

        $chapterResponse = $this->post(route('admin.nodes.store', $book), [
            'title' => 'Chapter One',
            'content_html' => '<p>Chapter introduction.</p>',
            'references_html' => '<p>Chapter source</p>',
            'chapter_document' => UploadedFile::fake()->create('chapter-one.docx', 10),
        ]);
        $root = $book->nodes()->where('title', 'Chapter One')->firstOrFail();
        $chapterResponse->assertRedirect(route('admin.books.edit', $book));
        $this->get(route('admin.nodes.create', ['book' => $book->id, 'parent_id' => $root->id]))
            ->assertOk()
            ->assertSee('<option value="'.$root->id.'" data-depth="1"', false)
            ->assertSee('Chapter 1: Chapter One')
            ->assertSee('Body content below this heading');
        $chapterDocument = BookMedia::where('book_node_id', $root->id)
            ->whereIn('mime_type', BookMedia::WORD_DOCUMENT_MIME_TYPES)
            ->firstOrFail();
        Storage::disk('publishing_private')->assertExists($chapterDocument->storage_path);
        $chapterDocumentUrl = route('books.media', ['slug' => $book->slug, 'media' => $chapterDocument->id], false);
        $reader = User::factory()->create();
        $this->actingAs($reader)->get($chapterDocumentUrl)->assertNotFound();
        $this->actingAs($admin);
        $this->assertSame(1, $root->depth);
        $this->assertStringContainsString('Chapter source', (string) $root->references_html);
        $this->assertNull($root->citation_author);
        $this->assertNull($root->citation_doi);
        $this->get(route('admin.books.edit', $book))
            ->assertOk()
            ->assertSee('Chapter 1:')
            ->assertSee('Chapter One')
            ->assertSee('+ Add Topic');
        $this->get(route('admin.books.history', $book))
            ->assertOk()
            ->assertSee('Hierarchical outline headings')
            ->assertSee('href="'.route('admin.nodes.edit', $root).'"', false);
        $this->get(route('admin.nodes.edit', $root))
            ->assertOk()
            ->assertSee('Edit Chapter')
            ->assertSee('Chapter One')
            ->assertSee('name="content_html"', false)
            ->assertSee('data-rich-text-editor', false)
            ->assertSee('Chapter authors and DOI inherit from this authored book.')
            ->assertSee('Current document:');

        $titleResponse = $this->post(route('admin.nodes.store', $book), [
            'parent_id' => $root->id,
            'title' => 'Introduction',
            'content_html' => '<p>Section text.</p>',
        ]);
        $titleResponse->assertRedirect(route('admin.books.edit', $book));
        $introduction = $book->nodes()->where('title', 'Introduction')->firstOrFail();
        $this->assertDatabaseHas('book_nodes', [
            'book_id' => $book->id,
            'parent_id' => $root->id,
            'title' => 'Introduction',
            'depth' => 2,
            'content_html' => '<p>Section text.</p>',
        ]);
        $outlineHtml = $this->get(route('admin.books.edit', $book))->assertOk()->getContent();
        $this->assertMatchesRegularExpression(
            '/<span class="muted" style="margin-right:6px">1\.<\/span>\s*Introduction/',
            $outlineHtml,
        );
        $this->post(route('admin.nodes.store', $book), [
            'parent_id' => $root->id,
            'title' => 'Policy Framework',
            'content_html' => '<p>Policy-specific content.</p>',
        ])->assertRedirect(route('admin.books.edit', $book));
        $policyFramework = $book->nodes()->where('title', 'Policy Framework')->firstOrFail();

        $this->post(route('admin.nodes.store', $book), [
            'parent_id' => $introduction->id,
            'title' => 'Local Governance',
            'content_html' => '<p>Local governance details.</p>',
        ])->assertRedirect(route('admin.books.edit', $book));
        $localGovernance = $book->nodes()->where('title', 'Local Governance')->firstOrFail();

        $this->post(route('admin.nodes.store', $book), [
            'parent_id' => $introduction->id,
            'title' => 'Public Services',
            'content_html' => '<p>Public services details.</p>',
        ])->assertRedirect(route('admin.books.edit', $book));
        $this->get(route('admin.nodes.create', ['book' => $book->id, 'parent_id' => $introduction->id]))
            ->assertOk()
            ->assertSee('<option value="'.$introduction->id.'" data-depth="2"', false);

        $this->post(route('admin.nodes.store', $book), [
            'parent_id' => $localGovernance->id,
            'title' => 'Municipal Budgets',
            'content_html' => '<p>Level 4 content.</p>',
        ])->assertRedirect(route('admin.books.edit', $book));
        $municipalBudgets = $book->nodes()->where('title', 'Municipal Budgets')->firstOrFail();

        $this->post(route('admin.nodes.store', $book), [
            'parent_id' => $municipalBudgets->id,
            'title' => 'Ward Grants',
            'content_html' => '<p>Level 5 content.</p>',
        ])->assertRedirect(route('admin.books.edit', $book));
        $wardGrants = $book->nodes()->where('title', 'Ward Grants')->firstOrFail();

        // Scoped Add Under: opening Add under 1.1.1 (Local Governance) only shows its direct parent chain, not unrelated branches/children.
        $this->get(route('admin.nodes.create', ['book' => $book->id, 'parent_id' => $localGovernance->id]))
            ->assertOk()
            ->assertSee('1.1.1. Local Governance → adds Sub-topic 1.1.1.2')
            ->assertSee('1.1. Introduction → adds Sub-topic 1.1.3')
            ->assertSee('Chapter 1: Chapter One → adds Topic 1.3')
            ->assertDontSee('Public Services')
            ->assertDontSee('Ward Grants → adds');

        $this->get(route('admin.nodes.create', $book))
            ->assertOk()
            ->assertSee('1.1. Introduction')
            ->assertSee('Policy Framework')
            ->assertSee('Local Governance')
            ->assertSee('Public Services')
            ->assertSee('1.1.1.1. Municipal Budgets')
            ->assertSee('1.1.1.1.1. Ward Grants');

        $this->put(route('admin.nodes.update', $root), [
            'title' => 'Chapter One',
            'sort_order' => 1,
            'content_html' => '<p>Safe <strong>text</strong></p><script>alert(1)</script><img src="javascript:alert(1)" alt="Unsafe image" onerror="run()">',
            'chapter_document' => UploadedFile::fake()->create('chapter-one-updated.doc', 12),
        ])->assertRedirect(route('admin.nodes.edit', $root));
        $updatedDocument = $chapterDocument->fresh();
        $this->assertNotSame($chapterDocument->storage_path, $updatedDocument->storage_path);
        Storage::disk('publishing_private')->assertMissing($chapterDocument->storage_path);
        Storage::disk('publishing_private')->assertExists($updatedDocument->storage_path);
        $this->assertSame(1, BookMedia::where('book_node_id', $root->id)->whereIn('mime_type', BookMedia::WORD_DOCUMENT_MIME_TYPES)->count());
        $sanitizedContent = $root->fresh()->content_html;
        $this->assertStringContainsString('<strong>text</strong>', $sanitizedContent);
        $this->assertStringNotContainsString('<script', $sanitizedContent);
        $this->assertStringNotContainsString('javascript:', $sanitizedContent);
        $this->assertSame('review', $book->fresh()->publication_status);
        $this->getJson('/api/books/101')->assertNotFound();

        $this->post(route('admin.books.publish', $book))->assertRedirect();
        $this->get('/book-view.php?101')->assertOk()->assertSee('A Research Book');
        $this->get('/chapter-view.php?101.01')->assertOk()->assertSee('Chapter One');
        $this->getJson('/api/books/101')
            ->assertOk()
            ->assertJsonPath('data.outline_nodes.0.slug', '101.01')
            ->assertJsonPath('data.outline_nodes.0.index_number', '1')
            ->assertJsonPath('data.outline_nodes.0.children.0.index_number', '1.1')
            ->assertJsonPath('data.outline_nodes.0.children.0.children.0.index_number', '1.1.1');
        $this->getJson('/api/books/101/reader')
            ->assertOk()
            ->assertJsonPath('data.nodes.0.slug', '101.01')
            ->assertJsonPath('data.nodes.0.index_number', '1')
            ->assertJsonPath('data.nodes.0.children.0.index_number', '1.1')
            ->assertJsonPath('data.nodes.0.children.0.children.0.index_number', '1.1.1')
            ->assertJsonPath('data.nodes.0.children.0.children.0.children.0.index_number', '1.1.1.1')
            ->assertJsonPath('data.nodes.0.children.0.children.0.children.0.children.0.index_number', '1.1.1.1.1');
        $this->getJson('/api/books/101/reader/nodes/'.$wardGrants->id)
            ->assertOk()
            ->assertJsonPath('data.depth', 5)
            ->assertJsonPath('data.index_number', '1.1.1.1.1');
        $this->getJson('/api/books/101')
            ->assertOk()
            ->assertJsonMissingPath('data.source_document_path')
            ->assertJsonPath('data.about_book', $updatedAboutBookText)
            ->assertJsonPath('data.cover_image', route('books.cover', $book));
        $this->getJson('/api/books/101/reader')
            ->assertOk()
            ->assertJsonPath('data.nodes.0.title', 'Chapter One')
            ->assertJsonPath('data.nodes.0.children.0.title', 'Introduction')
            ->assertJsonPath('data.nodes.0.children.1.title', 'Policy Framework')
            ->assertJsonPath('data.nodes.0.children.0.children.0.title', 'Local Governance')
            ->assertJsonPath('data.nodes.0.children.0.children.1.title', 'Public Services');
        $this->getJson('/api/books/101/reader/nodes/'.$introduction->id)
            ->assertOk()
            ->assertJsonPath('data.content_html', '<p>Section text.</p>');
        $this->getJson('/api/books/101/reader/nodes/'.$policyFramework->id)
            ->assertOk()
            ->assertJsonPath('data.content_html', '<p>Policy-specific content.</p>');
        $this->getJson('/api/books/101/reader/nodes/'.$localGovernance->id)
            ->assertOk()
            ->assertJsonPath('data.content_html', '<p>Local governance details.</p>');
        $this->getJson('/api/books/101/reader/nodes/'.$root->id)
            ->assertOk()
            ->assertJsonPath('data.content_html', $sanitizedContent)
            ->assertJsonPath('data.citation_doi', '10.67511/research-book')
            ->assertJsonPath('data.citation_author', 'A. Researcher')
            ->assertJsonPath('data.citation_pdf_url', route('books.download', [
                'slug' => $book->slug,
                'format' => 'pdf',
            ], false))
            ->assertJsonPath('data.chapter_document_url', $chapterDocumentUrl)
            ->assertJsonPath('data.chapter_document_name', 'chapter-one-updated.doc');
        $this->actingAs($reader)->get($chapterDocumentUrl)
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=chapter-one-updated.doc');
    }

    public function test_outline_numbering_is_generated_from_sibling_order_and_recalculates(): void
    {
        $book = Book::create($this->bookAttributes('automatic-outline', 'review'));
        $firstChapter = BookNode::create([
            'book_id' => $book->id,
            'title' => 'First chapter',
            'slug' => 'first-chapter',
            'node_type' => 'chapter',
            'sort_order' => 10,
            'depth' => 1,
            'chapter_number' => 8,
        ]);
        $secondChapter = BookNode::create([
            'book_id' => $book->id,
            'title' => 'Second chapter',
            'slug' => 'second-chapter',
            'node_type' => 'chapter',
            'sort_order' => 20,
            'depth' => 1,
            'chapter_number' => 4,
        ]);
        $section = BookNode::create([
            'book_id' => $book->id,
            'parent_id' => $secondChapter->id,
            'title' => 'Background',
            'slug' => 'background',
            'node_type' => 'section',
            'sort_order' => 10,
            'depth' => 2,
        ]);
        $subsection = BookNode::create([
            'book_id' => $book->id,
            'parent_id' => $section->id,
            'title' => 'History',
            'slug' => 'history',
            'node_type' => 'subsection',
            'sort_order' => 10,
            'depth' => 3,
        ]);

        $indexes = $book->nodeIndexMap();
        $this->assertSame('1', $indexes[$firstChapter->id]);
        $this->assertSame('2', $indexes[$secondChapter->id]);
        $this->assertSame('2.1', $indexes[$section->id]);
        $this->assertSame('2.1.1', $indexes[$subsection->id]);

        $secondChapter->update(['sort_order' => 5]);
        $indexes = $book->nodeIndexMap();
        $this->assertSame('1', $indexes[$secondChapter->id]);
        $this->assertSame('1.1', $indexes[$section->id]);
        $this->assertSame('1.1.1', $indexes[$subsection->id]);
        $this->assertSame('2', $indexes[$firstChapter->id]);

        $secondChapter->delete();
        $this->assertSame('1', $book->nodeIndexMap()[$firstChapter->id]);
    }

    public function test_admin_outline_filters_by_chapter_and_shows_siblings_in_descending_order(): void
    {
        $admin = User::factory()->create(['name' => 'Outline Admin', 'username' => 'outline-admin']);
        $admin->forceFill(['is_admin' => true])->save();
        $book = Book::create($this->bookAttributes('filtered-outline', 'review'));
        $firstChapter = BookNode::create([
            'book_id' => $book->id,
            'title' => 'First chapter',
            'slug' => 'first-chapter',
            'node_type' => 'chapter',
            'sort_order' => 10,
            'depth' => 1,
        ]);
        $secondChapter = BookNode::create([
            'book_id' => $book->id,
            'title' => 'Second chapter',
            'slug' => 'second-chapter',
            'node_type' => 'chapter',
            'sort_order' => 20,
            'depth' => 1,
        ]);
        $olderTopic = BookNode::create([
            'book_id' => $book->id,
            'parent_id' => $firstChapter->id,
            'title' => 'Older topic',
            'slug' => 'older-topic',
            'node_type' => 'section',
            'sort_order' => 10,
            'depth' => 2,
        ]);
        BookNode::create([
            'book_id' => $book->id,
            'parent_id' => $firstChapter->id,
            'title' => 'Newer topic',
            'slug' => 'newer-topic',
            'node_type' => 'section',
            'sort_order' => 20,
            'depth' => 2,
        ]);
        BookNode::create([
            'book_id' => $book->id,
            'parent_id' => $olderTopic->id,
            'title' => 'Nested subtopic',
            'slug' => 'nested-subtopic',
            'node_type' => 'subsection',
            'sort_order' => 10,
            'depth' => 3,
        ]);
        BookNode::create([
            'book_id' => $book->id,
            'parent_id' => $secondChapter->id,
            'title' => 'Other chapter topic',
            'slug' => 'other-chapter-topic',
            'node_type' => 'section',
            'sort_order' => 10,
            'depth' => 2,
        ]);

        $this->actingAs($admin);
        $allChaptersHtml = $this->get(route('admin.books.edit', $book))->assertOk()->getContent();
        $this->assertStringContainsString('Filter by chapter', $allChaptersHtml);
        $this->assertSame(1, preg_match('/<tbody>(.*?)<\/tbody>/s', $allChaptersHtml, $allChaptersRows));
        $this->assertTrue(strpos($allChaptersRows[1], 'Second chapter') < strpos($allChaptersRows[1], 'First chapter'));
        $this->assertTrue(strpos($allChaptersRows[1], 'Newer topic') < strpos($allChaptersRows[1], 'Older topic'));

        $filteredHtml = $this->get(route('admin.books.edit', $book).'?chapter='.$firstChapter->id)
            ->assertOk()
            ->assertSee('value="'.$firstChapter->id.'" selected', false)
            ->getContent();
        $this->assertSame(1, preg_match('/<tbody>(.*?)<\/tbody>/s', $filteredHtml, $filteredRows));
        $this->assertStringContainsString('Older topic', $filteredRows[1]);
        $this->assertStringContainsString('Newer topic', $filteredRows[1]);
        $this->assertStringContainsString('Nested subtopic', $filteredRows[1]);
        $this->assertStringNotContainsString('Second chapter', $filteredRows[1]);
        $this->assertStringNotContainsString('Other chapter topic', $filteredRows[1]);
    }

    public function test_admin_can_create_and_number_outline_levels_beyond_h5(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $book = Book::create($this->bookAttributes('deep-outline', 'review'));
        $parent = null;
        for ($depth = 1; $depth <= 7; $depth++) {
            $parent = BookNode::create([
                'book_id' => $book->id,
                'parent_id' => $parent?->id,
                'title' => 'Level '.$depth,
                'slug' => 'level-'.$depth,
                'node_type' => $depth === 1 ? 'chapter' : ($depth === 2 ? 'section' : 'subsection'),
                'sort_order' => 1,
                'depth' => $depth,
                'content_html' => '<p>Body text.</p>',
            ]);
        }

        $this->actingAs($admin)
            ->post(route('admin.nodes.store', $book), [
                'parent_id' => $parent->id,
                'title' => 'Level Eight',
            ])->assertRedirect(route('admin.books.edit', $book));

        $newNode = $book->nodes()->where('title', 'Level Eight')->firstOrFail();
        $this->assertSame(8, $newNode->depth);
        $this->assertSame('1.1.1.1.1.1.1.1', $book->nodeIndexMap()[$newNode->id]);
        $this->get(route('admin.nodes.create', ['book' => $book->id, 'parent_id' => $parent->id]))
            ->assertOk()
            ->assertSee('data-depth="7"', false)
            ->assertSee('selected', false)
            ->assertSee('Level 7');
        $this->get(route('admin.books.preview', $book))
            ->assertOk()
            ->assertSee('role="heading" aria-level="9"', false)
            ->assertSee('1.1.1.1.1.1.1.1. Level Eight');

        $book->update(['publication_status' => 'published']);
        $deepNodePath = 'data.nodes.0'.str_repeat('.children.0', 7);
        $this->getJson('/api/books/deep-outline/reader')
            ->assertOk()
            ->assertJsonPath($deepNodePath.'.depth', 8)
            ->assertJsonPath($deepNodePath.'.index_number', '1.1.1.1.1.1.1.1');
    }

    public function test_book_creation_form_does_not_offer_document_upload(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)
            ->get(route('admin.books.create'))
            ->assertOk()
            ->assertSee('Book Cover Image')
            ->assertSee('Save Details and Continue')
            ->assertDontSee('Word manuscript')
            ->assertDontSee('source_document');
    }

    public function test_edited_book_chapters_expose_authors_dois_files_and_front_matter(): void
    {
        Storage::fake('publishing_private');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        $this->post(route('admin.books.store'), [
            'title' => 'Research Advances',
            'subtitle' => 'Current Directions',
            'slug' => 'research-advances',
            'book_type' => 'edited',
            'publication_date' => '2026-03-15',
            'edition_number' => 2,
            'volume_number' => 1,
            'series_name' => 'Research Series',
            'series_issn' => '1234-567X',
            'ebook_isbn' => '978-1-23456-789-1',
            'category' => 'Science',
            'volume_editors' => [
                ['full_name' => 'Editor One', 'contributor_order' => 1, 'orcid_id' => '0000-0002-1825-0097', 'email' => 'editor@example.test'],
                ['full_name' => 'Editor Two', 'contributor_order' => 2],
            ],
        ])->assertRedirect();

        $book = Book::where('slug', 'research-advances')->firstOrFail();
        $this->assertSame('edited', $book->book_type);
        $this->assertSame('2026-03-15', $book->publication_date->toDateString());
        $this->assertSame(['Editor One', 'Editor Two'], $book->editors()->pluck('full_name')->all());

        $this->post(route('admin.nodes.store', $book), [
            'title' => 'Invalid corresponding authors',
            'chapter_authors' => [
                ['full_name' => 'Author One', 'contributor_order' => 1, 'corresponding_author' => '1'],
                ['full_name' => 'Author Two', 'contributor_order' => 2, 'corresponding_author' => '1'],
            ],
        ])->assertSessionHasErrors(['book_contributors']);
        $this->assertDatabaseMissing('book_nodes', [
            'book_id' => $book->id,
            'title' => 'Invalid corresponding authors',
        ]);

        $this->post(route('admin.nodes.store', $book), [
            'title' => 'AI in Education',
            'subtitle' => 'Teaching and Learning',
            'slug' => 'ai-in-education',
            'chapter_number' => 1,
            'citation_publication_date' => '2026-03-15',
            'page_start' => 1,
            'page_end' => 28,
            'abstract' => 'A chapter summary.',
            'keywords' => "AI, education\nmachine learning, AI",
            'citation_doi' => '10.67511/ai-in-education',
            'chapter_authors' => [
                ['full_name' => 'Chapter Author One', 'contributor_order' => 1, 'corresponding_author' => '1', 'email' => 'author@example.test'],
                ['full_name' => 'Chapter Author Two', 'contributor_order' => 2],
            ],
            'chapter_pdf' => UploadedFile::fake()->createWithContent('ai-in-education.pdf', "%PDF-1.4\nPDF content"),
        ])->assertRedirect();

        $chapter = $book->nodes()->where('slug', 'research-advances.01')->firstOrFail();
        $this->assertSame(['AI', 'education', 'machine learning'], $chapter->keywords);
        $this->assertSame(28, $chapter->page_end);
        $this->assertSame(['Chapter Author One', 'Chapter Author Two'], $chapter->authors()->pluck('full_name')->all());
        $this->assertTrue($chapter->authors()->where('full_name', 'Chapter Author One')->value('corresponding_author'));
        $chapterPdf = $chapter->media()->where('mime_type', 'application/pdf')->firstOrFail();
        Storage::disk('publishing_private')->assertExists($chapterPdf->storage_path);

        $this->get(route('admin.nodes.edit', $chapter))
            ->assertOk()
            ->assertSee('Chapter DOI')
            ->assertSee('Chapter Author One')
            ->assertSee('Current chapter PDF:');

        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml('<html><body><h1>Title Page</h1><div style="page-break-after:always;"></div><h1>Preface Page</h1></body></html>');
        $dompdf->setPaper('A4');
        $dompdf->render();
        $twoPagePdf = UploadedFile::fake()->createWithContent('preliminary.pdf', $dompdf->output());

        $tooManyPagesHtml = implode('<div style="page-break-after:always;"></div>', array_map(fn ($i) => "<p>Page {$i}</p>", range(1, 21)));
        $longPdfRenderer = new \Dompdf\Dompdf();
        $longPdfRenderer->loadHtml('<html><body>'.$tooManyPagesHtml.'</body></html>');
        $longPdfRenderer->setPaper('A4');
        $longPdfRenderer->render();
        $twentyOnePagePdf = UploadedFile::fake()->createWithContent('too-long.pdf', $longPdfRenderer->output());

        $this->put(route('admin.books.materials.update', $book), [
            'preliminary_pdf' => $twentyOnePagePdf,
        ])->assertRedirect(route('admin.books.materials.edit', $book))
            ->assertSessionHasNoErrors();

        $this->put(route('admin.books.materials.update', $book), [
            'preliminary_pdf' => $twoPagePdf,
            'book_files' => [
                'complete_pdf' => [UploadedFile::fake()->create('complete-book.pdf', 12, 'application/pdf')],
            ],
        ])->assertRedirect(route('admin.books.materials.edit', $book));

        $this->post(route('admin.books.publish', $book))->assertRedirect();
        $this->get(route('books.show', $book->slug))
            ->assertOk()
            ->assertSee('<meta name="author" content="Editor One; Editor Two" data-rasa-citation>', false)
            ->assertSee('<meta name="DC.Type" content="Book" data-rasa-citation>', false)
            ->assertSee('<meta name="DC.Creator" content="Editor One" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_author" content="Editor Two" data-rasa-citation>', false)
            ->assertSee('"@type":"Book"', false)
            ->assertSee('"editor":[{"@type":"Person","name":"Editor One"', false);

        $pdfContents = $this->get(route('books.download', ['slug' => $book->slug, 'format' => 'pdf']))
            ->assertOk()
            ->getContent();
        $pdfMetadataValue = static fn (string $value): string => "\xFE\xFF".mb_convert_encoding($value, 'UTF-16BE', 'UTF-8');
        $this->assertStringContainsString('/Title ('.$pdfMetadataValue('Research Advances').')', $pdfContents);
        $this->assertStringContainsString('/Author ('.$pdfMetadataValue('Editor One; Editor Two').')', $pdfContents);

        $this->get(route('books.citation', ['slug' => $book->slug, 'format' => 'bibtex']))
            ->assertOk()
            ->assertSee('editor = {Editor One and Editor Two}');
        $this->get(route('books.citation', ['slug' => $book->slug, 'format' => 'ris']))
            ->assertOk()
            ->assertSee('ED  - Editor One')
            ->assertSee('ED  - Editor Two');

        $epubResponse = $this->get(route('books.download', ['slug' => $book->slug, 'format' => 'epub']))
            ->assertOk();
        $epubPath = $epubResponse->baseResponse->getFile()->getPathname();
        $archive = new \ZipArchive;
        try {
            $this->assertSame(true, $archive->open($epubPath));
            $opf = $archive->getFromName('OEBPS/content.opf');
            $this->assertIsString($opf);
            $this->assertStringContainsString('<dc:creator id="creator-0">Editor One</dc:creator>', $opf);
            $this->assertStringContainsString('property="role" scheme="marc:relators">edt</meta>', $opf);
            $xhtml = $archive->getFromName('OEBPS/book.xhtml');
            $this->assertIsString($xhtml);
            $this->assertStringContainsString('Volume Editors: Editor One, Editor Two', $xhtml);
        } finally {
            $archive->close();
            @unlink($epubPath);
        }

        $this->getJson('/api/books/research-advances')
            ->assertOk()
            ->assertJsonPath('data.book_type', 'edited')
            ->assertJsonPath('data.subtitle', 'Current Directions')
            ->assertJsonPath('data.volume_editors.0.full_name', 'Editor One')
            ->assertJsonPath('data.volume_editors.0.email', 'editor@example.test')
            ->assertJsonCount(2, 'data.preliminary_pages')
            ->assertJsonPath('data.preliminary_pages.0.page_number', 1)
            ->assertJsonPath('data.preliminary_pages.1.page_number', 2)
            ->assertJsonPath('data.book_files.0.category', 'complete_pdf');
        $readerResponse = $this->getJson('/api/books/research-advances/reader')
            ->assertOk()
            ->assertJsonPath('data.nodes.0.chapter_number', 1)
            ->assertJsonPath('data.nodes.0.page_end', 28)
            ->assertJsonPath('data.nodes.0.keywords.2', 'machine learning')
            ->assertJsonCount(2, 'data.book.preliminary_pages');
        $firstPrelimUrl = $readerResponse->json('data.book.preliminary_pages.0.image_url');
        $this->get($firstPrelimUrl)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $this->getJson('/api/books/research-advances/reader/nodes/'.$chapter->id)
            ->assertOk()
            ->assertJsonPath('data.citation_doi', '10.67511/ai-in-education')
            ->assertJsonPath('data.citation_author', "Chapter Author One\nChapter Author Two")
            ->assertJsonPath('data.authors.0.email', 'author@example.test')
            ->assertJsonPath('data.page_start', 1)
            ->assertJsonPath('data.citation_pdf_url', route('books.media', [
                'slug' => $book->slug,
                'media' => $chapterPdf->id,
            ], false));
        $this->get(route('books.materials.download', [
            'slug' => $book->slug,
            'material' => $book->materials()->where('category', 'complete_pdf')->value('id'),
        ]))->assertOk();
    }

    public function test_publisher_settings_are_applied_to_new_books_and_doi_validation(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        $this->get(route('admin.publisher-settings.edit'))
            ->assertOk()
            ->assertSee('Publisher Settings')
            ->assertSee('Refined-Research')
            ->assertSee('RASA Ebooks');

        $this->put(route('admin.publisher-settings.update'), [
            'publisher_name' => 'Example Academic Press',
            'imprint_name' => 'Example Ebooks',
            'publisher_website' => 'press.example.test',
            'ebook_portal' => 'books.example.test',
            'publisher_ringgold' => '857209',
            'publisher_isni' => '0000 0005 3173 3941',
            'country' => 'India',
            'doi_prefix' => '10.12345',
            'default_license' => 'CC BY-NC 4.0',
            'citation_styles' => ['APA 7', 'Chicago 17'],
            'export_formats' => ['bibtex', 'ris'],
        ])->assertRedirect()
            ->assertSessionHas('status');

        $bookResponse = $this->post(route('admin.books.store'), [
            'title' => 'Configured Defaults Book',
            'book_type' => 'edited',
            'volume_editors' => [
                ['full_name' => 'Volume Editor', 'contributor_order' => 1],
            ],
            'published_year' => 2026,
            'category' => 'History',
        ]);
        $book = Book::where('slug', '101')->firstOrFail();
        $bookResponse->assertRedirect(route('admin.books.workflow', $book));
        $this->assertSame('Example Academic Press', $book->publisher_name);
        $this->assertSame('Example Ebooks', $book->imprint_name);
        $this->assertSame('https://press.example.test', $book->publisher_website);
        $this->assertSame('https://books.example.test', $book->ebook_portal);
        $this->assertSame('857209', PublisherSetting::current()->publisher_ringgold);
        $this->assertSame('0000 0005 3173 3941', PublisherSetting::current()->publisher_isni);
        $this->assertSame('10.12345', $book->doi_prefix);
        $this->assertSame('CC BY-NC 4.0', $book->license);

        PublisherSetting::current()->update(['doi_prefix' => '10.77777']);
        $this->get(route('admin.nodes.create', $book))
            ->assertOk()
            ->assertSee('value="10.12345/rasabooks.2026.101.c01"', false);
        $this->post(route('admin.nodes.store', $book), [
            'title' => 'Chapter One',
            'content_html' => '<p>Chapter text.</p>',
            'chapter_authors' => [
                ['full_name' => 'Chapter Author', 'contributor_order' => 1],
            ],
            'citation_doi' => '10.12345/chapter-one',
        ])->assertRedirect();
        $this->assertDatabaseHas('book_nodes', [
            'book_id' => $book->id,
            'citation_doi' => '10.12345/chapter-one',
        ]);
        $this->post(route('admin.nodes.store', $book), [
            'title' => 'Invalid DOI Chapter',
            'citation_doi' => '10.67511/invalid-prefix',
        ])->assertSessionHasErrors(['citation_doi']);

        $this->assertSame(['APA 7', 'Chicago 17'], PublisherSetting::current()->citation_styles);
        $this->assertSame(['bibtex', 'ris'], PublisherSetting::current()->export_formats);
    }

    public function test_book_content_requires_image_alt_text_and_ordered_headings_without_unpublishing_on_error(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $book = Book::create($this->bookAttributes('accessible-book', 'published'));
        $node = BookNode::create([
            'book_id' => $book->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'node_type' => 'chapter',
            'sort_order' => 1,
            'depth' => 1,
            'content_html' => '<p>Existing content.</p>',
        ]);

        $this->actingAs($admin)->put(route('admin.nodes.update', $node), [
            'title' => $node->title,
            'sort_order' => 1,
            'content_html' => '<p><img src="/image.png" alt="  "></p>',
        ])->assertSessionHasErrors(['content_html']);
        $this->put(route('admin.nodes.update', $node), [
            'title' => $node->title,
            'sort_order' => 1,
            'content_html' => '<h3>Skipped hierarchy</h3>',
        ])->assertSessionHasErrors(['content_html']);

        $this->assertSame('published', $book->fresh()->publication_status);
        $this->assertSame('<p>Existing content.</p>', $node->fresh()->content_html);

        $this->put(route('admin.nodes.update', $node), [
            'title' => $node->title,
            'sort_order' => 1,
            'content_html' => '<h2>Introduction</h2><h3>Background</h3><h4>History</h4>',
        ])->assertRedirect(route('admin.nodes.edit', $node));
        $this->assertStringContainsString('id="section-introduction"', $node->fresh()->content_html);
        $this->assertSame('review', $book->fresh()->publication_status);
    }

    public function test_academic_content_supports_uploaded_figures_mathml_footnotes_and_chapter_references(): void
    {
        Storage::fake('publishing_private');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $book = Book::create($this->bookAttributes('academic-content-book', 'review'));
        $node = BookNode::create([
            'book_id' => $book->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'node_type' => 'chapter',
            'sort_order' => 1,
            'depth' => 1,
            'content_html' => '<p>Existing content.</p>',
        ]);

        $upload = $this->actingAs($admin)
            ->postJson(route('admin.books.editor-images.store', $book), [
                'image' => UploadedFile::fake()->image('soil-trends.png', 20, 20),
            ])
            ->assertOk()
            ->assertJsonStructure(['location']);
        $imageUrl = $upload->json('location');
        $content = '<h2>Introduction</h2><h3>Background</h3><h4>Prior studies</h4>'
            .'<figure><img src="'.$imageUrl.'" alt="Soil carbon trend chart"><figcaption><strong>Figure 1.1:</strong> Soil organic carbon trends<br><em>Source: Field survey</em></figcaption></figure>'
            .'<table><caption>Table 1.1: Study groups</caption><thead><tr><th>Group</th></tr></thead><tbody><tr><td>Sample</td></tr></tbody><tfoot><tr><td>Note: Study population</td></tr></tfoot></table>'
            .'<math xmlns="http://www.w3.org/1998/Math/MathML" display="inline"><mi>E</mi><mo>=</mo><mi>m</mi><msup><mi>c</mi><mn>2</mn></msup></math>'
            .'<sup><a href="#footnote-1" id="footnote-ref-1">1</a></sup><div class="footnotes"><h2>Notes</h2><ol><li id="footnote-1">Supporting note <a href="#footnote-ref-1">Back to note</a></li></ol></div>';

        $this->put(route('admin.nodes.update', $node), [
            'title' => $node->title,
            'sort_order' => 1,
            'content_html' => $content,
            'references_html' => '<ol><li>Study result. <a href="https://doi.org/10.1234/example">https://doi.org/10.1234/example</a></li></ol>',
        ])->assertRedirect(route('admin.nodes.edit', $node));

        $savedContent = $node->fresh()->content_html;
        $this->assertStringContainsString('<figure>', $savedContent);
        $this->assertStringContainsString('<caption>Table 1.1: Study groups</caption>', $savedContent);
        $this->assertStringContainsString('Note: Study population', $savedContent);
        $this->assertStringContainsString('<math', $savedContent);
        $this->assertStringContainsString('id="footnote-1"', $savedContent);
        $this->assertStringContainsString('id="footnote-ref-1"', $savedContent);
        $media = BookMedia::query()->where('book_id', $book->id)->firstOrFail();
        $this->assertSame($node->id, $media->book_node_id);
        $this->assertSame('Soil carbon trend chart', $media->alt_text);
        $this->assertStringContainsString('https://doi.org/10.1234/example', $node->fresh()->references_html);

        $book->update(['publication_status' => 'published']);
        $this->getJson('/api/books/'.$book->slug.'/reader')
            ->assertOk()
            ->assertJsonPath('data.nodes.0.has_references', true);
        $this->getJson('/api/books/'.$book->slug.'/reader/nodes/'.$node->id)
            ->assertOk()
            ->assertJsonPath('data.content_html', $savedContent)
            ->assertJsonPath('data.references_html', $node->fresh()->references_html);
    }

    public function test_book_level_references_are_sanitized_and_returned_in_the_reader(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $book = Book::create($this->bookAttributes('book-references-title', 'review'));

        $this->actingAs($admin)->put(route('admin.books.materials.update', $book), [
            'book_references_html' => '<p>Book source <a href="https://doi.org/10.5678/example">DOI link</a></p><script>unsafe()</script>',
        ])->assertRedirect(route('admin.books.materials.edit', $book));

        $bookReferences = $book->materials()->where('category', 'book_references')->whereNull('storage_path')->firstOrFail();
        $this->assertStringContainsString('https://doi.org/10.5678/example', $bookReferences->content_text);
        $this->assertStringNotContainsString('<script', $bookReferences->content_text);
        $book->update(['publication_status' => 'published']);

        $this->getJson('/api/books/'.$book->slug.'/reader')
            ->assertOk()
            ->assertJsonPath('data.book.book_references', $bookReferences->content_text);
    }

    public function test_chapter_history_is_separate_and_keeps_reader_content_unchanged(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $book = Book::create($this->bookAttributes('history-book', 'review'));
        $this->actingAs($admin);

        $this->post(route('admin.nodes.store', $book), [
            'title' => 'Chapter One',
            'content_html' => '<p>First version.</p>',
        ])->assertSessionHas('status');
        $chapter = $book->nodes()->whereNull('parent_id')->firstOrFail();

        $this->post(route('admin.nodes.store', $book), [
            'parent_id' => $chapter->id,
            'title' => 'Introduction',
            'content_html' => '<p>Section content.</p>',
        ])->assertSessionHas('status');
        $title = $book->nodes()->where('parent_id', $chapter->id)->firstOrFail();

        $this->put(route('admin.nodes.update', $chapter), [
            'title' => 'Chapter One Revised',
            'sort_order' => 1,
            'content_html' => '<p>Second version.</p>',
        ])->assertRedirect(route('admin.nodes.edit', $chapter));

        $updatedRevision = BookNodeRevision::query()
            ->where('node_id', $chapter->id)
            ->where('action', 'updated')
            ->firstOrFail();
        $this->assertSame('Chapter One', $updatedRevision->before_snapshot['title']);
        $this->assertSame('Chapter One Revised', $updatedRevision->after_snapshot['title']);
        $this->assertSame('Second version.', strip_tags($updatedRevision->after_snapshot['content_html']));

        $book->update(['publication_status' => 'published']);
        $this->getJson('/api/books/'.$book->slug.'/reader')
            ->assertOk()
            ->assertJsonPath('data.nodes.0.title', 'Chapter One Revised')
            ->assertJsonPath('data.nodes.0.children.0.title', 'Introduction');
        $this->get(route('admin.books.edit', $book))
            ->assertOk()
            ->assertSee('History (3)');
        $this->get(route('admin.books.history', $book))
            ->assertOk()
            ->assertSee('Hierarchical outline headings')
            ->assertSee('Chapter One Revised')
            ->assertSee('First version.')
            ->assertSee('Second version.');

        $this->delete(route('admin.nodes.delete', $chapter))->assertSessionHas('status');
        $this->assertDatabaseHas('book_node_revisions', [
            'node_id' => $chapter->id,
            'action' => 'deleted',
            'node_title' => 'Chapter One Revised',
        ]);
        $this->assertDatabaseHas('book_node_revisions', [
            'node_id' => $title->id,
            'action' => 'deleted',
            'node_title' => 'Introduction',
        ]);
        $this->assertSame(5, BookNodeRevision::query()->where('book_id', $book->id)->count());
        $this->get(route('admin.books.history', $book))->assertOk()->assertSee('Deleted');
    }

    public function test_published_books_offer_generated_pdf_epub_and_configured_citations(): void
    {
        Storage::fake('publishing_private');
        $book = Book::create($this->bookAttributes('export-book', 'published'));
        $node = BookNode::create([
            'book_id' => $book->id,
            'title' => '1. Chapter One',
            'slug' => 'chapter-one',
            'node_type' => 'chapter',
            'sort_order' => 1,
            'depth' => 1,
            'content_html' => '<h2>Section heading</h2><p>Exportable content.</p>',
            'references_html' => '<ol><li>Chapter-level source.</li></ol>',
        ]);
        $imagePath = UploadedFile::fake()->image('diagram.png', 10, 10)
            ->storeAs('book-media/'.$book->id, 'diagram.png', 'publishing_private');
        $image = BookMedia::create([
            'book_id' => $book->id,
            'book_node_id' => $node->id,
            'storage_path' => $imagePath,
            'mime_type' => 'image/png',
            'original_name' => 'diagram.png',
            'alt_text' => 'Diagram description',
            'size_bytes' => filesize(Storage::disk('publishing_private')->path($imagePath)),
        ]);
        $node->update([
            'content_html' => '<h2>Section heading</h2><p>Exportable content. <img src="/api/books/'
                .$book->slug.'/media/'.$image->id.'" alt="Diagram description"></p>',
        ]);
        $book->materials()->create([
            'category' => 'book_references',
            'title' => 'References',
            'content_text' => '<ol><li>Book-level source.</li></ol>',
        ]);
        $draft = Book::create($this->bookAttributes('draft-export-book', 'review'));

        $pdfUrl = route('books.download', ['slug' => $book->slug, 'format' => 'pdf']);
        $pdfResponse = $this->get($pdfUrl)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Cache-Control', 'max-age=3600, public, stale-while-revalidate=86400')
            ->assertSee('%PDF-', false);
        $pdfContents = $pdfResponse->getContent();
        $this->get($pdfUrl, ['If-None-Match' => $pdfResponse->headers->get('ETag')])->assertStatus(304);

        $this->get(route('books.download', ['slug' => $draft->slug, 'format' => 'pdf']))->assertNotFound();

        $epubResponse = $this->get(route('books.download', ['slug' => $book->slug, 'format' => 'epub']));
        $epubResponse->assertOk()->assertHeader('Content-Type', 'application/epub+zip');
        $epubPath = $epubResponse->baseResponse->getFile()->getPathname();
        $archive = new \ZipArchive;
        try {
            $this->assertSame(true, $archive->open($epubPath));
            $this->assertSame('mimetype', $archive->statIndex(0)['name']);
            $this->assertSame('application/epub+zip', $archive->getFromName('mimetype'));
            $this->assertNotFalse($archive->getFromName('OEBPS/content.opf'));
            $xhtml = $archive->getFromName('OEBPS/book.xhtml');
            $this->assertStringContainsString('Section heading', $xhtml);
            $this->assertStringContainsString('Chapter-level source.', $xhtml);
            $this->assertStringContainsString('Book-level source.', $xhtml);
            $this->assertStringContainsString('alt="Diagram description"', $xhtml);
            $this->assertNotFalse($archive->getFromName('OEBPS/images/media-'.$image->id.'.png'));
            $navigation = $archive->getFromName('OEBPS/nav.xhtml');
            $this->assertStringContainsString('href="book.xhtml#node-'.$node->id.'"', $navigation);
            $this->assertStringContainsString('1. Chapter One', $navigation);
            $this->assertStringContainsString('1. Chapter One', $xhtml);
            $this->assertStringNotContainsString('1. 1. Chapter One', $navigation);
            $this->assertStringNotContainsString('1. 1. Chapter One', $xhtml);
            $xhtmlDocument = new \DOMDocument;
            $this->assertTrue($xhtmlDocument->loadXML($xhtml));
        } finally {
            $archive->close();
            if (is_file($epubPath)) {
                unlink($epubPath);
            }
        }

        $node->update(['content_html' => '<p>Updated export content.</p>']);
        $updatedPdfResponse = $this->get($pdfUrl)->assertOk();
        $this->assertNotSame($pdfContents, $updatedPdfResponse->getContent());

        $this->get(route('books.citation', ['slug' => $book->slug, 'format' => 'bibtex']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/x-bibtex; charset=UTF-8')
            ->assertSee('@book{export-book', false)
            ->assertSee('publisher = {RASA Ebooks}', false);
        $this->get(route('books.citation', ['slug' => $book->slug, 'format' => 'ris']))
            ->assertOk()
            ->assertSee('TY  - BOOK', false);
        $this->get(route('books.citation', ['slug' => $draft->slug, 'format' => 'bibtex']))->assertNotFound();

        PublisherSetting::current()->update(['export_formats' => ['bibtex']]);
        $this->get(route('books.citation', ['slug' => $book->slug, 'format' => 'ris']))->assertNotFound();
    }

    public function test_reader_progress_and_bookmarks_are_bound_to_the_authenticated_user_and_book(): void
    {
        $book = Book::create($this->bookAttributes('reading-title', 'published'));
        BookContributor::create([
            'book_id' => $book->id,
            'role' => 'author',
            'full_name' => 'Book Author One',
            'contributor_order' => 1,
        ]);
        BookContributor::create([
            'book_id' => $book->id,
            'role' => 'author',
            'full_name' => 'Book Author Two',
            'contributor_order' => 2,
        ]);
        $node = BookNode::create([
            'book_id' => $book->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'node_type' => 'chapter',
            'sort_order' => 1,
            'depth' => 1,
            'subtitle' => 'Chapter subtitle',
            'page_start' => 1,
            'page_end' => 12,
            'content_html' => '<p>Published chapter text.</p>',
            'citation_author' => "Chapter Author\nSecond Author",
            'citation_publication_date' => '2025-11',
            'citation_doi' => '10.67511/chapter-one',
            'citation_pdf_url' => '/downloads/chapter-one.pdf',
        ]);
        $parent = $node;
        for ($depth = 2; $depth <= 6; $depth++) {
            $parent = BookNode::create([
                'book_id' => $book->id,
                'parent_id' => $parent->id,
                'title' => 'Nested level '.$depth,
                'slug' => 'nested-level-'.$depth,
                'node_type' => 'subsection',
                'sort_order' => 1,
                'depth' => $depth,
                'content_html' => '<p>Nested content.</p>',
            ]);
        }
        $reader = User::factory()->create();

        $this->getJson('/api/books/reading-title/reader')
            ->assertOk()
            ->assertJsonPath('data.nodes.0.title', 'Chapter One')
            ->assertJsonFragment(['title' => 'Nested level 6']);
        $this->getJson('/api/books/reading-title/reader/nodes/'.$node->id)
            ->assertOk()
            ->assertJsonPath('data.citation_doi', '10.67511/reading-title')
            ->assertJsonPath('data.citation_author', "Book Author One\nBook Author Two");
        $this->get('/books/reading-title/chapters/chapter-one')
            ->assertOk()
            ->assertSee('<meta name="citation_title" content="Chapter One: Chapter subtitle" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_author" content="Book Author One" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_author" content="Book Author Two" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_publication_date" content="2025/11" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_firstpage" content="1" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_lastpage" content="12" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_isbn" content="978-1-23456-789-0" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_doi" content="10.67511/reading-title" data-rasa-citation>', false)
            ->assertSee('<meta name="citation_pdf_url" content="http://localhost/downloads/chapter-one.pdf" data-rasa-citation>', false);
        $this->postJson('/api/books/reading-title/reader/progress', [
            'node_id' => $node->id,
            'progress_percent' => 25,
            'scroll_position' => 480,
        ])->assertUnauthorized();

        $this->actingAs($reader)->postJson('/api/books/reading-title/reader/progress', [
            'node_id' => $node->id,
            'progress_percent' => 25,
            'scroll_position' => 480,
        ])->assertOk()->assertJsonPath('data.progress_percent', 25);
        $this->assertDatabaseHas('book_reading_progress', [
            'user_id' => $reader->id,
            'book_id' => $book->id,
            'book_node_id' => $node->id,
            'scroll_position' => 480,
        ]);

        $this->postJson('/api/books/reading-title/reader/bookmarks', ['node_id' => $node->id])
            ->assertCreated();
        $this->getJson('/api/books/reading-title/reader/bookmarks')
            ->assertOk()
            ->assertJsonPath('data.0.id', $node->id);
        $this->deleteJson('/api/books/reading-title/reader/bookmarks/'.$node->id)
            ->assertOk();
        $this->assertDatabaseMissing('bookmarks', ['user_id' => $reader->id, 'book_node_id' => $node->id]);
        $book->update(['publication_status' => 'review']);
        $this->getJson('/api/books/reading-title/reader/nodes/'.$node->id)->assertNotFound();
    }

    public function test_admin_routes_are_forbidden_for_reader_accounts(): void
    {
        $reader = User::factory()->create();

        $this->actingAs($reader)->get('/admin')->assertForbidden();
    }

    public function test_admin_navigation_only_shows_dashboard_and_sign_out(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Sign out')
            ->assertSee('Create Book')
            ->assertSee('Add Chapters')
            ->assertSee('All Ebooks')
            ->assertDontSee('My Reading')
            ->assertDontSee('Public Website')
            ->assertDontSee('Book Management')
            ->assertDontSee('Chapters &amp; Sections')
            ->assertDontSee('role="search"', false);
    }

    public function test_admin_dashboard_and_book_editor_render_for_an_administrator(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $book = Book::create($this->bookAttributes('admin-visible-book', 'review'));
        $book->update(['subtitle' => 'Admin-visible subtitle', 'subtitle_color' => '#aabbcc']);
        BookNode::create([
            'book_id' => $book->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'node_type' => 'chapter',
            'sort_order' => 1,
            'depth' => 1,
            'content_html' => '<p>Reviewed text.</p>',
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('>Dashboard</h1>', false)
            ->assertSee('Add Book Details')
            ->assertSee('Create Book')
            ->assertSee('Add Chapters')
            ->assertSee('Admin Visible Book')
            ->assertSee('Dashboard')
            ->assertSee('Sign out')
            ->assertDontSee('My Reading')
            ->assertDontSee('Public Website')
            ->assertDontSee('Book Management')
            ->assertDontSee('Chapters &amp; Sections')
            ->assertSee('href="'.route('admin.books.create').'"', false)
            ->assertSee('href="'.route('admin.books.workflow', $book).'"', false)
            ->assertSee('href="'.route('admin.chapters.index').'"', false)
            ->assertDontSee('role="search"', false);
        $this->actingAs($admin)->get(route('admin.index', ['q' => 'Admin Visible Book']))
            ->assertOk()
            ->assertSee('Admin Visible Book');
        for ($i = 1; $i <= 5; $i++) {
            Book::create([
                'title' => "Extra Book {$i}",
                'slug' => "extra-book-{$i}",
                'author' => 'Author',
                'published_year' => 2026,
                'category' => 'Science',
                'content_type' => 'Book',
                'book_type' => 'authored',
                'description' => 'Description',
                'publication_status' => 'draft',
            ]);
        }
        $this->actingAs($admin)->get(route('admin.index'))
            ->assertOk()
            ->assertSee('Showing 1–5 of 6')
            ->assertSee('Extra Book 5')
            ->assertDontSee('Admin Visible Book');
        $this->actingAs($admin)->get(route('admin.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Showing 6–6 of 6')
            ->assertSee('Admin Visible Book');
        $this->actingAs($admin)->get(route('admin.books.create'))
            ->assertOk()
            ->assertSee('Create a Book')
            ->assertSee('class="book-title-subtitle-fields"', false)
            ->assertSee('id="subtitle" name="subtitle"', false)
            ->assertSee('data-subtitle-color-picker', false)
            ->assertSee('name="subtitle_color"', false)
            ->assertDontSee('Word manuscript');
        $this->get(route('admin.books.details.edit', $book))
            ->assertOk()
            ->assertSee('class="book-title-subtitle-fields"', false)
            ->assertSee('id="edit-subtitle" name="subtitle"', false)
            ->assertSee('value="Admin-visible subtitle"', false)
            ->assertSee('value="#aabbcc"', false)
            ->assertSee('data-subtitle-color-reset', false);
        $this->get(route('admin.books.edit', $book))
            ->assertOk()
            ->assertDontSee('Book metadata')
            ->assertDontSee('Save metadata')
            ->assertDontSee('Replace cover image')
            ->assertDontSee('all heading levels')
            ->assertSee('Book Outline')
            ->assertSee('Chapter One');
        $this->get(route('admin.nodes.create', $book))
            ->assertOk()
            ->assertSee('Will be added as Chapter 2')
            ->assertSee('Body content below this heading')
            ->assertSee('data-rich-text-editor', false)
            ->assertSee('admin-editor', false)
            ->assertSee('Upload DOC or DOCX')
            ->assertSee('name="chapter_document"', false)
            ->assertDontSee('Upload or replace chapter PDF');
        $this->get(route('admin.books.history', $book))
            ->assertOk()
            ->assertSee('all heading levels')
            ->assertSee('Chapter One');
        $this->get(route('admin.books.preview', $book))
            ->assertOk()
            ->assertSee('Reviewed text.');
    }

    public function test_admin_creation_requires_an_interactive_cli_session(): void
    {
        $exitCode = Artisan::call('rasa:make-admin', [
            'username' => 'test-admin',
            '--no-interaction' => true,
        ]);

        $this->assertSame(1, $exitCode);
        $this->assertDatabaseMissing('users', ['username' => 'test-admin']);
    }

    public function test_generated_admin_credentials_create_a_username_only_account(): void
    {
        $exitCode = Artisan::call('rasa:make-admin', [
            'username' => 'test-admin',
            '--generate-password' => true,
        ]);
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertMatchesRegularExpression('/Generated password \(save it now\): .+/m', $output);
        preg_match('/Generated password \(save it now\): ([^\r\n]+)/', $output, $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $this->assertGreaterThanOrEqual(12, strlen($matches[1]));
        $this->assertMatchesRegularExpression('/[a-z]/', $matches[1]);
        $this->assertMatchesRegularExpression('/[A-Z]/', $matches[1]);
        $this->assertMatchesRegularExpression('/[0-9]/', $matches[1]);
        $this->assertDatabaseHas('users', [
            'username' => 'test-admin',
            'email' => null,
            'is_admin' => true,
        ]);

        $this->post('/login', [
            'login' => 'test-admin',
            'password' => $matches[1],
        ])->assertRedirect(route('admin.index'));
        $this->assertAuthenticatedAs(User::where('username', 'test-admin')->firstOrFail());
    }

    public function test_admin_sign_out_returns_to_the_named_home_route(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->post(route('logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_admin_can_update_password_with_current_password_verification(): void
    {
        $admin = User::factory()->create([
            'username' => 'pw-admin',
            'email' => null,
            'password' => 'OldStrongPass1!',
        ]);
        $admin->forceFill(['is_admin' => true])->save();

        $reader = User::factory()->create();
        $this->actingAs($reader)
            ->put(route('admin.password.update'), [
                'current_password' => 'password',
                'password' => 'NewReaderPass99!',
                'password_confirmation' => 'NewReaderPass99!',
            ])->assertForbidden();

        $this->actingAs($admin)
            ->from(route('admin.publisher-settings.edit'))
            ->put(route('admin.password.update'), [
                'current_password' => 'WrongPassword1!',
                'password' => 'NewAdminPass99!',
                'password_confirmation' => 'NewAdminPass99!',
            ])
            ->assertRedirect(route('admin.publisher-settings.edit'))
            ->assertSessionHasErrorsIn('passwordUpdate', ['current_password']);

        $this->actingAs($admin)
            ->from(route('admin.publisher-settings.edit'))
            ->put(route('admin.password.update'), [
                'current_password' => 'OldStrongPass1!',
                'password' => 'NewAdminPass99!',
                'password_confirmation' => 'NewAdminPass99!',
            ])
            ->assertRedirect(route('admin.publisher-settings.edit'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Administrator password updated successfully.');

        $this->post(route('logout'));
        $this->post('/login', [
            'login' => 'pw-admin',
            'password' => 'OldStrongPass1!',
        ])->assertSessionHasErrors('login');

        $this->post('/login', [
            'login' => 'pw-admin',
            'password' => 'NewAdminPass99!',
        ])->assertRedirect(route('admin.index'));
    }

    public function test_admin_can_view_google_signed_in_readers(): void
    {
        $admin = User::factory()->create(['name' => 'Site Admin', 'username' => 'readers-admin']);
        $admin->forceFill(['is_admin' => true])->save();
        $otherAdmin = User::factory()->create(['name' => 'Other Admin', 'username' => 'other-admin', 'email' => 'other.admin@example.org']);
        $otherAdmin->forceFill(['is_admin' => true])->save();

        $googleReader = User::factory()->create([
            'name' => 'Dr. Ananya Rao',
            'email' => 'ananya.rao@example.org',
            'google_id' => 'google-sub-123456',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($googleReader)->get(route('admin.readers.index'))->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.readers.index'))
            ->assertOk()
            ->assertSee('Signed-In Readers')
            ->assertSee('Dr. Ananya Rao')
            ->assertSee('ananya.rao@example.org')
            ->assertSee('Google')
            ->assertDontSee('other.admin@example.org');

        $this->actingAs($admin)
            ->get(route('admin.readers.index', ['q' => 'ananya.rao']))
            ->assertOk()
            ->assertSee('Dr. Ananya Rao');
    }

    private function bookAttributes(string $slug, string $status): array
    {
        return [
            'title' => ucwords(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'author' => 'A. Researcher',
            'published_year' => 2026,
            'category' => 'History',
            'content_type' => 'Book',
            'description' => 'An academic book.',
            'isbn' => '978-1-23456-789-0',
            'doi' => '10.67511/'.$slug,
            'pdf_url' => '/downloads/'.$slug.'.pdf',
            'publication_status' => $status,
        ];
    }

}
