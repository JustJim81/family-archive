<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * JFA EVENTS
 * =========================================================
 *
 * Native JFA event model.
 *
 * Events provide genealogy context for:
 *
 * - person timelines
 * - automatic life overviews
 * - GEDCOM imports
 *
 * Events are owned by JFA.
 * External GEDCOM identifiers are source metadata only.
 */


/**
 * Event table name.
 */
function jfa_events_table_name() {

    global $wpdb;

    return $wpdb->prefix
        . 'jfa_events';
}


/**
 * Install event table.
 */
function jfa_install_event_tables() {

    global $wpdb;

    require_once ABSPATH
        . 'wp-admin/includes/upgrade.php';


    $charset_collate =
        $wpdb->get_charset_collate();


    $events =
        jfa_events_table_name();


    $sql = "CREATE TABLE {$events} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        native_event_id char(36) NOT NULL,

        person_post_id bigint(20) unsigned DEFAULT NULL,
        family_id bigint(20) unsigned DEFAULT NULL,

        event_type varchar(50) NOT NULL DEFAULT '',
        event_date varchar(100) NOT NULL DEFAULT '',
        event_place varchar(255) NOT NULL DEFAULT '',
        event_description longtext NULL,

        import_source_id bigint(20) unsigned DEFAULT NULL,

        source_event_id varchar(191) NOT NULL DEFAULT '',
        source_key char(64) DEFAULT NULL,
        source_active tinyint(1) NOT NULL DEFAULT 1,
        source_raw longtext NULL,

        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,

        PRIMARY KEY  (id),

        UNIQUE KEY native_event_id (native_event_id),

        UNIQUE KEY source_key (source_key),

        KEY person_post_id (person_post_id),

        KEY family_id (family_id),

        KEY event_type (event_type),

        KEY import_source_id (import_source_id),

        KEY source_event (import_source_id,source_event_id)

    ) {$charset_collate};";


    dbDelta( $sql );
}


/**
 * Normalisera source_raw för lagring.
 */
function jfa_event_source_raw(
    $source_raw
) {

    if ( $source_raw === null ) {
        return null;
    }


    if ( is_string( $source_raw ) ) {
        return $source_raw;
    }


    $json =
        wp_json_encode(
            $source_raw,
            JSON_UNESCAPED_SLASHES
            | JSON_UNESCAPED_UNICODE
        );


    if ( $json === false ) {
        return null;
    }


    return $json;
}


/**
 * Hämta ett importerat event via dess stabila source key.
 */
function jfa_get_event_by_source_key(
    $source_key
) {

    global $wpdb;


    $source_key =
        strtolower(
            trim(
                (string) $source_key
            )
        );


    if (
        ! preg_match(
            '/^[a-f0-9]{64}$/',
            $source_key
        )
    ) {
        return null;
    }


    $table =
        jfa_events_table_name();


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


    return is_array( $row )
        ? $row
        : null;
}


/**
 * Markera tidigare importerade events från en källa
 * som inaktiva inför en full återimport.
 *
 * Events som fortfarande finns i GEDCOM-källan
 * återaktiveras av upsert.
 */
function jfa_mark_imported_events_inactive(
    $import_source_id
) {

    global $wpdb;


    $import_source_id =
        absint(
            $import_source_id
        );


    if ( ! $import_source_id ) {

        return new WP_Error(
            'jfa_event_invalid_import_source',
            __(
                'Invalid genealogy import source.',
                'family-archive'
            )
        );
    }


    $table =
        jfa_events_table_name();


    $result =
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
                'import_source_id' =>
                    $import_source_id,

                'source_active' =>
                    1,
            )
        );


    if ( $result === false ) {

        return new WP_Error(
            'jfa_event_deactivation_failed',
            __(
                'Could not deactivate previously imported genealogy events.',
                'family-archive'
            ),
            array(
                'database_error' =>
                    $wpdb->last_error,
            )
        );
    }


    return absint(
        $result
    );
}


/**
 * Skapa eller uppdatera ett importerat native JFA-event.
 *
 * source_key bestämmer importerad identitet.
 * native_event_id ägs alltid av JFA och bevaras vid
 * återimport.
 */
