<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * PHOTO MANAGER
 * =========================================================
 *
 * JFA:s administrativa arbetsyta för fotografier.
 *
 * Attachment = fil.
 * jfa_photo = arkivobjekt.
 * jfa_photo_folder = administrativ mapp.
 */


/**
 * Dold adminsida som nås via Family Archive > Material.
 */
function jfa_photo_manager_admin_menu() {

    add_submenu_page(
        null,
        __(
            'Photos',
            'family-archive'
        ),
        __(
            'Photos',
            'family-archive'
        ),
        'jfa_access_admin',
        'jfa-photo-manager',
        'jfa_photo_manager_admin_page'
    );
}

add_action(
    'admin_menu',
    'jfa_photo_manager_admin_menu',
    20
);


/**
 * Photo Manager CSS.
 */
function jfa_photo_manager_admin_assets(
    $hook_suffix
) {

    if (
        $hook_suffix
        !== 'admin_page_jfa-photo-manager'
    ) {
        return;
    }


    $css_path =
        dirname( __DIR__ )
        . '/assets/css/photo-manager-admin.css';


    wp_enqueue_style(
        'jfa-photo-manager-admin',
        plugins_url(
            '../assets/css/photo-manager-admin.css',
            __FILE__
        ),
        array(),
        file_exists( $css_path )
            ? (string) filemtime(
                $css_path
            )
            : JFA_VERSION
    );


    $js_path =
        dirname( __DIR__ )
        . '/assets/js/photo-manager-admin.js';


    wp_enqueue_script(
        'jfa-photo-manager-admin',
        plugins_url(
            '../assets/js/photo-manager-admin.js',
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
        'jfa-photo-manager-admin',
        'jfaPhotoManager',
        array(
            'selectPage' =>
                __(
                    'Select page',
                    'family-archive'
                ),

            'clearSelection' =>
                __(
                    'Clear selection',
                    'family-archive'
                ),

            'selectedSingular' =>
                /* translators: %s: number of selected photographs. */
                __(
                    '%s selected',
                    'family-archive'
                ),

            'selectedPlural' =>
                /* translators: %s: number of selected photographs. */
                __(
                    '%s selected',
                    'family-archive'
                ),
        )
    );
}

add_action(
    'admin_enqueue_scripts',
    'jfa_photo_manager_admin_assets'
);


/**
 * Skapa administrativ fotomapp från Photo Manager.
 */
function jfa_photo_manager_create_folder() {

    if (
        ! current_user_can(
            'jfa_access_admin'
        )
    ) {
        wp_die(
            esc_html__(
                'You do not have permission to create photo folders.',
                'family-archive'
            )
        );
    }


    check_admin_referer(
        'jfa_create_photo_folder'
    );


    $name =
        isset(
            $_POST[
                'jfa_folder_name'
            ]
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_POST[
                        'jfa_folder_name'
                    ]
                )
            )
            : '';


    $parent =
        isset(
            $_POST[
                'jfa_folder_parent'
            ]
        )
            ? absint(
                $_POST[
                    'jfa_folder_parent'
                ]
            )
            : 0;


    $redirect =
        admin_url(
            'admin.php?page=jfa-photo-manager'
        );


    if ( $name === '' ) {

        wp_safe_redirect(
            add_query_arg(
                'jfa_folder_notice',
                'missing-name',
                $redirect
            )
        );

        exit;
    }


    if ( $parent ) {

        $parent_term =
            get_term(
                $parent,
                'jfa_photo_folder'
            );


        if (
            ! $parent_term
            || is_wp_error(
                $parent_term
            )
        ) {
            $parent = 0;
        }
    }


    $result =
        wp_insert_term(
            $name,
            'jfa_photo_folder',
            array(
                'parent' =>
                    $parent,
            )
        );


    if (
        is_wp_error(
            $result
        )
    ) {

        wp_safe_redirect(
            add_query_arg(
                'jfa_folder_notice',
                'error',
                $redirect
            )
        );

        exit;
    }


    wp_safe_redirect(
        add_query_arg(
            array(
                'jfa_folder' =>
                    absint(
                        $result[
                            'term_id'
                        ]
                    ),

                'jfa_folder_notice' =>
                    'created',
            ),
            $redirect
        )
    );

    exit;
}

add_action(
    'admin_post_jfa_photo_manager_create_folder',
    'jfa_photo_manager_create_folder'
);


/**
 * Normalisera markerade foto-ID:n till redigerbara fotografier.
 */
function jfa_photo_manager_editable_photo_ids(
    $photo_ids
) {

    $result =
        array();


    foreach (
        array_values(
            array_unique(
                array_filter(
                    array_map(
                        'absint',
                        (array) $photo_ids
                    )
                )
            )
        )
        as $photo_id
    ) {

        if (
            get_post_type(
                $photo_id
            ) !== 'jfa_photo'
            || ! current_user_can(
                'edit_post',
                $photo_id
            )
        ) {
            continue;
        }


        $result[] =
            $photo_id;
    }


    return $result;
}


/**
 * Flytta markerade fotografier till en administrativ mapp.
 *
 * @return int|WP_Error
 */
function jfa_photo_manager_bulk_move_photos_to_folder(
    $photo_ids,
    $folder_id
) {

    $folder_id =
        absint(
            $folder_id
        );


    if ( $folder_id ) {

        $term =
            get_term(
                $folder_id,
                'jfa_photo_folder'
            );


        if (
            ! $term
            || is_wp_error(
                $term
            )
        ) {
            return new WP_Error(
                'jfa_invalid_bulk_folder',
                __(
                    'The destination folder could not be found.',
                    'family-archive'
                )
            );
        }
    }


    $moved =
        0;


    foreach (
        jfa_photo_manager_editable_photo_ids(
            $photo_ids
        )
        as $photo_id
    ) {

        $result =
            jfa_set_photo_folder(
                $photo_id,
                $folder_id
            );


        if (
            is_wp_error(
                $result
            )
        ) {
            return $result;
        }


        $moved++;
    }


    return $moved;
}


/**
 * Lägg till en person på markerade fotografier.
 *
 * Befintliga personkopplingar bevaras.
 *
 * @return int|WP_Error Antal fotografier som faktiskt ändrades.
 */
function jfa_photo_manager_bulk_add_person_to_photos(
    $photo_ids,
    $person_id
) {

    $person_id =
        absint(
            $person_id
        );


    if (
        ! $person_id
        || get_post_type(
            $person_id
        ) !== 'jfa_person'
    ) {
        return new WP_Error(
            'jfa_invalid_bulk_person',
            __(
                'The person could not be found.',
                'family-archive'
            )
        );
    }


    if (
        function_exists(
            'jfa_is_person_profile_published'
        )
        && ! jfa_is_person_profile_published(
            $person_id
        )
    ) {
        return new WP_Error(
            'jfa_invalid_bulk_person',
            __(
                'The person could not be found.',
                'family-archive'
            )
        );
    }


    $changed =
        0;


    foreach (
        jfa_photo_manager_editable_photo_ids(
            $photo_ids
        )
        as $photo_id
    ) {

        $relations =
            jfa_get_photo_person_relations(
                $photo_id
            );

        $existing =
            $relations[
                'pictured'
            ];


        /*
         * Läs även den råa related-metan här.
         *
         * Den kanoniska läsaren döljer medvetet äldre
         * dubbelrelationer, men bulkåtgärden ska kunna
         * upptäcka och städa dem när fotografiet ändå ändras.
         */
        $raw_related =
            get_post_meta(
                $photo_id,
                '_jfa_photo_related_people',
                true
            );

        $raw_related =
            jfa_normalize_photo_people(
                is_array(
                    $raw_related
                )
                    ? $raw_related
                    : array()
            );


        $was_pictured =
            in_array(
                $person_id,
                $existing,
                true
            );

        $was_related =
            in_array(
                $person_id,
                $raw_related,
                true
            );


        if (
            $was_pictured
            && ! $was_related
        ) {
            continue;
        }


        if ( ! $was_pictured ) {
            $existing[] =
                $person_id;
        }


        $result =
            jfa_update_photo_person_relations(
                $photo_id,
                array(
                    'pictured' =>
                        $existing,
                )
            );


        if (
            is_wp_error(
                $result
            )
        ) {
            return $result;
        }


        $changed++;
    }


    return $changed;
}


/**
 * Lägg markerade fotografier sist i ett befintligt album.
 *
 * Befintlig albumordning bevaras och redan förekommande bilder
 * dupliceras inte.
 *
 * @return int|WP_Error Antal fotografier som faktiskt lades till.
 */
function jfa_photo_manager_bulk_add_photos_to_album(
    $photo_ids,
    $album_id
) {

    $album_id =
        absint(
            $album_id
        );


    if (
        ! $album_id
        || get_post_type(
            $album_id
        ) !== 'jfa_album'
        || ! current_user_can(
            'edit_post',
            $album_id
        )
    ) {
        return new WP_Error(
            'jfa_invalid_bulk_album',
            __(
                'The album could not be found.',
                'family-archive'
            )
        );
    }


    $existing =
        get_post_meta(
            $album_id,
            '_jfa_album_images',
            true
        );


    if (
        ! is_array(
            $existing
        )
    ) {
        $existing =
            array();
    }


    $existing =
        array_values(
            array_unique(
                array_filter(
                    array_map(
                        'absint',
                        $existing
                    )
                )
            )
        );


    $selected_attachments =
        array();


    foreach (
        jfa_photo_manager_editable_photo_ids(
            $photo_ids
        )
        as $photo_id
    ) {

        $attachment_id =
            absint(
                get_post_thumbnail_id(
                    $photo_id
                )
            );


        if (
            ! $attachment_id
        ) {
            continue;
        }


        $selected_attachments[] =
            $attachment_id;
    }


    $selected_attachments =
        array_values(
            array_unique(
                $selected_attachments
            )
        );


    $merged =
        array_values(
            array_unique(
                array_merge(
                    $existing,
                    $selected_attachments
                )
            )
        );


    $saved =
        jfa_update_album_images(
            $album_id,
            $merged
        );


    if (
        is_wp_error(
            $saved
        )
    ) {
        return $saved;
    }


    $added =
        0;


    foreach (
        $selected_attachments
        as $attachment_id
    ) {

        if (
            ! in_array(
                $attachment_id,
                $existing,
                true
            )
            && in_array(
                $attachment_id,
                $saved,
                true
            )
        ) {
            $added++;
        }
    }


    return $added;
}


