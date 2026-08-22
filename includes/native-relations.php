<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * JFA NATIVE GENEALOGY RELATIONS
 * =========================================================
 *
 * Dessa tabeller ägs helt av JFA.
 *
 * Providerfält som husband, wife, frel och mrel är
 * importinformation och definierar inte JFA:s interna
 * relationsmodell.
 */


/**
 * Familjer/relationsgrupper.
 */
function jfa_native_families_table_name() {

    global $wpdb;

    return $wpdb->prefix
        . 'jfa_families';
}


/**
 * Medlemskap i familjer.
 *
 * role är providerneutralt:
 * - partner
 * - child
 */
function jfa_native_family_members_table_name() {

    global $wpdb;

    return $wpdb->prefix
        . 'jfa_family_members';
}


/**
 * Direkt relation mellan en förälder och ett barn.
 */
function jfa_native_parent_child_relations_table_name() {

    global $wpdb;

    return $wpdb->prefix
        . 'jfa_parent_child_relations';
}


/**
 * Skapa/uppdatera JFA:s native relationstabeller.
 */
function jfa_install_native_relation_tables() {

    global $wpdb;

    require_once ABSPATH
        . 'wp-admin/includes/upgrade.php';


    $charset_collate =
        $wpdb->get_charset_collate();


    /*
     * -----------------------------------------------------
     * Familjer
     * -----------------------------------------------------
     *
     * En familj är en neutral relationsgrupp och innehåller
     * inga father/mother/husband/wife-fält.
     */
    $families =
        jfa_native_families_table_name();

    $sql = "CREATE TABLE {$families} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        native_family_id char(36) NOT NULL,
        source_provider varchar(50) NOT NULL DEFAULT '',
        source_tree_id varchar(191) NOT NULL DEFAULT '',
        source_family_id varchar(191) NOT NULL DEFAULT '',
        source_persistent_id varchar(191) NOT NULL DEFAULT '',
        source_key char(64) DEFAULT NULL,
        source_active tinyint(1) NOT NULL DEFAULT 1,
        source_raw longtext NULL,
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY native_family_id (native_family_id),
        UNIQUE KEY source_key (source_key),
        KEY source_family (source_provider,source_tree_id,source_family_id),
        KEY source_persistent (source_provider,source_tree_id,source_persistent_id)
    ) {$charset_collate};";

    dbDelta( $sql );


    /*
     * -----------------------------------------------------
     * Familjemedlemmar
     * -----------------------------------------------------
     *
     * Samma tabell används för partner och barn.
     *
     * source_role kan exempelvis bevara external provider:s
     * husband/wife utan att göra könsrollen till
     * en del av JFA:s native modell.
     */
    $members =
        jfa_native_family_members_table_name();

    $sql = "CREATE TABLE {$members} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        native_member_id char(36) NOT NULL,
        family_id bigint(20) unsigned NOT NULL,
        person_post_id bigint(20) unsigned NOT NULL,
        role varchar(20) NOT NULL,
        sort_order smallint(5) unsigned NOT NULL DEFAULT 0,
        is_primary tinyint(1) NOT NULL DEFAULT 0,
        source_role varchar(50) NOT NULL DEFAULT '',
        source_active tinyint(1) NOT NULL DEFAULT 1,
        source_key char(64) DEFAULT NULL,
        source_raw longtext NULL,
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY native_member_id (native_member_id),
        UNIQUE KEY source_key (source_key),
        KEY family_role (family_id,role),
        KEY person_role (person_post_id,role),
        KEY family_person (family_id,person_post_id)
    ) {$charset_collate};";

    dbDelta( $sql );


    /*
     * -----------------------------------------------------
     * Förälder -> barn
     * -----------------------------------------------------
     *
     * Relationstypen hör till det enskilda paret
     * förälder/barn, inte hela familjen.
     *
     * is_curated = 1 betyder att JFA/användaren själv
     * har fastställt relationstypen.
     */
    $relations =
        jfa_native_parent_child_relations_table_name();

    $sql = "CREATE TABLE {$relations} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        native_relation_id char(36) NOT NULL,
        family_id bigint(20) unsigned NOT NULL,
        parent_post_id bigint(20) unsigned NOT NULL,
        child_post_id bigint(20) unsigned NOT NULL,
        relation_type varchar(30) NOT NULL DEFAULT 'unknown',
        is_curated tinyint(1) NOT NULL DEFAULT 0,
        source_relation_type varchar(50) NOT NULL DEFAULT '',
        source_parent_role varchar(50) NOT NULL DEFAULT '',
        source_active tinyint(1) NOT NULL DEFAULT 1,
        source_key char(64) DEFAULT NULL,
        source_raw longtext NULL,
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY native_relation_id (native_relation_id),
        UNIQUE KEY source_key (source_key),
        KEY family_child (family_id,child_post_id),
        KEY parent_child (parent_post_id,child_post_id),
        KEY child_parent (child_post_id,parent_post_id)
    ) {$charset_collate};";

    dbDelta( $sql );
}


