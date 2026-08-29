<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * Registrera posttypen Arkivobjekt.
 */
function jfa_register_archive_post_type() {

    $labels = array(
        'name'               => __( 'Archive items', 'family-archive' ),
        'singular_name'      => __( 'Archive item', 'family-archive' ),
        'menu_name'          => __( 'Archive', 'family-archive' ),
        'name_admin_bar'     => __( 'Archive item', 'family-archive' ),
        'add_new'            => __( 'Add archive item', 'family-archive' ),
        'add_new_item'       => __( 'Add archive item', 'family-archive' ),
        'new_item'           => __( 'New archive item', 'family-archive' ),
        'edit_item'          => __( 'Edit archive item', 'family-archive' ),
        'view_item'          => __( 'View archive item', 'family-archive' ),
        'all_items'          => __( 'All archive items', 'family-archive' ),
        'search_items'       => __( 'Search archive items', 'family-archive' ),
        'not_found'          => __( 'No archive items found', 'family-archive' ),
        'not_found_in_trash' => __( 'No archive items found in Trash', 'family-archive' ),
    );

    register_post_type(
        'jfa_archive',
        array(
            'labels'       => $labels,
            'public'       => true,
            'show_ui'      => true,
            'show_in_menu' => true,
            'show_in_rest' => false,
            'menu_icon'    => 'dashicons-archive',

            'supports' => array(
                'title',
                'editor',
                'thumbnail',
            ),

            'has_archive' => true,

            'rewrite' => array(
                'slug'       => jfa_get_content_slug( 'document' ),
                'with_front' => false,
            ),
        )
    );
}

add_action(
    'init',
    'jfa_register_archive_post_type'
);


/**
 * Dokumenttyper.
 */
function jfa_register_archive_taxonomy() {

    $labels = array(
        'name'          => __( 'Document types', 'family-archive' ),
        'singular_name' => __( 'Document type', 'family-archive' ),
        'search_items'  => __( 'Search document types', 'family-archive' ),
        'all_items'     => __( 'All document types', 'family-archive' ),
        'edit_item'     => __( 'Edit document type', 'family-archive' ),
        'update_item'   => __( 'Update document type', 'family-archive' ),
        'add_new_item'  => __( 'Add document type', 'family-archive' ),
        'new_item_name' => __( 'Document type name', 'family-archive' ),
        'menu_name'     => __( 'Document types', 'family-archive' ),
    );

    register_taxonomy(
        'jfa_document_type',
        array( 'jfa_archive' ),
        array(
            'labels'            => $labels,
            'public'            => true,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_rest'      => true,
            'hierarchical'      => true,

            'rewrite' => array(
                'slug' => jfa_get_content_slug( 'document_type' ),
            ),
        )
    );
}

add_action(
    'init',
    'jfa_register_archive_taxonomy'
);


/**
 * Metaboxar.
 */
function jfa_archive_add_meta_boxes() {

    add_meta_box(
        'jfa_archive_details',
        __( 'Archive information', 'family-archive' ),
        'jfa_archive_details_box',
        'jfa_archive',
        'normal',
        'high'
    );

    add_meta_box(
        'jfa_archive_people',
        __( 'Related people', 'family-archive' ),
        'jfa_archive_people_box',
        'jfa_archive',
        'normal',
        'default'
    );

    add_meta_box(
        'jfa_archive_files',
        __( 'Document files / parts', 'family-archive' ),
        'jfa_archive_files_box',
        'jfa_archive',
        'normal',
        'default'
    );
}

add_action(
    'add_meta_boxes',
    'jfa_archive_add_meta_boxes'
);


/**
 * Arkivinformation.
 */
