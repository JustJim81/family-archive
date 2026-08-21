<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * GENEALOGY PROVIDER API
 * =========================================================
 *
 * JFA Core ska inte känna till databasstruktur eller
 * fältnamn hos en specifik genealogisk backend.
 *
 * En provider ansvarar för att översätta sin egen datamodell
 * till JFA:s normaliserade struktur.
 */


/**
 * Kontrakt för genealogiska providers.
 */
interface JFA_Genealogy_Provider_Interface {

    /**
     * Unikt provider-ID, exempelvis "native".
     */
    public function get_id();


    /**
     * Användarsynligt namn på providern.
     */
    public function get_name();


    /**
     * Är backend tillgänglig i den aktuella installationen?
     */
    public function is_available();


    /**
     * Hämta personer.
     */
    public function get_people();


    /**
     * Hämta en person.
     */
    public function get_person(
        $tree_id,
        $external_person_id
    );


    /**
     * Hämta personens primära namn.
     */
    public function get_primary_name(
        $tree_id,
        $external_person_id
    );


    /**
     * Hämta personens samtliga namnposter.
     */
    public function get_names(
        $tree_id,
        $external_person_id
    );


    /**
     * Hämta familjer där personen är barn.
     */
    public function get_parent_families(
        $tree_id,
        $external_person_id
    );


    /**
     * Hämta en familj.
     */
    public function get_family(
        $tree_id,
        $external_family_id
    );


    /**
     * Hämta familjer där personen är partner/förälder.
     */
    public function get_spouse_families(
        $tree_id,
        $external_person_id
    );


    /**
     * Hämta barn i en familj.
     */
    public function get_children(
        $tree_id,
        $external_family_id
    );


    /**
     * Returnera stabil identitet för en normaliserad person.
     */
    public function get_stable_person_identity(
        $person
    );
}


/**
 * =========================================================
 * PROVIDER-REGISTER
 * =========================================================
 */


/**
 * Registrera en provider.
 */
function jfa_register_genealogy_provider(
    $provider
) {

    if (
        ! $provider
        instanceof JFA_Genealogy_Provider_Interface
    ) {
        return false;
    }


    $id = sanitize_key(
        $provider->get_id()
    );


    if ( $id === '' ) {
        return false;
    }


    $GLOBALS[
        'jfa_genealogy_providers'
    ][ $id ] = $provider;


    return true;
}


/**
 * Hämta alla registrerade providers.
 */
function jfa_get_genealogy_providers() {

    if (
        empty(
            $GLOBALS[
                'jfa_genealogy_providers'
            ]
        )
        || ! is_array(
            $GLOBALS[
                'jfa_genealogy_providers'
            ]
        )
    ) {
        return array();
    }


    return $GLOBALS[
        'jfa_genealogy_providers'
    ];
}


/**
 * Hämta provider via ID.
 */
function jfa_get_genealogy_provider(
    $provider_id = ''
) {

    if ( $provider_id === '' ) {

        $provider_id =
            jfa_get_genealogy_provider_id();
    }


    $provider_id =
        sanitize_key(
            $provider_id
        );


    $providers =
        jfa_get_genealogy_providers();


    if (
        ! isset(
            $providers[ $provider_id ]
        )
    ) {
        return null;
    }


    return $providers[
        $provider_id
    ];
}


/**
 * Hämta den provider som är vald i JFA Settings.
 */
function jfa_get_current_genealogy_provider() {

    return jfa_get_genealogy_provider(
        jfa_get_genealogy_provider_id()
    );
}


/**
 * Är aktuell provider tillgänglig?
 */
function jfa_genealogy_provider_is_available() {

    $provider =
        jfa_get_current_genealogy_provider();


    if (
        ! $provider
        instanceof JFA_Genealogy_Provider_Interface
    ) {
        return false;
    }


    return (bool)
        $provider->is_available();
}
