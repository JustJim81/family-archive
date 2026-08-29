jQuery(function ($) {

    const $list = $('#jfa-album-image-list');
    const $addButton = $('#jfa-add-album-images');

    if (!$list.length || !$addButton.length) {
        return;
    }

    const settings =
        window.jfaAlbumAdmin || {};

    const people =
        Array.isArray(settings.people)
            ? settings.people
            : [];

    const strings =
        settings.strings || {};

    const locale =
        settings.locale
        || document.documentElement.lang
        || 'en-US';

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

    const normalize = function (value) {
        return String(value || '')
            .toLocaleLowerCase(locale)
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .trim();
    };

    function escapeHtml(value) {
        return $('<div>')
            .text(value || '')
            .html();
    }

    function peopleEditorHtml(imageId) {

        if (!people.length) {
            return '';
        }

        const labels = people.map(function (person) {

            const id = parseInt(person.id, 10);

            if (!id) {
                return '';
            }

            const name = String(person.name || '');

            return `
                <label
                    class="jfa-album-person-option"
                    data-search="${escapeHtml(normalize(name))}"
                >
                    <input
                        type="checkbox"
                        name="jfa_album_people[${imageId}][]"
                        value="${id}"
                    >
                    <span>${escapeHtml(name)}</span>
                </label>
            `;
        }).join('');

        return `
            <div class="jfa-album-selected-people" aria-live="polite"></div>

            <details class="jfa-album-image-people">
                <summary>
                    ${escapeHtml(
                        getString(
                            'managePeople',
                            'People in photo'
                        )
                    )}
                    <span class="jfa-album-people-count">${escapeHtml(
                        getString(
                            'selectedPeopleZero',
                            '· 0 selected'
                        )
                    )}</span>
                </summary>

                <div class="jfa-album-person-editor">
                    <label class="jfa-album-person-search-label">
                        <span>${escapeHtml(
                            getString(
                                'searchPerson',
                                'Search person'
                            )
                        )}</span>
                        <input
                            type="search"
                            class="jfa-album-person-search"
                            placeholder="${escapeHtml(
                                getString(
                                    'searchPlaceholder',
                                    'Enter a name…'
                                )
                            )}"
                            autocomplete="off"
                        >
                    </label>

                    <div class="jfa-album-image-people-list">
                        ${labels}
                    </div>
                </div>
            </details>
        `;
    }

    function updateNumbers() {

        $list
            .find('.jfa-album-image-item')
            .each(function (index) {

                $(this)
                    .find('.jfa-album-image-number-value')
                    .text(index + 1);
            });
    }

    function updateBulkCount() {

        const selected =
            $list.find(
                '.jfa-album-bulk-select:checked'
            ).length;

        $('#jfa-album-bulk-count').text(
            selected === 1
                ? getString(
                    'selectedImageSingle',
                    '1 image selected'
                )
                : formatNumber(
                    getString(
                        'selectedImagesMultiple',
                        '%d images selected'
                    ),
                    selected
                )
        );

        $list
            .find('.jfa-album-image-item')
            .each(function () {

                const $item = $(this);

                $item.toggleClass(
                    'is-bulk-selected',
                    $item
                        .find('.jfa-album-bulk-select')
                        .prop('checked')
                );
            });
    }

    function selectedPersonData($item) {

        const result = [];

        $item
            .find(
                '.jfa-album-image-people-list '
                + 'input[type="checkbox"]:checked'
            )
            .each(function () {

                const $input = $(this);
                const id = parseInt($input.val(), 10);

                if (!id) {
                    return;
                }

                const person = people.find(function (candidate) {
                    return parseInt(candidate.id, 10) === id;
                });

                result.push({
                    id: id,
                    name: person
                        ? String(person.name || '')
                        : $input
                            .closest('label')
                            .text()
                            .trim()
                });
            });

        return result;
    }

    function updatePeopleSummary($item) {

        const selected =
            selectedPersonData($item);

        const count = selected.length;

        $item
            .find('.jfa-album-people-count')
            .text(
                count === 0
                    ? getString(
                        'selectedPeopleZero',
                        '· 0 selected'
                    )
                    : (
                        count === 1
                            ? getString(
                                'selectedPeopleSingle',
                                '· 1 selected'
                            )
                            : formatNumber(
                                getString(
                                    'selectedPeopleMultiple',
                                    '· %d selected'
                                ),
                                count
                            )
                    )
            );

        let $summary =
            $item.find('.jfa-album-selected-people');

        if (!$summary.length) {

            $summary = $(
                '<div class="jfa-album-selected-people" aria-live="polite"></div>'
            );

            const $details =
                $item.find('.jfa-album-image-people');

            if ($details.length) {
                $summary.insertBefore($details);
            } else {
                $item
                    .find('.jfa-album-image-name')
                    .after($summary);
            }
        }

        $summary.empty();

        if (!count) {

            $summary.append(
                $('<span>')
                    .addClass('jfa-album-no-people')
                    .text(
                        getString(
                            'noPeopleTagged',
                            'No people in photo'
                        )
                    )
            );

            return;
        }

        selected.forEach(function (person) {

            $summary.append(
                $('<span>')
                    .addClass('jfa-album-person-chip')
                    .text(person.name)
            );
        });
    }

    function addSearchToExistingEditor($item) {

        const $details =
            $item.find('.jfa-album-image-people');

        if (!$details.length) {
            return;
        }

        const $listBox =
            $details.find('.jfa-album-image-people-list');

        if (!$listBox.length) {
            return;
        }

        if (!$details.find('.jfa-album-person-search').length) {

            const $search = $(`
                <label class="jfa-album-person-search-label">
                    <span>${escapeHtml(
                        getString(
                            'searchPerson',
                            'Search person'
                        )
                    )}</span>
                    <input
                        type="search"
                        class="jfa-album-person-search"
                        placeholder="${escapeHtml(
                            getString(
                                'searchPlaceholder',
                                'Enter a name…'
                            )
                        )}"
                        autocomplete="off"
                    >
                </label>
            `);

            $search.insertBefore($listBox);
        }

        $listBox
            .find('label')
            .each(function () {

                const $label = $(this);

                $label
                    .addClass('jfa-album-person-option')
                    .attr(
                        'data-search',
                        normalize($label.text())
                    );
            });

        if (!$details.find('.jfa-album-people-count').length) {

            $details
                .find('summary')
                .append(
                    '<span class="jfa-album-people-count"></span>'
                );
        }
    }

    function decorateItem($item) {

        if (!$item.length) {
            return;
        }

        if (!$item.find('.jfa-album-bulk-select').length) {

            const $select = $(`
                <label class="jfa-album-image-select">
                    <input
                        type="checkbox"
                        class="jfa-album-bulk-select"
                    >
                    <span>${escapeHtml(
                        getString(
                            'select',
                            'Select'
                        )
                    )}</span>
                </label>
            `);

            $item.prepend($select);
        }

        if (
            !$item.find('.jfa-album-image-people').length
            && people.length
        ) {

            const imageId =
                parseInt($item.attr('data-id'), 10);

            if (imageId) {

                $item
                    .find('.jfa-album-image-name')
                    .after(
                        peopleEditorHtml(imageId)
                    );
            }
        }

        addSearchToExistingEditor($item);
        updatePeopleSummary($item);
    }

    function decorateAllItems() {

        $list
            .find('.jfa-album-image-item')
            .each(function () {
                decorateItem($(this));
            });

        updateNumbers();
        updateBulkCount();
    }

    function enableSortable() {

        if ($list.hasClass('ui-sortable')) {
            return;
        }

        $list.sortable({

            items: '.jfa-album-image-item',
            handle: '.jfa-album-image-handle',
            tolerance: 'pointer',
            placeholder: 'jfa-album-sort-placeholder',

            update: function () {
                updateNumbers();
            }
        });
    }

    function buildImageItem(attachment) {

        const id =
            parseInt(
                attachment.id,
                10
            );

        if (!id) {
            return '';
        }

        const filename =
            attachment.filename
            || attachment.title
            || formatNumber(
                getString(
                    'imageNumber',
                    'Image #%d'
                ),
                id
            );

        let preview = '';

        if (
            attachment.sizes
            && attachment.sizes.thumbnail
            && attachment.sizes.thumbnail.url
        ) {

            preview =
                attachment
                    .sizes
                    .thumbnail
                    .url;

        } else if (attachment.url) {

            preview =
                attachment.url;
        }

        return `
            <div
                class="jfa-album-image-item"
                data-id="${id}"
            >
                <div
                    class="jfa-album-image-handle"
                    title="${escapeHtml(
                        getString(
                            'dragToReorder',
                            'Drag to reorder'
                        )
                    )}"
                >
                    <span
                        class="dashicons dashicons-move"
                        aria-hidden="true"
                    ></span>
                </div>

                <div class="jfa-album-image-number">
                    ${escapeHtml(
                        getString(
                            'image',
                            'Image'
                        )
                    )}
                    <span
                        class="jfa-album-image-number-value"
                    ></span>
                </div>

                <input
                    type="hidden"
                    name="jfa_album_images[]"
                    value="${id}"
                >

                <div class="jfa-album-image-preview">
                    <img
                        src="${escapeHtml(preview)}"
                        alt=""
                    >
                </div>

                <div class="jfa-album-image-name">
                    ${escapeHtml(filename)}
                </div>

                ${peopleEditorHtml(id)}

                <button
                    type="button"
                    class="
                        button-link-delete
                        jfa-remove-album-image
                    "
                >
                    ${escapeHtml(
                        getString(
                            'removeFromAlbum',
                            'Remove from album'
                        )
                    )}
                </button>
            </div>
        `;
    }

    function insertBulkToolbar() {

        if ($('#jfa-album-bulk-tools').length) {
            return;
        }

        const peopleOptions =
            people.map(function (person) {

                return `
                    <option
                        value="${parseInt(person.id, 10)}"
                        data-search="${escapeHtml(
                            normalize(person.name)
                        )}"
                    >
                        ${escapeHtml(person.name)}
                    </option>
                `;
            }).join('');

        const $toolbar = $(`
            <div id="jfa-album-bulk-tools" class="jfa-album-bulk-tools">
                <div class="jfa-album-bulk-heading">
                    <strong>${escapeHtml(
                        getString(
                            'bulkActions',
                            'Bulk actions'
                        )
                    )}</strong>
                    <span id="jfa-album-bulk-count">
                        ${escapeHtml(
                            formatNumber(
                                getString(
                                    'selectedImagesMultiple',
                                    '%d images selected'
                                ),
                                0
                            )
                        )}
                    </span>
                </div>

                <div class="jfa-album-bulk-row">
                    <button
                        type="button"
                        class="button"
                        id="jfa-album-select-all"
                    >
                        ${escapeHtml(
                            getString(
                                'selectAll',
                                'Select all'
                            )
                        )}
                    </button>

                    <button
                        type="button"
                        class="button"
                        id="jfa-album-select-none"
                    >
                        ${escapeHtml(
                            getString(
                                'deselectAll',
                                'Deselect all'
                            )
                        )}
                    </button>
                </div>

                <div class="jfa-album-bulk-person">
                    <label for="jfa-album-bulk-filter">
                        ${escapeHtml(
                            getString(
                                'searchPerson',
                                'Search person'
                            )
                        )}
                    </label>

                    <input
                        type="search"
                        id="jfa-album-bulk-filter"
                        placeholder="${escapeHtml(
                            getString(
                                'personExample',
                                'Example: Karin'
                            )
                        )}"
                        autocomplete="off"
                    >

                    <label for="jfa-album-bulk-person">
                        ${escapeHtml(
                            getString(
                                'person',
                                'Person'
                            )
                        )}
                    </label>

                    <select id="jfa-album-bulk-person">
                        <option value="">
                            ${escapeHtml(
                                getString(
                                    'selectPerson',
                                    'Select person…'
                                )
                            )}
                        </option>
                        ${peopleOptions}
                    </select>
                </div>

                <div class="jfa-album-bulk-row">
                    <button
                        type="button"
                        class="button button-primary"
                        id="jfa-album-bulk-add"
                    >
                        ${escapeHtml(
                            getString(
                                'addToSelected',
                                'Add to selected'
                            )
                        )}
                    </button>

                    <button
                        type="button"
                        class="button"
                        id="jfa-album-bulk-remove"
                    >
                        ${escapeHtml(
                            getString(
                                'removeFromSelected',
                                'Remove from selected'
                            )
                        )}
                    </button>
                </div>

                <p class="description">
                    ${escapeHtml(
                        getString(
                            'saveHelp',
                            'Changes are saved when you click Update for the album.'
                        )
                    )}
                </p>
            </div>
        `);

        $toolbar.insertBefore($list);
    }

    function renderBulkPersonOptions(filter) {

        const current =
            $('#jfa-album-bulk-person').val();

        const needle =
            normalize(filter);

        const matching =
            people.filter(function (person) {

                return !needle
                    || normalize(person.name)
                        .includes(needle);
            });

        const $select =
            $('#jfa-album-bulk-person');

        $select.empty();

        $select.append(
            $('<option>')
                .val('')
                .text(
                    matching.length
                    ? getString(
                        'selectPerson',
                        'Select person…'
                    )
                    : getString(
                        'noPersonMatches',
                        'No person matches'
                    )
                )
        );

        matching.forEach(function (person) {

            $select.append(
                $('<option>')
                    .val(person.id)
                    .text(person.name)
            );
        });

        if (
            current
            && matching.some(function (person) {
                return String(person.id) === String(current);
            })
        ) {
            $select.val(current);
        }
    }

    function applyBulkPerson(checked) {

        const personId =
            parseInt(
                $('#jfa-album-bulk-person').val(),
                10
            );

        if (!personId) {
            return;
        }

        const $items =
            $list
                .find('.jfa-album-bulk-select:checked')
                .closest('.jfa-album-image-item');

        if (!$items.length) {
            return;
        }

        $items.each(function () {

            const $item = $(this);

            const $checkbox =
                $item.find(
                    '.jfa-album-image-people-list '
                    + 'input[type="checkbox"]'
                    + '[value="' + personId + '"]'
                );

            if ($checkbox.length) {

                $checkbox.prop(
                    'checked',
                    checked
                );

                updatePeopleSummary($item);
            }
        });
    }

    $list.on(
        'click',
        '.jfa-remove-album-image',
        function () {

            $(this)
                .closest('.jfa-album-image-item')
                .remove();

            updateNumbers();
            updateBulkCount();
        }
    );

    $list.on(
        'change',
        '.jfa-album-bulk-select',
        function () {
            updateBulkCount();
        }
    );

    $list.on(
        'change',
        '.jfa-album-image-people-list input[type="checkbox"]',
        function () {

            updatePeopleSummary(
                $(this)
                    .closest('.jfa-album-image-item')
            );
        }
    );

    $list.on(
        'input',
        '.jfa-album-person-search',
        function () {

            const needle =
                normalize($(this).val());

            const $details =
                $(this)
                    .closest('.jfa-album-image-people');

            $details
                .find('.jfa-album-person-option')
                .each(function () {

                    const haystack =
                        String(
                            $(this).attr('data-search')
                            || normalize($(this).text())
                        );

                    $(this).toggle(
                        !needle
                        || haystack.includes(needle)
                    );
                });
        }
    );

    $(document).on(
        'click',
        '#jfa-album-select-all',
        function () {

            $list
                .find('.jfa-album-bulk-select')
                .prop('checked', true);

            updateBulkCount();
        }
    );

    $(document).on(
        'click',
        '#jfa-album-select-none',
        function () {

            $list
                .find('.jfa-album-bulk-select')
                .prop('checked', false);

            updateBulkCount();
        }
    );

    $(document).on(
        'input',
        '#jfa-album-bulk-filter',
        function () {
            renderBulkPersonOptions(
                $(this).val()
            );
        }
    );

    $(document).on(
        'click',
        '#jfa-album-bulk-add',
        function () {
            applyBulkPerson(true);
        }
    );

    $(document).on(
        'click',
        '#jfa-album-bulk-remove',
        function () {
            applyBulkPerson(false);
        }
    );

    let mediaFrame = null;

    $addButton.on(
        'click',
        function (event) {

            event.preventDefault();

            if (mediaFrame) {
                mediaFrame.open();
                return;
            }

            mediaFrame = wp.media({

                title:
                    getString(
                        'addImagesTitle',
                        'Add images to album'
                    ),

                button: {
                    text:
                        getString(
                            'addSelectedImages',
                            'Add selected images'
                        )
                },

                multiple: true,

                library: {
                    type: 'image'
                }
            });

            mediaFrame.on(
                'select',
                function () {

                    const selection =
                        mediaFrame
                            .state()
                            .get('selection');

                    selection.each(
                        function (model) {

                            const attachment =
                                model.toJSON();

                            const id =
                                parseInt(
                                    attachment.id,
                                    10
                                );

                            if (!id) {
                                return;
                            }

                            if (
                                $list.find(
                                    '.jfa-album-image-item'
                                    + '[data-id="'
                                    + id
                                    + '"]'
                                ).length
                            ) {
                                return;
                            }

                            const $item =
                                $(
                                    buildImageItem(
                                        attachment
                                    )
                                );

                            $list.append($item);

                            decorateItem($item);
                        }
                    );

                    updateNumbers();
                    updateBulkCount();
                }
            );

            mediaFrame.open();
        }
    );

    insertBulkToolbar();
    enableSortable();
    decorateAllItems();
    renderBulkPersonOptions('');
});
