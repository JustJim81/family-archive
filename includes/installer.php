<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * INSTALLATION OCH UPPGRADERING
 * =========================================================
 */


/**
 * Installera grundinställning för privat lagring.
 *
 * Funktionen är icke-destruktiv. En redan vald
 * lagringsstrategi skrivs aldrig över.
 */
function jfa_install_private_storage_defaults() {

    if (
        get_option(
            'jfa_private_storage_strategy',
            null
        ) === null
    ) {
        add_option(
            'jfa_private_storage_strategy',
            'protected_uploads',
            '',
            false
        );
    }
}


/**
 * Säkerställ en permanent identitet för installationen.
 *
 * Detta är inte en databasversion och används inte för
 * importidentitet. Syftet är endast att kunna känna igen
 * samma Family Archive-installation över framtida
 * pluginuppdateringar och återaktiveringar.
 */
function jfa_ensure_installation_identity() {

    $installation_id =
        trim(
            (string)
            get_option(
                'jfa_installation_id',
                ''
            )
        );


    if (
        preg_match(
            '/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/i',
            $installation_id
        ) === 1
    ) {
        return $installation_id;
    }


    $installation_id =
        wp_generate_uuid4();


    update_option(
        'jfa_installation_id',
        $installation_id,
        false
    );


    return $installation_id;
}


/**
 * Finns spår av en tidigare Family Archive-installation?
 *
 * Kontrollen är avsiktligt bredare än bara jfa_settings
 * och jfa_db_version. Om någon av dessa options manuellt
 * har försvunnit ska kvarvarande JFA-tabeller eller
 * WordPress-innehåll ändå hindra first-install onboarding.
 */
function jfa_installation_has_existing_footprint() {

    global $wpdb;


    $option_names =
        array(
            'jfa_installation_id',
            'jfa_db_version',
            'jfa_plugin_version',
            'jfa_settings',
            'jfa_private_storage_strategy',
        );


    foreach (
        $option_names
        as $option_name
    ) {

        if (
            get_option(
                $option_name,
                null
            ) !== null
        ) {
            return true;
        }
    }


    /*
     * JFA-innehåll i wp_posts räknas som installationsspår
     * även om posttypen inte hunnit registreras i den
     * aktuella activation-requesten.
     */
    $post_type_pattern =
        $wpdb->esc_like(
            'jfa_'
        )
        . '%';


    $existing_post_id =
        $wpdb->get_var(
            $wpdb->prepare(
                "SELECT ID
                 FROM {$wpdb->posts}
                 WHERE post_type LIKE %s
                 LIMIT 1",
                $post_type_pattern
            )
        );


    if ( $existing_post_id ) {
        return true;
    }


    /*
     * Även en tom äldre installation har normalt JFA:s
     * egna tabeller. De är därför en sista durable signal
     * när både options och innehåll saknas.
     */
    $table_pattern =
        $wpdb->esc_like(
            $wpdb->prefix
            . 'jfa_'
        )
        . '%';


    $existing_table =
        $wpdb->get_var(
            $wpdb->prepare(
                'SHOW TABLES LIKE %s',
                $table_pattern
            )
        );


    return (
        is_string(
            $existing_table
        )
        && $existing_table !== ''
    );
}


/**
 * Installera grundläggande plugin-data.
 *
 * Funktionen är medvetet icke-destruktiv.
 * Befintliga inställningar skrivs inte över.
 */
function jfa_install_plugin_data() {

    jfa_install_roles_and_capabilities();

    jfa_install_person_names_table();

    jfa_install_native_relation_tables();

    jfa_install_event_tables();

    jfa_install_genealogy_import_tables();

    jfa_install_private_storage_defaults();

    jfa_ensure_installation_identity();


    if (
        get_option(
            'jfa_settings',
            null
        ) === null
    ) {
        add_option(
            'jfa_settings',
            jfa_default_settings(),
            '',
            false
        );
    }


    update_option(
        'jfa_db_version',
        JFA_DB_VERSION,
        false
    );

    update_option(
        'jfa_plugin_version',
        JFA_VERSION,
        false
    );


    /*
     * Rewrite-regler flushas först efter att WordPress
     * har registrerat pluginets regler på init.
     */
    update_option(
        'jfa_rewrite_flush_needed',
        1,
        false
    );
}


