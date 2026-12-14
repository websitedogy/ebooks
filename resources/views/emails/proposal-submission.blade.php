<h1>New RASA Ebooks proposal</h1>
<p>A book proposal has been submitted through the online portal.</p>
<p><strong>Submission ID:</strong> #{{ $proposal['submission_id'] }}</p>

<h2>Contact author</h2>
<p>{{ $proposal['author_name'] }} &lt;{{ $proposal['author_email'] }}&gt;</p>

<h2>Book details</h2>
<p><strong>Title:</strong> {{ $proposal['book_title'] }}</p>
@if (!empty($proposal['book_subtitle']))
    <p><strong>Subtitle:</strong> {{ $proposal['book_subtitle'] }}</p>
@endif
<p><strong>Category:</strong> {{ $proposal['book_category'] }}</p>
<p><strong>Authors / editors:</strong><br>{!! nl2br(e($proposal['author_editor_information'])) !!}</p>
<p><strong>Overview &amp; scope:</strong><br>{!! nl2br(e($proposal['overview_scope'])) !!}</p>
<p><strong>Table of contents and chapter abstracts:</strong><br>{!! nl2br(e($proposal['table_of_contents'])) !!}</p>
<p><strong>Target readership:</strong><br>{!! nl2br(e($proposal['target_readership'])) !!}</p>
<p><strong>Estimated completion date:</strong> {{ $proposal['completion_date'] }}</p>

<p>The author's proposal document is attached.</p>
