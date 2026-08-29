<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * Registrera dold adminsida för import av fotografier.
 */
function jfa_photo_ingest_register_admin_page() {

    add_submenu_page(
        null,
        __(
            'Add photographs',
            'family-archive'
        ),
        __(
            'Add photographs',
            'family-archive'
        ),
        'jfa_access_admin',
        'jfa-photo-ingest',
        'jfa_photo_ingest_admin_page'
    );
}

add_action(
    'admin_menu',
    'jfa_photo_ingest_register_admin_page',
    30
);


/**
 * Ladda assets bara på ingest-sidan.
 */
function jfa_photo_ingest_admin_assets(
    $hook_suffix
) {

    if (
        $hook_suffix
        !== 'admin_page_jfa-photo-ingest'
    ) {
        return;
    }


    $css_path =
        dirname( __DIR__ )
        . '/assets/css/photo-ingest-admin.css';


    $js_path =
        dirname( __DIR__ )
        . '/assets/js/photo-ingest-admin.js';


    wp_enqueue_style(
        'jfa-photo-ingest-admin',
        plugins_url(
            '../assets/css/photo-ingest-admin.css',
            __FILE__
        ),
        array(),
        file_exists( $css_path )
            ? (string) filemtime(
                $css_path
            )
            : JFA_VERSION
    );


    wp_enqueue_script(
        'jfa-photo-ingest-admin',
        plugins_url(
            '../assets/js/photo-ingest-admin.js',
            __FILE__
        ),
        array(),
        file_exists( $js_path )
            ? (string) filemtime(
                $js_path
            )
            : JFA_VERSION,
        true
    );


    wp_localize_script(
        'jfa-photo-ingest-admin',
        'jfaPhotoIngest',
        array(
            'ajaxUrl' =>
                admin_url(
                    'admin-ajax.php'
                ),

            'nonce' =>
                wp_create_nonce(
                    'jfa_photo_ingest'
                ),

            'uploading' =>
                __(
                    /*
                     * translators: 1: current photograph number, 2: total number of photographs.
                     */
                    'Uploading photograph %1$s of %2$s…',
                    'family-archive'
                ),

            'complete' =>
                __(
                    'Import complete.',
                    'family-archive'
                ),

            'failed' =>
                __(
                    'Some photographs could not be imported.',
                    'family-archive'
                ),

            'uploadFailed' =>
                __(
                    'Upload failed.',
                    'family-archive'
                ),

            'chooseFiles' =>
                __(
                    'Choose at least one image file.',
                    'family-archive'
                ),
        )
    );
}

add_action(
    'admin_enqueue_scripts',
    'jfa_photo_ingest_admin_assets'
);


/**
 * Tillåtna bild-MIME-typer för ingest.
 */
function jfa_photo_ingest_allowed_mimes() {

    $result =
        array();


    foreach (
        get_allowed_mime_types()
        as $extension => $mime
    ) {

        if (
            strpos(
                $mime,
                'image/'
            ) === 0
        ) {
            $result[
                $extension
            ] =
                $mime;
        }
    }


    return $result;
}


/**
 * Skapa ett säkert fotonamn från filnamnet.
 */
function jfa_photo_ingest_title_from_filename(
    $filename
) {

    $filename =
        wp_basename(
            (string) $filename
        );


    $title =
        pathinfo(
            $filename,
            PATHINFO_FILENAME
        );


    $title =
        sanitize_text_field(
            $title
        );


    if (
        $title === ''
    ) {
        $title =
            __(
                'Photograph',
                'family-archive'
            );
    }


    return $title;
}


/**
 * Lägg till ett attachment sist i ett album.
 *
 * @return true|WP_Error
 */
function jfa_photo_ingest_append_to_album(
    $album_id,
    $attachment_id
) {

    $album_id =
        absint(
            $album_id
        );

    $attachment_id =
        absint(
            $attachment_id
        );


    if (
        ! $album_id
    ) {
        return true;
    }


    if (
        get_post_type(
            $album_id
        ) !== 'jfa_album'
        || ! current_user_can(
            'edit_post',
            $album_id
        )
    ) {
        return new WP_Error(
            'jfa_photo_ingest_invalid_album',
            __(
                'The album could not be found.',
                'family-archive'
            )
        );
    }


    $images =
        get_post_meta(
            $album_id,
            '_jfa_album_images',
            true
        );


    if (
        ! is_array(
            $images
        )
    ) {
        $images =
            array();
    }


    $images =
        array_values(
            array_unique(
                array_filter(
                    array_map(
                        'absint',
                        $images
                    )
                )
            )
        );


    if (
        ! in_array(
            $attachment_id,
            $images,
            true
        )
    ) {
        $images[] =
            $attachment_id;
    }


    $result =
        jfa_update_album_images(
            $album_id,
            $images
        );


    if (
        is_wp_error(
            $result
        )
    ) {
        return $result;
    }


    return true;
}


