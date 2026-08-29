<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * GEDCOM EVENT WRITER
 * =========================================================
 *
 * Adapter mellan normaliserad GEDCOM och JFA:s native
 * eventmodell.
 *
 * Eventets permanenta importerade identitet bygger på:
 *
 * - logisk importkälla
 * - JFA:s stabila native owner-identitet
 * - eventtyp
 * - occurrence
 *
 * GEDCOM XREF används som aktuell källreferens, men avgör
 * inte eventets permanenta JFA-identitet.
 */


/**
 * Stabil source key för ett GEDCOM-event.
 *
 * JFA owner UUID används i stället för GEDCOM XREF.
 */
function jfa_gedcom_event_source_key(
    $source,
    $owner_type,
    $owner_native_id,
    $event_tag,
    $occurrence = 0
) {

    if ( ! is_array( $source ) ) {
        return '';
    }


    $source_id =
        trim(
            (string)
                (
                    $source[
                        'native_import_source_id'
                    ]
                    ?? ''
                )
        );

    $owner_type =
        sanitize_key(
            (string) $owner_type
        );

    $owner_native_id =
        trim(
            (string) $owner_native_id
        );

    $event_tag =
        strtoupper(
            trim(
                (string) $event_tag
            )
        );

    $occurrence =
        absint(
            $occurrence
        );


    if (
        $source_id === ''
        || ! in_array(
            $owner_type,
            array(
                'person',
                'family',
            ),
            true
        )
        || $owner_native_id === ''
        || $event_tag === ''
    ) {
        return '';
    }


    return hash(
        'sha256',
        implode(
            '|',
            array(
                'gedcom-event-v1',
                $source_id,
                $owner_type,
                $owner_native_id,
                $event_tag,
                (string) $occurrence,
            )
        )
    );
}


/**
 * Läsbar aktuell källidentitet för eventet.
 *
 * Denna får ändras när exempelvis GEDCOM XREF ändras.
 * source_key ovan är den permanenta importerade identiteten.
 */
function jfa_gedcom_event_source_event_id(
    $owner_type,
    $owner_xref,
    $event_tag,
    $occurrence = 0
) {

    $owner_type =
        sanitize_key(
            (string) $owner_type
        );

    $owner_xref =
        trim(
            (string) $owner_xref
        );

    $event_tag =
        strtoupper(
            trim(
                (string) $event_tag
            )
        );

    $occurrence =
        absint(
            $occurrence
        );


    if (
        $owner_type === ''
        || $owner_xref === ''
        || $event_tag === ''
    ) {
        return '';
    }


    return sprintf(
        '%s:%s:%s:%d',
        $owner_type,
        $owner_xref,
        $event_tag,
        $occurrence
    );
}


/**
 * GEDCOM-tag till JFA:s interna eventtyp.
 */
function jfa_gedcom_event_type(
    $event_tag
) {

    $event_tag =
        strtoupper(
            trim(
                (string) $event_tag
            )
        );


    $map =
        array(
            'BIRT' =>
                'birth',

            'DEAT' =>
                'death',

            'MARR' =>
                'marriage',
        );


    return (string)
        (
            $map[
                $event_tag
            ]
            ?? ''
        );
}


/**
 * Hämta JFA-person via GEDCOM XREF.
 */
