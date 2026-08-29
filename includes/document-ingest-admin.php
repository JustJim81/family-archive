<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * Registrera dold adminsida för dokumentimport.
 */
function jfa_document_ingest_register_admin_page() {

    add_submenu_page(
        null,
        __(
            'Import document',
            'family-archive'
        ),
        __(
            'Import document',
            'family-archive'
        ),
        'jfa_access_admin',
        'jfa-document-ingest',
        'jfa_document_ingest_admin_page'
    );
}

add_action(
    'admin_menu',
    'jfa_document_ingest_register_admin_page'
);


/**
 * Kontrollera att ett arkivobjekt tillhör den pågående
 * importen för aktuell administratör.
 *
 * @return true|WP_Error
 */
function jfa_document_ingest_validate_archive(
    $archive_id
) {

    $archive_id =
        absint(
            $archive_id
        );

    if (
        ! $archive_id
        || get_post_type(
            $archive_id
        ) !== 'jfa_archive'
    ) {
        return new WP_Error(
            'jfa_document_ingest_invalid_archive',
            __(
                'The document import could not be found.',
                'family-archive'
            )
        );
    }

    if (
        get_post_status(
            $archive_id
        ) !== 'draft'
    ) {
        return new WP_Error(
            'jfa_document_ingest_not_open',
            __(
                'This document import is no longer open.',
                'family-archive'
            )
        );
    }

    if (
        ! current_user_can(
            'edit_post',
            $archive_id
        )
    ) {
        return new WP_Error(
            'jfa_document_ingest_forbidden',
            __(
                'You do not have permission to edit this document.',
                'family-archive'
            )
        );
    }

    $owner_id =
        absint(
            get_post_meta(
                $archive_id,
                '_jfa_document_ingest_owner',
                true
            )
        );

    if (
        ! $owner_id
        || $owner_id
            !== get_current_user_id()
    ) {
        return new WP_Error(
            'jfa_document_ingest_wrong_owner',
            __(
                'This document import belongs to another session.',
                'family-archive'
            )
        );
    }

    return true;
}


/**
 * Skapa draft-objektet som hela importbatchen ska tillhöra.
 *
 * @return int|WP_Error
 */
