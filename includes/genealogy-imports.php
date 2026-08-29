<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * GENEALOGY IMPORT STORAGE
 * =========================================================
 *
 * GEDCOM och andra framtida importformat är transportlager.
 *
 * Efter import ägs den genealogiska datan av JFA:s native
 * modeller. Dessa tabeller håller endast reda på:
 *
 * - var importerad data kom ifrån,
 * - varje genomförd import,
 * - hur källans person-ID:n mappar till JFA-personer.
 *
 * Importkällans identitet är aldrig samma sak som JFA:s
 * permanenta personidentitet.
 */


/**
 * Importkällor.
 *
 * Exempel:
 *
 * "Mitt Ancestry-träd"
 * "Familjeträdet i Gramps"
 */
function jfa_import_sources_table_name() {

    global $wpdb;

    return $wpdb->prefix
        . 'jfa_import_sources';
}


/**
 * En rad per faktisk importkörning.
 */
function jfa_import_runs_table_name() {

    global $wpdb;

    return $wpdb->prefix
        . 'jfa_import_runs';
}


/**
 * Koppling mellan en JFA-person och ett person-ID
 * hos en viss importkälla.
 */
function jfa_person_source_links_table_name() {

    global $wpdb;

    return $wpdb->prefix
        . 'jfa_person_source_links';
}


/**
 * Source-identiteter som användaren uttryckligen har valt
 * att inte ta in i Family Archive.
 *
 * Exclusion-raden är medvetet oberoende av jfa_person.
 * Den måste kunna finnas kvar även efter att personen har
 * tagits bort från arkivet.
 */
function jfa_import_exclusions_table_name() {

    global $wpdb;

    return $wpdb->prefix
        . 'jfa_import_exclusions';
}


/**
 * Skapa/uppdatera JFA:s importtabeller.
 *
 * Funktionen är strukturell och läser aldrig någon
 * extern genealogisk källa.
 */
function jfa_install_genealogy_import_tables() {

    global $wpdb;

    require_once ABSPATH
        . 'wp-admin/includes/upgrade.php';


    $charset_collate =
        $wpdb->get_charset_collate();


    /*
     * -----------------------------------------------------
     * Importkällor
     * -----------------------------------------------------
     *
     * native_import_source_id är den stabila identitet
     * som JFA kan använda som namespace vid återimport.
     *
     * source_system/dialect är beskrivande metadata.
     * Parsern ska inte vara beroende av att dessa känns igen.
     */
    $sources =
        jfa_import_sources_table_name();

    $sql = "CREATE TABLE {$sources} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        native_import_source_id char(36) NOT NULL,
        source_type varchar(30) NOT NULL DEFAULT 'gedcom',
        label varchar(191) NOT NULL DEFAULT '',
        source_system varchar(191) NOT NULL DEFAULT '',
        source_system_version varchar(100) NOT NULL DEFAULT '',
        dialect varchar(100) NOT NULL DEFAULT '',
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY native_import_source_id (native_import_source_id),
        KEY source_type (source_type),
        KEY source_system (source_system)
    ) {$charset_collate};";

    dbDelta( $sql );


    /*
     * -----------------------------------------------------
     * Importkörningar
     * -----------------------------------------------------
     *
     * Själva GEDCOM-filen behöver inte sparas permanent.
     * Här lagras i stället teknisk metadata och rapporten
     * från importen.
     *
     * Samma filhash får förekomma flera gånger. Det är
     * användbart om användaren medvetet kör samma import
     * igen eller om parsern förbättrats mellan körningarna.
     */
    $runs =
        jfa_import_runs_table_name();

    $sql = "CREATE TABLE {$runs} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        native_import_run_id char(36) NOT NULL,
        import_source_id bigint(20) unsigned NOT NULL,
        original_file_name varchar(255) NOT NULL DEFAULT '',
        file_sha256 char(64) NOT NULL DEFAULT '',
        file_size bigint(20) unsigned NOT NULL DEFAULT 0,
        status varchar(30) NOT NULL DEFAULT 'pending',
        gedcom_version varchar(30) NOT NULL DEFAULT '',
        gedcom_form varchar(100) NOT NULL DEFAULT '',
        declared_charset varchar(50) NOT NULL DEFAULT '',
        detected_charset varchar(50) NOT NULL DEFAULT '',
        source_system varchar(191) NOT NULL DEFAULT '',
        source_system_version varchar(100) NOT NULL DEFAULT '',
        dialect varchar(100) NOT NULL DEFAULT '',
        importer_version varchar(50) NOT NULL DEFAULT '',
        person_count int(10) unsigned NOT NULL DEFAULT 0,
        family_count int(10) unsigned NOT NULL DEFAULT 0,
        warning_count int(10) unsigned NOT NULL DEFAULT 0,
        error_count int(10) unsigned NOT NULL DEFAULT 0,
        report_json longtext NULL,
        started_at datetime NOT NULL,
        finished_at datetime DEFAULT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY native_import_run_id (native_import_run_id),
        KEY source_runs (import_source_id,id),
        KEY file_sha256 (file_sha256),
        KEY status (status)
    ) {$charset_collate};";

    dbDelta( $sql );


    /*
     * -----------------------------------------------------
     * Person <-> importkälla
     * -----------------------------------------------------
     *
     * En JFA-person kan ha flera källidentiteter:
     *
     * JFA UUID
     *   ├─ Ancestry @I123@
     *   └─ Gramps   @I42@
     *
     * source_key blir en stabil SHA-256-nyckel som
     * importlagret senare skapar från importkälla +
     * source_person_id.
     */
    $links =
        jfa_person_source_links_table_name();

    $sql = "CREATE TABLE {$links} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        native_link_id char(36) NOT NULL,
        person_post_id bigint(20) unsigned NOT NULL,
        import_source_id bigint(20) unsigned NOT NULL,
        source_person_id varchar(191) NOT NULL DEFAULT '',
        source_persistent_id varchar(191) NOT NULL DEFAULT '',
        source_key char(64) NOT NULL,
        source_active tinyint(1) NOT NULL DEFAULT 1,
        source_raw longtext NULL,
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY native_link_id (native_link_id),
        UNIQUE KEY source_key (source_key),
        KEY person_post_id (person_post_id),
        KEY import_source_id (import_source_id),
        KEY source_person (import_source_id,source_person_id),
        KEY source_persistent (import_source_id,source_persistent_id)
    ) {$charset_collate};";

    dbDelta( $sql );


    /*
     * -----------------------------------------------------
     * Explicit importer exclusion
     * -----------------------------------------------------
     *
     * En exclusion är en tombstone för en source identity.
     *
     * Exempel:
     *
     * importkälla A + @I123@
     *
     * betyder:
     *
     * "Skapa inte automatiskt en JFA-person för denna
     * source identity vid framtida importer."
     *
     * Tabellen innehåller avsiktligt inget person_post_id.
     * Tombstonen överlever därmed att själva JFA-personen
     * tas bort.
     */
    $exclusions =
        jfa_import_exclusions_table_name();

    $sql = "CREATE TABLE {$exclusions} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        native_exclusion_id char(36) NOT NULL,
        import_source_id bigint(20) unsigned NOT NULL,
        source_person_id varchar(191) NOT NULL DEFAULT '',
        source_key char(64) NOT NULL,
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY native_exclusion_id (native_exclusion_id),
        UNIQUE KEY source_key (source_key),
        KEY import_source_id (import_source_id),
        KEY source_person (import_source_id,source_person_id)
    ) {$charset_collate};";

    dbDelta( $sql );
}


