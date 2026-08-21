<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * GEDCOM READER
 * =========================================================
 *
 * Detta lager är medvetet read-only.
 *
 * Det:
 * - läser GEDCOM-rader,
 * - tokeniserar nivå/xref/tagg/värde,
 * - bygger ett generellt record tree,
 * - läser grundläggande HEAD-metadata,
 * - rapporterar struktur och varningar.
 *
 * Det:
 * - skapar inga JFA-personer,
 * - skriver inget till databasen,
 * - gör ingen leverantörsspecifik datamigrering.
 *
 * Okända GEDCOM-taggar bevaras i trädet. Parsern ska vara
 * tolerant mot leverantörsspecifika tillägg.
 */

define(
    'JFA_GEDCOM_READER_VERSION',
    '0.1'
);


/**
 * Identifiera transportkodning utifrån BOM och bytes.
 *
 * Detta är inte samma sak som HEAD/CHAR. HEAD/CHAR läses
 * senare ur GEDCOM-dokumentet.
 */
function jfa_gedcom_detect_transport_encoding(
    $bytes
) {

    $bytes =
        (string) $bytes;


    if (
        strncmp(
            $bytes,
            "\xEF\xBB\xBF",
            3
        ) === 0
    ) {
        return array(
            'encoding' =>
                'UTF-8',

            'bom' =>
                'UTF-8',

            'bom_length' =>
                3,
        );
    }


    if (
        strncmp(
            $bytes,
            "\xFF\xFE\x00\x00",
            4
        ) === 0
    ) {
        return array(
            'encoding' =>
                'UTF-32LE',

            'bom' =>
                'UTF-32LE',

            'bom_length' =>
                4,
        );
    }


    if (
        strncmp(
            $bytes,
            "\x00\x00\xFE\xFF",
            4
        ) === 0
    ) {
        return array(
            'encoding' =>
                'UTF-32BE',

            'bom' =>
                'UTF-32BE',

            'bom_length' =>
                4,
        );
    }


    if (
        strncmp(
            $bytes,
            "\xFF\xFE",
            2
        ) === 0
    ) {
        return array(
            'encoding' =>
                'UTF-16LE',

            'bom' =>
                'UTF-16LE',

            'bom_length' =>
                2,
        );
    }


    if (
        strncmp(
            $bytes,
            "\xFE\xFF",
            2
        ) === 0
    ) {
        return array(
            'encoding' =>
                'UTF-16BE',

            'bom' =>
                'UTF-16BE',

            'bom_length' =>
                2,
        );
    }


    if (
        function_exists(
            'mb_check_encoding'
        )
        && mb_check_encoding(
            $bytes,
            'UTF-8'
        )
    ) {
        return array(
            'encoding' =>
                'UTF-8',

            'bom' =>
                '',

            'bom_length' =>
                0,
        );
    }


    /*
     * Äldre GEDCOM kan exempelvis vara ANSEL eller annan
     * 8-bitstext. Strukturen är ASCII-kompatibel och kan
     * fortfarande tokeniseras. Själva teckenkonverteringen
     * implementeras i ett senare lager.
     */
    return array(
        'encoding' =>
            'unknown-8bit',

        'bom' =>
            '',

        'bom_length' =>
            0,
    );
}


/**
 * Förbered bytes för tokenizer.
 *
 * UTF-16/32 konverteras endast när mbstring finns.
 */
function jfa_gedcom_prepare_text(
    $bytes
) {

    $transport =
        jfa_gedcom_detect_transport_encoding(
            $bytes
        );


    $encoding =
        $transport['encoding'];

    $bom_length =
        absint(
            $transport['bom_length']
        );


    if ( $bom_length ) {

        $bytes =
            substr(
                $bytes,
                $bom_length
            );
    }


    if (
        in_array(
            $encoding,
            array(
                'UTF-16LE',
                'UTF-16BE',
                'UTF-32LE',
                'UTF-32BE',
            ),
            true
        )
    ) {

        if (
            ! function_exists(
                'mb_convert_encoding'
            )
        ) {
            return array(
                'text' =>
                    '',

                'transport' =>
                    $transport,

                'error' =>
                    'mbstring is required to read this Unicode GEDCOM encoding.',
            );
        }


        $bytes =
            mb_convert_encoding(
                $bytes,
                'UTF-8',
                $encoding
            );


        $transport[
            'converted_to'
        ] =
            'UTF-8';
    }


    return array(
        'text' =>
            (string) $bytes,

        'transport' =>
            $transport,

        'error' =>
            '',
    );
}


