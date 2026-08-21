<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * INSKICKAT MATERIAL
 * =========================================================
 *
 * Privat inkorg för material som familjemedlemmar
 * skickar till Familjearkivet.
 *
 * Inget material publiceras automatiskt.
 */


/**
 * Registrera intern posttyp.
 */
function jfa_register_contribution_post_type() {

    $labels = array(
        'name'          => __(
            'Submitted material',
            'family-archive'
        ),
        'singular_name' => __(
            'Submitted item',
            'family-archive'
        ),
        'menu_name'     => __(
            'Submitted material',
            'family-archive'
        ),
        'all_items'     => __(
            'Submitted material',
            'family-archive'
        ),
        'view_item'     => __(
            'View submitted material',
            'family-archive'
        ),
        'search_items'  => __(
            'Search submitted material',
            'family-archive'
        ),
        'not_found'     => __(
            'No submitted material found',
            'family-archive'
        ),
    );

    register_post_type(
        'jfa_contribution',
        array(
            'labels' => $labels,

            /*
             * Detta är en administrativ inkorg,
             * inte publikt innehåll.
             */
            'public'              => false,
            'publicly_queryable'  => false,
            'exclude_from_search' => true,

            /*
             * Vi kommer att skapa vår egen
             * granskningssida senare.
             */
            'show_ui'      => false,
            'show_in_menu' => false,
            'show_in_rest' => false,

            'supports' => array(
                'title',
            ),
        )
    );
}

add_action(
    'init',
    'jfa_register_contribution_post_type'
);


/**
 * Tillåtna materialtyper.
 */
function jfa_contribution_types() {

    return array(
        'photo' =>
            __(
                'Photo',
                'family-archive'
            ),

        'document' =>
            __(
                'Document',
                'family-archive'
            ),

        'video' =>
            __(
                'Video',
                'family-archive'
            ),

        'other' =>
            __(
                'Other',
                'family-archive'
            ),

        'unknown' =>
            __(
                'Not sure',
                'family-archive'
            ),
    );
}


/**
 * Läsbar etikett för materialtyp.
 */
function jfa_contribution_type_label( $type ) {

    $types =
        jfa_contribution_types();

    return isset( $types[ $type ] )
        ? $types[ $type ]
        : __(
            'Unknown',
            'family-archive'
        );
}


/**
 * Läsbar etikett för bidragets status.
 */
function jfa_contribution_status_label(
    $status
) {

    switch ( $status ) {

        case 'published':
            return __(
                'Published',
                'family-archive'
            );

        case 'rejected':
            return __(
                'Rejected',
                'family-archive'
            );

        case 'pending':
        default:
            return __(
                'Pending',
                'family-archive'
            );
    }
}


/**
 * =========================================================
 * SKAPA INSKICKAT MATERIAL
 * =========================================================
 */

