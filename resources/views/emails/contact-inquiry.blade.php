<h1>RASA Ebooks Contact Inquiry</h1>
<p><strong>From:</strong> {{ $inquiry['name'] }} &lt;{{ $inquiry['email'] }}&gt;</p>
<p><strong>Subject:</strong> {{ $inquiry['subject'] }}</p>
<p><strong>Message:</strong><br>{!! nl2br(e($inquiry['message'])) !!}</p>