/**
 * Körs vid pluginaktivering.
 */
function jfa_activate_plugin() {

    /*
     * First-install onboarding får endast starta när JFA
     * verkligen saknade tidigare installationsspår före
     * aktiveringen.
     *
     * Det förhindrar att återaktivering eller uppgradering av
     * en befintlig installation plötsligt visar setupguiden.
     */
    $is_fresh_install =
        ! jfa_installation_has_existing_footprint();


    /*
     * Läs installerad dataversion INNAN grundinstallationen
     * uppdaterar versionsinformationen.
     *
     * Det gör att en uppgradering som sker medan pluginet
     * är avaktiverat inte kan hoppa över datamigreringar
     * vid nästa aktivering.
     */
    $installed_db_version =
        (string) get_option(
            'jfa_db_version',
            '0'
        );


    jfa_install_plugin_data();


    $upgrade_result =
        true;


    /*
     * En verklig nyinstallation har precis fått det aktuella
     * schemat direkt genom jfa_install_plugin_data().
     *
     * Historiska datamigreringar gäller endast installationer
     * som redan fanns före denna aktivering.
     */
    if (
        ! $is_fresh_install
        && version_compare(
            $installed_db_version,
            JFA_DB_VERSION,
            '<'
        )
    ) {

        $upgrade_result =
            jfa_run_upgrades(
                $installed_db_version
            );


        /*
         * Grundinstallationen ovan skriver den aktuella
         * dataversionen innan migreringarna körs.
         *
         * Om en migrering misslyckas måste därför den
         * tidigare versionen återställas. Annars skulle
         * nästa plugin-load felaktigt tro att uppgraderingen
         * redan är färdig.
         */
        if (
            is_wp_error(
                $upgrade_result
            )
        ) {

            update_option(
                'jfa_db_version',
                $installed_db_version,
                false
            );
        }
    }


    /*
     * Setup markeras först när grundinstallation och eventuella
     * migreringar har gått igenom utan WP_Error.
     */
    if (
        $is_fresh_install
        && ! is_wp_error(
            $upgrade_result
        )
    ) {

        update_option(
            'jfa_onboarding_status',
            'pending',
            false
        );

        update_option(
            'jfa_onboarding_redirect_pending',
            1,
            false
        );
    }
}

register_activation_hook(
    JFA_PLUGIN_FILE,
    'jfa_activate_plugin'
);


/**
 * Upgrade till dataversion 1.
 *
 * Första versionen skapar bara generell settings-baslinje
 * och markerar rewrite-regler för uppdatering.
 */
function jfa_upgrade_to_db_version_1() {

    if (
        get_option(
            'jfa_settings',
            null
        ) === null
    ) {
        add_option(
            'jfa_settings',
            jfa_default_settings(),
            '',
            false
        );
    }


    update_option(
        'jfa_rewrite_flush_needed',
        1,
        false
    );
}


/**
 * Upgrade till dataversion 2.
 *
 * Introducerar JFA:s egna roller och capabilities.
 */
function jfa_upgrade_to_db_version_2() {

    jfa_install_roles_and_capabilities();
}


/**
 * Upgrade till dataversion 3.
 *
 * Lägger till generell åtkomst till JFA:s adminområde.
 */
function jfa_upgrade_to_db_version_3() {

    jfa_install_roles_and_capabilities();
}


/**
 * Upgrade till dataversion 4.
 *
 * Introducerar konfigurerbara permalink-baser för
 * enskilda personer, fotografier, album och dokument.
 */
function jfa_upgrade_to_db_version_4() {

    $settings = get_option(
        'jfa_settings',
        array()
    );

    if ( ! is_array( $settings ) ) {
        $settings = array();
    }

    if (
        ! isset( $settings['content_slugs'] )
        || ! is_array(
            $settings['content_slugs']
        )
    ) {

        $defaults = jfa_default_settings();

        $settings['content_slugs'] =
            $defaults['content_slugs'];

        update_option(
            'jfa_settings',
            $settings,
            false
        );
    }

    update_option(
        'jfa_rewrite_flush_needed',
        1,
        false
    );
}


