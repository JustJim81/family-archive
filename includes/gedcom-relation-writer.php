<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * GEDCOM RELATION WRITER
 * =========================================================
 *
 * Skriver det normaliserade GEDCOM-familjelagret till
 * JFA:s befintliga native relationsmodell.
 *
 * Personresolution sker ENDAST genom DB9 source links.
 *
 * Legacy single-provider postmeta används inte.
 */


/**
 * Hämta JFA-post-ID för personens source identity.
 */
function jfa_gedcom_relation_person_post_id(
    $source,
    $person_xref,
    &$cache = array()
) {

    $person_xref =
        trim(
            (string)
                $person_xref
        );


    if (
        ! is_array( $source )
        || $person_xref === ''
    ) {
        return 0;
    }


    if (
        array_key_exists(
            $person_xref,
            $cache
        )
    ) {
        return absint(
            $cache[
                $person_xref
            ]
        );
    }


    $source_key =
        jfa_import_person_source_key(
            (string)
                $source[
                    'native_import_source_id'
                ],
            $person_xref
        );


    $link =
        jfa_get_person_source_link_by_key(
            $source_key
        );


    if ( ! $link ) {

        $cache[
            $person_xref
        ] = 0;

        return 0;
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

        $cache[
            $person_xref
        ] = 0;

        return 0;
    }


    $cache[
        $person_xref
    ] =
        $post_id;


    return $post_id;
}


/**
 * Preflight före någon relationsdata ändras.
 *
 * Alla personer som refereras av FAM måste redan ha
 * skrivits och source-länkats.
 */
function jfa_gedcom_relation_preflight(
    $source,
    $normalized
) {

    $required =
        array();

    $missing_family_ids =
        array();


    foreach (
        (array)
            (
                $normalized[
                    'families'
                ]
                ?? array()
            )
        as $family
    ) {

        $family_xref =
            trim(
                (string)
                    (
                        $family['xref']
                        ?? ''
                    )
            );


        if ( $family_xref === '' ) {

            $missing_family_ids[] =
                '[missing]';

            continue;
        }


        foreach (
            (array)
                (
                    $family[
                        'partners'
                    ]
                    ?? array()
                )
            as $partner
        ) {

            $xref =
                trim(
                    (string)
                        (
                            $partner[
                                'person_xref'
                            ]
                            ?? ''
                        )
                );


            if ( $xref !== '' ) {
                $required[$xref] = true;
            }
        }


        foreach (
            (array)
                (
                    $family[
                        'children'
                    ]
                    ?? array()
                )
            as $child
        ) {

            $xref =
                trim(
                    (string)
                        (
                            $child[
                                'person_xref'
                            ]
                            ?? ''
                        )
                );


            if ( $xref !== '' ) {
                $required[$xref] = true;
            }


            foreach (
                (array)
                    (
                        $child[
                            'parent_relations'
                        ]
                        ?? array()
                    )
                as $relation
            ) {

                $parent_xref =
                    trim(
                        (string)
                            (
                                $relation[
                                    'parent_xref'
                                ]
                                ?? ''
                            )
                    );


                if ( $parent_xref !== '' ) {
                    $required[$parent_xref] = true;
                }
            }
        }
    }


    if ( $missing_family_ids ) {

        return new WP_Error(
            'jfa_gedcom_relation_missing_family_xref',
            __(
                'At least one GEDCOM family has no stable xref.',
                'family-archive'
            )
        );
    }


    $cache =
        array();

    $missing =
        array();


    foreach (
        array_keys(
            $required
        )
        as $xref
    ) {

        if (
            ! jfa_gedcom_relation_person_post_id(
                $source,
                $xref,
                $cache
            )
        ) {
            $missing[] = $xref;
        }
    }


    if ( $missing ) {

        return new WP_Error(
            'jfa_gedcom_relation_missing_people',
            sprintf(
                /* translators: %d: Number of GEDCOM person references without JFA source links. */
                __(
                    '%d GEDCOM person references do not yet have JFA source links.',
                    'family-archive'
                ),
                count(
                    $missing
                )
            ),
            array(
                'missing_xrefs' =>
                    $missing,
            )
        );
    }


    return true;
}


