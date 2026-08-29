<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * FOTOALBUM
 * =========================================================
 *
 * Ett album är ett sammanhang för många bilder.
 *
 * Albumordningen lagrar fortfarande attachment-ID:n för
 * kompatibilitet med befintlig viewer och mediaväljare.
 *
 * Varje attachment ska samtidigt ha ett kanoniskt
 * jfa_photo-objekt som äger metadata och personkopplingar.
 */


/**
 * Registrera posttypen Fotoalbum.
 */
function jfa_register_album_post_type() {

    $labels = array(
        'name'               => __( 'Photo albums', 'family-archive' ),
        'singular_name'      => __( 'Photo album', 'family-archive' ),
        'menu_name'          => __( 'Photo albums', 'family-archive' ),
        'name_admin_bar'     => __( 'Photo album', 'family-archive' ),
        'add_new'            => __( 'Add album', 'family-archive' ),
        'add_new_item'       => __( 'Add photo album', 'family-archive' ),
        'new_item'           => __( 'New photo album', 'family-archive' ),
        'edit_item'          => __( 'Edit photo album', 'family-archive' ),
        'view_item'          => __( 'View photo album', 'family-archive' ),
        'all_items'          => __( 'All photo albums', 'family-archive' ),
        'search_items'       => __( 'Search photo albums', 'family-archive' ),
        'not_found'          => __( 'No photo albums found', 'family-archive' ),
        'not_found_in_trash' => __( 'No photo albums found in Trash', 'family-archive' ),
    );

    register_post_type(
        'jfa_album',
        array(
            'labels'       => $labels,
            'public'       => true,
            'show_ui'      => true,
            'show_in_menu' => true,
            'show_in_rest' => false,

            'menu_icon' =>
                'dashicons-images-alt2',

            'supports' => array(
                'title',
                'editor',
                'thumbnail',
            ),

            'has_archive' => false,

            'rewrite' => array(
                'slug'       => jfa_get_content_slug( 'album' ),
                'with_front' => false,
            ),
        )
    );
}

add_action(
    'init',
    'jfa_register_album_post_type'
);


/**
 * =========================================================
 * ALBUMMETADATA
 * =========================================================
 */

function jfa_album_add_meta_boxes() {

    add_meta_box(
        'jfa_album_details',
        __( 'Album information', 'family-archive' ),
        'jfa_album_details_box',
        'jfa_album',
        'normal',
        'high'
    );
}

add_action(
    'add_meta_boxes',
    'jfa_album_add_meta_boxes'
);


function jfa_album_details_box( $post ) {

    wp_nonce_field(
        'jfa_save_album_meta',
        'jfa_album_nonce'
    );

    $date =
        get_post_meta(
            $post->ID,
            '_jfa_album_date',
            true
        );

    $place =
        get_post_meta(
            $post->ID,
            '_jfa_album_place',
            true
        );

    $source =
        get_post_meta(
            $post->ID,
            '_jfa_album_source',
            true
        );

    ?>

    <p>

        <label for="jfa_album_date">
            <strong>
                <?php
                esc_html_e(
                    'Date / time period',
                    'family-archive'
                );
                ?>
            </strong>
        </label>

        <br>

        <input
            type="text"
            id="jfa_album_date"
            name="jfa_album_date"
            value="<?php
                echo esc_attr(
                    $date
                );
            ?>"
            class="widefat"
            placeholder="<?php
                echo esc_attr__(
                    'Example: summer 1965',
                    'family-archive'
                );
            ?>"
        >

    </p>


    <p>

        <label for="jfa_album_place">
            <strong>
                <?php esc_html_e( 'Place', 'family-archive' ); ?>
            </strong>
        </label>

        <br>

        <input
            type="text"
            id="jfa_album_place"
            name="jfa_album_place"
            value="<?php
                echo esc_attr(
                    $place
                );
            ?>"
            class="widefat"
            placeholder="<?php
                echo esc_attr__(
                    'Example: Vienna, Austria',
                    'family-archive'
                );
            ?>"
        >

    </p>


    <p>

        <label for="jfa_album_source">
            <strong>
                <?php
                esc_html_e(
                    'Source / provenance',
                    'family-archive'
                );
                ?>
            </strong>
        </label>

        <br>

        <input
            type="text"
            id="jfa_album_source"
            name="jfa_album_source"
            value="<?php
                echo esc_attr(
                    $source
                );
            ?>"
            class="widefat"
            placeholder="<?php
                echo esc_attr__(
                    'Example: Slide box from Anna-Karin Borg',
                    'family-archive'
                );
            ?>"
        >

    </p>



    <?php

    jfa_render_material_provenance_admin_fields(
        $post->ID,
        'jfa_album'
    );

    ?>


    <?php
}


