<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


if (
    ! defined(
        'JFA_GEDCOM_IMPORTER_VERSION'
    )
) {
    define(
        'JFA_GEDCOM_IMPORTER_VERSION',
        '0.1'
    );
}


/**
 * =========================================================
 * GEDCOM IMPORT ORCHESTRATOR
 * =========================================================
 *
 * Samlar JFA:s GEDCOM-pipeline:
 *
 * reader
 * -> normalizer
 * -> planner
 * -> person writer
 * -> name writer
 * -> relation writer
 *
 * Själva genealogiska skrivningen sker i en databas-
 * transaktion.
 */


/**
 * Begränsad importplansrapport utan personnamn eller
 * annan personlig rådata.
 */
function jfa_gedcom_import_plan_report(
    $plan
) {

    return array(
        'people' =>
            (array)
                (
                    $plan['people']
                    ?? array()
                ),

        'source_links' =>
            (array)
                (
                    $plan[
                        'source_links'
                    ]
                    ?? array()
                ),

        'native_objects' =>
            (array)
                (
                    $plan[
                        'native_objects'
                    ]
                    ?? array()
                ),

        'warning_count' =>
            count(
                (array)
                    (
                        $plan[
                            'warnings'
                        ]
                        ?? array()
                    )
            ),

        'error_count' =>
            count(
                (array)
                    (
                        $plan[
                            'errors'
                        ]
                        ?? array()
                    )
            ),
    );
}


/**
 * Rensa WordPress object cache efter rollback.
 */
function jfa_gedcom_import_clean_post_caches(
    $post_ids
) {

    foreach (
        array_unique(
            array_map(
                'absint',
                (array)
                    $post_ids
            )
        )
        as $post_id
    ) {

        if ( $post_id ) {
            clean_post_cache(
                $post_id
            );
        }
    }
}


/**
 * Rollback och, om möjligt, registrera ett misslyckat
 * importförsök.
 */
function jfa_gedcom_import_rollback(
    $error,
    $import_source_id,
    $document,
    $plan,
    $touched_post_ids = array()
) {

    global $wpdb;


    $wpdb->query(
        'ROLLBACK'
    );


    jfa_gedcom_import_clean_post_caches(
        $touched_post_ids
    );


    if (
        ! is_wp_error(
            $error
        )
    ) {

        $error =
            new WP_Error(
                'jfa_gedcom_import_failed',
                __(
                    'The GEDCOM import failed.',
                    'family-archive'
                )
            );
    }


    /*
     * Själva importen har rullats tillbaka, men det är
     * värdefullt att behålla en liten failed-run-rad.
     *
     * Ingen genealogisk rådata läggs i rapporten.
     */
    if (
        is_array(
            $document
        )
        && jfa_get_import_source_by_id(
            $import_source_id
        )
    ) {

        jfa_record_import_run(
            $import_source_id,
            $document,
            array(
                'status' =>
                    'failed',

                'warning_count' =>
                    count(
                        (array)
                            (
                                $plan[
                                    'warnings'
                                ]
                                ?? array()
                            )
                    ),

                'error_count' =>
                    1,

                'person_count' =>
                    absint(
                        $plan[
                            'people'
                        ][
                            'total'
                        ]
                        ?? 0
                    ),

                'family_count' =>
                    absint(
                        $plan[
                            'native_objects'
                        ][
                            'families'
                        ]
                        ?? 0
                    ),

                'report' =>
                    array(
                        'importer_version' =>
                            JFA_GEDCOM_IMPORTER_VERSION,

                        'result' =>
                            'failed',

                        'error_code' =>
                            $error
                                ->get_error_code(),

                        'error_message' =>
                            $error
                                ->get_error_message(),

                        'plan' =>
                            jfa_gedcom_import_plan_report(
                                $plan
                            ),
                    ),
            )
        );
    }


    return $error;
}


/**
 * Kör den skrivande delen av en redan läst,
 * normaliserad och planerad GEDCOM.
 */
