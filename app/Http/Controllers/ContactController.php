<?php

namespace App\Http\Controllers;

use App\Mail\ContactInquiryNotice;
use App\Support\OutboundMailConfiguration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ContactController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        if (! OutboundMailConfiguration::isReady()) {
            return response()->json([
                'message' => 'The contact form is not available until email delivery is configured. Please email support@rasaedu.org directly.',
            ], 503);
        }

        try {
            Mail::to(config('services.rasa_proposals.support_email'))
                ->send(new ContactInquiryNotice($validated));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return response()->json([
                'message' => 'We could not deliver your message. Please email support@rasaedu.org directly.',
            ], 502);
        }

        return response()->json([
            'message' => 'Thank you for contacting RASA Ebooks. Your inquiry has been sent to our support team.',
        ], 201);
    }
}
