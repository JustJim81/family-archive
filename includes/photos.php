<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * Registrera posttypen Fotografier.
 */
function jfa_register_photo_post_type() {

    $labels = array(
        'name'               => __( 'Photos', 'family-archive' ),
        'singular_name'      => __( 'Photo', 'family-archive' ),
        'menu_name'          => __( 'Photos', 'family-archive' ),
        'name_admin_bar'     => __( 'Photo', 'family-archive' ),
        'add_new'            => __( 'Add photo', 'family-archive' ),
        'add_new_item'       => __( 'Add photo', 'family-archive' ),
        'new_item'           => __( 'New photo', 'family-archive' ),
        'edit_item'          => __( 'Edit photo', 'family-archive' ),
        'view_item'          => __( 'View photo', 'family-archive' ),
        'all_items'          => __( 'All photos', 'family-archive' ),
        'search_items'       => __( 'Search photos', 'family-archive' ),
        'not_found'          => __( 'No photos found', 'family-archive' ),
        'not_found_in_trash' => __( 'No photos found in Trash', 'family-archive' ),
    );

    register_post_type(
        'jfa_photo',
        array(
            'labels'       => $labels,
            'public'       => true,
            'show_ui'      => true,
            'show_in_menu' => true,

            /*
             * Vi använder klassiska redigeraren även här.
             * Den passar våra strukturerade metadatafält bättre.
             */
            'show_in_rest' => false,

            'menu_icon' => 'dashicons-format-image',

            'supports' => array(
                'title',
                'editor',
                'thumbnail',
            ),

            'has_archive' => true,

            'rewrite' => array(
                'slug'       => jfa_get_content_slug( 'photo' ),
                'with_front' => false,
            ),
        )
    );
}

add_action(
    'init',
    'jfa_register_photo_post_type'
);


/**
 * Metaboxar för fotografiet.
 */
function jfa_photo_add_meta_boxes() {

    add_meta_box(
        'jfa_photo_details',
        __( 'Photo information', 'family-archive' ),
        'jfa_photo_details_box',
        'jfa_photo',
        'normal',
        'high'
    );

    add_meta_box(
        'jfa_photo_people',
        __( 'People in the photo', 'family-archive' ),
        'jfa_photo_people_box',
        'jfa_photo',
        'normal',
        'default'
    );

    add_meta_box(
        'jfa_photo_related_people',
        __( 'Related people', 'family-archive' ),
        'jfa_photo_related_people_box',
        'jfa_photo',
        'normal',
        'default'
    );
}

add_action(
    'add_meta_boxes',
    'jfa_photo_add_meta_boxes'
);


/**
 * Datum, plats och källa.
 */
function jfa_photo_details_box( $post ) {

    wp_nonce_field(
        'jfa_save_photo_meta',
        'jfa_photo_nonce'
    );

    $date = get_post_meta(
        $post->ID,
        '_jfa_photo_date',
        true
    );

    $place = get_post_meta(
        $post->ID,
        '_jfa_photo_place',
        true
    );

    $source = get_post_meta(
        $post->ID,
        '_jfa_photo_source',
        true
    );

    ?>

    <p>
        <label for="jfa_photo_date">
            <strong>
                <?php esc_html_e( 'Date / time period', 'family-archive' ); ?>
            </strong>
        </label>
        <br>

        <input
            type="text"
            id="jfa_photo_date"
            name="jfa_photo_date"
            value="<?php echo esc_attr( $date ); ?>"
            class="widefat"
            placeholder="<?php
                echo esc_attr__(
                    'Example: summer 1958 or around 1935',
                    'family-archive'
                );
            ?>"
        >
    </p>

    <p>
        <label for="jfa_photo_place">
            <strong>
                <?php esc_html_e( 'Place', 'family-archive' ); ?>
            </strong>
        </label>
        <br>

        <input
            type="text"
            id="jfa_photo_place"
            name="jfa_photo_place"
            value="<?php echo esc_attr( $place ); ?>"
            class="widefat"
            placeholder="<?php
                echo esc_attr__(
                    'Example: Växjö',
                    'family-archive'
                );
            ?>"
        >
    </p>

    <p>
        <label for="jfa_photo_source">
            <strong>
                <?php esc_html_e( 'Source / provenance', 'family-archive' ); ?>
            </strong>
        </label>
        <br>

        <input
            type="text"
            id="jfa_photo_source"
            name="jfa_photo_source"
            value="<?php echo esc_attr( $source ); ?>"
            class="widefat"
            placeholder="<?php
                echo esc_attr__(
                    'Example: Anna-Karin’s photo album',
                    'family-archive'
                );
            ?>"
        >
    </p>

    <?php
}