/**
 * Upgrade till dataversion 5.
 *
 * Reserverad historisk dataversion.
 */
function jfa_upgrade_to_db_version_5() {

    return true;
}


/**
 * Upgrade till dataversion 6.
 *
 * Ger varje JFA-person en intern stabil identitet som
 * inte beror på GEDCOM, external provider eller annan importkälla.
 *
 * Själva genealogiska fälten fylls av den normala
 * providersynken och inte av databasuppgraderingen.
 */
function jfa_upgrade_to_db_version_6() {

    $profiles =
        get_posts(
            array(
                'post_type' =>
                    'jfa_person',

                'post_status' =>
                    'any',

                'posts_per_page' =>
                    -1,

                'fields' =>
                    'ids',
            )
        );

    foreach ( $profiles as $post_id ) {

        $post_id =
            absint( $post_id );

        if ( ! $post_id ) {
            continue;
        }

        $native_id =
            trim(
                (string) get_post_meta(
                    $post_id,
                    '_jfa_native_id',
                    true
                )
            );

        if ( $native_id !== '' ) {
            continue;
        }

        update_post_meta(
            $post_id,
            '_jfa_native_id',
            wp_generate_uuid4()
        );
    }
}


/**
 * Upgrade till dataversion 7.
 *
 * Introducerar JFA:s strukturerade namnmodell.
 *
 * Uppgraderingen skapar endast den egna tabellen.
 * Importerade namn fylls vid nästa providersynk så att
 * uppgraderingen inte är beroende av external provider eller annan
 * extern genealogisk backend.
 */
function jfa_upgrade_to_db_version_7() {

    jfa_install_person_names_table();
}


/**
 * Upgrade till dataversion 8.
 *
 * Introducerar JFA:s provideroberoende familje- och
 * relationsmodell.
 *
 * Uppgraderingen skapar endast JFA:s egna tabeller.
 * Ingen data läses från external provider eller annan provider här.
 * Import/migrering sker separat.
 */
function jfa_upgrade_to_db_version_8() {

    jfa_install_native_relation_tables();
}


/**
 * Upgrade till dataversion 9.
 *
 * Introducerar JFA:s provideroberoende importhistorik
 * och stabila kopplingar mellan käll-ID:n och JFA-personer.
 *
 * Inga GEDCOM-filer läses och ingen befintlig genealogisk
 * data ändras under databasuppgraderingen.
 */
function jfa_upgrade_to_db_version_9() {

    jfa_install_genealogy_import_tables();
}


/**
 * Upgrade till dataversion 10.
 *
 * Introducerar source-bundna import exclusions.
 *
 * En exclusion är en persistent tombstone som gör att en
 * uttryckligen bortvald source-person inte automatiskt
 * återskapas vid framtida återimporter.
 *
 * Uppgraderingen är additiv och ändrar ingen befintlig
 * person-, namn- eller relationsdata.
 */
function jfa_upgrade_to_db_version_10() {

    jfa_install_genealogy_import_tables();
}


/**
 * Upgrade till dataversion 11.
 *
 * Reserverad historisk dataversion.
 */
function jfa_upgrade_to_db_version_11() {

    return true;
}


/**
 * Upgrade till dataversion 12.
 *
 * Reserverad historisk dataversion.
 */
function jfa_upgrade_to_db_version_12() {

    return true;
}


/**
 * Upgrade till dataversion 13.
 *
 * Reserverad historisk dataversion.
 */
function jfa_upgrade_to_db_version_13() {

    return true;
}


/**
 * Upgrade till dataversion 14.
 *
 * Sedan DB13 använder Family Archive alltid native
 * genealogy runtime. Den gamla sparade providerinställningen
 * har därför ingen produktfunktion längre och tas bort.
 */
