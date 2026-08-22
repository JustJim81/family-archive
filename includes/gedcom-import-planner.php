<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * GEDCOM IMPORT PLANNER
 * =========================================================
 *
 * Bygger en dry-run-plan för vad en framtida import skulle
 * göra.
 *
 * Detta lager är helt read-only.
 *
 * Det:
 * - skapar inga personer,
 * - skapar inga importkällor,
 * - skapar inga relationer,
 * - uppdaterar ingenting.
 *
 * Personer matchas ENDAST via stabil importidentitet.
 *
 * Namn, datum och platser används aldrig automatiskt för
 * att avgöra att två personer är samma individ.
 */


/**
 * Räkna normaliserade write units.
 *
 * Dessa är inte SQL-operationer ännu. De beskriver endast
 * hur många native objekt importlagret senare behöver
 * behandla.
 */
function jfa_gedcom_import_plan_structure_counts(
    $normalized
) {

    $name_rows =
        0;

    $family_members =
        0;

    $parent_child_relations =
        0;


    foreach (
        (array)
            (
                $normalized['people']
                ?? array()
            )
        as $person
    ) {

        $name_rows +=
            count(
                (array)
                    (
                        $person['names']
                        ?? array()
                    )
            );
    }


    foreach (
        (array)
            (
                $normalized['families']
                ?? array()
            )
        as $family
    ) {

        $family_members +=
            count(
                (array)
                    (
                        $family['partners']
                        ?? array()
                    )
            );


        foreach (
            (array)
                (
                    $family['children']
                    ?? array()
                )
            as $child
        ) {

            /*
             * Barnet själv är också medlem i familjen.
             */
            $family_members++;


            $parent_child_relations +=
                count(
                    (array)
                        (
                            $child[
                                'parent_relations'
                            ]
                            ?? array()
                        )
                );
        }
    }


    return array(
        'names' =>
            $name_rows,

        'families' =>
            count(
                (array)
                    (
                        $normalized['families']
                        ?? array()
                    )
            ),

        'family_members' =>
            $family_members,

        'parent_child_relations' =>
            $parent_child_relations,
    );
}


/**
 * Bygg en read-only importplan.
 *
 * $native_import_source_id identifierar ett specifikt
 * logiskt källträd över flera importer.
 *
 * Exempel:
 *
 * "Mitt Ancestry-träd"
 *     native source UUID = samma vid varje återimport
 *
 * GEDCOM-xref:
 *     @P1@
 *
 * Source key:
 *     SHA256(source UUID + @P1@)
 */
