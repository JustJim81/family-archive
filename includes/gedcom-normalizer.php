<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * GEDCOM NORMALIZER
 * =========================================================
 *
 * Översätter det generella GEDCOM-trädet till ett
 * provideroberoende mellanformat som senare kan matas in
 * i JFA:s native modeller.
 *
 * Detta lager är fortfarande helt read-only.
 *
 * Det skapar inga WordPress-poster och skriver inte till
 * några JFA-tabeller.
 */


/**
 * Hämta alla direkta barn med en viss tagg.
 */
function jfa_gedcom_normalizer_children(
    $node,
    $tag
) {

    $result =
        array();

    $tag =
        strtoupper(
            trim(
                (string) $tag
            )
        );


    foreach (
        (array)
            (
                $node['children']
                ?? array()
            )
        as $child
    ) {

        if (
            ($child['tag'] ?? '')
            === $tag
        ) {
            $result[] =
                $child;
        }
    }


    return $result;
}


/**
 * Första direkta child-värdet.
 */
function jfa_gedcom_normalizer_child_value(
    $node,
    $tag
) {

    $child =
        jfa_gedcom_first_child(
            $node,
            $tag
        );


    if ( ! $child ) {
        return '';
    }


    return trim(
        jfa_gedcom_node_text(
            $child
        )
    );
}


/**
 * Klassisk GEDCOM NAME-form:
 *
 * Anna Maria /Andersson/
 *
 * används när GIVN/SURN saknas.
 */
function jfa_gedcom_parse_name_value(
    $value
) {

    $value =
        trim(
            (string) $value
        );


    $result =
        array(
            'full_name' =>
                trim(
                    str_replace(
                        '/',
                        '',
                        $value
                    )
                ),

            'given' =>
                '',

            'surname' =>
                '',

            'suffix' =>
                '',
        );


    if (
        preg_match(
            '/^(.*?)\/(.*?)\/(.*)$/u',
            $value,
            $matches
        )
    ) {

        $result['given'] =
            trim(
                $matches[1]
            );

        $result['surname'] =
            trim(
                $matches[2]
            );

        $result['suffix'] =
            trim(
                $matches[3]
            );


        $parts =
            array_filter(
                array(
                    $result['given'],
                    $result['surname'],
                    $result['suffix'],
                ),
                function( $part ) {
                    return $part !== '';
                }
            );


        $result['full_name'] =
            implode(
                ' ',
                $parts
            );
    }


    return $result;
}


/**
 * Översätt GEDCOM-namntyp till JFA:s namnmodell.
 *
 * Okända värden bevaras separat som source_type.
 */
function jfa_gedcom_normalize_name_type(
    $source_type
) {

    $value =
        strtolower(
            trim(
                (string) $source_type
            )
        );


    $map =
        array(
            'birth' =>
                'birth',

            'maiden' =>
                'birth',

            'married' =>
                'married',

            'change' =>
                'changed',

            'changed' =>
                'changed',

            'used' =>
                'used',

            'aka' =>
                'alias',

            'alias' =>
                'alias',
        );


    return $map[ $value ]
        ?? 'unknown';
}


/**
 * Normalisera en NAME-node.
 */
function jfa_gedcom_normalize_name(
    $node,
    $index = 0
) {

    $parsed =
        jfa_gedcom_parse_name_value(
            (string)
                (
                    $node['value']
                    ?? ''
                )
        );


    $given =
        jfa_gedcom_normalizer_child_value(
            $node,
            'GIVN'
        );

    $surname =
        jfa_gedcom_normalizer_child_value(
            $node,
            'SURN'
        );


    if ( $given === '' ) {
        $given =
            $parsed['given'];
    }


    if ( $surname === '' ) {
        $surname =
            $parsed['surname'];
    }


    $full_name =
        $parsed['full_name'];


    if (
        $full_name === ''
        && (
            $given !== ''
            || $surname !== ''
        )
    ) {

        $full_name =
            trim(
                $given .
                ' ' .
                $surname
            );
    }


    $source_type =
        jfa_gedcom_normalizer_child_value(
            $node,
            'TYPE'
        );


    return array(
        'full_name' =>
            $full_name,

        'first_name' =>
            $given,

        'last_name' =>
            $surname,

        'suffix' =>
            $parsed['suffix'],

        'type' =>
            jfa_gedcom_normalize_name_type(
                $source_type
            ),

        'source_type' =>
            $source_type,

        /*
         * Första NAME är GEDCOM-källans primära/default-
         * namn. Det betyder inte automatiskt födelsenamn.
         */
        'source_primary' =>
            absint( $index ) === 0,

        'source_raw' =>
            $node,
    );
}


