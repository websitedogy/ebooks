<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookMaterial;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

class PreliminaryPdfRenderer
{
    public function countPages(string $pdfPath): int
    {
        if (extension_loaded('imagick')) {
            try {
                $imagick = new \Imagick();
                $imagick->pingImage($pdfPath);
                $count = $imagick->getNumberImages();
                $imagick->clear();

                if ($count > 0) {
                    return $count;
                }
            } catch (\Throwable) {
                // Fall back to Ghostscript page counting.
            }
        }

        $gsBinary = $this->resolveGhostscriptBinary();
        $process = new Process([
            $gsBinary,
            '-q',
            '-dNODISPLAY',
            '-dNOSAFER',
            '-c',
            '('.str_replace(['\\', '(', ')'], ['/', '\\(', '\\)'], $pdfPath).') (r) file runpdfbegin pdfpagecount = quit',
        ]);
        $process->setTimeout(0);
        $process->run();

        if ($process->isSuccessful()) {
            $output = trim($process->getOutput());
            if (preg_match('/(\d+)\s*$/', $output, $matches) === 1) {
                return (int) $matches[1];
            }
        }

        throw ValidationException::withMessages([
            'preliminary_pdf' => 'Could not read pages from the uploaded PDF. Ensure it is a valid, unencrypted PDF file.',
        ]);
    }

    /**
     * @return list<BookMaterial>
     */
    public function renderAndStore(Book $book, UploadedFile $file): array
    {
        $maxPages = config('rasa_publishing.max_preliminary_pdf_pages');
        $sourcePath = $file->getRealPath();
        if (! $sourcePath || ! is_file($sourcePath)) {
            throw ValidationException::withMessages([
                'preliminary_pdf' => 'The uploaded PDF file could not be read.',
            ]);
        }

        $pageCount = $this->countPages($sourcePath);
        if ($pageCount < 1) {
            throw ValidationException::withMessages([
                'preliminary_pdf' => 'The uploaded PDF contains no pages.',
            ]);
        }
        if (is_int($maxPages) && $maxPages > 0 && $pageCount > $maxPages) {
            throw ValidationException::withMessages([
                'preliminary_pdf' => "The preliminary PDF may contain at most {$maxPages} pages (uploaded file has {$pageCount} pages).",
            ]);
        }

        $workingDir = storage_path('app/private/publishing/tmp/prelim-'.$book->id.'-'.Str::uuid());
        File::ensureDirectoryExists($workingDir);

        try {
            $renderedFiles = $this->renderPagesToDirectory($sourcePath, $workingDir);
            if ($renderedFiles === []) {
                throw new \RuntimeException('No page images were generated from the uploaded PDF.');
            }

            $this->deleteExistingPages($book);

            $created = [];
            $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: 'preliminary';
            foreach ($renderedFiles as $index => $pngPath) {
                $pageNumber = $index + 1;
                $storagePath = sprintf('books/%d/preliminary-pages/%s-page-%02d.png', $book->id, Str::random(10), $pageNumber);
                $contents = File::get($pngPath);
                Storage::disk('publishing_private')->put($storagePath, $contents);

                $created[] = $book->materials()->create([
                    'category' => 'preliminary_page',
                    'title' => "Page {$pageNumber}",
                    'storage_path' => $storagePath,
                    'mime_type' => 'image/png',
                    'original_name' => Str::limit($baseName, 200, '')."-page-{$pageNumber}.png",
                    'size_bytes' => strlen($contents),
                    'sort_order' => $pageNumber,
                ]);
            }

            return $created;
        } finally {
            File::deleteDirectory($workingDir);
        }
    }

    public function deleteExistingPages(Book $book): void
    {
        $existing = $book->materials()->where('category', 'preliminary_page')->get();
        foreach ($existing as $material) {
            if ($material->storage_path) {
                Storage::disk('publishing_private')->delete($material->storage_path);
            }
            $material->delete();
        }
    }

    /**
     * @return list<string>
     */
    private function renderPagesToDirectory(string $pdfPath, string $workingDir): array
    {
        if (extension_loaded('imagick')) {
            try {
                $imagick = new \Imagick();
                $imagick->setResolution(300, 300);
                $imagick->readImage($pdfPath);
                $paths = [];
                foreach ($imagick as $index => $page) {
                    $page->setImageBackgroundColor('white');
                    $page->setImageAlphaChannel(\Imagick::ALPHACHANNEL_REMOVE);
                    $page->setImageCompressionQuality(100);
                    $page->setImageFormat('png');
                    $outputPath = sprintf('%s%spage-%03d.png', $workingDir, DIRECTORY_SEPARATOR, $index + 1);
                    $page->writeImage($outputPath);
                    $paths[] = $outputPath;
                }
                $imagick->clear();

                if ($paths !== []) {
                    return $paths;
                }
            } catch (\Throwable) {
                // Fall back to Ghostscript CLI rendering.
            }
        }

        $gsBinary = $this->resolveGhostscriptBinary();
        $outputPattern = $workingDir.DIRECTORY_SEPARATOR.'page-%03d.png';
        $process = new Process([
            $gsBinary,
            '-dSAFER',
            '-dBATCH',
            '-dNOPAUSE',
            '-sDEVICE=png16m',
            '-r300',
            '-dTextAlphaBits=4',
            '-dGraphicsAlphaBits=4',
            '-sOutputFile='.$outputPattern,
            $pdfPath,
        ]);
        $process->setTimeout(0);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new \RuntimeException('Ghostscript could not render the uploaded PDF pages: '.$process->getErrorOutput());
        }

        $files = glob($workingDir.DIRECTORY_SEPARATOR.'page-*.png') ?: [];
        sort($files, SORT_NATURAL);

        return $files;
    }

    private function resolveGhostscriptBinary(): string
    {
        $configured = trim((string) config('rasa_publishing.ghostscript_binary'));
        if ($configured !== '' && (is_file($configured) || $this->binaryExists($configured))) {
            return $configured;
        }

        foreach (['gswin64c', 'gswin32c', 'gs'] as $candidate) {
            if ($this->binaryExists($candidate)) {
                return $candidate;
            }
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $matches = glob('C:\\Program Files\\gs\\gs*\\bin\\gswin64c.exe') ?: [];
            rsort($matches, SORT_NATURAL);
            if ($matches !== [] && is_file($matches[0])) {
                return $matches[0];
            }
        }

        throw new \RuntimeException('Ghostscript is unavailable. Install Ghostscript and configure RASA_GHOSTSCRIPT_BINARY.');
    }

    private function binaryExists(string $binary): bool
    {
        $checker = PHP_OS_FAMILY === 'Windows' ? ['where', $binary] : ['which', $binary];
        $process = new Process($checker);
        $process->run();

        return $process->isSuccessful();
    }
}
