<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * GEDCOM PERSON WRITER
 * =========================================================
 *
 * Första skrivlagret från normaliserad GEDCOM till JFA.
 *
 * Ansvar:
 *
 * - matcha ENDAST via stabil source link,
 * - skapa ny jfa_person när ingen länk finns,
 * - återimportera till samma JFA-person,
 * - lagra JFA:s basala native persondata,
 * - skapa/uppdatera personens source link.
 *
 * Detta lager skriver ännu INTE:
 *
 * - importerade namnposter,
 * - familjer,
 * - familjemedlemmar,
 * - parent-child-relationer.
 *
 * Den gamla ensamma provider-identiteten i postmeta
 * används inte. DB9 source links är importidentiteten.
 */


/**
 * Ta fram stabil source-key för en normaliserad person.
 */
function jfa_gedcom_person_source_key(
    $source,
    $person
) {

    if (
        ! is_array( $source )
        || ! is_array( $person )
    ) {
        return '';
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

    $xref =
        trim(
            (string)
                (
                    $person['xref']
                    ?? ''
                )
        );


    return jfa_import_person_source_key(
        $source_uuid,
        $xref
    );
}


/**
 * Är den aktuella importkällan personens enda aktiva
 * externa källa?
 *
 * Tills JFA har en uttrycklig merge-policy får en
 * återimport inte tyst låta source A skriva över
 * canonical persondata som även source B bidrar till.
 */
function jfa_gedcom_person_has_other_active_sources(
    $person_post_id,
    $current_import_source_id
) {

    $links =
        jfa_get_person_source_links(
            $person_post_id
        );


    foreach ( $links as $link ) {

        if (
            empty(
                $link['source_active']
            )
        ) {
            continue;
        }


        if (
            absint(
                $link[
                    'import_source_id'
                ]
            )
            !== absint(
                $current_import_source_id
            )
        ) {
            return true;
        }
    }


    return false;
}


/**
 * Titel för en helt ny importerad profil.
 *
 * Vid återimport ändras inte titeln här. Namnlagret får
 * senare ansvara för importerade namn och display-cache.
 */
function jfa_gedcom_new_person_title(
    $person
) {

    $title =
        trim(
            (string)
                (
                    $person['name']
                    ?? ''
                )
        );


    if ( $title !== '' ) {
        return $title;
    }


    $xref =
        trim(
            (string)
                (
                    $person['xref']
                    ?? ''
                )
        );


    if ( $xref !== '' ) {

        return sprintf(
            /* translators: %s: GEDCOM person identifier. */
            __(
                'Unnamed person %s',
                'family-archive'
            ),
            $xref
        );
    }


    return __(
        'Unnamed person',
        'family-archive'
    );
}


/**
 * Skriv en normaliserad GEDCOM-person till JFA.
 *
 * Matchning sker ALDRIG på namn, födelsedatum,
 * dödsdatum eller plats.
 */
function jfa_gedcom_upsert_person(
    $import_source_id,
    $person
) {

    global $wpdb;


    $import_source_id =
        absint(
            $import_source_id
        );


    if ( ! is_array( $person ) ) {

        return new WP_Error(
            'jfa_gedcom_person_invalid',
            __(
                'The normalized GEDCOM person is invalid.',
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
            'jfa_gedcom_person_source_missing',
            __(
                'The import source does not exist.',
                'family-archive'
            )
        );
    }


    $xref =
        trim(
            (string)
                (
                    $person['xref']
                    ?? ''
                )
        );


    if ( $xref === '' ) {

        return new WP_Error(
            'jfa_gedcom_person_missing_xref',
            __(
                'The GEDCOM person has no stable xref.',
                'family-archive'
            )
        );
    }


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


    $source_key =
        jfa_gedcom_person_source_key(
            $source,
            $person
        );


    if ( $source_key === '' ) {

        return new WP_Error(
            'jfa_gedcom_person_source_key_failed',
            __(
                'The GEDCOM person source identity could not be created.',
                'family-archive'
            )
        );
    }


    $link =
        jfa_get_person_source_link_by_key(
            $source_key
        );


    /*
     * XREF-matchning är den primära importidentiteten,
     * men ett redan känt XREF får aldrig tyst byta
     * persistent GEDCOM-identitet.
     *
     * Det skulle kunna koppla samma JFA-person till en
     * helt annan person i källträdet.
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

            return new WP_Error(
                'jfa_gedcom_person_persistent_mismatch',
                __(
                    'The GEDCOM xref matches an existing person, but its persistent identity has changed.',
                    'family-archive'
                )
            );
        }
    }


    if (
        ! $link
        && $persistent_id !== ''
    ) {

        $persistent_links =
            jfa_get_person_source_links_by_persistent_id(
                $import_source_id,
                $persistent_id
            );


        if (
            count(
                $persistent_links
            ) > 1
        ) {

            return new WP_Error(
                'jfa_gedcom_person_persistent_ambiguous',
                __(
                    'The persistent GEDCOM identity matches more than one existing source link.',
                    'family-archive'
                )
            );
        }


        if (
            count(
                $persistent_links
            ) === 1
        ) {

            $link =
                jfa_rekey_person_source_link(
                    $persistent_links[0],
                    $xref,
                    $persistent_id
                );


            if (
                is_wp_error(
                    $link
                )
            ) {
                return $link;
            }
        }
    }


    $created =
        false;


    /*
     * -----------------------------------------------------
     * BEFINTLIG PERSON VIA SOURCE LINK
     * -----------------------------------------------------
     */
    if ( $link ) {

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

            return new WP_Error(
                'jfa_gedcom_person_stale_source_link',
                __(
                    'The source identity points to a JFA person that no longer exists.',
                    'family-archive'
                )
            );
        }


        /*
         * Vi vet ännu inte hur två oberoende källors
         * personfakta ska slås ihop.
         *
         * Stoppa därför hellre än att tyst skriva över.
         */
        if (
            jfa_gedcom_person_has_other_active_sources(
                $post_id,
                $import_source_id
            )
        ) {

            return new WP_Error(
                'jfa_gedcom_person_merge_required',
                __(
                    'This JFA person has multiple active import sources and requires an explicit merge policy before source data can be updated.',
                    'family-archive'
                )
            );
        }


        $action =
            'update';

    /*
     * -----------------------------------------------------
     * NY PERSON
     * -----------------------------------------------------
     */
    } else {

        $title =
            jfa_gedcom_new_person_title(
                $person
            );


        $post_id =
            wp_insert_post(
                array(
                    'post_type' =>
                        'jfa_person',

                    'post_status' =>
                        'publish',

                    'post_title' =>
                        $title,

                    'post_name' =>
                        sanitize_title(
                            $title
                        ),
                ),
                true
            );


        if (
            is_wp_error(
                $post_id
            )
            || ! $post_id
        ) {

            return is_wp_error( $post_id )
                ? $post_id
                : new WP_Error(
                    'jfa_gedcom_person_create_failed',
                    __(
                        'The JFA person could not be created.',
                        'family-archive'
                    )
                );
        }


        $post_id =
            absint(
                $post_id
            );

        $created =
            true;

        $action =
            'create';


        /*
         * En ny GEDCOM-person skapas som en vanlig
         * publicerad JFA-person.
         *
         * Sedan DB11/DB12 finns ingen separat
         * active/private-status på personprofilen.
         */
    }


    /*
     * -----------------------------------------------------
     * SOURCE LINK
     * -----------------------------------------------------
     *
     * För en ny person skapas länken innan canonical data
     * skrivs. Om detta misslyckas lämnar vi ingen föräldralös
     * test/importperson efter oss.
     */
    $saved_link =
        jfa_upsert_person_source_link(
            $post_id,
            $import_source_id,
            $xref,
            $person[
                'source_raw'
            ]
            ?? null
        );


    if (
        is_wp_error(
            $saved_link
        )
    ) {

        if ( $created ) {

            wp_delete_post(
                $post_id,
                true
            );
        }


        return $saved_link;
    }


    if (
        $persistent_id !== ''
        && ! jfa_set_person_source_link_persistent_id(
            absint(
                $saved_link['id']
                ?? 0
            ),
            $persistent_id
        )
    ) {

        if ( $created ) {

            wp_delete_post(
                $post_id,
                true
            );
        }


        return new WP_Error(
            'jfa_gedcom_person_persistent_id_save_failed',
            __(
                'The persistent GEDCOM person identity could not be saved.',
                'family-archive'
            )
        );
    }


    /*
     * -----------------------------------------------------
     * JFA NATIVE PERSONDATA
     * -----------------------------------------------------
     */
    $stored =
        jfa_store_native_person_data(
            $post_id,
            $person
        );


    if ( ! $stored ) {

        /*
         * Endast en nyskapad profil kan säkert rullas
         * tillbaka här.
         */
        if ( $created ) {

            $link_table =
                jfa_person_source_links_table_name();

            $wpdb->delete(
                $link_table,
                array(
                    'id' =>
                        absint(
                            $saved_link['id']
                        ),
                ),
                array(
                    '%d',
                )
            );


            wp_delete_post(
                $post_id,
                true
            );
        }


        return new WP_Error(
            'jfa_gedcom_person_native_store_failed',
            __(
                'The native JFA person data could not be saved.',
                'family-archive'
            )
        );
    }


    return array(
        'action' =>
            $action,

        'post_id' =>
            $post_id,

        'native_id' =>
            jfa_get_person_native_id(
                $post_id
            ),

        'source_key' =>
            $source_key,

        'source_link' =>
            $saved_link,
    );
}