/**
 * =========================================================
 * READ-ONLY IMPORT LOOKUPS
 * =========================================================
 */


/**
 * Validera ett stabilt UUID som används i importlagret.
 */
function jfa_import_valid_uuid(
    $value
) {

    return (bool) preg_match(
        '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
        trim(
            (string) $value
        )
    );
}


/**
 * Stabil source-key för en personpost från en importkälla.
 *
 * Vi använder importkällans stabila UUID och inte dess
 * interna numeriska databas-ID. Därmed förblir nyckeln
 * stabil även om data flyttas mellan installationer.
 */
function jfa_import_person_source_key(
    $native_import_source_id,
    $source_person_id
) {

    $native_import_source_id =
        trim(
            (string)
                $native_import_source_id
        );

    $source_person_id =
        trim(
            (string)
                $source_person_id
        );


    if (
        $native_import_source_id === ''
        || $source_person_id === ''
    ) {
        return '';
    }


    return hash(
        'sha256',
        $native_import_source_id
        . '|'
        . $source_person_id
    );
}


/**
 * Läs ett direkt child-värde ur importerad source_raw.
 *
 * Används bland annat för GEDCOM _UID.
 */
function jfa_import_source_raw_child_value(
    $source_raw,
    $tag
) {

    $tag =
        trim(
            (string) $tag
        );


    if ( $tag === '' ) {
        return '';
    }


    if ( is_string( $source_raw ) ) {

        $decoded =
            json_decode(
                $source_raw,
                true
            );


        if ( is_array( $decoded ) ) {
            $source_raw = $decoded;
        }
    }


    if ( ! is_array( $source_raw ) ) {
        return '';
    }


    foreach (
        (array)
            (
                $source_raw['children']
                ?? array()
            )
        as $child
    ) {

        if ( ! is_array( $child ) ) {
            continue;
        }


        if (
            strtoupper(
                trim(
                    (string)
                        (
                            $child['tag']
                            ?? ''
                        )
                )
            )
            !== strtoupper( $tag )
        ) {
            continue;
        }


        return trim(
            (string)
                (
                    $child['value']
                    ?? ''
                )
        );
    }


    return '';
}


/**
 * Hämta person-source-links via persistent extern
 * identitet inom en specifik importkälla.
 *
 * Flera rader returneras uttryckligen. Anroparen måste
 * behandla flera träffar som konflikt och får aldrig gissa.
 */
function jfa_get_person_source_links_by_persistent_id(
    $import_source_id,
    $source_persistent_id
) {

    global $wpdb;


    $import_source_id =
        absint(
            $import_source_id
        );

    $source_persistent_id =
        trim(
            (string)
                $source_persistent_id
        );


    if (
        ! $import_source_id
        || $source_persistent_id === ''
    ) {
        return array();
    }


    $table =
        jfa_person_source_links_table_name();


    return $wpdb->get_results(
        $wpdb->prepare(
            "SELECT *
             FROM {$table}
             WHERE import_source_id = %d
               AND source_persistent_id = %s
             ORDER BY id ASC",
            $import_source_id,
            $source_persistent_id
        ),
        ARRAY_A
    );
}


/**
 * Spara persistent extern identitet på en person-source-link.
 */
function jfa_set_person_source_link_persistent_id(
    $link_id,
    $source_persistent_id
) {

    global $wpdb;


    $link_id =
        absint(
            $link_id
        );

    $source_persistent_id =
        trim(
            (string)
                $source_persistent_id
        );


    if (
        ! $link_id
        || $source_persistent_id === ''
    ) {
        return false;
    }


    $table =
        jfa_person_source_links_table_name();


    return $wpdb->update(
        $table,
        array(
            'source_persistent_id' =>
                $source_persistent_id,

            'updated_at' =>
                current_time(
                    'mysql',
                    true
                ),
        ),
        array(
            'id' =>
                $link_id,
        ),
        array(
            '%s',
            '%s',
        ),
        array(
            '%d',
        )
    ) !== false;
}


