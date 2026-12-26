import tinymce from 'tinymce';
import 'tinymce/icons/default';
import 'tinymce/themes/silver';
import 'tinymce/models/dom';
import 'tinymce/plugins/advlist';
import 'tinymce/plugins/autolink';
import 'tinymce/plugins/charmap';
import 'tinymce/plugins/code';
import 'tinymce/plugins/codesample';
import 'tinymce/plugins/directionality';
import 'tinymce/plugins/fullscreen';
import 'tinymce/plugins/image';
import 'tinymce/plugins/insertdatetime';
import 'tinymce/plugins/link';
import 'tinymce/plugins/lists';
import 'tinymce/plugins/nonbreaking';
import 'tinymce/plugins/pagebreak';
import 'tinymce/plugins/preview';
import 'tinymce/plugins/searchreplace';
import 'tinymce/plugins/table';
import 'tinymce/plugins/visualblocks';
import 'tinymce/plugins/wordcount';
import 'tinymce/skins/ui/oxide/skin.min.css';

type UploadResult = { location?: string; message?: string };
type FigureDialogData = { figureNumber: string; caption: string; altText: string; source: string };
type TableDialogData = { tableNumber: string; title: string; rows: string; columns: string; header: boolean; notes: string; source: string };
type MathDialogData = { mathml: string };
type FootnoteDialogData = { note: string };

/**
 * Normalizes HTML pasted from Word, Google Docs, or web pages so it saves cleanly
 * and renders in uniform scholarly typography on the frontend.
 */
function normalizePastedContent(root: HTMLElement, isOutlineContent: boolean): void {
    const doc = root.ownerDocument;
    const stripStyleProps = ['font-family', 'font-size', 'line-height', 'color', 'background', 'background-color', 'margin', 'margin-top', 'margin-bottom', 'margin-left', 'margin-right', 'padding', 'padding-left'];

    root.querySelectorAll<HTMLElement>('[style]').forEach((el) => {
        stripStyleProps.forEach((prop) => el.style.removeProperty(prop));
        const remaining = el.getAttribute('style')?.trim() ?? '';
        if (!remaining) el.removeAttribute('style');
    });

    root.querySelectorAll<HTMLElement>('span').forEach((span) => {
        if (span.attributes.length === 0) {
            span.replaceWith(...Array.from(span.childNodes));
        }
    });

    root.querySelectorAll<HTMLImageElement>('img').forEach((img) => {
        if (!img.getAttribute('alt')?.trim()) {
            img.setAttribute('alt', img.getAttribute('title')?.trim() || 'Book illustration');
        }
    });

    if (isOutlineContent) {
        root.querySelectorAll('h1, h2, h3, h4, h5, h6').forEach((heading) => {
            const p = doc.createElement('p');
            const strong = doc.createElement('strong');
            strong.append(...Array.from(heading.childNodes));
            p.append(strong);
            heading.replaceWith(p);
        });
        return;
    }

    let previousLevel = 1;
    Array.from(root.querySelectorAll('h1, h2, h3, h4, h5, h6')).forEach((heading) => {
        const rawLevel = Number(heading.tagName.slice(1));
        const clamped = Math.min(4, Math.max(2, rawLevel));
        const normalizedLevel = Math.min(clamped, previousLevel + 1);
        previousLevel = normalizedLevel;
        if (rawLevel !== normalizedLevel) {
            const replacement = doc.createElement(`h${normalizedLevel}`);
            replacement.append(...Array.from(heading.childNodes));
            heading.replaceWith(replacement);
        }
    });
}