/**
 * Tolka en GEDCOM-rad.
 *
 * Vanliga former:
 *
 * 0 @I1@ INDI
 * 1 NAME Anna /Andersson/
 * 1 FAMC @F1@
 * 0 TRLR
 */
function jfa_gedcom_parse_line(
    $line,
    $line_number
) {

    $line =
        rtrim(
            (string) $line,
            "\r\n"
        );


    if (
        trim( $line ) === ''
    ) {
        return array(
            'token' =>
                null,

            'warning' =>
                null,
        );
    }


    $matched =
        preg_match(
            '/^\s*(\d+)[ \t]+(?:(@[^@\r\n]+@)[ \t]+)?([A-Za-z0-9_]+)(?:[ \t]+(.*))?$/',
            $line,
            $matches
        );


    if ( ! $matched ) {

        return array(
            'token' =>
                null,

            'warning' =>
                array(
                    'code' =>
                        'malformed-line',

                    'line' =>
                        absint(
                            $line_number
                        ),

                    'message' =>
                        'The line could not be parsed as GEDCOM.',

                    'raw' =>
                        $line,
                ),
        );
    }


    return array(
        'token' =>
            array(
                'level' =>
                    absint(
                        $matches[1]
                    ),

                'xref' =>
                    isset(
                        $matches[2]
                    )
                        ? (string)
                            $matches[2]
                        : '',

                'tag' =>
                    strtoupper(
                        (string)
                            $matches[3]
                    ),

                'value' =>
                    isset(
                        $matches[4]
                    )
                        ? (string)
                            $matches[4]
                        : '',

                'line' =>
                    absint(
                        $line_number
                    ),

                'raw' =>
                    $line,
            ),

        'warning' =>
            null,
    );
}


/**
 * Tokenisera GEDCOM-text utan att tolka semantiken.
 */
function jfa_gedcom_tokenize_text(
    $text
) {

    $text =
        str_replace(
            array(
                "\r\n",
                "\r",
            ),
            "\n",
            (string) $text
        );


    $lines =
        explode(
            "\n",
            $text
        );


    $tokens =
        array();

    $warnings =
        array();


    foreach (
        $lines as $index => $line
    ) {

        $result =
            jfa_gedcom_parse_line(
                $line,
                $index + 1
            );


        if (
            ! empty(
                $result['warning']
            )
        ) {
            $warnings[] =
                $result['warning'];
        }


        if (
            is_array(
                $result['token']
            )
        ) {
            $tokens[] =
                $result['token'];
        }
    }


    return array(
        'tokens' =>
            $tokens,

        'warnings' =>
            $warnings,

        'line_count' =>
            count( $lines ),
    );
}


/**
 * Konvertera intern node-object till vanlig array.
 */
function jfa_gedcom_node_to_array(
    $node
) {

    $children =
        array();


    foreach (
        $node->children
        as $child
    ) {
        $children[] =
            jfa_gedcom_node_to_array(
                $child
            );
    }


    return array(
        'level' =>
            $node->level,

        'xref' =>
            $node->xref,

        'tag' =>
            $node->tag,

        'value' =>
            $node->value,

        'line' =>
            $node->line,

        'raw' =>
            $node->raw,

        'children' =>
            $children,
    );
}


/**
 * Bygg GEDCOM-träd från tokenström.
 *
 * Vid ett nivåhopp försöker parsern fortsätta genom att
 * använda närmaste existerande lägre nivå som förälder.
 */