/**
 * Återknyt en befintlig source-link till ett nytt
 * source_person_id/XREF.
 *
 * person_post_id och native_link_id bevaras.
 */
function jfa_rekey_person_source_link(
    $link,
    $new_source_person_id,
    $source_persistent_id = ''
) {

    global $wpdb;


    if ( ! is_array( $link ) ) {

        return new WP_Error(
            'jfa_person_source_link_rekey_missing_link',
            __(
                'The source link to migrate does not exist.',
                'family-archive'
            )
        );
    }


    $link_id =
        absint(
            $link['id']
            ?? 0
        );

    $person_post_id =
        absint(
            $link['person_post_id']
            ?? 0
        );

    $import_source_id =
        absint(
            $link['import_source_id']
            ?? 0
        );

    $old_source_person_id =
        trim(
            (string)
                (
                    $link['source_person_id']
                    ?? ''
                )
        );

    $new_source_person_id =
        trim(
            (string)
                $new_source_person_id
        );

    $source_persistent_id =
        trim(
            (string)
                $source_persistent_id
        );


    if (
        ! $link_id
        || ! $person_post_id
        || ! $import_source_id
        || $new_source_person_id === ''
    ) {

        return new WP_Error(
            'jfa_person_source_link_rekey_invalid',
            __(
                'The source link identity could not be migrated.',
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
            'jfa_person_source_link_rekey_missing_source',
            __(
                'The import source does not exist.',
                'family-archive'
            )
        );
    }


    $new_source_key =
        jfa_import_person_source_key(
            $source[
                'native_import_source_id'
            ],
            $new_source_person_id
        );


    if ( $new_source_key === '' ) {

        return new WP_Error(
            'jfa_person_source_link_rekey_key_failed',
            __(
                'The new source identity could not be created.',
                'family-archive'
            )
        );
    }


    $conflict =
        jfa_get_person_source_link_by_key(
            $new_source_key
        );


    if (
        $conflict
        && absint(
            $conflict['id']
        ) !== $link_id
    ) {

        return new WP_Error(
            'jfa_person_source_link_rekey_conflict',
            __(
                'The new source identity already belongs to another source link.',
                'family-archive'
            )
        );
    }


    if (
        $old_source_person_id !== ''
        && $old_source_person_id !==
            $new_source_person_id
    ) {

        $name_result =
            jfa_rekey_imported_person_names_source_identity(
                $person_post_id,
                'gedcom',
                (string)
                    $source[
                        'native_import_source_id'
                    ],
                $old_source_person_id,
                $new_source_person_id
            );


        if (
            is_wp_error(
                $name_result
            )
        ) {
            return $name_result;
        }
    }


    $table =
        jfa_person_source_links_table_name();


    $updated =
        $wpdb->update(
            $table,
            array(
                'source_person_id' =>
                    $new_source_person_id,

                'source_persistent_id' =>
                    $source_persistent_id,

                'source_key' =>
                    $new_source_key,

                'source_active' =>
                    1,

                'updated_at' =>
                    current_time(
                        'mysql',
                        true
                    ),
            ),
            array(
                'id' =>
                    $link_id,
            ),
            array(
                '%s',
                '%s',
                '%s',
                '%d',
                '%s',
            ),
            array(
                '%d',
            )
        );


    if ( $updated === false ) {

        return new WP_Error(
            'jfa_person_source_link_rekey_failed',
            sprintf(
                /* translators: %s: Database or migration error message. */
                __(
                    'The source identity could not be migrated: %s',
                    'family-archive'
                ),
                $wpdb->last_error
            )
        );
    }


    return jfa_get_person_source_link_by_key(
        $new_source_key
    );
}


/**
 * Hämta en importkälla via dess stabila JFA-ID.
 */
function jfa_get_import_source_by_native_id(
    $native_import_source_id
) {

    global $wpdb;


    $native_import_source_id =
        trim(
            (string)
                $native_import_source_id
        );


    if ( $native_import_source_id === '' ) {
        return null;
    }


    $table =
        jfa_import_sources_table_name();


    $row =
        $wpdb->get_row(
            $wpdb->prepare(
                "SELECT *
                 FROM {$table}
                 WHERE native_import_source_id = %s
                 LIMIT 1",
                $native_import_source_id
            ),
            ARRAY_A
        );


    return is_array( $row )
        ? $row
        : null;
}


/**
 * Hämta en befintlig person-källkoppling via stabil
 * source-key.
 */
function jfa_get_person_source_link_by_key(
    $source_key
) {

    global $wpdb;


    $source_key =
        trim(
            (string) $source_key
        );


    if ( $source_key === '' ) {
        return null;
    }


    $table =
        jfa_person_source_links_table_name();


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
 * Hämta en explicit exclusion via stabil source-key.
 */
function jfa_get_import_exclusion_by_key(
    $source_key
) {

    global $wpdb;


    $source_key =
        trim(
            (string) $source_key
        );


    if ( $source_key === '' ) {
        return null;
    }


    $table =
        jfa_import_exclusions_table_name();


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
 * Hämta en exclusion via persistent source identity.
 *
 * Används när GEDCOM XREF har ändrats men den
 * importerade personen fortfarande är samma källa.
 */
function jfa_get_import_exclusion_by_persistent_id(
    $import_source_id,
    $source_persistent_id
) {

    global $wpdb;


    $import_source_id =
        absint(
            $import_source_id
        );


    $source_persistent_id =
        trim(
            (string) $source_persistent_id
        );


    if (
        ! $import_source_id
        || $source_persistent_id === ''
    ) {
        return null;
    }


    $table =
        jfa_import_exclusions_table_name();


    $row =
        $wpdb->get_row(
            $wpdb->prepare(
                "SELECT *
                 FROM {$table}
                 WHERE import_source_id = %d
                   AND source_persistent_id = %s
                 LIMIT 1",
                $import_source_id,
                $source_persistent_id
            ),
            ARRAY_A
        );


    return is_array( $row )
        ? $row
        : null;
}



/**
 * Hämta en exclusion via importkälla + person-ID.
 */
function jfa_get_import_exclusion(
    $import_source_id,
    $source_person_id
) {

    $import_source_id =
        absint(
            $import_source_id
        );

    $source_person_id =
        trim(
            (string) $source_person_id
        );


    if (
        ! $import_source_id
        || $source_person_id === ''
    ) {
        return null;
    }


    $source =
        jfa_get_import_source_by_id(
            $import_source_id
        );


    if ( ! $source ) {
        return null;
    }


    $source_key =
        jfa_import_person_source_key(
            (string)
                $source[
                    'native_import_source_id'
                ],
            $source_person_id
        );


    return $source_key !== ''
        ? jfa_get_import_exclusion_by_key(
            $source_key
        )
        : null;
}


/**
 * Skapa eller återanvänd en explicit exclusion.
 *
 * En source identity får inte samtidigt vara länkad till
 * en JFA-person och markerad som exkluderad.
 *
 * Själva "Remove from archive"-flödet kommer därför senare
 * att ta bort source-linken innan tombstonen skapas, inom
 * samma transaktion.
 */
function jfa_upsert_import_exclusion(
    $import_source_id,
    $source_person_id,
    $source_persistent_id = ''
) {

    global $wpdb;


    $import_source_id =
        absint(
            $import_source_id
        );

    $source_person_id =
        trim(
            (string) $source_person_id
        );

    $source_persistent_id =
        trim(
            (string) $source_persistent_id
        );


    $source =
        jfa_get_import_source_by_id(
            $import_source_id
        );


    if ( ! $source ) {

        return new WP_Error(
            'jfa_import_exclusion_invalid_source',
            __(
                'The import source does not exist.',
                'family-archive'
            )
        );
    }


    if ( $source_person_id === '' ) {

        return new WP_Error(
            'jfa_import_exclusion_missing_source_person',
            __(
                'The source person ID is missing.',
                'family-archive'
            )
        );
    }


    $source_key =
        jfa_import_person_source_key(
            (string)
                $source[
                    'native_import_source_id'
                ],
            $source_person_id
        );


    if ( $source_key === '' ) {

        return new WP_Error(
            'jfa_import_exclusion_key_failed',
            __(
                'The exclusion source identity could not be created.',
                'family-archive'
            )
        );
    }


    /*
     * Linked och excluded får aldrig vara sant samtidigt.
     */
    $link =
        jfa_get_person_source_link_by_key(
            $source_key
        );


    if ( $link ) {

        return new WP_Error(
            'jfa_import_exclusion_source_link_conflict',
            __(
                'The source identity is still linked to a JFA person and cannot be excluded yet.',
                'family-archive'
            ),
            array(
                'person_post_id' =>
                    absint(
                        $link[
                            'person_post_id'
                        ]
                        ?? 0
                    ),

                'source_key' =>
                    $source_key,
            )
        );
    }


    $table =
        jfa_import_exclusions_table_name();

    $existing =
        jfa_get_import_exclusion_by_key(
            $source_key
        );

    $now =
        current_time(
            'mysql',
            true
        );


    if ( $existing ) {

        $updated =
            $wpdb->update(
                $table,
                array(
                    'source_person_id' =>
                        $source_person_id,

                    'source_persistent_id' =>
                        $source_persistent_id,

                    'updated_at' =>
                        $now,
                ),
                array(
                    'id' =>
                        absint(
                            $existing['id']
                        ),
                ),
                array(
                    '%s',
                    '%s',
                    '%s',
                ),
                array(
                    '%d',
                )
            );


        if ( $updated === false ) {

            return new WP_Error(
                'jfa_import_exclusion_update_failed',
                sprintf(
                    /* translators: %s: Database error message. */
                    __(
                        'The import exclusion could not be updated: %s',
                        'family-archive'
                    ),
                    $wpdb->last_error
                )
            );
        }


        return jfa_get_import_exclusion_by_key(
            $source_key
        );
    }


    $inserted =
        $wpdb->insert(
            $table,
            array(
                'native_exclusion_id' =>
                    wp_generate_uuid4(),

                'import_source_id' =>
                    $import_source_id,

                'source_person_id' =>
                    $source_person_id,

                'source_persistent_id' =>
                    $source_persistent_id,

                'source_key' =>
                    $source_key,

                'created_at' =>
                    $now,

                'updated_at' =>
                    $now,
            ),
            array(
                '%s',
                '%d',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
            )
        );


    if ( $inserted === false ) {

        return new WP_Error(
            'jfa_import_exclusion_insert_failed',
            sprintf(
                /* translators: %s: Database error message. */
                __(
                    'The import exclusion could not be saved: %s',
                    'family-archive'
                ),
                $wpdb->last_error
            )
        );
    }


    return jfa_get_import_exclusion_by_key(
        $source_key
    );
}


/**
 * Ta bort en exclusion.
 *
 * Funktionen är idempotent: en redan saknad exclusion
 * betraktas som ett lyckat resultat.
 */
function jfa_delete_import_exclusion(
    $import_source_id,
    $source_person_id
) {

    global $wpdb;


    $existing =
        jfa_get_import_exclusion(
            $import_source_id,
            $source_person_id
        );


    if ( ! $existing ) {
        return true;
    }


    $deleted =
        $wpdb->delete(
            jfa_import_exclusions_table_name(),
            array(
                'id' =>
                    absint(
                        $existing['id']
                    ),
            ),
            array(
                '%d',
            )
        );


    if ( $deleted === false ) {

        return new WP_Error(
            'jfa_import_exclusion_delete_failed',
            sprintf(
                /* translators: %s: Database error message. */
                __(
                    'The import exclusion could not be deleted: %s',
                    'family-archive'
                ),
                $wpdb->last_error
            )
        );
    }


    return true;
}


/**
 * Filtrera den normaliserade GEDCOM-vyn enligt explicita
 * exclusions för den aktuella importkällan.
 *
 * Resten av importmotorn ska inte behöva känna till
 * tombstones. Den får i stället en konsekvent delmängd av
 * GEDCOM-trädet där exkluderade personer och relationer
 * redan har tagits bort.
 *
 * Rå GEDCOM-data ändras inte; endast den normaliserade
 * arbetskopian filtreras.
 */
function jfa_gedcom_filter_import_exclusions(
    $source,
    $normalized
) {

    if (
        ! is_array( $source )
        || ! is_array( $normalized )
    ) {

        return new WP_Error(
            'jfa_gedcom_exclusion_filter_invalid_input',
            __(
                'The GEDCOM exclusion filter received invalid input.',
                'family-archive'
            )
        );
    }


    $source_uuid =
        trim(
            (string)
                (
                    $source[
                        'native_import_source_id'
                    ]
                    ?? ''
                )
        );


    if ( $source_uuid === '' ) {

        return new WP_Error(
            'jfa_gedcom_exclusion_filter_missing_source',
            __(
                'The import source has no stable identity.',
                'family-archive'
            )
        );
    }


    $excluded =
        array();

    $excluded_people =
        array();

    $kept_people =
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


        $source_key =
            $xref !== ''
                ? jfa_import_person_source_key(
                    $source_uuid,
                    $xref
                )
                : '';


        $exclusion =
            $source_key !== ''
                ? jfa_get_import_exclusion_by_key(
                    $source_key
                )
                : null;


        /*
         * Om XREF har ändrats försöker vi hitta samma
         * source identity via persistent identity.
         */
        if (
            ! $exclusion
        ) {

            $source_persistent_id =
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
                $source_persistent_id !== ''
            ) {

                $exclusion =
                    jfa_get_import_exclusion_by_persistent_id(
                        absint(
                            $source['id']
                        ),
                        $source_persistent_id
                    );
            }
        }


        $is_excluded =
            (bool) $exclusion;


        if ( $is_excluded ) {

            $excluded[$xref] =
                true;

            $excluded_people[] =
                $person;

            continue;
        }


        $kept_people[] =
            $person;
    }


    /*
     * Snabbväg när källan inte har några exclusions som
     * förekommer i den aktuella GEDCOM-filen.
     */
    if ( ! $excluded ) {

        return array(
            'normalized' =>
                $normalized,

            'excluded_xrefs' =>
                array(),

            'excluded_people' =>
                array(),
        );
    }


    $kept_families =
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

        $partners =
            array();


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


            if (
                $xref !== ''
                && isset(
                    $excluded[$xref]
                )
            ) {
                continue;
            }


            $partners[] =
                $partner;
        }


        $children =
            array();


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


            if (
                $child_xref !== ''
                && isset(
                    $excluded[
                        $child_xref
                    ]
                )
            ) {
                continue;
            }


            $relations =
                array();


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
                    $parent_xref !== ''
                    && isset(
                        $excluded[
                            $parent_xref
                        ]
                    )
                ) {
                    continue;
                }


                $relations[] =
                    $relation;
            }


            $child[
                'parent_relations'
            ] =
                $relations;

            $children[] =
                $child;
        }


        $family['partners'] =
            $partners;

        $family['children'] =
            $children;


        /*
         * En familj utan en enda kvarvarande medlem har
         * ingen funktion i JFA:s importerade delträd.
         */
        if (
            ! $partners
            && ! $children
        ) {
            continue;
        }


        $kept_families[] =
            $family;
    }


    $normalized['people'] =
        $kept_people;

    $normalized['families'] =
        $kept_families;


    return array(
        'normalized' =>
            $normalized,

        'excluded_xrefs' =>
            array_keys(
                $excluded
            ),

        'excluded_people' =>
            $excluded_people,
    );
}