function jfa_gedcom_execute_import(
    $import_source_id,
    $document,
    $normalized,
    $plan
) {

    global $wpdb;


    $import_source_id =
        absint(
            $import_source_id
        );


    $source =
        jfa_get_import_source_by_id(
            $import_source_id
        );


    if ( ! $source ) {

        return new WP_Error(
            'jfa_gedcom_import_source_missing',
            __(
                'The import source does not exist.',
                'family-archive'
            )
        );
    }


    /*
     * Planner-konflikter måste lösas före skrivning.
     */
    if (
        ! empty(
            $plan[
                'people'
            ][
                'conflict'
            ]
        )
    ) {

        return new WP_Error(
            'jfa_gedcom_import_plan_conflict',
            __(
                'The GEDCOM import plan contains person identity conflicts.',
                'family-archive'
            )
        );
    }


    if (
        ! empty(
            $normalized['errors']
        )
    ) {

        return new WP_Error(
            'jfa_gedcom_import_document_errors',
            __(
                'The GEDCOM document contains errors and cannot be imported.',
                'family-archive'
            )
        );
    }


    $tree_id =
        (string)
            $source[
                'native_import_source_id'
            ];


    $transaction =
        $wpdb->query(
            'START TRANSACTION'
        );


    if ( $transaction === false ) {

        return new WP_Error(
            'jfa_gedcom_import_transaction_failed',
            __(
                'The GEDCOM import transaction could not be started.',
                'family-archive'
            )
        );
    }


    $touched_post_ids =
        array();


    /*
     * -----------------------------------------------------
     * EXPLICIT IMPORT EXCLUSIONS
     * -----------------------------------------------------
     *
     * Filtrera arbetskopian innan någon source-data
     * inaktiveras eller skrivs.
     *
     * Därmed behöver person-, namn- och relationslagret
     * inte ha egna specialfall för exkluderade personer.
     */
    $filtered =
        jfa_gedcom_filter_import_exclusions(
            $source,
            $normalized
        );


    if ( is_wp_error( $filtered ) ) {

        return jfa_gedcom_import_rollback(
            $filtered,
            $import_source_id,
            $document,
            $plan,
            $touched_post_ids
        );
    }


    $normalized =
        $filtered[
            'normalized'
        ];

    $excluded_xrefs =
        (array)
            (
                $filtered[
                    'excluded_xrefs'
                ]
                ?? array()
            );


    /*
     * -----------------------------------------------------
     * FULL REIMPORT RESET
     * -----------------------------------------------------
     *
     * Allt som fortfarande finns aktiveras igen av sina
     * respektive upsert-funktioner.
     */

    $inactive_links =
        jfa_mark_person_source_links_inactive_for_source(
            $import_source_id
        );


    if (
        is_wp_error(
            $inactive_links
        )
    ) {

        return jfa_gedcom_import_rollback(
            $inactive_links,
            $import_source_id,
            $document,
            $plan,
            $touched_post_ids
        );
    }


    $inactive_names =
        jfa_mark_imported_person_names_inactive_for_source(
            'gedcom',
            $tree_id
        );


    if (
        is_wp_error(
            $inactive_names
        )
    ) {

        return jfa_gedcom_import_rollback(
            $inactive_names,
            $import_source_id,
            $document,
            $plan,
            $touched_post_ids
        );
    }


    /*
     * -----------------------------------------------------
     * PEOPLE + NAMES
     * -----------------------------------------------------
     */

    $people_stats =
        array(
            'created' =>
                0,

            'updated' =>
                0,

            'excluded' =>
                count(
                    $excluded_xrefs
                ),
        );


    $name_stats =
        array(
            'processed' =>
                0,

            'created' =>
                0,

            'updated' =>
                0,
        );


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

        $person_result =
            jfa_gedcom_upsert_person(
                $import_source_id,
                $person
            );


        if (
            is_wp_error(
                $person_result
            )
        ) {

            return jfa_gedcom_import_rollback(
                $person_result,
                $import_source_id,
                $document,
                $plan,
                $touched_post_ids
            );
        }


        $post_id =
            absint(
                $person_result[
                    'post_id'
                ]
            );


        $touched_post_ids[] =
            $post_id;


        if (
            $person_result[
                'action'
            ] === 'create'
        ) {
            $people_stats['created']++;
        } else {
            $people_stats['updated']++;
        }


        $name_result =
            jfa_gedcom_sync_person_names(
                $import_source_id,
                $post_id,
                $person
            );


        if (
            is_wp_error(
                $name_result
            )
        ) {

            return jfa_gedcom_import_rollback(
                $name_result,
                $import_source_id,
                $document,
                $plan,
                $touched_post_ids
            );
        }


        foreach (
            array(
                'processed',
                'created',
                'updated',
            )
            as $key
        ) {

            $name_stats[$key] +=
                absint(
                    $name_result[$key]
                    ?? 0
                );
        }
    }


    /*
     * -----------------------------------------------------
     * FAMILIES + RELATIONS
     * -----------------------------------------------------
     */

    $relation_stats =
        jfa_gedcom_sync_relations(
            $import_source_id,
            $normalized
        );


    if (
        is_wp_error(
            $relation_stats
        )
    ) {

        return jfa_gedcom_import_rollback(
            $relation_stats,
            $import_source_id,
            $document,
            $plan,
            $touched_post_ids
        );
    }


    if (
        ! empty(
            $relation_stats['errors']
        )
    ) {

        return jfa_gedcom_import_rollback(
            new WP_Error(
                'jfa_gedcom_import_relation_errors',
                sprintf(
                    /* translators: %d: Number of genealogy relationship errors. */
                    __(
                        '%d genealogy relationship errors occurred during import.',
                        'family-archive'
                    ),
                    absint(
                        $relation_stats[
                            'errors'
                        ]
                    )
                )
            ),
            $import_source_id,
            $document,
            $plan,
            $touched_post_ids
        );
    }


    /*
     * -----------------------------------------------------
     * EVENTS
     * -----------------------------------------------------
     *
     * Personer och native familjer måste redan finnas.
     *
     * Eventlagret använder JFA:s stabila owner-identiteter,
     * inte GEDCOM XREF som permanent eventidentitet.
     */

    $event_stats =
        jfa_gedcom_sync_events(
            $import_source_id,
            $normalized
        );


    if (
        is_wp_error(
            $event_stats
        )
    ) {

        return jfa_gedcom_import_rollback(
            $event_stats,
            $import_source_id,
            $document,
            $plan,
            $touched_post_ids
        );
    }


    if (
        ! empty(
            $event_stats[
                'errors'
            ]
        )
    ) {

        return jfa_gedcom_import_rollback(
            new WP_Error(
                'jfa_gedcom_import_event_errors',
                sprintf(
                    /* translators: %d: Number of genealogy event errors. */
                    __(
                        '%d genealogy event errors occurred during import.',
                        'family-archive'
                    ),
                    absint(
                        $event_stats[
                            'errors'
                        ]
                    )
                )
            ),
            $import_source_id,
            $document,
            $plan,
            $touched_post_ids
        );
    }


    /*
     * -----------------------------------------------------
     * SUCCESSFUL IMPORT RUN
     * -----------------------------------------------------
     */

    $report =
        array(
            'importer_version' =>
                JFA_GEDCOM_IMPORTER_VERSION,

            'result' =>
                'imported',

            'plan' =>
                jfa_gedcom_import_plan_report(
                    $plan
                ),

            'deactivated_before_reimport' =>
                array(
                    'source_links' =>
                        absint(
                            $inactive_links
                        ),

                    'names' =>
                        absint(
                            $inactive_names
                        ),
                ),

            'people' =>
                $people_stats,

            'names' =>
                $name_stats,

            'relations' =>
                $relation_stats,

            'events' =>
                $event_stats,
        );


    $run =
        jfa_record_import_run(
            $import_source_id,
            $document,
            array(
                'status' =>
                    'imported',

                'warning_count' =>
                    count(
                        (array)
                            (
                                $normalized[
                                    'warnings'
                                ]
                                ?? array()
                            )
                    ),

                'error_count' =>
                    0,

                'person_count' =>
                    count(
                        (array)
                            (
                                $normalized[
                                    'people'
                                ]
                                ?? array()
                            )
                    ),

                'family_count' =>
                    count(
                        (array)
                            (
                                $normalized[
                                    'families'
                                ]
                                ?? array()
                            )
                    ),

                'report' =>
                    $report,
            )
        );


    if (
        is_wp_error(
            $run
        )
    ) {

        return jfa_gedcom_import_rollback(
            $run,
            $import_source_id,
            $document,
            $plan,
            $touched_post_ids
        );
    }


    /*
     * Import-run ligger i samma transaktion som
     * genealogin.
     */
    $committed =
        $wpdb->query(
            'COMMIT'
        );


    if ( $committed === false ) {

        return jfa_gedcom_import_rollback(
            new WP_Error(
                'jfa_gedcom_import_commit_failed',
                __(
                    'The GEDCOM import could not be committed.',
                    'family-archive'
                )
            ),
            $import_source_id,
            $document,
            $plan,
            $touched_post_ids
        );
    }


    return array(
        'status' =>
            'imported',

        'source' =>
            $source,

        'run' =>
            $run,

        'plan' =>
            $plan,

        'people' =>
            $people_stats,

        'names' =>
            $name_stats,

        'relations' =>
            $relation_stats,

        'deactivated_before_reimport' =>
            array(
                'source_links' =>
                    absint(
                        $inactive_links
                    ),

                'names' =>
                    absint(
                        $inactive_names
                    ),
            ),
    );
}


/**
 * Publik pipeline för en GEDCOM-fil.
 *
 * dry_run = true:
 *     absolut inga skrivningar
 *
 * dry_run = false:
 *     transaktionell import
 */
function jfa_gedcom_import_file(
    $import_source_id,
    $file,
    $args = array()
) {

    $args =
        wp_parse_args(
            $args,
            array(
                /*
                 * Säker default.
                 */
                'dry_run' =>
                    true,
            )
        );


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


    $source =
        jfa_get_import_source_by_id(
            $import_source_id
        );


    if ( ! $source ) {

        return new WP_Error(
            'jfa_gedcom_import_source_missing',
            __(
                'The import source does not exist.',
                'family-archive'
            )
        );
    }


    $plan =
        jfa_gedcom_build_import_plan(
            $normalized,
            $source[
                'native_import_source_id'
            ]
        );


    if (
        is_wp_error(
            $plan
        )
    ) {
        return $plan;
    }


    if (
        ! empty(
            $args['dry_run']
        )
    ) {

        return array(
            'status' =>
                'preview',

            'read_only' =>
                true,

            'plan' =>
                $plan,
        );
    }


    return jfa_gedcom_execute_import(
        $import_source_id,
        $document,
        $normalized,
        $plan
    );
}
