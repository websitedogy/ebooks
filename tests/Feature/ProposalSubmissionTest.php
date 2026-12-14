<?php

namespace Tests\Feature;

use App\Mail\ProposalSubmissionNotice;
use App\Mail\ProposalSubmissionReceipt;
use App\Models\BookProposal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProposalSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_valid_proposal_sends_editor_notice_with_file_and_author_receipt(): void
    {
        config([
            'mail.default' => 'smtp',
            'services.rasa_proposals.editor_email' => 'editor.ebooks@rasaedu.org',
        ]);
        Mail::fake();

        $response = $this->postJson('/submit-proposal', $this->validProposal());

        $response->assertCreated()
            ->assertJsonPath('message', 'Thank you! Your book proposal has been successfully submitted to the RASA Ebooks Editorial Office. A confirmation receipt has been sent to your email. Our editorial board will review your proposal and respond within 2–3 weeks.');

        $proposal = BookProposal::query()->firstOrFail();
        $this->assertSame('Research and Open Scholarship', $proposal->book_title);
        $this->assertSame('pending_review', $proposal->status);
        $this->assertNotNull($proposal->editor_notified_at);
        $this->assertNotNull($proposal->author_receipt_sent_at);
        Storage::disk('local')->assertExists($proposal->proposal_document_path);

        Mail::assertSent(ProposalSubmissionNotice::class, function (ProposalSubmissionNotice $mail) {
            return $mail->hasTo('editor.ebooks@rasaedu.org')
                && count($mail->attachments()) === 1
                && str_contains($mail->render(), 'Research and Open Scholarship')
                && str_contains($mail->render(), 'Submission ID:</strong> #1');
        });
        Mail::assertSent(ProposalSubmissionReceipt::class, fn (ProposalSubmissionReceipt $mail) => $mail->hasTo('author@example.org')
            && str_contains($mail->render(), '2–3 weeks'));
    }

    public function test_overview_must_contain_between_500_and_800_words(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $proposal = $this->validProposal();
        $proposal['overview_scope'] = str_repeat('scholarship ', 499);

        $this->postJson('/submit-proposal', $proposal)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('overview_scope');

        $this->assertDatabaseCount('book_proposals', 0);
        Mail::assertNothingSent();
    }

    public function test_submission_does_not_report_success_when_mail_is_only_logged(): void
    {
        config(['mail.default' => 'log']);
        Mail::fake();

        $this->postJson('/submit-proposal', $this->validProposal())
            ->assertStatus(503)
            ->assertJsonPath('message', 'Your proposal was saved as submission #1, but email delivery is not configured, so the Editorial Office and receipt emails were not sent. Do not resubmit; email editor.ebooks@rasaedu.org and quote this submission number.')
            ->assertJsonPath('submission_id', 1);

        $proposal = BookProposal::query()->firstOrFail();
        $this->assertSame('pending_notification', $proposal->status);
        Storage::disk('local')->assertExists($proposal->proposal_document_path);
        Mail::assertNothingSent();
    }

    public function test_proposal_form_accepts_a_docx_file_at_the_25_megabyte_limit(): void
    {
        config([
            'mail.default' => 'smtp',
            'services.rasa_proposals.editor_email' => 'editor.ebooks@rasaedu.org',
        ]);
        Mail::fake();
        $proposal = $this->validProposal();
        $proposal['proposal_document'] = UploadedFile::fake()->create(
            'proposal.docx',
            25600,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        );

        $this->postJson('/submit-proposal', $proposal)
            ->assertCreated();

        Mail::assertSent(ProposalSubmissionNotice::class);
        Mail::assertSent(ProposalSubmissionReceipt::class);
    }

    private function validProposal(): array
    {
        return [
            'author_name' => 'A. Researcher',
            'author_email' => 'author@example.org',
            'book_title' => 'Research and Open Scholarship',
            'book_subtitle' => 'Methods and Perspectives',
            'book_category' => 'Monograph',
            'author_editor_information' => 'A. Researcher, Professor, RASA University; author@example.org; ORCID 0000-0000-0000-0000. Biography: academic researcher.',
            'overview_scope' => str_repeat('scholarship ', 500),
            'table_of_contents' => "Introduction - 100-word chapter abstract\nChapter One - 100-word chapter abstract",
            'target_readership' => 'Researchers and postgraduate students',
            'completion_date' => '2027-05-01',
            'proposal_document' => UploadedFile::fake()->create('proposal.pdf', 10, 'application/pdf'),
        ];
    }
}