function jfa_gedcom_build_tree(
    $tokens
) {

    $roots =
        array();

    $stack =
        array();

    $warnings =
        array();

    $errors =
        array();


    foreach (
        (array) $tokens
        as $token
    ) {

        $level =
            absint(
                $token['level']
            );


        $node =
            (object) array(
                'level' =>
                    $level,

                'xref' =>
                    (string)
                        $token['xref'],

                'tag' =>
                    (string)
                        $token['tag'],

                'value' =>
                    (string)
                        $token['value'],

                'line' =>
                    absint(
                        $token['line']
                    ),

                'raw' =>
                    (string)
                        $token['raw'],

                'children' =>
                    array(),
            );


        /*
         * Rensa stackposter på samma eller djupare nivå.
         */
        foreach (
            array_keys( $stack )
            as $stack_level
        ) {

            if (
                $stack_level >= $level
            ) {
                unset(
                    $stack[
                        $stack_level
                    ]
                );
            }
        }


        if ( $level === 0 ) {

            $roots[] =
                $node;

            $stack[0] =
                $node;

            continue;
        }


        $parent_level =
            $level - 1;

        $parent =
            isset(
                $stack[
                    $parent_level
                ]
            )
                ? $stack[
                    $parent_level
                ]
                : null;


        if ( ! $parent ) {

            $candidate_levels =
                array_filter(
                    array_keys(
                        $stack
                    ),
                    function( $candidate ) use (
                        $level
                    ) {
                        return $candidate
                            < $level;
                    }
                );


            if ( $candidate_levels ) {

                $nearest =
                    max(
                        $candidate_levels
                    );

                $parent =
                    $stack[
                        $nearest
                    ];


                $warnings[] =
                    array(
                        'code' =>
                            'level-gap',

                        'line' =>
                            $node->line,

                        'message' =>
                            sprintf(
                                'GEDCOM level jumps to %d; attached to nearest existing level %d.',
                                $level,
                                $nearest
                            ),
                    );

            } else {

                /*
                 * Ingen lägre node finns alls.
                 */
                $errors[] =
                    array(
                        'code' =>
                            'orphan-node',

                        'line' =>
                            $node->line,

                        'message' =>
                            'A non-zero GEDCOM level has no parent.',
                    );


                $roots[] =
                    $node;

                $stack[
                    $level
                ] =
                    $node;

                continue;
            }
        }


        $parent->children[] =
            $node;

        $stack[
            $level
        ] =
            $node;
    }


    $records =
        array();


    foreach ( $roots as $root ) {

        $records[] =
            jfa_gedcom_node_to_array(
                $root
            );
    }


    return array(
        'records' =>
            $records,

        'warnings' =>
            $warnings,

        'errors' =>
            $errors,
    );
}


/**
 * Hämta första direkta child med viss tagg.
 */
function jfa_gedcom_first_child(
    $node,
    $tag
) {

    if (
        ! is_array( $node )
    ) {
        return null;
    }


    $tag =
        strtoupper(
            (string) $tag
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
            isset(
                $child['tag']
            )
            && $child['tag']
                === $tag
        ) {
            return $child;
        }
    }


    return null;
}


/**
 * Hämta första node via en child-path.
 *
 * Exempel:
 * HEAD -> GEDC -> VERS
 */
function jfa_gedcom_find_path(
    $node,
    $path
) {

    $current =
        $node;


    foreach (
        (array) $path
        as $tag
    ) {

        $current =
            jfa_gedcom_first_child(
                $current,
                $tag
            );


        if ( ! $current ) {
            return null;
        }
    }


    return $current;
}


/**
 * Logiskt textvärde inklusive CONT/CONC.
 *
 * CONT lägger till en radbrytning.
 * CONC lägger till text direkt.
 *
 * Originalnoderna finns fortfarande kvar oförändrade.
 */
function jfa_gedcom_node_text(
    $node
) {

    if ( ! is_array( $node ) ) {
        return '';
    }


    $text =
        isset(
            $node['value']
        )
            ? (string)
                $node['value']
            : '';


    foreach (
        (array)
            (
                $node['children']
                ?? array()
            )
        as $child
    ) {

        $tag =
            isset(
                $child['tag']
            )
                ? (string)
                    $child['tag']
                : '';


        if ( $tag === 'CONT' ) {

            $text .=
                "\n"
                . jfa_gedcom_node_text(
                    $child
                );

        } elseif (
            $tag === 'CONC'
        ) {

            $text .=
                jfa_gedcom_node_text(
                    $child
                );
        }
    }


    return $text;
}


/**
 * Samla taggstatistik rekursivt.
 */
function jfa_gedcom_collect_tag_stats(
    $node,
    &$tag_counts,
    &$custom_tags
) {

    if ( ! is_array( $node ) ) {
        return;
    }


    $tag =
        isset(
            $node['tag']
        )
            ? (string)
                $node['tag']
            : '';


    if ( $tag !== '' ) {

        if (
            ! isset(
                $tag_counts[
                    $tag
                ]
            )
        ) {
            $tag_counts[
                $tag
            ] = 0;
        }


        $tag_counts[
            $tag
        ]++;


        if (
            str_starts_with(
                $tag,
                '_'
            )
        ) {
            $custom_tags[
                $tag
            ] =
                true;
        }
    }


    foreach (
        (array)
            (
                $node['children']
                ?? array()
            )
        as $child
    ) {

        jfa_gedcom_collect_tag_stats(
            $child,
            $tag_counts,
            $custom_tags
        );
    }
}


/**
 * Enkel dialektindikation från HEAD/SOUR.
 *
 * Detta är endast diagnostik. Parserns kärna får aldrig
 * kräva att källprogrammet känns igen.
 */