function jfa_gedcom_event_person_post_id(
    $source,
    $person_xref,
    &$cache = array()
) {

    $person_xref =
        trim(
            (string) $person_xref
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
                (
                    $source[
                        'native_import_source_id'
                    ]
                    ?? ''
                ),
            $person_xref
        );


    if ( $source_key === '' ) {

        $cache[
            $person_xref
        ] = 0;

        return 0;
    }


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
 * Hämta hela JFA-familjeraden via GEDCOM FAM XREF.
 */
function jfa_gedcom_event_family_row(
    $source,
    $family_xref,
    &$cache = array()
) {

    $family_xref =
        trim(
            (string) $family_xref
        );


    if (
        ! is_array( $source )
        || $family_xref === ''
    ) {
        return null;
    }


    if (
        array_key_exists(
            $family_xref,
            $cache
        )
    ) {
        return $cache[
            $family_xref
        ];
    }


    $tree_id =
        trim(
            (string)
                (
                    $source[
                        'native_import_source_id'
                    ]
                    ?? ''
                )
        );


    if ( $tree_id === '' ) {

        $cache[
            $family_xref
        ] = null;

        return null;
    }


    $source_key =
        jfa_native_relation_source_key(
            'family',
            'gedcom',
            $tree_id,
            $family_xref
        );


    if ( $source_key === '' ) {

        $cache[
            $family_xref
        ] = null;

        return null;
    }


    global $wpdb;

    $table =
        jfa_native_families_table_name();


    $row =
        $wpdb->get_row(
            $wpdb->prepare(
                "SELECT *
                 FROM {$table}
                 WHERE source_key = %s
                 LIMIT 1",
                $source_key
            ),
            ARRAY_A
        );


    $cache[
        $family_xref
    ] =
        is_array( $row )
            ? $row
            : null;


    return $cache[
        $family_xref
    ];
}


/**
 * Hämta numeriskt JFA family_id via GEDCOM FAM XREF.
 */
function jfa_gedcom_event_family_id(
    $source,
    $family_xref,
    &$cache = array()
) {

    $row =
        jfa_gedcom_event_family_row(
            $source,
            $family_xref,
            $cache
        );


    return is_array( $row )
        ? absint(
            $row[
                'id'
            ]
            ?? 0
        )
        : 0;
}


/**
 * Preflight.
 *
 * Alla eventägare måste redan ha skapats av person- och
 * relationslagren innan eventdata ändras.
 */
function jfa_gedcom_event_preflight(
    $source,
    $normalized
) {

    $person_cache =
        array();

    $family_cache =
        array();

    $people =
        array();

    $families =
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

        if (
            empty( $person['birth'] )
            && empty( $person['death'] )
        ) {
            continue;
        }


        $xref =
            trim(
                (string)
                    (
                        $person[
                            'xref'
                        ]
                        ?? ''
                    )
            );


        $post_id =
            jfa_gedcom_event_person_post_id(
                $source,
                $xref,
                $person_cache
            );


        if ( ! $post_id ) {

            return new WP_Error(
                'jfa_gedcom_event_person_missing',
                sprintf(
                    /* translators: %s: GEDCOM event owner reference from the source file. */
                    __(
                        'Could not resolve the GEDCOM event owner %s.',
                        'family-archive'
                    ),
                    $xref
                )
            );
        }


        $native_id =
            jfa_get_person_native_id(
                $post_id
            );


        if ( $native_id === '' ) {

            return new WP_Error(
                'jfa_gedcom_event_person_identity_missing',
                sprintf(
                    /* translators: %s: GEDCOM event owner reference from the source file. */
                    __(
                        'The GEDCOM event owner %s has no native JFA identity.',
                        'family-archive'
                    ),
                    $xref
                )
            );
        }


        $people[
            $xref
        ] =
            array(
                'post_id' =>
                    $post_id,

                'native_id' =>
                    $native_id,
            );
    }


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

        if (
            empty(
                $family[
                    'marriage'
                ]
            )
        ) {
            continue;
        }


        $xref =
            trim(
                (string)
                    (
                        $family[
                            'xref'
                        ]
                        ?? ''
                    )
            );


        $row =
            jfa_gedcom_event_family_row(
                $source,
                $xref,
                $family_cache
            );


        if ( ! is_array( $row ) ) {

            return new WP_Error(
                'jfa_gedcom_event_family_missing',
                sprintf(
                    /* translators: %s: GEDCOM family reference from the source file. */
                    __(
                        'Could not resolve the GEDCOM event family %s.',
                        'family-archive'
                    ),
                    $xref
                )
            );
        }


        $family_id =
            absint(
                $row[
                    'id'
                ]
                ?? 0
            );

        $native_id =
            trim(
                (string)
                    (
                        $row[
                            'native_family_id'
                        ]
                        ?? ''
                    )
            );


        if (
            ! $family_id
            || $native_id === ''
        ) {

            return new WP_Error(
                'jfa_gedcom_event_family_identity_missing',
                sprintf(
                    /* translators: %s: GEDCOM family reference from the source file. */
                    __(
                        'The GEDCOM event family %s has no native JFA identity.',
                        'family-archive'
                    ),
                    $xref
                )
            );
        }


        $families[
            $xref
        ] =
            array(
                'family_id' =>
                    $family_id,

                'native_id' =>
                    $native_id,
            );
    }


    return array(
        'people' =>
            $people,

        'families' =>
            $families,
    );
}


/**
 * Skriv ett normaliserat GEDCOM-event.
 */
function jfa_gedcom_upsert_event(
    $import_source_id,
    $source,
    $owner_type,
    $owner_xref,
    $owner_id,
    $owner_native_id,
    $event,
    $occurrence = 0
) {

    if ( ! is_array( $event ) ) {

        return new WP_Error(
            'jfa_gedcom_event_invalid',
            __(
                'The normalized GEDCOM event is invalid.',
                'family-archive'
            )
        );
    }


    $event_tag =
        strtoupper(
            trim(
                (string)
                    (
                        $event[
                            'tag'
                        ]
                        ?? ''
                    )
            )
        );


    $event_type =
        jfa_gedcom_event_type(
            $event_tag
        );


    if ( $event_type === '' ) {

        return new WP_Error(
            'jfa_gedcom_event_unsupported_type',
            sprintf(
                /* translators: %s: GEDCOM event type or tag. */
                __(
                    'Unsupported GEDCOM event type: %s.',
                    'family-archive'
                ),
                $event_tag
            )
        );
    }


    $source_key =
        jfa_gedcom_event_source_key(
            $source,
            $owner_type,
            $owner_native_id,
            $event_tag,
            $occurrence
        );


    $source_event_id =
        jfa_gedcom_event_source_event_id(
            $owner_type,
            $owner_xref,
            $event_tag,
            $occurrence
        );


    if (
        $source_key === ''
        || $source_event_id === ''
    ) {

        return new WP_Error(
            'jfa_gedcom_event_identity_missing',
            __(
                'Could not create the GEDCOM event identity.',
                'family-archive'
            )
        );
    }


    $args =
        array(
            'import_source_id' =>
                absint(
                    $import_source_id
                ),

            'event_type' =>
                $event_type,

            'event_date' =>
                (string)
                    (
                        $event[
                            'date'
                        ]
                        ?? ''
                    ),

            'event_place' =>
                (string)
                    (
                        $event[
                            'place'
                        ]
                        ?? ''
                    ),

            'event_description' =>
                '',

            'source_event_id' =>
                $source_event_id,

            'source_key' =>
                $source_key,

            'source_raw' =>
                (
                    $event[
                        'source_raw'
                    ]
                    ?? $event
                ),
        );


    if ( $owner_type === 'person' ) {

        $args[
            'person_post_id'
        ] =
            absint(
                $owner_id
            );

    } elseif ( $owner_type === 'family' ) {

        $args[
            'family_id'
        ] =
            absint(
                $owner_id
            );

    } else {

        return new WP_Error(
            'jfa_gedcom_event_invalid_owner_type',
            __(
                'The GEDCOM event owner type is invalid.',
                'family-archive'
            )
        );
    }


    return jfa_upsert_imported_event(
        $args
    );
}