function initializeEditor(textarea: HTMLTextAreaElement): void {
    if (textarea.id && tinymce.get(textarea.id)) return;

    const blockFormats = textarea.hasAttribute('data-outline-content')
        ? 'Paragraph=p; Quote=blockquote; Code Block=pre'
        : 'Paragraph=p; Heading 1 (H2)=h2; Heading 2 (H3)=h3; Heading 3 (H4)=h4; Quote=blockquote; Code Block=pre';
    const editorHeight = textarea.id === 'chapter-abstract' ? 300 : 460;
    const minEditorHeight = textarea.id === 'chapter-abstract' ? 220 : 320;
    const hasCitationHighlight = textarea.hasAttribute('data-outline-content');

    void tinymce.init({
        target: textarea,
        license_key: 'gpl',
        menubar: 'file edit view insert format tools table',
        branding: false,
        promotion: false,
        height: editorHeight,
        min_height: minEditorHeight,
        resize: true,
        plugins: 'advlist autolink charmap code codesample directionality fullscreen image insertdatetime link lists nonbreaking pagebreak preview searchreplace table visualblocks wordcount',
        toolbar: `undo redo | blocks fontfamily fontsize lineheight | bold italic underline strikethrough subscript superscript | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | blockquote hr charmap | link image table${hasCitationHighlight ? ' | goldcitation' : ''} | academicfigure academictable mathml footnote | searchreplace preview fullscreen code | removeformat`,
        toolbar_mode: 'wrap',
        block_formats: blockFormats,
        font_family_formats: 'Default=Arial,sans-serif; Arial=arial,helvetica,sans-serif; Georgia=georgia,palatino,serif; Times New Roman=times new roman,times,serif; Verdana=verdana,geneva,sans-serif; Courier New=courier new,courier,monospace',
        font_size_formats: '8pt 9pt 10pt 11pt 12pt 14pt 16pt 18pt 20pt 24pt 30pt 36pt',
        line_height_formats: '1 1.15 1.35 1.5 1.75 2',
        paste_data_images: true,
        automatic_uploads: true,
        image_advtab: true,
        image_title: true,
        image_caption: true,
        table_caption: true,
        table_toolbar: 'tableprops tabledelete | tableinsertrowbefore tableinsertrowafter tabledeleterow | tableinsertcolbefore tableinsertcolafter tabledeletecol',
        extended_valid_elements: 'span[style|class],s,del,ins,pre[class],code,p[style],ul[style],ol[style],li[id|style],blockquote[style],figure[class|style],figcaption,math[xmlns|display],mrow,mi,mn,mo,msup,msub,mfrac,msqrt,mroot,mtext,mspace,mover,munder,munderover,mtable,mtr,mtd,div[class|style],h2[id|style],h3[id|style],h4[id|style],table[style|class|border],tr[style],th[style|colspan|rowspan|scope],td[style|colspan|rowspan],a[href|title|id|target|rel],img[src|alt|width|height|title|style]',
        images_upload_handler: async (blobInfo) => {
            const endpoint = textarea.dataset.imageUploadUrl;
            if (!endpoint) throw new Error('Image uploads are unavailable for this editor.');

            const formData = new FormData();
            formData.append('image', blobInfo.blob(), blobInfo.filename());
            const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
            const response = await fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
                body: formData,
            });
            const result = await response.json() as UploadResult;
            if (!response.ok || !result.location) {
                throw new Error(result.message || `Image upload failed (${response.status}).`);
            }

            return result.location;
        },
        skin: false,
        content_css: false,
        content_style: 'body { font-family: Arial, sans-serif; font-size: 15px; line-height: 1.65; padding: 8px; } figure { margin: 1.5em 0; text-align: center; } figure img { max-width: 100%; height: auto; } figcaption { margin-top: .5em; color: #526174; font-size: .9em; } table { border-collapse: collapse; } th, td { border: 1px solid #cbd5e1; padding: 6px 8px; } .footnotes { border-top: 1px solid #cbd5e1; margin-top: 2em; padding-top: 1em; } .citation-highlight { color: #a97c2f; font-weight: 600; }',
        setup(editor) {
            if (hasCitationHighlight) {
                editor.formatter.register('goldCitation', {
                    inline: 'span',
                    classes: 'citation-highlight',
                    exact: true,
                });
                editor.ui.registry.addButton('goldcitation', {
                    text: 'Gold citation',
                    tooltip: 'Highlight selected citation text in gold',
                    onAction: () => {
                        if (!editor.selection.getContent({ format: 'text' }).trim()) {
                            editor.notificationManager.open({ text: 'Select citation text first.', type: 'warning' });
                            return;
                        }
                        editor.formatter.toggle('goldCitation');
                    },
                });
            }

            editor.ui.registry.addButton('academicfigure', {
                text: 'Figure details',
                onAction: () => {
                    const selected = editor.selection.getNode();
                    if (selected.nodeName !== 'IMG') {
                        editor.notificationManager.open({ text: 'Select an inserted image before adding figure details.', type: 'warning' });
                        return;
                    }

                    const image = selected as HTMLImageElement;
                    editor.windowManager.open({
                        title: 'Figure details',
                        body: {
                            type: 'panel',
                            items: [
                                { type: 'input', name: 'figureNumber', label: 'Figure number' },
                                { type: 'input', name: 'caption', label: 'Figure caption' },
                                { type: 'input', name: 'altText', label: 'Alternative text' },
                                { type: 'input', name: 'source', label: 'Source / attribution' },
                            ],
                        },
                        initialData: { figureNumber: '1.1', caption: '', altText: image.alt, source: '' },
                        buttons: [
                            { type: 'cancel', text: 'Cancel' },
                            { type: 'submit', text: 'Save figure', primary: true },
                        ],
                        onSubmit: (dialog) => {
                            const data = dialog.getData() as FigureDialogData;
                            const number = data.figureNumber.trim();
                            const captionText = data.caption.trim();
                            const altText = data.altText.trim();
                            if (!number || !captionText || !altText) {
                                editor.notificationManager.open({ text: 'Figure number, caption, and alternative text are required.', type: 'error' });
                                return;
                            }

                            const document = editor.getDoc();
                            const figure = document.createElement('figure');
                            figure.className = 'academic-figure';
                            image.alt = altText;
                            figure.append(image);
                            const caption = document.createElement('figcaption');
                            const label = document.createElement('strong');
                            label.textContent = `Figure ${number}: `;
                            caption.append(label, document.createTextNode(captionText));
                            if (data.source.trim()) {
                                const source = document.createElement('em');
                                source.textContent = ` Source: ${data.source.trim()}`;
                                caption.append(document.createElement('br'), source);
                            }
                            figure.append(caption);

                            const previousFigure = image.closest('figure');
                            const imageParagraph = image.parentElement?.tagName === 'P'
                                && image.parentElement.childNodes.length === 1
                                ? image.parentElement
                                : null;
                            if (previousFigure) previousFigure.replaceWith(figure);
                            else if (imageParagraph) imageParagraph.replaceWith(figure);
                            else image.replaceWith(figure);
                            editor.selection.select(figure);
                            editor.save();
                            dialog.close();
                        },
                    });
                },
            });

            editor.ui.registry.addButton('academictable', {
                text: 'Academic table',
                onAction: () => editor.windowManager.open({
                    title: 'Insert academic table',
                    body: {
                        type: 'panel',
                        items: [
                            { type: 'input', name: 'tableNumber', label: 'Table number' },
                            { type: 'input', name: 'title', label: 'Table title' },
                            { type: 'input', name: 'rows', label: 'Body rows' },
                            { type: 'input', name: 'columns', label: 'Columns' },
                            { type: 'checkbox', name: 'header', label: 'Include a header row' },
                            { type: 'textarea', name: 'notes', label: 'Footnotes' },
                            { type: 'input', name: 'source', label: 'Source note' },
                        ],
                    },
                    initialData: { tableNumber: '1.1', title: '', rows: '3', columns: '3', header: true, notes: '', source: '' },
                    buttons: [
                        { type: 'cancel', text: 'Cancel' },
                        { type: 'submit', text: 'Insert table', primary: true },
                    ],
                    onSubmit: (dialog) => {
                        const data = dialog.getData() as TableDialogData;
                        const number = data.tableNumber.trim();
                        const title = data.title.trim();
                        const rows = Math.min(30, Math.max(1, Number.parseInt(data.rows, 10) || 1));
                        const columns = Math.min(20, Math.max(1, Number.parseInt(data.columns, 10) || 1));
                        if (!number || !title) {
                            editor.notificationManager.open({ text: 'Table number and title are required.', type: 'error' });
                            return;
                        }

                        const document = editor.getDoc();
                        const table = document.createElement('table');
                        const caption = document.createElement('caption');
                        caption.textContent = `Table ${number}: ${title}`;
                        table.append(caption);
                        if (data.header) {
                            const head = document.createElement('thead');
                            const row = document.createElement('tr');
                            for (let column = 0; column < columns; column += 1) {
                                const cell = document.createElement('th');
                                cell.textContent = `Column ${column + 1}`;
                                row.append(cell);
                            }
                            head.append(row);
                            table.append(head);
                        }
                        const body = document.createElement('tbody');
                        for (let rowIndex = 0; rowIndex < rows; rowIndex += 1) {
                            const row = document.createElement('tr');
                            for (let column = 0; column < columns; column += 1) {
                                row.append(document.createElement('td'));
                            }
                            body.append(row);
                        }
                        table.append(body);

                        let notesHtml = '';
                        const noteParts = [data.notes.trim() ? `Notes: ${data.notes.trim()}` : '', data.source.trim() ? `Source: ${data.source.trim()}` : ''].filter(Boolean);
                        if (noteParts.length) {
                            const notes = document.createElement('p');
                            const emphasis = document.createElement('em');
                            emphasis.textContent = noteParts.join(' ');
                            notes.append(emphasis);
                            notesHtml = notes.outerHTML;
                        }
                        editor.insertContent(table.outerHTML + notesHtml);
                        dialog.close();
                    },
                }),
            });

            editor.ui.registry.addButton('mathml', {
                text: 'MathML',
                onAction: () => editor.windowManager.open({
                    title: 'Insert MathML equation',
                    body: {
                        type: 'panel',
                        items: [{ type: 'textarea', name: 'mathml', label: 'MathML markup' }],
                    },
                    initialData: {
                        mathml: '<math xmlns="http://www.w3.org/1998/Math/MathML" display="inline"><mi>E</mi><mo>=</mo><mi>m</mi><msup><mi>c</mi><mn>2</mn></msup></math>',
                    },
                    buttons: [
                        { type: 'cancel', text: 'Cancel' },
                        { type: 'submit', text: 'Insert equation', primary: true },
                    ],
                    onSubmit: (dialog) => {
                        const data = dialog.getData() as MathDialogData;
                        const parsed = new DOMParser().parseFromString(data.mathml.trim(), 'application/xml');
                        if (parsed.querySelector('parsererror') || parsed.documentElement.localName !== 'math') {
                            editor.notificationManager.open({ text: 'Enter valid MathML beginning with a math element.', type: 'error' });
                            return;
                        }

                        const mathElement = editor.getDoc().importNode(parsed.documentElement, true);
                        editor.insertContent(new XMLSerializer().serializeToString(mathElement));
                        dialog.close();
                    },
                }),
            });

            editor.ui.registry.addButton('footnote', {
                text: 'Footnote',
                onAction: () => editor.windowManager.open({
                    title: 'Insert linked footnote',
                    body: {
                        type: 'panel',
                        items: [{ type: 'textarea', name: 'note', label: 'Footnote text' }],
                    },
                    buttons: [
                        { type: 'cancel', text: 'Cancel' },
                        { type: 'submit', text: 'Insert footnote', primary: true },
                    ],
                    onSubmit: (dialog) => {
                        const data = dialog.getData() as FootnoteDialogData;
                        const noteText = data.note.trim();
                        if (!noteText) {
                            editor.notificationManager.open({ text: 'Footnote text is required.', type: 'error' });
                            return;
                        }

                        const document = editor.getDoc();
                        let footnotes = document.querySelector<HTMLDivElement>('.footnotes');
                        if (!footnotes) {
                            footnotes = document.createElement('div');
                            footnotes.className = 'footnotes';
                            const heading = document.createElement('h2');
                            heading.textContent = 'Notes';
                            footnotes.append(heading, document.createElement('ol'));
                            editor.getBody().append(footnotes);
                        }
                        const list = footnotes.querySelector('ol');
                        if (!list) throw new Error('The footnote list could not be initialized.');
                        const number = Array.from(list.querySelectorAll<HTMLLIElement>('li[id^="footnote-"]'))
                            .reduce((maximum, item) => {
                                const match = item.id.match(/^footnote-(\d+)$/);
                                return Math.max(maximum, match ? Number(match[1]) : 0);
                            }, 0) + 1;
                        const noteId = `footnote-${number}`;
                        const referenceId = `footnote-ref-${number}`;
                        editor.insertContent(`<sup><a href="#${noteId}" id="${referenceId}">${number}</a></sup>`);

                        const item = document.createElement('li');
                        item.id = noteId;
                        item.append(document.createTextNode(noteText));
                        const backlink = document.createElement('a');
                        backlink.href = `#${referenceId}`;
                        backlink.textContent = ' Back to note';
                        item.append(backlink);
                        list.append(item);
                        editor.save();
                        dialog.close();
                    },
                }),
            });

            editor.on('PastePostProcess', (event: { node?: HTMLElement }) => {
                if (event.node) {
                    normalizePastedContent(event.node, textarea.hasAttribute('data-outline-content'));
                }
            });
            editor.on('input change undo redo SetContent NodeChange', () => editor.save());
            editor.on('input change undo redo', () => {
                textarea.dispatchEvent(new Event('rasa:editor-dirty', { bubbles: true }));
            });
            textarea.addEventListener('rasa:sync-editor', () => {
                if (editor.getContent() !== textarea.value) {
                    editor.setContent(textarea.value);
                }
            });
            editor.on('init', () => {
                if (textarea.dataset.restoredDraft === '1' && editor.getContent() !== textarea.value) {
                    editor.setContent(textarea.value);
                }
            });
            textarea.form?.addEventListener('submit', () => editor.save());
        },
    });
}

function initializeAdminEditors(): void {
    document.querySelectorAll<HTMLTextAreaElement>('[data-rich-text-editor]').forEach((textarea) => {
        const collapsedEditorDetails = textarea.closest<HTMLDetailsElement>('details');
        if (collapsedEditorDetails && !collapsedEditorDetails.open) {
            collapsedEditorDetails.addEventListener('toggle', () => {
                if (collapsedEditorDetails.open) initializeEditor(textarea);
            });
            return;
        }

        initializeEditor(textarea);
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeAdminEditors, { once: true });
} else {
    initializeAdminEditors();
}