/**
 * =========================================================
 * IMPORT / SYNKRONISERING
 * =========================================================
 */


/**
 * Stabil source-key för en importerad relationspost.
 */
function jfa_native_relation_source_key(
    $kind,
    $provider_id,
    $tree_id,
    ...$parts
) {

    $kind =
        sanitize_key(
            (string) $kind
        );

    $provider_id =
        sanitize_key(
            (string) $provider_id
        );

    $tree_id =
        (string) $tree_id;


    if (
        $kind === ''
        || $provider_id === ''
        || $tree_id === ''
    ) {
        return '';
    }


    $values = array(
        $kind,
        $provider_id,
        $tree_id,
    );


    foreach ( $parts as $part ) {

        $part =
            (string) $part;

        if ( $part === '' ) {
            return '';
        }

        $values[] = $part;
    }


    return hash(
        'sha256',
        implode(
            "\0",
            $values
        )
    );
}


/**
 * Tillåtna kuraterade förälder-barn-relationer.
 */
function jfa_sanitize_native_parent_relation_type(
    $type
) {

    $type =
        sanitize_key(
            (string) $type
        );

    $allowed = array(
        'unknown',
        'biological',
        'adoptive',
        'foster',
        'step',
        'other',
    );


    return in_array(
        $type,
        $allowed,
        true
    )
        ? $type
        : 'unknown';
}


/**
 * Serialisera rå importdata.
 */
function jfa_native_relation_source_raw(
    $value
) {

    if ( $value === null ) {
        return null;
    }


    return wp_json_encode(
        $value,
        JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
    );
}


/**
 * Hämta JFA-profil för en importerad personidentitet.
 */
function jfa_native_relation_profile_from_source(
    $provider_id,
    $tree_id,
    $external_person_id,
    &$cache = array()
) {

    $key =
        sanitize_key(
            (string) $provider_id
        )
        . '|'
        . (string) $tree_id
        . '|'
        . (string) $external_person_id;


    if (
        array_key_exists(
            $key,
            $cache
        )
    ) {
        return $cache[ $key ];
    }


    $profile =
        jfa_get_profile_post_by_genealogy_id(
            $provider_id,
            $tree_id,
            $external_person_id
        );


    $cache[ $key ] =
        $profile instanceof WP_Post
            ? $profile
            : null;


    return $cache[ $key ];
}


/**
 * Upsert av importerad JFA-familj.
 *
 * Returnerar tabellens numeriska family_id.
 */