function jfa_document_ingest_create_archive(
    $data
) {

    if (
        ! current_user_can(
            'jfa_access_admin'
        )
    ) {
        return new WP_Error(
            'jfa_document_ingest_forbidden',
            __(
                'You do not have permission to import documents.',
                'family-archive'
            )
        );
    }

    if ( ! is_array( $data ) ) {
        $data =
            array();
    }

    $title =
        isset(
            $data['title']
        )
            ? sanitize_text_field(
                (string)
                $data['title']
            )
            : '';

    if ( $title === '' ) {
        return new WP_Error(
            'jfa_document_ingest_title_required',
            __(
                'Enter a title for the document.',
                'family-archive'
            )
        );
    }

    $description =
        isset(
            $data['description']
        )
            ? wp_kses_post(
                (string)
                $data['description']
            )
            : '';

    $archive_id =
        wp_insert_post(
            array(
                'post_type' =>
                    'jfa_archive',

                'post_status' =>
                    'draft',

                'post_title' =>
                    $title,

                'post_content' =>
                    $description,

                'post_author' =>
                    get_current_user_id(),
            ),
            true
        );

    if (
        is_wp_error(
            $archive_id
        )
        || ! $archive_id
    ) {
        return is_wp_error(
            $archive_id
        )
            ? $archive_id
            : new WP_Error(
                'jfa_document_ingest_create_failed',
                __(
                    'The document could not be created.',
                    'family-archive'
                )
            );
    }

    $archive_id =
        absint(
            $archive_id
        );

    update_post_meta(
        $archive_id,
        '_jfa_document_ingest_owner',
        get_current_user_id()
    );

    $meta_result =
        jfa_update_archive_meta(
            $archive_id,
            array(
                'date' =>
                    isset(
                        $data['date']
                    )
                        ? $data['date']
                        : '',

                'place' =>
                    isset(
                        $data['place']
                    )
                        ? $data['place']
                        : '',

                'source' =>
                    isset(
                        $data['source']
                    )
                        ? $data['source']
                        : '',
            )
        );

    if (
        is_wp_error(
            $meta_result
        )
    ) {
        wp_delete_post(
            $archive_id,
            true
        );

        return $meta_result;
    }

    $provenance_result =
        jfa_update_material_provenance(
            $archive_id,
            array(
                'original_url' =>
                    isset(
                        $data[
                            'original_url'
                        ]
                    )
                        ? $data[
                            'original_url'
                        ]
                        : '',

                'creator' =>
                    isset(
                        $data[
                            'creator'
                        ]
                    )
                        ? $data[
                            'creator'
                        ]
                        : '',

                'institution' =>
                    isset(
                        $data[
                            'institution'
                        ]
                    )
                        ? $data[
                            'institution'
                        ]
                        : '',

                'rights' =>
                    isset(
                        $data[
                            'rights'
                        ]
                    )
                        ? $data[
                            'rights'
                        ]
                        : '',

                'digitized_by' =>
                    isset(
                        $data[
                            'digitized_by'
                        ]
                    )
                        ? $data[
                            'digitized_by'
                        ]
                        : '',
            )
        );


    if (
        is_wp_error(
            $provenance_result
        )
    ) {

        wp_delete_post(
            $archive_id,
            true
        );

        return $provenance_result;
    }


    $document_type =
        isset(
            $data['document_type']
        )
            ? absint(
                $data[
                    'document_type'
                ]
            )
            : 0;

    if ( $document_type ) {

        $term =
            get_term(
                $document_type,
                'jfa_document_type'
            );

        if (
            ! $term
            || is_wp_error(
                $term
            )
        ) {
            wp_delete_post(
                $archive_id,
                true
            );

            return new WP_Error(
                'jfa_document_ingest_invalid_type',
                __(
                    'The selected document type could not be found.',
                    'family-archive'
                )
            );
        }

        $term_result =
            wp_set_post_terms(
                $archive_id,
                array(
                    $document_type,
                ),
                'jfa_document_type',
                false
            );

        if (
            is_wp_error(
                $term_result
            )
        ) {
            wp_delete_post(
                $archive_id,
                true
            );

            return $term_result;
        }
    }

    return $archive_id;
}


/**
 * Lägg ett redan skapat attachment sist i dokumentsekvensen.
 *
 * @return int|WP_Error Det nya delnumret.
 */
function jfa_document_ingest_append_attachment(
    $archive_id,
    $attachment_id
) {

    $valid =
        jfa_document_ingest_validate_archive(
            $archive_id
        );

    if (
        is_wp_error(
            $valid
        )
    ) {
        return $valid;
    }

    $attachment_id =
        absint(
            $attachment_id
        );

    $attachment =
        get_post(
            $attachment_id
        );

    if (
        ! $attachment
        || $attachment->post_type
            !== 'attachment'
    ) {
        return new WP_Error(
            'jfa_document_ingest_invalid_attachment',
            __(
                'The uploaded document file could not be found.',
                'family-archive'
            )
        );
    }

    if (
        (int)
        $attachment->post_parent
        !== (int)
        $archive_id
    ) {
        return new WP_Error(
            'jfa_document_ingest_wrong_parent',
            __(
                'The uploaded file does not belong to this document.',
                'family-archive'
            )
        );
    }

    if (
        function_exists(
            'jfa_attachment_is_private'
        )
        && ! jfa_attachment_is_private(
            $attachment_id
        )
    ) {
        return new WP_Error(
            'jfa_document_ingest_not_private',
            __(
                'The uploaded document file was not stored in protected storage.',
                'family-archive'
            )
        );
    }

    $files =
        get_post_meta(
            $archive_id,
            '_jfa_archive_files',
            true
        );

    if ( ! is_array( $files ) ) {
        $files =
            array();
    }

    $files =
        array_values(
            array_filter(
                array_map(
                    'absint',
                    $files
                )
            )
        );

    if (
        in_array(
            $attachment_id,
            $files,
            true
        )
    ) {
        return array_search(
            $attachment_id,
            $files,
            true
        ) + 1;
    }

    $files[] =
        $attachment_id;

    $captions =
        jfa_get_archive_file_captions(
            $archive_id
        );

    $result =
        jfa_update_archive_files(
            $archive_id,
            $files,
            $captions
        );

    if (
        is_wp_error(
            $result
        )
    ) {
        return $result;
    }

    return count(
        $files
    );
}


