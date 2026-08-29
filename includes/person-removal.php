<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * REMOVE PERSON FROM ARCHIVE
 * =========================================================
 *
 * Detta är JFA:s centrala och kontrollerade väg för att
 * ta bort en person ur Family Archive.
 *
 * Principer:
 *
 * - Arkivmaterial raderas eller kopplas aldrig loss tyst.
 * - Finns materialreferenser stoppas operationen.
 * - Alla externa source identities får tombstones innan
 *   personen försvinner permanent.
 * - Lokalt skapade personer utan source links behöver inga
 *   tombstones.
 * - Namn och genealogiska relationer städas tillsammans
 *   med personen.
 */


/**
 * Kontrollera rekursivt om ett serialiserat/meta-värde
 * innehåller ett visst person-ID.
 */
function jfa_person_reference_contains_id(
    $value,
    $person_post_id
) {

    $person_post_id =
        absint(
            $person_post_id
        );


    if ( ! $person_post_id ) {
        return false;
    }


    $value =
        maybe_unserialize(
            $value
        );


    if ( is_array( $value ) ) {

        foreach ( $value as $item ) {

            if (
                jfa_person_reference_contains_id(
                    $item,
                    $person_post_id
                )
            ) {
                return true;
            }
        }


        return false;
    }


    if ( is_object( $value ) ) {

        foreach (
            get_object_vars( $value )
            as $item
        ) {

            if (
                jfa_person_reference_contains_id(
                    $item,
                    $person_post_id
                )
            ) {
                return true;
            }
        }


        return false;
    }


    return absint( $value )
        === $person_post_id;
}


/**
 * Hitta objekt där personen används som arkivmaterial-
 * koppling.
 *
 * Detta är read-only.
 */
function jfa_get_person_archive_references(
    $person_post_id
) {

    global $wpdb;


    $person_post_id =
        absint(
            $person_post_id
        );


    if (
        ! $person_post_id
        || get_post_type(
            $person_post_id
        ) !== 'jfa_person'
    ) {
        return array();
    }


    $result =
        array(
            'photos' =>
                array(),

            'archive_items' =>
                array(),

            'album_images' =>
                array(),

            'stories' =>
                array(),

            'photo_identifications' =>
                array(),
        );


    /*
     * -----------------------------------------------------
     * Array/serialiserade personkopplingar.
     * -----------------------------------------------------
     */
    $array_meta =
        array(
            '_jfa_photo_people' =>
                array(
                    'bucket' =>
                        'photos',

                    'post_type' =>
                        'jfa_photo',
                ),

            '_jfa_photo_related_people' =>
                array(
                    'bucket' =>
                        'photos',

                    'post_type' =>
                        'jfa_photo',
                ),

            '_jfa_archive_people' =>
                array(
                    'bucket' =>
                        'archive_items',

                    'post_type' =>
                        'jfa_archive',
                ),

            /*
             * Albumens personkopplingar ligger på de
             * enskilda bildernas attachment-poster.
             */
            '_jfa_album_people' =>
                array(
                    'bucket' =>
                        'album_images',

                    'post_type' =>
                        'attachment',
                ),
        );


    foreach (
        $array_meta
        as $meta_key => $config
    ) {

        $rows =
            $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT post_id, meta_value
                     FROM {$wpdb->postmeta}
                     WHERE meta_key = %s",
                    $meta_key
                ),
                ARRAY_A
            );


        foreach ( $rows as $row ) {

            $post_id =
                absint(
                    $row[
                        'post_id'
                    ]
                    ?? 0
                );


            if (
                ! $post_id
                || get_post_type(
                    $post_id
                ) !== $config[
                    'post_type'
                ]
            ) {
                continue;
            }


            if (
                ! jfa_person_reference_contains_id(
                    $row[
                        'meta_value'
                    ]
                    ?? '',
                    $person_post_id
                )
            ) {
                continue;
            }


            $result[
                $config['bucket']
            ][] =
                $post_id;
        }
    }


    /*
     * -----------------------------------------------------
     * Skalära personkopplingar.
     * -----------------------------------------------------
     */
    $scalar_meta =
        array(
            '_jfa_story_person_id' =>
                array(
                    'bucket' =>
                        'stories',

                    'post_type' =>
                        'jfa_story',
                ),

            '_jfa_identification_person_id' =>
                array(
                    'bucket' =>
                        'photo_identifications',

                    'post_type' =>
                        'jfa_photo_identification',
                ),
        );


    foreach (
        $scalar_meta
        as $meta_key => $config
    ) {

        $post_ids =
            $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT post_id
                     FROM {$wpdb->postmeta}
                     WHERE meta_key = %s
                       AND meta_value = %s",
                    $meta_key,
                    (string)
                        $person_post_id
                )
            );


        foreach (
            (array) $post_ids
            as $post_id
        ) {

            $post_id =
                absint(
                    $post_id
                );


            if (
                ! $post_id
                || get_post_type(
                    $post_id
                ) !== $config[
                    'post_type'
                ]
            ) {
                continue;
            }


            $result[
                $config['bucket']
            ][] =
                $post_id;
        }
    }


    foreach (
        $result
        as $bucket => $ids
    ) {

        $result[$bucket] =
            array_values(
                array_unique(
                    array_map(
                        'absint',
                        $ids
                    )
                )
            );
    }


    return $result;
}