/**
 * Parent-family-map från INDI/FAMC.
 *
 * Ett barn får automatisk primary parent family endast
 * om exakt EN FAMC finns.
 *
 * Om GEDCOM anger flera FAMC väljer JFA inte godtyckligt
 * vilken som är primär.
 */
function jfa_gedcom_parent_family_map(
    $normalized
) {

    $result =
        array();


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

        $xref =
            trim(
                (string)
                    (
                        $person['xref']
                        ?? ''
                    )
            );


        if ( $xref === '' ) {
            continue;
        }


        $families =
            array();


        foreach (
            (array)
                (
                    $person[
                        'parent_families'
                    ]
                    ?? array()
                )
            as $family
        ) {

            $family_xref =
                trim(
                    (string)
                        (
                            $family[
                                'family_xref'
                            ]
                            ?? ''
                        )
                );


            if ( $family_xref !== '' ) {
                $families[
                    $family_xref
                ] = true;
            }
        }


        $result[$xref] =
            array_keys(
                $families
            );
    }


    return $result;
}


/**
 * Synka normaliserade GEDCOM-familjer till native core.
 */
function jfa_gedcom_sync_relations(
    $import_source_id,
    $normalized
) {

    $import_source_id =
        absint(
            $import_source_id
        );


    if ( ! is_array( $normalized ) ) {

        return new WP_Error(
            'jfa_gedcom_relations_invalid_document',
            __(
                'The normalized GEDCOM document is invalid.',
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
            'jfa_gedcom_relations_source_missing',
            __(
                'The import source does not exist.',
                'family-archive'
            )
        );
    }


    $preflight =
        jfa_gedcom_relation_preflight(
            $source,
            $normalized
        );


    if ( is_wp_error( $preflight ) ) {
        return $preflight;
    }


    $provider_id =
        'gedcom';

    $tree_id =
        (string)
            $source[
                'native_import_source_id'
            ];


    /*
     * Endast relationer från denna logiska GEDCOM-källa.
     */
    jfa_mark_native_import_relations_inactive(
        $provider_id,
        $tree_id
    );


    $parent_family_map =
        jfa_gedcom_parent_family_map(
            $normalized
        );


    $profile_cache =
        array();


    $stats =
        array(
            'families' =>
                0,

            'partner_members' =>
                0,

            'child_members' =>
                0,

            'parent_child_relations' =>
                0,

            'errors' =>
                0,
        );


    foreach (
        (array)
            (
                $normalized[
                    'families'
                ]
                ?? array()
            )
        as $family
    ) {

        $family_xref =
            trim(
                (string)
                    (
                        $family['xref']
                        ?? ''
                    )
            );


        $family_id =
            jfa_upsert_native_imported_family(
                $provider_id,
                $tree_id,
                $family_xref,
                $family[
                    'source_raw'
                ]
                ?? $family,
                $family[
                    'persistent_id'
                ]
                ?? ''
            );


        if ( ! $family_id ) {

            $stats['errors']++;

            continue;
        }


        $stats['families']++;


        /*
         * ---------------------------------------------
         * PARTNERS
         * ---------------------------------------------
         */

        $resolved_partners =
            array();


        foreach (
            (array)
                (
                    $family[
                        'partners'
                    ]
                    ?? array()
                )
            as $index => $partner
        ) {

            $xref =
                trim(
                    (string)
                        (
                            $partner[
                                'person_xref'
                            ]
                            ?? ''
                        )
                );


            $post_id =
                jfa_gedcom_relation_person_post_id(
                    $source,
                    $xref,
                    $profile_cache
                );


            if ( ! $post_id ) {

                $stats['errors']++;

                continue;
            }


            $source_role =
                sanitize_key(
                    (string)
                        (
                            $partner[
                                'source_role'
                            ]
                            ?? ''
                        )
                );


            $member_id =
                jfa_upsert_native_imported_family_member(
                    $provider_id,
                    $tree_id,
                    $family_xref,
                    $family_id,
                    $xref,
                    $post_id,
                    'partner',
                    $source_role,
                    absint(
                        $index
                    ),
                    false,
                    $partner[
                        'source_raw'
                    ]
                    ?? $partner
                );


            if ( ! $member_id ) {

                $stats['errors']++;

                continue;
            }


            $stats[
                'partner_members'
            ]++;


            $resolved_partners[
                $xref
            ] =
                array(
                    'xref' =>
                        $xref,

                    'post_id' =>
                        $post_id,

                    'source_role' =>
                        $source_role,
                );
        }


        /*
         * ---------------------------------------------
         * CHILDREN
         * ---------------------------------------------
         */

        foreach (
            (array)
                (
                    $family[
                        'children'
                    ]
                    ?? array()
                )
            as $index => $child
        ) {

            $child_xref =
                trim(
                    (string)
                        (
                            $child[
                                'person_xref'
                            ]
                            ?? ''
                        )
                );


            $child_post_id =
                jfa_gedcom_relation_person_post_id(
                    $source,
                    $child_xref,
                    $profile_cache
                );


            if ( ! $child_post_id ) {

                $stats['errors']++;

                continue;
            }


            /*
             * Exakt en FAMC = säkert primary.
             *
             * Flera FAMC = ingen automatisk primary.
             */
            $child_parent_families =
                $parent_family_map[
                    $child_xref
                ]
                ?? array();


            $is_primary =
                count(
                    $child_parent_families
                ) === 1
                && (
                    (string)
                        $child_parent_families[0]
                    === $family_xref
                );


            $member_id =
                jfa_upsert_native_imported_family_member(
                    $provider_id,
                    $tree_id,
                    $family_xref,
                    $family_id,
                    $child_xref,
                    $child_post_id,
                    'child',
                    'child',
                    absint(
                        $index
                    ),
                    $is_primary,
                    $child[
                        'source_raw'
                    ]
                    ?? $child
                );


            if ( ! $member_id ) {

                $stats['errors']++;

                continue;
            }


            $stats[
                'child_members'
            ]++;


            /*
             * -----------------------------------------
             * PARENT <-> CHILD
             * -----------------------------------------
             */

            foreach (
                (array)
                    (
                        $child[
                            'parent_relations'
                        ]
                        ?? array()
                    )
                as $relation
            ) {

                $parent_xref =
                    trim(
                        (string)
                            (
                                $relation[
                                    'parent_xref'
                                ]
                                ?? ''
                            )
                    );


                if (
                    ! isset(
                        $resolved_partners[
                            $parent_xref
                        ]
                    )
                ) {

                    $stats['errors']++;

                    continue;
                }


                $parent =
                    $resolved_partners[
                        $parent_xref
                    ];


                $relation_id =
                    jfa_upsert_native_imported_parent_child_relation(
                        $provider_id,
                        $tree_id,
                        $family_xref,
                        $family_id,
                        $parent_xref,
                        $parent[
                            'post_id'
                        ],
                        $child_xref,
                        $child_post_id,
                        (string)
                            (
                                $relation[
                                    'source_parent_role'
                                ]
                                ?? $parent[
                                    'source_role'
                                ]
                            ),
                        (string)
                            (
                                $relation[
                                    'source_relation_type'
                                ]
                                ?? ''
                            ),
                        '',
                        array(
                            'family' =>
                                $family[
                                    'source_raw'
                                ]
                                ?? $family,

                            'child' =>
                                $child[
                                    'source_raw'
                                ]
                                ?? $child,

                            'relation' =>
                                $relation,
                        ),
                        (string)
                            (
                                $relation[
                                    'relation_type'
                                ]
                                ?? 'unknown'
                            )
                    );


                if ( ! $relation_id ) {

                    $stats['errors']++;

                    continue;
                }


                $stats[
                    'parent_child_relations'
                ]++;
            }
        }
    }


    return $stats;
}