function jfa_archive_details_box( $post ) {

    wp_nonce_field(
        'jfa_save_archive_meta',
        'jfa_archive_nonce'
    );

    $date = get_post_meta(
        $post->ID,
        '_jfa_archive_date',
        true
    );

    $place = get_post_meta(
        $post->ID,
        '_jfa_archive_place',
        true
    );

    $source = get_post_meta(
        $post->ID,
        '_jfa_archive_source',
        true
    );

    ?>

    <p>
        <label for="jfa_archive_date">
            <strong>
                <?php esc_html_e( 'Date / time period', 'family-archive' ); ?>
            </strong>
        </label>
        <br>

        <input
            type="text"
            id="jfa_archive_date"
            name="jfa_archive_date"
            value="<?php echo esc_attr( $date ); ?>"
            class="widefat"
            placeholder="<?php
                echo esc_attr__(
                    'Example: January 1996 or 1947–1952',
                    'family-archive'
                );
            ?>"
        >
    </p>

    <p>
        <label for="jfa_archive_place">
            <strong>
                <?php esc_html_e( 'Place', 'family-archive' ); ?>
            </strong>
        </label>
        <br>

        <input
            type="text"
            id="jfa_archive_place"
            name="jfa_archive_place"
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
        <label for="jfa_archive_source">
            <strong>
                <?php esc_html_e( 'Source / provenance', 'family-archive' ); ?>
            </strong>
        </label>
        <br>

        <input
            type="text"
            id="jfa_archive_source"
            name="jfa_archive_source"
            value="<?php echo esc_attr( $source ); ?>"
            class="widefat"
            placeholder="<?php
                echo esc_attr__(
                    'Example: Växjö City Archives',
                    'family-archive'
                );
            ?>"
        >
    </p>



    <?php

    jfa_render_material_provenance_admin_fields(
        $post->ID,
        'jfa_archive'
    );

    ?>


    <?php
}


/**
 * Kopplade personer.
 */
function jfa_archive_people_box( $post ) {

    $selected = get_post_meta(
        $post->ID,
        '_jfa_archive_people',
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
        'Select people this material is connected to.',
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
                name="jfa_archive_people[]"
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
 * Hämta arkivobjektets kanoniska ordnade dokumentfiler.
 *
 * Den här läshjälparen är avsedd för normal visning och
 * leverans. Document Managers integritetskontroll läser
 * fortfarande rå metadata separat så att exempelvis
 * duplicerade referenser kan upptäckas.
 */
function jfa_get_archive_files( $archive_id ) {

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
        return array();
    }

    $files =
        get_post_meta(
            $archive_id,
            '_jfa_archive_files',
            true
        );

    if ( ! is_array( $files ) ) {
        return array();
    }

    return array_values(
        array_unique(
            array_filter(
                array_map(
                    'absint',
                    $files
                )
            )
        )
    );
}


/**
 * Hämta attachment-ID om arkivobjektet består av
 * exakt en PDF-fil.
 *
 * PDF:ens interna sidantal påverkar inte dokumentets
 * fil-/delmodell: en PDF-fil är fortfarande en del.
 */
function jfa_get_archive_single_pdf_attachment_id(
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
        return 0;
    }

    $files =
        jfa_get_archive_files(
            $archive_id
        );

    if ( count( $files ) !== 1 ) {
        return 0;
    }

    $attachment_id =
        absint(
            $files[0]
        );

    $attachment =
        get_post(
            $attachment_id
        );

    if (
        ! $attachment
        || $attachment->post_type !== 'attachment'
        || absint(
            $attachment->post_parent
        ) !== $archive_id
    ) {
        return 0;
    }

    if (
        get_post_mime_type(
            $attachment_id
        ) !== 'application/pdf'
    ) {
        return 0;
    }

    return $attachment_id;
}


/**
 * Hämta delbeskrivningar.
 */
function jfa_get_archive_file_captions( $post_id ) {

    $captions = get_post_meta(
        $post_id,
        '_jfa_archive_file_captions',
        true
    );

    if ( ! is_array( $captions ) ) {
        return array();
    }

    return $captions;
}


/**
 * Filtyper som får lagras som dokument-/arkivmaterial.
 *
 * Policyn delas av administrativ dokumentimport och
 * släktingars bidrag så samma materialtyper accepteras.
 */
function jfa_archive_allowed_upload_mimes() {

    return array(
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
        'pdf' =>
            'application/pdf',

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
         * Rörligt arkivmaterial.
         */
        'mp4|m4v' =>
            'video/mp4',

        'mov|qt' =>
            'video/quicktime',
    );
}


