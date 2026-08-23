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
