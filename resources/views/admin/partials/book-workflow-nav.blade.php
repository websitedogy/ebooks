<nav class="book-workflow-nav" aria-label="Book setup steps">
    <a href="{{ route('admin.books.details.edit', $book) }}" @if($activeStep === 'details') aria-current="step" @endif>1. Book Details</a>
    <a href="{{ route('admin.books.edit', $book) }}#chapter-editor" @if($activeStep === 'chapters') aria-current="step" @endif>2. Chapters &amp; Content</a>
    <a href="{{ route('admin.books.materials.edit', $book) }}" @if($activeStep === 'materials') aria-current="step" @endif>3. Preliminary Pages &amp; Files</a>
</nav>
