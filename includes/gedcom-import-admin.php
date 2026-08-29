<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * GEDCOM IMPORT ADMIN
 * =========================================================
 *
 * Första användarflödet för JFA:s native GEDCOM-import:
 *
 * 1. välj GEDCOM-fil
 * 2. välj ny eller befintlig logisk importkälla
 * 3. förhandsgranska utan genealogiska skrivningar
 * 4. bekräfta
 * 5. transaktionell import
 *
 * GEDCOM-filen lagras endast temporärt.
 */


/**
 * Registrera dold specialsida.
 */
function jfa_gedcom_import_admin_menu() {

    add_submenu_page(
        null,
        __(
            'Import GEDCOM',
            'family-archive'
        ),
        __(
            'Import GEDCOM',
            'family-archive'
        ),
        'jfa_manage_people',
        'jfa-gedcom-import',
        'jfa_gedcom_import_admin_page'
    );
}

add_action(
    'admin_menu',
    'jfa_gedcom_import_admin_menu',
    20
);


/**
 * =========================================================
 * TRANSIENTS
 * =========================================================
 */

function jfa_gedcom_admin_preview_key(
    $user_id = 0
) {

    if ( ! $user_id ) {
        $user_id =
            get_current_user_id();
    }

    return 'jfa_gedcom_preview_'
        . get_current_blog_id()
        . '_'
        . absint(
            $user_id
        );
}


function jfa_gedcom_admin_notice_key(
    $user_id = 0
) {

    if ( ! $user_id ) {
        $user_id =
            get_current_user_id();
    }

    return 'jfa_gedcom_notice_'
        . get_current_blog_id()
        . '_'
        . absint(
            $user_id
        );
}


function jfa_gedcom_admin_result_key(
    $user_id = 0
) {

    if ( ! $user_id ) {
        $user_id =
            get_current_user_id();
    }

    return 'jfa_gedcom_result_'
        . get_current_blog_id()
        . '_'
        . absint(
            $user_id
        );
}


/**
 * Tillfälligt adminmeddelande efter redirect.
 */
function jfa_gedcom_admin_set_notice(
    $type,
    $message
) {

    $type =
        sanitize_key(
            (string)
                $type
        );

    if (
        ! in_array(
            $type,
            array(
                'success',
                'error',
                'warning',
                'info',
            ),
            true
        )
    ) {
        $type = 'info';
    }


    set_transient(
        jfa_gedcom_admin_notice_key(),
        array(
            'type' =>
                $type,

            'message' =>
                (string)
                    $message,
        ),
        10 * MINUTE_IN_SECONDS
    );
}


/**
 * Redirect tillbaka till GEDCOM-sidan.
 */
function jfa_gedcom_admin_redirect(
    $result = ''
) {

    $args =
        array(
            'page' =>
                'jfa-gedcom-import',
        );


    if ( $result !== '' ) {

        $args['jfa_result'] =
            sanitize_key(
                (string)
                    $result
            );
    }


    wp_safe_redirect(
        add_query_arg(
            $args,
            admin_url(
                'admin.php'
            )
        )
    );

    exit;
}


/**
 * =========================================================
 * TEMPORÄR FIL
 * =========================================================
 */


/**
 * Är sökvägen en JFA-tempfil som vi själva får radera?
 */
function jfa_gedcom_admin_temp_path_is_safe(
    $path
) {

    $path =
        wp_normalize_path(
            (string)
                $path
        );

    $temp_prefix =
        trailingslashit(
            wp_normalize_path(
                get_temp_dir()
            )
        )
        . 'jfa-gedcom-';


    return (
        $path !== ''
        && str_starts_with(
            $path,
            $temp_prefix
        )
    );
}


/**
 * Flytta HTTP-uploaden till systemets temporära katalog.
 *
 * Filen går INTE via WordPress Media Library eller
 * wp-content/uploads.
 */
function jfa_gedcom_admin_stage_upload(
    $file
) {

    if (
        ! is_array( $file )
        || ! isset(
            $file['error']
        )
        || (int) $file['error']
            !== UPLOAD_ERR_OK
    ) {

        return new WP_Error(
            'jfa_gedcom_upload_failed',
            __(
                'The GEDCOM file could not be uploaded.',
                'family-archive'
            )
        );
    }


    $original_name =
        isset( $file['name'] )
            ? sanitize_file_name(
                wp_unslash(
                    (string)
                        $file['name']
                )
            )
            : '';


    if (
        strtolower(
            pathinfo(
                $original_name,
                PATHINFO_EXTENSION
            )
        ) !== 'ged'
    ) {

        return new WP_Error(
            'jfa_gedcom_invalid_extension',
            __(
                'Please select a file with the .ged extension.',
                'family-archive'
            )
        );
    }


    $tmp_name =
        isset(
            $file['tmp_name']
        )
            ? (string)
                $file['tmp_name']
            : '';


    if (
        $tmp_name === ''
        || ! is_uploaded_file(
            $tmp_name
        )
    ) {

        return new WP_Error(
            'jfa_gedcom_invalid_upload',
            __(
                'The uploaded GEDCOM file could not be verified.',
                'family-archive'
            )
        );
    }


    $size =
        isset(
            $file['size']
        )
            ? absint(
                $file['size']
            )
            : 0;


    if ( $size <= 0 ) {

        return new WP_Error(
            'jfa_gedcom_empty_file',
            __(
                'The GEDCOM file is empty.',
                'family-archive'
            )
        );
    }


    $max_size =
        wp_max_upload_size();


    if (
        $max_size > 0
        && $size > $max_size
    ) {

        return new WP_Error(
            'jfa_gedcom_file_too_large',
            sprintf(
                /* translators: %s: Formatted maximum upload size. */
                __(
                    'The GEDCOM file is larger than the current upload limit of %s.',
                    'family-archive'
                ),
                size_format(
                    $max_size
                )
            )
        );
    }


    $temp_dir =
        trailingslashit(
            get_temp_dir()
        );


    if (
        ! is_dir(
            $temp_dir
        )
        || ! is_writable(
            $temp_dir
        )
    ) {

        return new WP_Error(
            'jfa_gedcom_temp_unavailable',
            __(
                'The temporary directory is not writable.',
                'family-archive'
            )
        );
    }


    $destination =
        $temp_dir
        . 'jfa-gedcom-'
        . wp_generate_uuid4()
        . '.ged';


    if (
        ! move_uploaded_file(
            $tmp_name,
            $destination
        )
    ) {

        return new WP_Error(
            'jfa_gedcom_temp_move_failed',
            __(
                'The GEDCOM file could not be moved to temporary storage.',
                'family-archive'
            )
        );
    }


    @chmod(
        $destination,
        0600
    );


    return array(
        'path' =>
            $destination,

        'original_name' =>
            $original_name,

        'file_size' =>
            $size,

        'sha256' =>
            hash_file(
                'sha256',
                $destination
            ),
    );
}