/**
 * Uppdatera kanonisk metadata för ett arkivobjekt.
 *
 * Endast nycklar som uttryckligen skickas in ändras.
 *
 * @param int   $post_id Arkivobjektets post-ID.
 * @param array $data    date, place, source och/eller people.
 * @return true|WP_Error
 */
function jfa_update_archive_meta(
    $post_id,
    $data
) {

    $post_id = absint(
        $post_id
    );

    if (
        ! $post_id
        || get_post_type(
            $post_id
        ) !== 'jfa_archive'
    ) {
        return new WP_Error(
            'jfa_archive_invalid',
            __(
                'The archive item could not be found.',
                'family-archive'
            )
        );
    }

    if ( ! is_array( $data ) ) {
        return new WP_Error(
            'jfa_archive_invalid_meta',
            __(
                'The archive information is invalid.',
                'family-archive'
            )
        );
    }

    $text_fields = array(
        'date'   => '_jfa_archive_date',
        'place'  => '_jfa_archive_place',
        'source' => '_jfa_archive_source',
    );

    foreach (
        $text_fields
        as $key => $meta_key
    ) {

        if (
            ! array_key_exists(
                $key,
                $data
            )
        ) {
            continue;
        }

        update_post_meta(
            $post_id,
            $meta_key,
            sanitize_text_field(
                (string) $data[ $key ]
            )
        );
    }

    if (
        array_key_exists(
            'people',
            $data
        )
    ) {

        $people = array_values(
            array_unique(
                array_filter(
                    array_map(
                        'absint',
                        (array) $data['people']
                    )
                )
            )
        );

        update_post_meta(
            $post_id,
            '_jfa_archive_people',
            $people
        );
    }

    return true;
}


/**
 * Uppdatera arkivobjektets kanoniska filsekvens.
 *
 * Normal användning tillåter bara attachments som redan
 * ägs av arkivobjektet. Kontrollerade flöden kan uttryckligen
 * tillåta andra parent-ID:n, exempelvis vid publicering av
 * ett granskat bidrag.
 *
 * Att ta bort en fil ur sekvensen raderar inte attachmentet.
 *
 * @param int        $post_id            Arkivobjektets ID.
 * @param array      $attachment_ids     Ordnad filsekvens.
 * @param array      $captions           Beskrivningar per attachment.
 * @param array|null $allowed_parent_ids Parent-ID:n som får överföras.
 * @return true|WP_Error
 */