/**
 * Gemensam bulk-endpoint för Photo Manager.
 */
function jfa_photo_manager_bulk_action() {

    if (
        ! current_user_can(
            'jfa_access_admin'
        )
    ) {
        wp_die(
            esc_html__(
                'You do not have permission to organize photographs.',
                'family-archive'
            )
        );
    }


    check_admin_referer(
        'jfa_photo_manager_bulk_action'
    );


    $default_redirect =
        admin_url(
            'admin.php?page=jfa-photo-manager'
        );


    $redirect =
        isset(
            $_POST[
                'jfa_return_url'
            ]
        )
            ? wp_validate_redirect(
                esc_url_raw(
                    wp_unslash(
                        $_POST[
                            'jfa_return_url'
                        ]
                    )
                ),
                $default_redirect
            )
            : $default_redirect;


    $photo_ids =
        isset(
            $_POST[
                'jfa_photo_ids'
            ]
        )
            ? array_values(
                array_unique(
                    array_filter(
                        array_map(
                            'absint',
                            (array) $_POST[
                                'jfa_photo_ids'
                            ]
                        )
                    )
                )
            )
            : array();


    if (
        ! $photo_ids
    ) {
        wp_safe_redirect(
            add_query_arg(
                'jfa_folder_notice',
                'bulk-none-selected',
                $redirect
            )
        );

        exit;
    }


    $bulk_action =
        isset(
            $_POST[
                'jfa_bulk_action'
            ]
        )
            ? sanitize_key(
                wp_unslash(
                    $_POST[
                        'jfa_bulk_action'
                    ]
                )
            )
            : '';


    $notice =
        'bulk-error';

    $count =
        0;

    $result =
        null;


    if (
        $bulk_action === 'move-folder'
    ) {

        $raw_folder =
            isset(
                $_POST[
                    'jfa_target_folder'
                ]
            )
                ? sanitize_text_field(
                    wp_unslash(
                        $_POST[
                            'jfa_target_folder'
                        ]
                    )
                )
                : '';


        if (
            $raw_folder === ''
        ) {
            $notice =
                'bulk-no-target';

        } else {

            $folder_id =
                $raw_folder === 'unsorted'
                    ? 0
                    : absint(
                        $raw_folder
                    );


            $result =
                jfa_photo_manager_bulk_move_photos_to_folder(
                    $photo_ids,
                    $folder_id
                );


            $notice =
                'bulk-moved';
        }

    } elseif (
        $bulk_action === 'add-person'
    ) {

        $person_id =
            isset(
                $_POST[
                    'jfa_target_person'
                ]
            )
                ? absint(
                    $_POST[
                        'jfa_target_person'
                    ]
                )
                : 0;


        if (
            ! $person_id
        ) {
            $notice =
                'bulk-no-target';

        } else {

            $result =
                jfa_photo_manager_bulk_add_person_to_photos(
                    $photo_ids,
                    $person_id
                );


            $notice =
                'bulk-person-added';
        }

    } elseif (
        $bulk_action === 'add-album'
    ) {

        $album_id =
            isset(
                $_POST[
                    'jfa_target_album'
                ]
            )
                ? absint(
                    $_POST[
                        'jfa_target_album'
                    ]
                )
                : 0;


        if (
            ! $album_id
        ) {
            $notice =
                'bulk-no-target';

        } else {

            $result =
                jfa_photo_manager_bulk_add_photos_to_album(
                    $photo_ids,
                    $album_id
                );


            $notice =
                'bulk-album-added';
        }

    } else {

        $notice =
            'bulk-no-action';
    }


    if (
        is_wp_error(
            $result
        )
    ) {
        wp_safe_redirect(
            add_query_arg(
                'jfa_folder_notice',
                'bulk-error',
                $redirect
            )
        );

        exit;
    }


    if (
        is_int(
            $result
        )
    ) {
        $count =
            $result;
    }


    wp_safe_redirect(
        add_query_arg(
            array(
                'jfa_folder_notice' =>
                    $notice,

                'jfa_folder_count' =>
                    $count,
            ),
            $redirect
        )
    );

    exit;
}

add_action(
    'admin_post_jfa_photo_manager_bulk_action',
    'jfa_photo_manager_bulk_action'
);


/**
 * Spara snabbredigering från Photo Manager.
 */
function jfa_photo_manager_save_quick_edit() {

    if (
        ! current_user_can(
            'jfa_access_admin'
        )
    ) {
        wp_die(
            esc_html__(
                'You do not have permission to edit photographs.',
                'family-archive'
            )
        );
    }


    $photo_id =
        isset(
            $_POST[
                'jfa_quick_photo_id'
            ]
        )
            ? absint(
                $_POST[
                    'jfa_quick_photo_id'
                ]
            )
            : 0;


    if (
        ! $photo_id
        || get_post_type(
            $photo_id
        ) !== 'jfa_photo'
        || ! current_user_can(
            'edit_post',
            $photo_id
        )
    ) {
        wp_die(
            esc_html__(
                'The photograph could not be found.',
                'family-archive'
            )
        );
    }


    check_admin_referer(
        'jfa_photo_manager_quick_edit_'
        . $photo_id,
        'jfa_quick_edit_nonce'
    );


    $default_redirect =
        admin_url(
            'admin.php?page=jfa-photo-manager'
        );


    $redirect =
        isset(
            $_POST[
                'jfa_return_url'
            ]
        )
            ? wp_validate_redirect(
                esc_url_raw(
                    wp_unslash(
                        $_POST[
                            'jfa_return_url'
                        ]
                    )
                ),
                $default_redirect
            )
            : $default_redirect;


    $title =
        isset(
            $_POST[
                'jfa_quick_title'
            ]
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_POST[
                        'jfa_quick_title'
                    ]
                )
            )
            : '';


    if (
        $title === ''
    ) {
        wp_safe_redirect(
            add_query_arg(
                'jfa_quick_notice',
                'missing-title',
                $redirect
            )
        );

        exit;
    }


    $update_result =
        wp_update_post(
            array(
                'ID' =>
                    $photo_id,

                'post_title' =>
                    $title,
            ),
            true
        );


    if (
        is_wp_error(
            $update_result
        )
    ) {
        wp_safe_redirect(
            add_query_arg(
                'jfa_quick_notice',
                'error',
                $redirect
            )
        );

        exit;
    }


    $meta_result =
        jfa_update_photo_archive_meta(
            $photo_id,
            array(
                'date' =>
                    isset(
                        $_POST[
                            'jfa_quick_date'
                        ]
                    )
                        ? wp_unslash(
                            $_POST[
                                'jfa_quick_date'
                            ]
                        )
                        : '',

                'place' =>
                    isset(
                        $_POST[
                            'jfa_quick_place'
                        ]
                    )
                        ? wp_unslash(
                            $_POST[
                                'jfa_quick_place'
                            ]
                        )
                        : '',

                'people' =>
                    isset(
                        $_POST[
                            'jfa_quick_people'
                        ]
                    )
                        ? (array) $_POST[
                            'jfa_quick_people'
                        ]
                        : array(),

                'related_people' =>
                    isset(
                        $_POST[
                            'jfa_quick_related_people'
                        ]
                    )
                        ? (array) $_POST[
                            'jfa_quick_related_people'
                        ]
                        : array(),
            )
        );


    if (
        is_wp_error(
            $meta_result
        )
    ) {
        wp_safe_redirect(
            add_query_arg(
                'jfa_quick_notice',
                'error',
                $redirect
            )
        );

        exit;
    }


    $folder_id =
        isset(
            $_POST[
                'jfa_quick_folder'
            ]
        )
            ? absint(
                $_POST[
                    'jfa_quick_folder'
                ]
            )
            : 0;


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
        wp_safe_redirect(
            add_query_arg(
                'jfa_quick_notice',
                'error',
                $redirect
            )
        );

        exit;
    }


    wp_safe_redirect(
        add_query_arg(
            'jfa_quick_notice',
            'updated',
            $redirect
        )
    );

    exit;
}

add_action(
    'admin_post_jfa_photo_manager_save_quick_edit',
    'jfa_photo_manager_save_quick_edit'
);


/**
 * Tillåtna poststatusar i Photo Manager.
 */
function jfa_photo_manager_allowed_post_statuses() {

    return array(
        'publish',
        'draft',
        'pending',
        'private',
        'trash',
    );
}


/**
 * Filter från URL.
 */
function jfa_photo_manager_filters() {

    $status =
        isset(
            $_GET[
                'jfa_status'
            ]
        )
            ? sanitize_key(
                wp_unslash(
                    $_GET[
                        'jfa_status'
                    ]
                )
            )
            : 'publish';


    if (
        ! in_array(
            $status,
            jfa_photo_manager_allowed_post_statuses(),
            true
        )
    ) {
        $status = 'publish';
    }


    $album =
        isset(
            $_GET[
                'jfa_album'
            ]
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_GET[
                        'jfa_album'
                    ]
                )
            )
            : 'all';


    if (
        ! in_array(
            $album,
            array(
                'all',
                'any',
                'none',
            ),
            true
        )
        && ! absint(
            $album
        )
    ) {
        $album = 'all';
    }


    $folder =
        isset(
            $_GET[
                'jfa_folder'
            ]
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_GET[
                        'jfa_folder'
                    ]
                )
            )
            : 'all';


    if (
        ! in_array(
            $folder,
            array(
                'all',
                'unsorted',
            ),
            true
        )
        && ! absint(
            $folder
        )
    ) {
        $folder = 'all';
    }


    $view =
        isset(
            $_GET[
                'jfa_view'
            ]
        )
            ? sanitize_key(
                wp_unslash(
                    $_GET[
                        'jfa_view'
                    ]
                )
            )
            : 'grid';


    if (
        ! in_array(
            $view,
            array(
                'grid',
                'list',
            ),
            true
        )
    ) {
        $view = 'grid';
    }


    return array(
        'search' =>
            isset(
                $_GET[
                    'jfa_q'
                ]
            )
                ? sanitize_text_field(
                    wp_unslash(
                        $_GET[
                            'jfa_q'
                        ]
                    )
                )
                : '',

        'person' =>
            isset(
                $_GET[
                    'jfa_person'
                ]
            )
                ? absint(
                    $_GET[
                        'jfa_person'
                    ]
                )
                : 0,

        'place' =>
            isset(
                $_GET[
                    'jfa_place'
                ]
            )
                ? sanitize_text_field(
                    wp_unslash(
                        $_GET[
                            'jfa_place'
                        ]
                    )
                )
                : '',

        'date' =>
            isset(
                $_GET[
                    'jfa_date'
                ]
            )
                ? sanitize_text_field(
                    wp_unslash(
                        $_GET[
                            'jfa_date'
                        ]
                    )
                )
                : '',

        'album' =>
            $album,

        'folder' =>
            $folder,

        'status' =>
            $status,

        'view' =>
            $view,

        'paged' =>
            isset(
                $_GET[
                    'paged'
                ]
            )
                ? max(
                    1,
                    absint(
                        $_GET[
                            'paged'
                        ]
                    )
                )
                : 1,
    );
}