function jfa_upsert_native_imported_family(
    $provider_id,
    $tree_id,
    $source_family_id,
    $source_raw = null,
    $source_persistent_id = ''
) {

    global $wpdb;

    $provider_id =
        sanitize_key(
            (string) $provider_id
        );

    $tree_id =
        (string) $tree_id;

    $source_family_id =
        (string) $source_family_id;

    $source_persistent_id =
        trim(
            (string)
                $source_persistent_id
        );


    $source_key =
        jfa_native_relation_source_key(
            'family',
            $provider_id,
            $tree_id,
            $source_family_id
        );


    if ( $source_key === '' ) {
        return 0;
    }


    $table =
        jfa_native_families_table_name();

    $existing =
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


    /*
     * XREF/source_key är första matchningen.
     *
     * Om familjens XREF har ändrats får en unik persistent
     * extern identitet återknyta samma native familj.
     */
    if (
        ! is_array( $existing )
        && $source_persistent_id !== ''
    ) {

        $persistent_matches =
            $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT *
                     FROM {$table}
                     WHERE source_provider = %s
                       AND source_tree_id = %s
                       AND source_persistent_id = %s
                     ORDER BY id ASC",
                    $provider_id,
                    $tree_id,
                    $source_persistent_id
                ),
                ARRAY_A
            );


        if (
            count(
                $persistent_matches
            ) > 1
        ) {
            return 0;
        }


        if (
            count(
                $persistent_matches
            ) === 1
        ) {
            $existing =
                $persistent_matches[0];
        }
    }


    $now =
        current_time(
            'mysql',
            true
        );


    $data = array(
        'source_provider' =>
            $provider_id,

        'source_tree_id' =>
            $tree_id,

        'source_family_id' =>
            $source_family_id,

        'source_persistent_id' =>
            $source_persistent_id,

        'source_key' =>
            $source_key,

        'source_active' =>
            1,

        'source_raw' =>
            jfa_native_relation_source_raw(
                $source_raw
            ),

        'updated_at' =>
            $now,
    );


    if ( is_array( $existing ) ) {

        $wpdb->update(
            $table,
            $data,
            array(
                'id' =>
                    absint(
                        $existing['id']
                    ),
            )
        );

        return absint(
            $existing['id']
        );
    }


    $data['native_family_id'] =
        wp_generate_uuid4();

    $data['created_at'] =
        $now;


    if (
        ! $wpdb->insert(
            $table,
            $data
        )
    ) {
        return 0;
    }


    return absint(
        $wpdb->insert_id
    );
}


/**
 * Upsert av importerad familjemedlem.
 */
function jfa_upsert_native_imported_family_member(
    $provider_id,
    $tree_id,
    $source_family_id,
    $family_id,
    $external_person_id,
    $person_post_id,
    $role,
    $source_role = '',
    $sort_order = 0,
    $is_primary = false,
    $source_raw = null
) {

    global $wpdb;

    $role =
        sanitize_key(
            (string) $role
        );


    if (
        ! in_array(
            $role,
            array(
                'partner',
                'child',
            ),
            true
        )
    ) {
        return 0;
    }


    $source_key =
        jfa_native_relation_source_key(
            'member',
            $provider_id,
            $tree_id,
            $source_family_id,
            $role,
            $external_person_id
        );


    if ( $source_key === '' ) {
        return 0;
    }


    $table =
        jfa_native_family_members_table_name();

    $existing =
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


    /*
     * När externa person- eller familje-XREF har ändrats
     * är family_id + person_post_id + role fortfarande
     * JFA-stabila.
     */
    if ( ! is_array( $existing ) ) {

        $native_matches =
            $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT *
                     FROM {$table}
                     WHERE family_id = %d
                       AND person_post_id = %d
                       AND role = %s
                     ORDER BY id ASC",
                    absint( $family_id ),
                    absint( $person_post_id ),
                    $role
                ),
                ARRAY_A
            );


        if (
            count(
                $native_matches
            ) > 1
        ) {
            return 0;
        }


        if (
            count(
                $native_matches
            ) === 1
        ) {
            $existing =
                $native_matches[0];
        }
    }


    $now =
        current_time(
            'mysql',
            true
        );


    $data = array(
        'family_id' =>
            absint( $family_id ),

        'person_post_id' =>
            absint( $person_post_id ),

        'role' =>
            $role,

        'sort_order' =>
            absint( $sort_order ),

        'is_primary' =>
            $is_primary
                ? 1
                : 0,

        'source_role' =>
            sanitize_key(
                (string) $source_role
            ),

        'source_active' =>
            1,

        'source_key' =>
            $source_key,

        'source_raw' =>
            jfa_native_relation_source_raw(
                $source_raw
            ),

        'updated_at' =>
            $now,
    );


    if ( is_array( $existing ) ) {

        $wpdb->update(
            $table,
            $data,
            array(
                'id' =>
                    absint(
                        $existing['id']
                    ),
            )
        );

        return absint(
            $existing['id']
        );
    }


    $data['native_member_id'] =
        wp_generate_uuid4();

    $data['created_at'] =
        $now;


    if (
        ! $wpdb->insert(
            $table,
            $data
        )
    ) {
        return 0;
    }


    return absint(
        $wpdb->insert_id
    );
}