/**
 * =========================================================
 * IMPORT SOURCE / RUN PERSISTENCE
 * =========================================================
 *
 * Detta lager registrerar en importkälla och en enskild
 * import-/previewkörning.
 *
 * Det skapar INTE personer, namn, familjer eller relationer.
 */


/**
 * Hämta importkälla via internt databas-ID.
 */
function jfa_get_import_source_by_id(
    $import_source_id
) {

    global $wpdb;


    $import_source_id =
        absint(
            $import_source_id
        );


    if ( ! $import_source_id ) {
        return null;
    }


    $table =
        jfa_import_sources_table_name();


    $row =
        $wpdb->get_row(
            $wpdb->prepare(
                "SELECT *
                 FROM {$table}
                 WHERE id = %d
                 LIMIT 1",
                $import_source_id
            ),
            ARRAY_A
        );


    return is_array( $row )
        ? $row
        : null;
}


/**
 * Skapa en ny logisk importkälla.
 *
 * En importkälla motsvarar exempelvis:
 *
 * "Mitt släktträd i MacFamilyTree"
 *
 * Samma källa återanvänds vid senare återimporter.
 */
function jfa_create_import_source(
    $args = array()
) {

    global $wpdb;


    $defaults =
        array(
            'native_import_source_id' =>
                '',

            'source_type' =>
                'gedcom',

            'label' =>
                '',

            'source_system' =>
                '',

            'source_system_version' =>
                '',

            'dialect' =>
                '',
        );


    $args =
        wp_parse_args(
            $args,
            $defaults
        );


    $native_id =
        trim(
            (string)
                $args[
                    'native_import_source_id'
                ]
        );


    if ( $native_id === '' ) {

        $native_id =
            wp_generate_uuid4();
    }


    if (
        ! jfa_import_valid_uuid(
            $native_id
        )
    ) {

        return new WP_Error(
            'jfa_import_source_invalid_id',
            __(
                'The import source ID is invalid.',
                'family-archive'
            )
        );
    }


    if (
        jfa_get_import_source_by_native_id(
            $native_id
        )
    ) {

        return new WP_Error(
            'jfa_import_source_exists',
            __(
                'An import source with this ID already exists.',
                'family-archive'
            )
        );
    }


    $label =
        sanitize_text_field(
            (string)
                $args['label']
        );


    if ( $label === '' ) {

        return new WP_Error(
            'jfa_import_source_missing_label',
            __(
                'The import source needs a name.',
                'family-archive'
            )
        );
    }


    $now =
        current_time(
            'mysql',
            true
        );


    $table =
        jfa_import_sources_table_name();


    $inserted =
        $wpdb->insert(
            $table,
            array(
                'native_import_source_id' =>
                    $native_id,

                'source_type' =>
                    sanitize_key(
                        (string)
                            $args[
                                'source_type'
                            ]
                    ),

                'label' =>
                    $label,

                'source_system' =>
                    sanitize_text_field(
                        (string)
                            $args[
                                'source_system'
                            ]
                    ),

                'source_system_version' =>
                    sanitize_text_field(
                        (string)
                            $args[
                                'source_system_version'
                            ]
                    ),

                'dialect' =>
                    sanitize_key(
                        (string)
                            $args[
                                'dialect'
                            ]
                    ),

                'created_at' =>
                    $now,

                'updated_at' =>
                    $now,
            ),
            array(
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
            )
        );


    if ( $inserted === false ) {

        return new WP_Error(
            'jfa_import_source_insert_failed',
            sprintf(
                /* translators: %s: Database error message. */
                __(
                    'The import source could not be saved: %s',
                    'family-archive'
                ),
                $wpdb->last_error
            )
        );
    }


    return jfa_get_import_source_by_id(
        $wpdb->insert_id
    );
}