/**
 * Spara albuminformation.
 */
function jfa_save_album_meta( $post_id ) {

    if (
        ! isset(
            $_POST['jfa_album_nonce']
        )
        || ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST['jfa_album_nonce']
                )
            ),
            'jfa_save_album_meta'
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
        get_post_type(
            $post_id
        ) !== 'jfa_album'
        || ! current_user_can(
            'edit_post',
            $post_id
        )
    ) {
        return;
    }


    foreach (
        array(
            'date'   => '_jfa_album_date',
            'place'  => '_jfa_album_place',
            'source' => '_jfa_album_source',
        )
        as $field => $meta_key
    ) {

        $post_key =
            'jfa_album_' . $field;

        $value =
            isset(
                $_POST[ $post_key ]
            )
                ? sanitize_text_field(
                    wp_unslash(
                        $_POST[
                            $post_key
                        ]
                    )
                )
                : '';

        update_post_meta(
            $post_id,
            $meta_key,
            $value
        );
    }

    $provenance_result =
        jfa_update_material_provenance(
            $post_id,
            jfa_material_provenance_request_data(
                'jfa_album'
            )
        );


    if (
        is_wp_error(
            $provenance_result
        )
    ) {
        return;
    }

}

add_action(
    'save_post_jfa_album',
    'jfa_save_album_meta'
);


/**
 * =========================================================
 * ALBUMETS BILDER
 * =========================================================
 */


/**
 * Lägg till metabox för albuminnehåll.
 */
function jfa_album_add_images_meta_box() {

    add_meta_box(
        'jfa_album_images',
        __( 'Album contents', 'family-archive' ),
        'jfa_album_images_box',
        'jfa_album',
        'normal',
        'default'
    );
}

add_action(
    'add_meta_boxes',
    'jfa_album_add_images_meta_box'
);


/**
 * Rendera en befintlig albumbild.
 */
function jfa_album_render_image_item(
    $attachment_id
) {

    $attachment_id =
        absint(
            $attachment_id
        );

    if ( ! $attachment_id ) {
        return;
    }


    $mime =
        get_post_mime_type(
            $attachment_id
        );

    if (
        ! $mime
        || strpos(
            $mime,
            'image/'
        ) !== 0
    ) {
        return;
    }


    $file =
        get_attached_file(
            $attachment_id
        );

    $filename =
        $file
            ? basename( $file )
            : sprintf(
                /* translators: %d: attachment ID. */
                __(
                    'Image #%d',
                    'family-archive'
                ),
                $attachment_id
            );


    $preview =
        jfa_private_media_url(
            $attachment_id,
            false,
            'thumbnail'
        );


    $selected_people =
        jfa_get_photo_people_for_attachment(
            $attachment_id
        );


    $people =
        get_posts(
            array(
                'post_type'      => 'jfa_person',
                'post_status'    => 'publish',
                'posts_per_page' => -1,
                'orderby'        => 'title',
                'order'          => 'ASC',
            )
        );

    ?>

    <div
        class="jfa-album-image-item"
        data-id="<?php
            echo esc_attr(
                $attachment_id
            );
        ?>"
    >

        <div
            class="jfa-album-image-handle"
            title="<?php
                echo esc_attr__(
                    'Drag to reorder',
                    'family-archive'
                );
            ?>"
        >
            <span
                class="dashicons dashicons-move"
            ></span>
        </div>


        <div class="jfa-album-image-number">
            <span
                class="jfa-album-image-number-value"
            ></span>
        </div>


        <input
            type="hidden"
            name="jfa_album_images[]"
            value="<?php
                echo esc_attr(
                    $attachment_id
                );
            ?>"
        >


        <div class="jfa-album-image-preview">

            <img
                src="<?php
                    echo esc_url(
                        $preview
                    );
                ?>"
                alt=""
                loading="lazy"
            >

        </div>


        <div class="jfa-album-image-name">

            <?php
            echo esc_html(
                $filename
            );
            ?>

        </div>


        <?php if ( $people ) : ?>

            <details class="jfa-album-image-people">

                <summary>
                    <?php
                    esc_html_e(
                        'People in photo',
                        'family-archive'
                    );
                    ?>
                </summary>

                <div class="jfa-album-image-people-list">

                    <?php foreach (
                        $people
                        as $person
                    ) : ?>

                        <?php

                        if (
                            function_exists(
                                'jfa_is_person_profile_published'
                            )
                            && ! jfa_is_person_profile_published(
                                $person->ID
                            )
                        ) {
                            continue;
                        }

                        $checked =
                            in_array(
                                (int) $person->ID,
                                $selected_people,
                                true
                            );

                        ?>

                        <label>

                            <input
                                type="checkbox"
                                name="jfa_album_people[<?php
                                    echo esc_attr(
                                        $attachment_id
                                    );
                                ?>][]"
                                value="<?php
                                    echo esc_attr(
                                        $person->ID
                                    );
                                ?>"
                                <?php
                                checked(
                                    $checked
                                );
                                ?>
                            >

                            <?php
                            echo esc_html(
                                $person->post_title
                            );
                            ?>

                        </label>

                    <?php endforeach; ?>

                </div>

            </details>

        <?php endif; ?>


        <button
            type="button"
            class="
                button-link-delete
                jfa-remove-album-image
            "
        >
            <?php
            esc_html_e(
                'Remove from album',
                'family-archive'
            );
            ?>
        </button>

    </div>

    <?php
}


