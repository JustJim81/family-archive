<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * Registrera JFA-personprofiler.
 */
function jfa_register_person_post_type() {

    $labels = array(
        'name'          => __(
            'People',
            'family-archive'
        ),
        'singular_name' => __(
            'Person',
            'family-archive'
        ),
        'add_new_item'  => __(
            'Add person profile',
            'family-archive'
        ),
        'edit_item'     => __(
            'Edit person profile',
            'family-archive'
        ),
        'new_item'      => __(
            'New person profile',
            'family-archive'
        ),
        'view_item'     => __(
            'View person profile',
            'family-archive'
        ),
        'search_items'  => __(
            'Search people',
            'family-archive'
        ),
    );

    register_post_type(
        'jfa_person',
        array(
            'labels'       => $labels,
            'public'       => true,
            'has_archive'  => true,

            'rewrite' => array(
                'slug' => jfa_get_content_slug( 'person' ),
            ),

            'show_in_rest' => true,

            'supports' => array(
                'title',
                'editor',
                'thumbnail',
            ),
        )
    );
}

add_action(
    'init',
    'jfa_register_person_post_type'
);


/**
 * Hämta JFA:s egen stabila identitet för en person.
 *
 * Denna identitet ägs av JFA och är oberoende av
 * GEDCOM-ID, external provider-ID eller annan importkälla.
 */
function jfa_get_person_native_id( $post_id ) {

    $post_id = absint( $post_id );

    if (
        ! $post_id
        || get_post_type( $post_id ) !== 'jfa_person'
    ) {
        return '';
    }

    return trim(
        (string) get_post_meta(
            $post_id,
            '_jfa_native_id',
            true
        )
    );
}


/**
 * Säkerställ att en JFA-person har en egen stabil identitet.
 */
function jfa_ensure_person_native_id( $post_id ) {

    $post_id = absint( $post_id );

    if (
        ! $post_id
        || get_post_type( $post_id ) !== 'jfa_person'
    ) {
        return '';
    }

    $native_id =
        jfa_get_person_native_id(
            $post_id
        );

    if ( $native_id !== '' ) {
        return $native_id;
    }

    $native_id =
        wp_generate_uuid4();

    update_post_meta(
        $post_id,
        '_jfa_native_id',
        $native_id
    );

    return $native_id;
}


/**
 * Spara den genealogiska persondata som JFA själv äger.
 *
 * Import/provider-identiteten sparas separat och används
 * endast för att kunna matcha mot källsystemet igen.
 *
 * Datum behålls tills vidare som text. Det gör att vi inte
 * förlorar uttryck som cirka-datum eller intervall innan
 * JFA:s flexibla datummodell är färdig.
 */
function jfa_store_native_person_data(
    $post_id,
    $person
) {

    $post_id = absint( $post_id );

    if (
        ! $post_id
        || get_post_type( $post_id ) !== 'jfa_person'
        || ! is_array( $person )
    ) {
        return false;
    }

    jfa_ensure_person_native_id(
        $post_id
    );

    /*
     * Namn lagras i JFA:s namnmodell.
     * Här lagras övrig persondata som JFA själv äger.
     */
    $text_fields = array(
        '_jfa_birth_date'  => 'birth_date',
        '_jfa_death_date'  => 'death_date',
        '_jfa_birth_place' => 'birth_place',
        '_jfa_death_place' => 'death_place',
    );

    foreach (
        $text_fields as $meta_key => $person_key
    ) {

        $value =
            isset( $person[ $person_key ] )
                ? sanitize_text_field(
                    (string) $person[ $person_key ]
                )
                : '';

        update_post_meta(
            $post_id,
            $meta_key,
            $value
        );
    }

    /*
     * living har tre tillstånd:
     *
     * true  = källan/JFA vet att personen lever
     * false = källan/JFA vet att personen inte lever
     * null  = okänt
     *
     * Okänt får inte skriva över ett redan känt värde.
     */
    if (
        array_key_exists(
            'living',
            $person
        )
        && $person['living'] !== null
    ) {

        update_post_meta(
            $post_id,
            '_jfa_living',
            ! empty( $person['living'] )
                ? 1
                : 0
        );
    }

    return true;
}


/**
 * Hämta den persondata som lagras och ägs av JFA.
 */
