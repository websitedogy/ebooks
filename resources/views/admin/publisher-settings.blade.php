@extends('portal.layout')

@section('title', 'Publisher Settings | RASA Ebooks')

@section('content')
<div class="create-book-page">
    <a class="admin-breadcrumb" href="{{ route('admin.index') }}">← Publishing Dashboard</a>
    <div class="create-book-heading" style="justify-content:space-between;flex-wrap:wrap">
        <div>
            <h1>Publisher Settings</h1>
            <p>Set organization-wide defaults that are automatically saved with every new book.</p>
        </div>
        <a class="button secondary" href="{{ route('admin.seo.categories.index') }}">Manage Category SEO</a>
    </div>

    @if($errors->any())
        <div class="alert error" role="alert">
            <strong>Please correct the following:</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card create-book-card">
        <form method="post" action="{{ route('admin.publisher-settings.update') }}">
            @csrf @method('put')
            <div class="create-book-fields">
                <div>
                    <label for="publisher_name">Publisher Name</label>
                    <input id="publisher_name" name="publisher_name" value="{{ old('publisher_name', $settings->publisher_name) }}" required maxlength="255">
                </div>
                <div>
                    <label for="imprint_name">Imprint Name</label>
                    <input id="imprint_name" name="imprint_name" value="{{ old('imprint_name', $settings->imprint_name) }}" required maxlength="255">
                </div>
                <div>
                    <label for="publisher_website">Publisher Website</label>
                    <input id="publisher_website" name="publisher_website" value="{{ old('publisher_website', $settings->publisher_website) }}" required maxlength="255" inputmode="url">
                </div>
                <div>
                    <label for="ebook_portal">Ebook Portal</label>
                    <input id="ebook_portal" name="ebook_portal" value="{{ old('ebook_portal', $settings->ebook_portal) }}" required maxlength="255" inputmode="url">
                </div>
                <div>
                    <label for="publisher_ringgold">Publisher Ringgold ID <span class="field-optional">(Optional)</span></label>
                    <input id="publisher_ringgold" name="publisher_ringgold" value="{{ old('publisher_ringgold', $settings->publisher_ringgold) }}" maxlength="32" inputmode="numeric">
                    @error('publisher_ringgold')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="publisher_isni">Publisher ISNI <span class="field-optional">(Optional)</span></label>
                    <input id="publisher_isni" name="publisher_isni" value="{{ old('publisher_isni', $settings->publisher_isni) }}" placeholder="0000 0000 0000 0000" maxlength="23">
                    <small>Enter the publisher’s ISNI; its standard URL will be generated automatically.</small>
                    @error('publisher_isni')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="country">Country</label>
                    <input id="country" name="country" value="{{ old('country', $settings->country) }}" required maxlength="100">
                </div>
                <div>
                    <label for="doi_prefix">DOI Prefix</label>
                    <input id="doi_prefix" name="doi_prefix" value="{{ old('doi_prefix', $settings->doi_prefix) }}" required maxlength="32" pattern="10\.[0-9]{4,9}" aria-describedby="doi-prefix-help">
                    <small id="doi-prefix-help">Enter a prefix such as 10.67511.</small>
                </div>
                <div>
                    <label for="default_license">Default License</label>
                    <select id="default_license" name="default_license" required>
                        @foreach($licenseOptions as $license)
                            <option value="{{ $license }}" @selected(old('default_license', $settings->default_license) === $license)>{{ $license }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <fieldset>
                <legend>Citation Styles Available</legend>
                @foreach($citationStyleOptions as $style)
                    <label class="filter-option"><input type="checkbox" name="citation_styles[]" value="{{ $style }}" @checked(in_array($style, old('citation_styles', $settings->citation_styles), true))> {{ $style }}</label>
                @endforeach
            </fieldset>

            <fieldset>
                <legend>Citation Export Formats</legend>
                @foreach($exportFormatOptions as $format)
                    <label class="filter-option"><input type="checkbox" name="export_formats[]" value="{{ $format }}" @checked(in_array($format, old('export_formats', $settings->export_formats), true))> {{ strtoupper($format) }}</label>
                @endforeach
            </fieldset>

            <div class="actions create-book-actions">
                <button class="button-primary" type="submit">Save Publisher Settings</button>
                <a class="button button-secondary" href="{{ route('admin.index') }}">Cancel</a>
            </div>
        </form>
    </section>

    <section class="card create-book-card" style="margin-top:20px" aria-labelledby="admin-password-heading">
        <h2 id="admin-password-heading" style="margin:0 0 6px;font-size:20px">Update Admin Password</h2>
        <p class="muted" style="margin:0 0 16px;font-size:13px">Change your administrator login password. Minimum 8 characters required.</p>

        @if($errors->passwordUpdate->any())
            <div class="alert error" role="alert">
                <strong>Please correct the following:</strong>
                <ul>@foreach($errors->passwordUpdate->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="post" action="{{ route('admin.password.update') }}">
            @csrf @method('put')
            <div class="create-book-fields">
                <div>
                    <label for="current_password">Current Password <span class="required-mark">*</span></label>
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                    @if($errors->passwordUpdate->has('current_password'))
                        <p class="error">{{ $errors->passwordUpdate->first('current_password') }}</p>
                    @endif
                </div>
                <div>
                    <label for="new_password">New Password <span class="required-mark">*</span></label>
                    <input id="new_password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                    @if($errors->passwordUpdate->has('password'))
                        <p class="error">{{ $errors->passwordUpdate->first('password') }}</p>
                    @endif
                </div>
                <div>
                    <label for="password_confirmation">Confirm New Password <span class="required-mark">*</span></label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
                </div>
            </div>

            <div class="actions create-book-actions">
                <button class="button-primary" type="submit">Update Password</button>
            </div>
        </form>
    </section>
</div>
@endsection