function jfa_update_archive_files(
    $post_id,
    $attachment_ids,
    $captions = array(),
    $allowed_parent_ids = null
) {

    $post_id = absint(
        $post_id
    );

    if (
        ! $post_id
        || get_post_type(
            $post_id
        ) !== 'jfa_archive'
    ) {
        return new WP_Error(
            'jfa_archive_invalid',
            __(
                'The archive item could not be found.',
                'family-archive'
            )
        );
    }

    $attachment_ids = array_values(
        array_unique(
            array_filter(
                array_map(
                    'absint',
                    (array) $attachment_ids
                )
            )
        )
    );

    if ( ! is_array( $captions ) ) {
        $captions = array();
    }

    if ( $allowed_parent_ids === null ) {
        $allowed_parent_ids = array(
            $post_id,
        );
    }

    $allowed_parent_ids = array_values(
        array_unique(
            array_filter(
                array_map(
                    'absint',
                    (array) $allowed_parent_ids
                )
            )
        )
    );

    if (
        ! in_array(
            $post_id,
            $allowed_parent_ids,
            true
        )
    ) {
        $allowed_parent_ids[] = $post_id;
    }

    $original_parents = array();
    $normalized_captions = array();

    /*
     * Validera hela operationen innan något ändras.
     */
    foreach (
        $attachment_ids
        as $attachment_id
    ) {

        $attachment = get_post(
            $attachment_id
        );

        if (
            ! $attachment
            || $attachment->post_type !== 'attachment'
        ) {
            return new WP_Error(
                'jfa_archive_invalid_attachment',
                __(
                    'One of the document files could not be found.',
                    'family-archive'
                )
            );
        }

        $parent_id = absint(
            $attachment->post_parent
        );

        if (
            ! in_array(
                $parent_id,
                $allowed_parent_ids,
                true
            )
        ) {
            return new WP_Error(
                'jfa_archive_foreign_attachment',
                __(
                    'One of the document files belongs to another archive object.',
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
                'jfa_archive_attachment_not_private',
                __(
                    'One of the document files is not stored in protected storage.',
                    'family-archive'
                )
            );
        }

        $original_parents[
            $attachment_id
        ] = $parent_id;

        if (
            isset(
                $captions[
                    $attachment_id
                ]
            )
        ) {

            $caption = sanitize_text_field(
                (string) $captions[
                    $attachment_id
                ]
            );

            if ( $caption !== '' ) {
                $normalized_captions[
                    $attachment_id
                ] = $caption;
            }
        }
    }

    /*
     * Flytta bara attachments från parent-ID:n som
     * anroparen uttryckligen har godkänt.
     */
    $moved = array();

    foreach (
        $attachment_ids
        as $attachment_id
    ) {

        if (
            $original_parents[
                $attachment_id
            ] === $post_id
        ) {
            continue;
        }

        $result = wp_update_post(
            array(
                'ID'          => $attachment_id,
                'post_parent' => $post_id,
            ),
            true
        );

        if (
            is_wp_error(
                $result
            )
            || ! $result
        ) {

            foreach (
                array_reverse(
                    $moved
                )
                as $moved_id
            ) {

                wp_update_post(
                    array(
                        'ID' =>
                            $moved_id,

                        'post_parent' =>
                            $original_parents[
                                $moved_id
                            ],
                    )
                );
            }

            return is_wp_error(
                $result
            )
                ? $result
                : new WP_Error(
                    'jfa_archive_attachment_transfer_failed',
                    __(
                        'A document file could not be moved to the archive item.',
                        'family-archive'
                    )
                );
        }

        $moved[] = $attachment_id;
    }

    update_post_meta(
        $post_id,
        '_jfa_archive_files',
        $attachment_ids
    );

    update_post_meta(
        $post_id,
        '_jfa_archive_file_captions',
        $normalized_captions
    );

    return true;
}


/**
 * Rendera en filrad i admin.
 */
function jfa_archive_render_file_item(
    $attachment_id,
    $caption = ''
) {

    $attachment_id = absint(
        $attachment_id
    );

    if ( ! $attachment_id ) {
        return;
    }

    $attached_file = get_attached_file(
        $attachment_id
    );

    $filename = $attached_file
        ? basename( $attached_file )
        : sprintf(
            /* translators: %d: attachment ID. */
            __(
                'File #%d',
                'family-archive'
            ),
            $attachment_id
        );

    $mime = get_post_mime_type(
        $attachment_id
    );

    if ( ! $mime ) {
        $mime = __(
            'Unknown file type',
            'family-archive'
        );
    }

    $is_image =
        strpos(
            $mime,
            'image/'
        ) === 0;

    ?>

    <div
        class="jfa-file-item"
        data-id="<?php echo esc_attr( $attachment_id ); ?>"
    >

        <div
            class="jfa-file-handle"
            title="<?php
                echo esc_attr__(
                    'Drag to reorder',
                    'family-archive'
                );
            ?>"
        >
            <span class="dashicons dashicons-move"></span>
        </div>

        <div class="jfa-file-number">
            <span class="jfa-file-number-value"></span>
        </div>

        <input
            type="hidden"
            name="jfa_archive_files[]"
            value="<?php echo esc_attr( $attachment_id ); ?>"
        >

        <div class="jfa-file-preview">

            <?php if ( $is_image ) : ?>

                <img
                    src="<?php
                        echo esc_url(
                            jfa_private_media_url(
                                $attachment_id,
                                false,
                                'thumbnail'
                            )
                        );
                    ?>"
                    alt=""
                    loading="lazy"
                >

            <?php elseif ( $mime === 'application/pdf' ) : ?>

                <span
                    class="dashicons dashicons-pdf"
                    aria-hidden="true"
                ></span>

            <?php elseif (
                strpos(
                    $mime,
                    'video/'
                ) === 0
            ) : ?>

                <span
                    class="dashicons dashicons-video-alt3"
                    aria-hidden="true"
                ></span>

            <?php else : ?>

                <span
                    class="dashicons dashicons-media-document"
                    aria-hidden="true"
                ></span>

            <?php endif; ?>

        </div>

        <div class="jfa-file-info">

            <strong class="jfa-file-name">
                <?php echo esc_html( $filename ); ?>
            </strong>

            <div class="jfa-file-mime">
                <?php echo esc_html( $mime ); ?>
            </div>

            <label
                for="jfa_archive_caption_<?php
                    echo esc_attr( $attachment_id );
                ?>"
            >
                <strong>
                    <?php
                    esc_html_e(
                        'Part description',
                        'family-archive'
                    );
                    ?>
                </strong>
            </label>

            <input
                type="text"
                id="jfa_archive_caption_<?php
                    echo esc_attr( $attachment_id );
                ?>"
                name="jfa_archive_file_captions[<?php
                    echo esc_attr( $attachment_id );
                ?>]"
                value="<?php echo esc_attr( $caption ); ?>"
                class="widefat jfa-file-caption"
                placeholder="<?php
                    echo esc_attr__(
                        'Example: Front page, decision, attachment, or page 3',
                        'family-archive'
                    );
                ?>"
            >

        </div>

        <div class="jfa-file-actions">

            <button
                type="button"
                class="button-link-delete jfa-remove-file"
            >
                <?php
                esc_html_e(
                    'Remove',
                    'family-archive'
                );
                ?>
            </button>

        </div>

    </div>

    <?php
}