function jfa_upgrade_to_db_version_14() {

    $settings =
        get_option(
            'jfa_settings',
            array()
        );


    if ( ! is_array( $settings ) ) {
        $settings = array();
    }


    if (
        array_key_exists(
            'genealogy_provider',
            $settings
        )
    ) {

        unset(
            $settings[
                'genealogy_provider'
            ]
        );


        update_option(
            'jfa_settings',
            $settings,
            false
        );
    }


    $saved =
        get_option(
            'jfa_settings',
            array()
        );


    if (
        is_array( $saved )
        && array_key_exists(
            'genealogy_provider',
            $saved
        )
    ) {

        return new WP_Error(
            'jfa_db14_provider_setting_retirement_failed',
            __(
                'The legacy genealogy provider setting could not be removed.',
                'family-archive'
            )
        );
    }


    return true;
}


/**
 * Upgrade till dataversion 15.
 *
 * Gör den privata lagringsstrategin persistent.
 *
 * Befintliga installationer fortsätter använda samma
 * skyddade katalog under WordPress uploads. Ingen fil
 * flyttas av denna migrering.
 */
function jfa_upgrade_to_db_version_15() {

    jfa_install_private_storage_defaults();

    if (
        get_option(
            'jfa_private_storage_strategy',
            null
        ) === null
    ) {
        return new WP_Error(
            'jfa_db15_private_storage_strategy_failed',
            __(
                'The private storage strategy could not be initialized.',
                'family-archive'
            )
        );
    }

    return true;
}


/**
 * Upgrade till dataversion 16.
 *
 * Inför persistent extern importidentitet för GEDCOM-
 * personer och familjer.
 *
 * Befintliga DB15-rader backfillas från _UID i den
 * source_raw som redan sparats av importlagret.
 */