/**
 * Albumets bildlista.
 */
function jfa_album_images_box( $post ) {

    wp_nonce_field(
        'jfa_save_album_images',
        'jfa_album_images_nonce'
    );


    $images =
        get_post_meta(
            $post->ID,
            '_jfa_album_images',
            true
        );


    if ( ! is_array( $images ) ) {
        $images = array();
    }


    $images =
        array_values(
            array_filter(
                array_map(
                    'absint',
                    $images
                )
            )
        );

    ?>

    <p>

        <button
            type="button"
            class="button button-primary"
            id="jfa-add-album-images"
        >
            <?php
            esc_html_e(
                'Add images',
                'family-archive'
            );
            ?>
        </button>

    </p>


    <p class="description">
        <?php
        esc_html_e(
            'You can select multiple images at once. Drag the images to change their order. Removing an image here only removes it from the album; the original file is not deleted.',
            'family-archive'
        );
        ?>
    </p>


    <div id="jfa-album-image-list">

        <?php foreach (
            $images
            as $attachment_id
        ) : ?>

            <?php
            jfa_album_render_image_item(
                $attachment_id
            );
            ?>

        <?php endforeach; ?>

    </div>

    <?php
}


/**
 * Uppdatera albumets bildlista via den kanoniska fotomodellen.
 *
 * Ordningen i $attachment_ids bevaras. Ogiltiga eller publika
 * attachments hoppas över på samma sätt som albumeditorn gjort
 * tidigare. Inga bildfiler dupliceras.
 *
 * @return array|WP_Error Giltiga attachment-ID:n i sparad ordning.
 */
function jfa_update_album_images(
    $album_id,
    $attachment_ids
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
    ) {
        return new WP_Error(
            'jfa_invalid_album',
            __(
                'The album could not be found.',
                'family-archive'
            )
        );
    }


    $attachment_ids =
        array_values(
            array_unique(
                array_filter(
                    array_map(
                        'absint',
                        (array) $attachment_ids
                    )
                )
            )
        );


    $valid_ids =
        array();


    foreach (
        $attachment_ids
        as $attachment_id
    ) {

        $mime =
            get_post_mime_type(
                $attachment_id
            );


        if (
            ! $mime
            || strpos(
                $mime,
                'image/'
            ) !== 0
        ) {
            continue;
        }


        if (
            function_exists(
                'jfa_attachment_is_private'
            )
            && ! jfa_attachment_is_private(
                $attachment_id
            )
        ) {
            continue;
        }


        $legacy_people =
            get_post_meta(
                $attachment_id,
                '_jfa_album_people',
                true
            );


        $photo_id =
            jfa_ensure_photo_for_attachment(
                $attachment_id,
                array(
                    'people' =>
                        is_array(
                            $legacy_people
                        )
                            ? $legacy_people
                            : array(),
                )
            );


        if (
            is_wp_error(
                $photo_id
            )
        ) {
            return $photo_id;
        }


        $valid_ids[] =
            $attachment_id;
    }


    update_post_meta(
        $album_id,
        '_jfa_album_images',
        $valid_ids
    );


    if (
        $valid_ids
        && ! get_post_thumbnail_id(
            $album_id
        )
    ) {
        set_post_thumbnail(
            $album_id,
            $valid_ids[0]
        );
    }


    return $valid_ids;
}


/**
 * Spara albumets bildordning.
 */