/**
 * =========================================================
 * IMPORTKÄLLOR
 * =========================================================
 */


/**
 * GEDCOM-källor som kan väljas för återimport.
 */
function jfa_gedcom_admin_get_sources() {

    global $wpdb;


    $table =
        jfa_import_sources_table_name();


    return (array)
        $wpdb->get_results(
            $wpdb->prepare(
                "SELECT *
                 FROM {$table}
                 WHERE source_type = %s
                 ORDER BY
                    updated_at DESC,
                    id DESC",
                'gedcom'
            ),
            ARRAY_A
        );
}


/**
 * Ta bort en källa som skapades endast för en preview
 * men aldrig hann få importerad data.
 */
function jfa_gedcom_admin_delete_provisional_source(
    $source_id
) {

    global $wpdb;


    $source_id =
        absint(
            $source_id
        );


    $source =
        jfa_get_import_source_by_id(
            $source_id
        );


    if ( ! $source ) {
        return true;
    }


    $runs =
        jfa_import_runs_table_name();

    $links =
        jfa_person_source_links_table_name();

    $names =
        jfa_person_names_table_name();

    $families =
        jfa_native_families_table_name();


    $run_count =
        absint(
            $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(*)
                     FROM {$runs}
                     WHERE import_source_id = %d",
                    $source_id
                )
            )
        );


    $link_count =
        absint(
            $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(*)
                     FROM {$links}
                     WHERE import_source_id = %d",
                    $source_id
                )
            )
        );


    $tree_id =
        (string)
            (
                $source[
                    'native_import_source_id'
                ]
                ?? ''
            );


    $name_count =
        $tree_id !== ''
            ? absint(
                $wpdb->get_var(
                    $wpdb->prepare(
                        "SELECT COUNT(*)
                         FROM {$names}
                         WHERE source_provider = %s
                           AND source_tree_id = %s",
                        'gedcom',
                        $tree_id
                    )
                )
            )
            : 0;


    $family_count =
        $tree_id !== ''
            ? absint(
                $wpdb->get_var(
                    $wpdb->prepare(
                        "SELECT COUNT(*)
                         FROM {$families}
                         WHERE source_provider = %s
                           AND source_tree_id = %s",
                        'gedcom',
                        $tree_id
                    )
                )
            )
            : 0;


    if (
        $run_count
        || $link_count
        || $name_count
        || $family_count
    ) {
        return false;
    }


    $table =
        jfa_import_sources_table_name();


    return $wpdb->delete(
        $table,
        array(
            'id' =>
                $source_id,
        ),
        array(
            '%d',
        )
    ) !== false;
}


/**
 * =========================================================
 * PREVIEW
 * =========================================================
 */


/**
 * Kort, säkert preview-underlag.
 *
 * Rå GEDCOM-data och personlistor läggs inte i transienten.
 */