function jfa_upgrade_to_db_version_16() {

    global $wpdb;


    $links =
        jfa_person_source_links_table_name();

    $families =
        jfa_native_families_table_name();


    /*
     * -----------------------------------------------------
     * PERSON SOURCE LINKS
     * -----------------------------------------------------
     */

    $person_column =
        $wpdb->get_var(
            "SHOW COLUMNS
             FROM {$links}
             LIKE 'source_persistent_id'"
        );


    if ( ! $person_column ) {

        $result =
            $wpdb->query(
                "ALTER TABLE {$links}
                 ADD COLUMN source_persistent_id
                     varchar(191) NOT NULL DEFAULT ''
                     AFTER source_person_id"
            );


        if ( $result === false ) {

            return new WP_Error(
                'jfa_db16_person_persistent_column_failed',
                sprintf(
                    /* translators: %s: Database installation error message. */
                    __(
                        'The persistent person identity column could not be installed: %s',
                        'family-archive'
                    ),
                    $wpdb->last_error
                )
            );
        }
    }


    $person_index =
        $wpdb->get_var(
            "SHOW INDEX
             FROM {$links}
             WHERE Key_name = 'source_persistent'"
        );


    if ( ! $person_index ) {

        $result =
            $wpdb->query(
                "ALTER TABLE {$links}
                 ADD KEY source_persistent
                     (import_source_id,source_persistent_id)"
            );


        if ( $result === false ) {

            return new WP_Error(
                'jfa_db16_person_persistent_index_failed',
                sprintf(
                    /* translators: %s: Database installation error message. */
                    __(
                        'The persistent person identity index could not be installed: %s',
                        'family-archive'
                    ),
                    $wpdb->last_error
                )
            );
        }
    }


    /*
     * -----------------------------------------------------
     * NATIVE FAMILIES
     * -----------------------------------------------------
     */

    $family_column =
        $wpdb->get_var(
            "SHOW COLUMNS
             FROM {$families}
             LIKE 'source_persistent_id'"
        );


    if ( ! $family_column ) {

        $result =
            $wpdb->query(
                "ALTER TABLE {$families}
                 ADD COLUMN source_persistent_id
                     varchar(191) NOT NULL DEFAULT ''
                     AFTER source_family_id"
            );


        if ( $result === false ) {

            return new WP_Error(
                'jfa_db16_family_persistent_column_failed',
                sprintf(
                    /* translators: %s: Database installation error message. */
                    __(
                        'The persistent family identity column could not be installed: %s',
                        'family-archive'
                    ),
                    $wpdb->last_error
                )
            );
        }
    }


    $family_index =
        $wpdb->get_var(
            "SHOW INDEX
             FROM {$families}
             WHERE Key_name = 'source_persistent'"
        );


    if ( ! $family_index ) {

        $result =
            $wpdb->query(
                "ALTER TABLE {$families}
                 ADD KEY source_persistent
                     (source_provider,source_tree_id,source_persistent_id)"
            );


        if ( $result === false ) {

            return new WP_Error(
                'jfa_db16_family_persistent_index_failed',
                sprintf(
                    /* translators: %s: Database installation error message. */
                    __(
                        'The persistent family identity index could not be installed: %s',
                        'family-archive'
                    ),
                    $wpdb->last_error
                )
            );
        }
    }


    /*
     * -----------------------------------------------------
     * BACKFILL PERSONER
     * -----------------------------------------------------
     */

    $person_rows =
        $wpdb->get_results(
            "SELECT id, source_raw
             FROM {$links}
             WHERE source_persistent_id = ''
               AND source_raw IS NOT NULL
               AND source_raw <> ''
             ORDER BY id ASC",
            ARRAY_A
        );


    foreach ( $person_rows as $row ) {

        $persistent_id =
            jfa_import_source_raw_child_value(
                $row['source_raw']
                ?? '',
                '_UID'
            );


        if ( $persistent_id === '' ) {
            continue;
        }


        $updated =
            $wpdb->update(
                $links,
                array(
                    'source_persistent_id' =>
                        $persistent_id,
                ),
                array(
                    'id' =>
                        absint(
                            $row['id']
                            ?? 0
                        ),
                ),
                array(
                    '%s',
                ),
                array(
                    '%d',
                )
            );


        if ( $updated === false ) {

            return new WP_Error(
                'jfa_db16_person_persistent_backfill_failed',
                sprintf(
                    /* translators: %s: Database migration error message. */
                    __(
                        'Existing persistent person identities could not be migrated: %s',
                        'family-archive'
                    ),
                    $wpdb->last_error
                )
            );
        }
    }


    /*
     * -----------------------------------------------------
     * BACKFILL FAMILJER
     * -----------------------------------------------------
     */

    $family_rows =
        $wpdb->get_results(
            "SELECT id, source_raw
             FROM {$families}
             WHERE source_persistent_id = ''
               AND source_raw IS NOT NULL
               AND source_raw <> ''
             ORDER BY id ASC",
            ARRAY_A
        );


    foreach ( $family_rows as $row ) {

        $persistent_id =
            jfa_import_source_raw_child_value(
                $row['source_raw']
                ?? '',
                '_UID'
            );


        if ( $persistent_id === '' ) {
            continue;
        }


        $updated =
            $wpdb->update(
                $families,
                array(
                    'source_persistent_id' =>
                        $persistent_id,
                ),
                array(
                    'id' =>
                        absint(
                            $row['id']
                            ?? 0
                        ),
                ),
                array(
                    '%s',
                ),
                array(
                    '%d',
                )
            );


        if ( $updated === false ) {

            return new WP_Error(
                'jfa_db16_family_persistent_backfill_failed',
                sprintf(
                    /* translators: %s: Database migration error message. */
                    __(
                        'Existing persistent family identities could not be migrated: %s',
                        'family-archive'
                    ),
                    $wpdb->last_error
                )
            );
        }
    }


    return true;
}


/**
 * DB17:
 *
 * Lägg till persistent identity för import exclusions.
 *
 * Exclusions har tidigare bara varit bundna
 * till source_person_id/XREF. Den nya kolumnen
 * möjliggör framtida skydd även när GEDCOM XREF
 * ändras men persistent identity består.
 */
