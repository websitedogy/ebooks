<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookMaterial;
use App\Models\BookMedia;
use App\Models\BookNode;
use App\Models\PublisherSetting;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;
use ZipArchive;

class BookExportService
{
    private const IMAGE_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    public function renderPdf(Book $book): string
    {
        $media = $book->media()->get()->keyBy('id');
        $assets = [];
        $indexMap = $book->nodeIndexMap();
        $sections = $this->renderNodes($this->bookNodes($book), $book, $media, 'pdf', $assets, $indexMap);
        $sections .= $this->renderBookReferences($book, $media, 'pdf', $assets);
        $html = $this->documentHtml($book, $sections);
        $sourceHash = hash('sha256', $html);
        $cache = Cache::store(app()->environment('testing') ? 'array' : 'file');
        $cacheKey = 'book-pdf-export.v1.'.$book->getKey();
        $cached = $cache->get($cacheKey);

        if (
            is_array($cached)
            && isset($cached['source_hash'], $cached['pdf'])
            && is_string($cached['source_hash'])
            && is_string($cached['pdf'])
            && hash_equals($sourceHash, $cached['source_hash'])
        ) {
            return $cached['pdf'];
        }

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $renderer = new Dompdf($options);
        $renderer->loadHtml($html, 'UTF-8');
        $renderer->setPaper('A4');
        $renderer->render();
        $pdf = $renderer->output();
        $cache->put($cacheKey, ['source_hash' => $sourceHash, 'pdf' => $pdf], now()->addDay());

        return $pdf;
    }