function jfa_gedcom_admin_prepare_preview(
    $file,
    $original_name,
    $existing_source_id = 0
) {

    global $wpdb;


    $document =
        jfa_gedcom_read_file(
            $file
        );


    if (
        is_wp_error(
            $document
        )
    ) {
        return $document;
    }


    $normalized =
        jfa_gedcom_normalize_document(
            $document
        );


    if (
        is_wp_error(
            $normalized
        )
    ) {
        return $normalized;
    }


    if (
        ! empty(
            $normalized[
                'errors'
            ]
        )
    ) {

        return new WP_Error(
            'jfa_gedcom_preview_document_errors',
            sprintf(
                /* translators: %d: Number of GEDCOM parsing or normalization errors. */
                __(
                    'The GEDCOM file contains %d parsing or normalization errors.',
                    'family-archive'
                ),
                count(
                    (array)
                        $normalized[
                            'errors'
                        ]
                )
            )
        );
    }


    $source_created =
        false;


    if ( $existing_source_id ) {

        $source =
            jfa_get_import_source_by_id(
                $existing_source_id
            );


        if (
            ! $source
            || (
                isset(
                    $source[
                        'source_type'
                    ]
                )
                && (string)
                    $source[
                        'source_type'
                    ]
                    !== 'gedcom'
            )
        ) {

            return new WP_Error(
                'jfa_gedcom_preview_invalid_source',
                __(
                    'The selected GEDCOM import source does not exist.',
                    'family-archive'
                )
            );
        }

    } else {

        $source_meta =
            (array)
                (
                    $normalized[
                        'source'
                    ]
                    ?? array()
                );


        $base_label =
            sanitize_text_field(
                pathinfo(
                    (string)
                        $original_name,
                    PATHINFO_FILENAME
                )
            );


        if ( $base_label === '' ) {

            $base_label =
                __(
                    'GEDCOM import',
                    'family-archive'
                );
        }


        $system =
            trim(
                (string)
                    (
                        $source_meta[
                            'source_system'
                        ]
                        ?? ''
                    )
            );


        $label =
            $base_label;


        if ( $system !== '' ) {

            $label .=
                ' – '
                . $system;
        }


        $source =
            jfa_create_import_source(
                array(
                    'label' =>
                        $label,

                    'source_type' =>
                        'gedcom',

                    'source_system' =>
                        $system,

                    'source_system_version' =>
                        (string)
                            (
                                $source_meta[
                                    'source_system_version'
                                ]
                                ?? ''
                            ),

                    'dialect' =>
                        (string)
                            (
                                $source_meta[
                                    'dialect'
                                ]
                                ?? ''
                            ),
                )
            );


        if (
            is_wp_error(
                $source
            )
        ) {
            return $source;
        }


        $source_created =
            true;
    }


    $source_id =
        absint(
            $source[
                'id'
            ]
            ?? 0
        );


    $tree_id =
        (string)
            (
                $source[
                    'native_import_source_id'
                ]
                ?? ''
            );


    if (
        ! $source_id
        || $tree_id === ''
    ) {

        if ( $source_created ) {
            jfa_gedcom_admin_delete_provisional_source(
                $source_id
            );
        }


        return new WP_Error(
            'jfa_gedcom_preview_source_identity_missing',
            __(
                'The import source has no stable identity.',
                'family-archive'
            )
        );
    }


    $plan =
        jfa_gedcom_build_import_plan(
            $normalized,
            $tree_id
        );


    if (
        is_wp_error(
            $plan
        )
    ) {

        if ( $source_created ) {
            jfa_gedcom_admin_delete_provisional_source(
                $source_id
            );
        }

        return $plan;
    }


    /*
     * -----------------------------------------------------
     * VAD FÖRSVINNER VID FULL ÅTERIMPORT?
     * -----------------------------------------------------
     */

    $current_people =
        array();


    foreach (
        (array)
            (
                $normalized[
                    'people'
                ]
                ?? array()
            )
        as $person
    ) {

        $xref =
            trim(
                (string)
                    (
                        $person[
                            'xref'
                        ]
                        ?? ''
                    )
            );


        if ( $xref !== '' ) {
            $current_people[$xref] = true;
        }
    }


    $links =
        jfa_person_source_links_table_name();


    $existing_people =
        array_map(
            'strval',
            (array)
                $wpdb->get_col(
                    $wpdb->prepare(
                        "SELECT source_person_id
                         FROM {$links}
                         WHERE import_source_id = %d
                           AND source_active = 1",
                        $source_id
                    )
                )
        );


    $missing_people =
        0;


    foreach (
        $existing_people
        as $xref
    ) {

        if (
            ! isset(
                $current_people[
                    $xref
                ]
            )
        ) {
            $missing_people++;
        }
    }


    /*
     * Namn.
     */
    $current_names =
        array();


    foreach (
        (array)
            (
                $normalized[
                    'people'
                ]
                ?? array()
            )
        as $person
    ) {

        $person_xref =
            trim(
                (string)
                    (
                        $person[
                            'xref'
                        ]
                        ?? ''
                    )
            );


        if ( $person_xref === '' ) {
            continue;
        }


        foreach (
            (array)
                (
                    $person[
                        'names'
                    ]
                    ?? array()
                )
            as $index => $name
        ) {

            if ( ! is_array( $name ) ) {
                continue;
            }


            $current_names[
                $person_xref
                . '|'
                . jfa_gedcom_name_external_id(
                    $index
                )
            ] = true;
        }
    }


    $names_table =
        jfa_person_names_table_name();


    $existing_names =
        (array)
            $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT
                        source_person_id,
                        source_name_id
                     FROM {$names_table}
                     WHERE source_provider = %s
                       AND source_tree_id = %s
                       AND is_curated = 0
                       AND source_active = 1",
                    'gedcom',
                    $tree_id
                ),
                ARRAY_A
            );


    $missing_names =
        0;


    foreach (
        $existing_names
        as $row
    ) {

        $key =
            (string)
                $row[
                    'source_person_id'
                ]
            . '|'
            . (string)
                $row[
                    'source_name_id'
                ];


        if (
            ! isset(
                $current_names[
                    $key
                ]
            )
        ) {
            $missing_names++;
        }
    }


    /*
     * Familjer.
     */
    $current_families =
        array();


    foreach (
        (array)
            (
                $normalized[
                    'families'
                ]
                ?? array()
            )
        as $family
    ) {

        $xref =
            trim(
                (string)
                    (
                        $family[
                            'xref'
                        ]
                        ?? ''
                    )
            );


        if ( $xref !== '' ) {
            $current_families[$xref] = true;
        }
    }


    $families_table =
        jfa_native_families_table_name();


    $existing_families =
        array_map(
            'strval',
            (array)
                $wpdb->get_col(
                    $wpdb->prepare(
                        "SELECT source_family_id
                         FROM {$families_table}
                         WHERE source_provider = %s
                           AND source_tree_id = %s
                           AND source_active = 1",
                        'gedcom',
                        $tree_id
                    )
                )
        );


    $missing_families =
        0;


    foreach (
        $existing_families
        as $xref
    ) {

        if (
            ! isset(
                $current_families[
                    $xref
                ]
            )
        ) {
            $missing_families++;
        }
    }


    $source_meta =
        (array)
            (
                $normalized[
                    'source'
                ]
                ?? array()
            );


    $plan_report =
        jfa_gedcom_import_plan_report(
            $plan
        );


    $is_reimport =
        (
            count(
                $existing_people
            ) > 0
            || count(
                $existing_names
            ) > 0
            || count(
                $existing_families
            ) > 0
        );


    $can_import =
        empty(
            $plan_report[
                'people'
            ][
                'conflict'
            ]
        )
        && empty(
            $plan_report[
                'error_count'
            ]
        );


    return array(
        'source_id' =>
            $source_id,

        'source_created' =>
            $source_created,

        'source_label' =>
            (string)
                (
                    $source[
                        'label'
                    ]
                    ?? ''
                ),

        'source_uuid' =>
            $tree_id,

        'source_system' =>
            (string)
                (
                    $source_meta[
                        'source_system'
                    ]
                    ?? ''
                ),

        'source_system_version' =>
            (string)
                (
                    $source_meta[
                        'source_system_version'
                    ]
                    ?? ''
                ),

        'gedcom_version' =>
            (string)
                (
                    $source_meta[
                        'gedcom_version'
                    ]
                    ?? ''
                ),

        'dialect' =>
            (string)
                (
                    $source_meta[
                        'dialect'
                    ]
                    ?? ''
                ),

        'plan' =>
            $plan_report,

        'is_reimport' =>
            $is_reimport,

        'existing_active' =>
            array(
                'people' =>
                    count(
                        $existing_people
                    ),

                'names' =>
                    count(
                        $existing_names
                    ),

                'families' =>
                    count(
                        $existing_families
                    ),
            ),

        'missing_from_file' =>
            array(
                'people' =>
                    $missing_people,

                'names' =>
                    $missing_names,

                'families' =>
                    $missing_families,
            ),

        'can_import' =>
            $can_import,
    );
}