/**
 * AJAX: importera en enda bild.
 *
 * Webbläsaren skickar en fil per request. Därmed begränsar
 * PHP:s max_file_uploads inte hur många fotografier som kan
 * ligga i en hel importkö.
 */
function jfa_photo_ingest_ajax_upload() {

    if (
        ! current_user_can(
            'jfa_access_admin'
        )
    ) {
        wp_send_json_error(
            array(
                'message' =>
                    __(
                        'You do not have permission to add photographs.',
                        'family-archive'
                    ),
            ),
            403
        );
    }


    check_ajax_referer(
        'jfa_photo_ingest',
        'nonce'
    );


    if (
        empty(
            $_FILES[
                'file'
            ]
        )
        || ! is_array(
            $_FILES[
                'file'
            ]
        )
    ) {
        wp_send_json_error(
            array(
                'message' =>
                    __(
                        'No image file was received.',
                        'family-archive'
                    ),
            ),
            400
        );
    }


    $file =
        $_FILES[
            'file'
        ];


    if (
        ! isset(
            $file[
                'error'
            ]
        )
        || (int) $file[
            'error'
        ] !== UPLOAD_ERR_OK
    ) {
        wp_send_json_error(
            array(
                'message' =>
                    __(
                        'The image upload failed.',
                        'family-archive'
                    ),
            ),
            400
        );
    }


    $allowed_mimes =
        jfa_photo_ingest_allowed_mimes();


    $checked =
        wp_check_filetype_and_ext(
            $file[
                'tmp_name'
            ],
            $file[
                'name'
            ],
            $allowed_mimes
        );


    if (
        empty(
            $checked[
                'ext'
            ]
        )
        || empty(
            $checked[
                'type'
            ]
        )
        || strpos(
            $checked[
                'type'
            ],
            'image/'
        ) !== 0
    ) {
        wp_send_json_error(
            array(
                'message' =>
                    __(
                        'This file is not an allowed image type.',
                        'family-archive'
                    ),
            ),
            400
        );
    }


    $folder_id =
        isset(
            $_POST[
                'folder_id'
            ]
        )
            ? absint(
                $_POST[
                    'folder_id'
                ]
            )
            : 0;


    if (
        $folder_id
    ) {

        $folder =
            get_term(
                $folder_id,
                'jfa_photo_folder'
            );


        if (
            ! $folder
            || is_wp_error(
                $folder
            )
        ) {
            wp_send_json_error(
                array(
                    'message' =>
                        __(
                            'The destination folder could not be found.',
                            'family-archive'
                        ),
                ),
                400
            );
        }
    }


    $album_id =
        isset(
            $_POST[
                'album_id'
            ]
        )
            ? absint(
                $_POST[
                    'album_id'
                ]
            )
            : 0;


    if (
        $album_id
        && (
            get_post_type(
                $album_id
            ) !== 'jfa_album'
            || ! current_user_can(
                'edit_post',
                $album_id
            )
        )
    ) {
        wp_send_json_error(
            array(
                'message' =>
                    __(
                        'The album could not be found.',
                        'family-archive'
                    ),
            ),
            400
        );
    }


    $source =
        isset(
            $_POST[
                'source'
            ]
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_POST[
                        'source'
                    ]
                )
            )
            : '';


    $provenance_data =
        array(
            'original_url' =>
                isset(
                    $_POST[
                        'original_url'
                    ]
                )
                    ? wp_unslash(
                        $_POST[
                            'original_url'
                        ]
                    )
                    : '',

            'creator' =>
                isset(
                    $_POST[
                        'creator'
                    ]
                )
                    ? wp_unslash(
                        $_POST[
                            'creator'
                        ]
                    )
                    : '',

            'institution' =>
                isset(
                    $_POST[
                        'institution'
                    ]
                )
                    ? wp_unslash(
                        $_POST[
                            'institution'
                        ]
                    )
                    : '',

            'rights' =>
                isset(
                    $_POST[
                        'rights'
                    ]
                )
                    ? wp_unslash(
                        $_POST[
                            'rights'
                        ]
                    )
                    : '',

            'digitized_by' =>
                isset(
                    $_POST[
                        'digitized_by'
                    ]
                )
                    ? wp_unslash(
                        $_POST[
                            'digitized_by'
                        ]
                    )
                    : '',
        );


    $photo_id =
        wp_insert_post(
            array(
                'post_type' =>
                    'jfa_photo',

                'post_status' =>
                    'draft',

                'post_title' =>
                    jfa_photo_ingest_title_from_filename(
                        $file[
                            'name'
                        ]
                    ),
            ),
            true
        );


    if (
        is_wp_error(
            $photo_id
        )
    ) {
        wp_send_json_error(
            array(
                'message' =>
                    $photo_id->
                        get_error_message(),
            ),
            500
        );
    }


    $photo_id =
        absint(
            $photo_id
        );


    $attachment_id =
        0;


    try {

        require_once ABSPATH
            . 'wp-admin/includes/file.php';

        require_once ABSPATH
            . 'wp-admin/includes/media.php';

        require_once ABSPATH
            . 'wp-admin/includes/image.php';


        $had_post_id =
            array_key_exists(
                'post_id',
                $_REQUEST
            );


        $previous_post_id =
            $had_post_id
                ? $_REQUEST[
                    'post_id'
                ]
                : null;


        $_REQUEST[
            'post_id'
        ] =
            $photo_id;


        $attachment_id =
            media_handle_upload(
                'file',
                $photo_id,
                array(),
                array(
                    'test_form' =>
                        false,
                )
            );


        if (
            $had_post_id
        ) {
            $_REQUEST[
                'post_id'
            ] =
                $previous_post_id;

        } else {

            unset(
                $_REQUEST[
                    'post_id'
                ]
            );
        }


        if (
            is_wp_error(
                $attachment_id
            )
        ) {
            throw new Exception(
                $attachment_id->
                    get_error_message()
            );
        }


        $attachment_id =
            absint(
                $attachment_id
            );


        if (
            ! jfa_attachment_is_private(
                $attachment_id
            )
        ) {
            throw new Exception(
                __(
                    'The photograph was not stored in protected storage.',
                    'family-archive'
                )
            );
        }


        if (
            ! set_post_thumbnail(
                $photo_id,
                $attachment_id
            )
        ) {

            $thumbnail_id =
                absint(
                    get_post_thumbnail_id(
                        $photo_id
                    )
                );


            if (
                $thumbnail_id
                !== $attachment_id
            ) {
                throw new Exception(
                    __(
                        'The photograph could not be linked to its image file.',
                        'family-archive'
                    )
                );
            }
        }


        $meta_result =
            jfa_update_photo_archive_meta(
                $photo_id,
                array(
                    'source' =>
                        $source,
                )
            );


        if (
            is_wp_error(
                $meta_result
            )
        ) {
            throw new Exception(
                $meta_result->
                    get_error_message()
            );
        }


        $provenance_result =
            jfa_update_material_provenance(
                $photo_id,
                $provenance_data
            );


        if (
            is_wp_error(
                $provenance_result
            )
        ) {
            throw new Exception(
                $provenance_result->
                    get_error_message()
            );
        }


        $folder_result =
            jfa_set_photo_folder(
                $photo_id,
                $folder_id
            );


        if (
            is_wp_error(
                $folder_result
            )
        ) {
            throw new Exception(
                $folder_result->
                    get_error_message()
            );
        }


        update_post_meta(
            $photo_id,
            '_jfa_review_status',
            'published'
        );


        $publish_result =
            wp_update_post(
                array(
                    'ID' =>
                        $photo_id,

                    'post_status' =>
                        'publish',
                ),
                true
            );


        if (
            is_wp_error(
                $publish_result
            )
        ) {
            throw new Exception(
                $publish_result->
                    get_error_message()
            );
        }


        $album_result =
            jfa_photo_ingest_append_to_album(
                $album_id,
                $attachment_id
            );


        if (
            is_wp_error(
                $album_result
            )
        ) {
            throw new Exception(
                $album_result->
                    get_error_message()
            );
        }


        wp_send_json_success(
            array(
                'photoId' =>
                    $photo_id,

                'attachmentId' =>
                    $attachment_id,

                'title' =>
                    get_the_title(
                        $photo_id
                    ),
            )
        );

    } catch ( Throwable $error ) {

        if (
            $attachment_id
            && ! is_wp_error(
                $attachment_id
            )
        ) {
            wp_delete_attachment(
                absint(
                    $attachment_id
                ),
                true
            );
        }


        wp_delete_post(
            $photo_id,
            true
        );


        wp_send_json_error(
            array(
                'message' =>
                    $error->
                        getMessage(),
            ),
            500
        );
    }
}