/**
 * Dokumentfiler / delar.
 */
function jfa_archive_files_box( $post ) {

    wp_nonce_field(
        'jfa_save_archive_files',
        'jfa_archive_files_nonce'
    );

    $files = get_post_meta(
        $post->ID,
        '_jfa_archive_files',
        true
    );

    if ( ! is_array( $files ) ) {
        $files = array();
    }

    $files = array_values(
        array_filter(
            array_map(
                'absint',
                $files
            )
        )
    );

    $captions = jfa_get_archive_file_captions(
        $post->ID
    );

    ?>

    <div id="jfa-archive-files-box">

        <p>
            <button
                type="button"
                class="button button-primary"
                id="jfa-add-archive-files"
            >
                <?php
                esc_html_e(
                    'Add files',
                    'family-archive'
                );
                ?>
            </button>
        </p>

        <p class="description">
            <?php
            esc_html_e(
                'Each file is one part of the document sequence. A PDF can contain several pages but still counts as one part. Drag the rows to change their order and optionally describe each part.',
                'family-archive'
            );
            ?>
        </p>

        <div id="jfa-archive-file-list">

            <?php foreach ( $files as $attachment_id ) : ?>

                <?php

                $caption = isset(
                    $captions[ $attachment_id ]
                )
                    ? $captions[ $attachment_id ]
                    : '';

                jfa_archive_render_file_item(
                    $attachment_id,
                    $caption
                );

                ?>

            <?php endforeach; ?>

        </div>

    </div>

    <?php
}


/**
 * Spara metadata och personkopplingar.
 */
