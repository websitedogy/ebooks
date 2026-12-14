<?php

namespace App\Http\Controllers;

use App\Mail\ProposalSubmissionNotice;
use App\Mail\ProposalSubmissionReceipt;
use App\Models\BookProposal;
use App\Support\OutboundMailConfiguration;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ProposalSubmissionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'author_name' => ['required', 'string', 'max:160'],
            'author_email' => ['required', 'email:rfc', 'max:255'],
            'book_title' => ['required', 'string', 'max:255'],
            'book_subtitle' => ['nullable', 'string', 'max:255'],
            'book_category' => ['required', 'in:Authored Book,Monograph,Edited Volume,Reference Book'],
            'author_editor_information' => ['required', 'string', 'max:10000'],
            'overview_scope' => [
                'required',
                'string',
                'max:12000',
                function (string $attribute, mixed $value, Closure $fail) {
                    preg_match_all('/[\p{L}\p{N}]+(?:[\'’\-][\p{L}\p{N}]+)*/u', $value, $words);
                    $count = count($words[0]);
                    if ($count < 500 || $count > 800) {
                        $fail('The overview and scope must be between 500 and 800 words. Current count: '.$count.'.');
                    }
                },
            ],
            'table_of_contents' => ['required', 'string', 'max:30000'],
            'target_readership' => ['required', 'string', 'max:2000'],
            'completion_date' => ['required', 'date'],
            'proposal_document' => ['required', 'file', 'mimes:doc,docx,pdf'],
        ]);

        $proposalFile = $request->file('proposal_document');
        $storedPath = $proposalFile->store('book-proposals', 'local');
        if (! $storedPath) {
            throw new RuntimeException('The proposal document could not be stored.');
        }

        $proposalDetails = collect($validated)->except('proposal_document')->all();
        $proposalRecord = BookProposal::create($proposalDetails + [
            'proposal_document_path' => $storedPath,
            'proposal_document_original_name' => $proposalFile->getClientOriginalName(),
        ]);
        $proposal = $proposalDetails + ['submission_id' => $proposalRecord->id];

        if (! OutboundMailConfiguration::isReady()) {
            return response()->json([
                'message' => "Your proposal was saved as submission #{$proposalRecord->id}, but email delivery is not configured, so the Editorial Office and receipt emails were not sent. Do not resubmit; email editor.ebooks@rasaedu.org and quote this submission number.",
                'submission_id' => $proposalRecord->id,
            ], 503);
        }

        try {
            Mail::to(config('services.rasa_proposals.editor_email'))
                ->send(new ProposalSubmissionNotice($proposal, $proposalFile));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return response()->json([
                'message' => "Your proposal was saved as submission #{$proposalRecord->id}, but we could not notify the Editorial Office. Do not resubmit; email editor.ebooks@rasaedu.org and quote this submission number.",
                'submission_id' => $proposalRecord->id,
            ], 502);
        }

        $proposalRecord->editor_notified_at = now();
        $proposalRecord->status = 'pending_review';
        $proposalRecord->save();

        try {
            Mail::to($validated['author_email'])
                ->send(new ProposalSubmissionReceipt($validated['author_name'], $validated['book_title']));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return response()->json([
                'message' => "Your proposal was saved and sent to the Editorial Office as submission #{$proposalRecord->id}, but the confirmation email could not be sent. Do not resubmit; contact support and quote this submission number.",
                'submission_id' => $proposalRecord->id,
            ], 502);
        }

        $proposalRecord->author_receipt_sent_at = now();
        $proposalRecord->save();

        return response()->json([
            'message' => 'Thank you! Your book proposal has been successfully submitted to the RASA Ebooks Editorial Office. A confirmation receipt has been sent to your email. Our editorial board will review your proposal and respond within 2–3 weeks.',
            'submission_id' => $proposalRecord->id,
        ], 201);
    }
}