/**
 * Koppling till personer.
 */
function jfa_photo_people_box( $post ) {

    $selected = get_post_meta(
        $post->ID,
        '_jfa_photo_people',
        true
    );

    if ( ! is_array( $selected ) ) {
        $selected = array();
    }

    $selected = array_map(
        'absint',
        $selected
    );

    $people = get_posts(
        array(
            'post_type'      => 'jfa_person',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        )
    );

    if ( ! $people ) {
        echo '<p>';
        esc_html_e(
            'No person profiles exist yet.',
            'family-archive'
        );
        echo '</p>';
        return;
    }

    echo '<p class="description">';
    esc_html_e(
        'Select all people who have been reliably identified in the photo.',
        'family-archive'
    );
    echo '</p>';

    ?>
    <input
        type="search"
        class="widefat"
        style="margin-bottom:8px;"
        placeholder="<?php
            echo esc_attr__(
                'Search people',
                'family-archive'
            );
        ?>"
        autocomplete="off"
        data-jfa-core-person-search
    >

    <div
        style="max-height:350px; overflow:auto;"
        data-jfa-core-person-list
    >
    <?php

    foreach ( $people as $person ) {

        $checked = in_array(
            (int) $person->ID,
            $selected,
            true
        );

        ?>

        <label
            style="display:block; padding:4px 0;"
            data-jfa-core-person-option
            data-person-name="<?php
                echo esc_attr(
                    $person->post_title
                );
            ?>"
        >

            <input
                type="checkbox"
                name="jfa_photo_people[]"
                value="<?php echo esc_attr( $person->ID ); ?>"
                <?php checked( $checked ); ?>
            >

            <?php echo esc_html( $person->post_title ); ?>

        </label>

        <?php
    }

    ?>
    </div>
    <?php
}



/**
 * Personer som materialet är relaterat till utan att
 * personerna behöver vara avbildade.
 */
function jfa_photo_related_people_box( $post ) {

    $selected = get_post_meta(
        $post->ID,
        '_jfa_photo_related_people',
        true
    );

    if ( ! is_array( $selected ) ) {
        $selected = array();
    }

    $selected = array_map(
        'absint',
        $selected
    );

    $people = get_posts(
        array(
            'post_type'      => 'jfa_person',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        )
    );

    if ( ! $people ) {
        echo '<p>';
        esc_html_e(
            'No person profiles exist yet.',
            'family-archive'
        );
        echo '</p>';
        return;
    }

    echo '<p class="description">';
    esc_html_e(
        'Select people connected to the photo without saying that they are pictured in it.',
        'family-archive'
    );
    echo '</p>';

    ?>
    <input
        type="search"
        class="widefat"
        style="margin-bottom:8px;"
        placeholder="<?php
            echo esc_attr__(
                'Search people',
                'family-archive'
            );
        ?>"
        autocomplete="off"
        data-jfa-core-person-search
    >

    <div
        style="max-height:350px; overflow:auto;"
        data-jfa-core-person-list
    >
    <?php

    foreach ( $people as $person ) {

        $checked = in_array(
            (int) $person->ID,
            $selected,
            true
        );

        ?>

        <label
            style="display:block; padding:4px 0;"
            data-jfa-core-person-option
            data-person-name="<?php
                echo esc_attr(
                    $person->post_title
                );
            ?>"
        >

            <input
                type="checkbox"
                name="jfa_photo_related_people[]"
                value="<?php echo esc_attr( $person->ID ); ?>"
                <?php checked( $checked ); ?>
            >

            <?php echo esc_html( $person->post_title ); ?>

        </label>

        <?php
    }

    ?>
    </div>
    <?php
}


/**
 * Uppdatera fotografiets arkivmetadata.
 *
 * Används både av den vanliga fotoeditorn och Photo Manager.
 *
 * Endast nycklar som finns i $data ändras.
 *
 * @return true|WP_Error
 */
