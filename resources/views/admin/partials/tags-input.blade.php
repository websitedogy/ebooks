@php($rawValue = is_array($value ?? null) ? implode(', ', $value) : (string) ($value ?? ''))
<div class="tags-field" data-tags-input>
    <input type="hidden" name="{{ $name ?? 'keywords' }}" value="{{ $rawValue }}" data-tags-hidden>
    <div class="tags-chip-list" data-tags-list></div>
    <input
        type="text"
        id="{{ $inputId ?? 'chapter-tags' }}"
        class="tags-entry-input"
        placeholder="{{ $placeholder ?? 'e.g. distributed systems, consensus' }}"
        autocomplete="off"
        data-tags-entry
    >
</div>
