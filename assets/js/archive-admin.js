jQuery(function ($) {

    const $list = $('#jfa-archive-file-list');
    const $addButton = $('#jfa-add-archive-files');

    if (!$list.length || !$addButton.length) {
        return;
    }

    const settings =
        window.jfaArchiveAdmin || {};

    const strings =
        settings.strings || {};

    function getString(key, fallback) {

        return (
            typeof strings[key] === 'string'
            && strings[key] !== ''
        )
            ? strings[key]
            : fallback;
    }

    function formatNumber(template, value) {

        return String(template || '')
            .replace(
                '%d',
                String(value)
            );
    }


    /**
     * Uppdatera synliga sidnummer efter sortering,
     * borttagning eller tillägg.
     */
    function updateNumbers() {

        $list.find('.jfa-file-item').each(function (index) {

            $(this)
                .find('.jfa-file-number-value')
                .text(index + 1);
        });
    }


    /**
     * Aktivera drag-and-drop.
     */
    function enableSortable() {

        if (!$list.hasClass('ui-sortable')) {

            $list.sortable({
                items: '.jfa-file-item',
                handle: '.jfa-file-handle',
                axis: 'y',
                tolerance: 'pointer',
                placeholder: 'jfa-file-sort-placeholder',

                update: function () {
                    updateNumbers();
                }
            });
        }
    }


    /**
     * Escape för text som skrivs in i HTML.
     */
    function escapeHtml(value) {

        return $('<div>')
            .text(value || '')
            .html();
    }


    /**
     * Skapa en filrad för en ny attachment.
     */
    function buildFileItem(attachment) {

        const id = parseInt(attachment.id, 10);

        if (!id) {
            return '';
        }

        let filename =
            attachment.filename
            || attachment.title
            || formatNumber(
                getString(
                    'fileNumber',
                    'File #%d'
                ),
                id
            );
        let mime =
            attachment.mime
            || getString(
                'unknownFileType',
                'Unknown file type'
            );
        let preview = '';

        if (
            attachment.sizes &&
            attachment.sizes.thumbnail &&
            attachment.sizes.thumbnail.url
        ) {

            preview =
                '<img src="' +
                escapeHtml(attachment.sizes.thumbnail.url) +
                '" alt="">';

        } else if (
            attachment.type === 'image' &&
            attachment.url
        ) {

            preview =
                '<img src="' +
                escapeHtml(attachment.url) +
                '" alt="">';

        } else {

            preview =
                '<span class="dashicons dashicons-media-document"></span>';
        }

        return `
            <div
                class="jfa-file-item"
                data-id="${id}"
            >

                <div
                    class="jfa-file-handle"
                    title="${escapeHtml(
                        getString(
                            'dragToReorder',
                            'Drag to reorder'
                        )
                    )}"
                >
                    <span class="dashicons dashicons-move"></span>
                </div>

                <div class="jfa-file-number">
                    <span class="jfa-file-number-value"></span>
                </div>

                <input
                    type="hidden"
                    name="jfa_archive_files[]"
                    value="${id}"
                >

                <div class="jfa-file-preview">
                    ${preview}
                </div>

                <div class="jfa-file-info">

                    <strong class="jfa-file-name">
                        ${escapeHtml(filename)}
                    </strong>

                    <div class="jfa-file-mime">
                        ${escapeHtml(mime)}
                    </div>

                    <label for="jfa_archive_caption_${id}">
                        <strong>${escapeHtml(
                            getString(
                                'pageDescription',
                                'Page description'
                            )
                        )}</strong>
                    </label>

                    <input
                        type="text"
                        id="jfa_archive_caption_${id}"
                        name="jfa_archive_file_captions[${id}]"
                        value=""
                        class="widefat jfa-file-caption"
                        placeholder="${escapeHtml(
                            getString(
                                'pageDescriptionPlaceholder',
                                'Example: Front page, decision, attachment, or page 3'
                            )
                        )}"
                    >

                </div>

                <div class="jfa-file-actions">

                    <button
                        type="button"
                        class="button-link-delete jfa-remove-file"
                    >
                        ${escapeHtml(
                            getString(
                                'remove',
                                'Remove'
                            )
                        )}
                    </button>

                </div>

            </div>
        `;
    }


    /**
     * Ta bort en fil ur arkivobjektet.
     *
     * Själva attachment-filen raderas inte ur
     * WordPress mediabibliotek.
     */
    $list.on(
        'click',
        '.jfa-remove-file',
        function () {

            $(this)
                .closest('.jfa-file-item')
                .remove();

            updateNumbers();
        }
    );


    /**
     * Media-väljare.
     */
    let mediaFrame = null;

    $addButton.on('click', function (event) {

        event.preventDefault();

        if (mediaFrame) {
            mediaFrame.open();
            return;
        }

        mediaFrame = wp.media({
            title: getString(
                'addFilesTitle',
                'Add files to document'
            ),
            button: {
                text: getString(
                    'addSelectedFiles',
                    'Add selected files'
                )
            },
            multiple: true
        });


        mediaFrame.on('select', function () {

            const selection =
                mediaFrame
                    .state()
                    .get('selection');

            selection.each(function (model) {

                const attachment = model.toJSON();

                const id = parseInt(
                    attachment.id,
                    10
                );

                if (!id) {
                    return;
                }

                /*
                 * Lägg inte till samma attachment två gånger.
                 */
                if (
                    $list.find(
                        '.jfa-file-item[data-id="' +
                        id +
                        '"]'
                    ).length
                ) {
                    return;
                }

                $list.append(
                    buildFileItem(
                        attachment
                    )
                );
            });

            updateNumbers();
        });


        mediaFrame.open();
    });


    /**
     * Initiering.
     */
    enableSortable();
    updateNumbers();
});
