<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookMedia;
use App\Models\BookNode;
use App\Models\BookProcessingRun;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpWord\IOFactory;
use Symfony\Component\Process\Exception\ProcessStartFailedException;
use Symfony\Component\Process\Process;
use Throwable;
use ZipArchive;

class BookDocumentProcessor
{
    private const MAX_IMAGE_BYTES = 15_000_000;

    private const ALLOWED_IMAGE_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    public function process(BookProcessingRun $run): void
    {
        $book = $run->book;
        $sourcePath = Storage::disk('publishing_private')->path($run->source_path);
        $workingDirectory = storage_path('app/private/publishing/tmp/'.$run->id.'-'.Str::uuid());
        $newMediaPaths = [];
        $treeCommitted = false;

        if (! is_file($sourcePath)) {
            throw new \RuntimeException('The private source document is missing.');
        }

        File::ensureDirectoryExists($workingDirectory);

        try {
            $documentPath = $sourcePath;

            if ($run->source_extension === 'doc') {
                $documentPath = $this->convertLegacyDocument($sourcePath, $workingDirectory);
            }

            $this->validateDocxArchive($documentPath);
            $word = IOFactory::createReader('Word2007')->load($documentPath);
            $html = IOFactory::createWriter($word, 'HTML')->getContent();
            $blocks = $this->readDocumentBlocks($html);

            if ($blocks === []) {
                throw new \RuntimeException('The document contains no readable text or content blocks.');
            }
            if (count($blocks) > 30000) {
                throw new \RuntimeException('The document contains too many content blocks to process safely.');
            }

            $oldMediaPaths = $book->media()->pluck('storage_path')->all();
            DB::transaction(function () use ($book, $blocks, &$newMediaPaths): void {
                $book->media()->delete();
                $book->nodes()->delete();
                $this->storeDocumentTree($book, $blocks, $newMediaPaths);
                $book->update([
                    'publication_status' => 'review',
                    'published_at' => null,
                    'table_of_contents' => $book->nodes()
                        ->whereNull('parent_id')
                        ->orderBy('sort_order')
                        ->pluck('title')
                        ->implode("\n"),
                ]);
            });
            $treeCommitted = true;

            foreach ($oldMediaPaths as $path) {
                try {
                    if (! Storage::disk('publishing_private')->delete($path)) {
                        Log::warning('A replaced book media file could not be removed.', ['path' => $path, 'book_id' => $book->id]);
                    }
                } catch (Throwable $cleanupException) {
                    Log::warning('A replaced book media file could not be removed.', [
                        'path' => $path,
                        'book_id' => $book->id,
                        'exception' => $cleanupException->getMessage(),
                    ]);
                }
            }
        } catch (Throwable $exception) {
            if (! $treeCommitted) {
                foreach ($newMediaPaths as $path) {
                    Storage::disk('publishing_private')->delete($path);
                }
            }

            throw $exception;
        } finally {
            File::deleteDirectory($workingDirectory);
        }
    }

    private function convertLegacyDocument(string $sourcePath, string $workingDirectory): string
    {
        if (! $this->hasLegacyWordSignature($sourcePath)) {
            throw new \RuntimeException('The uploaded .doc file is not a valid legacy Word document.');
        }

        $binary = (string) config('rasa_publishing.libreoffice_binary');
        $process = new Process([
            $binary,
            '--headless',
            '--convert-to',
            'docx',
            '--outdir',
            $workingDirectory,
            $sourcePath,
        ]);
        $process->setTimeout(300);
        try {
            $process->run();
        } catch (ProcessStartFailedException $exception) {
            throw new \RuntimeException('LibreOffice is unavailable. Install it on the server and configure LIBREOFFICE_BINARY.', 0, $exception);
        }

        $convertedPath = $workingDirectory.DIRECTORY_SEPARATOR.pathinfo($sourcePath, PATHINFO_FILENAME).'.docx';
        if (! $process->isSuccessful() || ! is_file($convertedPath)) {
            throw new \RuntimeException('LibreOffice could not convert this .doc file. Confirm LibreOffice is installed and LIBREOFFICE_BINARY is configured.');
        }

        return $convertedPath;
    }

