<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Hitta det JFA-fotografi som använder ett attachment
 * som sin bildfil.
 *
 * @return int|WP_Error 0 om inget fotografi finns.
 */
function jfa_get_photo_id_for_attachment( $attachment_id ) {

    $attachment_id = absint( $attachment_id );

    if (
        ! $attachment_id
        || get_post_type( $attachment_id ) !== 'attachment'
    ) {
        return 0;
    }

    $photo_ids = get_posts(
        array(
            'post_type'      => 'jfa_photo',
            'post_status'    => array(
                'publish',
                'draft',
                'pending',
                'private',
                'future',
                'trash',
            ),
            'posts_per_page' => 2,
            'fields'         => 'ids',
            'meta_key'       => '_thumbnail_id',
            'meta_value'     => $attachment_id,
            'orderby'        => 'ID',
            'order'          => 'ASC',
        )
    );

    if ( ! $photo_ids ) {
        return 0;
    }

    if ( count( $photo_ids ) > 1 ) {
        return new WP_Error(
            'jfa_duplicate_photo_attachment',
            sprintf(
                /* translators: %d: WordPress attachment ID. */
            __(
                    'Attachment %d is linked to more than one photograph.',
                    'family-archive'
                ),
                $attachment_id
            )
        );
    }

    return absint( $photo_ids[0] );
}


/**
 * Normalisera person-ID:n utan att tyst kasta bort
 * profiler som tillfälligt är opublicerade.
 */
function jfa_normalize_photo_people( $people ) {

    $result = array();

    foreach ( (array) $people as $person_id ) {

        $person_id = absint( $person_id );

        if (
            ! $person_id
            || get_post_type( $person_id ) !== 'jfa_person'
        ) {
            continue;
        }

        $result[] = $person_id;
    }

    return array_values(
        array_unique( $result )
    );
}



/**
 * Hämta fotografiets kanoniska personrelationer.
 *
 * pictured:
 * Personen är faktiskt avbildad.
 *
 * related:
 * Personen har anknytning till fotografiet men är inte
 * avbildad.
 *
 * Om äldre data råkar innehålla samma person i båda
 * relationerna har pictured alltid företräde.
 */
function jfa_get_photo_person_relations( $photo_id ) {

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
        return array(
            'pictured' =>
                array(),

            'related' =>
                array(),
        );
    }


    $pictured =
        get_post_meta(
            $photo_id,
            '_jfa_photo_people',
            true
        );

    $related =
        get_post_meta(
            $photo_id,
            '_jfa_photo_related_people',
            true
        );


    $pictured =
        jfa_normalize_photo_people(
            is_array( $pictured )
                ? $pictured
                : array()
        );

    $related =
        jfa_normalize_photo_people(
            is_array( $related )
                ? $related
                : array()
        );


    /*
     * En avbildad person ska aldrig samtidigt beskrivas som
     * endast relaterad till samma fotografi.
     */
    $related =
        array_values(
            array_diff(
                $related,
                $pictured
            )
        );


    return array(
        'pictured' =>
            $pictured,

        'related' =>
            $related,
    );
}


/**
 * Uppdatera fotografiets personrelationer kanoniskt.
 *
 * Endast nycklar som skickas in ändras.
 *
 * Tillåtna nycklar:
 * - pictured
 * - related
 *
 * pictured har alltid företräde framför related.
 *
 * @return true|WP_Error
 */
function jfa_update_photo_person_relations(
    $photo_id,
    $changes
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
        return new WP_Error(
            'jfa_invalid_photo_relation_target',
            __(
                'The photograph could not be found.',
                'family-archive'
            )
        );
    }


    $current =
        jfa_get_photo_person_relations(
            $photo_id
        );


    $pictured =
        array_key_exists(
            'pictured',
            $changes
        )
            ? jfa_normalize_photo_people(
                (array) $changes[
                    'pictured'
                ]
            )
            : $current[
                'pictured'
            ];


    $related =
        array_key_exists(
            'related',
            $changes
        )
            ? jfa_normalize_photo_people(
                (array) $changes[
                    'related'
                ]
            )
            : $current[
                'related'
            ];


    /*
     * Kanonisk regel:
     * avbildad person vinner alltid över relaterad person.
     */
    $related =
        array_values(
            array_diff(
                $related,
                $pictured
            )
        );


    update_post_meta(
        $photo_id,
        '_jfa_photo_people',
        $pictured
    );

    update_post_meta(
        $photo_id,
        '_jfa_photo_related_people',
        $related
    );


    return true;
}


/**
 * Skapa eller reparera det kanoniska jfa_photo-objektet
 * för ett privat bild-attachment.
 *
 * Bildfilen kopieras aldrig.
 *
 * @return int|WP_Error Fotografiets post-ID.
 */