function jfa_gedcom_guess_dialect(
    $source_system
) {

    $source =
        strtolower(
            trim(
                (string)
                    $source_system
            )
        );


    if (
        str_contains(
            $source,
            'ancestry'
        )
    ) {
        return 'ancestry';
    }


    if (
        str_contains(
            $source,
            'myheritage'
        )
    ) {
        return 'myheritage';
    }


    if (
        str_contains(
            $source,
            'gramps'
        )
    ) {
        return 'gramps';
    }


    if (
        str_contains(
            $source,
            'familysearch'
        )
    ) {
        return 'familysearch';
    }


    if (
        str_contains(
            $source,
            'macfamilytree'
        )
        || str_contains(
            $source,
            'synium'
        )
    ) {
        return 'macfamilytree';
    }


    return 'generic';
}


/**
 * Klassificera GEDCOM-version för diagnostik.
 *
 * Detta ersätter inte versionsspecifik semantik senare.
 */
function jfa_gedcom_version_family(
    $version
) {

    $version =
        trim(
            (string) $version
        );


    if (
        in_array(
            $version,
            array(
                '5.5',
                '5.5.1',
                '5.5.5',
            ),
            true
        )
    ) {
        return '5.x';
    }


    if (
        preg_match(
            '/^7(?:\.|$)/',
            $version
        )
    ) {
        return '7.x';
    }


    return 'unknown';
}


/**
 * Inspektera ett färdigbyggt GEDCOM-dokument.
 */
function jfa_gedcom_inspect_records(
    $records
) {

    $record_counts =
        array();

    $tag_counts =
        array();

    $custom_tags =
        array();

    $warnings =
        array();


    foreach (
        (array) $records
        as $record
    ) {

        $tag =
            isset(
                $record['tag']
            )
                ? (string)
                    $record['tag']
                : '';


        if ( $tag !== '' ) {

            if (
                ! isset(
                    $record_counts[
                        $tag
                    ]
                )
            ) {
                $record_counts[
                    $tag
                ] = 0;
            }

            $record_counts[
                $tag
            ]++;
        }


        jfa_gedcom_collect_tag_stats(
            $record,
            $tag_counts,
            $custom_tags
        );
    }


    ksort(
        $record_counts
    );

    ksort(
        $tag_counts
    );

    ksort(
        $custom_tags
    );


    $head =
        null;

    $trailer =
        null;


    foreach (
        (array) $records
        as $record
    ) {

        if (
            ($record['tag'] ?? '')
            === 'HEAD'
            && ! $head
        ) {
            $head =
                $record;
        }


        if (
            ($record['tag'] ?? '')
            === 'TRLR'
        ) {
            $trailer =
                $record;
        }
    }


    if ( ! $head ) {

        $warnings[] =
            array(
                'code' =>
                    'missing-head',

                'line' =>
                    0,

                'message' =>
                    'No HEAD record was found.',
            );
    }


    if ( ! $trailer ) {

        $warnings[] =
            array(
                'code' =>
                    'missing-trlr',

                'line' =>
                    0,

                'message' =>
                    'No TRLR record was found.',
            );
    }


    $gedcom_version =
        '';

    $gedcom_form =
        '';

    $declared_charset =
        '';

    $source_system =
        '';

    $source_system_version =
        '';


    if ( $head ) {

        $version_node =
            jfa_gedcom_find_path(
                $head,
                array(
                    'GEDC',
                    'VERS',
                )
            );

        $form_node =
            jfa_gedcom_find_path(
                $head,
                array(
                    'GEDC',
                    'FORM',
                )
            );

        $charset_node =
            jfa_gedcom_first_child(
                $head,
                'CHAR'
            );

        $source_node =
            jfa_gedcom_first_child(
                $head,
                'SOUR'
            );


        $gedcom_version =
            $version_node
                ? trim(
                    jfa_gedcom_node_text(
                        $version_node
                    )
                )
                : '';

        $gedcom_form =
            $form_node
                ? trim(
                    jfa_gedcom_node_text(
                        $form_node
                    )
                )
                : '';

        $declared_charset =
            $charset_node
                ? trim(
                    jfa_gedcom_node_text(
                        $charset_node
                    )
                )
                : '';

        $source_system =
            $source_node
                ? trim(
                    jfa_gedcom_node_text(
                        $source_node
                    )
                )
                : '';


        if ( $source_node ) {

            /*
             * Vissa program, bland annat MacFamilyTree,
             * skriver:
             *
             * 1 SOUR
             * 2 NAME MacFamilyTree
             *
             * och lämnar alltså själva SOUR-värdet tomt.
             */
            if ( $source_system === '' ) {

                $source_name_node =
                    jfa_gedcom_first_child(
                        $source_node,
                        'NAME'
                    );


                if ( $source_name_node ) {

                    $source_system =
                        trim(
                            jfa_gedcom_node_text(
                                $source_name_node
                            )
                        );
                }
            }


            $source_version_node =
                jfa_gedcom_first_child(
                    $source_node,
                    'VERS'
                );


            if (
                $source_version_node
            ) {

                $source_system_version =
                    trim(
                        jfa_gedcom_node_text(
                            $source_version_node
                        )
                    );
            }
        }
    }


    $version_family =
        jfa_gedcom_version_family(
            $gedcom_version
        );


    if (
        $gedcom_version !== ''
        && $version_family === 'unknown'
    ) {

        $warnings[] =
            array(
                'code' =>
                    'unknown-version',

                'line' =>
                    0,

                'message' =>
                    sprintf(
                        'GEDCOM version "%s" is not yet classified by the reader.',
                        $gedcom_version
                    ),
            );
    }


    return array(
        'gedcom_version' =>
            $gedcom_version,

        'version_family' =>
            $version_family,

        'gedcom_form' =>
            $gedcom_form,

        'declared_charset' =>
            $declared_charset,

        'source_system' =>
            $source_system,

        'source_system_version' =>
            $source_system_version,

        'dialect' =>
            jfa_gedcom_guess_dialect(
                $source_system
            ),

        'record_counts' =>
            $record_counts,

        'tag_counts' =>
            $tag_counts,

        'custom_tags' =>
            array_keys(
                $custom_tags
            ),

        'warnings' =>
            $warnings,
    );
}


