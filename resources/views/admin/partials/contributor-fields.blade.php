@php($contributors = array_values($contributors ?: [['full_name' => '']]))
<div class="contributor-list" data-contributor-list data-field-prefix="{{ $fieldPrefix }}">
    @foreach($contributors as $index => $contributor)
        @php($hasOptionalContributorMeta = filled($contributor['first_name'] ?? null) || filled($contributor['last_name'] ?? null) || filled($contributor['orcid_id'] ?? null) || filled($contributor['email'] ?? null) || filled($contributor['institution'] ?? null) || filled($contributor['department'] ?? null) || filled($contributor['city'] ?? null) || filled($contributor['state'] ?? null) || filled($contributor['country'] ?? null) || filled($contributor['biography'] ?? null))
        <div class="contributor-card" data-contributor-row>
            <div class="row" style="grid-template-columns:minmax(0,2fr) 120px auto">
                <div>
                    <label for="{{ $fieldPrefix }}-{{ $index }}-full-name">Full Name <span class="required-mark">*</span></label>
                    <input id="{{ $fieldPrefix }}-{{ $index }}-full-name" name="{{ $fieldPrefix }}[{{ $index }}][full_name]" value="{{ $contributor['full_name'] ?? '' }}" placeholder="e.g. Dr. Ramesh Kumar" required maxlength="255">
                </div>
                <div>
                    <label for="{{ $fieldPrefix }}-{{ $index }}-contributor-order">Order</label>
                    <input id="{{ $fieldPrefix }}-{{ $index }}-contributor-order" name="{{ $fieldPrefix }}[{{ $index }}][contributor_order]" type="number" min="1" max="65535" value="{{ $contributor['contributor_order'] ?? $index + 1 }}" required>
                </div>
                <div class="contributor-corresponding"><label><input type="checkbox" name="{{ $fieldPrefix }}[{{ $index }}][corresponding_author]" value="1" @checked(!empty($contributor['corresponding_author']))> Corresponding</label></div>
            </div>
            <details class="optional-fields-group" @if($hasOptionalContributorMeta) open @endif>
                <summary>Optional profile details (ORCID, Affiliation, Email, Bio)</summary>
                <div class="row">
                    <div><label for="{{ $fieldPrefix }}-{{ $index }}-first-name">First Name <span class="field-optional">(Optional)</span></label><input id="{{ $fieldPrefix }}-{{ $index }}-first-name" name="{{ $fieldPrefix }}[{{ $index }}][first_name]" value="{{ $contributor['first_name'] ?? '' }}" maxlength="255"></div>
                    <div><label for="{{ $fieldPrefix }}-{{ $index }}-last-name">Last Name <span class="field-optional">(Optional)</span></label><input id="{{ $fieldPrefix }}-{{ $index }}-last-name" name="{{ $fieldPrefix }}[{{ $index }}][last_name]" value="{{ $contributor['last_name'] ?? '' }}" maxlength="255"></div>
                    <div><label for="{{ $fieldPrefix }}-{{ $index }}-orcid">ORCID iD or profile link <span class="field-optional">(Optional)</span></label><input id="{{ $fieldPrefix }}-{{ $index }}-orcid" name="{{ $fieldPrefix }}[{{ $index }}][orcid_id]" value="{{ $contributor['orcid_id'] ?? '' }}" maxlength="255" placeholder="0000-0000-0000-0000 or https://orcid.org/0000-0000-0000-0000"></div>
                    <div><label for="{{ $fieldPrefix }}-{{ $index }}-email">Email <span class="field-optional">(Optional)</span></label><input id="{{ $fieldPrefix }}-{{ $index }}-email" name="{{ $fieldPrefix }}[{{ $index }}][email]" type="email" value="{{ $contributor['email'] ?? '' }}" maxlength="255"></div>
                    <div><label for="{{ $fieldPrefix }}-{{ $index }}-institution">Institution <span class="field-optional">(Optional)</span></label><input id="{{ $fieldPrefix }}-{{ $index }}-institution" name="{{ $fieldPrefix }}[{{ $index }}][institution]" value="{{ $contributor['institution'] ?? '' }}" maxlength="255"></div>
                    <div><label for="{{ $fieldPrefix }}-{{ $index }}-department">Department <span class="field-optional">(Optional)</span></label><input id="{{ $fieldPrefix }}-{{ $index }}-department" name="{{ $fieldPrefix }}[{{ $index }}][department]" value="{{ $contributor['department'] ?? '' }}" maxlength="255"></div>
                    <div><label for="{{ $fieldPrefix }}-{{ $index }}-city">City <span class="field-optional">(Optional)</span></label><input id="{{ $fieldPrefix }}-{{ $index }}-city" name="{{ $fieldPrefix }}[{{ $index }}][city]" value="{{ $contributor['city'] ?? '' }}" maxlength="255"></div>
                    <div><label for="{{ $fieldPrefix }}-{{ $index }}-state">State <span class="field-optional">(Optional)</span></label><input id="{{ $fieldPrefix }}-{{ $index }}-state" name="{{ $fieldPrefix }}[{{ $index }}][state]" value="{{ $contributor['state'] ?? '' }}" maxlength="255"></div>
                    <div><label for="{{ $fieldPrefix }}-{{ $index }}-country">Country <span class="field-optional">(Optional)</span></label><input id="{{ $fieldPrefix }}-{{ $index }}-country" name="{{ $fieldPrefix }}[{{ $index }}][country]" value="{{ $contributor['country'] ?? '' }}" maxlength="100"></div>
                </div>
                <label for="{{ $fieldPrefix }}-{{ $index }}-biography">Biography <span class="field-optional">(Optional)</span></label>
                <textarea id="{{ $fieldPrefix }}-{{ $index }}-biography" name="{{ $fieldPrefix }}[{{ $index }}][biography]" rows="3" maxlength="5000">{{ $contributor['biography'] ?? '' }}</textarea>
            </details>
            <button type="button" class="button secondary contributor-remove-btn" data-remove-contributor aria-label="Remove contributor {{ $index + 1 }}">Remove</button>
        </div>
    @endforeach