/**
 * Normalisera ett datum/plats-event.
 *
 * Datum bevaras fortfarande som text.
 */
function jfa_gedcom_normalize_event(
    $node
) {

    if ( ! is_array( $node ) ) {
        return null;
    }


    return array(
        'tag' =>
            (string)
                (
                    $node['tag']
                    ?? ''
                ),

        'value' =>
            trim(
                (string)
                    (
                        $node['value']
                        ?? ''
                    )
            ),

        'date' =>
            jfa_gedcom_normalizer_child_value(
                $node,
                'DATE'
            ),

        'place' =>
            jfa_gedcom_normalizer_child_value(
                $node,
                'PLAC'
            ),

        'type' =>
            jfa_gedcom_normalizer_child_value(
                $node,
                'TYPE'
            ),

        'source_raw' =>
            $node,
    );
}


/**
 * Relationstyp till JFA:s interna vokabulär.
 */
function jfa_gedcom_normalize_relation_type(
    $value
) {

    $value =
        strtolower(
            trim(
                (string) $value
            )
        );


    $map =
        array(
            'natural' =>
                'biological',

            'birth' =>
                'biological',

            'biological' =>
                'biological',

            'adopted' =>
                'adoptive',

            'adoptive' =>
                'adoptive',

            'adoption' =>
                'adoptive',

            'foster' =>
                'foster',

            'step' =>
                'step',

            'stepchild' =>
                'step',
        );


    if ( $value === '' ) {
        return 'unknown';
    }


    return $map[ $value ]
        ?? 'other';
}


/**
 * Normalisera en personpost.
 */
function jfa_gedcom_normalize_person_record(
    $record
) {

    $names =
        array();


    foreach (
        jfa_gedcom_normalizer_children(
            $record,
            'NAME'
        )
        as $index => $name_node
    ) {

        $names[] =
            jfa_gedcom_normalize_name(
                $name_node,
                $index
            );
    }


    $birth_node =
        jfa_gedcom_first_child(
            $record,
            'BIRT'
        );

    $death_node =
        jfa_gedcom_first_child(
            $record,
            'DEAT'
        );


    $birth =
        $birth_node
            ? jfa_gedcom_normalize_event(
                $birth_node
            )
            : null;

    $death =
        $death_node
            ? jfa_gedcom_normalize_event(
                $death_node
            )
            : null;


    $parent_families =
        array();


    foreach (
        jfa_gedcom_normalizer_children(
            $record,
            'FAMC'
        )
        as $famc
    ) {

        $pedi =
            jfa_gedcom_normalizer_child_value(
                $famc,
                'PEDI'
            );


        $parent_families[] =
            array(
                'family_xref' =>
                    trim(
                        (string)
                            (
                                $famc['value']
                                ?? ''
                            )
                    ),

                'source_relation_type' =>
                    $pedi,

                'relation_type' =>
                    jfa_gedcom_normalize_relation_type(
                        $pedi
                    ),

                'source_raw' =>
                    $famc,
            );
    }


    $spouse_families =
        array();


    foreach (
        jfa_gedcom_normalizer_children(
            $record,
            'FAMS'
        )
        as $fams
    ) {

        $spouse_families[] =
            trim(
                (string)
                    (
                        $fams['value']
                        ?? ''
                    )
            );
    }


    $aliases =
        array();


    foreach (
        jfa_gedcom_normalizer_children(
            $record,
            'ALIA'
        )
        as $alias
    ) {

        $aliases[] =
            trim(
                jfa_gedcom_node_text(
                    $alias
                )
            );
    }


    $primary_name =
        $names[0]
        ?? array(
            'full_name' =>
                '',

            'first_name' =>
                '',

            'last_name' =>
                '',
        );


    return array(
        'xref' =>
            trim(
                (string)
                    (
                        $record['xref']
                        ?? ''
                    )
            ),

        'persistent_id' =>
            trim(
                jfa_gedcom_normalizer_child_value(
                    $record,
                    '_UID'
                )
            ),

        'name' =>
            (string)
                (
                    $primary_name[
                        'full_name'
                    ]
                    ?? ''
                ),

        'first_name' =>
            (string)
                (
                    $primary_name[
                        'first_name'
                    ]
                    ?? ''
                ),

        'last_name' =>
            (string)
                (
                    $primary_name[
                        'last_name'
                    ]
                    ?? ''
                ),

        'names' =>
            $names,

        /*
         * Kön bevaras som källvärde. Normaliseraren använder
         * det inte för att avgöra föräldraskap.
         */
        'sex' =>
            jfa_gedcom_normalizer_child_value(
                $record,
                'SEX'
            ),

        'birth' =>
            $birth,

        'death' =>
            $death,

        'birth_date' =>
            $birth
                ? $birth['date']
                : '',

        'birth_place' =>
            $birth
                ? $birth['place']
                : '',

        'death_date' =>
            $death
                ? $death['date']
                : '',

        'death_place' =>
            $death
                ? $death['place']
                : '',

        /*
         * Avsaknad av DEAT betyder inte säkert att personen
         * lever. Därför är detta ännu ett okänt värde.
         */
        'living' =>
            null,

        'parent_families' =>
            $parent_families,

        'spouse_families' =>
            array_values(
                array_filter(
                    $spouse_families
                )
            ),

        'aliases' =>
            array_values(
                array_filter(
                    $aliases
                )
            ),

        'source_raw' =>
            $record,
    );
}


