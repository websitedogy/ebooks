<?php

namespace App\Jobs;

use App\Models\BookProcessingRun;
use App\Services\BookDocumentProcessor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ProcessBookDocument implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 600;

    public function __construct(public readonly int $processingRunId)
    {
    }

    public function handle(BookDocumentProcessor $processor): void
    {
        $run = BookProcessingRun::with('book')->findOrFail($this->processingRunId);
        $run->update([
            'status' => 'processing',
            'started_at' => now(),
            'error_message' => null,
        ]);
        $run->book->update(['publication_status' => 'processing']);

        try {
            $processor->process($run);
            $run->update([
                'status' => 'review',
                'finished_at' => now(),
                'error_message' => null,
            ]);
        } catch (Throwable $exception) {
            $isFinalAttempt = $this->attempts() >= $this->tries || config('queue.default') === 'sync';
            $run->update([
                'status' => $isFinalAttempt ? 'failed' : 'processing',
                'finished_at' => $isFinalAttempt ? now() : null,
                'error_message' => mb_substr($exception->getMessage(), 0, 4000),
            ]);
            $run->book->update([
                'publication_status' => $isFinalAttempt ? 'failed' : 'processing',
                'published_at' => null,
            ]);

            throw $exception;
        }
    }
}