/**
 * Upsert av importerad parent-child-relation.
 *
 * Importmetadata får uppdateras fritt.
 * En redan kuraterad JFA-relationstyp skrivs däremot
 * aldrig över av providern.
 */
function jfa_upsert_native_imported_parent_child_relation(
    $provider_id,
    $tree_id,
    $source_family_id,
    $family_id,
    $parent_external_id,
    $parent_post_id,
    $child_external_id,
    $child_post_id,
    $source_parent_role = '',
    $source_relation_type = '',
    $legacy_curated_type = '',
    $source_raw = null,
    $normalized_relation_type = ''
) {

    global $wpdb;


    /*
     * Importlagret kan skicka en redan normaliserad
     * JFA-relationstyp.
     *
     * Exempel:
     *
     * Natural -> biological
     * Adopted -> adoptive
     * Step    -> step
     *
     * Rå källklassificering sparas fortfarande separat
     * i source_relation_type/source_raw.
     */
    $normalized_relation_type =
        sanitize_key(
            (string)
                $normalized_relation_type
        );

    $has_normalized_relation_type =
        $normalized_relation_type !== '';


    if ( $has_normalized_relation_type ) {

        $normalized_relation_type =
            jfa_sanitize_native_parent_relation_type(
                $normalized_relation_type
            );
    }


    $source_key =
        jfa_native_relation_source_key(
            'parent-child',
            $provider_id,
            $tree_id,
            $source_family_id,
            $parent_external_id,
            $child_external_id
        );


    if ( $source_key === '' ) {
        return 0;
    }


    $table =
        jfa_native_parent_child_relations_table_name();

    $existing =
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


    /*
     * När externa XREF har ändrats är samma native familj,
     * förälder och barn en stabil fallback.
     */
    if ( ! is_array( $existing ) ) {

        $native_matches =
            $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT *
                     FROM {$table}
                     WHERE family_id = %d
                       AND parent_post_id = %d
                       AND child_post_id = %d
                     ORDER BY id ASC",
                    absint( $family_id ),
                    absint( $parent_post_id ),
                    absint( $child_post_id )
                ),
                ARRAY_A
            );


        if (
            count(
                $native_matches
            ) > 1
        ) {
            return 0;
        }


        if (
            count(
                $native_matches
            ) === 1
        ) {
            $existing =
                $native_matches[0];
        }
    }


    $now =
        current_time(
            'mysql',
            true
        );


    $data = array(
        'family_id' =>
            absint( $family_id ),

        'parent_post_id' =>
            absint( $parent_post_id ),

        'child_post_id' =>
            absint( $child_post_id ),

        'source_relation_type' =>
            sanitize_key(
                (string)
                    $source_relation_type
            ),

        'source_parent_role' =>
            sanitize_key(
                (string)
                    $source_parent_role
            ),

        'source_active' =>
            1,

        'source_key' =>
            $source_key,

        'source_raw' =>
            jfa_native_relation_source_raw(
                $source_raw
            ),

        'updated_at' =>
            $now,
    );


    /*
     * Gamla jfa_parent_relations är uttryckligen
     * manuellt kuraterade JFA-uppgifter.
     *
     * De används endast om raden inte redan har en
     * kuraterad native klassificering.
     */
    $legacy_curated_type =
        sanitize_key(
            (string)
                $legacy_curated_type
        );


    if (
        ! is_array( $existing )
        || empty(
            $existing['is_curated']
        )
    ) {

        if ( $legacy_curated_type !== '' ) {

            $data['relation_type'] =
                jfa_sanitize_native_parent_relation_type(
                    $legacy_curated_type
                );

            $data['is_curated'] =
                1;

        } elseif (
            $has_normalized_relation_type
        ) {

            /*
             * Importlagret har uttryckligen översatt
             * källans vokabulär till JFA:s vokabulär.
             *
             * Det är fortfarande importerad data,
             * därför is_curated = 0.
             */
            $data['relation_type'] =
                $normalized_relation_type;

            $data['is_curated'] =
                0;

        } elseif ( ! is_array( $existing ) ) {

            $data['relation_type'] =
                'unknown';

            $data['is_curated'] =
                0;
        }
    }


    if ( is_array( $existing ) ) {

        $wpdb->update(
            $table,
            $data,
            array(
                'id' =>
                    absint(
                        $existing['id']
                    ),
            )
        );

        return absint(
            $existing['id']
        );
    }


    $data['native_relation_id'] =
        wp_generate_uuid4();

    $data['created_at'] =
        $now;


    if (
        ! $wpdb->insert(
            $table,
            $data
        )
    ) {
        return 0;
    }


    return absint(
        $wpdb->insert_id
    );
}