/**
 * Relationer som ligger direkt under FAM/CHIL.
 */
function jfa_gedcom_normalize_child_record(
    $child_node,
    $partners
) {

    $child_xref =
        trim(
            (string)
                (
                    $child_node['value']
                    ?? ''
                )
        );


    $frel =
        jfa_gedcom_normalizer_child_value(
            $child_node,
            '_FREL'
        );

    $mrel =
        jfa_gedcom_normalizer_child_value(
            $child_node,
            '_MREL'
        );

    $pedi =
        jfa_gedcom_normalizer_child_value(
            $child_node,
            'PEDI'
        );


    $parent_relations =
        array();


    foreach (
        (array) $partners
        as $partner
    ) {

        $parent_xref =
            (string)
                (
                    $partner['person_xref']
                    ?? ''
                );

        $source_role =
            (string)
                (
                    $partner['source_role']
                    ?? ''
                );


        if ( $parent_xref === '' ) {
            continue;
        }


        $source_relation_type =
            '';

        $relation_source =
            '';


        if (
            $source_role === 'husband'
            && $frel !== ''
        ) {

            $source_relation_type =
                $frel;

            $relation_source =
                '_FREL';

        } elseif (
            $source_role === 'wife'
            && $mrel !== ''
        ) {

            $source_relation_type =
                $mrel;

            $relation_source =
                '_MREL';

        } elseif (
            $pedi !== ''
        ) {

            /*
             * Vissa exporter, bl.a. vår MacFamilyTree-fil,
             * lägger PEDI under FAM/CHIL. Då gäller värdet
             * barnets relation till familjen.
             */
            $source_relation_type =
                $pedi;

            $relation_source =
                'PEDI';
        }


        $parent_relations[] =
            array(
                'parent_xref' =>
                    $parent_xref,

                'source_parent_role' =>
                    $source_role,

                'relation_type' =>
                    jfa_gedcom_normalize_relation_type(
                        $source_relation_type
                    ),

                'source_relation_type' =>
                    $source_relation_type,

                'relation_source' =>
                    $relation_source,
            );
    }


    return array(
        'person_xref' =>
            $child_xref,

        'parent_relations' =>
            $parent_relations,

        'source_frel' =>
            $frel,

        'source_mrel' =>
            $mrel,

        'source_pedi' =>
            $pedi,

        'source_raw' =>
            $child_node,
    );
}


/**
 * Normalisera en familj.
 */