function jfa_get_native_person_data( $post_id ) {

    $post_id = absint( $post_id );

    if (
        ! $post_id
        || get_post_type( $post_id ) !== 'jfa_person'
    ) {
        return null;
    }

    $native_id =
        jfa_get_person_native_id(
            $post_id
        );

    if ( $native_id === '' ) {
        return null;
    }

    $living_meta =
        (string) get_post_meta(
            $post_id,
            '_jfa_living',
            true
        );

    $living =
        $living_meta === '1'
            ? true
            : (
                $living_meta === '0'
                    ? false
                    : null
            );

    return array(
        'native_id' =>
            $native_id,

        'first_name' =>
            (string) get_post_meta(
                $post_id,
                '_jfa_first_name',
                true
            ),

        'last_name' =>
            (string) get_post_meta(
                $post_id,
                '_jfa_last_name',
                true
            ),

        'birth_date' =>
            (string) get_post_meta(
                $post_id,
                '_jfa_birth_date',
                true
            ),

        'death_date' =>
            (string) get_post_meta(
                $post_id,
                '_jfa_death_date',
                true
            ),

        'birth_place' =>
            (string) get_post_meta(
                $post_id,
                '_jfa_birth_place',
                true
            ),

        'death_place' =>
            (string) get_post_meta(
                $post_id,
                '_jfa_death_place',
                true
            ),

        'living' =>
            $living,

    );
}


/**
 * Hämta en JFA-personprofils sparade genealogiska
 * källidentitet.
 *
 * Importproveniens är separat från JFA:s permanenta
 * native person-ID.
 */
function jfa_get_person_genealogy_identity(
    $post_id
) {

    $post_id =
        absint(
            $post_id
        );


    if (
        ! $post_id
        || get_post_type(
            $post_id
        ) !== 'jfa_person'
    ) {
        return null;
    }


    $provider_id =
        sanitize_key(
            (string) get_post_meta(
                $post_id,
                '_jfa_genealogy_provider',
                true
            )
        );

    $tree_id =
        (string) get_post_meta(
            $post_id,
            '_jfa_tree_id',
            true
        );

    $external_person_id =
        (string) get_post_meta(
            $post_id,
            '_jfa_external_person_id',
            true
        );


    if (
        $provider_id === ''
        || $tree_id === ''
        || $external_person_id === ''
    ) {
        return null;
    }


    return array(
        'provider' =>
            $provider_id,

        'tree_id' =>
            $tree_id,

        'external_person_id' =>
            $external_person_id,
    );
}


/**
 * Hämta personens identitet för JFA:s native runtime.
 *
 * Runtime-identiteten är alltid:
 *
 *   native | jfa | <JFA UUID>
 *
 * Importproveniens ändrar inte personens interna identitet.
 */
function jfa_get_person_runtime_genealogy_identity(
    $post_id,
    $provider_id = ''
) {

    $post_id =
        absint(
            $post_id
        );


    if (
        ! $post_id
        || get_post_type(
            $post_id
        ) !== 'jfa_person'
    ) {
        return null;
    }


    $provider_id =
        $provider_id !== ''
            ? sanitize_key(
                (string) $provider_id
            )
            : jfa_get_genealogy_provider_id();


    if ( $provider_id !== 'native' ) {
        return null;
    }


    $native_id =
        jfa_get_person_native_id(
            $post_id
        );


    if ( $native_id === '' ) {
        return null;
    }


    return array(
        'provider' =>
            'native',

        'tree_id' =>
            'jfa',

        'external_person_id' =>
            $native_id,
    );
}


/**
 * Hämta JFA-profil direkt från JFA:s permanenta
 * native person-ID.
 */
function jfa_get_profile_post_by_native_id(
    $native_id
) {

    $native_id =
        trim(
            (string) $native_id
        );


    if ( $native_id === '' ) {
        return null;
    }


    $posts =
        get_posts(
            array(
                'post_type' =>
                    'jfa_person',

                'post_status' =>
                    'any',

                'posts_per_page' =>
                    1,

                'meta_query' =>
                    array(
                        array(
                            'key' =>
                                '_jfa_native_id',

                            'value' =>
                                $native_id,
                        ),
                    ),
            )
        );


    return $posts
        ? $posts[0]
        : null;
}