</div>
<template data-contributor-template>
    <div class="contributor-card" data-contributor-row>
        <div class="row" style="grid-template-columns:minmax(0,2fr) 120px auto">
            <div><label for="{{ $fieldPrefix }}-__INDEX__-full-name">Full Name <span class="required-mark">*</span></label><input id="{{ $fieldPrefix }}-__INDEX__-full-name" name="{{ $fieldPrefix }}[__INDEX__][full_name]" placeholder="e.g. Dr. Ramesh Kumar" required maxlength="255"></div>
            <div><label for="{{ $fieldPrefix }}-__INDEX__-contributor-order">Order</label><input id="{{ $fieldPrefix }}-__INDEX__-contributor-order" name="{{ $fieldPrefix }}[__INDEX__][contributor_order]" type="number" min="1" max="65535" value="1" required></div>
            <div class="contributor-corresponding"><label><input type="checkbox" name="{{ $fieldPrefix }}[__INDEX__][corresponding_author]" value="1"> Corresponding</label></div>
        </div>
        <details class="optional-fields-group">
            <summary>Optional profile details (ORCID, Affiliation, Email, Bio)</summary>
            <div class="row">
                <div><label for="{{ $fieldPrefix }}-__INDEX__-first-name">First Name <span class="field-optional">(Optional)</span></label><input id="{{ $fieldPrefix }}-__INDEX__-first-name" name="{{ $fieldPrefix }}[__INDEX__][first_name]" maxlength="255"></div>
                <div><label for="{{ $fieldPrefix }}-__INDEX__-last-name">Last Name <span class="field-optional">(Optional)</span></label><input id="{{ $fieldPrefix }}-__INDEX__-last-name" name="{{ $fieldPrefix }}[__INDEX__][last_name]" maxlength="255"></div>
                <div><label for="{{ $fieldPrefix }}-__INDEX__-orcid">ORCID iD or profile link <span class="field-optional">(Optional)</span></label><input id="{{ $fieldPrefix }}-__INDEX__-orcid" name="{{ $fieldPrefix }}[__INDEX__][orcid_id]" maxlength="255" placeholder="0000-0000-0000-0000 or https://orcid.org/0000-0000-0000-0000"></div>
                <div><label for="{{ $fieldPrefix }}-__INDEX__-email">Email <span class="field-optional">(Optional)</span></label><input id="{{ $fieldPrefix }}-__INDEX__-email" name="{{ $fieldPrefix }}[__INDEX__][email]" type="email" maxlength="255"></div>
                <div><label for="{{ $fieldPrefix }}-__INDEX__-institution">Institution <span class="field-optional">(Optional)</span></label><input id="{{ $fieldPrefix }}-__INDEX__-institution" name="{{ $fieldPrefix }}[__INDEX__][institution]" maxlength="255"></div>
                <div><label for="{{ $fieldPrefix }}-__INDEX__-department">Department <span class="field-optional">(Optional)</span></label><input id="{{ $fieldPrefix }}-__INDEX__-department" name="{{ $fieldPrefix }}[__INDEX__][department]" maxlength="255"></div>
                <div><label for="{{ $fieldPrefix }}-__INDEX__-city">City <span class="field-optional">(Optional)</span></label><input id="{{ $fieldPrefix }}-__INDEX__-city" name="{{ $fieldPrefix }}[__INDEX__][city]" maxlength="255"></div>
                <div><label for="{{ $fieldPrefix }}-__INDEX__-state">State <span class="field-optional">(Optional)</span></label><input id="{{ $fieldPrefix }}-__INDEX__-state" name="{{ $fieldPrefix }}[__INDEX__][state]" maxlength="255"></div>
                <div><label for="{{ $fieldPrefix }}-__INDEX__-country">Country <span class="field-optional">(Optional)</span></label><input id="{{ $fieldPrefix }}-__INDEX__-country" name="{{ $fieldPrefix }}[__INDEX__][country]" maxlength="100"></div>
            </div>
            <label for="{{ $fieldPrefix }}-__INDEX__-biography">Biography <span class="field-optional">(Optional)</span></label>
            <textarea id="{{ $fieldPrefix }}-__INDEX__-biography" name="{{ $fieldPrefix }}[__INDEX__][biography]" rows="3" maxlength="5000"></textarea>
        </details>
        <button type="button" class="button secondary contributor-remove-btn" data-remove-contributor aria-label="Remove contributor">Remove</button>
    </div>
</template>
<button type="button" class="button secondary" data-add-contributor>{{ $addLabel }}</button>