function jfa_gedcom_normalize_family_record(
    $record
) {

    $partners =
        array();


    foreach (
        array(
            'HUSB' =>
                'husband',

            'WIFE' =>
                'wife',
        )
        as $tag => $source_role
    ) {

        foreach (
            jfa_gedcom_normalizer_children(
                $record,
                $tag
            )
            as $partner
        ) {

            $partners[] =
                array(
                    'person_xref' =>
                        trim(
                            (string)
                                (
                                    $partner['value']
                                    ?? ''
                                )
                        ),

                    /*
                     * Detta är endast källmetadata.
                     * JFA:s interna familjemodell är inte
                     * beroende av husband/wife.
                     */
                    'source_role' =>
                        $source_role,

                    'source_raw' =>
                        $partner,
                );
        }
    }


    $children =
        array();


    foreach (
        jfa_gedcom_normalizer_children(
            $record,
            'CHIL'
        )
        as $child
    ) {

        $children[] =
            jfa_gedcom_normalize_child_record(
                $child,
                $partners
            );
    }


    $marriage_node =
        jfa_gedcom_first_child(
            $record,
            'MARR'
        );


    return array(
        'xref' =>
            trim(
                (string)
                    (
                        $record['xref']
                        ?? ''
                    )
            ),

        'persistent_id' =>
            trim(
                jfa_gedcom_normalizer_child_value(
                    $record,
                    '_UID'
                )
            ),

        'partners' =>
            $partners,

        'children' =>
            $children,

        'marriage' =>
            $marriage_node
                ? jfa_gedcom_normalize_event(
                    $marriage_node
                )
                : null,

        'source_raw' =>
            $record,
    );
}


/**
 * En PEDI som ligger under INDI/FAMC är standardnära och
 * måste kunna berika familjens CHIL-post.
 */
function jfa_gedcom_apply_famc_relations(
    &$families,
    $people
) {

    $famc_map =
        array();


    foreach (
        (array) $people
        as $person
    ) {

        $person_xref =
            (string)
                (
                    $person['xref']
                    ?? ''
                );


        foreach (
            (array)
                (
                    $person[
                        'parent_families'
                    ]
                    ?? array()
                )
            as $parent_family
        ) {

            $family_xref =
                (string)
                    (
                        $parent_family[
                            'family_xref'
                        ]
                        ?? ''
                    );


            if (
                $person_xref === ''
                || $family_xref === ''
            ) {
                continue;
            }


            $famc_map[
                $family_xref
            ][
                $person_xref
            ] =
                $parent_family;
        }
    }


    foreach (
        $families
        as &$family
    ) {

        $family_xref =
            (string)
                (
                    $family['xref']
                    ?? ''
                );


        foreach (
            $family['children']
            as &$child
        ) {

            $child_xref =
                (string)
                    (
                        $child[
                            'person_xref'
                        ]
                        ?? ''
                    );


            $famc =
                $famc_map[
                    $family_xref
                ][
                    $child_xref
                ]
                ?? null;


            if (
                ! $famc
                || empty(
                    $famc[
                        'source_relation_type'
                    ]
                )
            ) {
                continue;
            }


            foreach (
                $child[
                    'parent_relations'
                ]
                as &$relation
            ) {

                /*
                 * Direkt FAM/CHIL-metadata har företräde.
                 */
                if (
                    ! empty(
                        $relation[
                            'source_relation_type'
                        ]
                    )
                ) {
                    continue;
                }


                $relation[
                    'source_relation_type'
                ] =
                    $famc[
                        'source_relation_type'
                    ];

                $relation[
                    'relation_type'
                ] =
                    $famc[
                        'relation_type'
                    ];

                $relation[
                    'relation_source'
                ] =
                    'FAMC/PEDI';
            }

            unset( $relation );
        }

        unset( $child );
    }

    unset( $family );
}


/**
 * Kontrollera xref-integritet i det normaliserade resultatet.
 */