/**
 * =========================================================
 * PENDING PREVIEW CLEANUP
 * =========================================================
 */


/**
 * Radera temporär fil och eventuell oanvänd provisional
 * source.
 */
function jfa_gedcom_admin_cleanup_pending(
    $pending,
    $delete_source = true
) {

    if ( ! is_array( $pending ) ) {
        return;
    }


    $path =
        isset(
            $pending[
                'temp_path'
            ]
        )
            ? (string)
                $pending[
                    'temp_path'
                ]
            : '';


    if (
        $path !== ''
        && jfa_gedcom_admin_temp_path_is_safe(
            $path
        )
        && is_file(
            $path
        )
    ) {

        @unlink(
            $path
        );
    }


    if (
        $delete_source
        && ! empty(
            $pending[
                'source_created'
            ]
        )
        && ! empty(
            $pending[
                'source_id'
            ]
        )
    ) {

        jfa_gedcom_admin_delete_provisional_source(
            absint(
                $pending[
                    'source_id'
                ]
            )
        );
    }
}


/**
 * WP-Cron cleanup.
 */
function jfa_gedcom_admin_expire_preview(
    $user_id,
    $token
) {

    $key =
        jfa_gedcom_admin_preview_key(
            $user_id
        );


    $pending =
        get_transient(
            $key
        );


    if (
        ! is_array(
            $pending
        )
        || ! isset(
            $pending[
                'token'
            ]
        )
        || ! hash_equals(
            (string)
                $pending[
                    'token'
                ],
            (string)
                $token
        )
    ) {
        return;
    }


    jfa_gedcom_admin_cleanup_pending(
        $pending,
        true
    );


    delete_transient(
        $key
    );
}

add_action(
    'jfa_gedcom_expire_preview',
    'jfa_gedcom_admin_expire_preview',
    10,
    2
);


/**
 * =========================================================
 * PREVIEW HANDLER
 * =========================================================
 */

function jfa_handle_gedcom_preview() {

    if (
        ! current_user_can(
            'jfa_manage_people'
        )
    ) {

        wp_die(
            esc_html__(
                'You do not have permission to import genealogy data.',
                'family-archive'
            )
        );
    }


    check_admin_referer(
        'jfa_gedcom_preview',
        'jfa_gedcom_nonce'
    );


    $user_id =
        get_current_user_id();

    $preview_key =
        jfa_gedcom_admin_preview_key(
            $user_id
        );


    /*
     * Bara en pending preview per administratör.
     */
    $old_pending =
        get_transient(
            $preview_key
        );


    if (
        is_array(
            $old_pending
        )
    ) {

        jfa_gedcom_admin_cleanup_pending(
            $old_pending,
            true
        );


        delete_transient(
            $preview_key
        );
    }


    $file =
        isset(
            $_FILES[
                'jfa_gedcom_file'
            ]
        )
            ? $_FILES[
                'jfa_gedcom_file'
            ]
            : null;


    $staged =
        jfa_gedcom_admin_stage_upload(
            $file
        );


    if (
        is_wp_error(
            $staged
        )
    ) {

        jfa_gedcom_admin_set_notice(
            'error',
            $staged
                ->get_error_message()
        );


        jfa_gedcom_admin_redirect(
            'error'
        );
    }


    $existing_source_id =
        isset(
            $_POST[
                'jfa_import_source_id'
            ]
        )
            ? absint(
                $_POST[
                    'jfa_import_source_id'
                ]
            )
            : 0;


    $preview =
        jfa_gedcom_admin_prepare_preview(
            $staged[
                'path'
            ],
            $staged[
                'original_name'
            ],
            $existing_source_id
        );


    if (
        is_wp_error(
            $preview
        )
    ) {

        if (
            jfa_gedcom_admin_temp_path_is_safe(
                $staged[
                    'path'
                ]
            )
            && is_file(
                $staged[
                    'path'
                ]
            )
        ) {

            @unlink(
                $staged[
                    'path'
                ]
            );
        }


        jfa_gedcom_admin_set_notice(
            'error',
            $preview
                ->get_error_message()
        );


        jfa_gedcom_admin_redirect(
            'error'
        );
    }


    $token =
        wp_generate_uuid4();


    $pending =
        array_merge(
            $preview,
            array(
                'token' =>
                    $token,

                'temp_path' =>
                    $staged[
                        'path'
                    ],

                'original_name' =>
                    $staged[
                        'original_name'
                    ],

                'file_size' =>
                    absint(
                        $staged[
                            'file_size'
                        ]
                    ),

                'sha256' =>
                    (string)
                        $staged[
                            'sha256'
                        ],

                'created_at' =>
                    time(),
            )
        );


    set_transient(
        $preview_key,
        $pending,
        2 * HOUR_IN_SECONDS
    );


    wp_schedule_single_event(
        time()
        + 2 * HOUR_IN_SECONDS,
        'jfa_gedcom_expire_preview',
        array(
            $user_id,
            $token,
        )
    );


    jfa_gedcom_admin_redirect(
        'preview'
    );
}

add_action(
    'admin_post_jfa_gedcom_preview',
    'jfa_handle_gedcom_preview'
);


/**
 * =========================================================
 * IMPORT HANDLER
 * =========================================================
 */