/**
 * Räkna alla materialreferenser.
 */
function jfa_count_person_archive_references(
    $references
) {

    $total = 0;


    foreach (
        (array) $references
        as $ids
    ) {

        $total +=
            count(
                (array) $ids
            );
    }


    return $total;
}


/**
 * Hjälpfunktion för SQL-delete.
 */
function jfa_person_removal_delete_rows(
    $table,
    $where,
    $where_format = null
) {

    global $wpdb;


    $result =
        $wpdb->delete(
            $table,
            $where,
            $where_format
        );


    if ( $result === false ) {

        return new WP_Error(
            'jfa_person_removal_database_error',
            sprintf(
                /* translators: %s: Database error message. */
                __(
                    'The person could not be removed because a database operation failed: %s',
                    'family-archive'
                ),
                $wpdb->last_error
            )
        );
    }


    return absint(
        $result
    );
}


/**
 * Ta bort en person från Family Archive.
 *
 * Detta är en explicit användaroperation och ska inte
 * användas av GEDCOM-importen.
 */
function jfa_remove_person_from_archive(
    $person_post_id
) {

    global $wpdb;


    $person_post_id =
        absint(
            $person_post_id
        );


    if (
        ! $person_post_id
        || get_post_type(
            $person_post_id
        ) !== 'jfa_person'
    ) {

        return new WP_Error(
            'jfa_person_removal_invalid_person',
            __(
                'The person does not exist.',
                'family-archive'
            )
        );
    }


    /*
     * -----------------------------------------------------
     * MATERIAL SAFETY GATE
     * -----------------------------------------------------
     *
     * JFA får aldrig tyst göra fotografier, dokument,
     * albumidentifieringar eller berättelser föräldralösa.
     */
    $references =
        jfa_get_person_archive_references(
            $person_post_id
        );


    $reference_count =
        jfa_count_person_archive_references(
            $references
        );


    if ( $reference_count > 0 ) {

        return new WP_Error(
            'jfa_person_removal_has_archive_material',
            sprintf(
                /* translators: %d: Number of archive items still connected to the person. */
                __(
                    'This person is still connected to %d archive items and cannot be removed yet.',
                    'family-archive'
                ),
                $reference_count
            ),
            array(
                'person_post_id' =>
                    $person_post_id,

                'reference_count' =>
                    $reference_count,

                'references' =>
                    $references,
            )
        );
    }


    /*
     * Source identities måste fångas innan länkarna tas
     * bort.
     */
    $source_links =
        jfa_get_person_source_links(
            $person_post_id
        );


    $names_table =
        jfa_person_names_table_name();

    $families_table =
        jfa_native_families_table_name();

    $members_table =
        jfa_native_family_members_table_name();

    $relations_table =
        jfa_native_parent_child_relations_table_name();

    $links_table =
        jfa_person_source_links_table_name();

    $events_table =
        jfa_events_table_name();


    /*
     * Familjer som kan behöva städas efter att personen
     * försvinner.
     */
    $family_ids =
        array_map(
            'absint',
            (array)
                $wpdb->get_col(
                    $wpdb->prepare(
                        "SELECT family_id
                         FROM {$members_table}
                         WHERE person_post_id = %d",
                        $person_post_id
                    )
                )
        );


    $relation_family_ids =
        array_map(
            'absint',
            (array)
                $wpdb->get_col(
                    $wpdb->prepare(
                        "SELECT family_id
                         FROM {$relations_table}
                         WHERE parent_post_id = %d
                            OR child_post_id = %d",
                        $person_post_id,
                        $person_post_id
                    )
                )
        );


    $family_ids =
        array_values(
            array_unique(
                array_filter(
                    array_merge(
                        $family_ids,
                        $relation_family_ids
                    )
                )
            )
        );


    $transaction =
        $wpdb->query(
            'START TRANSACTION'
        );


    if ( $transaction === false ) {

        return new WP_Error(
            'jfa_person_removal_transaction_failed',
            __(
                'The person removal transaction could not be started.',
                'family-archive'
            )
        );
    }


    $stats =
        array(
            'person_post_id' =>
                $person_post_id,

            'exclusions_created' =>
                0,

            'source_links_deleted' =>
                0,

            'names_deleted' =>
                0,

            'events_deleted' =>
                0,

            'family_members_deleted' =>
                0,

            'parent_child_relations_deleted' =>
                0,

            'families_deleted' =>
                0,
        );


    /*
     * Rollback-hjälpare.
     */
    $rollback =
        static function (
            $error
        ) use (
            $wpdb,
            $person_post_id
        ) {

            $wpdb->query(
                'ROLLBACK'
            );

            clean_post_cache(
                $person_post_id
            );


            return is_wp_error( $error )
                ? $error
                : new WP_Error(
                    'jfa_person_removal_failed',
                    __(
                        'The person could not be removed.',
                        'family-archive'
                    )
                );
        };


    /*
     * -----------------------------------------------------
     * SOURCE LINKS -> TOMBSTONES
     * -----------------------------------------------------
     *
     * Exclusion-API:t kräver att identiteten inte längre
     * är source-länkad. Därför tas personens links bort
     * först inom samma transaktion och tombstones skapas
     * omedelbart därefter.
     */
    $deleted_links =
        jfa_person_removal_delete_rows(
            $links_table,
            array(
                'person_post_id' =>
                    $person_post_id,
            ),
            array(
                '%d',
            )
        );


    if ( is_wp_error( $deleted_links ) ) {
        return $rollback(
            $deleted_links
        );
    }


    $stats[
        'source_links_deleted'
    ] =
        $deleted_links;


    foreach (
        $source_links
        as $link
    ) {

        $import_source_id =
            absint(
                $link[
                    'import_source_id'
                ]
                ?? 0
            );

        $source_person_id =
            trim(
                (string)
                    (
                        $link[
                            'source_person_id'
                        ]
                        ?? ''
                    )
            );

        $source_persistent_id =
            trim(
                (string)
                    (
                        $link[
                            'source_persistent_id'
                        ]
                        ?? ''
                    )
            );


        if (
            ! $import_source_id
            || $source_person_id === ''
        ) {

            return $rollback(
                new WP_Error(
                    'jfa_person_removal_invalid_source_link',
                    __(
                        'The person has an invalid import source link.',
                        'family-archive'
                    )
                )
            );
        }


        $exclusion =
            jfa_upsert_import_exclusion(
                $import_source_id,
                $source_person_id,
                $source_persistent_id
            );


        if ( is_wp_error( $exclusion ) ) {
            return $rollback(
                $exclusion
            );
        }


        $stats[
            'exclusions_created'
        ]++;
    }


    /*
     * -----------------------------------------------------
     * NAMES
     * -----------------------------------------------------
     */
    $deleted_names =
        jfa_person_removal_delete_rows(
            $names_table,
            array(
                'person_post_id' =>
                    $person_post_id,
            ),
            array(
                '%d',
            )
        );


    if ( is_wp_error( $deleted_names ) ) {
        return $rollback(
            $deleted_names
        );
    }


    $stats[
        'names_deleted'
    ] =
        $deleted_names;


    /*
     * -----------------------------------------------------
     * PERSON EVENTS
     * -----------------------------------------------------
     *
     * Native events owned by the person must not be left
     * orphaned when the person is removed.
     */
    $deleted_person_events =
        jfa_person_removal_delete_rows(
            $events_table,
            array(
                'person_post_id' =>
                    $person_post_id,
            ),
            array(
                '%d',
            )
        );


    if ( is_wp_error( $deleted_person_events ) ) {
        return $rollback(
            $deleted_person_events
        );
    }


    $stats[
        'events_deleted'
    ] +=
        $deleted_person_events;


    /*
     * -----------------------------------------------------
     * DIRECT PARENT / CHILD RELATIONS
     * -----------------------------------------------------
     */
    $deleted_relations =
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$relations_table}
                 WHERE parent_post_id = %d
                    OR child_post_id = %d",
                $person_post_id,
                $person_post_id
            )
        );


    if ( $deleted_relations === false ) {

        return $rollback(
            new WP_Error(
                'jfa_person_removal_relation_delete_failed',
                sprintf(
                    /* translators: %s: Database error message. */
                    __(
                        'The person relationships could not be removed: %s',
                        'family-archive'
                    ),
                    $wpdb->last_error
                )
            )
        );
    }


    $stats[
        'parent_child_relations_deleted'
    ] =
        absint(
            $deleted_relations
        );


    /*
     * -----------------------------------------------------
     * FAMILY MEMBERSHIP
     * -----------------------------------------------------
     */
    $deleted_members =
        jfa_person_removal_delete_rows(
            $members_table,
            array(
                'person_post_id' =>
                    $person_post_id,
            ),
            array(
                '%d',
            )
        );


    if ( is_wp_error( $deleted_members ) ) {
        return $rollback(
            $deleted_members
        );
    }


    $stats[
        'family_members_deleted'
    ] =
        $deleted_members;


    /*
     * -----------------------------------------------------
     * TOMMA FAMILJER
     * -----------------------------------------------------
     *
     * Om andra personer fortfarande finns i familjen
     * behålls den.
     */
    foreach (
        $family_ids
        as $family_id
    ) {

        $remaining_members =
            absint(
                $wpdb->get_var(
                    $wpdb->prepare(
                        "SELECT COUNT(*)
                         FROM {$members_table}
                         WHERE family_id = %d",
                        $family_id
                    )
                )
            );


        if ( $remaining_members > 0 ) {
            continue;
        }


        /*
         * Defensive cleanup av eventuella relationer som
         * fortfarande pekar på den tomma familjen.
         */
        $family_relation_delete =
            jfa_person_removal_delete_rows(
                $relations_table,
                array(
                    'family_id' =>
                        $family_id,
                ),
                array(
                    '%d',
                )
            );


        if (
            is_wp_error(
                $family_relation_delete
            )
        ) {
            return $rollback(
                $family_relation_delete
            );
        }


        $stats[
            'parent_child_relations_deleted'
        ] +=
            $family_relation_delete;


        /*
         * Family-owned events are removed only when the
         * family itself is about to be deleted.
         */
        $deleted_family_events =
            jfa_person_removal_delete_rows(
                $events_table,
                array(
                    'family_id' =>
                        $family_id,
                ),
                array(
                    '%d',
                )
            );


        if ( is_wp_error( $deleted_family_events ) ) {
            return $rollback(
                $deleted_family_events
            );
        }


        $stats[
            'events_deleted'
        ] +=
            $deleted_family_events;


        $family_delete =
            jfa_person_removal_delete_rows(
                $families_table,
                array(
                    'id' =>
                        $family_id,
                ),
                array(
                    '%d',
                )
            );


        if ( is_wp_error( $family_delete ) ) {
            return $rollback(
                $family_delete
            );
        }


        $stats[
            'families_deleted'
        ] +=
            $family_delete;
    }


    /*
     * -----------------------------------------------------
     * PERSON POST
     * -----------------------------------------------------
     */
    $deleted_post =
        wp_delete_post(
            $person_post_id,
            true
        );


    if ( ! $deleted_post ) {

        return $rollback(
            new WP_Error(
                'jfa_person_removal_post_delete_failed',
                __(
                    'The person profile could not be deleted.',
                    'family-archive'
                )
            )
        );
    }


    $committed =
        $wpdb->query(
            'COMMIT'
        );


    if ( $committed === false ) {

        return $rollback(
            new WP_Error(
                'jfa_person_removal_commit_failed',
                __(
                    'The person removal transaction could not be committed.',
                    'family-archive'
                )
            )
        );
    }


    clean_post_cache(
        $person_post_id
    );


    return $stats;
}