function jfa_save_album_images(
    $post_id
) {

    if (
        ! isset(
            $_POST['jfa_album_images_nonce']
        )
        || ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST[
                        'jfa_album_images_nonce'
                    ]
                )
            ),
            'jfa_save_album_images'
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
        get_post_type(
            $post_id
        ) !== 'jfa_album'
        || ! current_user_can(
            'edit_post',
            $post_id
        )
    ) {
        return;
    }


    $ids =
        isset(
            $_POST['jfa_album_images']
        )
            ? (array) $_POST[
                'jfa_album_images'
            ]
            : array();


    $result =
        jfa_update_album_images(
            $post_id,
            $ids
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
            esc_html__(
                'The album could not be saved',
                'family-archive'
            ),
            array(
                'response' =>
                    500,
            )
        );
    }

}

add_action(
    'save_post_jfa_album',
    'jfa_save_album_images',
    20
);


/**
 * =========================================================
 * ADMIN-ASSETS
 * =========================================================
 */

function jfa_album_admin_assets( $hook ) {

    global $post_type;


    if ( $post_type !== 'jfa_album' ) {
        return;
    }


    wp_enqueue_media();

    wp_enqueue_script(
        'jquery-ui-sortable'
    );


    $album_admin_js_path =
        dirname( __DIR__ )
        . '/assets/js/album-admin.js';

    $album_admin_css_path =
        dirname( __DIR__ )
        . '/assets/css/album-admin.css';


    wp_enqueue_script(
        'jfa-album-admin',
        plugins_url(
            '../assets/js/album-admin.js',
            __FILE__
        ),
        array(
            'jquery',
            'jquery-ui-sortable',
        ),
        file_exists( $album_admin_js_path )
            ? (string) filemtime(
                $album_admin_js_path
            )
            : JFA_VERSION,
        true
    );


    /*
     * Publicerad personlista används av sökning,
     * nyss tillagda bilder och masshantering.
     */
    $people =
        get_posts(
            array(
                'post_type'      => 'jfa_person',
                'post_status'    => 'publish',
                'posts_per_page' => -1,
                'orderby'        => 'title',
                'order'          => 'ASC',
            )
        );


    $people_data =
        array();


    foreach (
        $people
        as $person
    ) {

        if (
            function_exists(
                'jfa_is_person_profile_published'
            )
            && ! jfa_is_person_profile_published(
                $person->ID
            )
        ) {
            continue;
        }


        $people_data[] =
            array(
                'id'   => (int) $person->ID,
                'name' => $person->post_title,
            );
    }


    wp_localize_script(
        'jfa-album-admin',
        'jfaAlbumAdmin',
        array(
            'people' => $people_data,

            'locale' =>
                str_replace(
                    '_',
                    '-',
                    get_locale()
                ),

            'strings' => array(
                'managePeople' =>
                    __(
                        'People in photo',
                        'family-archive'
                    ),

                'selectedPeopleZero' =>
                    __(
                        '· 0 selected',
                        'family-archive'
                    ),

                'selectedPeopleSingle' =>
                    __(
                        '· 1 selected',
                        'family-archive'
                    ),

                'selectedPeopleMultiple' =>
                    /* translators: %d: number of selected people. */
                    __(
                        '· %d selected',
                        'family-archive'
                    ),

                'searchPerson' =>
                    __(
                        'Search person',
                        'family-archive'
                    ),

                'searchPlaceholder' =>
                    __(
                        'Enter a name…',
                        'family-archive'
                    ),

                'selectedImageSingle' =>
                    __(
                        '1 image selected',
                        'family-archive'
                    ),

                'selectedImagesMultiple' =>
                    /* translators: %d: number of selected images. */
                    __(
                        '%d images selected',
                        'family-archive'
                    ),

                'noPeopleTagged' =>
                    __(
                        'No people in photo',
                        'family-archive'
                    ),

                'select' =>
                    __(
                        'Select',
                        'family-archive'
                    ),

                'image' =>
                    __(
                        'Image',
                        'family-archive'
                    ),

                'imageNumber' =>
                    __(
                        'Image #%d',
                        'family-archive'
                    ),

                'dragToReorder' =>
                    __(
                        'Drag to reorder',
                        'family-archive'
                    ),

                'removeFromAlbum' =>
                    __(
                        'Remove from album',
                        'family-archive'
                    ),

                'bulkActions' =>
                    __(
                        'Bulk actions',
                        'family-archive'
                    ),

                'selectAll' =>
                    __(
                        'Select all',
                        'family-archive'
                    ),

                'deselectAll' =>
                    __(
                        'Deselect all',
                        'family-archive'
                    ),

                'personExample' =>
                    __(
                        'Example: Karin',
                        'family-archive'
                    ),

                'person' =>
                    __(
                        'Person',
                        'family-archive'
                    ),

                'selectPerson' =>
                    __(
                        'Select person…',
                        'family-archive'
                    ),

                'noPersonMatches' =>
                    __(
                        'No person matches',
                        'family-archive'
                    ),

                'addToSelected' =>
                    __(
                        'Add to selected',
                        'family-archive'
                    ),

                'removeFromSelected' =>
                    __(
                        'Remove from selected',
                        'family-archive'
                    ),

                'saveHelp' =>
                    __(
                        'Changes are saved when you click Update for the album.',
                        'family-archive'
                    ),

                'addImagesTitle' =>
                    __(
                        'Add images to album',
                        'family-archive'
                    ),

                'addSelectedImages' =>
                    __(
                        'Add selected images',
                        'family-archive'
                    ),
            ),
        )
    );


    wp_enqueue_style(
        'jfa-album-admin',
        plugins_url(
            '../assets/css/album-admin.css',
            __FILE__
        ),
        array(),
        file_exists( $album_admin_css_path )
            ? (string) filemtime(
                $album_admin_css_path
            )
            : JFA_VERSION
    );
}