/**
 * Registrera en GEDCOM import-/previewkörning.
 *
 * $document är resultatet från jfa_gedcom_read_file().
 *
 * $args kan innehålla:
 * - status
 * - report
 * - warning_count
 * - error_count
 * - person_count
 * - family_count
 */
function jfa_record_import_run(
    $import_source_id,
    $document,
    $args = array()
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
            'jfa_import_run_source_missing',
            __(
                'The import source does not exist.',
                'family-archive'
            )
        );
    }


    if ( ! is_array( $document ) ) {

        return new WP_Error(
            'jfa_import_run_invalid_document',
            __(
                'The GEDCOM document is invalid.',
                'family-archive'
            )
        );
    }


    $defaults =
        array(
            'status' =>
                'previewed',

            'report' =>
                array(),

            'warning_count' =>
                count(
                    (array)
                        (
                            $document[
                                'warnings'
                            ]
                            ?? array()
                        )
                ),

            'error_count' =>
                count(
                    (array)
                        (
                            $document[
                                'errors'
                            ]
                            ?? array()
                        )
                ),

            'person_count' =>
                absint(
                    $document[
                        'record_counts'
                    ][
                        'INDI'
                    ]
                    ?? 0
                ),

            'family_count' =>
                absint(
                    $document[
                        'record_counts'
                    ][
                        'FAM'
                    ]
                    ?? 0
                ),
        );


    $args =
        wp_parse_args(
            $args,
            $defaults
        );


    $sha256 =
        strtolower(
            trim(
                (string)
                    (
                        $document[
                            'file_sha256'
                        ]
                        ?? ''
                    )
            )
        );


    if (
        $sha256 !== ''
        && ! preg_match(
            '/^[0-9a-f]{64}$/',
            $sha256
        )
    ) {

        return new WP_Error(
            'jfa_import_run_invalid_hash',
            __(
                'The GEDCOM file hash is invalid.',
                'family-archive'
            )
        );
    }


    $report_json =
        null;


    if (
        ! empty(
            $args['report']
        )
    ) {

        $report_json =
            wp_json_encode(
                $args['report'],
                JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
            );


        if ( $report_json === false ) {

            return new WP_Error(
                'jfa_import_run_report_encode_failed',
                __(
                    'The import report could not be encoded.',
                    'family-archive'
                )
            );
        }
    }


    $now =
        current_time(
            'mysql',
            true
        );


    $table =
        jfa_import_runs_table_name();


    $inserted =
        $wpdb->insert(
            $table,
            array(
                'native_import_run_id' =>
                    wp_generate_uuid4(),

                'import_source_id' =>
                    $import_source_id,

                'original_file_name' =>
                    sanitize_text_field(
                        (string)
                            (
                                $document[
                                    'file_name'
                                ]
                                ?? ''
                            )
                    ),

                'file_sha256' =>
                    $sha256,

                'file_size' =>
                    max(
                        0,
                        (int)
                            (
                                $document[
                                    'file_size'
                                ]
                                ?? 0
                            )
                    ),

                'status' =>
                    sanitize_key(
                        (string)
                            $args['status']
                    ),

                'gedcom_version' =>
                    sanitize_text_field(
                        (string)
                            (
                                $document[
                                    'gedcom_version'
                                ]
                                ?? ''
                            )
                    ),

                'gedcom_form' =>
                    sanitize_text_field(
                        (string)
                            (
                                $document[
                                    'gedcom_form'
                                ]
                                ?? ''
                            )
                    ),

                'declared_charset' =>
                    sanitize_text_field(
                        (string)
                            (
                                $document[
                                    'declared_charset'
                                ]
                                ?? ''
                            )
                    ),

                'detected_charset' =>
                    sanitize_text_field(
                        (string)
                            (
                                $document[
                                    'transport'
                                ][
                                    'encoding'
                                ]
                                ?? ''
                            )
                    ),

                'source_system' =>
                    sanitize_text_field(
                        (string)
                            (
                                $document[
                                    'source_system'
                                ]
                                ?? ''
                            )
                    ),

                'source_system_version' =>
                    sanitize_text_field(
                        (string)
                            (
                                $document[
                                    'source_system_version'
                                ]
                                ?? ''
                            )
                    ),

                'dialect' =>
                    sanitize_key(
                        (string)
                            (
                                $document[
                                    'dialect'
                                ]
                                ?? ''
                            )
                    ),

                'importer_version' =>
                    defined(
                        'JFA_GEDCOM_READER_VERSION'
                    )
                        ? JFA_GEDCOM_READER_VERSION
                        : '',

                'person_count' =>
                    absint(
                        $args[
                            'person_count'
                        ]
                    ),

                'family_count' =>
                    absint(
                        $args[
                            'family_count'
                        ]
                    ),

                'warning_count' =>
                    absint(
                        $args[
                            'warning_count'
                        ]
                    ),

                'error_count' =>
                    absint(
                        $args[
                            'error_count'
                        ]
                    ),

                'report_json' =>
                    $report_json,

                'started_at' =>
                    $now,

                /*
                 * Preview-körningen är färdig redan när
                 * raden skrivs. Senare riktiga importer
                 * kan få separat start/finish-API.
                 */
                'finished_at' =>
                    $now,
            ),
            array(
                '%s',
                '%d',
                '%s',
                '%s',
                '%d',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%d',
                '%d',
                '%d',
                '%d',
                '%s',
                '%s',
                '%s',
            )
        );


    if ( $inserted === false ) {

        return new WP_Error(
            'jfa_import_run_insert_failed',
            sprintf(
                /* translators: %s: Database error message. */
                __(
                    'The import run could not be saved: %s',
                    'family-archive'
                ),
                $wpdb->last_error
            )
        );
    }


    return $wpdb->get_row(
        $wpdb->prepare(
            "SELECT *
             FROM {$table}
             WHERE id = %d
             LIMIT 1",
            $wpdb->insert_id
        ),
        ARRAY_A
    );
}


