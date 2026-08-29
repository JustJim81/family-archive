(function ($) {
    'use strict';

    function previewUrl(attachment) {
        if (
            attachment.sizes
            && attachment.sizes.medium
            && attachment.sizes.medium.url
        ) {
            return attachment.sizes.medium.url;
        }

        return attachment.url || '';
    }

    $(document).on(
        'click',
        '[data-jfa-media-select]',
        function (event) {
            event.preventDefault();

            var button = $(this);
            var control = button.closest(
                '[data-jfa-media-control]'
            );

            var input = control.find(
                '[data-jfa-media-id]'
            );

            var preview = control.find(
                '[data-jfa-media-preview]'
            );

            var removeButton = control.find(
                '[data-jfa-media-remove]'
            );

            var frame = wp.media({
                title:
                    control.attr('data-jfa-media-title')
                    || '',

                button: {
                    text:
                        control.attr(
                            'data-jfa-media-button'
                        )
                        || ''
                },

                library: {
                    type: 'image',
                    jfa_archive_profile_public: 1
                },

                multiple: false
            });

            /*
             * WordPress väljer normalt den nyuppladdade
             * attachment-modellen automatiskt.
             *
             * Select-toolbaren uppdateras däremot vid
             * add/remove/reset i selection. Om modellen
             * först läggs till medan uploading=true kan
             * knappen därför förbli disabled även efter
             * att uploaden blivit färdig.
             *
             * Uppdatera toolbaren när upload-statusen för
             * en vald attachment ändras.
             */
            /*
             * MediaFrame.Select aktiverar sin Library-state
             * först när mediaframen renderas/öppnas.
             *
             * Selection hämtas därför i frame.open-eventet,
             * inte direkt efter wp.media().
             */
            var selection =
                null;


            function refreshMediaToolbarAfterUpload(
                attachment
            ) {
                if (
                    attachment
                    && attachment.get
                    && attachment.get(
                        'uploading'
                    ) === true
                ) {
                    return;
                }


                window.setTimeout(
                    function () {
                        var toolbar =
                            (
                                frame.toolbar
                                && frame.toolbar.get
                            )
                                ? frame.toolbar.get()
                                : null;


                        if (
                            toolbar
                            && toolbar.refresh
                        ) {
                            toolbar.refresh();
                        }
                    },
                    0
                );
            }


            function bindMediaUploadCompletion() {
                var libraryState =
                    frame.state();


                selection =
                    (
                        libraryState
                        && libraryState.get
                    )
                        ? libraryState.get(
                            'selection'
                        )
                        : null;


                if (
                    selection
                    && selection.on
                ) {
                    selection.on(
                        'change:uploading',
                        refreshMediaToolbarAfterUpload
                    );
                }
            }


            frame.on(
                'open',
                bindMediaUploadCompletion
            );


            frame.on(
                'close',
                function () {
                    if (
                        selection
                        && selection.off
                    ) {
                        selection.off(
                            'change:uploading',
                            refreshMediaToolbarAfterUpload
                        );
                    }
                }
            );


            frame.on(
                'select',
                function () {
                    var attachment =
                        frame
                            .state()
                            .get('selection')
                            .first()
                            .toJSON();

                    input.val(
                        attachment.id || 0
                    );

                    preview.empty();

                    var url =
                        previewUrl(
                            attachment
                        );

                    if (url) {
                        $('<img>', {
                            src: url,
                            alt: ''
                        }).appendTo(
                            preview
                        );

                        preview.prop(
                            'hidden',
                            false
                        );
                    } else {
                        preview.prop(
                            'hidden',
                            true
                        );
                    }

                    removeButton.prop(
                        'hidden',
                        false
                    );
                }
            );

            frame.open();
        }
    );

    /*
     * Archive Profile colours:
     * native colour picker + editable hexadecimal value.
     */
    $(document).on(
        'input change',
        '[data-jfa-color-picker]',
        function () {
            var picker =
                $(this);

            var control =
                picker.closest(
                    '.jfa-profile-color'
                );

            control
                .find(
                    '[data-jfa-color-text]'
                )
                .val(
                    picker.val()
                );
        }
    );


    $(document).on(
        'input change',
        '[data-jfa-color-text]',
        function () {
            var textInput =
                $(this);

            var value =
                $.trim(
                    textInput.val()
                );

            if (
                ! /^#[0-9a-fA-F]{6}$/.test(
                    value
                )
            ) {
                return;
            }


            textInput
                .closest(
                    '.jfa-profile-color'
                )
                .find(
                    '[data-jfa-color-picker]'
                )
                .val(
                    value
                );
        }
    );


    $(document).on(
        'click',
        '[data-jfa-media-remove]',
        function (event) {
            event.preventDefault();

            var button = $(this);

            var control = button.closest(
                '[data-jfa-media-control]'
            );

            control
                .find(
                    '[data-jfa-media-id]'
                )
                .val('0');

            control
                .find(
                    '[data-jfa-media-preview]'
                )
                .empty()
                .prop(
                    'hidden',
                    true
                );

            button.prop(
                'hidden',
                true
            );
        }
    );
})(jQuery);


/*
 * N14: design preset colour application.
 *
 * Ett profilval fyller de befintliga färgfälten med
 * profilens rekommenderade palett. Därefter är fälten helt
 * vanliga och kan finjusteras före eller efter sparning.
 */