/**
 * Parse en GEDCOM-text till ett generellt dokument.
 */
function jfa_gedcom_parse_text(
    $text,
    $transport = array()
) {

    $tokenized =
        jfa_gedcom_tokenize_text(
            $text
        );


    $tree =
        jfa_gedcom_build_tree(
            $tokenized['tokens']
        );


    $inspection =
        jfa_gedcom_inspect_records(
            $tree['records']
        );


    return array(
        'reader_version' =>
            JFA_GEDCOM_READER_VERSION,

        'transport' =>
            $transport,

        'line_count' =>
            $tokenized['line_count'],

        'token_count' =>
            count(
                $tokenized['tokens']
            ),

        'records' =>
            $tree['records'],

        'gedcom_version' =>
            $inspection[
                'gedcom_version'
            ],

        'version_family' =>
            $inspection[
                'version_family'
            ],

        'gedcom_form' =>
            $inspection[
                'gedcom_form'
            ],

        'declared_charset' =>
            $inspection[
                'declared_charset'
            ],

        'source_system' =>
            $inspection[
                'source_system'
            ],

        'source_system_version' =>
            $inspection[
                'source_system_version'
            ],

        'dialect' =>
            $inspection[
                'dialect'
            ],

        'record_counts' =>
            $inspection[
                'record_counts'
            ],

        'tag_counts' =>
            $inspection[
                'tag_counts'
            ],

        'custom_tags' =>
            $inspection[
                'custom_tags'
            ],

        'warnings' =>
            array_merge(
                $tokenized[
                    'warnings'
                ],
                $tree[
                    'warnings'
                ],
                $inspection[
                    'warnings'
                ]
            ),

        'errors' =>
            $tree[
                'errors'
            ],
    );
}


/**
 * Läs och parse en GEDCOM-fil.
 *
 * Fortfarande helt read-only.
 */
function jfa_gedcom_read_file(
    $file_path
) {

    $file_path =
        (string) $file_path;


    if (
        $file_path === ''
        || ! is_file(
            $file_path
        )
        || ! is_readable(
            $file_path
        )
    ) {

        return new WP_Error(
            'jfa_gedcom_file_unreadable',
            __(
                'The GEDCOM file could not be read.',
                'family-archive'
            )
        );
    }


    $bytes =
        file_get_contents(
            $file_path
        );


    if ( $bytes === false ) {

        return new WP_Error(
            'jfa_gedcom_file_read_failed',
            __(
                'The GEDCOM file could not be loaded.',
                'family-archive'
            )
        );
    }


    $prepared =
        jfa_gedcom_prepare_text(
            $bytes
        );


    if (
        ! empty(
            $prepared['error']
        )
    ) {

        return new WP_Error(
            'jfa_gedcom_encoding_unsupported',
            $prepared['error']
        );
    }


    $document =
        jfa_gedcom_parse_text(
            $prepared['text'],
            $prepared['transport']
        );


    $document['file_size'] =
        strlen(
            $bytes
        );

    $document['file_sha256'] =
        hash(
            'sha256',
            $bytes
        );

    $document['file_name'] =
        basename(
            $file_path
        );


    return $document;
}
