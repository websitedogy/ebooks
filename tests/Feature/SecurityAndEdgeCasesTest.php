<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookContributor;
use App\Models\BookMaterial;
use App\Models\BookMedia;
use App\Models\BookNode;
use App\Models\BookProcessingRun;
use App\Models\User;
use App\Services\BookDocumentProcessor;
use App\Services\BookHtmlSanitizer;
use Database\Seeders\BookSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class SecurityAndEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    public function test_html_sanitizer_and_admin_endpoints_strip_xss_and_javascript_urls(): void
    {
        $sanitizer = app(BookHtmlSanitizer::class);
        $dirty = '<h2>Safe Heading</h2><p>Hello <script>alert("xss")</script><a href="javascript:alert(1)">bad</a><span class="citation-highlight">(Smith, 2020)</span></p><img src="/safe.png" alt="Diagram" onerror="alert(2)"><iframe src="https://evil.test"></iframe>';
        $clean = $sanitizer->sanitize($dirty);

        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('onerror=', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);
        $this->assertStringContainsString('Safe Heading', $clean);
        $this->assertStringContainsString('alt="Diagram"', $clean);
        $this->assertStringContainsString('class="citation-highlight"', $clean);

        $admin = User::factory()->create(['is_admin' => true]);
        $book = $this->createBook('xss-book');

        $this->actingAs($admin)->post(route('admin.nodes.store', $book), [
            'title' => 'Chapter Clean',
            'content_html' => '<h2>Intro</h2><p>Text<script>alert(1)</script></p>',
            'abstract' => '<p><strong>Key</strong> insight<script>alert(3)</script></p>',
            'references_html' => '<p>Ref <a href="javascript:alert(9)">link</a></p>',
        ])->assertRedirect();

        $node = $book->nodes()->firstOrFail();
        $this->assertStringNotContainsString('<script', (string) $node->content_html);
        $this->assertStringNotContainsString('<script', (string) $node->abstract);
        $this->assertStringContainsString('<strong>Key</strong>', (string) $node->abstract);
        $this->assertStringContainsString('Ref', (string) $node->references_html);
        $this->assertStringContainsString('link', (string) $node->references_html);
        $this->assertStringNotContainsString('javascript:', (string) $node->references_html);
    }

    public function test_cross_book_idor_access_for_materials_prelims_media_and_nodes_is_blocked(): void
    {
        Storage::fake('publishing_private');

        $bookA = $this->createBook('book-alpha');
        $bookB = $this->createBook('book-beta');

        $nodeB = BookNode::create([
            'book_id' => $bookB->id,
            'title' => 'Beta Chapter',
            'slug' => 'beta-chapter',
            'node_type' => 'chapter',
            'sort_order' => 1,
            'depth' => 1,
            'content_html' => '<p>Beta content.</p>',
        ]);

        $matPath = UploadedFile::fake()->create('beta.pdf', 10, 'application/pdf')->store('books/'.$bookB->id.'/materials/appendix', 'publishing_private');
        $materialB = BookMaterial::create([
            'book_id' => $bookB->id,
            'category' => 'appendix',
            'title' => 'Appendix',
            'storage_path' => $matPath,
            'mime_type' => 'application/pdf',
            'original_name' => 'beta.pdf',
            'size_bytes' => 1024,
            'sort_order' => 1,
        ]);

        $prelimPath = UploadedFile::fake()->image('prelim.png', 100, 140)->store('books/'.$bookB->id.'/preliminary-pages', 'publishing_private');
        $prelimB = BookMaterial::create([
            'book_id' => $bookB->id,
            'category' => 'preliminary_page',
            'title' => 'Page 1',
            'storage_path' => $prelimPath,
            'mime_type' => 'image/png',
            'original_name' => 'prelim.png',
            'size_bytes' => 1024,
            'sort_order' => 1,
        ]);

        $mediaPath = UploadedFile::fake()->image('fig.png', 100, 100)->store('books/'.$bookB->id.'/figures', 'publishing_private');
        $mediaB = BookMedia::create([
            'book_id' => $bookB->id,
            'book_node_id' => $nodeB->id,
            'storage_path' => $mediaPath,
            'mime_type' => 'image/png',
            'original_name' => 'fig.png',
            'size_bytes' => 1024,
        ]);

        // Cross-book access via Book A's slug must return 404
        $this->get(route('books.materials.download', ['slug' => $bookA->slug, 'material' => $materialB->id]))->assertNotFound();
        $this->get(route('books.preliminary-page', ['slug' => $bookA->slug, 'material' => $prelimB->id]))->assertNotFound();
        $this->get(route('books.media', ['slug' => $bookA->slug, 'media' => $mediaB->id]))->assertNotFound();
        $this->getJson('/api/books/'.$bookA->slug.'/reader/nodes/'.$nodeB->id)->assertNotFound();

        $reader = User::factory()->create();
        $this->actingAs($reader)->postJson('/api/books/'.$bookA->slug.'/reader/progress', [
            'node_id' => $nodeB->id,
            'progress_percent' => 50,
            'scroll_position' => 100,
        ])->assertNotFound();

        $this->actingAs($reader)->postJson('/api/books/'.$bookA->slug.'/reader/bookmarks', [
            'node_id' => $nodeB->id,
        ])->assertNotFound();
    }

    public function test_rate_limiting_protects_contact_proposal_and_login_endpoints(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])->postJson('/contact', [])->assertStatus(422);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])->postJson('/contact', [])->assertStatus(429);
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])->postJson('/submit-proposal', [])->assertStatus(422);

        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->postJson('/submit-proposal', [])->assertStatus(422);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->postJson('/submit-proposal', [])->assertStatus(429);

        for ($i = 0; $i < 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.3'])->post('/login', ['login' => 'nobody', 'password' => 'wrong'])->assertSessionHasErrors('login');
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.3'])->post('/login', ['login' => 'nobody', 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_document_processor_rejects_corrupt_zip_slip_and_oversized_archives(): void
    {
        Storage::fake('publishing_private');
        $book = $this->createBook('docx-security-book', 'review');
        $processor = app(BookDocumentProcessor::class);

        // 1. Corrupt non-zip file
        $corruptPath = 'originals/books/'.$book->id.'/corrupt.docx';
        Storage::disk('publishing_private')->put($corruptPath, 'not-a-zip-archive');
        $run1 = BookProcessingRun::create([
            'book_id' => $book->id,
            'status' => 'processing',
            'source_path' => $corruptPath,
            'source_original_name' => 'corrupt.docx',
            'source_extension' => 'docx',
        ]);
        try {
            $processor->process($run1);
            $this->fail('Expected corrupt DOCX archive exception.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('readable DOCX archive', $e->getMessage());
        }

        // 2. Zip-slip traversal entry (../evil.xml)
        $slipRelative = 'originals/books/'.$book->id.'/slip.docx';
        $slipAbsolute = Storage::disk('publishing_private')->path($slipRelative);
        @mkdir(dirname($slipAbsolute), 0777, true);
        $zip = new ZipArchive();
        $zip->open($slipAbsolute, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('../evil.xml', '<evil/>');
        $zip->close();

        $run2 = BookProcessingRun::create([
            'book_id' => $book->id,
            'status' => 'processing',
            'source_path' => $slipRelative,
            'source_original_name' => 'slip.docx',
            'source_extension' => 'docx',
        ]);
        try {
            $processor->process($run2);
            $this->fail('Expected unsafe file path exception.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('unsafe file path', $e->getMessage());
        }

        // 3. Exceed max_archive_entries limit
        config()->set('rasa_publishing.max_archive_entries', 2);
        $manyRelative = 'originals/books/'.$book->id.'/many.docx';
        $manyAbsolute = Storage::disk('publishing_private')->path($manyRelative);
        $zip2 = new ZipArchive();
        $zip2->open($manyAbsolute, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip2->addFromString('[Content_Types].xml', '<Types/>');
        $zip2->addFromString('word/document.xml', '<document/>');
        $zip2->addFromString('extra.xml', '<extra/>');
        $zip2->close();

        $run3 = BookProcessingRun::create([
            'book_id' => $book->id,
            'status' => 'processing',
            'source_path' => $manyRelative,
            'source_original_name' => 'many.docx',
            'source_extension' => 'docx',
        ]);
        try {
            $processor->process($run3);
            $this->fail('Expected invalid number of entries exception.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('invalid number of entries', $e->getMessage());
        }
    }

    public function test_exported_pdf_and_epub_have_valid_binary_structures(): void
    {
        $book = $this->createBook('export-structure-book');
        BookNode::create([
            'book_id' => $book->id,
            'title' => 'Chapter 1',
            'slug' => 'chapter-1',
            'node_type' => 'chapter',
            'sort_order' => 1,
            'depth' => 1,
            'content_html' => '<p>Export content verification.</p>',
        ]);

        $pdfResponse = $this->get('/books/export-structure-book/download/pdf')->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        $epubResponse = $this->get('/books/export-structure-book/download/epub')->assertOk();
        $tempEpub = tempnam(sys_get_temp_dir(), 'rasa_epub_');
        file_put_contents($tempEpub, $epubResponse->streamedContent());
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tempEpub) === true, 'Exported EPUB should open as a valid ZIP archive.');
        $this->assertSame('application/epub+zip', $zip->getFromName('mimetype'));
        $this->assertNotFalse($zip->getFromName('META-INF/container.xml'));
        $zip->close();
        @unlink($tempEpub);
    }

    public function test_pagination_edge_cases_duplicate_slugs_edited_validation_and_seeder_idempotency(): void
    {
        $this->createBook('edge-book-1');
        $this->get('/books?page=0')->assertOk();
        $this->get('/books?page=9999')->assertOk();
        $this->get('/books?page=abc')->assertOk();
        $this->get('/categories/science?page=9999')->assertOk();

        // Duplicate titles create sequential numeric codes in admin (101, 102)
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->post('/admin/books', [
            'book_type' => 'authored',
            'title' => 'Duplicate Title Test',
            'published_year' => 2026,
            'category' => 'Science',
            'book_contributors' => [['full_name' => 'Author One', 'contributor_order' => 1]],
        ])->assertRedirect();

        $this->actingAs($admin)->post('/admin/books', [
            'book_type' => 'authored',
            'title' => 'Duplicate Title Test',
            'published_year' => 2026,
            'category' => 'Science',
            'book_contributors' => [['full_name' => 'Author Two', 'contributor_order' => 1]],
        ])->assertRedirect();

        $this->assertDatabaseHas('books', ['slug' => '101']);
        $this->assertDatabaseHas('books', ['slug' => '102']);

        // Edited book cannot be published without chapter DOI & chapter author
        $editedBook = Book::create([
            'title' => 'Edited Validation Book',
            'slug' => 'edited-validation-book',
            'author' => 'Editor One',
            'published_year' => 2026,
            'category' => 'Science',
            'content_type' => 'Book',
            'book_type' => 'edited',
            'description' => 'Edited volume.',
            'publication_status' => 'review',
        ]);
        BookContributor::create([
            'book_id' => $editedBook->id,
            'role' => 'editor',
            'full_name' => 'Editor One',
            'contributor_order' => 1,
        ]);
        BookNode::create([
            'book_id' => $editedBook->id,
            'title' => 'Missing Metadata Chapter',
            'slug' => 'missing-meta-ch',
            'node_type' => 'chapter',
            'sort_order' => 1,
            'depth' => 1,
            'content_html' => '<p>Body.</p>',
        ]);

        $this->actingAs($admin)->post(route('admin.books.publish', $editedBook))->assertSessionHasErrors('publish');
        $this->assertSame('review', $editedBook->fresh()->publication_status);

        // BookSeeder idempotency
        $this->seed(BookSeeder::class);
        $countAfterFirst = Book::count();
        $this->seed(BookSeeder::class);
        $this->assertSame($countAfterFirst, Book::count());
    }

    public function test_production_security_headers_and_trusted_proxy_https_work(): void
    {
        $response = $this->get('/');
        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        config([
            'app.env' => 'production',
            'seo.canonical_url' => 'https://www.ebooks.rasaedu.org',
            'seo.canonical_host' => 'www.ebooks.rasaedu.org',
            'seo.enforce_https_www' => true,
        ]);

        // Simulate Nginx TLS termination forwarding HTTPS headers over internal HTTP without redirect loop
        $proxiedResponse = $this->withHeaders([
            'Host' => 'www.ebooks.rasaedu.org',
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'www.ebooks.rasaedu.org',
            'X-Forwarded-Port' => '443',
        ])->get('http://www.ebooks.rasaedu.org/');

        $proxiedResponse->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    private function createBook(string $slug, string $status = 'published'): Book
    {
        $book = Book::create([
            'title' => ucwords(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'author' => 'Dr. Security Tester',
            'published_year' => 2026,
            'category' => 'Science',
            'content_type' => 'Book',
            'book_type' => 'authored',
            'description' => 'Security test book.',
            'doi' => '10.67511/'.$slug,
            'publication_status' => $status,
        ]);

        BookContributor::create([
            'book_id' => $book->id,
            'role' => 'author',
            'full_name' => 'Dr. Security Tester',
            'contributor_order' => 1,
            'corresponding_author' => true,
        ]);

        return $book;
    }
}