(function () {
    'use strict';

    const presetInputs =
        document.querySelectorAll(
            '[data-jfa-design-preset]'
        );

    if (!presetInputs.length) {
        return;
    }

    const applyPresetColors =
        function (input) {

            let colors = null;

            try {

                colors =
                    JSON.parse(
                        input.dataset.jfaPresetColors
                        || '{}'
                    );

            } catch (error) {

                return;
            }


            Object.entries(
                colors
            ).forEach(
                function (
                    entry
                ) {

                    const key =
                        entry[0];

                    const value =
                        entry[1];


                    const picker =
                        document.querySelector(
                            '[data-jfa-color-picker]'
                            + '[data-jfa-color-key="'
                            + key
                            + '"]'
                        );

                    const text =
                        document.querySelector(
                            '[data-jfa-color-text]'
                            + '[data-jfa-color-key="'
                            + key
                            + '"]'
                        );


                    if (picker) {
                        picker.value =
                            value;
                    }


                    if (text) {
                        text.value =
                            value;
                    }
                }
            );
        };


    presetInputs.forEach(
        function (
            input
        ) {

            input.addEventListener(
                'change',
                function () {

                    if (
                        input.checked
                    ) {
                        applyPresetColors(
                            input
                        );
                    }
                }
            );
        }
    );
}());


/*
 * N14: homepage mode save isolation.
 *
 * Utgå alltid från serverns faktiskt sparade värde när
 * settings-sidan laddas. Det neutraliserar eventuell
 * formuläråterställning från webbläsaren.
 *
 * En separat touched-markör talar sedan om för PHP om
 * användaren verkligen har ändrat startsideläget under den
 * aktuella sidvisningen.
 */
(function () {
    'use strict';

    const group =
        document.querySelector(
            '[data-jfa-homepage-mode-group]'
        );

    if (!group) {
        return;
    }


    const radios =
        group.querySelectorAll(
            '[data-jfa-homepage-mode]'
        );

    const current =
        group.dataset
            .jfaHomepageModeCurrent
        || 'wordpress';


    radios.forEach(
        function (radio) {

            radio.checked =
                radio.value === current;
        }
    );


    const archiveAddress =
        document.querySelector(
            '[data-jfa-archive-address]'
        );


    const syncArchiveAddress =
        function () {

            if (
                ! archiveAddress
            ) {
                return;
            }


            const selected =
                group.querySelector(
                    '[data-jfa-homepage-mode]:checked'
                );


            const url =
                selected
                && selected.value
                    === 'archive'
                    ? archiveAddress.dataset
                        .jfaArchiveHomeUrl
                    : archiveAddress.dataset
                        .jfaArchiveStandaloneUrl;


            const input =
                archiveAddress.querySelector(
                    '[data-jfa-archive-address-input]'
                );

            const openLink =
                archiveAddress.querySelector(
                    '[data-jfa-open-archive-address]'
                );


            if (input) {
                input.value =
                    url || '';
            }


            if (openLink) {
                openLink.href =
                    url || '#';
            }
        };


    syncArchiveAddress();


    const touched =
        document.createElement(
            'input'
        );

    touched.type =
        'hidden';

    touched.name =
        'jfa_settings[homepage_mode_touched]';

    touched.value =
        '0';

    group.appendChild(
        touched
    );


    radios.forEach(
        function (radio) {

            radio.addEventListener(
                'change',
                function () {

                    touched.value =
                        '1';

                    syncArchiveAddress();
                }
            );
        }
    );
}());


/*
 * N14: copy archive address.
 *
 * Clipboard API kräver normalt secure context. Därför finns
 * även en kompatibel fallback för lokal HTTP-utveckling.
 */
(function () {
    'use strict';

    const container =
        document.querySelector(
            '[data-jfa-archive-address]'
        );

    if (!container) {
        return;
    }


    const input =
        container.querySelector(
            '[data-jfa-archive-address-input]'
        );

    const button =
        container.querySelector(
            '[data-jfa-copy-archive-address]'
        );

    const status =
        container.querySelector(
            '[data-jfa-copy-archive-status]'
        );


    if (
        ! input
        || ! button
    ) {
        return;
    }


    const showStatus =
        function (
            message
        ) {

            if (status) {
                status.textContent =
                    message;
            }
        };


    const fallbackCopy =
        function () {

            input.focus();
            input.select();
            input.setSelectionRange(
                0,
                input.value.length
            );

            const copied =
                document.execCommand(
                    'copy'
                );

            input.blur();

            return copied;
        };


    button.addEventListener(
        'click',
        async function () {

            let copied =
                false;


            try {

                if (
                    navigator.clipboard
                    && window.isSecureContext
                ) {

                    await navigator.clipboard
                        .writeText(
                            input.value
                        );

                    copied =
                        true;

                } else {

                    copied =
                        fallbackCopy();
                }

            } catch (error) {

                try {
                    copied =
                        fallbackCopy();
                } catch (fallbackError) {
                    copied =
                        false;
                }
            }


            showStatus(
                copied
                    ? button.dataset
                        .jfaCopySuccess
                    : button.dataset
                        .jfaCopyFailure
            );
        }
    );
}());
