<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * PHOTO FOLDERS
 * =========================================================
 *
 * Mappar är en administrativ arbetsstruktur.
 *
 * De flyttar inte bildfilen och påverkar inte vilka album
 * eller personsidor fotografiet visas i.
 */


/**
 * Registrera en intern hierarkisk taxonomi för fotomappar.
 */
function jfa_register_photo_folder_taxonomy() {

    register_taxonomy(
        'jfa_photo_folder',
        array(
            'jfa_photo',
        ),
        array(
            'labels' =>
                array(
                    'name' =>
                        __(
                            'Photo folders',
                            'family-archive'
                        ),

                    'singular_name' =>
                        __(
                            'Photo folder',
                            'family-archive'
                        ),
                ),

            'public'             => false,
            'publicly_queryable' => false,
            'show_ui'            => false,
            'show_admin_column'  => false,
            'show_in_rest'       => false,
            'hierarchical'       => true,
            'rewrite'            => false,
            'query_var'          => false,
        )
    );
}

add_action(
    'init',
    'jfa_register_photo_folder_taxonomy',
    11
);


/**
 * Hämta fotografiets enda administrativa mapp.
 *
 * 0 betyder Osorterat.
 */
function jfa_get_photo_folder_id(
    $photo_id
) {

    $photo_id =
        absint(
            $photo_id
        );


    if (
        ! $photo_id
        || get_post_type(
            $photo_id
        ) !== 'jfa_photo'
    ) {
        return 0;
    }


    $term_ids =
        wp_get_object_terms(
            $photo_id,
            'jfa_photo_folder',
            array(
                'fields' =>
                    'ids',
            )
        );


    if (
        is_wp_error(
            $term_ids
        )
        || ! $term_ids
    ) {
        return 0;
    }


    return absint(
        $term_ids[0]
    );
}


/**
 * Sätt fotografiets administrativa mapp.
 *
 * Ett fotografi har högst en mapp.
 *
 * @return array|WP_Error
 */
function jfa_set_photo_folder(
    $photo_id,
    $folder_id
) {

    $photo_id =
        absint(
            $photo_id
        );

    $folder_id =
        absint(
            $folder_id
        );


    if (
        ! $photo_id
        || get_post_type(
            $photo_id
        ) !== 'jfa_photo'
    ) {
        return new WP_Error(
            'jfa_invalid_photo_for_folder',
            __(
                'The photograph could not be found.',
                'family-archive'
            )
        );
    }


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
                'jfa_invalid_photo_folder',
                __(
                    'The photo folder could not be found.',
                    'family-archive'
                )
            );
        }


        return wp_set_object_terms(
            $photo_id,
            array(
                $folder_id,
            ),
            'jfa_photo_folder',
            false
        );
    }


    return wp_set_object_terms(
        $photo_id,
        array(),
        'jfa_photo_folder',
        false
    );
}


/**
 * Alla mappar för administrativa väljare.
 */
function jfa_get_photo_folders() {

    $terms =
        get_terms(
            array(
                'taxonomy'   =>
                    'jfa_photo_folder',

                'hide_empty' =>
                    false,

                'orderby'    =>
                    'name',

                'order'      =>
                    'ASC',
            )
        );


    return is_wp_error(
        $terms
    )
        ? array()
        : $terms;
}


/**
 * Mappväljare på den vanliga fotoeditorn.
 */
function jfa_photo_folder_add_meta_box() {

    add_meta_box(
        'jfa_photo_folder',
        __(
            'Archive folder',
            'family-archive'
        ),
        'jfa_photo_folder_box',
        'jfa_photo',
        'side',
        'default'
    );
}

add_action(
    'add_meta_boxes_jfa_photo',
    'jfa_photo_folder_add_meta_box'
);


function jfa_photo_folder_box(
    $post
) {

    wp_nonce_field(
        'jfa_save_photo_folder',
        'jfa_photo_folder_nonce'
    );


    $selected =
        jfa_get_photo_folder_id(
            $post->ID
        );


    echo '<p class="description">';

    esc_html_e(
        'Folders organize the archive for administrators. They do not change albums or move the image file.',
        'family-archive'
    );

    echo '</p>';


    wp_dropdown_categories(
        array(
            'taxonomy'          =>
                'jfa_photo_folder',

            'hide_empty'        =>
                false,

            'hierarchical'      =>
                true,

            'name'              =>
                'jfa_photo_folder',

            'id'                =>
                'jfa_photo_folder',

            'class'             =>
                'widefat',

            'selected'          =>
                $selected,

            'show_option_none'  =>
                __(
                    'Unsorted',
                    'family-archive'
                ),

            'option_none_value' =>
                '0',
        )
    );
}


/**
 * Spara mappval från fotoeditorn.
 */
function jfa_save_photo_folder(
    $post_id
) {

    if (
        ! isset(
            $_POST[
                'jfa_photo_folder_nonce'
            ]
        )
        || ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST[
                        'jfa_photo_folder_nonce'
                    ]
                )
            ),
            'jfa_save_photo_folder'
        )
    ) {
        return;
    }


    if (
        defined(
            'DOING_AUTOSAVE'
        )
        && DOING_AUTOSAVE
    ) {
        return;
    }


    if (
        get_post_type(
            $post_id
        ) !== 'jfa_photo'
        || ! current_user_can(
            'edit_post',
            $post_id
        )
    ) {
        return;
    }


    $folder_id =
        isset(
            $_POST[
                'jfa_photo_folder'
            ]
        )
            ? absint(
                $_POST[
                    'jfa_photo_folder'
                ]
            )
            : 0;


    jfa_set_photo_folder(
        $post_id,
        $folder_id
    );
}

add_action(
    'save_post_jfa_photo',
    'jfa_save_photo_folder',
    20
);