    public function createEpub(Book $book): string
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'rasa-epub-');
        if ($temporaryPath === false) {
            throw new RuntimeException('A temporary EPUB file could not be created.');
        }

        $zip = new ZipArchive;
        if ($zip->open($temporaryPath, ZipArchive::OVERWRITE) !== true) {
            @unlink($temporaryPath);
            throw new RuntimeException('The EPUB archive could not be opened.');
        }

        try {
            $media = $book->media()->get()->keyBy('id');
            $assets = [];
            $nodes = $this->bookNodes($book);
            $indexMap = $book->nodeIndexMap();
            $sections = $this->renderNodes($nodes, $book, $media, 'epub', $assets, $indexMap);
            $sections .= $this->renderBookReferences($book, $media, 'epub', $assets);
            $metadata = $book->publishingMetadata(PublisherSetting::current());
            $this->addEpubEntry($zip, 'mimetype', 'application/epub+zip');
            $zip->setCompressionName('mimetype', ZipArchive::CM_STORE);
            $this->addEpubEntry($zip, 'META-INF/container.xml', $this->containerXml());
            $this->addEpubEntry($zip, 'OEBPS/book.xhtml', $this->epubBookXhtml($book, $metadata, $sections));
            $this->addEpubEntry($zip, 'OEBPS/nav.xhtml', $this->epubNavigation($book, $nodes, $indexMap));
            $this->addEpubEntry($zip, 'OEBPS/style.css', $this->epubStylesheet());
            $this->addEpubEntry($zip, 'OEBPS/content.opf', $this->epubPackage($book, $metadata, $assets));
            foreach ($assets as $path => $asset) {
                $this->addEpubEntry($zip, 'OEBPS/'.$path, $asset['contents']);
            }

            if (! $zip->close()) {
                throw new RuntimeException('The EPUB archive could not be finalized.');
            }
        } catch (Throwable $exception) {
            $zip->close();
            @unlink($temporaryPath);
            throw $exception;
        }

        return $temporaryPath;
    }

    public function citation(Book $book, string $format, PublisherSetting $settings): string
    {
        $metadata = $book->publishingMetadata($settings);
        $creators = $book->contributorNames();
        $creatorField = $book->book_type === 'edited' ? 'editor' : 'author';

        if ($format === 'bibtex') {
            $fields = [
                'title' => $book->title,
                $creatorField => implode(' and ', $creators),
                'year' => (string) $book->published_year,
                'publisher' => $metadata['imprint_name'],
                'address' => $metadata['country'],
                'url' => route('books.download', ['slug' => $book->slug, 'format' => 'epub']),
            ];
            if ($book->isbn) {
                $fields['isbn'] = $book->isbn;
            }
            if ($book->doi) {
                $fields['doi'] = $book->doi;
            }
            $fields['note'] = 'License: '.$metadata['license'];

            $lines = ['@book{'.$book->slug.','];
            foreach ($fields as $key => $value) {
                $lines[] = '  '.$key.' = {'.$this->escapeBibtex($value).'},';
            }
            $lines[] = '}';

            return implode("\n", $lines)."\n";
        }

        $lines = ['TY  - BOOK'];
        foreach ($creators as $creator) {
            $lines[] = ($book->book_type === 'edited' ? 'ED' : 'AU').'  - '.$creator;
        }
        $lines[] = 'TI  - '.$book->title;
        $lines[] = 'PY  - '.$book->published_year;
        $lines[] = 'PB  - '.$metadata['imprint_name'];
        $lines[] = 'CY  - '.$metadata['country'];
        if ($book->isbn) {
            $lines[] = 'SN  - '.$book->isbn;
        }
        if ($book->doi) {
            $lines[] = 'DO  - '.$book->doi;
        }
        $lines[] = 'UR  - '.route('books.download', ['slug' => $book->slug, 'format' => 'epub']);
        $lines[] = 'N1  - License: '.$metadata['license'];
        $lines[] = 'ER  -';

        return implode("\n", $lines)."\n";
    }

    /**
     * @return Collection<int, BookNode>
     */
    private function bookNodes(Book $book): Collection
    {
        return $book->nodes()
            ->whereNull('parent_id')
            ->with(implode('.', array_fill(0, 9, 'children')))
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * @param Collection<int, BookMedia> $media
     * @param array<string, array{contents: string, mime_type: string}> $assets
     * @param array<int, string> $indexMap
     */
    private function renderNodes(Collection $nodes, Book $book, Collection $media, string $format, array &$assets, array $indexMap): string
    {
        $html = '';
        foreach ($nodes as $node) {
            $outlineLevel = max($node->depth, 1);
            $headingLevel = $outlineLevel + 1;
            $tag = $headingLevel <= 6 ? 'h'.$headingLevel : 'div';
            $headingRole = $headingLevel > 6 ? ' role="heading" aria-level="'.$headingLevel.'"' : '';
            $indent = min(($outlineLevel - 1) * 24, 240);
            $fontSize = $format === 'pdf'
                ? (match (true) {
                    $outlineLevel === 1 => 21,
                    $outlineLevel === 2 => 17,
                    $outlineLevel === 3 => 15,
                    $outlineLevel === 4 => 13,
                    default => 12,
                }).'pt'
                : (match (true) {
                    $outlineLevel === 1 => 1.75,
                    $outlineLevel === 2 => 1.4,
                    $outlineLevel === 3 => 1.2,
                    $outlineLevel === 4 => 1.05,
                    default => 1.0,
                }).'em';
            $content = $this->prepareImages((string) $node->content_html, $book, $media, $format, $assets);
            $title = $this->indexedNodeTitle($node, $indexMap);
            $references = trim((string) $node->references_html) === ''
                ? ''
                : '<section class="chapter-references" id="node-'.$node->id.'-references"><h2>References</h2>'
                    .$this->prepareImages((string) $node->references_html, $book, $media, $format, $assets).'</section>';
            $html .= '<section id="node-'.$node->id.'"><'.$tag.' class="book-node-heading book-node-heading--level-'.$outlineLevel.'"'.$headingRole
                .' style="margin-left:'.$indent.'px;font-size:'.$fontSize.'">'.e($title).'</'.$tag.'>'.$content.$references;
            $html .= $this->renderNodes($node->children, $book, $media, $format, $assets, $indexMap);
            $html .= '</section>';
        }

        return $html;
    }

    /**
     * @param Collection<int, BookMedia> $media
     * @param array<string, array{contents: string, mime_type: string}> $assets
     */
    private function renderBookReferences(Book $book, Collection $media, string $format, array &$assets): string
    {
        $references = $book->materials()
            ->where('category', 'book_references')
            ->whereNull('storage_path')
            ->value('content_text');
        if (trim((string) $references) === '') {
            return '';
        }

        return '<section id="book-references"><h2>Book-level References</h2>'
            .$this->prepareImages((string) $references, $book, $media, $format, $assets)
            .'</section>';
    }

    /**
     * @param Collection<int, BookMedia> $media
     * @param array<string, array{contents: string, mime_type: string}> $assets
     */
    private function prepareImages(string $html, Book $book, Collection $media, string $format, array &$assets): string
    {
        if (! str_contains(strtolower($html), '<img')) {
            return $html;
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        try {
            if (! $document->loadHTML('<?xml encoding="UTF-8"><div id="rasa-export">'.$html.'</div>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT)) {
                throw new RuntimeException('Book images could not be prepared for export.');
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $xpath = new DOMXPath($document);
        foreach ($xpath->query('//*[@id="rasa-export"]//img') ?: [] as $image) {
            if (! $image instanceof DOMElement) {
                continue;
            }

            $sourcePath = parse_url($image->getAttribute('src'), PHP_URL_PATH);
            $pattern = '#/api/books/'.preg_quote($book->slug, '#').'/media/(\d+)$#';
            if (! is_string($sourcePath) || ! preg_match($pattern, $sourcePath, $matches)) {
                throw ValidationException::withMessages([
                    'content_html' => 'Exported images must be stored in this book’s media library.',
                ]);
            }

            $file = $media->get((int) $matches[1]);
            if (! $file instanceof BookMedia || ! isset(self::IMAGE_EXTENSIONS[$file->mime_type])) {
                throw ValidationException::withMessages([
                    'content_html' => 'An image in this book is unavailable for download.',
                ]);
            }
            $alt = trim($image->getAttribute('alt')) ?: trim((string) $file->alt_text);
            if ($alt === '') {
                throw ValidationException::withMessages([
                    'content_html' => 'Every in-content image must have descriptive alternative text before export.',
                ]);
            }

            $path = Storage::disk('publishing_private')->path($file->storage_path);
            if (! is_file($path)) {
                throw new RuntimeException('A book image is missing from private storage.');
            }
            $bytes = file_get_contents($path);
            if ($bytes === false) {
                throw new RuntimeException('A book image could not be read from private storage.');
            }

            $imagePath = 'images/media-'.$file->id.'.'.self::IMAGE_EXTENSIONS[$file->mime_type];
            if ($format === 'pdf') {
                $image->setAttribute('src', 'data:'.$file->mime_type.';base64,'.base64_encode($bytes));
            } else {
                $image->setAttribute('src', $imagePath);
                $assets[$imagePath] = ['contents' => $bytes, 'mime_type' => $file->mime_type];
            }
            $image->setAttribute('alt', $alt);
            $image->removeAttribute('style');
            $image->removeAttribute('onerror');
        }

        $wrapper = $document->getElementById('rasa-export');
        if (! $wrapper) {
            return '';
        }

        $result = '';
        foreach ($wrapper->childNodes as $child) {
            $result .= $format === 'epub'
                ? $document->saveXML($child)
                : $document->saveHTML($child);
        }

        return $result;
    }

    private function documentHtml(Book $book, string $sections): string
    {
        $metadata = $book->publishingMetadata(PublisherSetting::current());
        $creators = $book->contributorNames();
        $creatorLabel = $book->book_type === 'edited' ? 'Volume Editors' : 'Authors';
        $creatorNames = implode('; ', $creators);

        return '<!doctype html><html lang="en"><head><meta charset="UTF-8"><title>'.e($book->title).'</title>'
            .'<meta name="author" content="'.e($creatorNames).'"><meta name="description" content="'.e($book->title).'">'
            .'<meta name="keywords" content="Book, '.e($book->book_type === 'edited' ? 'Edited Volume' : 'Ebook').'">'
            .'<style>'
            .'@page{margin:22mm 18mm}body{font-family:"DejaVu Sans",sans-serif;font-size:11pt;line-height:1.55;color:#17233a}'
            .'h1{font-size:24pt;margin:0 0 8mm}.book-node-heading--level-1{font-size:21pt;margin:8mm 0 4mm}.book-node-heading--level-2{font-size:17pt;margin:6mm 0 3mm 24px}.book-node-heading--level-3{font-size:15pt;margin:5mm 0 2mm 48px}.book-node-heading--level-4{font-size:13pt;margin:4mm 0 2mm 72px}.book-node-heading--level-5{font-size:12pt;margin:3mm 0 2mm 96px}'
            .'p{margin:0 0 4mm}img{max-width:100%;height:auto}table{width:100%;border-collapse:collapse}'
            .'.chapter-references p,.chapter-references li,#book-references p,#book-references li{padding-left:24pt;text-indent:-24pt;text-align:left;margin:0 0 3.5mm}.chapter-references ul,.chapter-references ol,#book-references ul,#book-references ol{list-style:none;padding-left:0;margin:0}'
            .'th,td{border:1px solid #8792a3;padding:4px;text-align:left}a{color:#174a78}'
            .'</style></head><body><header><p>'.e($metadata['imprint_name']).' · '.e($metadata['publisher_name']).'</p>'
            .'<h1>'.e($book->title).'</h1><p>'.e($creatorLabel.': '.$creatorNames).' · '.e((string) $book->published_year).'</p>'
            .'<p>'.e($metadata['country']).' · License: '.e($metadata['license']).'</p></header>'
            .'<main>'.$sections.'</main></body></html>';
    }

    /**
     * @param array<string, array{contents: string, mime_type: string}> $assets
     */
    private function epubPackage(Book $book, array $metadata, array $assets): string
    {
        $items = [
            '<item id="book" href="book.xhtml" media-type="application/xhtml+xml"/>',
            '<item id="nav" href="nav.xhtml" media-type="application/xhtml+xml" properties="nav"/>',
            '<item id="style" href="style.css" media-type="text/css"/>',
        ];
        foreach ($assets as $path => $asset) {
            $items[] = '<item id="image-'.basename($path, '.'.pathinfo($path, PATHINFO_EXTENSION)).'" href="'.self::xml($path).'" media-type="'.self::xml($asset['mime_type']).'"/>';
        }
        $identifier = 'urn:uuid:'.Str::uuid();
        $creatorRole = $book->book_type === 'edited' ? 'edt' : 'aut';
        $creators = '';
        foreach ($book->contributorNames() as $index => $creator) {
            $creatorId = 'creator-'.$index;
            $creators .= '<dc:creator id="'.$creatorId.'">'.self::xml($creator).'</dc:creator>'
                .'<meta refines="#'.$creatorId.'" property="role" scheme="marc:relators">'.$creatorRole.'</meta>';
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<package xmlns="http://www.idpf.org/2007/opf" version="3.0" unique-identifier="book-id" xml:lang="en" prefix="dcterms: http://purl.org/dc/terms/">'
            .'<metadata xmlns:dc="http://purl.org/dc/elements/1.1/">'
            .'<dc:identifier id="book-id">'.$identifier.'</dc:identifier>'
            .'<dc:title>'.self::xml($book->title).'</dc:title>'
            .$creators
            .'<dc:language>en</dc:language>'
            .'<dc:publisher>'.self::xml($metadata['imprint_name']).'</dc:publisher>'
            .'<dc:rights>'.self::xml($metadata['license']).'</dc:rights>'
            .'<dc:date>'.now()->utc()->format('Y-m-d\TH:i:s\Z').'</dc:date>'
            .'<meta property="dcterms:modified">'.now()->utc()->format('Y-m-d\TH:i:s\Z').'</meta>'
            .'</metadata><manifest>'.implode('', $items).'</manifest><spine><itemref idref="book"/></spine></package>';
    }

    private function epubBookXhtml(Book $book, array $metadata, string $sections): string
    {
        $creatorLabel = $book->book_type === 'edited' ? 'Volume Editors' : 'Authors';
        $creatorNames = implode(', ', $book->contributorNames());

        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<html xmlns="http://www.w3.org/1999/xhtml" xmlns:epub="http://www.idpf.org/2007/ops" xml:lang="en" lang="en">'
            .'<head><title>'.self::xml($book->title).'</title><link rel="stylesheet" type="text/css" href="style.css"/></head>'
            .'<body><section epub:type="titlepage"><h1>'.self::xml($book->title).'</h1><p>'.self::xml($creatorLabel.': '.$creatorNames).'</p>'
            .'<p>'.self::xml($metadata['imprint_name']).' · '.self::xml($metadata['country']).'</p>'
            .'<p>License: '.self::xml($metadata['license']).'</p></section>'
            .'<main epub:type="bodymatter">'.$sections.'</main></body></html>';
    }

    /**
     * @param Collection<int, BookNode> $nodes
     */
    private function epubNavigation(Book $book, Collection $nodes, array $indexMap): string
    {
        $links = '';
        foreach ($nodes as $node) {
            $links .= '<li><a href="book.xhtml#node-'.$node->id.'">'.self::xml($this->indexedNodeTitle($node, $indexMap)).'</a></li>';
            $links .= $this->epubNavigationChildren($node->children, $indexMap);
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<html xmlns="http://www.w3.org/1999/xhtml" xmlns:epub="http://www.idpf.org/2007/ops" xml:lang="en" lang="en">'
            .'<head><title>'.self::xml($book->title).' contents</title></head><body>'
            .'<nav epub:type="toc" id="toc"><h1>Contents</h1><ol>'.$links.'</ol></nav></body></html>';
    }

    /**
     * @param Collection<int, BookNode> $nodes
     */
    private function epubNavigationChildren(Collection $nodes, array $indexMap): string
    {
        if ($nodes->isEmpty()) {
            return '';
        }
        $links = '';
        foreach ($nodes as $node) {
            $links .= '<li><a href="book.xhtml#node-'.$node->id.'">'.self::xml($this->indexedNodeTitle($node, $indexMap)).'</a>'
                .$this->epubNavigationChildren($node->children, $indexMap).'</li>';
        }

        return '<ol>'.$links.'</ol>';
    }

    private function epubStylesheet(): string
    {
        return 'body{font-family:serif;line-height:1.7;margin:5%}h1,h2,h3,h4,h5,h6{line-height:1.25}.book-node-heading--level-1{font-size:1.75em;margin-left:0}.book-node-heading--level-2{font-size:1.4em;margin-left:24px}.book-node-heading--level-3{font-size:1.2em;margin-left:48px}.book-node-heading--level-4{font-size:1.05em;margin-left:72px}.book-node-heading--level-5{font-size:1em;margin-left:96px}.chapter-references p,.chapter-references li,#book-references p,#book-references li{padding-left:2em;text-indent:-2em;text-align:left;margin:0 0 .9em}.chapter-references ul,.chapter-references ol,#book-references ul,#book-references ol{list-style:none;padding-left:0;margin:0}img{max-width:100%;height:auto}table{max-width:100%;border-collapse:collapse}th,td{border:1px solid;padding:.3em}';
    }

    /**
     * @param array<int, string> $indexMap
     */
    private function indexedNodeTitle(BookNode $node, array $indexMap): string
    {
        $index = $indexMap[$node->id] ?? '';
        $legacyPrefix = $node->depth === 1
            ? '/^(?:chapter\s+\d+\b\s*[:.]?\s*|\d+\.\s*)/i'
            : '/^\d+(?:\.\d+)*\.?\s+/';
        $cleanTitle = trim(preg_replace($legacyPrefix, '', $node->title) ?? $node->title);

        return $index === '' ? $node->title : $index.'. '.($cleanTitle !== '' ? $cleanTitle : $node->title);
    }

    private function containerXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<container xmlns="urn:oasis:names:tc:opendocument:xmlns:container" version="1.0">'
            .'<rootfiles><rootfile full-path="OEBPS/content.opf" media-type="application/oebps-package+xml"/></rootfiles></container>';
    }

    private function addEpubEntry(ZipArchive $zip, string $path, string $contents): void
    {
        if (! $zip->addFromString($path, $contents)) {
            throw new RuntimeException('The EPUB archive could not add '.$path.'.');
        }
    }

    private function escapeBibtex(string $value): string
    {
        return strtr($value, [
            '\\' => '\\textbackslash{}',
            '{' => '\\{',
            '}' => '\\}',
            '&' => '\\&',
            '%' => '\\%',
            '$' => '\\$',
            '#' => '\\#',
            '_' => '\\_',
        ]);
    }

    private static function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
