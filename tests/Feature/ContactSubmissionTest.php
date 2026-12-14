<?php

namespace Tests\Feature;

use App\Mail\ContactInquiryNotice;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactSubmissionTest extends TestCase
{
    public function test_valid_contact_inquiry_is_sent_to_support(): void
    {
        config([
            'mail.default' => 'smtp',
            'services.rasa_proposals.support_email' => 'support@rasaedu.org',
        ]);
        Mail::fake();

        $this->postJson('/contact', $this->validInquiry())
            ->assertCreated()
            ->assertJsonPath('message', 'Thank you for contacting RASA Ebooks. Your inquiry has been sent to our support team.');

        Mail::assertSent(ContactInquiryNotice::class, function (ContactInquiryNotice $mail) {
            return $mail->hasTo('support@rasaedu.org')
                && str_contains($mail->render(), 'I have a question about a book.');
        });
    }

    public function test_contact_form_requires_valid_contact_details(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();

        $this->postJson('/contact', [
            'name' => '',
            'email' => 'not-an-email',
            'subject' => '',
            'message' => '',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'subject', 'message']);

        Mail::assertNothingSent();
    }

    public function test_contact_form_does_not_report_success_when_mail_is_only_logged(): void
    {
        config(['mail.default' => 'log']);
        Mail::fake();

        $this->postJson('/contact', $this->validInquiry())
            ->assertStatus(503)
            ->assertJsonPath('message', 'The contact form is not available until email delivery is configured. Please email support@rasaedu.org directly.');

        Mail::assertNothingSent();
    }

    private function validInquiry(): array
    {
        return [
            'name' => 'A. Reader',
            'email' => 'reader@example.org',
            'subject' => 'Question about a book',
            'message' => 'I have a question about a book.',
        ];
    }
}