/**
 * Synkronisera GEDCOM-events till JFA.
 *
 * Första implementationen omfattar:
 *
 * - BIRT
 * - DEAT
 * - MARR
 *
 * Normaliseraren exponerar för närvarande första
 * förekomsten av respektive event, därför är occurrence
 * 0 i denna version.
 */
function jfa_gedcom_sync_events(
    $import_source_id,
    $normalized
) {

    $import_source_id =
        absint(
            $import_source_id
        );


    if ( ! is_array( $normalized ) ) {

        return new WP_Error(
            'jfa_gedcom_events_invalid_document',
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
            'jfa_gedcom_events_source_missing',
            __(
                'The import source does not exist.',
                'family-archive'
            )
        );
    }


    $owners =
        jfa_gedcom_event_preflight(
            $source,
            $normalized
        );


    if ( is_wp_error( $owners ) ) {
        return $owners;
    }


    $deactivated =
        jfa_mark_imported_events_inactive(
            $import_source_id
        );


    if ( is_wp_error( $deactivated ) ) {
        return $deactivated;
    }


    $stats =
        array(
            'processed' =>
                0,

            'created' =>
                0,

            'updated' =>
                0,

            'deactivated_before_reimport' =>
                absint(
                    $deactivated
                ),

            'errors' =>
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

        $xref =
            trim(
                (string)
                    (
                        $person[
                            'xref'
                        ]
                        ?? ''
                    )
            );


        foreach (
            array(
                'birth',
                'death',
            )
            as $event_key
        ) {

            $event =
                $person[
                    $event_key
                ]
                ?? null;


            if ( ! is_array( $event ) ) {
                continue;
            }


            $owner =
                $owners[
                    'people'
                ][
                    $xref
                ]
                ?? null;


            if ( ! is_array( $owner ) ) {

                return new WP_Error(
                    'jfa_gedcom_event_owner_map_missing',
                    __(
                        'A preflighted GEDCOM event owner could not be found.',
                        'family-archive'
                    )
                );
            }


            $result =
                jfa_gedcom_upsert_event(
                    $import_source_id,
                    $source,
                    'person',
                    $xref,
                    $owner[
                        'post_id'
                    ],
                    $owner[
                        'native_id'
                    ],
                    $event,
                    0
                );


            if ( is_wp_error( $result ) ) {
                return $result;
            }


            $stats[
                'processed'
            ]++;


            if (
                (
                    $result[
                        'action'
                    ]
                    ?? ''
                ) === 'create'
            ) {
                $stats[
                    'created'
                ]++;
            } else {
                $stats[
                    'updated'
                ]++;
            }
        }
    }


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

        $event =
            $family[
                'marriage'
            ]
            ?? null;


        if ( ! is_array( $event ) ) {
            continue;
        }


        $xref =
            trim(
                (string)
                    (
                        $family[
                            'xref'
                        ]
                        ?? ''
                    )
            );


        $owner =
            $owners[
                'families'
            ][
                $xref
            ]
            ?? null;


        if ( ! is_array( $owner ) ) {

            return new WP_Error(
                'jfa_gedcom_event_family_map_missing',
                __(
                    'A preflighted GEDCOM event family could not be found.',
                    'family-archive'
                )
            );
        }


        $result =
            jfa_gedcom_upsert_event(
                $import_source_id,
                $source,
                'family',
                $xref,
                $owner[
                    'family_id'
                ],
                $owner[
                    'native_id'
                ],
                $event,
                0
            );


        if ( is_wp_error( $result ) ) {
            return $result;
        }


        $stats[
            'processed'
        ]++;


        if (
            (
                $result[
                    'action'
                ]
                ?? ''
            ) === 'create'
        ) {
            $stats[
                'created'
            ]++;
        } else {
            $stats[
                'updated'
            ]++;
        }
    }


    return $stats;
}