/**
 * Publicera en färdig import.
 *
 * @return true|WP_Error
 */
function jfa_document_ingest_finalize_archive(
    $archive_id
) {

    $valid =
        jfa_document_ingest_validate_archive(
            $archive_id
        );

    if (
        is_wp_error(
            $valid
        )
    ) {
        return $valid;
    }

    $files =
        get_post_meta(
            $archive_id,
            '_jfa_archive_files',
            true
        );

    if ( ! is_array( $files ) ) {
        $files =
            array();
    }

    $files =
        array_values(
            array_filter(
                array_map(
                    'absint',
                    $files
                )
            )
        );

    if ( ! $files ) {
        return new WP_Error(
            'jfa_document_ingest_no_files',
            __(
                'At least one file is required before the document can be published.',
                'family-archive'
            )
        );
    }

    $captions =
        jfa_get_archive_file_captions(
            $archive_id
        );

    /*
     * Kör hela sekvensen genom det kanoniska write-API:t
     * en sista gång innan publicering.
     */
    $files_result =
        jfa_update_archive_files(
            $archive_id,
            $files,
            $captions
        );

    if (
        is_wp_error(
            $files_result
        )
    ) {
        return $files_result;
    }

    $publish_result =
        wp_update_post(
            array(
                'ID' =>
                    $archive_id,

                'post_status' =>
                    'publish',
            ),
            true
        );

    if (
        is_wp_error(
            $publish_result
        )
        || ! $publish_result
    ) {
        return is_wp_error(
            $publish_result
        )
            ? $publish_result
            : new WP_Error(
                'jfa_document_ingest_publish_failed',
                __(
                    'The document could not be published.',
                    'family-archive'
                )
            );
    }

    delete_post_meta(
        $archive_id,
        '_jfa_document_ingest_owner'
    );

    return true;
}


/**
 * Rensa en ofullständig import inklusive attachments.
 *
 * @return true|WP_Error
 */
function jfa_document_ingest_abort_archive(
    $archive_id
) {

    $valid =
        jfa_document_ingest_validate_archive(
            $archive_id
        );

    if (
        is_wp_error(
            $valid
        )
    ) {
        return $valid;
    }

    $attachments =
        get_posts(
            array(
                'post_type' =>
                    'attachment',

                'post_status' =>
                    'inherit',

                'post_parent' =>
                    $archive_id,

                'posts_per_page' =>
                    -1,

                'fields' =>
                    'ids',
            )
        );

    foreach (
        $attachments
        as $attachment_id
    ) {
        wp_delete_attachment(
            absint(
                $attachment_id
            ),
            true
        );
    }

    $deleted =
        wp_delete_post(
            $archive_id,
            true
        );

    if ( ! $deleted ) {
        return new WP_Error(
            'jfa_document_ingest_abort_failed',
            __(
                'The incomplete document could not be removed.',
                'family-archive'
            )
        );
    }

    return true;
}


/**
 * AJAX: skapa importens draft-objekt.
 */