function jfa_create_contribution(
    $title,
    $type,
    $description,
    $date,
    $place,
    $source,
    $user_id = 0
) {

    $user_id = $user_id
        ? absint( $user_id )
        : get_current_user_id();

    if ( ! $user_id ) {
        return new WP_Error(
            'jfa_contribution_not_logged_in',
            __(
                'You must be logged in.',
                'family-archive'
            )
        );
    }


    if (
        function_exists(
            'jfa_user_account_is_enabled'
        )
        && ! jfa_user_account_is_enabled(
            $user_id
        )
    ) {
        return new WP_Error(
            'jfa_contribution_account_disabled',
            __(
                'The account is disabled.',
                'family-archive'
            )
        );
    }


    $title =
        sanitize_text_field(
            $title
        );

    $type =
        sanitize_key(
            $type
        );

    $description =
        sanitize_textarea_field(
            $description
        );

    $date =
        sanitize_text_field(
            $date
        );

    $place =
        sanitize_text_field(
            $place
        );

    $source =
        sanitize_text_field(
            $source
        );


    if ( $title === '' ) {
        return new WP_Error(
            'jfa_contribution_missing_title',
            __(
                'Enter a title.',
                'family-archive'
            )
        );
    }


    $types =
        jfa_contribution_types();

    if ( ! isset( $types[ $type ] ) ) {
        return new WP_Error(
            'jfa_contribution_invalid_type',
            __(
                'Choose the type of material.',
                'family-archive'
            )
        );
    }


    $user =
        get_userdata(
            $user_id
        );


    $contribution_id =
        wp_insert_post(
            array(
                'post_type'   => 'jfa_contribution',
                'post_status' => 'publish',
                'post_title'  => $title,
            ),
            true
        );


    if (
        is_wp_error(
            $contribution_id
        )
        || ! $contribution_id
    ) {
        return new WP_Error(
            'jfa_contribution_save_error',
            __(
                'The contribution could not be created.',
                'family-archive'
            )
        );
    }


    update_post_meta(
        $contribution_id,
        '_jfa_contribution_type',
        $type
    );

    update_post_meta(
        $contribution_id,
        '_jfa_contribution_description',
        $description
    );

    update_post_meta(
        $contribution_id,
        '_jfa_contribution_date',
        $date
    );

    update_post_meta(
        $contribution_id,
        '_jfa_contribution_place',
        $place
    );

    update_post_meta(
        $contribution_id,
        '_jfa_contribution_source',
        $source
    );

    update_post_meta(
        $contribution_id,
        '_jfa_contribution_user_id',
        $user_id
    );

    update_post_meta(
        $contribution_id,
        '_jfa_contribution_user_name',
        $user
            ? $user->display_name
            : ''
    );

    update_post_meta(
        $contribution_id,
        '_jfa_contribution_created_at',
        current_time( 'mysql' )
    );

    update_post_meta(
        $contribution_id,
        '_jfa_contribution_status',
        'pending'
    );

    update_post_meta(
        $contribution_id,
        '_jfa_contribution_files',
        array()
    );


    return $contribution_id;
}


/**
 * =========================================================
 * LADDA UPP FILER
 * =========================================================
 */