function jfa_handle_gedcom_import() {

    if (
        ! current_user_can(
            'jfa_manage_people'
        )
    ) {

        wp_die(
            esc_html__(
                'You do not have permission to import genealogy data.',
                'family-archive'
            )
        );
    }


    check_admin_referer(
        'jfa_gedcom_import',
        'jfa_gedcom_import_nonce'
    );


    $preview_key =
        jfa_gedcom_admin_preview_key();


    $pending =
        get_transient(
            $preview_key
        );


    if (
        ! is_array(
            $pending
        )
    ) {

        jfa_gedcom_admin_set_notice(
            'error',
            __(
                'The GEDCOM preview has expired. Please select the file again.',
                'family-archive'
            )
        );


        jfa_gedcom_admin_redirect(
            'expired'
        );
    }


    $file =
        isset(
            $pending[
                'temp_path'
            ]
        )
            ? (string)
                $pending[
                    'temp_path'
                ]
            : '';


    if (
        ! jfa_gedcom_admin_temp_path_is_safe(
            $file
        )
        || ! is_file(
            $file
        )
    ) {

        jfa_gedcom_admin_cleanup_pending(
            $pending,
            true
        );

        delete_transient(
            $preview_key
        );


        jfa_gedcom_admin_set_notice(
            'error',
            __(
                'The temporary GEDCOM file is no longer available. Please select the file again.',
                'family-archive'
            )
        );


        jfa_gedcom_admin_redirect(
            'expired'
        );
    }


    /*
     * Full återimport måste bekräftas särskilt.
     */
    if (
        ! empty(
            $pending[
                'is_reimport'
            ]
        )
        && empty(
            $_POST[
                'jfa_confirm_reimport'
            ]
        )
    ) {

        jfa_gedcom_admin_set_notice(
            'warning',
            __(
                'Please confirm that you want to perform a full reimport of the selected source.',
                'family-archive'
            )
        );


        jfa_gedcom_admin_redirect(
            'preview'
        );
    }


    if (
        empty(
            $pending[
                'can_import'
            ]
        )
    ) {

        jfa_gedcom_admin_set_notice(
            'error',
            __(
                'This preview contains conflicts or errors and cannot be imported.',
                'family-archive'
            )
        );


        jfa_gedcom_admin_redirect(
            'preview'
        );
    }


    $result =
        jfa_gedcom_import_file(
            absint(
                $pending[
                    'source_id'
                ]
            ),
            $file,
            array(
                'dry_run' =>
                    false,
            )
        );


    if (
        is_wp_error(
            $result
        )
    ) {

        jfa_gedcom_admin_set_notice(
            'error',
            sprintf(
                /* translators: %s: GEDCOM import error message. */
                __(
                    'The GEDCOM import failed: %s',
                    'family-archive'
                ),
                $result
                    ->get_error_message()
            )
        );


        /*
         * Preview/tempfil lämnas kvar så att användaren
         * kan granska eller försöka igen.
         */
        jfa_gedcom_admin_redirect(
            'error'
        );
    }


    $source =
        jfa_get_import_source_by_id(
            absint(
                $pending[
                    'source_id'
                ]
            )
        );


    set_transient(
        jfa_gedcom_admin_result_key(),
        array(
            'source_id' =>
                absint(
                    $pending[
                        'source_id'
                    ]
                    ?? 0
                ),

            'source_label' =>
                is_array(
                    $source
                )
                    ? (string)
                        (
                            $source[
                                'label'
                            ]
                            ?? ''
                        )
                    : '',

            'people_created' =>
                absint(
                    $result[
                        'people'
                    ][
                        'created'
                    ]
                    ?? 0
                ),

            'people_updated' =>
                absint(
                    $result[
                        'people'
                    ][
                        'updated'
                    ]
                    ?? 0
                ),

            'names_created' =>
                absint(
                    $result[
                        'names'
                    ][
                        'created'
                    ]
                    ?? 0
                ),

            'names_updated' =>
                absint(
                    $result[
                        'names'
                    ][
                        'updated'
                    ]
                    ?? 0
                ),

            'families' =>
                absint(
                    $result[
                        'relations'
                    ][
                        'families'
                    ]
                    ?? 0
                ),

            'parent_child_relations' =>
                absint(
                    $result[
                        'relations'
                    ][
                        'parent_child_relations'
                    ]
                    ?? 0
                ),
        ),
        10 * MINUTE_IN_SECONDS
    );


    /*
     * Importkällan ska nu bevaras.
     * Endast temporär fil tas bort.
     */
    jfa_gedcom_admin_cleanup_pending(
        $pending,
        false
    );


    delete_transient(
        $preview_key
    );


    jfa_gedcom_admin_redirect(
        'imported'
    );
}

add_action(
    'admin_post_jfa_gedcom_import',
    'jfa_handle_gedcom_import'
);


/**
 * =========================================================
 * DISCARD HANDLER
 * =========================================================
 */

function jfa_handle_gedcom_discard_preview() {

    if (
        ! current_user_can(
            'jfa_manage_people'
        )
    ) {

        wp_die(
            esc_html__(
                'You do not have permission to perform this action.',
                'family-archive'
            )
        );
    }


    check_admin_referer(
        'jfa_gedcom_discard',
        'jfa_gedcom_discard_nonce'
    );


    $key =
        jfa_gedcom_admin_preview_key();


    $pending =
        get_transient(
            $key
        );


    if (
        is_array(
            $pending
        )
    ) {

        jfa_gedcom_admin_cleanup_pending(
            $pending,
            true
        );
    }


    delete_transient(
        $key
    );


    jfa_gedcom_admin_set_notice(
        'success',
        __(
            'The GEDCOM preview was discarded.',
            'family-archive'
        )
    );


    jfa_gedcom_admin_redirect(
        'discarded'
    );
}

add_action(
    'admin_post_jfa_gedcom_discard',
    'jfa_handle_gedcom_discard_preview'
);


/**
 * =========================================================
 * RENDERING
 * =========================================================
 */


/**
 * En enkel value-rad.
 */
function jfa_gedcom_admin_table_row(
    $label,
    $value
) {

    ?>
    <tr>
        <th scope="row">
            <?php echo esc_html( $label ); ?>
        </th>

        <td>
            <?php echo esc_html( $value ); ?>
        </td>
    </tr>
    <?php
}


/**
 * GEDCOM-importsidan.
 */