/**
 * =========================================================
 * PERSON SOURCE LINKS
 * =========================================================
 *
 * Stabil koppling mellan en JFA-person och en identitet
 * hos en extern importkälla.
 *
 * En befintlig source-key får aldrig automatiskt flyttas
 * från en JFA-person till en annan. En sådan situation är
 * en konflikt och måste granskas explicit.
 */


/**
 * Serialisera rå källinformation för en source link.
 */
function jfa_import_source_raw_json(
    $source_raw
) {

    if (
        $source_raw === null
        || $source_raw === ''
    ) {
        return null;
    }


    if ( is_string( $source_raw ) ) {

        return $source_raw;
    }


    $json =
        wp_json_encode(
            $source_raw,
            JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
        );


    return $json === false
        ? null
        : $json;
}


/**
 * Hämta source links för en JFA-person.
 */
function jfa_get_person_source_links(
    $person_post_id,
    $import_source_id = 0
) {

    global $wpdb;


    $person_post_id =
        absint(
            $person_post_id
        );

    $import_source_id =
        absint(
            $import_source_id
        );


    if (
        ! $person_post_id
        || get_post_type(
            $person_post_id
        ) !== 'jfa_person'
    ) {
        return array();
    }


    $table =
        jfa_person_source_links_table_name();


    if ( $import_source_id ) {

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT *
                 FROM {$table}
                 WHERE person_post_id = %d
                   AND import_source_id = %d
                 ORDER BY id ASC",
                $person_post_id,
                $import_source_id
            ),
            ARRAY_A
        );
    }


    return $wpdb->get_results(
        $wpdb->prepare(
            "SELECT *
             FROM {$table}
             WHERE person_post_id = %d
             ORDER BY id ASC",
            $person_post_id
        ),
        ARRAY_A
    );
}