function jfa_upload_contribution_files(
    $contribution_id
) {

    $contribution_id =
        absint(
            $contribution_id
        );

    if (
        ! $contribution_id
        || get_post_type(
            $contribution_id
        ) !== 'jfa_contribution'
    ) {
        return new WP_Error(
            'jfa_contribution_invalid',
            __(
                'The contribution could not be found.',
                'family-archive'
            )
        );
    }


    if (
        empty(
            $_FILES['jfa_contribution_files']
        )
        || empty(
            $_FILES[
                'jfa_contribution_files'
            ]['name']
        )
    ) {
        return new WP_Error(
            'jfa_contribution_no_files',
            __(
                'Select at least one file.',
                'family-archive'
            )
        );
    }


    require_once ABSPATH
        . 'wp-admin/includes/file.php';

    require_once ABSPATH
        . 'wp-admin/includes/media.php';

    require_once ABSPATH
        . 'wp-admin/includes/image.php';


    $files =
        $_FILES[
            'jfa_contribution_files'
        ];


    /*
     * Normalisera filinformationen.
     *
     * PHP kan representera en ensam fil annorlunda
     * än flera filer beroende på request/browser.
     * Här gör vi alltid varje del till en array.
     */
    foreach (
        array(
            'name',
            'type',
            'tmp_name',
            'error',
            'size',
        )
        as $key
    ) {

        if (
            ! isset( $files[ $key ] )
        ) {
            $files[ $key ] = array();
        }

        if (
            ! is_array(
                $files[ $key ]
            )
        ) {
            $files[ $key ] =
                array(
                    $files[ $key ]
                );
        }
    }


    /*
     * Begränsa hur stort ett enskilt bidrag får bli.
     */
    $max_files =
        10;

    $max_total_size =
        150 * 1024 * 1024;


    $submitted_files =
        0;

    $submitted_total_size =
        0;


    foreach (
        $files['name']
        as $index => $name
    ) {

        if (
            trim(
                (string) $name
            ) === ''
        ) {
            continue;
        }

        $submitted_files++;

        if (
            isset(
                $files['size'][ $index ]
            )
        ) {
            $submitted_total_size +=
                max(
                    0,
                    (int) $files[
                        'size'
                    ][ $index ]
                );
        }
    }


    if (
        $submitted_files
        > $max_files
    ) {
        return new WP_Error(
            'jfa_contribution_too_many_files',
            __(
                'You can submit at most 10 files per contribution.',
                'family-archive'
            )
        );
    }


    if (
        $submitted_total_size
        > $max_total_size
    ) {
        return new WP_Error(
            'jfa_contribution_total_size',
            __(
                'A contribution may be at most 150 MB in total.',
                'family-archive'
            )
        );
    }


    $attachment_ids =
        array();


    foreach (
        $files['name']
        as $index => $name
    ) {

        if (
            trim(
                (string) $name
            ) === ''
        ) {
            continue;
        }


        /*
         * Alla motsvarande fält måste finnas.
         */
        if (
            ! isset(
                $files['tmp_name'][ $index ],
                $files['error'][ $index ],
                $files['size'][ $index ]
            )
        ) {
            return new WP_Error(
                'jfa_contribution_invalid_upload',
                __(
                    'The file information from the browser was incomplete.',
                    'family-archive'
                )
            );
        }


        $single_file = array(
            'name'     => $name,
            'type'     => isset(
                $files['type'][ $index ]
            )
                ? $files['type'][ $index ]
                : '',
            'tmp_name' => $files['tmp_name'][ $index ],
            'error'    => $files['error'][ $index ],
            'size'     => $files['size'][ $index ],
        );


        if (
            (int) $single_file['error']
            !== UPLOAD_ERR_OK
        ) {
            return new WP_Error(
                'jfa_contribution_upload_error',
                __(
                    'One of the files could not be uploaded.',
                    'family-archive'
                )
            );
        }


        /*
         * =====================================================
         * JFA:S EGEN UPPLADDNINGSPOLICY
         * =====================================================
         *
         * Bidragsformuläret ska inte automatiskt acceptera
         * alla filtyper som WordPress tillåter globalt.
         */

        $max_file_size =
            100 * 1024 * 1024;

        if (
            (int) $single_file['size']
            <= 0
            || (int) $single_file['size']
            > $max_file_size
        ) {
            return new WP_Error(
                'jfa_contribution_file_size',
                __(
                    'Each file may be at most 100 MB.',
                    'family-archive'
                )
            );
        }


        $allowed_mimes = array(

            /*
             * Fotografier och skannade bilder.
             */
            'jpg|jpeg|jpe' => 'image/jpeg',
            'png'          => 'image/png',
            'webp'         => 'image/webp',
            'tif|tiff'     => 'image/tiff',
            'avif'         => 'image/avif',
            'heic'         => 'image/heic',
            'heif'         => 'image/heif',

            /*
             * Dokument.
             */
            'pdf'  => 'application/pdf',

            'docx' =>
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',

            'xlsx' =>
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',

            'pptx' =>
                'application/vnd.openxmlformats-officedocument.presentationml.presentation',

            'odt' =>
                'application/vnd.oasis.opendocument.text',

            'ods' =>
                'application/vnd.oasis.opendocument.spreadsheet',

            'odp' =>
                'application/vnd.oasis.opendocument.presentation',

            /*
             * Video.
             */
            'mp4|m4v' => 'video/mp4',
            'mov|qt'  => 'video/quicktime',
        );


        /*
         * Kontrollera både filnamn och den temporära
         * uppladdade filen.
         *
         * Vi litar alltså inte på MIME-värdet som
         * webbläsaren skickade i $_FILES.
         */
        $checked_file =
            wp_check_filetype_and_ext(
                $single_file['tmp_name'],
                $single_file['name'],
                $allowed_mimes
            );


        if (
            empty( $checked_file['ext'] )
            || empty( $checked_file['type'] )
        ) {
            return new WP_Error(
                'jfa_contribution_file_type',
                __(
                    'This file type is not allowed in the family archive.',
                    'family-archive'
                )
            );
        }


        /*
         * media_handle_upload förväntar sig ett
         * vanligt $_FILES-fält.
         */
        $_FILES[
            'jfa_contribution_single_file'
        ] = $single_file;


        /*
         * Vår befintliga upload_dir-filter använder
         * post_id för att välja privat katalog.
         */
        $_REQUEST['post_id'] =
            $contribution_id;


        $attachment_id =
            media_handle_upload(
                'jfa_contribution_single_file',
                $contribution_id
            );


        unset(
            $_FILES[
                'jfa_contribution_single_file'
            ]
        );


        if (
            is_wp_error(
                $attachment_id
            )
        ) {

            /*
             * Om en senare fil misslyckas ska redan
             * uppladdade filer från samma bidrag inte
             * lämnas kvar som orphan attachments.
             */
            foreach (
                $attachment_ids
                as $uploaded_attachment_id
            ) {

                wp_delete_attachment(
                    absint(
                        $uploaded_attachment_id
                    ),
                    true
                );
            }

            return $attachment_id;
        }


        $attachment_ids[] =
            absint(
                $attachment_id
            );
    }


    if ( ! $attachment_ids ) {
        return new WP_Error(
            'jfa_contribution_no_uploaded_files',
            __(
                'No file could be uploaded.',
                'family-archive'
            )
        );
    }


    update_post_meta(
        $contribution_id,
        '_jfa_contribution_files',
        array_values(
            array_unique(
                $attachment_ids
            )
        )
    );


    return $attachment_ids;
}