function jfa_update_photo_archive_meta(
    $post_id,
    $data
) {

    $post_id =
        absint(
            $post_id
        );


    if (
        ! $post_id
        || get_post_type(
            $post_id
        ) !== 'jfa_photo'
    ) {
        return new WP_Error(
            'jfa_invalid_photo_meta_target',
            __(
                'The photograph could not be found.',
                'family-archive'
            )
        );
    }


    if (
        array_key_exists(
            'date',
            $data
        )
    ) {
        update_post_meta(
            $post_id,
            '_jfa_photo_date',
            sanitize_text_field(
                (string) $data[
                    'date'
                ]
            )
        );
    }


    if (
        array_key_exists(
            'place',
            $data
        )
    ) {
        update_post_meta(
            $post_id,
            '_jfa_photo_place',
            sanitize_text_field(
                (string) $data[
                    'place'
                ]
            )
        );
    }


    if (
        array_key_exists(
            'source',
            $data
        )
    ) {
        update_post_meta(
            $post_id,
            '_jfa_photo_source',
            sanitize_text_field(
                (string) $data[
                    'source'
                ]
            )
        );
    }


    if (
        array_key_exists(
            'people',
            $data
        )
    ) {

        $people =
            function_exists(
                'jfa_normalize_photo_people'
            )
                ? jfa_normalize_photo_people(
                    (array) $data[
                        'people'
                    ]
                )
                : array_values(
                    array_unique(
                        array_filter(
                            array_map(
                                'absint',
                                (array) $data[
                                    'people'
                                ]
                            )
                        )
                    )
                );


        update_post_meta(
            $post_id,
            '_jfa_photo_people',
            $people
        );
    }


    if (
        array_key_exists(
            'related_people',
            $data
        )
    ) {

        $related_people =
            function_exists(
                'jfa_normalize_photo_people'
            )
                ? jfa_normalize_photo_people(
                    (array) $data[
                        'related_people'
                    ]
                )
                : array_values(
                    array_unique(
                        array_filter(
                            array_map(
                                'absint',
                                (array) $data[
                                    'related_people'
                                ]
                            )
                        )
                    )
                );


        update_post_meta(
            $post_id,
            '_jfa_photo_related_people',
            $related_people
        );
    }


    return true;
}


/**
 * Spara metadata.
 */
function jfa_save_photo_meta( $post_id ) {

    if (
        ! isset( $_POST['jfa_photo_nonce'] )
        || ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST['jfa_photo_nonce']
                )
            ),
            'jfa_save_photo_meta'
        )
    ) {
        return;
    }

    if (
        defined( 'DOING_AUTOSAVE' )
        && DOING_AUTOSAVE
    ) {
        return;
    }

    if (
        get_post_type( $post_id ) !== 'jfa_photo'
        || ! current_user_can(
            'edit_post',
            $post_id
        )
    ) {
        return;
    }

    $data =
        array(
            'people' =>
                isset(
                    $_POST[
                        'jfa_photo_people'
                    ]
                )
                    ? (array) $_POST[
                        'jfa_photo_people'
                    ]
                    : array(),

            'related_people' =>
                isset(
                    $_POST[
                        'jfa_photo_related_people'
                    ]
                )
                    ? (array) $_POST[
                        'jfa_photo_related_people'
                    ]
                    : array(),
        );


    if (
        isset(
            $_POST[
                'jfa_photo_date'
            ]
        )
    ) {
        $data[
            'date'
        ] =
            wp_unslash(
                $_POST[
                    'jfa_photo_date'
                ]
            );
    }


    if (
        isset(
            $_POST[
                'jfa_photo_place'
            ]
        )
    ) {
        $data[
            'place'
        ] =
            wp_unslash(
                $_POST[
                    'jfa_photo_place'
                ]
            );
    }


    if (
        isset(
            $_POST[
                'jfa_photo_source'
            ]
        )
    ) {
        $data[
            'source'
        ] =
            wp_unslash(
                $_POST[
                    'jfa_photo_source'
                ]
            );
    }


    jfa_update_photo_archive_meta(
        $post_id,
        $data
    );
}

add_action(
    'save_post_jfa_photo',
    'jfa_save_photo_meta'
);


/**
 * Search helper for long person checkbox lists.
 */
function jfa_photo_core_person_search_admin_assets( $hook ) {

    $screen =
        get_current_screen();

    if (
        ! $screen
        || $screen->post_type !== 'jfa_photo'
        || ! in_array(
            $hook,
            array(
                'post.php',
                'post-new.php',
            ),
            true
        )
    ) {
        return;
    }

    $script_path =
        plugin_dir_path( __FILE__ )
        . '../assets/js/core-person-search-admin.js';

    wp_enqueue_script(
        'jfa-core-person-search-admin',
        plugins_url(
            '../assets/js/core-person-search-admin.js',
            __FILE__
        ),
        array(),
        file_exists( $script_path )
            ? (string) filemtime(
                $script_path
            )
            : JFA_VERSION,
        true
    );
}

add_action(
    'admin_enqueue_scripts',
    'jfa_photo_core_person_search_admin_assets'
);