function jfa_upgrade_to_db_version_17() {

    global $wpdb;


    $exclusions =
        jfa_import_exclusions_table_name();


    $column =
        $wpdb->get_var(
            "SHOW COLUMNS
             FROM {$exclusions}
             LIKE 'source_persistent_id'"
        );


    if ( ! $column ) {

        $result =
            $wpdb->query(
                "ALTER TABLE {$exclusions}
                 ADD COLUMN source_persistent_id
                     varchar(191) NOT NULL DEFAULT ''
                     AFTER source_person_id"
            );


        if ( $result === false ) {

            return new WP_Error(
                'jfa_db17_exclusion_persistent_column_failed',
                sprintf(
                    /* translators: %s: Database installation error message. */
                    __(
                        'The persistent exclusion identity column could not be installed: %s',
                        'family-archive'
                    ),
                    $wpdb->last_error
                )
            );
        }
    }


    $index =
        $wpdb->get_var(
            "SHOW INDEX
             FROM {$exclusions}
             WHERE Key_name = 'source_persistent'"
        );


    if ( ! $index ) {

        $result =
            $wpdb->query(
                "ALTER TABLE {$exclusions}
                 ADD KEY source_persistent
                     (import_source_id,source_persistent_id)"
            );


        if ( $result === false ) {

            return new WP_Error(
                'jfa_db17_exclusion_persistent_index_failed',
                sprintf(
                    /* translators: %s: Database installation error message. */
                    __(
                        'The persistent exclusion identity index could not be installed: %s',
                        'family-archive'
                    ),
                    $wpdb->last_error
                )
            );
        }
    }


    return true;
}


/**
 * DB18:
 *
 * Skapa JFA:s eventtabell.
 *
 * Events är en native JFA-modell som kan fyllas
 * från GEDCOM eller skapas manuellt senare.
 */
function jfa_upgrade_to_db_version_18() {

    jfa_install_event_tables();

    return true;
}


/**
 * Upgrade till dataversion 19.
 *
 * Normaliserar fotografier i fotoalbum.
 *
 * Varje bildfil som används i ett album får ett kanoniskt
 * jfa_photo-objekt. Själva attachmentet återanvänds och
 * kopieras aldrig. Albumets ordning i _jfa_album_images
 * ändras inte.
 *
 * Äldre personkopplingar från _jfa_album_people förs över
 * till fotografiets _jfa_photo_people och den gamla metan
 * tas därefter bort.
 */
function jfa_upgrade_to_db_version_19() {

    if (
        ! function_exists(
            'jfa_ensure_photo_for_attachment'
        )
    ) {
        return new WP_Error(
            'jfa_db19_photo_model_unavailable',
            __(
                'The photo model is unavailable during the database upgrade.',
                'family-archive'
            )
        );
    }

    $albums =
        get_posts(
            array(
                'post_type'      => 'jfa_album',
                'post_status'    => array(
                    'publish',
                    'draft',
                    'pending',
                    'private',
                    'future',
                    'trash',
                ),
                'posts_per_page' => -1,
                'orderby'        => 'ID',
                'order'          => 'ASC',
            )
        );

    foreach ( $albums as $album ) {

        $images =
            get_post_meta(
                $album->ID,
                '_jfa_album_images',
                true
            );

        if ( ! is_array( $images ) ) {
            continue;
        }

        foreach ( $images as $attachment_id ) {

            $attachment_id = absint( $attachment_id );

            if (
                ! $attachment_id
                || get_post_type( $attachment_id ) !== 'attachment'
            ) {
                return new WP_Error(
                    'jfa_db19_invalid_album_attachment',
                    sprintf(
                        /* translators: 1: album ID, 2: attachment ID. */
                        __(
                            'Album %1$d contains an invalid image attachment (%2$d).',
                            'family-archive'
                        ),
                        absint( $album->ID ),
                        $attachment_id
                    )
                );
            }

            $legacy_people =
                get_post_meta(
                    $attachment_id,
                    '_jfa_album_people',
                    true
                );

            if ( ! is_array( $legacy_people ) ) {
                $legacy_people = array();
            }

            $photo_id =
                jfa_ensure_photo_for_attachment(
                    $attachment_id,
                    array(
                        'people' => $legacy_people,
                    )
                );

            if ( is_wp_error( $photo_id ) ) {
                return new WP_Error(
                    'jfa_db19_photo_normalization_failed',
                    sprintf(
                        /* translators: 1: attachment ID, 2: error message. */
                        __(
                            'Attachment %1$d could not be normalized as a photograph: %2$s',
                            'family-archive'
                        ),
                        $attachment_id,
                        $photo_id->get_error_message()
                    )
                );
            }

            if (
                get_post_type( $photo_id ) !== 'jfa_photo'
                || absint( get_post_thumbnail_id( $photo_id ) ) !== $attachment_id
            ) {
                return new WP_Error(
                    'jfa_db19_photo_link_verification_failed',
                    sprintf(
                        /* translators: %d: attachment ID. */
                        __(
                            'The normalized photograph for attachment %d could not be verified.',
                            'family-archive'
                        ),
                        $attachment_id
                    )
                );
            }

            $attachment = get_post( $attachment_id );

            if (
                ! $attachment
                || absint( $attachment->post_parent ) !== absint( $photo_id )
            ) {
                return new WP_Error(
                    'jfa_db19_photo_parent_verification_failed',
                    sprintf(
                        /* translators: %d: attachment ID. */
                        __(
                            'The owner of attachment %d could not be updated to its photograph.',
                            'family-archive'
                        ),
                        $attachment_id
                    )
                );
            }

            if ( $legacy_people ) {
                $canonical_people =
                    get_post_meta(
                        $photo_id,
                        '_jfa_photo_people',
                        true
                    );

                $canonical_people =
                    jfa_normalize_photo_people(
                        is_array( $canonical_people )
                            ? $canonical_people
                            : array()
                    );

                foreach (
                    jfa_normalize_photo_people( $legacy_people )
                    as $person_id
                ) {
                    if (
                        ! in_array(
                            $person_id,
                            $canonical_people,
                            true
                        )
                    ) {
                        return new WP_Error(
                            'jfa_db19_people_verification_failed',
                            sprintf(
                                /* translators: 1: attachment ID, 2: person ID. */
                                __(
                                    'Attachment %1$d lost its link to person %2$d during photo normalization.',
                                    'family-archive'
                                ),
                                $attachment_id,
                                $person_id
                            )
                        );
                    }
                }
            }

            delete_post_meta(
                $attachment_id,
                '_jfa_album_people'
            );
        }
    }

    return true;
}