add_action(
    'wp_ajax_jfa_photo_ingest_upload',
    'jfa_photo_ingest_ajax_upload'
);


/**
 * Ingest-vyn.
 */
function jfa_photo_ingest_admin_page() {

    if (
        ! current_user_can(
            'jfa_access_admin'
        )
    ) {
        wp_die(
            esc_html__(
                'You do not have permission to access this page.',
                'family-archive'
            )
        );
    }


    $folders =
        get_terms(
            array(
                'taxonomy' =>
                    'jfa_photo_folder',

                'hide_empty' =>
                    false,

                'orderby' =>
                    'name',

                'order' =>
                    'ASC',
            )
        );


    if (
        is_wp_error(
            $folders
        )
    ) {
        $folders =
            array();
    }


    $albums =
        get_posts(
            array(
                'post_type' =>
                    'jfa_album',

                'post_status' =>
                    array(
                        'publish',
                        'draft',
                        'pending',
                        'private',
                    ),

                'posts_per_page' =>
                    -1,

                'orderby' =>
                    'title',

                'order' =>
                    'ASC',
            )
        );


    $photo_manager_url =
        admin_url(
            'admin.php?page=jfa-photo-manager'
        );


    ?>
    <div class="wrap jfa-photo-ingest">

        <p>
            <a
                href="<?php
                    echo esc_url(
                        $photo_manager_url
                    );
                ?>"
            >
                &larr;
                <?php
                esc_html_e(
                    'Back to photographs',
                    'family-archive'
                );
                ?>
            </a>
        </p>


        <h1>
            <?php
            esc_html_e(
                'Add photographs',
                'family-archive'
            );
            ?>
        </h1>


        <p class="description">
            <?php
            esc_html_e(
                'Import one or many image files. Every file becomes its own photograph in the archive.',
                'family-archive'
            );
            ?>
        </p>


        <form
            class="jfa-photo-ingest-form"
            data-jfa-photo-ingest-form
        >

            <div class="jfa-photo-ingest-panel">

                <label class="jfa-photo-ingest-files">

                    <span>
                        <?php
                        esc_html_e(
                            'Image files',
                            'family-archive'
                        );
                        ?>
                    </span>

                    <input
                        type="file"
                        accept="image/*"
                        multiple
                        required
                        data-jfa-photo-ingest-files
                    >

                    <small>
                        <?php
                        esc_html_e(
                            'Files are uploaded one at a time in filename order, so large slide or scan batches are not limited by PHP max_file_uploads.',
                            'family-archive'
                        );
                        ?>
                    </small>

                </label>


                <div class="jfa-photo-ingest-fields">

                    <label>

                        <span>
                            <?php
                            esc_html_e(
                                'Archive folder',
                                'family-archive'
                            );
                            ?>
                        </span>

                        <select data-jfa-photo-ingest-folder>

                            <option value="0">
                                <?php
                                esc_html_e(
                                    'Unsorted',
                                    'family-archive'
                                );
                                ?>
                            </option>

                            <?php
                            jfa_photo_manager_folder_options(
                                $folders
                            );
                            ?>

                        </select>

                    </label>


                    <label>

                        <span>
                            <?php
                            esc_html_e(
                                'Album',
                                'family-archive'
                            );
                            ?>
                        </span>

                        <select data-jfa-photo-ingest-album>

                            <option value="0">
                                <?php
                                esc_html_e(
                                    'Do not add to an album',
                                    'family-archive'
                                );
                                ?>
                            </option>

                            <?php foreach (
                                $albums
                                as $album
                            ) : ?>

                                <option
                                    value="<?php
                                        echo esc_attr(
                                            $album->ID
                                        );
                                    ?>"
                                >
                                    <?php
                                    echo esc_html(
                                        $album->
                                            post_title
                                    );
                                    ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </label>


                    <label class="is-wide">

                        <span>
                            <?php
                            esc_html_e(
                                'Source / provenance',
                                'family-archive'
                            );
                            ?>
                        </span>

                        <input
                            type="text"
                            data-jfa-photo-ingest-source
                            placeholder="<?php
                                echo esc_attr__(
                                    'Example: Slide box after Karin Jonsson, box 4',
                                    'family-archive'
                                );
                            ?>"
                        >

                    </label>


                    <?php
                    jfa_render_material_provenance_ingest_fields(
                        'photo-ingest',
                        'jfa_photo'
                    );
                    ?>


                </div>

            </div>


            <div class="jfa-photo-ingest-actions">

                <button
                    type="submit"
                    class="button button-primary"
                    data-jfa-photo-ingest-submit
                >
                    <?php
                    esc_html_e(
                        'Import photographs',
                        'family-archive'
                    );
                    ?>
                </button>

            </div>


            <div
                class="jfa-photo-ingest-progress"
                data-jfa-photo-ingest-progress
                hidden
            >

                <progress
                    value="0"
                    max="1"
                    data-jfa-photo-ingest-progress-bar
                ></progress>

                <p data-jfa-photo-ingest-status></p>

                <ul data-jfa-photo-ingest-results></ul>

            </div>

        </form>

    </div>
    <?php
}
