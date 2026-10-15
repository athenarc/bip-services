/*
* Bookmarks notes editor
*/

$(document).ready(() => {
    let paperId = null;
    let insightsGenerationInProgress = false;

    const tinyConfig = {
        selector: '#notes-area',
        license_key: 'gpl',
        height: '65vh',
        branding: false,
        elementpath: false,
        menubar: false,
        link_default_protocol: 'https',
        link_assume_external_targets: true,
        table_tab_navigation: true,
        content_style: 'body {font-size: 12pt; line-height: 1.1;}',
        font_size_formats: '8pt 10pt 12pt 14pt 15pt 16pt 18pt 20pt 24pt 36pt 40pt',
        line_height_formats: '1 1.1 1.2 1.3 1.4 1.5 1.6 1.7 1.8 2',
        // statusbar: false,
        // toolbar_mode: 'sliding',
        // remove_linebreaks : false,


        style_formats: [
            { title: 'Headers', items: [
                { title: 'Heading 1', block: 'h1' },
                { title: 'Heading 2', block: 'h2' },
                { title: 'Heading 3', block: 'h3' },
                { title: 'Heading 4', block: 'h4' },
                { title: 'Heading 5', block: 'h5' },
                { title: 'Heading 6', block: 'h6' },
            ] },

            { title: 'Blocks', items: [
                { title: 'Paragraph', block: 'p' },
            ] },
        ],

        plugins: [
            'advlist', 'lists', 'autolink', 'link', 
            'code', 'table', 'wordcount',
            'charmap', 'searchreplace',
        ],


        toolbar: [
            "undo redo | fontfamily | fontsize | lineheight | bold italic underline |" + 
            "forecolor backcolor removeformat | strikethrough subscript superscript |" +
            "align | numlist bullist outdent indent |" + 
            "styles | table charmap hr | link | print searchreplace"  
        ], 


    };


    // Extract plain text from TinyMCE HTML (preserving line breaks)
    const extractPlainText = function (html) {
        if (!html) return '';
        const temp = document.createElement('div');
        const formatted = String(html)
            .replace(/<br\s*\/?>/gi, '\n')
            .replace(/<\/(p|div|h[1-6]|li|tr)>/gi, '\n');
        temp.innerHTML = formatted;
        const text = temp.textContent || temp.innerText || '';
        return text.replace(/\u00a0/g, ' ')
                   .replace(/\n{3,}/g, '\n\n')
                   .trim();
    };


    // Re-render the note slot dynamically after save without full page reload.
    // notesHtml must be server-purified (same as SSR HtmlContentSanitizer::purify).
    const renderNoteSlot = function (paperId, notesHtml, hasContent) {
        const loadUrl = `${appBaseUrl}/library/load-notes?paper_id=${encodeURIComponent(paperId)}`;
        let $new;

        if (hasContent && notesHtml) {
            $new = $(
                '<div class="dialog-balloon-wrapper note-bubble-wrapper">' +
                    '<a class="show-notes note-symbol-btn" title="Click to edit note" aria-label="View and edit note" data-toggle="modal" data-target="#text-editor-modal">' +
                        '<i class="fa-solid fa-note-sticky"></i>' +
                    '</a>' +
                    '<div class="dialog-balloon dialog-balloon--comic dialog-balloon--top comic-note-bubble" role="tooltip" aria-hidden="true">' +
                        '<div class="dialog-balloon-bridge comic-note-bubble-bridge"></div>' +
                        '<div class="dialog-balloon-header comic-bubble-header">' +
                            '<span class="dialog-balloon-title comic-bubble-title"><i class="fa-solid fa-note-sticky"></i> Note</span>' +
                            '<span class="dialog-balloon-hint comic-bubble-hint">Click to edit</span>' +
                        '</div>' +
                        '<div class="dialog-balloon-body comic-bubble-body"></div>' +
                    '</div>' +
                '</div>'
            );
            $new.find('a.show-notes').attr({ id: 'notes-' + paperId, href: loadUrl });
            // Server-purified HTML only (matches ResultItem SSR path)
            $new.find('.comic-bubble-body').html(notesHtml);
        } else {
            $new = $(
                '<a class="show-notes note-btn note-btn-add btn btn-default btn-xs fs-inherit" title="Add note" data-toggle="modal" data-target="#text-editor-modal">' +
                    '<i class="fa-solid fa-plus note-add-icon"></i> Note' +
                '</a>'
            );
            $new.attr({ id: 'notes-' + paperId, href: loadUrl });
        }

        const slot = $(`#notes-slot-${paperId}`);
        if (slot.length) {
            slot.empty().append($new);
        } else {
            const btn = $(`#notes-${paperId}`);
            const wrapper = btn.closest('.dialog-balloon-wrapper, .note-bubble-wrapper');
            if (wrapper.length) {
                wrapper.replaceWith($new);
            } else if (btn.length) {
                btn.replaceWith($new);
            }
        }
    };

    // Ensure parent panel overflow: visible when hovering speech bubble (fallback for older browsers)
    $(document).on('mouseenter focusin', '.dialog-balloon-wrapper, .note-bubble-wrapper', function () {
        $(this).closest('.panel').addClass('note-bubble-open');
    });
    $(document).on('mouseleave focusout', '.dialog-balloon-wrapper, .note-bubble-wrapper', function () {
        $(this).closest('.panel').removeClass('note-bubble-open');
    });

    // Delegated click handler for opening the notes modal
    $(document).on('click', '.show-notes', function (e) {
        e.preventDefault();
        const currentElement = $(this);

        const elemId = currentElement.attr('id') || '';
        paperId = elemId.replace('notes-', '');

        // show modal loading message during ajax call
        $('#loading-notes-message').show();

        const loadUrl = currentElement.attr('href') || `${appBaseUrl}/library/load-notes?paper_id=${paperId}`;
        $('#text-editor-modal')
            .find('.modal-dialog')
            .load(loadUrl, (response, status) => {
            // Load successful and completed
                tinymce.init(tinyConfig).then(() => {
                    $('#loading-notes-message').hide();
                });

                // ------------------------------------
                // PRELOAD PDF LINK
                // ------------------------------------

                $.ajax({
                    url: `${appBaseUrl}/site/get-paper-pdf`,
                    type: 'GET',
                    dataType: 'json',
                    data: {
                        internal_id: paperId
                    },
                    success: function (response) {

                        if (response.success && response.pdf_url) {

                            $('#generate-insights')
                                .attr('data-pdf-url', response.pdf_url)
                                .prop('disabled', false);


                        } else {

                            // No PDF available
                            $('#generate-insights').attr('title', 'Full text not available for this work')
                        }
                    },
                    error: function (xhr, status, error) {


                        //Error loading PDF
                        $('#generate-insights').attr('title', 'Full text not available for this work')

                    }
                });

                if (status === 'error') {
                    alert('There was an error processing your request!');
                    location.reload();
                }
            });
    });


    // delegated binding because button #save-notes is
    // added to the document at a later time
    $(document).on('click', '#save-notes', () => {
        const ed = tinyMCE.get('notes-area');
        let ed_content = ed ? ed.getContent() : '';

        // If the editor only contains blank paragraphs/spaces, treat as empty
        if (extractPlainText(ed_content) === '') {
            ed_content = '';
        }

        ajaxSave(ed_content, paperId);
        $('#text-editor-modal').modal('hide');
    });

    var ajaxSave = function (ed_content, paperId) {
        // Required for post requests in yii
        const csrfToken = $('meta[name="csrf-token"]').attr('content');

        // Do the required action
        $.ajax({
            url: `${appBaseUrl}/library/save-notes`,
            type: 'POST',
            dataType: 'json',
            data: {
                'notes': ed_content,
                'paper_id': paperId,
                _csrf: csrfToken,
            },
            success: function (data) {
                const notesHtml = (data && data.notes_html) ? data.notes_html : '';
                const hasContent = !!(data && data.has_content);
                renderNoteSlot(paperId, notesHtml, hasContent);
            },
            error: function (e) {
                alert('There was an error processing your request!');
                location.reload();
            },
        });
    };

    $('#text-editor-modal').on('hidden.bs.modal', function (e) {
        // destroy text-area and editor
        tinymce.remove('#notes-area');
        $('#notes-area').remove();
        // partially destroy modal content except modal-body
        // to keep loading message
        $(this).find('.modal-header').remove();
        $(this).find('.modal-footer').remove();
    });


    $(document).on('click', '#generate-insights', function () {

        const ed = tinyMCE.get('notes-area');

        const pdfUrl = $(this).data('pdf-url');


        const csrfToken = $('meta[name="csrf-token"]').attr('content');

        $('#insights-loading').show();

        $('#generate-insights').prop('disabled', true);

        insightsGenerationInProgress = true;


        $.ajax({
            url: `${appBaseUrl}/library/generate-insights`,
            type: 'POST',
            dataType: 'json',
            data: {
                pdf_url: pdfUrl,
                _csrf: csrfToken
            },

            success: function (response) {

                if (response.error) {
                    alert('Full text not available for this work');
                    return;
                }


                if (String(response.insights).trim()) {

                    ed.insertContent(`
                        <hr>
                        <h3>Generated Insights</h3>
                        ${response.insights_html}
                    `);

                }

                $('#generate-insights').prop('disabled', false);

            },

            error: function () {
                alert("Couldn't generate insights right now. Please try again later.");
                $('#generate-insights').prop('disabled', false);

            },

            complete: function () {

                insightsGenerationInProgress = false;

                $('#insights-loading').hide();

            }
        });
    });



    $('#text-editor-modal').on('hide.bs.modal', function (e) {

    if (insightsGenerationInProgress) {

        const confirmClose = confirm(
            'Insights are still being generated.\n\nIf you close now, progress will be lost.\n\nContinue?'
        );

        if (!confirmClose) {
            e.preventDefault();
        }
    }
    });

    // Prevent bootstrap dialog from blocking tinymce focusin
    $(document).on('focusin', e => {
        if ($(e.target).closest('.tox-tinymce-aux, .moxman-window, .tam-assetmanager-root').length) {
            e.stopImmediatePropagation();
        }
    });
});