/**
 * Markera relationer från EN specifik importkälla som
 * inaktiva inför full återimport.
 *
 * provider + tree/source namespace används tillsammans.
 *
 * Det är avgörande för GEDCOM eftersom flera logiska
 * importkällor alla använder source_provider = gedcom.
 */
function jfa_mark_native_import_relations_inactive(
    $provider_id,
    $tree_id
) {

    global $wpdb;


    $provider_id =
        sanitize_key(
            (string)
                $provider_id
        );

    $tree_id =
        trim(
            (string)
                $tree_id
        );


    if (
        $provider_id === ''
        || $tree_id === ''
    ) {
        return false;
    }


    $families =
        jfa_native_families_table_name();

    $members =
        jfa_native_family_members_table_name();

    $relations =
        jfa_native_parent_child_relations_table_name();


    $family_ids =
        array_map(
            'absint',
            (array)
                $wpdb->get_col(
                    $wpdb->prepare(
                        "SELECT id
                         FROM {$families}
                         WHERE source_provider = %s
                           AND source_tree_id = %s",
                        $provider_id,
                        $tree_id
                    )
                )
        );


    if ( $family_ids ) {

        $id_list =
            implode(
                ',',
                $family_ids
            );


        $wpdb->query(
            "UPDATE {$members}
             SET source_active = 0
             WHERE family_id IN ({$id_list})"
        );


        $wpdb->query(
            "UPDATE {$relations}
             SET source_active = 0
             WHERE family_id IN ({$id_list})"
        );
    }


    $wpdb->update(
        $families,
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
            'source_provider' =>
                $provider_id,

            'source_tree_id' =>
                $tree_id,
        )
    );


    return true;
}


/**
 * =========================================================
 * NATIVE RUNTIME ACCESS
 * =========================================================
 */


/**
 * Hämta en native familj via JFA:s permanenta UUID.
 */
function jfa_get_native_family_by_native_id(
    $native_family_id
) {

    global $wpdb;

    $native_family_id =
        trim(
            (string) $native_family_id
        );


    if ( $native_family_id === '' ) {
        return null;
    }


    $table =
        jfa_native_families_table_name();


    return $wpdb->get_row(
        $wpdb->prepare(
            "SELECT *
             FROM {$table}
             WHERE native_family_id = %s
             LIMIT 1",
            $native_family_id
        ),
        ARRAY_A
    );
}