function jfa_document_ingest_ajax_start() {

    if (
        ! current_user_can(
            'jfa_access_admin'
        )
    ) {
        wp_send_json_error(
            array(
                'message' =>
                    __(
                        'You do not have permission to import documents.',
                        'family-archive'
                    ),
            ),
            403
        );
    }

    check_ajax_referer(
        'jfa_document_ingest',
        'nonce'
    );

    $archive_id =
        jfa_document_ingest_create_archive(
            array(
                'title' =>
                    isset(
                        $_POST['title']
                    )
                        ? wp_unslash(
                            $_POST['title']
                        )
                        : '',

                'description' =>
                    isset(
                        $_POST[
                            'description'
                        ]
                    )
                        ? wp_unslash(
                            $_POST[
                                'description'
                            ]
                        )
                        : '',

                'date' =>
                    isset(
                        $_POST['date']
                    )
                        ? wp_unslash(
                            $_POST['date']
                        )
                        : '',

                'place' =>
                    isset(
                        $_POST['place']
                    )
                        ? wp_unslash(
                            $_POST['place']
                        )
                        : '',

                'source' =>
                    isset(
                        $_POST['source']
                    )
                        ? wp_unslash(
                            $_POST['source']
                        )
                        : '',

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

                'document_type' =>
                    isset(
                        $_POST[
                            'document_type'
                        ]
                    )
                        ? absint(
                            $_POST[
                                'document_type'
                            ]
                        )
                        : 0,
            )
        );

    if (
        is_wp_error(
            $archive_id
        )
    ) {
        wp_send_json_error(
            array(
                'message' =>
                    $archive_id->
                        get_error_message(),
            ),
            400
        );
    }

    wp_send_json_success(
        array(
            'archiveId' =>
                absint(
                    $archive_id
                ),
        )
    );
}

add_action(
    'wp_ajax_jfa_document_ingest_start',
    'jfa_document_ingest_ajax_start'
);


/**
 * AJAX: ladda upp en enda dokumentdel.
 */
