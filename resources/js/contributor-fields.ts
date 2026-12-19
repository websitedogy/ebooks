function initializeContributorLists(): void {
    initializeSubtitleColorControls();

    document.querySelectorAll<HTMLElement>('[data-contributor-list]').forEach((list) => {
        const container = list.parentElement;
        const template = container?.querySelector<HTMLTemplateElement>('[data-contributor-template]');
        const addButton = container?.querySelector<HTMLButtonElement>('[data-add-contributor]');
        if (!container || !template || !addButton) return;

        const reindexRows = () => {
            list.querySelectorAll<HTMLElement>('[data-contributor-row]').forEach((row, index) => {
                row.querySelectorAll<HTMLInputElement | HTMLTextAreaElement>('[name]').forEach((field) => {
                    field.name = field.name.replace(/\[\d+\](?=\[)/, `[${index}]`);
                    field.id = field.id.replace(/-\d+-/, `-${index}-`);
                });
                row.querySelectorAll<HTMLLabelElement>('label[for]').forEach((label) => {
                    label.htmlFor = label.htmlFor.replace(/-\d+-/, `-${index}-`);
                });
                row.querySelector<HTMLButtonElement>('[data-remove-contributor]')
                    ?.setAttribute('aria-label', `Remove contributor ${index + 1}`);
            });
        };

        addButton.addEventListener('click', () => {
            const rows = list.querySelectorAll<HTMLElement>('[data-contributor-row]');
            if (rows.length >= 20) return;

            const index = rows.length;
            const nextOrder = Array.from(list.querySelectorAll<HTMLInputElement>('input[name$="[contributor_order]"]'))
                .reduce((maximum, field) => Math.max(maximum, Number(field.value) || 0), 0) + 1;
            const row = template.content.cloneNode(true) as DocumentFragment;
            row.querySelectorAll<HTMLInputElement | HTMLTextAreaElement>('[name]').forEach((field) => {
                field.name = field.name.replace('__INDEX__', String(index));
                field.id = field.id.replace('__INDEX__', String(index));
                if (field.name.endsWith('[contributor_order]')) field.value = String(nextOrder);
            });
            row.querySelectorAll<HTMLLabelElement>('label[for]').forEach((label) => {
                label.htmlFor = label.htmlFor.replace('__INDEX__', String(index));
            });
            row.querySelector<HTMLButtonElement>('[data-remove-contributor]')
                ?.setAttribute('aria-label', `Remove contributor ${index + 1}`);
            list.append(row);
        });

        list.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof Element)) return;
            const removeButton = target.closest<HTMLButtonElement>('[data-remove-contributor]');
            const row = removeButton?.closest<HTMLElement>('[data-contributor-row]');
            if (!row) return;

            const rows = list.querySelectorAll<HTMLElement>('[data-contributor-row]');
            if (rows.length > 1) {
                row.remove();
                reindexRows();
                return;
            }

            row.querySelectorAll<HTMLInputElement | HTMLTextAreaElement>('[name]').forEach((field) => {
                if (field instanceof HTMLInputElement && field.type === 'checkbox') {
                    field.checked = false;
                } else if (field.name.endsWith('[contributor_order]')) {
                    field.value = '1';
                } else {
                    field.value = '';
                }
            });
        });
    });

    const bookType = document.querySelector<HTMLSelectElement>('[data-book-type]');
    if (bookType) {
        const groups = document.querySelectorAll<HTMLFieldSetElement>('[data-book-contributor-group]');
        const updateGroups = () => {
            groups.forEach((group) => {
                const active = group.dataset.bookContributorGroup === bookType.value;
                group.hidden = !active;
                group.disabled = !active;
            });
        };
        bookType.addEventListener('change', updateGroups);
        updateGroups();
    }

    const publicationDate = document.querySelector<HTMLInputElement>('[data-publication-date]');
    const publicationYear = document.querySelector<HTMLInputElement>('[data-publication-year]');
    const yearRequiredMark = document.querySelector<HTMLElement>('[data-year-required-mark]');
    if (publicationDate && publicationYear) {
        const updatePublicationYear = () => {
            const hasDate = publicationDate.value !== '';
            publicationYear.required = !hasDate;
            if (yearRequiredMark) yearRequiredMark.hidden = hasDate;
            if (hasDate) publicationYear.value = publicationDate.value.slice(0, 4);
        };
        publicationDate.addEventListener('input', updatePublicationYear);
        publicationDate.addEventListener('change', updatePublicationYear);
        updatePublicationYear();
    }

    const coverInput = document.querySelector<HTMLInputElement>('#cover_image, #edit-cover-image');
    const coverAlt = document.querySelector<HTMLInputElement>('#cover_alt_text');
    if (coverInput && coverAlt) {
        const updateCoverRequirement = () => {
            coverAlt.required = (coverInput.files?.length ?? 0) > 0;
        };
        coverInput.addEventListener('change', updateCoverRequirement);
        updateCoverRequirement();
    }
}

function initializeSubtitleColorControls(): void {
    document.querySelectorAll<HTMLElement>('[data-subtitle-color-control]').forEach((control) => {
        const picker = control.querySelector<HTMLInputElement>('[data-subtitle-color-picker]');
        const value = control.querySelector<HTMLInputElement>('[data-subtitle-color-value]');
        const reset = control.querySelector<HTMLButtonElement>('[data-subtitle-color-reset]');
        if (!picker || !value || !reset) return;

        const syncValue = () => {
            value.value = picker.value;
        };
        picker.addEventListener('input', syncValue);
        picker.addEventListener('change', syncValue);
        reset.addEventListener('click', () => {
            value.value = '';
            picker.value = picker.dataset.defaultColor ?? '#647184';
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeContributorLists, { once: true });
} else {
    initializeContributorLists();
}