function jfa_gedcom_build_import_plan(
    $normalized,
    $native_import_source_id
) {

    if (
        ! is_array(
            $normalized
        )
    ) {

        return new WP_Error(
            'jfa_gedcom_import_plan_invalid_document',
            __(
                'The normalized GEDCOM document is invalid.',
                'family-archive'
            )
        );
    }


    $native_import_source_id =
        trim(
            (string)
                $native_import_source_id
        );


    if (
        ! jfa_import_valid_uuid(
            $native_import_source_id
        )
    ) {

        return new WP_Error(
            'jfa_gedcom_import_plan_invalid_source',
            __(
                'The import source ID is invalid.',
                'family-archive'
            )
        );
    }


    $source =
        jfa_get_import_source_by_native_id(
            $native_import_source_id
        );


    $people_total =
        count(
            (array)
                (
                    $normalized[
                        'people'
                    ]
                    ?? array()
                )
        );

    $excluded_people =
        array();


    if ( $source ) {

        $filtered =
            jfa_gedcom_filter_import_exclusions(
                $source,
                $normalized
            );


        if ( is_wp_error( $filtered ) ) {
            return $filtered;
        }


        $normalized =
            $filtered[
                'normalized'
            ];

        $excluded_people =
            (array)
                (
                    $filtered[
                        'excluded_people'
                    ]
                    ?? array()
                );
    }


    $people_excluded =
        count(
            $excluded_people
        );


    $people_create =
        0;

    $people_update =
        0;

    $people_conflict =
        0;

    $links_create =
        0;

    $links_existing =
        0;

    $warnings =
        array();

    $people_plan =
        array();

    $seen_xrefs =
        array();


    $seen_persistent_ids =
        array();


    foreach (
        $excluded_people
        as $person
    ) {

        $xref =
            trim(
                (string)
                    (
                        $person['xref']
                        ?? ''
                    )
            );


        $people_plan[] =
            array(
                'xref' =>
                    $xref,

                'name' =>
                    (string)
                        (
                            $person['name']
                            ?? ''
                        ),

                'action' =>
                    'excluded',

                'reason' =>
                    'explicit-import-exclusion',

                'person_post_id' =>
                    0,

                'source_key' =>
                    $xref !== ''
                        ? jfa_import_person_source_key(
                            $native_import_source_id,
                            $xref
                        )
                        : '',
            );
    }


    foreach (
        (array)
            (
                $normalized['people']
                ?? array()
            )
        as $person
    ) {

        $xref =
            trim(
                (string)
                    (
                        $person['xref']
                        ?? ''
                    )
            );


        if ( $xref === '' ) {

            $people_conflict++;

            $warnings[] =
                array(
                    'code' =>
                        'person-without-xref',

                    'message' =>
                        'A GEDCOM person has no xref and cannot be safely matched on re-import.',
                );

            $people_plan[] =
                array(
                    'xref' =>
                        '',

                    'name' =>
                        (string)
                            (
                                $person['name']
                                ?? ''
                            ),

                    'action' =>
                        'conflict',

                    'reason' =>
                        'missing-xref',

                    'person_post_id' =>
                        0,
                );

            continue;
        }


        if (
            isset(
                $seen_xrefs[
                    $xref
                ]
            )
        ) {

            $people_conflict++;

            $warnings[] =
                array(
                    'code' =>
                        'duplicate-person-xref',

                    'xref' =>
                        $xref,

                    'message' =>
                        'The same person xref occurs more than once in the normalized GEDCOM document.',
                );

            $people_plan[] =
                array(
                    'xref' =>
                        $xref,

                    'name' =>
                        (string)
                            (
                                $person['name']
                                ?? ''
                            ),

                    'action' =>
                        'conflict',

                    'reason' =>
                        'duplicate-xref',

                    'person_post_id' =>
                        0,
                );

            continue;
        }


        $seen_xrefs[
            $xref
        ] =
            true;


        $persistent_id =
            trim(
                (string)
                    (
                        $person[
                            'persistent_id'
                        ]
                        ?? ''
                    )
            );


        if (
            $persistent_id !== ''
            && isset(
                $seen_persistent_ids[
                    $persistent_id
                ]
            )
        ) {

            $people_conflict++;

            $warnings[] =
                array(
                    'code' =>
                        'duplicate-persistent-id',

                    'xref' =>
                        $xref,

                    'persistent_id' =>
                        $persistent_id,

                    'message' =>
                        'The GEDCOM contains the same persistent person identity more than once.',
                );

            $people_plan[] =
                array(
                    'xref' =>
                        $xref,

                    'name' =>
                        (string)
                            (
                                $person['name']
                                ?? ''
                            ),

                    'action' =>
                        'conflict',

                    'reason' =>
                        'duplicate-persistent-id',

                    'person_post_id' =>
                        0,
                );

            continue;
        }


        if ( $persistent_id !== '' ) {

            $seen_persistent_ids[
                $persistent_id
            ] =
                true;
        }


        $source_key =
            jfa_import_person_source_key(
                $native_import_source_id,
                $xref
            );


        /*
         * Om importkällan inte ens finns ännu kan det
         * naturligtvis inte finnas några gamla links.
         */
        $link =
            $source
                ? jfa_get_person_source_link_by_key(
                    $source_key
                )
                : null;

        $match_reason =
            'matched-source-link';


        /*
         * Ett befintligt XREF får inte tyst byta
         * persistent identitet.
         *
         * Om både JFA:s source link och den inkommande
         * GEDCOM-posten har en persistent identitet måste
         * de beskriva samma person.
         */
        if (
            $link
            && $persistent_id !== ''
        ) {

            $stored_persistent_id =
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
                $stored_persistent_id !== ''
                && $stored_persistent_id
                    !== $persistent_id
            ) {

                $people_conflict++;

                $warnings[] =
                    array(
                        'code' =>
                            'persistent-id-mismatch',

                        'xref' =>
                            $xref,

                        'persistent_id' =>
                            $persistent_id,

                        'stored_persistent_id' =>
                            $stored_persistent_id,

                        'message' =>
                            'The GEDCOM xref matches an existing source link, but its persistent identity has changed.',
                    );

                $people_plan[] =
                    array(
                        'xref' =>
                            $xref,

                        'name' =>
                            (string)
                                (
                                    $person['name']
                                    ?? ''
                                ),

                        'action' =>
                            'conflict',

                        'reason' =>
                            'persistent-id-mismatch',

                        'person_post_id' =>
                            absint(
                                $link[
                                    'person_post_id'
                                ]
                                ?? 0
                            ),

                        'source_key' =>
                            $source_key,
                    );

                continue;
            }
        }


        if (
            ! $link
            && $source
            && $persistent_id !== ''
        ) {

            $persistent_links =
                jfa_get_person_source_links_by_persistent_id(
                    absint(
                        $source['id']
                        ?? 0
                    ),
                    $persistent_id
                );


            if (
                count(
                    $persistent_links
                ) > 1
            ) {

                $people_conflict++;

                $warnings[] =
                    array(
                        'code' =>
                            'ambiguous-persistent-id',

                        'xref' =>
                            $xref,

                        'persistent_id' =>
                            $persistent_id,

                        'message' =>
                            'The persistent source identity matches more than one existing JFA source link.',
                    );

                $people_plan[] =
                    array(
                        'xref' =>
                            $xref,

                        'name' =>
                            (string)
                                (
                                    $person['name']
                                    ?? ''
                                ),

                        'action' =>
                            'conflict',

                        'reason' =>
                            'ambiguous-persistent-id',

                        'person_post_id' =>
                            0,

                        'source_key' =>
                            $source_key,
                    );

                continue;
            }


            if (
                count(
                    $persistent_links
                ) === 1
            ) {

                $link =
                    $persistent_links[0];

                $match_reason =
                    'matched-persistent-id';
            }
        }


        if ( ! $link ) {

            $people_create++;
            $links_create++;

            $people_plan[] =
                array(
                    'xref' =>
                        $xref,

                    'name' =>
                        (string)
                            (
                                $person['name']
                                ?? ''
                            ),

                    'action' =>
                        'create',

                    'reason' =>
                        'no-source-link',

                    'person_post_id' =>
                        0,

                    'source_key' =>
                        $source_key,
                );

            continue;
        }


        $post_id =
            absint(
                $link[
                    'person_post_id'
                ]
                ?? 0
            );


        if (
            ! $post_id
            || get_post_type(
                $post_id
            ) !== 'jfa_person'
        ) {

            $people_conflict++;

            $warnings[] =
                array(
                    'code' =>
                        'stale-person-source-link',

                    'xref' =>
                        $xref,

                    'person_post_id' =>
                        $post_id,

                    'message' =>
                        'An import identity points to a JFA person that no longer exists.',
                );

            $people_plan[] =
                array(
                    'xref' =>
                        $xref,

                    'name' =>
                        (string)
                            (
                                $person['name']
                                ?? ''
                            ),

                    'action' =>
                        'conflict',

                    'reason' =>
                        'stale-source-link',

                    'person_post_id' =>
                        $post_id,

                    'source_key' =>
                        $source_key,
                );

            continue;
        }


        $people_update++;
        $links_existing++;


        $people_plan[] =
            array(
                'xref' =>
                    $xref,

                'name' =>
                    (string)
                        (
                            $person['name']
                            ?? ''
                        ),

                'action' =>
                    'update',

                'reason' =>
                    $match_reason,

                'person_post_id' =>
                    $post_id,

                'source_key' =>
                    $source_key,
            );
    }


    $structure =
        jfa_gedcom_import_plan_structure_counts(
            $normalized
        );


    return array(
        'read_only' =>
            true,

        'source' =>
            array(
                'native_import_source_id' =>
                    $native_import_source_id,

                'exists' =>
                    (bool) $source,

                'database_id' =>
                    $source
                        ? absint(
                            $source['id']
                        )
                        : 0,

                'would_create' =>
                    ! $source,

                'label' =>
                    $source
                        ? (string)
                            (
                                $source['label']
                                ?? ''
                            )
                        : '',

                'gedcom_version' =>
                    (string)
                        (
                            $normalized[
                                'source'
                            ][
                                'gedcom_version'
                            ]
                            ?? ''
                        ),

                'source_system' =>
                    (string)
                        (
                            $normalized[
                                'source'
                            ][
                                'source_system'
                            ]
                            ?? ''
                        ),

                'source_system_version' =>
                    (string)
                        (
                            $normalized[
                                'source'
                            ][
                                'source_system_version'
                            ]
                            ?? ''
                        ),

                'dialect' =>
                    (string)
                        (
                            $normalized[
                                'source'
                            ][
                                'dialect'
                            ]
                            ?? ''
                        ),
            ),

        'people' =>
            array(
                'total' =>
                    $people_total,

                'excluded' =>
                    $people_excluded,

                'create' =>
                    $people_create,

                'update' =>
                    $people_update,

                'conflict' =>
                    $people_conflict,
            ),

        'source_links' =>
            array(
                'create' =>
                    $links_create,

                'existing' =>
                    $links_existing,
            ),

        /*
         * Dessa objekt upsertas senare. Dry-run-plannern
         * ändrar dem inte och gör ännu ingen befintlig
         * family-matchning.
         */
        'native_objects' =>
            array(
                'names' =>
                    $structure['names'],

                'families' =>
                    $structure['families'],

                'family_members' =>
                    $structure[
                        'family_members'
                    ],

                'parent_child_relations' =>
                    $structure[
                        'parent_child_relations'
                    ],
            ),

        'people_plan' =>
            $people_plan,

        'warnings' =>
            array_merge(
                (array)
                    (
                        $normalized[
                            'warnings'
                        ]
                        ?? array()
                    ),
                $warnings
            ),

        'errors' =>
            (array)
                (
                    $normalized[
                        'errors'
                    ]
                    ?? array()
                ),
    );
}