function jfa_ensure_photo_for_attachment(
    $attachment_id,
    $args = array()
) {

    $attachment_id = absint( $attachment_id );

    if (
        ! $attachment_id
        || get_post_type( $attachment_id ) !== 'attachment'
    ) {
        return new WP_Error(
            'jfa_invalid_photo_attachment',
            __(
                'The image attachment could not be found.',
                'family-archive'
            )
        );
    }

    $mime = (string) get_post_mime_type(
        $attachment_id
    );

    if (
        $mime === ''
        || strpos( $mime, 'image/' ) !== 0
    ) {
        return new WP_Error(
            'jfa_attachment_not_image',
            __(
                'The attachment is not an image.',
                'family-archive'
            )
        );
    }

    if (
        function_exists( 'jfa_attachment_is_private' )
        && ! jfa_attachment_is_private( $attachment_id )
    ) {
        return new WP_Error(
            'jfa_photo_attachment_not_private',
            __(
                'The image is not stored in the private family archive.',
                'family-archive'
            )
        );
    }

    $existing = jfa_get_photo_id_for_attachment(
        $attachment_id
    );

    if ( is_wp_error( $existing ) ) {
        return $existing;
    }

    if ( $existing ) {

        $attachment = get_post( $attachment_id );

        if (
            $attachment
            && absint( $attachment->post_parent ) !== $existing
        ) {
            $updated = wp_update_post(
                array(
                    'ID'          => $attachment_id,
                    'post_parent' => $existing,
                ),
                true
            );

            if ( is_wp_error( $updated ) ) {
                return $updated;
            }
        }

        $incoming_people =
            isset( $args['people'] )
                ? jfa_normalize_photo_people(
                    $args['people']
                )
                : array();

        if ( $incoming_people ) {

            $relations =
                jfa_get_photo_person_relations(
                    $existing
                );

            $relation_result =
                jfa_update_photo_person_relations(
                    $existing,
                    array(
                        'pictured' =>
                            array_values(
                                array_unique(
                                    array_merge(
                                        $relations[
                                            'pictured'
                                        ],
                                        $incoming_people
                                    )
                                )
                            ),
                    )
                );

            if (
                is_wp_error(
                    $relation_result
                )
            ) {
                return $relation_result;
            }
        }

        return $existing;
    }

    $attachment = get_post( $attachment_id );

    $args = wp_parse_args(
        $args,
        array(
            'title'   => '',
            'content' => '',
            'date'    => '',
            'place'   => '',
            'source'  => '',
            'people'  => array(),
        )
    );

    $title = sanitize_text_field(
        (string) $args['title']
    );

    if ( $title === '' && $attachment ) {
        $title = sanitize_text_field(
            (string) $attachment->post_title
        );
    }

    if ( $title === '' ) {

        $file = get_attached_file( $attachment_id );

        if ( $file ) {
            $title = sanitize_text_field(
                pathinfo( $file, PATHINFO_FILENAME )
            );
        }
    }

    if ( $title === '' ) {
        $title = sprintf(
            /* translators: %d: attachment ID. */
            __( 'Photo #%d', 'family-archive' ),
            $attachment_id
        );
    }

    $photo_id = wp_insert_post(
        array(
            'post_type'    => 'jfa_photo',
            'post_status'  => 'publish',
            'post_title'   => $title,
            'post_content' => wp_kses_post(
                (string) $args['content']
            ),
        ),
        true
    );

    if ( is_wp_error( $photo_id ) || ! $photo_id ) {
        return is_wp_error( $photo_id )
            ? $photo_id
            : new WP_Error(
                'jfa_photo_creation_failed',
                __(
                    'The photograph could not be created.',
                    'family-archive'
                )
            );
    }

    update_post_meta(
        $photo_id,
        '_jfa_photo_date',
        sanitize_text_field( (string) $args['date'] )
    );

    update_post_meta(
        $photo_id,
        '_jfa_photo_place',
        sanitize_text_field( (string) $args['place'] )
    );

    update_post_meta(
        $photo_id,
        '_jfa_photo_source',
        sanitize_text_field( (string) $args['source'] )
    );

    $relation_result =
        jfa_update_photo_person_relations(
            $photo_id,
            array(
                'pictured' =>
                    $args[
                        'people'
                    ],
            )
        );

    if (
        is_wp_error(
            $relation_result
        )
    ) {
        wp_delete_post(
            $photo_id,
            true
        );

        return $relation_result;
    }

    update_post_meta(
        $photo_id,
        '_jfa_review_status',
        'published'
    );

    if ( ! set_post_thumbnail( $photo_id, $attachment_id ) ) {

        wp_delete_post( $photo_id, true );

        return new WP_Error(
            'jfa_photo_thumbnail_failed',
            __(
                'The image could not be linked to the photograph.',
                'family-archive'
            )
        );
    }

    $updated = wp_update_post(
        array(
            'ID'          => $attachment_id,
            'post_parent' => $photo_id,
        ),
        true
    );

    if ( is_wp_error( $updated ) ) {

        wp_delete_post( $photo_id, true );

        return $updated;
    }

    return absint( $photo_id );
}


/**
 * Läs personkopplingar via fotografiet.
 *
 * Under övergången används gamla _jfa_album_people som
 * fallback för ännu inte migrerade albumbilder.
 */
function jfa_get_photo_people_for_attachment(
    $attachment_id
) {

    $photo_id = jfa_get_photo_id_for_attachment(
        $attachment_id
    );

    if ( ! is_wp_error( $photo_id ) && $photo_id ) {

        $people = get_post_meta(
            $photo_id,
            '_jfa_photo_people',
            true
        );

        if ( is_array( $people ) ) {
            return jfa_normalize_photo_people(
                $people
            );
        }
    }

    $legacy_people = get_post_meta(
        absint( $attachment_id ),
        '_jfa_album_people',
        true
    );

    return jfa_normalize_photo_people(
        is_array( $legacy_people )
            ? $legacy_people
            : array()
    );
}