function jfa_document_ingest_ajax_upload() {

    if (
        ! current_user_can(
            'jfa_access_admin'
        )
    ) {
        wp_send_json_error(
            array(
                'message' =>
                    __(
                        'You do not have permission to import documents.',
                        'family-archive'
                    ),
            ),
            403
        );
    }

    check_ajax_referer(
        'jfa_document_ingest',
        'nonce'
    );

    $archive_id =
        isset(
            $_POST['archive_id']
        )
            ? absint(
                $_POST[
                    'archive_id'
                ]
            )
            : 0;

    $valid =
        jfa_document_ingest_validate_archive(
            $archive_id
        );

    if (
        is_wp_error(
            $valid
        )
    ) {
        wp_send_json_error(
            array(
                'message' =>
                    $valid->
                        get_error_message(),
            ),
            400
        );
    }

    if (
        empty(
            $_FILES['file']
        )
        || ! is_array(
            $_FILES['file']
        )
    ) {
        wp_send_json_error(
            array(
                'message' =>
                    __(
                        'No document file was received.',
                        'family-archive'
                    ),
            ),
            400
        );
    }

    $file =
        $_FILES['file'];

    if (
        ! isset(
            $file['error']
        )
        || (int)
            $file['error']
            !== UPLOAD_ERR_OK
    ) {
        wp_send_json_error(
            array(
                'message' =>
                    __(
                        'The document file upload failed.',
                        'family-archive'
                    ),
            ),
            400
        );
    }

    $file_size =
        isset(
            $file['size']
        )
            ? (int)
                $file['size']
            : 0;

    $max_size =
        wp_max_upload_size();

    if (
        $file_size <= 0
        || (
            $max_size > 0
            && $file_size
                > $max_size
        )
    ) {
        wp_send_json_error(
            array(
                'message' =>
                    sprintf(
                        /* translators: %s: maximum upload size. */
                        __(
                            'The file exceeds the current upload limit of %s.',
                            'family-archive'
                        ),
                        size_format(
                            $max_size
                        )
                    ),
            ),
            400
        );
    }

    $allowed_mimes =
        jfa_archive_allowed_upload_mimes();

    $checked =
        wp_check_filetype_and_ext(
            $file['tmp_name'],
            $file['name'],
            $allowed_mimes
        );

    if (
        empty(
            $checked['ext']
        )
        || empty(
            $checked['type']
        )
    ) {
        wp_send_json_error(
            array(
                'message' =>
                    __(
                        'This file type is not allowed as archive material.',
                        'family-archive'
                    ),
            ),
            400
        );
    }

    require_once ABSPATH
        . 'wp-admin/includes/file.php';

    require_once ABSPATH
        . 'wp-admin/includes/media.php';

    require_once ABSPATH
        . 'wp-admin/includes/image.php';

    $attachment_id =
        0;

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

    try {

        $_REQUEST[
            'post_id'
        ] =
            $archive_id;

        $attachment_id =
            media_handle_upload(
                'file',
                $archive_id,
                array(),
                array(
                    'test_form' =>
                        false,

                    'mimes' =>
                        $allowed_mimes,
                )
            );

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
                    'The uploaded document file was not stored in protected storage.',
                    'family-archive'
                )
            );
        }

        $part_number =
            jfa_document_ingest_append_attachment(
                $archive_id,
                $attachment_id
            );

        if (
            is_wp_error(
                $part_number
            )
        ) {
            throw new Exception(
                $part_number->
                    get_error_message()
            );
        }

        if ( $had_post_id ) {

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

        wp_send_json_success(
            array(
                'attachmentId' =>
                    $attachment_id,

                'partNumber' =>
                    absint(
                        $part_number
                    ),

                'title' =>
                    get_the_title(
                        $attachment_id
                    ),
            )
        );

    } catch ( Throwable $error ) {

        if ( $had_post_id ) {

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
    'wp_ajax_jfa_document_ingest_upload',
    'jfa_document_ingest_ajax_upload'
);


/**
 * AJAX: publicera färdig import.
 */
function jfa_document_ingest_ajax_finish() {

    if (
        ! current_user_can(
            'jfa_access_admin'
        )
    ) {
        wp_send_json_error(
            array(
                'message' =>
                    __(
                        'You do not have permission to import documents.',
                        'family-archive'
                    ),
            ),
            403
        );
    }

    check_ajax_referer(
        'jfa_document_ingest',
        'nonce'
    );

    $archive_id =
        isset(
            $_POST['archive_id']
        )
            ? absint(
                $_POST[
                    'archive_id'
                ]
            )
            : 0;

    $result =
        jfa_document_ingest_finalize_archive(
            $archive_id
        );

    if (
        is_wp_error(
            $result
        )
    ) {
        wp_send_json_error(
            array(
                'message' =>
                    $result->
                        get_error_message(),
            ),
            400
        );
    }

    wp_send_json_success(
        array(
            'archiveId' =>
                $archive_id,

            'title' =>
                get_the_title(
                    $archive_id
                ),

            'editUrl' =>
                get_edit_post_link(
                    $archive_id,
                    ''
                ),

            'viewUrl' =>
                get_permalink(
                    $archive_id
                ),
        )
    );
}

add_action(
    'wp_ajax_jfa_document_ingest_finish',
    'jfa_document_ingest_ajax_finish'
);


/**
 * AJAX: rensa misslyckad import.
 */
function jfa_document_ingest_ajax_abort() {

    if (
        ! current_user_can(
            'jfa_access_admin'
        )
    ) {
        wp_send_json_error(
            array(
                'message' =>
                    __(
                        'You do not have permission to import documents.',
                        'family-archive'
                    ),
            ),
            403
        );
    }

    check_ajax_referer(
        'jfa_document_ingest',
        'nonce'
    );

    $archive_id =
        isset(
            $_POST['archive_id']
        )
            ? absint(
                $_POST[
                    'archive_id'
                ]
            )
            : 0;

    $result =
        jfa_document_ingest_abort_archive(
            $archive_id
        );

    if (
        is_wp_error(
            $result
        )
    ) {
        wp_send_json_error(
            array(
                'message' =>
                    $result->
                        get_error_message(),
            ),
            500
        );
    }

    wp_send_json_success();
}

add_action(
    'wp_ajax_jfa_document_ingest_abort',
    'jfa_document_ingest_ajax_abort'
);


/**
 * Assets för Document Ingest.
 */
function jfa_document_ingest_admin_assets() {

    if (
        ! isset(
            $_GET['page']
        )
        || sanitize_key(
            wp_unslash(
                $_GET['page']
            )
        ) !== 'jfa-document-ingest'
    ) {
        return;
    }

    $js_path =
        plugin_dir_path(
            __FILE__
        )
        . '../assets/js/document-ingest-admin.js';

    $css_path =
        plugin_dir_path(
            __FILE__
        )
        . '../assets/css/document-ingest-admin.css';

    wp_enqueue_script(
        'jfa-document-ingest-admin',
        plugins_url(
            '../assets/js/document-ingest-admin.js',
            __FILE__
        ),
        array(),
        file_exists(
            $js_path
        )
            ? (string)
                filemtime(
                    $js_path
                )
            : JFA_VERSION,
        true
    );

    wp_localize_script(
        'jfa-document-ingest-admin',
        'jfaDocumentIngest',
        array(
            'ajaxUrl' =>
                admin_url(
                    'admin-ajax.php'
                ),

            'nonce' =>
                wp_create_nonce(
                    'jfa_document_ingest'
                ),

            'chooseFiles' =>
                __(
                    'Choose at least one file.',
                    'family-archive'
                ),

            'titleRequired' =>
                __(
                    'Enter a title for the document.',
                    'family-archive'
                ),

            'starting' =>
                __(
                    'Creating document…',
                    'family-archive'
                ),

            'uploading' =>
                __(
                    /* translators: 1: current file number, 2: total number of files. */
                    'Uploading file %1$s of %2$s…',
                    'family-archive'
                ),

            'finalizing' =>
                __(
                    'Publishing document…',
                    'family-archive'
                ),

            'complete' =>
                __(
                    'Document import complete.',
                    'family-archive'
                ),

            'failed' =>
                __(
                    'The document import failed.',
                    'family-archive'
                ),

            'cleaned' =>
                __(
                    'The incomplete document was removed.',
                    'family-archive'
                ),

            'cleanupFailed' =>
                __(
                    'The import failed and the incomplete draft could not be removed automatically.',
                    'family-archive'
                ),

            'editDocument' =>
                __(
                    'Edit document',
                    'family-archive'
                ),
        )
    );

    wp_enqueue_style(
        'jfa-document-ingest-admin',
        plugins_url(
            '../assets/css/document-ingest-admin.css',
            __FILE__
        ),
        array(),
        file_exists(
            $css_path
        )
            ? (string)
                filemtime(
                    $css_path
                )
            : JFA_VERSION
    );
}

add_action(
    'admin_enqueue_scripts',
    'jfa_document_ingest_admin_assets'
);


/**
 * Document Ingest-vyn.
 */
function jfa_document_ingest_admin_page() {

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

    $document_types =
        get_terms(
            array(
                'taxonomy' =>
                    'jfa_document_type',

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
            $document_types
        )
    ) {
        $document_types =
            array();
    }

    ?>

    <div class="wrap jfa-document-ingest">

        <p>
            <a
                href="<?php
                    echo esc_url(
                        admin_url(
                            'admin.php?page=jfa-document-manager'
                        )
                    );
                ?>"
            >
                &larr;
                <?php
                esc_html_e(
                    'Back to documents',
                    'family-archive'
                );
                ?>
            </a>
        </p>

        <h1>
            <?php
            esc_html_e(
                'Import document',
                'family-archive'
            );
            ?>
        </h1>

        <p class="description">
            <?php
            esc_html_e(
                'Import one or many files as a single document. Files are stored in natural filename order and become the ordered parts of the document.',
                'family-archive'
            );
            ?>
        </p>

        <form
            class="jfa-document-ingest-form"
            data-jfa-document-ingest-form
        >

            <div class="jfa-document-ingest-panel">

                <div class="jfa-document-ingest-fields">

                    <label class="is-wide">

                        <span>
                            <?php
                            esc_html_e(
                                'Title',
                                'family-archive'
                            );
                            ?>
                        </span>

                        <input
                            type="text"
                            required
                            data-jfa-document-ingest-title
                        >

                    </label>

                    <label>

                        <span>
                            <?php
                            esc_html_e(
                                'Date / period',
                                'family-archive'
                            );
                            ?>
                        </span>

                        <input
                            type="text"
                            data-jfa-document-ingest-date
                        >

                    </label>

                    <label>

                        <span>
                            <?php
                            esc_html_e(
                                'Place',
                                'family-archive'
                            );
                            ?>
                        </span>

                        <input
                            type="text"
                            data-jfa-document-ingest-place
                        >

                    </label>

                    <?php if (
                        $document_types
                    ) : ?>

                        <label>

                            <span>
                                <?php
                                esc_html_e(
                                    'Document type',
                                    'family-archive'
                                );
                                ?>
                            </span>

                            <select
                                data-jfa-document-ingest-type
                            >

                                <option value="0">
                                    <?php
                                    esc_html_e(
                                        'No document type',
                                        'family-archive'
                                    );
                                    ?>
                                </option>

                                <?php foreach (
                                    $document_types
                                    as $term
                                ) : ?>

                                    <option
                                        value="<?php
                                            echo esc_attr(
                                                $term->
                                                    term_id
                                            );
                                        ?>"
                                    >
                                        <?php
                                        echo esc_html(
                                            $term->name
                                        );
                                        ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </label>

                    <?php endif; ?>

                    <label
                        class="<?php
                            echo $document_types
                                ? ''
                                : 'is-wide';
                        ?>"
                    >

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
                            data-jfa-document-ingest-source
                            placeholder="<?php
                                echo esc_attr__(
                                    'Example: Family papers after Karin Jonsson',
                                    'family-archive'
                                );
                            ?>"
                        >

                    </label>


                    <?php
                    jfa_render_material_provenance_ingest_fields(
                        'document-ingest',
                        'jfa_archive'
                    );
                    ?>


                    <label class="is-wide">

                        <span>
                            <?php
                            esc_html_e(
                                'Description',
                                'family-archive'
                            );
                            ?>
                        </span>

                        <textarea
                            rows="6"
                            data-jfa-document-ingest-description
                        ></textarea>

                    </label>

                </div>

                <label class="jfa-document-ingest-files">

                    <span>
                        <?php
                        esc_html_e(
                            'Document files',
                            'family-archive'
                        );
                        ?>
                    </span>

                    <input
                        type="file"
                        multiple
                        required
                        accept="image/*,.pdf,.docx,.xlsx,.pptx,.odt,.ods,.odp,.mp4,.m4v,.mov"
                        data-jfa-document-ingest-files
                    >

                    <small>
                        <?php
                        esc_html_e(
                            'Files are uploaded one at a time in natural filename order. A scan batch such as page1.jpg, page2.jpg … page30.jpg therefore becomes one document with 30 ordered parts.',
                            'family-archive'
                        );
                        ?>
                    </small>

                </label>

            </div>

            <div class="jfa-document-ingest-actions">

                <button
                    type="submit"
                    class="button button-primary"
                    data-jfa-document-ingest-submit
                >
                    <?php
                    esc_html_e(
                        'Import document',
                        'family-archive'
                    );
                    ?>
                </button>

            </div>

            <div
                class="jfa-document-ingest-progress"
                data-jfa-document-ingest-progress
                hidden
            >

                <progress
                    value="0"
                    max="1"
                    data-jfa-document-ingest-progress-bar
                ></progress>

                <p
                    data-jfa-document-ingest-status
                ></p>

                <ol
                    data-jfa-document-ingest-results
                ></ol>

                <p
                    data-jfa-document-ingest-finish-link
                    hidden
                ></p>

            </div>

        </form>

    </div>

    <?php
}