add_action(
    'admin_enqueue_scripts',
    'jfa_album_admin_assets'
);


/**
 * =========================================================
 * PERSONER PÅ ALBUMBILDER
 * =========================================================
 */

function jfa_save_album_image_people(
    $post_id
) {

    if (
        ! isset(
            $_POST['jfa_album_images_nonce']
        )
        || ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST[
                        'jfa_album_images_nonce'
                    ]
                )
            ),
            'jfa_save_album_images'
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
        get_post_type(
            $post_id
        ) !== 'jfa_album'
        || ! current_user_can(
            'edit_post',
            $post_id
        )
    ) {
        return;
    }


    $images =
        get_post_meta(
            $post_id,
            '_jfa_album_images',
            true
        );


    if ( ! is_array( $images ) ) {
        return;
    }


    $raw_people =
        isset(
            $_POST['jfa_album_people']
        )
            ? (array) $_POST[
                'jfa_album_people'
            ]
            : array();


    foreach (
        $images
        as $attachment_id
    ) {

        $attachment_id =
            absint(
                $attachment_id
            );

        if ( ! $attachment_id ) {
            continue;
        }


        $photo_id =
            jfa_ensure_photo_for_attachment(
                $attachment_id
            );


        if ( is_wp_error( $photo_id ) ) {
            continue;
        }


        $people =
            isset(
                $raw_people[
                    $attachment_id
                ]
            )
                ? array_values(
                    array_unique(
                        array_filter(
                            array_map(
                                'absint',
                                (array) $raw_people[
                                    $attachment_id
                                ]
                            )
                        )
                    )
                )
                : array();


        /*
         * POST-formuläret visar bara publicerade personer.
         *
         * Befintliga kopplingar till personer som senare
         * blivit opublicerade ska därför inte raderas bara för
         * att albumet sparas.
         */
        $published_people =
            jfa_filter_published_person_post_ids(
                $people
            );


        $relations =
            jfa_get_photo_person_relations(
                $photo_id
            );

        $existing_people =
            $relations[
                'pictured'
            ];


        $unpublished_existing =
            array();


        foreach (
            $existing_people
            as $existing_person_id
        ) {

            $existing_person_id =
                absint(
                    $existing_person_id
                );

            if ( ! $existing_person_id ) {
                continue;
            }

            if (
                get_post_type(
                    $existing_person_id
                ) !== 'jfa_person'
            ) {
                continue;
            }

            if (
                function_exists(
                    'jfa_is_person_profile_published'
                )
                && ! jfa_is_person_profile_published(
                    $existing_person_id
                )
            ) {
                $unpublished_existing[] =
                    $existing_person_id;
            }
        }


        $people =
            array_values(
                array_unique(
                    array_merge(
                        $unpublished_existing,
                        $published_people
                    )
                )
            );


        $relation_result =
            jfa_update_photo_person_relations(
                $photo_id,
                array(
                    'pictured' =>
                        $people,
                )
            );

        if (
            is_wp_error(
                $relation_result
            )
        ) {
            continue;
        }


        delete_post_meta(
            $attachment_id,
            '_jfa_album_people'
        );
    }
}

add_action(
    'save_post_jfa_album',
    'jfa_save_album_image_people',
    30
);