/**
 * Hämta familjenivåklassificering för en native
 * föräldrafamilj.
 *
 * DB8 lagrar korrekt relationstyp per enskild
 * förälder -> barn-länk.
 *
 * Den äldre frontendmodellen kan däremot bara visa
 * en relationstyp för hela familjen. Därför returnerar
 * vi en familjetyp endast när samtliga aktiva länkar
 * är kuraterade och har samma typ.
 *
 * Blandade relationstyper kollapsas aldrig till en
 * påhittad familjeklassificering.
 */
function jfa_get_native_parent_family_relation_type(
    $child_post_id,
    $native_family_id
) {

    global $wpdb;

    $child_post_id =
        absint(
            $child_post_id
        );


    if ( ! $child_post_id ) {
        return '';
    }


    $family =
        jfa_get_native_family_by_native_id(
            $native_family_id
        );


    if ( ! is_array( $family ) ) {
        return '';
    }


    $table =
        jfa_native_parent_child_relations_table_name();


    $rows =
        $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    relation_type,
                    is_curated
                 FROM {$table}
                 WHERE family_id = %d
                   AND child_post_id = %d
                   AND source_active = 1
                 ORDER BY id ASC",
                absint(
                    $family['id']
                ),
                $child_post_id
            ),
            ARRAY_A
        );


    if ( ! $rows ) {
        return '';
    }


    $types = array();


    foreach ( $rows as $row ) {

        if (
            empty(
                $row['is_curated']
            )
        ) {
            return '';
        }


        $type =
            jfa_sanitize_native_parent_relation_type(
                isset(
                    $row['relation_type']
                )
                    ? $row['relation_type']
                    : ''
            );


        if ( $type === 'unknown' ) {
            return '';
        }


        $types[ $type ] =
            true;
    }


    if ( count( $types ) !== 1 ) {
        return '';
    }


    return (string)
        array_key_first(
            $types
        );
}


/**
 * Sätt den äldre familjenivåklassificeringen på en
 * native familj.
 *
 * UI:t arbetar fortfarande på familjenivå. Därför
 * appliceras valet på varje aktiv parent-child-länk
 * för barnet i den aktuella familjen.
 *
 * Tom typ betyder att den manuella klassificeringen
 * tas bort och relationen återgår till unknown.
 */
function jfa_set_native_parent_family_relation_type(
    $child_post_id,
    $native_family_id,
    $type
) {

    global $wpdb;

    $child_post_id =
        absint(
            $child_post_id
        );


    if ( ! $child_post_id ) {
        return false;
    }


    $family =
        jfa_get_native_family_by_native_id(
            $native_family_id
        );


    if ( ! is_array( $family ) ) {
        return false;
    }


    $type =
        sanitize_key(
            (string) $type
        );


    if ( $type === '' ) {

        $relation_type =
            'unknown';

        $is_curated =
            0;

    } else {

        $relation_type =
            jfa_sanitize_native_parent_relation_type(
                $type
            );


        /*
         * Ett okänt/ogiltigt inkommande värde ska inte
         * av misstag bli en kuraterad "unknown".
         */
        if (
            $relation_type === 'unknown'
            && $type !== 'unknown'
        ) {
            return false;
        }


        $is_curated =
            1;
    }


    $table =
        jfa_native_parent_child_relations_table_name();


    $result =
        $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$table}
                 SET
                    relation_type = %s,
                    is_curated = %d,
                    updated_at = %s
                 WHERE family_id = %d
                   AND child_post_id = %d
                   AND source_active = 1",
                $relation_type,
                $is_curated,
                current_time(
                    'mysql',
                    true
                ),
                absint(
                    $family['id']
                ),
                $child_post_id
            )
        );


    return $result !== false;
}
