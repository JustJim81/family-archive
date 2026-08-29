<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * GEDCOM NAME WRITER
 * =========================================================
 *
 * Skriver normaliserade GEDCOM NAME-poster till JFA:s
 * befintliga importerade namnmodell.
 *
 * Kuraterade namn berörs aldrig.
 */


/**
 * GEDCOM ger normalt inte NAME-poster egna xref.
 *
 * För första importer-versionen används därför personens
 * deterministiska NAME-slot:
 *
 * name:0
 * name:1
 * ...
 *
 * Det gör återimport deterministisk utan att använda själva
 * namntexten som identitet.
 */
function jfa_gedcom_name_external_id(
    $index
) {

    return 'name:'
        . absint(
            $index
        );
}


/**
 * Synka alla GEDCOM-namn för en redan source-länkad
 * JFA-person.
 */
function jfa_gedcom_sync_person_names(
    $import_source_id,
    $person_post_id,
    $person
) {

    global $wpdb;


    $import_source_id =
        absint(
            $import_source_id
        );

    $person_post_id =
        absint(
            $person_post_id
        );


    if (
        ! $person_post_id
        || get_post_type(
            $person_post_id
        ) !== 'jfa_person'
        || ! is_array(
            $person
        )
    ) {

        return new WP_Error(
            'jfa_gedcom_names_invalid_person',
            __(
                'The GEDCOM person could not be used for name import.',
                'family-archive'
            )
        );
    }


    $source =
        jfa_get_import_source_by_id(
            $import_source_id
        );


    if ( ! $source ) {

        return new WP_Error(
            'jfa_gedcom_names_source_missing',
            __(
                'The import source does not exist.',
                'family-archive'
            )
        );
    }


    $xref =
        trim(
            (string)
                (
                    $person['xref']
                    ?? ''
                )
        );


    if ( $xref === '' ) {

        return new WP_Error(
            'jfa_gedcom_names_missing_xref',
            __(
                'The GEDCOM person has no stable xref.',
                'family-archive'
            )
        );
    }


    /*
     * Säkerställ att personen faktiskt är kopplad till
     * denna källa+xref.
     */
    $person_source_key =
        jfa_import_person_source_key(
            $source[
                'native_import_source_id'
            ],
            $xref
        );


    $person_link =
        jfa_get_person_source_link_by_key(
            $person_source_key
        );


    if (
        ! $person_link
        || absint(
            $person_link[
                'person_post_id'
            ]
        ) !== $person_post_id
    ) {

        return new WP_Error(
            'jfa_gedcom_names_person_not_linked',
            __(
                'The JFA person is not linked to this GEDCOM source identity.',
                'family-archive'
            )
        );
    }


    $provider_id =
        'gedcom';

    /*
     * Source UUID fungerar som det stabila tree/source
     * namespace som den befintliga namnmodellen behöver.
     */
    $tree_id =
        (string)
            $source[
                'native_import_source_id'
            ];


    $table =
        jfa_person_names_table_name();


    /*
     * Markera endast namn från DENNA källa och DENNA
     * source-person som inaktiva.
     *
     * Namn som fortfarande finns reaktiveras av upsert.
     * Kuraterade namn påverkas aldrig.
     */
    $wpdb->update(
        $table,
        array(
            'source_active' =>
                0,

            'updated_at' =>
                current_time(
                    'mysql',
                    true
                ),
        ),
        array(
            'person_post_id' =>
                $person_post_id,

            'source_provider' =>
                $provider_id,

            'source_tree_id' =>
                $tree_id,

            'source_person_id' =>
                $xref,

            'is_curated' =>
                0,
        )
    );


    $created =
        0;

    $updated =
        0;

    $processed =
        0;


    foreach (
        (array)
            (
                $person['names']
                ?? array()
            )
        as $index => $name
    ) {

        if ( ! is_array( $name ) ) {
            continue;
        }


        $external_name_id =
            jfa_gedcom_name_external_id(
                $index
            );


        $source_key =
            jfa_person_name_source_key(
                $provider_id,
                $tree_id,
                $xref,
                $external_name_id
            );


        $existing_id =
            absint(
                $wpdb->get_var(
                    $wpdb->prepare(
                        "SELECT id
                         FROM {$table}
                         WHERE source_key = %s
                         LIMIT 1",
                        $source_key
                    )
                )
            );


        $payload =
            array(
                'external_id' =>
                    $external_name_id,

                'first_name' =>
                    (string)
                        (
                            $name[
                                'first_name'
                            ]
                            ?? ''
                        ),

                'last_name' =>
                    (string)
                        (
                            $name[
                                'last_name'
                            ]
                            ?? ''
                        ),

                'suffix' =>
                    (string)
                        (
                            $name[
                                'suffix'
                            ]
                            ?? ''
                        ),

                'name_order' =>
                    absint(
                        $index
                    ),

                /*
                 * Detta är JFA-normaliserad typ.
                 */
                'name_type' =>
                    (string)
                        (
                            $name[
                                'type'
                            ]
                            ?? 'unknown'
                        ),

                /*
                 * Detta är rå källklassificering.
                 */
                'source_type' =>
                    (string)
                        (
                            $name[
                                'source_type'
                            ]
                            ?? ''
                        ),

                'is_primary' =>
                    ! empty(
                        $name[
                            'source_primary'
                        ]
                    ),

                'source_raw' =>
                    $name[
                        'source_raw'
                    ]
                    ?? null,
            );


        $ok =
            jfa_upsert_imported_person_name(
                $person_post_id,
                $provider_id,
                $tree_id,
                $xref,
                $payload
            );


        if ( ! $ok ) {

            return new WP_Error(
                'jfa_gedcom_name_upsert_failed',
                sprintf(
                    /* translators: %s: GEDCOM name identifier or source reference. */
                    __(
                        'GEDCOM name %s could not be saved.',
                        'family-archive'
                    ),
                    $external_name_id
                )
            );
        }


        if ( $existing_id ) {
            $updated++;
        } else {
            $created++;
        }


        $processed++;
    }


    /*
     * Refresh respekterar ett eventuellt manuellt
     * preferred-namn före importerad data.
     */
    jfa_refresh_person_display_name_cache(
        $person_post_id,
        (string)
            (
                $person[
                    'first_name'
                ]
                ?? ''
            ),
        (string)
            (
                $person[
                    'last_name'
                ]
                ?? ''
            )
    );


    $active =
        absint(
            $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(*)
                     FROM {$table}
                     WHERE person_post_id = %d
                       AND source_provider = %s
                       AND source_tree_id = %s
                       AND source_person_id = %s
                       AND is_curated = 0
                       AND source_active = 1",
                    $person_post_id,
                    $provider_id,
                    $tree_id,
                    $xref
                )
            )
        );


    return array(
        'processed' =>
            $processed,

        'created' =>
            $created,

        'updated' =>
            $updated,

        'active' =>
            $active,
    );
}