function jfa_gedcom_validate_normalized_document(
    $people,
    $families
) {

    $person_ids =
        array();

    $family_ids =
        array();

    $warnings =
        array();


    foreach (
        (array) $people
        as $person
    ) {

        $xref =
            (string)
                (
                    $person['xref']
                    ?? ''
                );


        if ( $xref !== '' ) {

            if (
                isset(
                    $person_ids[
                        $xref
                    ]
                )
            ) {

                $warnings[] =
                    array(
                        'code' =>
                            'duplicate-person-xref',

                        'xref' =>
                            $xref,
                    );
            }


            $person_ids[
                $xref
            ] =
                true;
        }
    }


    foreach (
        (array) $families
        as $family
    ) {

        $xref =
            (string)
                (
                    $family['xref']
                    ?? ''
                );


        if ( $xref !== '' ) {

            if (
                isset(
                    $family_ids[
                        $xref
                    ]
                )
            ) {

                $warnings[] =
                    array(
                        'code' =>
                            'duplicate-family-xref',

                        'xref' =>
                            $xref,
                    );
            }


            $family_ids[
                $xref
            ] =
                true;
        }
    }


    foreach (
        (array) $people
        as $person
    ) {

        foreach (
            (array)
                (
                    $person[
                        'parent_families'
                    ]
                    ?? array()
                )
            as $link
        ) {

            $xref =
                (string)
                    (
                        $link[
                            'family_xref'
                        ]
                        ?? ''
                    );


            if (
                $xref !== ''
                && ! isset(
                    $family_ids[
                        $xref
                    ]
                )
            ) {

                $warnings[] =
                    array(
                        'code' =>
                            'missing-famc-family',

                        'person_xref' =>
                            $person['xref'],

                        'family_xref' =>
                            $xref,
                    );
            }
        }


        foreach (
            (array)
                (
                    $person[
                        'spouse_families'
                    ]
                    ?? array()
                )
            as $xref
        ) {

            if (
                $xref !== ''
                && ! isset(
                    $family_ids[
                        $xref
                    ]
                )
            ) {

                $warnings[] =
                    array(
                        'code' =>
                            'missing-fams-family',

                        'person_xref' =>
                            $person['xref'],

                        'family_xref' =>
                            $xref,
                    );
            }
        }
    }


    foreach (
        (array) $families
        as $family
    ) {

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
                (string)
                    (
                        $partner[
                            'person_xref'
                        ]
                        ?? ''
                    );


            if (
                $xref !== ''
                && ! isset(
                    $person_ids[
                        $xref
                    ]
                )
            ) {

                $warnings[] =
                    array(
                        'code' =>
                            'missing-partner-person',

                        'family_xref' =>
                            $family['xref'],

                        'person_xref' =>
                            $xref,
                    );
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
                (string)
                    (
                        $child[
                            'person_xref'
                        ]
                        ?? ''
                    );


            if (
                $xref !== ''
                && ! isset(
                    $person_ids[
                        $xref
                    ]
                )
            ) {

                $warnings[] =
                    array(
                        'code' =>
                            'missing-child-person',

                        'family_xref' =>
                            $family['xref'],

                        'person_xref' =>
                            $xref,
                    );
            }
        }
    }


    return $warnings;
}


/**
 * Normalisera ett helt läst GEDCOM-dokument.
 */
function jfa_gedcom_normalize_document(
    $document
) {

    if (
        ! is_array(
            $document
        )
    ) {

        return new WP_Error(
            'jfa_gedcom_normalizer_invalid_document',
            __(
                'The GEDCOM document could not be normalized.',
                'family-archive'
            )
        );
    }


    $people =
        array();

    $families =
        array();


    foreach (
        (array)
            (
                $document['records']
                ?? array()
            )
        as $record
    ) {

        $tag =
            (string)
                (
                    $record['tag']
                    ?? ''
                );


        if ( $tag === 'INDI' ) {

            $people[] =
                jfa_gedcom_normalize_person_record(
                    $record
                );

        } elseif (
            $tag === 'FAM'
        ) {

            $families[] =
                jfa_gedcom_normalize_family_record(
                    $record
                );
        }
    }


    jfa_gedcom_apply_famc_relations(
        $families,
        $people
    );


    $warnings =
        jfa_gedcom_validate_normalized_document(
            $people,
            $families
        );


    return array(
        'source' =>
            array(
                'gedcom_version' =>
                    (string)
                        (
                            $document[
                                'gedcom_version'
                            ]
                            ?? ''
                        ),

                'source_system' =>
                    (string)
                        (
                            $document[
                                'source_system'
                            ]
                            ?? ''
                        ),

                'source_system_version' =>
                    (string)
                        (
                            $document[
                                'source_system_version'
                            ]
                            ?? ''
                        ),

                'dialect' =>
                    (string)
                        (
                            $document[
                                'dialect'
                            ]
                            ?? 'generic'
                        ),

                'declared_charset' =>
                    (string)
                        (
                            $document[
                                'declared_charset'
                            ]
                            ?? ''
                        ),
            ),

        'people' =>
            $people,

        'families' =>
            $families,

        'counts' =>
            array(
                'people' =>
                    count(
                        $people
                    ),

                'families' =>
                    count(
                        $families
                    ),
            ),

        'warnings' =>
            array_merge(
                (array)
                    (
                        $document[
                            'warnings'
                        ]
                        ?? array()
                    ),
                $warnings
            ),

        'errors' =>
            (array)
                (
                    $document[
                        'errors'
                    ]
                    ?? array()
                ),
    );
}