function jfa_upsert_imported_event(
    $args
) {

    global $wpdb;


    $args =
        wp_parse_args(
            is_array( $args )
                ? $args
                : array(),
            array(
                'import_source_id' =>
                    0,

                'person_post_id' =>
                    0,

                'family_id' =>
                    0,

                'event_type' =>
                    '',

                'event_date' =>
                    '',

                'event_place' =>
                    '',

                'event_description' =>
                    '',

                'source_event_id' =>
                    '',

                'source_key' =>
                    '',

                'source_raw' =>
                    null,
            )
        );


    $import_source_id =
        absint(
            $args[
                'import_source_id'
            ]
        );

    $person_post_id =
        absint(
            $args[
                'person_post_id'
            ]
        );

    $family_id =
        absint(
            $args[
                'family_id'
            ]
        );

    $event_type =
        sanitize_key(
            (string)
                $args[
                    'event_type'
                ]
        );

    $source_event_id =
        trim(
            (string)
                $args[
                    'source_event_id'
                ]
        );

    $source_key =
        strtolower(
            trim(
                (string)
                    $args[
                        'source_key'
                    ]
            )
        );


    if ( ! $import_source_id ) {

        return new WP_Error(
            'jfa_event_invalid_import_source',
            __(
                'Invalid genealogy import source.',
                'family-archive'
            )
        );
    }


    if (
        (
            $person_post_id
                ? 1
                : 0
        )
        +
        (
            $family_id
                ? 1
                : 0
        )
        !== 1
    ) {

        return new WP_Error(
            'jfa_event_invalid_owner',
            __(
                'A genealogy event must belong to exactly one person or family.',
                'family-archive'
            )
        );
    }


    if (
        $person_post_id
        && get_post_type(
            $person_post_id
        ) !== 'jfa_person'
    ) {

        return new WP_Error(
            'jfa_event_invalid_person',
            __(
                'The genealogy event references an invalid person.',
                'family-archive'
            )
        );
    }


    if ( $family_id ) {

        $families_table =
            jfa_native_families_table_name();


        $family_exists =
            absint(
                $wpdb->get_var(
                    $wpdb->prepare(
                        "SELECT id
                         FROM {$families_table}
                         WHERE id = %d
                         LIMIT 1",
                        $family_id
                    )
                )
            );


        if ( ! $family_exists ) {

            return new WP_Error(
                'jfa_event_invalid_family',
                __(
                    'The genealogy event references an invalid family.',
                    'family-archive'
                )
            );
        }
    }


    if ( $event_type === '' ) {

        return new WP_Error(
            'jfa_event_missing_type',
            __(
                'The genealogy event type is missing.',
                'family-archive'
            )
        );
    }


    if ( $source_event_id === '' ) {

        return new WP_Error(
            'jfa_event_missing_source_identity',
            __(
                'The genealogy event source identity is missing.',
                'family-archive'
            )
        );
    }


    if (
        ! preg_match(
            '/^[a-f0-9]{64}$/',
            $source_key
        )
    ) {

        return new WP_Error(
            'jfa_event_invalid_source_key',
            __(
                'The genealogy event source key is invalid.',
                'family-archive'
            )
        );
    }


    $existing =
        jfa_get_event_by_source_key(
            $source_key
        );


    if (
        is_array( $existing )
        && absint(
            $existing[
                'import_source_id'
            ]
            ?? 0
        ) !== $import_source_id
    ) {

        return new WP_Error(
            'jfa_event_source_key_conflict',
            __(
                'The genealogy event source identity belongs to another import source.',
                'family-archive'
            )
        );
    }


    $now =
        current_time(
            'mysql',
            true
        );


    $data =
        array(
            'person_post_id' =>
                $person_post_id
                    ? $person_post_id
                    : null,

            'family_id' =>
                $family_id
                    ? $family_id
                    : null,

            'event_type' =>
                $event_type,

            'event_date' =>
                sanitize_text_field(
                    (string)
                        $args[
                            'event_date'
                        ]
                ),

            'event_place' =>
                sanitize_text_field(
                    (string)
                        $args[
                            'event_place'
                        ]
                ),

            'event_description' =>
                sanitize_textarea_field(
                    (string)
                        $args[
                            'event_description'
                        ]
                ),

            'import_source_id' =>
                $import_source_id,

            'source_event_id' =>
                $source_event_id,

            'source_key' =>
                $source_key,

            'source_active' =>
                1,

            'source_raw' =>
                jfa_event_source_raw(
                    $args[
                        'source_raw'
                    ]
                ),

            'updated_at' =>
                $now,
        );


    $table =
        jfa_events_table_name();


    if ( is_array( $existing ) ) {

        $event_id =
            absint(
                $existing[
                    'id'
                ]
            );


        $result =
            $wpdb->update(
                $table,
                $data,
                array(
                    'id' =>
                        $event_id,
                )
            );


        if ( $result === false ) {

            return new WP_Error(
                'jfa_event_update_failed',
                __(
                    'Could not update the imported genealogy event.',
                    'family-archive'
                ),
                array(
                    'database_error' =>
                        $wpdb->last_error,
                )
            );
        }


        return array(
            'action' =>
                'update',

            'event_id' =>
                $event_id,

            'native_event_id' =>
                (string)
                    (
                        $existing[
                            'native_event_id'
                        ]
                        ?? ''
                    ),
        );
    }


    $data[
        'native_event_id'
    ] =
        wp_generate_uuid4();

    $data[
        'created_at'
    ] =
        $now;


    $result =
        $wpdb->insert(
            $table,
            $data
        );


    if ( ! $result ) {

        return new WP_Error(
            'jfa_event_insert_failed',
            __(
                'Could not create the imported genealogy event.',
                'family-archive'
            ),
            array(
                'database_error' =>
                    $wpdb->last_error,
            )
        );
    }


    return array(
        'action' =>
            'create',

        'event_id' =>
            absint(
                $wpdb->insert_id
            ),

        'native_event_id' =>
            (string)
                $data[
                    'native_event_id'
                ],
    );
}