/**
 * =========================================================
 * HANTERA FORMULÄRET
 * =========================================================
 */

function jfa_handle_contribution_submission() {

    if (
        ! is_user_logged_in()
        || ! jfa_user_can_view_private_archive()
        || ! jfa_current_user_can_contribute()
    ) {
        wp_die(
            __(
                'You must be logged in.',
                'family-archive'
            ),
            __(
                'Not logged in',
                'family-archive'
            ),
            array(
                'response' => 403,
            )
        );
    }


    if (
        ! isset(
            $_POST['jfa_contribution_nonce']
        )
        || ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST[
                        'jfa_contribution_nonce'
                    ]
                )
            ),
            'jfa_submit_contribution'
        )
    ) {
        wp_die(
            __(
                'The contribution could not be verified.',
                'family-archive'
            ),
            __(
                'Invalid request',
                'family-archive'
            ),
            array(
                'response' => 403,
            )
        );
    }


    $title =
        isset(
            $_POST['jfa_contribution_title']
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_POST[
                        'jfa_contribution_title'
                    ]
                )
            )
            : '';


    $type =
        isset(
            $_POST['jfa_contribution_type']
        )
            ? sanitize_key(
                wp_unslash(
                    $_POST[
                        'jfa_contribution_type'
                    ]
                )
            )
            : '';


    $description =
        isset(
            $_POST[
                'jfa_contribution_description'
            ]
        )
            ? sanitize_textarea_field(
                wp_unslash(
                    $_POST[
                        'jfa_contribution_description'
                    ]
                )
            )
            : '';


    $date =
        isset(
            $_POST['jfa_contribution_date']
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_POST[
                        'jfa_contribution_date'
                    ]
                )
            )
            : '';


    $place =
        isset(
            $_POST['jfa_contribution_place']
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_POST[
                        'jfa_contribution_place'
                    ]
                )
            )
            : '';


    $source =
        isset(
            $_POST['jfa_contribution_source']
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_POST[
                        'jfa_contribution_source'
                    ]
                )
            )
            : '';


    $result =
        jfa_create_contribution(
            $title,
            $type,
            $description,
            $date,
            $place,
            $source,
            get_current_user_id()
        );


    if (
        is_wp_error(
            $result
        )
    ) {
        wp_die(
            esc_html(
                $result->get_error_message()
            ),
            __(
                'The contribution could not be saved.',
                'family-archive'
            ),
            array(
                'response' => 400,
            )
        );
    }


    $contribution_id =
        absint(
            $result
        );


    $upload_result =
        jfa_upload_contribution_files(
            $contribution_id
        );


    if (
        is_wp_error(
            $upload_result
        )
    ) {

        /*
         * Behåll inte ett tomt ärende om
         * filuppladdningen misslyckades.
         */
        wp_delete_post(
            $contribution_id,
            true
        );


        wp_die(
            esc_html(
                $upload_result
                    ->get_error_message()
            ),
            __(
                'The file could not be uploaded.',
                'family-archive'
            ),
            array(
                'response' => 400,
            )
        );
    }


    wp_safe_redirect(
        add_query_arg(
            'jfa_contribution_sent',
            '1',
            jfa_get_route_url( 'contribute' )
        )
    );

    exit;
}


add_action(
    'admin_post_jfa_submit_contribution',
    'jfa_handle_contribution_submission'
);