/**
 * Hämta JFA-profil från en genealogisk identitet.
 *
 * Native använder JFA:s permanenta UUID.
 * Eventuella andra provider-ID:n använder endast JFA:s
 * generiska källidentitetsfält.
 */
function jfa_get_profile_post_by_genealogy_id(
    $provider_id,
    $tree_id,
    $external_person_id
) {

    $provider_id =
        sanitize_key(
            (string) $provider_id
        );

    $tree_id =
        (string) $tree_id;

    $external_person_id =
        (string) $external_person_id;


    if (
        $provider_id === ''
        || $tree_id === ''
        || $external_person_id === ''
    ) {
        return null;
    }


    if ( $provider_id === 'native' ) {

        if ( $tree_id !== 'jfa' ) {
            return null;
        }


        return jfa_get_profile_post_by_native_id(
            $external_person_id
        );
    }


    $posts =
        get_posts(
            array(
                'post_type' =>
                    'jfa_person',

                'post_status' =>
                    'any',

                'posts_per_page' =>
                    1,

                'meta_query' =>
                    array(
                        array(
                            'key' =>
                                '_jfa_genealogy_provider',

                            'value' =>
                                $provider_id,
                        ),

                        array(
                            'key' =>
                                '_jfa_tree_id',

                            'value' =>
                                $tree_id,
                        ),

                        array(
                            'key' =>
                                '_jfa_external_person_id',

                            'value' =>
                                $external_person_id,
                        ),
                    ),
            )
        );


    return $posts
        ? $posts[0]
        : null;
}


/**
 * Är en JFA-person publicerad i familjearkivet?
 *
 * Sedan DB11 representeras synlighet enbart av WordPress
 * post_status. Legacy active-meta läses inte längre i runtime.
 */
function jfa_is_person_profile_published(
    $post_id
) {

    $post_id =
        absint(
            $post_id
        );


    if ( ! $post_id ) {
        return false;
    }


    return (
        get_post_type(
            $post_id
        ) === 'jfa_person'
        && get_post_status(
            $post_id
        ) === 'publish'
    );
}


/**
 * URL till publicerad personprofil.
 */
function jfa_get_person_profile_url(
    $tree_id,
    $external_person_id,
    $provider_id = ''
) {

    if ( $provider_id === '' ) {

        $provider_id =
            jfa_get_genealogy_provider_id();
    }


    $post =
        jfa_get_profile_post_by_genealogy_id(
            $provider_id,
            $tree_id,
            $external_person_id
        );


    if (
        ! $post
        || ! jfa_is_person_profile_published(
            $post->ID
        )
    ) {
        return '#';
    }


    return get_permalink(
        $post
    );
}


/**
 * Hämta en publicerad JFA-profil från genealogisk identitet.
 *
 * Returnerar null om personen inte är publicerad eller
 * saknar JFA-profil.
 *
 * Den persistenta identiteten använder tills vidare
 * de bakåtkompatibla external provider-meta-fälten.
 */
function jfa_get_published_person_profile_by_genealogy_id(
    $tree_id,
    $external_person_id,
    $provider_id = ''
) {

    if ( $provider_id === '' ) {

        $provider_id =
            jfa_get_genealogy_provider_id();
    }


    $profile =
        jfa_get_profile_post_by_genealogy_id(
            $provider_id,
            $tree_id,
            $external_person_id
        );


    if (
        ! $profile
        || ! jfa_is_person_profile_published(
            $profile->ID
        )
    ) {
        return null;
    }


    return $profile;
}


/**
 * Filtrera person-ID:n så att endast publicerade
 * JFA-personer används.
 *
 * Kopplingarna i databasen ändras INTE.
 */
function jfa_filter_published_person_post_ids( $ids ) {

    if ( ! is_array( $ids ) ) {
        return array();
    }

    $published = array();

    foreach ( $ids as $post_id ) {

        $post_id = absint(
            $post_id
        );

        if ( ! $post_id ) {
            continue;
        }

        if (
            get_post_type( $post_id )
            !== 'jfa_person'
        ) {
            continue;
        }

        if (
            ! jfa_is_person_profile_published(
                $post_id
            )
        ) {
            continue;
        }

        $published[] = $post_id;
    }

    return array_values(
        array_unique(
            $published
        )
    );
}