/**
 * Kör nödvändiga datamigreringar.
 */
function jfa_run_upgrades(
    $installed_version
) {

    if (
        version_compare(
            (string) $installed_version,
            '1',
            '<'
        )
    ) {
        jfa_upgrade_to_db_version_1();
    }


    if (
        version_compare(
            (string) $installed_version,
            '2',
            '<'
        )
    ) {
        jfa_upgrade_to_db_version_2();
    }


    if (
        version_compare(
            (string) $installed_version,
            '3',
            '<'
        )
    ) {
        jfa_upgrade_to_db_version_3();
    }


    if (
        version_compare(
            (string) $installed_version,
            '4',
            '<'
        )
    ) {
        jfa_upgrade_to_db_version_4();
    }


    if (
        version_compare(
            (string) $installed_version,
            '5',
            '<'
        )
    ) {
        jfa_upgrade_to_db_version_5();
    }


    if (
        version_compare(
            (string) $installed_version,
            '6',
            '<'
        )
    ) {
        jfa_upgrade_to_db_version_6();
    }


    if (
        version_compare(
            (string) $installed_version,
            '7',
            '<'
        )
    ) {
        jfa_upgrade_to_db_version_7();
    }


    if (
        version_compare(
            (string) $installed_version,
            '8',
            '<'
        )
    ) {
        jfa_upgrade_to_db_version_8();
    }


    if (
        version_compare(
            (string) $installed_version,
            '9',
            '<'
        )
    ) {
        jfa_upgrade_to_db_version_9();
    }


    if (
        version_compare(
            (string) $installed_version,
            '10',
            '<'
        )
    ) {
        jfa_upgrade_to_db_version_10();
    }


    if (
        version_compare(
            (string) $installed_version,
            '11',
            '<'
        )
    ) {

        $upgrade_result =
            jfa_upgrade_to_db_version_11();


        if (
            is_wp_error(
                $upgrade_result
            )
        ) {
            return $upgrade_result;
        }
    }


    if (
        version_compare(
            (string) $installed_version,
            '12',
            '<'
        )
    ) {

        $upgrade_result =
            jfa_upgrade_to_db_version_12();


        if (
            is_wp_error(
                $upgrade_result
            )
        ) {
            return $upgrade_result;
        }
    }


    if (
        version_compare(
            (string) $installed_version,
            '13',
            '<'
        )
    ) {

        $upgrade_result =
            jfa_upgrade_to_db_version_13();


        if (
            is_wp_error(
                $upgrade_result
            )
        ) {
            return $upgrade_result;
        }
    }


    if (
        version_compare(
            (string) $installed_version,
            '14',
            '<'
        )
    ) {

        $upgrade_result =
            jfa_upgrade_to_db_version_14();


        if (
            is_wp_error(
                $upgrade_result
            )
        ) {
            return $upgrade_result;
        }
    }


    if (
        version_compare(
            (string) $installed_version,
            '15',
            '<'
        )
    ) {

        $upgrade_result =
            jfa_upgrade_to_db_version_15();


        if (
            is_wp_error(
                $upgrade_result
            )
        ) {
            return $upgrade_result;
        }
    }


    if (
        version_compare(
            (string) $installed_version,
            '16',
            '<'
        )
    ) {

        $upgrade_result =
            jfa_upgrade_to_db_version_16();


        if (
            is_wp_error(
                $upgrade_result
            )
        ) {
            return $upgrade_result;
        }
    }


    if (
        version_compare(
            (string) $installed_version,
            '17',
            '<'
        )
    ) {

        $upgrade_result =
            jfa_upgrade_to_db_version_17();


        if (
            is_wp_error(
                $upgrade_result
            )
        ) {
            return $upgrade_result;
        }
    }


    if (
        version_compare(
            (string) $installed_version,
            '18',
            '<'
        )
    ) {

        $upgrade_result =
            jfa_upgrade_to_db_version_18();


        if (
            is_wp_error(
                $upgrade_result
            )
        ) {
            return $upgrade_result;
        }
    }


    if (
        version_compare(
            (string) $installed_version,
            '19',
            '<'
        )
    ) {

        $upgrade_result =
            jfa_upgrade_to_db_version_19();


        if (
            is_wp_error(
                $upgrade_result
            )
        ) {
            return $upgrade_result;
        }
    }


    update_option(
        'jfa_db_version',
        JFA_DB_VERSION,
        false
    );

    update_option(
        'jfa_plugin_version',
        JFA_VERSION,
        false
    );
}