function jfa_save_archive_meta( $post_id ) {

    if (
        ! isset( $_POST['jfa_archive_nonce'] )
        || ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST['jfa_archive_nonce']
                )
            ),
            'jfa_save_archive_meta'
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
        get_post_type( $post_id ) !== 'jfa_archive'
        || ! current_user_can(
            'edit_post',
            $post_id
        )
    ) {
        return;
    }

    $data = array(
        'people' =>
            isset(
                $_POST['jfa_archive_people']
            )
                ? (array) wp_unslash(
                    $_POST[
                        'jfa_archive_people'
                    ]
                )
                : array(),
    );

    if (
        isset(
            $_POST['jfa_archive_date']
        )
    ) {
        $data['date'] =
            wp_unslash(
                $_POST['jfa_archive_date']
            );
    }

    if (
        isset(
            $_POST['jfa_archive_place']
        )
    ) {
        $data['place'] =
            wp_unslash(
                $_POST['jfa_archive_place']
            );
    }

    if (
        isset(
            $_POST['jfa_archive_source']
        )
    ) {
        $data['source'] =
            wp_unslash(
                $_POST['jfa_archive_source']
            );
    }

    jfa_update_archive_meta(
        $post_id,
        $data
    );

    $provenance_result =
        jfa_update_material_provenance(
            $post_id,
            jfa_material_provenance_request_data(
                'jfa_archive'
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
    'save_post_jfa_archive',
    'jfa_save_archive_meta',
    10
);


/**
 * Search helper for long person checkbox lists.
 */
function jfa_archive_core_person_search_admin_assets( $hook ) {

    $screen =
        get_current_screen();

    if (
        ! $screen
        || $screen->post_type !== 'jfa_archive'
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
    'jfa_archive_core_person_search_admin_assets'
);


/**
 * Spara dokumentets filer, ordning och delbeskrivningar.
 */
function jfa_save_archive_files( $post_id ) {

    if (
        ! isset(
            $_POST['jfa_archive_files_nonce']
        )
        || ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST['jfa_archive_files_nonce']
                )
            ),
            'jfa_save_archive_files'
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
        get_post_type( $post_id ) !== 'jfa_archive'
        || ! current_user_can(
            'edit_post',
            $post_id
        )
    ) {
        return;
    }

    $ids =
        isset(
            $_POST['jfa_archive_files']
        )
            ? (array) wp_unslash(
                $_POST['jfa_archive_files']
            )
            : array();

    $captions =
        isset(
            $_POST[
                'jfa_archive_file_captions'
            ]
        )
            ? (array) wp_unslash(
                $_POST[
                    'jfa_archive_file_captions'
                ]
            )
            : array();

    jfa_update_archive_files(
        $post_id,
        $ids,
        $captions
    );
}

add_action(
    'save_post_jfa_archive',
    'jfa_save_archive_files',
    20
);


/**
 * Admin-JS/CSS.
 */
function jfa_archive_admin_assets( $hook ) {

    global $post_type;

    if ( $post_type !== 'jfa_archive' ) {
        return;
    }

    wp_enqueue_media();

    wp_enqueue_script(
        'jquery-ui-sortable'
    );

    $archive_admin_js_path =
        plugin_dir_path( __FILE__ )
        . '../assets/js/archive-admin.js';

    $archive_admin_css_path =
        plugin_dir_path( __FILE__ )
        . '../assets/css/archive-admin.css';


    wp_enqueue_script(
        'jfa-archive-admin',
        plugins_url(
            '../assets/js/archive-admin.js',
            __FILE__
        ),
        array(
            'jquery',
            'jquery-ui-sortable',
        ),
        file_exists( $archive_admin_js_path )
            ? (string) filemtime(
                $archive_admin_js_path
            )
            : JFA_VERSION,
        true
    );

    wp_localize_script(
        'jfa-archive-admin',
        'jfaArchiveAdmin',
        array(
            'strings' => array(
                'fileNumber' =>
                    __(
                        'File #%d',
                        'family-archive'
                    ),

                'unknownFileType' =>
                    __(
                        'Unknown file type',
                        'family-archive'
                    ),

                'dragToReorder' =>
                    __(
                        'Drag to reorder',
                        'family-archive'
                    ),

                'pageDescription' =>
                    __(
                        'Part description',
                        'family-archive'
                    ),

                'pageDescriptionPlaceholder' =>
                    __(
                        'Example: Front page, decision, attachment, or page 3',
                        'family-archive'
                    ),

                'remove' =>
                    __(
                        'Remove',
                        'family-archive'
                    ),

                'addFilesTitle' =>
                    __(
                        'Add files to document',
                        'family-archive'
                    ),

                'addSelectedFiles' =>
                    __(
                        'Add selected files',
                        'family-archive'
                    ),
            ),
        )
    );

    wp_enqueue_style(
        'jfa-archive-admin',
        plugins_url(
            '../assets/css/archive-admin.css',
            __FILE__
        ),
        array(),
        file_exists( $archive_admin_css_path )
            ? (string) filemtime(
                $archive_admin_css_path
            )
            : JFA_VERSION
    );
}

add_action(
    'admin_enqueue_scripts',
    'jfa_archive_admin_assets'
);