/**
 * Albumkontext för filter och visning.
 */
function jfa_photo_manager_album_context() {

    $albums =
        get_posts(
            array(
                'post_type'      =>
                    'jfa_album',

                'post_status'    =>
                    array(
                        'publish',
                        'draft',
                        'pending',
                        'private',
                        'future',
                    ),

                'posts_per_page' =>
                    -1,

                'orderby'        =>
                    'title',

                'order'          =>
                    'ASC',
            )
        );


    $attachment_albums =
        array();

    $album_attachments =
        array();

    $all_album_attachments =
        array();


    foreach ( $albums as $album ) {

        $images =
            get_post_meta(
                $album->ID,
                '_jfa_album_images',
                true
            );


        if (
            ! is_array(
                $images
            )
        ) {
            $images = array();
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


        $album_attachments[
            $album->ID
        ] = $images;


        foreach (
            $images
            as $attachment_id
        ) {

            if (
                ! isset(
                    $attachment_albums[
                        $attachment_id
                    ]
                )
            ) {
                $attachment_albums[
                    $attachment_id
                ] = array();
            }


            $attachment_albums[
                $attachment_id
            ][] =
                array(
                    'id' =>
                        (int) $album->ID,

                    'title' =>
                        $album->post_title,

                    'url' =>
                        get_edit_post_link(
                            $album->ID,
                            'raw'
                        ),
                );


            $all_album_attachments[
                $attachment_id
            ] = true;
        }
    }


    return array(
        'albums' =>
            $albums,

        'attachment_albums' =>
            $attachment_albums,

        'album_attachments' =>
            $album_attachments,

        'all_album_attachments' =>
            array_map(
                'absint',
                array_keys(
                    $all_album_attachments
                )
            ),
    );
}


/**
 * Query för Photo Manager.
 */
function jfa_photo_manager_query(
    $filters,
    $album_context
) {

    $args =
        array(
            'post_type'      =>
                'jfa_photo',

            'post_status'    =>
                $filters[
                    'status'
                ],

            'posts_per_page' =>
                40,

            'paged'          =>
                $filters[
                    'paged'
                ],

            'orderby'        =>
                'date',

            'order'          =>
                'DESC',
        );


    if (
        $filters[
            'search'
        ] !== ''
    ) {
        $args['s'] =
            $filters[
                'search'
            ];
    }


    $meta_query =
        array();


    if (
        $filters[
            'person'
        ]
    ) {
        $meta_query[] =
            array(
                'key' =>
                    '_jfa_photo_people',

                'value' =>
                    'i:'
                    . $filters[
                        'person'
                    ]
                    . ';',

                'compare' =>
                    'LIKE',
            );
    }


    if (
        $filters[
            'place'
        ] !== ''
    ) {
        $meta_query[] =
            array(
                'key' =>
                    '_jfa_photo_place',

                'value' =>
                    $filters[
                        'place'
                    ],

                'compare' =>
                    'LIKE',
            );
    }


    if (
        $filters[
            'date'
        ] !== ''
    ) {
        $meta_query[] =
            array(
                'key' =>
                    '_jfa_photo_date',

                'value' =>
                    $filters[
                        'date'
                    ],

                'compare' =>
                    'LIKE',
            );
    }


    $album_attachment_ids =
        array();


    if (
        $filters[
            'album'
        ] === 'any'
    ) {

        $album_attachment_ids =
            $album_context[
                'all_album_attachments'
            ];

    } elseif (
        $filters[
            'album'
        ] === 'none'
    ) {

        $all_album_attachments =
            $album_context[
                'all_album_attachments'
            ];


        if (
            $all_album_attachments
        ) {
            $meta_query[] =
                array(
                    'key' =>
                        '_thumbnail_id',

                    'value' =>
                        $all_album_attachments,

                    'compare' =>
                        'NOT IN',

                    'type' =>
                        'NUMERIC',
                );
        }

    } elseif (
        absint(
            $filters[
                'album'
            ]
        )
    ) {

        $album_id =
            absint(
                $filters[
                    'album'
                ]
            );


        $album_attachment_ids =
            isset(
                $album_context[
                    'album_attachments'
                ][
                    $album_id
                ]
            )
                ? $album_context[
                    'album_attachments'
                ][
                    $album_id
                ]
                : array();
    }


    if (
        $filters[
            'album'
        ] === 'any'
        || absint(
            $filters[
                'album'
            ]
        )
    ) {

        if (
            ! $album_attachment_ids
        ) {
            $args[
                'post__in'
            ] =
                array(
                    0,
                );

        } else {

            $meta_query[] =
                array(
                    'key' =>
                        '_thumbnail_id',

                    'value' =>
                        $album_attachment_ids,

                    'compare' =>
                        'IN',

                    'type' =>
                        'NUMERIC',
                );
        }
    }


    if (
        $meta_query
    ) {

        if (
            count(
                $meta_query
            ) > 1
        ) {
            $meta_query[
                'relation'
            ] =
                'AND';
        }


        $args[
            'meta_query'
        ] =
            $meta_query;
    }


    if (
        $filters[
            'folder'
        ] === 'unsorted'
    ) {

        $args[
            'tax_query'
        ] =
            array(
                array(
                    'taxonomy' =>
                        'jfa_photo_folder',

                    'operator' =>
                        'NOT EXISTS',
                ),
            );

    } elseif (
        absint(
            $filters[
                'folder'
            ]
        )
    ) {

        $args[
            'tax_query'
        ] =
            array(
                array(
                    'taxonomy' =>
                        'jfa_photo_folder',

                    'field' =>
                        'term_id',

                    'terms' =>
                        array(
                            absint(
                                $filters[
                                    'folder'
                                ]
                            ),
                        ),

                    'include_children' =>
                        true,
                ),
            );
    }


    return new WP_Query(
        $args
    );
}


/**
 * Personer till filter.
 */
function jfa_photo_manager_people() {

    $people =
        get_posts(
            array(
                'post_type'      =>
                    'jfa_person',

                'post_status'    =>
                    'publish',

                'posts_per_page' =>
                    -1,

                'orderby'        =>
                    'title',

                'order'          =>
                    'ASC',
            )
        );


    $result =
        array();


    foreach (
        $people
        as $person
    ) {

        $name =
            function_exists(
                'jfa_get_preferred_person_display_title'
            )
                ? jfa_get_preferred_person_display_title(
                    $person->ID
                )
                : '';


        if (
            $name === ''
        ) {
            $name =
                $person->
                    post_title;
        }


        $result[] =
            array(
                'id' =>
                    (int) $person->ID,

                'name' =>
                    $name,
            );
    }


    return $result;
}


/**
 * Visningsdata för ett fotografi.
 */
function jfa_photo_manager_item_data(
    $photo,
    $album_context
) {

    $photo_id =
        absint(
            $photo->ID
        );


    $attachment_id =
        absint(
            get_post_thumbnail_id(
                $photo_id
            )
        );


    $people_ids =
        get_post_meta(
            $photo_id,
            '_jfa_photo_people',
            true
        );


    if (
        ! is_array(
            $people_ids
        )
    ) {
        $people_ids =
            array();
    }


    $people_ids =
        jfa_normalize_photo_people(
            $people_ids
        );


    $related_people_ids =
        get_post_meta(
            $photo_id,
            '_jfa_photo_related_people',
            true
        );


    if (
        ! is_array(
            $related_people_ids
        )
    ) {
        $related_people_ids =
            array();
    }


    $related_people_ids =
        jfa_normalize_photo_people(
            $related_people_ids
        );


    $people_names =
        array();


    foreach (
        $people_ids
        as $person_id
    ) {

        $name =
            function_exists(
                'jfa_get_preferred_person_display_title'
            )
                ? jfa_get_preferred_person_display_title(
                    $person_id
                )
                : '';


        if (
            $name === ''
        ) {
            $name =
                get_the_title(
                    $person_id
                );
        }


        if (
            $name !== ''
        ) {
            $people_names[] =
                $name;
        }
    }


    $albums =
        $attachment_id
        && isset(
            $album_context[
                'attachment_albums'
            ][
                $attachment_id
            ]
        )
            ? $album_context[
                'attachment_albums'
            ][
                $attachment_id
            ]
            : array();


    $folder_id =
        jfa_get_photo_folder_id(
            $photo_id
        );


    $folder =
        $folder_id
            ? get_term(
                $folder_id,
                'jfa_photo_folder'
            )
            : null;


    if (
        is_wp_error(
            $folder
        )
    ) {
        $folder = null;
    }


    $review_status =
        function_exists(
            'jfa_get_review_status'
        )
            ? jfa_get_review_status(
                $photo_id
            )
            : 'published';


    $thumbnail_url =
        $attachment_id
        && function_exists(
            'jfa_private_media_url'
        )
            ? jfa_private_media_url(
                $attachment_id,
                false,
                'medium'
            )
            : '';


    return array(
        'id' =>
            $photo_id,

        'attachment_id' =>
            $attachment_id,

        'thumbnail_url' =>
            $thumbnail_url,

        'title' =>
            get_the_title(
                $photo_id
            ),

        'date' =>
            (string) get_post_meta(
                $photo_id,
                '_jfa_photo_date',
                true
            ),

        'place' =>
            (string) get_post_meta(
                $photo_id,
                '_jfa_photo_place',
                true
            ),

        'people' =>
            $people_names,

        'people_ids' =>
            $people_ids,

        'related_people_ids' =>
            $related_people_ids,

        'albums' =>
            $albums,

        'folder_id' =>
            $folder_id,

        'folder_name' =>
            $folder
                ? $folder->name
                : '',

        'post_status' =>
            $photo->post_status,

        'review_status' =>
            $review_status,

        'edit_url' =>
            get_edit_post_link(
                $photo_id,
                'raw'
            ),

        'view_url' =>
            get_permalink(
                $photo_id
            ),
    );
}


/**
 * Bygg Photo Manager-URL och bevara aktuella filter.
 */
function jfa_photo_manager_url(
    $filters,
    $overrides = array()
) {

    $args =
        array(
            'page' =>
                'jfa-photo-manager',

            'jfa_q' =>
                $filters[
                    'search'
                ],

            'jfa_person' =>
                $filters[
                    'person'
                ],

            'jfa_place' =>
                $filters[
                    'place'
                ],

            'jfa_date' =>
                $filters[
                    'date'
                ],

            'jfa_album' =>
                $filters[
                    'album'
                ],

            'jfa_folder' =>
                $filters[
                    'folder'
                ],

            'jfa_status' =>
                $filters[
                    'status'
                ],

            'jfa_view' =>
                $filters[
                    'view'
                ],
        );


    $args =
        array_merge(
            $args,
            $overrides
        );


    return add_query_arg(
        $args,
        admin_url(
            'admin.php'
        )
    );
}


/**
 * Folder-träd i vänsterspalten.
 */
function jfa_photo_manager_folder_tree(
    $terms,
    $filters,
    $parent = 0
) {

    $children =
        array();


    foreach (
        $terms
        as $term
    ) {

        if (
            absint(
                $term->parent
            ) === absint(
                $parent
            )
        ) {
            $children[] =
                $term;
        }
    }


    if (
        ! $children
    ) {
        return;
    }


    echo '<ul class="jfa-photo-manager-folder-list">';


    foreach (
        $children
        as $term
    ) {

        $active =
            absint(
                $filters[
                    'folder'
                ]
            ) ===
            absint(
                $term->term_id
            );


        echo '<li>';

        printf(
            '<a class="%1$s" href="%2$s"><span class="dashicons dashicons-category" aria-hidden="true"></span><span>%3$s</span></a>',
            esc_attr(
                $active
                    ? 'is-active'
                    : ''
            ),
            esc_url(
                jfa_photo_manager_url(
                    $filters,
                    array(
                        'jfa_folder' =>
                            absint(
                                $term->term_id
                            ),

                        'paged' =>
                            1,
                    )
                )
            ),
            esc_html(
                $term->name
            )
        );


        jfa_photo_manager_folder_tree(
            $terms,
            $filters,
            $term->term_id
        );


        echo '</li>';
    }


    echo '</ul>';
}


/**
 * Rendera hierarkiska mappalternativ i en select.
 */
function jfa_photo_manager_folder_options(
    $terms,
    $parent = 0,
    $depth = 0
) {

    foreach ( $terms as $term ) {

        if (
            absint(
                $term->parent
            ) !== absint(
                $parent
            )
        ) {
            continue;
        }


        printf(
            '<option value="%1$d">%2$s%3$s</option>',
            absint(
                $term->term_id
            ),
            esc_html(
                str_repeat(
                    '— ',
                    $depth
                )
            ),
            esc_html(
                $term->name
            )
        );


        jfa_photo_manager_folder_options(
            $terms,
            $term->term_id,
            $depth + 1
        );
    }
}


/**
 * Rendera vänsterspalt för mappar.
 */
function jfa_photo_manager_folder_sidebar(
    $filters,
    $folders
) {

    ?>
    <aside class="jfa-photo-manager-sidebar">

        <div class="jfa-photo-manager-sidebar-heading">

            <h2>
                <?php
                esc_html_e(
                    'Folders',
                    'family-archive'
                );
                ?>
            </h2>

            <p class="description">
                <?php
                esc_html_e(
                    'Folders are only for organizing your archive work.',
                    'family-archive'
                );
                ?>
            </p>

        </div>


        <nav
            class="jfa-photo-manager-folder-nav"
            aria-label="<?php
                echo esc_attr__(
                    'Photo folders',
                    'family-archive'
                );
            ?>"
        >

            <a
                class="<?php
                    echo $filters['folder']
                        === 'all'
                            ? 'is-active'
                            : '';
                ?>"
                href="<?php
                    echo esc_url(
                        jfa_photo_manager_url(
                            $filters,
                            array(
                                'jfa_folder' =>
                                    'all',

                                'paged' =>
                                    1,
                            )
                        )
                    );
                ?>"
            >
                <span
                    class="
                        dashicons
                        dashicons-images-alt2
                    "
                    aria-hidden="true"
                ></span>

                <span>
                    <?php
                    esc_html_e(
                        'All photos',
                        'family-archive'
                    );
                    ?>
                </span>
            </a>


            <a
                class="<?php
                    echo $filters['folder']
                        === 'unsorted'
                            ? 'is-active'
                            : '';
                ?>"
                href="<?php
                    echo esc_url(
                        jfa_photo_manager_url(
                            $filters,
                            array(
                                'jfa_folder' =>
                                    'unsorted',

                                'paged' =>
                                    1,
                            )
                        )
                    );
                ?>"
            >
                <span
                    class="
                        dashicons
                        dashicons-open-folder
                    "
                    aria-hidden="true"
                ></span>

                <span>
                    <?php
                    esc_html_e(
                        'Unsorted',
                        'family-archive'
                    );
                    ?>
                </span>
            </a>


            <?php
            jfa_photo_manager_folder_tree(
                $folders,
                $filters
            );
            ?>

        </nav>


        <details class="jfa-photo-manager-new-folder">

            <summary>
                <?php
                esc_html_e(
                    'New folder',
                    'family-archive'
                );
                ?>
            </summary>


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
                    value="jfa_photo_manager_create_folder"
                >

                <?php
                wp_nonce_field(
                    'jfa_create_photo_folder'
                );
                ?>


                <label>
                    <span>
                        <?php
                        esc_html_e(
                            'Name',
                            'family-archive'
                        );
                        ?>
                    </span>

                    <input
                        type="text"
                        name="jfa_folder_name"
                        required
                    >
                </label>


                <label>
                    <span>
                        <?php
                        esc_html_e(
                            'Parent folder',
                            'family-archive'
                        );
                        ?>
                    </span>

                    <?php
                    wp_dropdown_categories(
                        array(
                            'taxonomy' =>
                                'jfa_photo_folder',

                            'hide_empty' =>
                                false,

                            'hierarchical' =>
                                true,

                            'name' =>
                                'jfa_folder_parent',

                            'class' =>
                                'widefat',

                            'show_option_none' =>
                                __(
                                    'No parent',
                                    'family-archive'
                                ),

                            'option_none_value' =>
                                '0',
                        )
                    );
                    ?>

                </label>


                <button
                    type="submit"
                    class="button button-secondary"
                >
                    <?php
                    esc_html_e(
                        'Create folder',
                        'family-archive'
                    );
                    ?>
                </button>

            </form>

        </details>

    </aside>
    <?php
}


/**
 * Statusbadges.
 */
function jfa_photo_manager_status_badges(
    $item
) {

    $post_status_labels =
        array(
            'publish' =>
                __(
                    'Published',
                    'family-archive'
                ),

            'draft' =>
                __(
                    'Draft',
                    'family-archive'
                ),

            'pending' =>
                __(
                    'Pending',
                    'family-archive'
                ),

            'private' =>
                __(
                    'Private',
                    'family-archive'
                ),

            'trash' =>
                __(
                    'Trash',
                    'family-archive'
                ),
        );


    $post_status_label =
        isset(
            $post_status_labels[
                $item[
                    'post_status'
                ]
            ]
        )
            ? $post_status_labels[
                $item[
                    'post_status'
                ]
            ]
            : $item[
                'post_status'
            ];


    ?>
    <div class="jfa-photo-manager-badges">

        <span class="jfa-photo-manager-badge">
            <?php
            echo esc_html(
                $post_status_label
            );
            ?>
        </span>


        <?php if (
            $item[
                'review_status'
            ] !== 'published'
        ) : ?>

            <span
                class="
                    jfa-photo-manager-badge
                    is-review
                "
            >
                <?php
                echo esc_html(
                    $item[
                        'review_status'
                    ]
                );
                ?>
            </span>

        <?php endif; ?>


        <?php if (
            $item[
                'albums'
            ]
        ) : ?>

            <span
                class="
                    jfa-photo-manager-badge
                    is-album
                "
            >
                <?php
                printf(
                    esc_html(
                        /* translators: %s: number of albums containing the photograph. */
                        _n(
                            '%s album',
                            '%s albums',
                            count(
                                $item[
                                    'albums'
                                ]
                            ),
                            'family-archive'
                        )
                    ),
                    esc_html(
                        number_format_i18n(
                            count(
                                $item[
                                    'albums'
                                ]
                            )
                        )
                    )
                );
                ?>
            </span>

        <?php endif; ?>

    </div>
    <?php
}


/**
 * Enkel metadata-rad.
 */
function jfa_photo_manager_meta_row(
    $label,
    $value,
    $missing
) {

    ?>
    <div>
        <dt>
            <?php
            echo esc_html(
                $label
            );
            ?>
        </dt>

        <dd>

            <?php if (
                $value !== ''
            ) : ?>

                <?php
                echo esc_html(
                    $value
                );
                ?>

            <?php else : ?>

                <span class="jfa-photo-manager-missing">
                    <?php
                    echo esc_html(
                        $missing
                    );
                    ?>
                </span>

            <?php endif; ?>

        </dd>
    </div>
    <?php
}


/**
 * Metadata på grid-kort.
 */
function jfa_photo_manager_metadata(
    $item
) {

    ?>
    <dl class="jfa-photo-manager-meta">

        <?php

        jfa_photo_manager_meta_row(
            __(
                'Date',
                'family-archive'
            ),
            $item[
                'date'
            ],
            __(
                'Missing',
                'family-archive'
            )
        );


        jfa_photo_manager_meta_row(
            __(
                'Place',
                'family-archive'
            ),
            $item[
                'place'
            ],
            __(
                'Missing',
                'family-archive'
            )
        );


        jfa_photo_manager_meta_row(
            __(
                'People',
                'family-archive'
            ),
            $item[
                'people'
            ]
                ? implode(
                    ', ',
                    $item[
                        'people'
                    ]
                )
                : '',
            __(
                'None linked',
                'family-archive'
            )
        );


        jfa_photo_manager_meta_row(
            __(
                'Folder',
                'family-archive'
            ),
            $item[
                'folder_name'
            ],
            __(
                'Unsorted',
                'family-archive'
            )
        );

        ?>


        <div>
            <dt>
                <?php
                esc_html_e(
                    'Albums',
                    'family-archive'
                );
                ?>
            </dt>

            <dd>

                <?php if (
                    $item[
                        'albums'
                    ]
                ) : ?>

                    <?php foreach (
                        $item[
                            'albums'
                        ]
                        as $index =>
                            $album
                    ) : ?>

                        <?php if (
                            $index > 0
                        ) : ?>
                            <?php
                            echo esc_html(
                                ', '
                            );
                            ?>
                        <?php endif; ?>


                        <?php if (
                            $album[
                                'url'
                            ]
                        ) : ?>

                            <a
                                href="<?php
                                    echo esc_url(
                                        $album[
                                            'url'
                                        ]
                                    );
                                ?>"
                            >
                                <?php
                                echo esc_html(
                                    $album[
                                        'title'
                                    ]
                                );
                                ?>
                            </a>

                        <?php else : ?>

                            <?php
                            echo esc_html(
                                $album[
                                    'title'
                                ]
                            );
                            ?>

                        <?php endif; ?>

                    <?php endforeach; ?>

                <?php else : ?>

                    <span
                        class="
                            jfa-photo-manager-missing
                        "
                    >
                        <?php
                        esc_html_e(
                            'Not in an album',
                            'family-archive'
                        );
                        ?>
                    </span>

                <?php endif; ?>

            </dd>
        </div>

    </dl>
    <?php
}


/**
 * Knapp som öppnar den gemensamma snabbredigeringsdialogen.
 */
function jfa_photo_manager_quick_edit_button(
    $item
) {

    ?>
    <button
        type="button"
        class="
            button
            button-secondary
            jfa-photo-manager-quick-edit-button
        "
        data-jfa-quick-edit
        data-photo-id="<?php
            echo esc_attr(
                $item[
                    'id'
                ]
            );
        ?>"
        data-photo-title="<?php
            echo esc_attr(
                $item[
                    'title'
                ]
            );
        ?>"
        data-photo-date="<?php
            echo esc_attr(
                $item[
                    'date'
                ]
            );
        ?>"
        data-photo-place="<?php
            echo esc_attr(
                $item[
                    'place'
                ]
            );
        ?>"
        data-photo-folder="<?php
            echo esc_attr(
                $item[
                    'folder_id'
                ]
            );
        ?>"
        data-photo-people="<?php
            echo esc_attr(
                implode(
                    ',',
                    array_map(
                        'absint',
                        $item[
                            'people_ids'
                        ]
                    )
                )
            );
        ?>"
        data-photo-related-people="<?php
            echo esc_attr(
                implode(
                    ',',
                    array_map(
                        'absint',
                        $item[
                            'related_people_ids'
                        ]
                    )
                )
            );
        ?>"
        data-photo-nonce="<?php
            echo esc_attr(
                wp_create_nonce(
                    'jfa_photo_manager_quick_edit_'
                    . $item[
                        'id'
                    ]
                )
            );
        ?>"
    >
        <?php
        esc_html_e(
            'Quick edit',
            'family-archive'
        );
        ?>
    </button>
    <?php
}


/**
 * Gemensam snabbredigeringsdialog.
 */
function jfa_photo_manager_quick_edit_dialog(
    $people,
    $folders,
    $filters
) {

    ?>
    <dialog
        id="jfa-photo-manager-quick-edit-dialog"
        class="jfa-photo-manager-quick-edit-dialog"
    >

        <form
            method="post"
            action="<?php
                echo esc_url(
                    admin_url(
                        'admin-post.php'
                    )
                );
            ?>"
            class="jfa-photo-manager-quick-edit-form"
            data-jfa-quick-edit-form
        >

            <input
                type="hidden"
                name="action"
                value="jfa_photo_manager_save_quick_edit"
            >

            <input
                type="hidden"
                name="jfa_quick_photo_id"
                value=""
                data-jfa-quick-photo-id
            >

            <input
                type="hidden"
                name="jfa_quick_edit_nonce"
                value=""
                data-jfa-quick-nonce
            >

            <input
                type="hidden"
                name="jfa_return_url"
                value="<?php
                    echo esc_attr(
                        jfa_photo_manager_url(
                            $filters
                        )
                    );
                ?>"
            >


            <div class="jfa-photo-manager-quick-edit-heading">

                <div>

                    <h2>
                        <?php
                        esc_html_e(
                            'Quick edit photograph',
                            'family-archive'
                        );
                        ?>
                    </h2>

                    <p
                        class="description"
                        data-jfa-quick-heading
                    ></p>

                </div>


                <button
                    type="button"
                    class="
                        button-link
                        jfa-photo-manager-quick-edit-close
                    "
                    data-jfa-quick-close
                    aria-label="<?php
                        echo esc_attr__(
                            'Close',
                            'family-archive'
                        );
                    ?>"
                >
                    <span
                        class="
                            dashicons
                            dashicons-no-alt
                        "
                        aria-hidden="true"
                    ></span>
                </button>

            </div>


            <div class="jfa-photo-manager-quick-edit-fields">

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
                        name="jfa_quick_title"
                        required
                        data-jfa-quick-title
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
                        name="jfa_quick_date"
                        data-jfa-quick-date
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
                        name="jfa_quick_place"
                        data-jfa-quick-place
                    >

                </label>


                <label>

                    <span>
                        <?php
                        esc_html_e(
                            'Folder',
                            'family-archive'
                        );
                        ?>
                    </span>

                    <select
                        name="jfa_quick_folder"
                        data-jfa-quick-folder
                    >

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


                <div class="is-wide jfa-photo-manager-person-field">

                    <span class="jfa-photo-manager-field-label">
                        <?php
                        esc_html_e(
                            'People in the photo',
                            'family-archive'
                        );
                        ?>
                    </span>

                    <div
                        class="jfa-photo-manager-person-picker"
                        data-jfa-person-picker
                        data-remove-label="<?php
                            /*
                             * translators: %s: person name.
                             */
                            echo esc_attr__(
                                'Remove %s',
                                'family-archive'
                            );
                        ?>"
                    >

                        <input
                            type="search"
                            class="jfa-photo-manager-person-search"
                            placeholder="<?php
                                echo esc_attr__(
                                    'Search people',
                                    'family-archive'
                                );
                            ?>"
                            autocomplete="off"
                            data-jfa-person-search
                        >

                        <div
                            class="jfa-photo-manager-selected-people"
                            data-jfa-selected-people
                            aria-label="<?php
                                echo esc_attr__(
                                    'Selected people',
                                    'family-archive'
                                );
                            ?>"
                            aria-live="polite"
                        ></div>

                        <div
                            class="jfa-photo-manager-person-options"
                            data-jfa-person-options
                        >

                            <?php foreach (
                                $people
                                as $person
                            ) : ?>

                                <label
                                    class="jfa-photo-manager-person-option"
                                    data-jfa-person-option
                                    data-person-name="<?php
                                        echo esc_attr(
                                            $person[
                                                'name'
                                            ]
                                        );
                                    ?>"
                                >

                                    <input
                                        type="checkbox"
                                        name="jfa_quick_people[]"
                                        value="<?php
                                            echo esc_attr(
                                                $person[
                                                    'id'
                                                ]
                                            );
                                        ?>"
                                        data-jfa-person-checkbox
                                    >

                                    <span>
                                        <?php
                                        echo esc_html(
                                            $person[
                                                'name'
                                            ]
                                        );
                                        ?>
                                    </span>

                                </label>

                            <?php endforeach; ?>

                        </div>

                        <p
                            class="jfa-photo-manager-person-empty"
                            data-jfa-person-empty
                            hidden
                        >
                            <?php
                            esc_html_e(
                                'No people match your search.',
                                'family-archive'
                            );
                            ?>
                        </p>

                    </div>

                </div>


                <div class="is-wide jfa-photo-manager-person-field">

                    <span class="jfa-photo-manager-field-label">
                        <?php
                        esc_html_e(
                            'Related people',
                            'family-archive'
                        );
                        ?>
                    </span>

                    <p class="description">
                        <?php
                        esc_html_e(
                            'Use for people connected to the photograph who are not pictured in it.',
                            'family-archive'
                        );
                        ?>
                    </p>

                    <div
                        class="jfa-photo-manager-person-picker"
                        data-jfa-related-person-picker
                        data-remove-label="<?php
                            /*
                             * translators: %s: person name.
                             */
                            echo esc_attr__(
                                'Remove %s',
                                'family-archive'
                            );
                        ?>"
                    >

                        <input
                            type="search"
                            class="jfa-photo-manager-person-search"
                            placeholder="<?php
                                echo esc_attr__(
                                    'Search people',
                                    'family-archive'
                                );
                            ?>"
                            autocomplete="off"
                            data-jfa-related-person-search
                        >

                        <div
                            class="jfa-photo-manager-selected-people"
                            data-jfa-related-selected-people
                            aria-label="<?php
                                echo esc_attr__(
                                    'Selected related people',
                                    'family-archive'
                                );
                            ?>"
                            aria-live="polite"
                        ></div>

                        <div
                            class="jfa-photo-manager-person-options"
                            data-jfa-related-person-options
                        >

                            <?php foreach (
                                $people
                                as $person
                            ) : ?>

                                <label
                                    class="jfa-photo-manager-person-option"
                                    data-jfa-related-person-option
                                    data-person-name="<?php
                                        echo esc_attr(
                                            $person[
                                                'name'
                                            ]
                                        );
                                    ?>"
                                >

                                    <input
                                        type="checkbox"
                                        name="jfa_quick_related_people[]"
                                        value="<?php
                                            echo esc_attr(
                                                $person[
                                                    'id'
                                                ]
                                            );
                                        ?>"
                                        data-jfa-related-person-checkbox
                                    >

                                    <span>
                                        <?php
                                        echo esc_html(
                                            $person[
                                                'name'
                                            ]
                                        );
                                        ?>
                                    </span>

                                </label>

                            <?php endforeach; ?>

                        </div>

                        <p
                            class="jfa-photo-manager-person-empty"
                            data-jfa-related-person-empty
                            hidden
                        >
                            <?php
                            esc_html_e(
                                'No people match your search.',
                                'family-archive'
                            );
                            ?>
                        </p>

                    </div>

                </div>

            </div>


            <div class="jfa-photo-manager-quick-edit-actions">

                <button
                    type="button"
                    class="button"
                    data-jfa-quick-cancel
                >
                    <?php
                    esc_html_e(
                        'Cancel',
                        'family-archive'
                    );
                    ?>
                </button>


                <button
                    type="submit"
                    class="button button-primary"
                >
                    <?php
                    esc_html_e(
                        'Save changes',
                        'family-archive'
                    );
                    ?>
                </button>

            </div>

        </form>

    </dialog>
    <?php
}


/**
 * Grid-kort.
 */
function jfa_photo_manager_grid_item(
    $item
) {

    ?>
    <article class="jfa-photo-manager-card">

        <label
            class="jfa-photo-manager-select"
            title="<?php
                echo esc_attr__(
                    'Select photograph',
                    'family-archive'
                );
            ?>"
        >
            <input
                type="checkbox"
                name="jfa_photo_ids[]"
                value="<?php
                    echo esc_attr(
                        $item[
                            'id'
                        ]
                    );
                ?>"
                form="jfa-photo-manager-bulk-form"
                class="jfa-photo-manager-checkbox"
            >

            <span class="screen-reader-text">
                <?php
                printf(
                    /* translators: %s: photograph title. */
                    esc_html__(
                        'Select %s',
                        'family-archive'
                    ),
                    esc_html(
                        $item[
                            'title'
                        ]
                    )
                );
                ?>
            </span>
        </label>

        <div class="jfa-photo-manager-image">

            <?php if (
                $item[
                    'thumbnail_url'
                ]
            ) : ?>

                <img
                    src="<?php
                        echo esc_url(
                            $item[
                                'thumbnail_url'
                            ]
                        );
                    ?>"
                    alt=""
                    loading="lazy"
                >

            <?php else : ?>

                <span
                    class="
                        dashicons
                        dashicons-format-image
                    "
                    aria-hidden="true"
                ></span>

            <?php endif; ?>

        </div>


        <div class="jfa-photo-manager-card-body">

            <?php
            jfa_photo_manager_status_badges(
                $item
            );
            ?>


            <h2>
                <?php
                echo esc_html(
                    $item[
                        'title'
                    ]
                );
                ?>
            </h2>


            <?php
            jfa_photo_manager_metadata(
                $item
            );
            ?>


            <div class="jfa-photo-manager-actions">

                <?php
                jfa_photo_manager_quick_edit_button(
                    $item
                );
                ?>


                <?php if (
                    $item[
                        'edit_url'
                    ]
                ) : ?>

                    <a
                        class="
                            button
                            button-primary
                        "
                        href="<?php
                            echo esc_url(
                                $item[
                                    'edit_url'
                                ]
                            );
                        ?>"
                    >
                        <?php
                        esc_html_e(
                            'Edit',
                            'family-archive'
                        );
                        ?>
                    </a>

                <?php endif; ?>


                <?php if (
                    $item[
                        'post_status'
                    ] === 'publish'
                    && $item[
                        'view_url'
                    ]
                ) : ?>

                    <a
                        class="
                            button
                            button-secondary
                        "
                        href="<?php
                            echo esc_url(
                                $item[
                                    'view_url'
                                ]
                            );
                        ?>"
                    >
                        <?php
                        esc_html_e(
                            'View',
                            'family-archive'
                        );
                        ?>
                    </a>

                <?php endif; ?>

            </div>

        </div>

    </article>
    <?php
}


/**
 * Listvy.
 */
function jfa_photo_manager_list(
    $items
) {

    ?>
    <div class="jfa-photo-manager-table-wrap">

        <table
            class="
                widefat
                striped
                jfa-photo-manager-table
            "
        >

            <thead>
                <tr>
                    <th
                        class="jfa-photo-manager-check-column"
                        aria-label="<?php
                            echo esc_attr__(
                                'Select',
                                'family-archive'
                            );
                        ?>"
                    ></th>

                    <th>
                        <?php
                        esc_html_e(
                            'Photo',
                            'family-archive'
                        );
                        ?>
                    </th>

                    <th>
                        <?php
                        esc_html_e(
                            'Date',
                            'family-archive'
                        );
                        ?>
                    </th>

                    <th>
                        <?php
                        esc_html_e(
                            'Place',
                            'family-archive'
                        );
                        ?>
                    </th>

                    <th>
                        <?php
                        esc_html_e(
                            'People',
                            'family-archive'
                        );
                        ?>
                    </th>

                    <th>
                        <?php
                        esc_html_e(
                            'Folder',
                            'family-archive'
                        );
                        ?>
                    </th>

                    <th>
                        <?php
                        esc_html_e(
                            'Albums',
                            'family-archive'
                        );
                        ?>
                    </th>

                    <th>
                        <?php
                        esc_html_e(
                            'Status',
                            'family-archive'
                        );
                        ?>
                    </th>
                </tr>
            </thead>


            <tbody>

                <?php foreach (
                    $items
                    as $item
                ) : ?>

                    <?php

                    $album_titles =
                        array();


                    foreach (
                        $item[
                            'albums'
                        ]
                        as $album
                    ) {
                        $album_titles[] =
                            $album[
                                'title'
                            ];
                    }

                    ?>


                    <tr>

                        <td class="jfa-photo-manager-check-column">

                            <input
                                type="checkbox"
                                name="jfa_photo_ids[]"
                                value="<?php
                                    echo esc_attr(
                                        $item[
                                            'id'
                                        ]
                                    );
                                ?>"
                                form="jfa-photo-manager-bulk-form"
                                class="jfa-photo-manager-checkbox"
                                aria-label="<?php
                                    echo esc_attr(
                                        sprintf(
                                            __(
                                                'Select %s',
                                                'family-archive'
                                            ),
                                            $item[
                                                'title'
                                            ]
                                        )
                                    );
                                ?>"
                            >

                        </td>

                        <td class="jfa-photo-manager-table-photo">

                            <div class="jfa-photo-manager-table-thumb">

                                <?php if (
                                    $item[
                                        'thumbnail_url'
                                    ]
                                ) : ?>

                                    <img
                                        src="<?php
                                            echo esc_url(
                                                $item[
                                                    'thumbnail_url'
                                                ]
                                            );
                                        ?>"
                                        alt=""
                                        loading="lazy"
                                    >

                                <?php endif; ?>

                            </div>


                            <div>

                                <strong>
                                    <?php
                                    echo esc_html(
                                        $item[
                                            'title'
                                        ]
                                    );
                                    ?>
                                </strong>


                                <div class="jfa-photo-manager-row-actions">

                                    <?php
                                    jfa_photo_manager_quick_edit_button(
                                        $item
                                    );
                                    ?>

                                    <span aria-hidden="true"> | </span>


                                    <?php if (
                                        $item[
                                            'edit_url'
                                        ]
                                    ) : ?>

                                        <a
                                            href="<?php
                                                echo esc_url(
                                                    $item[
                                                        'edit_url'
                                                    ]
                                                );
                                            ?>"
                                        >
                                            <?php
                                            esc_html_e(
                                                'Edit',
                                                'family-archive'
                                            );
                                            ?>
                                        </a>

                                    <?php endif; ?>


                                    <?php if (
                                        $item[
                                            'post_status'
                                        ] === 'publish'
                                        && $item[
                                            'view_url'
                                        ]
                                    ) : ?>

                                        <span aria-hidden="true"> | </span>

                                        <a
                                            href="<?php
                                                echo esc_url(
                                                    $item[
                                                        'view_url'
                                                    ]
                                                );
                                            ?>"
                                        >
                                            <?php
                                            esc_html_e(
                                                'View',
                                                'family-archive'
                                            );
                                            ?>
                                        </a>

                                    <?php endif; ?>

                                </div>

                            </div>

                        </td>


                        <td>
                            <?php
                            echo $item[
                                'date'
                            ] !== ''
                                ? esc_html(
                                    $item[
                                        'date'
                                    ]
                                )
                                : '&mdash;';
                            ?>
                        </td>


                        <td>
                            <?php
                            echo $item[
                                'place'
                            ] !== ''
                                ? esc_html(
                                    $item[
                                        'place'
                                    ]
                                )
                                : '&mdash;';
                            ?>
                        </td>


                        <td>
                            <?php
                            echo $item[
                                'people'
                            ]
                                ? esc_html(
                                    implode(
                                        ', ',
                                        $item[
                                            'people'
                                        ]
                                    )
                                )
                                : '&mdash;';
                            ?>
                        </td>


                        <td>
                            <?php
                            echo $item[
                                'folder_name'
                            ] !== ''
                                ? esc_html(
                                    $item[
                                        'folder_name'
                                    ]
                                )
                                : esc_html__(
                                    'Unsorted',
                                    'family-archive'
                                );
                            ?>
                        </td>


                        <td>
                            <?php
                            echo $album_titles
                                ? esc_html(
                                    implode(
                                        ', ',
                                        $album_titles
                                    )
                                )
                                : '&mdash;';
                            ?>
                        </td>


                        <td>
                            <?php
                            jfa_photo_manager_status_badges(
                                $item
                            );
                            ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>
    <?php
}


/**
 * Notice efter skapad mapp.
 */
function jfa_photo_manager_folder_notice() {

    $notice =
        isset(
            $_GET[
                'jfa_folder_notice'
            ]
        )
            ? sanitize_key(
                wp_unslash(
                    $_GET[
                        'jfa_folder_notice'
                    ]
                )
            )
            : '';


    if (
        $notice === ''
    ) {
        return;
    }


    $message =
        '';

    $class =
        'notice-success';


    if (
        $notice === 'created'
    ) {

        $message =
            __(
                'The photo folder was created.',
                'family-archive'
            );

    } elseif (
        $notice === 'missing-name'
    ) {

        $message =
            __(
                'Enter a name for the folder.',
                'family-archive'
            );

        $class =
            'notice-error';

    } elseif (
        $notice === 'error'
    ) {

        $message =
            __(
                'The photo folder could not be created.',
                'family-archive'
            );

        $class =
            'notice-error';

    } elseif (
        $notice === 'bulk-moved'
    ) {

        $count =
            isset(
                $_GET[
                    'jfa_folder_count'
                ]
            )
                ? absint(
                    $_GET[
                        'jfa_folder_count'
                    ]
                )
                : 0;


        $message =
            sprintf(
                /* translators: %s: number of photographs moved. */
                _n(
                    '%s photograph was moved.',
                    '%s photographs were moved.',
                    $count,
                    'family-archive'
                ),
                number_format_i18n(
                    $count
                )
            );

    } elseif (
        $notice === 'bulk-none-selected'
    ) {

        $message =
            __(
                'Select at least one photograph.',
                'family-archive'
            );

        $class =
            'notice-error';

    } elseif (
        $notice === 'bulk-no-folder'
    ) {

        $message =
            __(
                'Choose a destination folder.',
                'family-archive'
            );

        $class =
            'notice-error';

    } elseif (
        $notice === 'bulk-invalid-folder'
    ) {

        $message =
            __(
                'The destination folder could not be found.',
                'family-archive'
            );

        $class =
            'notice-error';
    }

     elseif (
        $notice === 'bulk-person-added'
    ) {

        $count =
            isset(
                $_GET[
                    'jfa_folder_count'
                ]
            )
                ? absint(
                    $_GET[
                        'jfa_folder_count'
                    ]
                )
                : 0;


        if ( $count === 0 ) {

            $message =
                __(
                    'The person was already marked as pictured in all selected photographs.',
                    'family-archive'
                );

        } else {

            $message =
                sprintf(
                    /*
                     * translators: %s: number of photographs changed.
                     */
                    _n(
                        'The person was marked as pictured in %s photograph.',
                        'The person was marked as pictured in %s photographs.',
                        $count,
                        'family-archive'
                    ),
                    number_format_i18n(
                        $count
                    )
                );
        }

    } elseif (
        $notice === 'bulk-album-added'
    ) {

        $count =
            isset(
                $_GET[
                    'jfa_folder_count'
                ]
            )
                ? absint(
                    $_GET[
                        'jfa_folder_count'
                    ]
                )
                : 0;


        if ( $count === 0 ) {

            $message =
                __(
                    'The selected photographs are already in the album.',
                    'family-archive'
                );

        } else {

            $message =
                sprintf(
                    /*
                     * translators: %s: number of photographs added to the album.
                     */
                    _n(
                        '%s photograph was added to the album.',
                        '%s photographs were added to the album.',
                        $count,
                        'family-archive'
                    ),
                    number_format_i18n(
                        $count
                    )
                );
        }

    } elseif (
        $notice === 'bulk-no-action'
    ) {

        $message =
            __(
                'Choose a bulk action.',
                'family-archive'
            );

        $class =
            'notice-error';

    } elseif (
        $notice === 'bulk-no-target'
    ) {

        $message =
            __(
                'Choose a target for the bulk action.',
                'family-archive'
            );

        $class =
            'notice-error';

    } elseif (
        $notice === 'bulk-error'
    ) {

        $message =
            __(
                'The bulk action could not be completed.',
                'family-archive'
            );

        $class =
            'notice-error';
    }


    if (
        $message === ''
    ) {
        return;
    }


    printf(
        '<div class="notice %1$s inline"><p>%2$s</p></div>',
        esc_attr(
            $class
        ),
        esc_html(
            $message
        )
    );
}


/**
 * Notice efter snabbredigering.
 */
function jfa_photo_manager_quick_edit_notice() {

    $notice =
        isset(
            $_GET[
                'jfa_quick_notice'
            ]
        )
            ? sanitize_key(
                wp_unslash(
                    $_GET[
                        'jfa_quick_notice'
                    ]
                )
            )
            : '';


    if (
        $notice === ''
    ) {
        return;
    }


    $message = '';
    $class = 'notice-success';


    if (
        $notice === 'updated'
    ) {

        $message =
            __(
                'The photograph was updated.',
                'family-archive'
            );

    } elseif (
        $notice === 'missing-title'
    ) {

        $message =
            __(
                'Enter a title for the photograph.',
                'family-archive'
            );

        $class =
            'notice-error';

    } elseif (
        $notice === 'error'
    ) {

        $message =
            __(
                'The photograph could not be updated.',
                'family-archive'
            );

        $class =
            'notice-error';
    }


    if (
        $message === ''
    ) {
        return;
    }


    printf(
        '<div class="notice %1$s inline"><p>%2$s</p></div>',
        esc_attr(
            $class
        ),
        esc_html(
            $message
        )
    );
}


/**
 * Rendera Photo Manager.
 */
function jfa_photo_manager_admin_page() {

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


    $filters =
        jfa_photo_manager_filters();


    $album_context =
        jfa_photo_manager_album_context();


    $folders =
        jfa_get_photo_folders();


    $query =
        jfa_photo_manager_query(
            $filters,
            $album_context
        );


    $people =
        jfa_photo_manager_people();


    $items =
        array();


    foreach (
        $query->posts
        as $photo
    ) {

        $items[] =
            jfa_photo_manager_item_data(
                $photo,
                $album_context
            );
    }


    $base_url =
        admin_url(
            'admin.php?page=jfa-photo-manager'
        );


    ?>
    <div class="wrap jfa-photo-manager">

        <div class="jfa-photo-manager-heading">

            <div>

                <h1>
                    <?php
                    esc_html_e(
                        'Photos',
                        'family-archive'
                    );
                    ?>
                </h1>


                <p class="description">
                    <?php
                    esc_html_e(
                        'Manage photographs as archive items with folders, people, dates, places, and album context.',
                        'family-archive'
                    );
                    ?>
                </p>

            </div>


            <div class="jfa-photo-manager-heading-actions">

                <a
                    class="
                        button
                        button-primary
                    "
                    href="<?php
                        echo esc_url(
                            admin_url(
                                'admin.php?page=jfa-photo-ingest'
                            )
                        );
                    ?>"
                >
                    <?php
                    esc_html_e(
                        'Add photographs',
                        'family-archive'
                    );
                    ?>
                </a>

            </div>

        </div>


        <?php
        jfa_photo_manager_folder_notice();
        jfa_photo_manager_quick_edit_notice();
        ?>


        <div class="jfa-photo-manager-workspace">

            <?php
            jfa_photo_manager_folder_sidebar(
                $filters,
                $folders
            );
            ?>


            <main class="jfa-photo-manager-content">

                <form
                    method="get"
                    class="jfa-photo-manager-filters"
                >

                    <input
                        type="hidden"
                        name="page"
                        value="jfa-photo-manager"
                    >

                    <input
                        type="hidden"
                        name="jfa_view"
                        value="<?php
                            echo esc_attr(
                                $filters[
                                    'view'
                                ]
                            );
                        ?>"
                    >

                    <input
                        type="hidden"
                        name="jfa_folder"
                        value="<?php
                            echo esc_attr(
                                $filters[
                                    'folder'
                                ]
                            );
                        ?>"
                    >


                    <label>
                        <span>
                            <?php
                            esc_html_e(
                                'Search',
                                'family-archive'
                            );
                            ?>
                        </span>

                        <input
                            type="search"
                            name="jfa_q"
                            value="<?php
                                echo esc_attr(
                                    $filters[
                                        'search'
                                    ]
                                );
                            ?>"
                            placeholder="<?php
                                echo esc_attr__(
                                    'Title or description',
                                    'family-archive'
                                );
                            ?>"
                        >
                    </label>


                    <label>
                        <span>
                            <?php
                            esc_html_e(
                                'Person',
                                'family-archive'
                            );
                            ?>
                        </span>

                        <select name="jfa_person">

                            <option value="0">
                                <?php
                                esc_html_e(
                                    'All people',
                                    'family-archive'
                                );
                                ?>
                            </option>

                            <?php foreach (
                                $people
                                as $person
                            ) : ?>

                                <option
                                    value="<?php
                                        echo esc_attr(
                                            $person[
                                                'id'
                                            ]
                                        );
                                    ?>"
                                    <?php
                                    selected(
                                        $filters[
                                            'person'
                                        ],
                                        $person[
                                            'id'
                                        ]
                                    );
                                    ?>
                                >
                                    <?php
                                    echo esc_html(
                                        $person[
                                            'name'
                                        ]
                                    );
                                    ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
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
                            name="jfa_place"
                            value="<?php
                                echo esc_attr(
                                    $filters[
                                        'place'
                                    ]
                                );
                            ?>"
                            placeholder="<?php
                                echo esc_attr__(
                                    'Example: Växjö',
                                    'family-archive'
                                );
                            ?>"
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
                            name="jfa_date"
                            value="<?php
                                echo esc_attr(
                                    $filters[
                                        'date'
                                    ]
                                );
                            ?>"
                            placeholder="<?php
                                echo esc_attr__(
                                    'Example: 1940',
                                    'family-archive'
                                );
                            ?>"
                        >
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

                        <select name="jfa_album">

                            <option
                                value="all"
                                <?php
                                selected(
                                    $filters[
                                        'album'
                                    ],
                                    'all'
                                );
                                ?>
                            >
                                <?php
                                esc_html_e(
                                    'All photos',
                                    'family-archive'
                                );
                                ?>
                            </option>

                            <option
                                value="any"
                                <?php
                                selected(
                                    $filters[
                                        'album'
                                    ],
                                    'any'
                                );
                                ?>
                            >
                                <?php
                                esc_html_e(
                                    'In any album',
                                    'family-archive'
                                );
                                ?>
                            </option>

                            <option
                                value="none"
                                <?php
                                selected(
                                    $filters[
                                        'album'
                                    ],
                                    'none'
                                );
                                ?>
                            >
                                <?php
                                esc_html_e(
                                    'Not in an album',
                                    'family-archive'
                                );
                                ?>
                            </option>

                            <?php foreach (
                                $album_context[
                                    'albums'
                                ]
                                as $album
                            ) : ?>

                                <option
                                    value="<?php
                                        echo esc_attr(
                                            $album->ID
                                        );
                                    ?>"
                                    <?php
                                    selected(
                                        absint(
                                            $filters[
                                                'album'
                                            ]
                                        ),
                                        (int) $album->ID
                                    );
                                    ?>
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


                    <label>
                        <span>
                            <?php
                            esc_html_e(
                                'Status',
                                'family-archive'
                            );
                            ?>
                        </span>

                        <select name="jfa_status">

                            <?php

                            $status_labels =
                                array(
                                    'publish' =>
                                        __(
                                            'Published',
                                            'family-archive'
                                        ),

                                    'draft' =>
                                        __(
                                            'Draft',
                                            'family-archive'
                                        ),

                                    'pending' =>
                                        __(
                                            'Pending',
                                            'family-archive'
                                        ),

                                    'private' =>
                                        __(
                                            'Private',
                                            'family-archive'
                                        ),

                                    'trash' =>
                                        __(
                                            'Trash',
                                            'family-archive'
                                        ),
                                );

                            ?>

                            <?php foreach (
                                $status_labels
                                as $status =>
                                    $label
                            ) : ?>

                                <option
                                    value="<?php
                                        echo esc_attr(
                                            $status
                                        );
                                    ?>"
                                    <?php
                                    selected(
                                        $filters[
                                            'status'
                                        ],
                                        $status
                                    );
                                    ?>
                                >
                                    <?php
                                    echo esc_html(
                                        $label
                                    );
                                    ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </label>


                    <div class="jfa-photo-manager-filter-actions">

                        <button
                            type="submit"
                            class="
                                button
                                button-primary
                            "
                        >
                            <?php
                            esc_html_e(
                                'Filter',
                                'family-archive'
                            );
                            ?>
                        </button>


                        <a
                            class="button"
                            href="<?php
                                echo esc_url(
                                    $base_url
                                );
                            ?>"
                        >
                            <?php
                            esc_html_e(
                                'Reset',
                                'family-archive'
                            );
                            ?>
                        </a>

                    </div>

                </form>


                <div class="jfa-photo-manager-toolbar">

                    <div class="jfa-photo-manager-toolbar-left">

                        <p>
                            <?php
                            printf(
                                esc_html(
                                    _n(
                                        '%s photo',
                                        '%s photos',
                                        $query->
                                            found_posts,
                                        'family-archive'
                                    )
                                ),
                                esc_html(
                                    number_format_i18n(
                                        $query->
                                            found_posts
                                    )
                                )
                            );
                            ?>
                        </p>


                        <?php if ( $items ) : ?>

                            <form
                                id="jfa-photo-manager-bulk-form"
                                method="post"
                                action="<?php
                                    echo esc_url(
                                        admin_url(
                                            'admin-post.php'
                                        )
                                    );
                                ?>"
                                class="jfa-photo-manager-bulk"
                            >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="jfa_photo_manager_bulk_action"
                                >

                                <input
                                    type="hidden"
                                    name="jfa_return_url"
                                    value="<?php
                                        echo esc_attr(
                                            jfa_photo_manager_url(
                                                $filters
                                            )
                                        );
                                    ?>"
                                >

                                <?php
                                wp_nonce_field(
                                    'jfa_photo_manager_bulk_action'
                                );
                                ?>


                                <button
                                    type="button"
                                    class="button"
                                    data-jfa-select-all
                                >
                                    <?php
                                    esc_html_e(
                                        'Select page',
                                        'family-archive'
                                    );
                                    ?>
                                </button>


                                <span
                                    class="jfa-photo-manager-selected-count"
                                    data-jfa-selected-count
                                    aria-live="polite"
                                >
                                    <?php
                                    esc_html_e(
                                        '0 selected',
                                        'family-archive'
                                    );
                                    ?>
                                </span>


                                <select
                                    name="jfa_bulk_action"
                                    data-jfa-bulk-action
                                >
                                    <option value="">
                                        <?php
                                        esc_html_e(
                                            'Bulk action…',
                                            'family-archive'
                                        );
                                        ?>
                                    </option>

                                    <option value="move-folder">
                                        <?php
                                        esc_html_e(
                                            'Move to folder',
                                            'family-archive'
                                        );
                                        ?>
                                    </option>

                                    <option value="add-person">
                                        <?php
                                        esc_html_e(
                                            'Add person in photo',
                                            'family-archive'
                                        );
                                        ?>
                                    </option>

                                    <option value="add-album">
                                        <?php
                                        esc_html_e(
                                            'Add to album',
                                            'family-archive'
                                        );
                                        ?>
                                    </option>
                                </select>


                                <span
                                    class="jfa-photo-manager-bulk-target"
                                    data-jfa-bulk-target="move-folder"
                                    hidden
                                >
                                    <select name="jfa_target_folder">
                                        <option value="">
                                            <?php
                                            esc_html_e(
                                                'Choose folder…',
                                                'family-archive'
                                            );
                                            ?>
                                        </option>

                                        <option value="unsorted">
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
                                </span>


                                <span
                                    class="jfa-photo-manager-bulk-target"
                                    data-jfa-bulk-target="add-person"
                                    hidden
                                >
                                    <select name="jfa_target_person">
                                        <option value="">
                                            <?php
                                            esc_html_e(
                                                'Choose person…',
                                                'family-archive'
                                            );
                                            ?>
                                        </option>

                                        <?php foreach (
                                            $people
                                            as $person
                                        ) : ?>

                                            <option
                                                value="<?php
                                                    echo esc_attr(
                                                        $person[
                                                            'id'
                                                        ]
                                                    );
                                                ?>"
                                            >
                                                <?php
                                                echo esc_html(
                                                    $person[
                                                        'name'
                                                    ]
                                                );
                                                ?>
                                            </option>

                                        <?php endforeach; ?>
                                    </select>
                                </span>


                                <span
                                    class="jfa-photo-manager-bulk-target"
                                    data-jfa-bulk-target="add-album"
                                    hidden
                                >
                                    <select name="jfa_target_album">
                                        <option value="">
                                            <?php
                                            esc_html_e(
                                                'Choose album…',
                                                'family-archive'
                                            );
                                            ?>
                                        </option>

                                        <?php foreach (
                                            $album_context[
                                                'albums'
                                            ]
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
                                </span>


                                <button
                                    type="submit"
                                    class="button button-secondary"
                                    data-jfa-bulk-submit
                                    disabled
                                >
                                    <?php
                                    esc_html_e(
                                        'Apply',
                                        'family-archive'
                                    );
                                    ?>
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>


                    <div class="jfa-photo-manager-view-switch">

                        <a
                            class="button<?php
                                echo $filters[
                                    'view'
                                ] === 'grid'
                                    ? ' button-primary'
                                    : '';
                            ?>"
                            href="<?php
                                echo esc_url(
                                    jfa_photo_manager_url(
                                        $filters,
                                        array(
                                            'jfa_view' =>
                                                'grid',

                                            'paged' =>
                                                1,
                                        )
                                    )
                                );
                            ?>"
                        >
                            <?php
                            esc_html_e(
                                'Grid',
                                'family-archive'
                            );
                            ?>
                        </a>


                        <a
                            class="button<?php
                                echo $filters[
                                    'view'
                                ] === 'list'
                                    ? ' button-primary'
                                    : '';
                            ?>"
                            href="<?php
                                echo esc_url(
                                    jfa_photo_manager_url(
                                        $filters,
                                        array(
                                            'jfa_view' =>
                                                'list',

                                            'paged' =>
                                                1,
                                        )
                                    )
                                );
                            ?>"
                        >
                            <?php
                            esc_html_e(
                                'List',
                                'family-archive'
                            );
                            ?>
                        </a>

                    </div>

                </div>


                <?php if (
                    $items
                ) : ?>


                    <?php if (
                        $filters[
                            'view'
                        ] === 'list'
                    ) : ?>

                        <?php
                        jfa_photo_manager_list(
                            $items
                        );
                        ?>

                    <?php else : ?>

                        <div class="jfa-photo-manager-grid">

                            <?php foreach (
                                $items
                                as $item
                            ) : ?>

                                <?php
                                jfa_photo_manager_grid_item(
                                    $item
                                );
                                ?>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>


                    <?php if (
                        $query->
                            max_num_pages > 1
                    ) : ?>

                        <div class="jfa-photo-manager-pagination">

                            <?php

                            echo wp_kses_post(
                                paginate_links(
                                    array(
                                        'base' =>
                                            jfa_photo_manager_url(
                                                $filters,
                                                array(
                                                    'paged' =>
                                                        '%#%',
                                                )
                                            ),

                                        'format' =>
                                            '',

                                        'current' =>
                                            max(
                                                1,
                                                $filters[
                                                    'paged'
                                                ]
                                            ),

                                        'total' =>
                                            $query->
                                                max_num_pages,

                                        'type' =>
                                            'list',
                                    )
                                )
                            );

                            ?>

                        </div>

                    <?php endif; ?>


                <?php else : ?>

                    <div
                        class="
                            notice
                            notice-info
                            inline
                            jfa-photo-manager-empty
                        "
                    >
                        <p>
                            <?php
                            esc_html_e(
                                'No photographs match the selected filters.',
                                'family-archive'
                            );
                            ?>
                        </p>
                    </div>

                <?php endif; ?>


                <?php
                wp_reset_postdata();
                ?>

            </main>

        </div>


        <?php
        jfa_photo_manager_quick_edit_dialog(
            $people,
            $folders,
            $filters
        );
        ?>

    </div>
    <?php
}
