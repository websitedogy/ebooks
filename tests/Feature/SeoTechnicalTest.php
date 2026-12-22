<?php

namespace Tests\Feature;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTechnicalTest extends TestCase
{
    use RefreshDatabase;

    public function test_robots_txt_is_served_by_the_dynamic_route_for_indexable_environments(): void
    {
        $this->assertFileDoesNotExist(public_path('robots.txt'));

        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Allow: /')
            ->assertSee('Sitemap:');
    }

    public function test_homepage_highlights_rasa_ebooks_brand_and_open_access_books_in_seo_metadata(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<title>RASA Ebooks | Open-Access Academic Books</title>', false)
            ->assertSee('name="description" content="RASA Ebooks publishes peer-reviewed open-access academic ebooks, books, monographs, and edited volumes.', false)
            ->assertSee('<h1>RASA Ebooks</h1>', false)
            ->assertSee('"@type":"WebSite"', false);
    }

    public function test_staging_robots_allows_crawling_so_the_noindex_directive_can_be_seen(): void
    {
        $this->app['env'] = 'staging';

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Allow: /')
            ->assertDontSee('Disallow: /')
            ->assertDontSee('Sitemap:')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_production_requests_redirect_to_the_canonical_https_host_and_preserve_queries(): void
    {
        $this->app['env'] = 'production';

        $this->get('/about?source=legacy')
            ->assertStatus(301)
            ->assertRedirect('https://www.ebooks.rasaedu.org/about?source=legacy');
    }

    public function test_catalog_search_pages_are_noindex_and_canonicalize_to_the_clean_catalog_url(): void
    {
        $response = $this->get('/books?q=unmatched-search-term')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false);

        preg_match('/<link rel="canonical" href="([^"]+)"/', $response->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $this->assertSame('/books', parse_url($matches[1], PHP_URL_PATH));
        $this->assertNull(parse_url($matches[1], PHP_URL_QUERY));
    }

    public function test_sitemap_endpoints_are_xml_and_marked_nonindexable(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertHeader('X-Robots-Tag', 'noindex, follow')
            ->assertSee('<sitemapindex', false);
    }

    public function test_book_canonical_and_noindex_metadata_are_applied_consistently_to_html_and_sitemap(): void
    {
        $this->createBook('hidden-title', [
            'canonical_url' => 'https://publisher.example/hidden-title',
            'meta_robots' => 'noindex, follow',
        ]);

        $this->get('/books/hidden-title')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="https://publisher.example/hidden-title">', false)
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('{"@context":"https://schema.org","@graph":', false)
            ->assertDontSee('<?php $__contextArgs', false);

        $this->get('/ebooks-sitemap.xml')
            ->assertOk()
            ->assertDontSee('hidden-title')
            ->assertDontSee('publisher.example/hidden-title');
    }

    private function createBook(string $slug, array $attributes = []): Book
    {
        return Book::create([
            'title' => 'SEO Test Book',
            'slug' => $slug,
            'author' => 'A. Researcher',
            'published_year' => 2026,
            'category' => 'History',
            'content_type' => 'Book',
            'description' => 'An academic book used to verify SEO output.',
            'publication_status' => 'published',
            ...$attributes,
        ]);
    }
}