/**
 * Skapa eller uppdatera en stabil person-källkoppling.
 *
 * Matchning sker endast på:
 *
 * import source UUID + source person ID
 *
 * Exempel:
 *
 * källa:
 *   6acc08b2-f9cd-4552-8c20-ae475f7a23d2
 *
 * person hos källan:
 *   @I1249472@
 *
 * Om source-key redan pekar på en annan JFA-person
 * returneras konflikt. Länken flyttas aldrig automatiskt.
 */
function jfa_upsert_person_source_link(
    $person_post_id,
    $import_source_id,
    $source_person_id,
    $source_raw = null
) {

    global $wpdb;


    $person_post_id =
        absint(
            $person_post_id
        );

    $import_source_id =
        absint(
            $import_source_id
        );

    $source_person_id =
        trim(
            (string)
                $source_person_id
        );


    if (
        ! $person_post_id
        || get_post_type(
            $person_post_id
        ) !== 'jfa_person'
    ) {

        return new WP_Error(
            'jfa_person_source_link_invalid_person',
            __(
                'The JFA person does not exist.',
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
            'jfa_person_source_link_invalid_source',
            __(
                'The import source does not exist.',
                'family-archive'
            )
        );
    }


    if ( $source_person_id === '' ) {

        return new WP_Error(
            'jfa_person_source_link_missing_source_person',
            __(
                'The source person ID is missing.',
                'family-archive'
            )
        );
    }


    $source_key =
        jfa_import_person_source_key(
            $source[
                'native_import_source_id'
            ],
            $source_person_id
        );


    if ( $source_key === '' ) {

        return new WP_Error(
            'jfa_person_source_link_key_failed',
            __(
                'The source identity could not be created.',
                'family-archive'
            )
        );
    }


    $existing =
        jfa_get_person_source_link_by_key(
            $source_key
        );


    /*
     * Samma källidentitet får aldrig automatiskt flyttas
     * till en annan JFA-person.
     */
    if (
        $existing
        && absint(
            $existing[
                'person_post_id'
            ]
        ) !== $person_post_id
    ) {

        return new WP_Error(
            'jfa_person_source_link_conflict',
            sprintf(
                /* translators: %d: WordPress post ID of the JFA person. */
                __(
                    'The source identity is already linked to JFA person %d.',
                    'family-archive'
                ),
                absint(
                    $existing[
                        'person_post_id'
                    ]
                )
            ),
            array(
                'existing_person_post_id' =>
                    absint(
                        $existing[
                            'person_post_id'
                        ]
                    ),

                'requested_person_post_id' =>
                    $person_post_id,

                'source_key' =>
                    $source_key,
            )
        );
    }


    $table =
        jfa_person_source_links_table_name();

    $now =
        current_time(
            'mysql',
            true
        );

    $raw =
        jfa_import_source_raw_json(
            $source_raw
        );


    /*
     * Befintlig korrekt länk: uppdatera endast
     * importmetadata. Stabil UUID och skapandedatum
     * bevaras.
     */
    if ( $existing ) {

        $updated =
            $wpdb->update(
                $table,
                array(
                    'source_person_id' =>
                        $source_person_id,

                    'source_active' =>
                        1,

                    'source_raw' =>
                        $raw,

                    'updated_at' =>
                        $now,
                ),
                array(
                    'id' =>
                        absint(
                            $existing['id']
                        ),
                ),
                array(
                    '%s',
                    '%d',
                    '%s',
                    '%s',
                ),
                array(
                    '%d',
                )
            );


        if ( $updated === false ) {

            return new WP_Error(
                'jfa_person_source_link_update_failed',
                sprintf(
                    /* translators: %s: Database error message. */
                    __(
                        'The source link could not be updated: %s',
                        'family-archive'
                    ),
                    $wpdb->last_error
                )
            );
        }


        return jfa_get_person_source_link_by_key(
            $source_key
        );
    }


    /*
     * Ny källidentitet.
     */
    $inserted =
        $wpdb->insert(
            $table,
            array(
                'native_link_id' =>
                    wp_generate_uuid4(),

                'person_post_id' =>
                    $person_post_id,

                'import_source_id' =>
                    $import_source_id,

                'source_person_id' =>
                    $source_person_id,

                'source_key' =>
                    $source_key,

                'source_active' =>
                    1,

                'source_raw' =>
                    $raw,

                'created_at' =>
                    $now,

                'updated_at' =>
                    $now,
            ),
            array(
                '%s',
                '%d',
                '%d',
                '%s',
                '%s',
                '%d',
                '%s',
                '%s',
                '%s',
            )
        );


    if ( $inserted === false ) {

        return new WP_Error(
            'jfa_person_source_link_insert_failed',
            sprintf(
                /* translators: %s: Database error message. */
                __(
                    'The source link could not be saved: %s',
                    'family-archive'
                ),
                $wpdb->last_error
            )
        );
    }


    return jfa_get_person_source_link_by_key(
        $source_key
    );
}


/**
 * Markera alla personidentiteter från en importkälla
 * inaktiva inför en full återimport.
 *
 * Personerna själva raderas eller döljs inte.
 *
 * Poster som fortfarande finns i källan aktiveras igen
 * genom jfa_upsert_person_source_link().
 */
function jfa_mark_person_source_links_inactive_for_source(
    $import_source_id
) {

    global $wpdb;


    $import_source_id =
        absint(
            $import_source_id
        );


    if (
        ! $import_source_id
        || ! jfa_get_import_source_by_id(
            $import_source_id
        )
    ) {

        return new WP_Error(
            'jfa_import_source_links_invalid_source',
            __(
                'The import source does not exist.',
                'family-archive'
            )
        );
    }


    $table =
        jfa_person_source_links_table_name();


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
            ),
            array(
                '%d',
                '%s',
            ),
            array(
                '%d',
            )
        );


    if ( $result === false ) {

        return new WP_Error(
            'jfa_import_source_links_deactivate_failed',
            sprintf(
                /* translators: %s: Database error message. */
                __(
                    'The source links could not be updated: %s',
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