/**
 * Kontrollera om pluginets datamodell behöver uppgraderas.
 */
function jfa_maybe_upgrade() {

    /*
     * Befintliga aktiva installationer får installations-ID
     * automatiskt när de uppdateras till en version som
     * introducerar denna identitet.
     */
    jfa_ensure_installation_identity();


    $installed_db_version =
        (string) get_option(
            'jfa_db_version',
            '0'
        );


    if (
        version_compare(
            $installed_db_version,
            JFA_DB_VERSION,
            '<'
        )
    ) {

        return jfa_run_upgrades(
            $installed_db_version
        );
    }


    /*
     * Pluginversionen är informativ och kan ändras även
     * när ingen datamigrering behövs.
     */
    $installed_plugin_version =
        (string) get_option(
            'jfa_plugin_version',
            ''
        );

    if (
        $installed_plugin_version
        !== JFA_VERSION
    ) {
        update_option(
            'jfa_plugin_version',
            JFA_VERSION,
            false
        );
    }
}

/*
 * Datamigreringar som skapar eller uppdaterar WordPress-
 * innehåll körs först efter att JFA:s posttyper har
 * registrerats på init priority 10.
 *
 * Det undviker att wp_insert_post()/media-logik körs innan
 * WordPress init-fas är färdig.
 */
add_action(
    'init',
    'jfa_maybe_upgrade',
    20
);


/**
 * Flush rewrite-regler först när samtliga vanliga
 * init-hooks hunnit registrera sina regler.
 */
function jfa_maybe_flush_rewrite_rules() {

    if (
        ! get_option(
            'jfa_rewrite_flush_needed',
            0
        )
    ) {
        return;
    }


    flush_rewrite_rules(
        false
    );


    delete_option(
        'jfa_rewrite_flush_needed'
    );
}

add_action(
    'init',
    'jfa_maybe_flush_rewrite_rules',
    999
);