function jfa_gedcom_import_admin_page() {

    if (
        ! current_user_can(
            'jfa_manage_people'
        )
    ) {
        return;
    }


    $preview_key =
        jfa_gedcom_admin_preview_key();


    $pending =
        get_transient(
            $preview_key
        );


    /*
     * Tempfil kan försvinna vid exempelvis containerrestart.
     */
    if (
        is_array(
            $pending
        )
        && (
            empty(
                $pending[
                    'temp_path'
                ]
            )
            || ! jfa_gedcom_admin_temp_path_is_safe(
                $pending[
                    'temp_path'
                ]
            )
            || ! is_file(
                $pending[
                    'temp_path'
                ]
            )
        )
    ) {

        jfa_gedcom_admin_cleanup_pending(
            $pending,
            true
        );

        delete_transient(
            $preview_key
        );

        $pending = null;
    }


    $notice =
        get_transient(
            jfa_gedcom_admin_notice_key()
        );


    if (
        is_array(
            $notice
        )
    ) {

        delete_transient(
            jfa_gedcom_admin_notice_key()
        );
    }


    $result =
        get_transient(
            jfa_gedcom_admin_result_key()
        );


    if (
        is_array(
            $result
        )
    ) {

        delete_transient(
            jfa_gedcom_admin_result_key()
        );
    }


    $sources =
        jfa_gedcom_admin_get_sources();


    /*
     * Behåll vald importkälla efter preview och efter
     * lyckad import. Det minskar risken att en återimport
     * av misstag skapar en helt ny logisk källa.
     */
    $selected_source_id = 0;


    if (
        is_array(
            $pending
        )
        && ! empty(
            $pending[
                'source_id'
            ]
        )
    ) {

        $selected_source_id =
            absint(
                $pending[
                    'source_id'
                ]
            );

    } elseif (
        is_array(
            $result
        )
        && ! empty(
            $result[
                'source_id'
            ]
        )
    ) {

        $selected_source_id =
            absint(
                $result[
                    'source_id'
                ]
            );
    }


    ?>

    <div class="wrap jfa-gedcom-import">

        <h1>
            <?php
            esc_html_e(
                'Import GEDCOM',
                'family-archive'
            );
            ?>
        </h1>


        <p>
            <?php
            esc_html_e(
                'Import people and basic family relationships from a GEDCOM file into Family Archive.',
                'family-archive'
            );
            ?>
        </p>

        <p>
            <?php
            esc_html_e(
                'Family Archive uses GEDCOM as an import bridge. Continue editing the full family tree in your genealogy program and reimport it here when needed.',
                'family-archive'
            );
            ?>
        </p>


        <?php if (
            is_array(
                $notice
            )
        ) : ?>

            <div
                class="notice notice-<?php
                    echo esc_attr(
                        $notice[
                            'type'
                        ]
                    );
                ?> inline"
            >
                <p>
                    <?php
                    echo esc_html(
                        $notice[
                            'message'
                        ]
                    );
                    ?>
                </p>
            </div>

        <?php endif; ?>


        <?php if (
            is_array(
                $result
            )
        ) : ?>

            <div
                class="notice notice-success inline"
            >
                <p>
                    <strong>
                        <?php
                        esc_html_e(
                            'GEDCOM import completed.',
                            'family-archive'
                        );
                        ?>
                    </strong>
                </p>
            </div>


            <table
                class="widefat striped jfa-gedcom-summary"
            >
                <tbody>

                    <?php
                    jfa_gedcom_admin_table_row(
                        __(
                            'Import source',
                            'family-archive'
                        ),
                        $result[
                            'source_label'
                        ]
                    );

                    jfa_gedcom_admin_table_row(
                        __(
                            'People created',
                            'family-archive'
                        ),
                        $result[
                            'people_created'
                        ]
                    );

                    jfa_gedcom_admin_table_row(
                        __(
                            'People updated',
                            'family-archive'
                        ),
                        $result[
                            'people_updated'
                        ]
                    );

                    jfa_gedcom_admin_table_row(
                        __(
                            'Names created',
                            'family-archive'
                        ),
                        $result[
                            'names_created'
                        ]
                    );

                    jfa_gedcom_admin_table_row(
                        __(
                            'Names updated',
                            'family-archive'
                        ),
                        $result[
                            'names_updated'
                        ]
                    );

                    jfa_gedcom_admin_table_row(
                        __(
                            'Families',
                            'family-archive'
                        ),
                        $result[
                            'families'
                        ]
                    );

                    jfa_gedcom_admin_table_row(
                        __(
                            'Parent-child relationships',
                            'family-archive'
                        ),
                        $result[
                            'parent_child_relations'
                        ]
                    );
                    ?>

                </tbody>
            </table>

        <?php endif; ?>


        <div class="jfa-gedcom-panel">

            <h2>
                <?php
                esc_html_e(
                    '1. Select GEDCOM file',
                    'family-archive'
                );
                ?>
            </h2>


            <form
                method="post"
                action="<?php
                    echo esc_url(
                        admin_url(
                            'admin-post.php'
                        )
                    );
                ?>"
                enctype="multipart/form-data"
            >

                <input
                    type="hidden"
                    name="action"
                    value="jfa_gedcom_preview"
                >

                <?php
                wp_nonce_field(
                    'jfa_gedcom_preview',
                    'jfa_gedcom_nonce'
                );
                ?>


                <table class="form-table">
                    <tbody>

                        <tr>
                            <th scope="row">
                                <label
                                    for="jfa_gedcom_file"
                                >
                                    <?php
                                    esc_html_e(
                                        'GEDCOM file',
                                        'family-archive'
                                    );
                                    ?>
                                </label>
                            </th>

                            <td>
                                <input
                                    type="file"
                                    id="jfa_gedcom_file"
                                    name="jfa_gedcom_file"
                                    accept=".ged"
                                    required
                                >

                                <p class="description">
                                    <?php
                                    printf(
                                        /* translators: %s: Formatted maximum upload size. */
                                        esc_html__(
                                            'The file is kept only temporarily. Current upload limit: %s.',
                                            'family-archive'
                                        ),
                                        esc_html(
                                            size_format(
                                                wp_max_upload_size()
                                            )
                                        )
                                    );
                                    ?>
                                </p>
                            </td>
                        </tr>


                        <tr>
                            <th scope="row">
                                <label
                                    for="jfa_import_source_id"
                                >
                                    <?php
                                    esc_html_e(
                                        'Import source',
                                        'family-archive'
                                    );
                                    ?>
                                </label>
                            </th>

                            <td>
                                <select
                                    id="jfa_import_source_id"
                                    name="jfa_import_source_id"
                                >

                                    <option
                                        value="0"
                                        <?php
                                        selected(
                                            $selected_source_id,
                                            0
                                        );
                                        ?>
                                    >
                                        <?php
                                        esc_html_e(
                                            'New import source',
                                            'family-archive'
                                        );
                                        ?>
                                    </option>


                                    <?php foreach (
                                        $sources
                                        as $source
                                    ) : ?>

                                        <option
                                            value="<?php
                                                echo esc_attr(
                                                    absint(
                                                        $source[
                                                            'id'
                                                        ]
                                                    )
                                                );
                                            ?>"
                                            <?php
                                            selected(
                                                $selected_source_id,
                                                absint(
                                                    $source[
                                                        'id'
                                                    ]
                                                )
                                            );
                                            ?>
                                        >
                                            <?php

                                            $label =
                                                (string)
                                                    (
                                                        $source[
                                                            'label'
                                                        ]
                                                        ?? ''
                                                    );


                                            $system =
                                                (string)
                                                    (
                                                        $source[
                                                            'source_system'
                                                        ]
                                                        ?? ''
                                                    );


                                            if (
                                                $system !== ''
                                                && ! str_contains(
                                                    $label,
                                                    $system
                                                )
                                            ) {

                                                $label .=
                                                    ' — '
                                                    . $system;
                                            }


                                            echo esc_html(
                                                $label
                                            );
                                            ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <p class="description">
                                    <?php
                                    esc_html_e(
                                        'Choose the same source when reimporting an updated export. Choose New import source only for a separate genealogy source.',
                                        'family-archive'
                                    );
                                    ?>
                                </p>
                            </td>
                        </tr>

                    </tbody>
                </table>


                <?php
                submit_button(
                    __(
                        'Preview import',
                        'family-archive'
                    ),
                    'primary',
                    'submit',
                    false
                );
                ?>

            </form>
        </div>


        <?php if (
            is_array(
                $pending
            )
        ) : ?>


            <?php
            $plan =
                (array)
                    (
                        $pending[
                            'plan'
                        ]
                        ?? array()
                    );

            $people =
                (array)
                    (
                        $plan[
                            'people'
                        ]
                        ?? array()
                    );

            $objects =
                (array)
                    (
                        $plan[
                            'native_objects'
                        ]
                        ?? array()
                    );

            $missing =
                (array)
                    (
                        $pending[
                            'missing_from_file'
                        ]
                        ?? array()
                    );
            ?>


            <div class="jfa-gedcom-panel">

                <h2>
                    <?php
                    esc_html_e(
                        '2. Preview',
                        'family-archive'
                    );
                    ?>
                </h2>


                <table
                    class="widefat striped jfa-gedcom-summary"
                >
                    <tbody>

                        <?php
                        jfa_gedcom_admin_table_row(
                            __(
                                'File',
                                'family-archive'
                            ),
                            $pending[
                                'original_name'
                            ]
                        );

                        jfa_gedcom_admin_table_row(
                            __(
                                'File size',
                                'family-archive'
                            ),
                            size_format(
                                absint(
                                    $pending[
                                        'file_size'
                                    ]
                                )
                            )
                        );

                        jfa_gedcom_admin_table_row(
                            __(
                                'Import source',
                                'family-archive'
                            ),
                            $pending[
                                'source_label'
                            ]
                        );

                        jfa_gedcom_admin_table_row(
                            __(
                                'Source program',
                                'family-archive'
                            ),
                            $pending[
                                'source_system'
                            ] !== ''
                                ? $pending[
                                    'source_system'
                                ]
                                : __(
                                    'Unknown',
                                    'family-archive'
                                )
                        );

                        jfa_gedcom_admin_table_row(
                            __(
                                'Source program version',
                                'family-archive'
                            ),
                            $pending[
                                'source_system_version'
                            ] !== ''
                                ? $pending[
                                    'source_system_version'
                                ]
                                : __(
                                    'Unknown',
                                    'family-archive'
                                )
                        );

                        jfa_gedcom_admin_table_row(
                            __(
                                'GEDCOM version',
                                'family-archive'
                            ),
                            $pending[
                                'gedcom_version'
                            ]
                        );

                        jfa_gedcom_admin_table_row(
                            __(
                                'Detected dialect',
                                'family-archive'
                            ),
                            $pending[
                                'dialect'
                            ]
                        );
                        ?>

                    </tbody>
                </table>


                <h3>
                    <?php
                    esc_html_e(
                        'Planned changes',
                        'family-archive'
                    );
                    ?>
                </h3>


                <table
                    class="widefat striped jfa-gedcom-summary"
                >
                    <tbody>

                        <?php
                        jfa_gedcom_admin_table_row(
                            __(
                                'People in file',
                                'family-archive'
                            ),
                            absint(
                                $people[
                                    'total'
                                ]
                                ?? 0
                            )
                        );

                        jfa_gedcom_admin_table_row(
                            __(
                                'People to create',
                                'family-archive'
                            ),
                            absint(
                                $people[
                                    'create'
                                ]
                                ?? 0
                            )
                        );

                        jfa_gedcom_admin_table_row(
                            __(
                                'People to update',
                                'family-archive'
                            ),
                            absint(
                                $people[
                                    'update'
                                ]
                                ?? 0
                            )
                        );

                        jfa_gedcom_admin_table_row(
                            __(
                                'Identity conflicts',
                                'family-archive'
                            ),
                            absint(
                                $people[
                                    'conflict'
                                ]
                                ?? 0
                            )
                        );

                        jfa_gedcom_admin_table_row(
                            __(
                                'Names',
                                'family-archive'
                            ),
                            absint(
                                $objects[
                                    'names'
                                ]
                                ?? 0
                            )
                        );

                        jfa_gedcom_admin_table_row(
                            __(
                                'Families',
                                'family-archive'
                            ),
                            absint(
                                $objects[
                                    'families'
                                ]
                                ?? 0
                            )
                        );

                        jfa_gedcom_admin_table_row(
                            __(
                                'Family memberships',
                                'family-archive'
                            ),
                            absint(
                                $objects[
                                    'family_members'
                                ]
                                ?? 0
                            )
                        );

                        jfa_gedcom_admin_table_row(
                            __(
                                'Parent-child relationships',
                                'family-archive'
                            ),
                            absint(
                                $objects[
                                    'parent_child_relations'
                                ]
                                ?? 0
                            )
                        );

                        jfa_gedcom_admin_table_row(
                            __(
                                'Warnings',
                                'family-archive'
                            ),
                            absint(
                                $plan[
                                    'warning_count'
                                ]
                                ?? 0
                            )
                        );

                        jfa_gedcom_admin_table_row(
                            __(
                                'Errors',
                                'family-archive'
                            ),
                            absint(
                                $plan[
                                    'error_count'
                                ]
                                ?? 0
                            )
                        );
                        ?>

                    </tbody>
                </table>


                <?php if (
                    ! empty(
                        $pending[
                            'is_reimport'
                        ]
                    )
                ) : ?>

                    <div
                        class="notice notice-warning inline jfa-gedcom-reimport-warning"
                    >
                        <p>
                            <strong>
                                <?php
                                esc_html_e(
                                    'This is a full reimport of an existing source.',
                                    'family-archive'
                                );
                                ?>
                            </strong>
                        </p>

                        <p>
                            <?php
                            esc_html_e(
                                'Imported records that no longer exist in the selected GEDCOM file are preserved in Family Archive but marked inactive for this source.',
                                'family-archive'
                            );
                            ?>
                        </p>

                        <p>
                            <?php
                            printf(
                                /* translators: %1$d: Number of missing people; %2$d: number of missing names; %3$d: number of missing families. */
                                esc_html__(
                                    'Missing from the new file: %1$d people, %2$d names, %3$d families.',
                                    'family-archive'
                                ),
                                absint(
                                    $missing[
                                        'people'
                                    ]
                                    ?? 0
                                ),
                                absint(
                                    $missing[
                                        'names'
                                    ]
                                    ?? 0
                                ),
                                absint(
                                    $missing[
                                        'families'
                                    ]
                                    ?? 0
                                )
                            );
                            ?>
                        </p>
                    </div>

                <?php endif; ?>


                <?php if (
                    empty(
                        $pending[
                            'can_import'
                        ]
                    )
                ) : ?>

                    <div
                        class="notice notice-error inline"
                    >
                        <p>
                            <?php
                            esc_html_e(
                                'This file cannot be imported until the reported conflicts or errors have been resolved.',
                                'family-archive'
                            );
                            ?>
                        </p>
                    </div>

                <?php endif; ?>


                <h2>
                    <?php
                    esc_html_e(
                        '3. Import',
                        'family-archive'
                    );
                    ?>
                </h2>


                <div class="jfa-gedcom-actions">

                    <form
                        method="post"
                        action="<?php
                            echo esc_url(
                                admin_url(
                                    'admin-post.php'
                                )
                            );
                        ?>"
                    >

                        <input
                            type="hidden"
                            name="action"
                            value="jfa_gedcom_import"
                        >

                        <?php
                        wp_nonce_field(
                            'jfa_gedcom_import',
                            'jfa_gedcom_import_nonce'
                        );
                        ?>


                        <?php if (
                            ! empty(
                                $pending[
                                    'is_reimport'
                                ]
                            )
                        ) : ?>

                            <p>
                                <label>
                                    <input
                                        type="checkbox"
                                        name="jfa_confirm_reimport"
                                        value="1"
                                        required
                                    >

                                    <?php
                                    esc_html_e(
                                        'I understand that this is a full reimport of the selected source.',
                                        'family-archive'
                                    );
                                    ?>
                                </label>
                            </p>

                        <?php endif; ?>


                        <?php
                        submit_button(
                            __(
                                'Import GEDCOM',
                                'family-archive'
                            ),
                            'primary',
                            'submit',
                            false,
                            empty(
                                $pending[
                                    'can_import'
                                ]
                            )
                                ? array(
                                    'disabled' =>
                                        'disabled',
                                )
                                : array()
                        );
                        ?>

                    </form>


                    <form
                        method="post"
                        action="<?php
                            echo esc_url(
                                admin_url(
                                    'admin-post.php'
                                )
                            );
                        ?>"
                    >

                        <input
                            type="hidden"
                            name="action"
                            value="jfa_gedcom_discard"
                        >

                        <?php
                        wp_nonce_field(
                            'jfa_gedcom_discard',
                            'jfa_gedcom_discard_nonce'
                        );
                        ?>


                        <?php
                        submit_button(
                            __(
                                'Discard preview',
                                'family-archive'
                            ),
                            'secondary',
                            'submit',
                            false
                        );
                        ?>

                    </form>

                </div>


                <p class="description">
                    <?php
                    esc_html_e(
                        'The temporary GEDCOM file is automatically removed after two hours if you do not continue.',
                        'family-archive'
                    );
                    ?>
                </p>

            </div>

        <?php endif; ?>

    </div>


    <style>
        .jfa-gedcom-import {
            max-width: 1050px;
        }

        .jfa-gedcom-panel {
            box-sizing: border-box;
            margin-top: 24px;
            padding: 20px 24px;
            background: #fff;
            border: 1px solid #dcdcde;
            border-radius: 4px;
        }

        .jfa-gedcom-panel h2:first-child {
            margin-top: 0;
        }

        .jfa-gedcom-summary {
            max-width: 760px;
            margin: 12px 0 24px;
        }

        .jfa-gedcom-summary th {
            width: 320px;
        }

        .jfa-gedcom-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 12px;
        }

        .jfa-gedcom-actions form {
            margin: 0;
        }

        .jfa-gedcom-reimport-warning {
            margin: 18px 0;
        }
    </style>

    <?php
}