    private function hasLegacyWordSignature(string $path): bool
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return false;
        }

        try {
            return fread($handle, 8) === hex2bin('D0CF11E0A1B11AE1');
        } finally {
            fclose($handle);
        }
    }

    private function validateDocxArchive(string $path): void
    {
        $archive = new ZipArchive();
        if ($archive->open($path) !== true) {
            throw new \RuntimeException('The uploaded document is not a readable DOCX archive.');
        }

        try {
            $entryCount = $archive->numFiles;
            if ($entryCount < 1 || $entryCount > (int) config('rasa_publishing.max_archive_entries')) {
                throw new \RuntimeException('The DOCX archive has an invalid number of entries.');
            }

            $totalExpandedBytes = 0;
            $hasDocument = false;
            $hasContentTypes = false;

            for ($index = 0; $index < $entryCount; $index++) {
                $stat = $archive->statIndex($index);
                if ($stat === false) {
                    throw new \RuntimeException('The DOCX archive contains an unreadable entry.');
                }

                $name = str_replace('\\', '/', (string) ($stat['name'] ?? ''));
                if ($name === '' || str_starts_with($name, '/') || preg_match('#(^|/)\.\.(/|$)#', $name)) {
                    throw new \RuntimeException('The DOCX archive contains an unsafe file path.');
                }

                $totalExpandedBytes += (int) ($stat['size'] ?? 0);
                if ($totalExpandedBytes > (int) config('rasa_publishing.max_expanded_bytes')) {
                    throw new \RuntimeException('The expanded DOCX archive exceeds the processing size limit.');
                }

                if ($name === 'word/document.xml') {
                    $hasDocument = true;
                } elseif ($name === '[Content_Types].xml') {
                    $hasContentTypes = true;
                }

                if (strtolower($name) === 'word/vbaproject.bin') {
                    throw new \RuntimeException('Macro-enabled Word documents are not accepted.');
                }

                if (str_ends_with($name, '.rels')) {
                    $relationships = $archive->getFromIndex($index);
                    if ($relationships !== false && preg_match('/<Relationship\b(?=[^>]*\bTargetMode\s*=\s*["\']External["\'])(?=[^>]*\bType\s*=\s*["\'][^"\']*\/image["\'])[^>]*>/i', $relationships)) {
                        throw new \RuntimeException('DOCX files containing externally hosted images are not accepted.');
                    }
                }
            }

            if (! $hasDocument || ! $hasContentTypes) {
                throw new \RuntimeException('The uploaded archive is missing required DOCX document parts.');
            }
        } finally {
            $archive->close();
        }
    }

    /**
     * @return list<array{html: string, heading_level: int|null, heading: string}>
     */
    private function readDocumentBlocks(string $html): array
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        try {
            if (! $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT)) {
                throw new \RuntimeException('The converted document could not be read as HTML.');
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $body = $document->getElementsByTagName('body')->item(0);
        if (! $body) {
            return [];
        }

        $blocks = [];
        $this->collectBlocks($body, $document, $blocks);

        return $blocks;
    }

    /**
     * @param list<array{html: string, heading_level: int|null, heading: string}> $blocks
     */
    private function collectBlocks(DOMNode $node, DOMDocument $document, array &$blocks): void
    {
        foreach ($node->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);
            if ($tag === 'div' || $tag === 'body') {
                $this->collectBlocks($child, $document, $blocks);
                continue;
            }

            if (preg_match('/^h([1-6])$/', $tag, $matches)) {
                $blocks[] = [
                    'html' => $document->saveHTML($child) ?: '',
                    'heading_level' => (int) $matches[1],
                    'heading' => trim($child->textContent),
                ];
                continue;
            }

            $blocks[] = [
                'html' => $document->saveHTML($child) ?: '',
                'heading_level' => null,
                'heading' => '',
            ];
        }
    }

    /**
     * @param list<array{html: string, heading_level: int|null, heading: string}> $blocks
     * @param list<string> $newMediaPaths
     */
    private function storeDocumentTree(Book $book, array $blocks, array &$newMediaPaths): void
    {
        $sanitizer = app(BookHtmlSanitizer::class);
        $stack = [];
        $siblingOrders = [];
        $nodeContent = [];
        $headingCount = 0;

        foreach ($blocks as $block) {
            $level = $block['heading_level'];
            if ($level !== null && $level <= 6 && $block['heading'] !== '') {
                $depth = min(max($level, 1), 6);
                $parentId = $depth > 1 ? ($stack[$depth - 1] ?? null) : null;
                if ($parentId === null) {
                    $depth = 1;
                }
                $parentKey = $parentId ?? 0;
                $order = ($siblingOrders[$parentKey] ?? 0) + 1;
                if ($order > 65535) {
                    throw new \RuntimeException('The document contains too many sections.');
                }
                $siblingOrders[$parentKey] = $order;

                $node = BookNode::create([
                    'book_id' => $book->id,
                    'parent_id' => $parentId,
                    'node_type' => $depth === 1 ? 'chapter' : ($depth === 2 ? 'section' : 'subsection'),
                    'title' => Str::limit($block['heading'], 255, ''),
                    'slug' => Str::slug($block['heading']).'-'.Str::lower(Str::random(6)),
                    'sort_order' => $order,
                    'depth' => $depth,
                    'content_html' => '',
                ]);
                $stack[$depth] = $node->id;
                $stack = array_slice($stack, 0, $depth, true);
                $nodeContent[$node->id] = '';
                $headingCount++;
                continue;
            }

            $nodeId = end($stack);
            if (! $nodeId) {
                $node = BookNode::create([
                    'book_id' => $book->id,
                    'parent_id' => null,
                    'node_type' => 'chapter',
                    'title' => 'Full text',
                    'slug' => 'full-text',
                    'sort_order' => 1,
                    'depth' => 1,
                    'content_html' => '',
                ]);
                $stack[1] = $node->id;
                $nodeContent[$node->id] = '';
                $nodeId = $node->id;
            }

            $node = BookNode::findOrFail($nodeId);
            $html = $this->replaceEmbeddedImages($block['html'], $book, $node, $newMediaPaths);
            $nodeContent[$nodeId] .= $sanitizer->sanitize($html);
        }

        if ($headingCount === 0 && $nodeContent === []) {
            throw new \RuntimeException('The document did not contain publishable content.');
        }

        foreach ($nodeContent as $nodeId => $content) {
            BookNode::whereKey($nodeId)->update(['content_html' => $content]);
        }
    }

    private function replaceEmbeddedImages(string $html, Book $book, BookNode $node, array &$newMediaPaths): string
    {
        if (! str_contains(strtolower($html), '<img')) {
            return $html;
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="UTF-8"><div id="rasa-fragment">'.$html.'</div>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $xpath = new DOMXPath($document);
        foreach ($xpath->query('//*[@id="rasa-fragment"]//img') ?: [] as $image) {
            if (! $image instanceof DOMElement) {
                continue;
            }

            $source = $image->getAttribute('src');
            if (! preg_match('#^data:image/(jpeg|png|gif|webp);base64,([A-Za-z0-9+/=\r\n]+)$#i', $source, $matches)) {
                throw new \RuntimeException('The document contains an unsupported or externally hosted image.');
            }

            $bytes = base64_decode(preg_replace('/\s+/', '', $matches[2]), true);
            if ($bytes === false || strlen($bytes) === 0 || strlen($bytes) > self::MAX_IMAGE_BYTES) {
                throw new \RuntimeException('An embedded image is invalid or exceeds the image size limit.');
            }

            $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
            if (! is_string($mime) || ! isset(self::ALLOWED_IMAGE_TYPES[$mime])) {
                throw new \RuntimeException('The document contains an unsupported image format.');
            }

            $dimensions = @getimagesizefromstring($bytes);
            if ($dimensions === false || ($dimensions[0] * $dimensions[1]) > 40_000_000) {
                throw new \RuntimeException('An embedded image has invalid or excessive dimensions.');
            }

            $extension = self::ALLOWED_IMAGE_TYPES[$mime];
            $path = 'books/'.$book->id.'/media/'.Str::uuid().'.'.$extension;
            Storage::disk('publishing_private')->put($path, $bytes);
            $newMediaPaths[] = $path;

            $media = BookMedia::create([
                'book_id' => $book->id,
                'book_node_id' => $node->id,
                'storage_path' => $path,
                'mime_type' => $mime,
                'original_name' => null,
                'alt_text' => Str::limit($image->getAttribute('alt'), 255),
                'size_bytes' => strlen($bytes),
            ]);
            $image->setAttribute('src', route('books.media', ['slug' => $book->slug, 'media' => $media->id]));
            $image->removeAttribute('style');
            $image->removeAttribute('onerror');
        }

        $wrapper = $document->getElementById('rasa-fragment');
        if (! $wrapper) {
            return '';
        }

        $result = '';
        foreach ($wrapper->childNodes as $child) {
            $result .= $document->saveHTML($child);
        }

        return $result;
    }

}
