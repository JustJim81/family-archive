<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * ROUTE
 * =========================================================
 */

function jfa_tree_rewrite() {

    add_rewrite_rule(
        jfa_get_route_pattern( 'tree' ),
        'index.php?jfa_tree=1',
        'top'
    );
}

add_action(
    'init',
    'jfa_tree_rewrite'
);


function jfa_tree_query_vars( $vars ) {

    $vars[] = 'jfa_tree';

    return $vars;
}

add_filter(
    'query_vars',
    'jfa_tree_query_vars'
);


function jfa_is_tree_page() {

    return (bool) get_query_var(
        'jfa_tree'
    );
}


/**
 * =========================================================
 * ACCESS
 * =========================================================
 */

function jfa_protect_tree_page() {

    if ( ! jfa_is_tree_page() ) {
        return;
    }

    if ( jfa_user_can_view_private_archive() ) {
        return;
    }

    wp_safe_redirect(
        wp_login_url(
            jfa_get_route_url( 'tree' )
        )
    );

    exit;
}

add_action(
    'template_redirect',
    'jfa_protect_tree_page',
    1
);


/**
 * =========================================================
 * TEMPLATE
 * =========================================================
 */

function jfa_tree_template( $template ) {

    if ( ! jfa_is_tree_page() ) {
        return $template;
    }

    $custom_template =
        dirname( __DIR__ )
        . '/templates/tree.php';

    if ( file_exists( $custom_template ) ) {
        return $custom_template;
    }

    return $template;
}

add_filter(
    'template_include',
    'jfa_tree_template'
);


/**
 * =========================================================
 * CSS
 * =========================================================
 */

function jfa_enqueue_tree_assets() {

    if ( ! jfa_is_tree_page() ) {
        return;
    }

    $tree_css_path =
        dirname( __DIR__ )
        . '/assets/css/tree.css';

    wp_enqueue_style(
        'jfa-tree',
        plugins_url(
            '../assets/css/tree.css',
            __FILE__
        ),
        array(),
        file_exists( $tree_css_path )
            ? (string) filemtime(
                $tree_css_path
            )
            : JFA_VERSION
    );
}

add_action(
    'wp_enqueue_scripts',
    'jfa_enqueue_tree_assets'
);


/**
 * =========================================================
 * ROBOTS
 * =========================================================
 */

function jfa_tree_robots( $robots ) {

    if ( jfa_is_tree_page() ) {

        $robots['noindex']      = true;
        $robots['nofollow']     = true;
        $robots['noarchive']    = true;
        $robots['nosnippet']    = true;
        $robots['noimageindex'] = true;
    }

    return $robots;
}

add_filter(
    'wp_robots',
    'jfa_tree_robots'
);

/**
 * =========================================================
 * PUBLICERADE PERSONER I SLÄKTTRÄDET
 * =========================================================
 */

/**
 * Hämta personer som får användas som startpersoner.
 *
 * Sedan DB11 representeras synlighet enbart av WordPress
 * post_status. Samma publiceringskontrakt används av
 * personöversikten och övrig personruntime.
 */
function jfa_tree_active_profiles() {

    return get_posts(
        array(
            'post_type'      =>
                'jfa_person',

            'post_status'    =>
                'publish',

            'posts_per_page' =>
                -1,

            'orderby'        =>
                'title',

            'order'          =>
                'ASC',
        )
    );
}


/**
 * =========================================================
 * VALD STARTPERSON
 * =========================================================
 */

function jfa_tree_selected_profile() {

    $post_id = isset( $_GET['person'] )
        ? absint( $_GET['person'] )
        : 0;

    if ( ! $post_id ) {
        return null;
    }

    if (
        get_post_type( $post_id )
        !== 'jfa_person'
    ) {
        return null;
    }

    if (
        ! jfa_is_person_profile_published(
            $post_id
        )
    ) {
        return null;
    }

    return get_post(
        $post_id
    );
}


function jfa_tree_person_url( $post_id ) {

    return add_query_arg(
        'person',
        absint( $post_id ),
        jfa_get_route_url( 'tree' )
    );
}


/**
 * =========================================================
 * GENEALOGISK IDENTITET -> PUBLICERAD JFA-PROFIL
 * =========================================================
 */

function jfa_tree_get_published_profile(
    $tree_id,
    $external_person_id,
    $provider_id = ''
) {

    return jfa_get_published_person_profile_by_genealogy_id(
        $tree_id,
        $external_person_id,
        $provider_id
    );
}


/**
 * =========================================================
 * PERSONDATA
 * =========================================================
 */

function jfa_tree_person_data(
    $profile
) {

    if ( ! $profile ) {
        return null;
    }


    $post_id =
        $profile->ID;


    $identity =
        jfa_get_person_runtime_genealogy_identity(
            $post_id
        );


    if ( ! is_array( $identity ) ) {
        return null;
    }


    $provider_id =
        isset( $identity['provider'] )
            ? sanitize_key(
                (string)
                    $identity['provider']
            )
            : '';

    $tree_id =
        isset( $identity['tree_id'] )
            ? (string)
                $identity['tree_id']
            : '';

    $external_person_id =
        isset(
            $identity[
                'external_person_id'
            ]
        )
            ? (string)
                $identity[
                    'external_person_id'
                ]
            : '';


    if (
        $provider_id === ''
        || $tree_id === ''
        || $external_person_id === ''
    ) {
        return null;
    }


    $provider =
        jfa_get_genealogy_provider(
            $provider_id
        );


    if (
        ! $provider
        instanceof JFA_Genealogy_Provider_Interface
        || ! $provider->is_available()
    ) {
        return null;
    }


    $person =
        $provider->get_person(
            $tree_id,
            $external_person_id
        );


    if ( ! is_array( $person ) ) {
        return null;
    }


    /*
     * Ett manuellt valt JFA-namn har företräde framför
     * providerns importerade namn även i släktträdet.
     */
    $curated_name =
        jfa_get_preferred_curated_person_name(
            $post_id
        );


    if ( is_array( $curated_name ) ) {

        $name =
            jfa_format_person_name(
                $curated_name
            );

    } else {

        $name_record =
            $provider->get_primary_name(
                $tree_id,
                $external_person_id
            );


        if ( is_array( $name_record ) ) {

            $name = trim(
                (
                    isset(
                        $name_record['first_name']
                    )
                        ? (string)
                            $name_record['first_name']
                        : ''
                )
                . ' '
                . (
                    isset(
                        $name_record['last_name']
                    )
                        ? (string)
                            $name_record['last_name']
                        : ''
                )
            );

        } else {

            $name = trim(
                (
                    isset( $person['first_name'] )
                        ? (string)
                            $person['first_name']
                        : ''
                )
                . ' '
                . (
                    isset( $person['last_name'] )
                        ? (string)
                            $person['last_name']
                        : ''
                )
            );
        }
    }


    $portrait_id =
        get_post_thumbnail_id(
            $post_id
        );

    $portrait_url = '';


    if ( $portrait_id ) {

        $portrait_url =
            jfa_private_media_url(
                $portrait_id,
                false,
                'thumbnail'
            );
    }


    return array(
        'post_id' =>
            $post_id,

        'provider_id' =>
            $provider_id,

        'tree_id' =>
            $tree_id,

        'external_person_id' =>
            $external_person_id,

        'person' =>
            $person,

        'name' =>
            $name,

        'portrait_url' =>
            $portrait_url,

        'tree_url' =>
            jfa_tree_person_url(
                $post_id
            ),

        'profile_url' =>
            get_permalink(
                $post_id
            ),
    );
}


/**
 * =========================================================
 * FÖRÄLDRAR
 * =========================================================
 *
 * Vi returnerar två neutrala positioner:
 *
 * parent_1
 * parent_2
 *
 * Positionerna beskriver struktur och ordning i familjen,
 * inte kön eller genealogisk roll.
 *
 * Källsystemets roller, exempelvis HUSB/WIFE, bevaras
 * separat som source metadata av providern.
 */

function jfa_tree_get_parent_profiles(
    $person_data
) {

    $result = array(
        'parent_1' => null,
        'parent_2' => null,
    );


    if (
        ! is_array( $person_data )
        || empty( $person_data['tree_id'] )
        || empty( $person_data['provider_id'] )
        || empty( $person_data['person'] )
        || ! is_array(
            $person_data['person']
        )
    ) {
        return $result;
    }


    $person =
        $person_data['person'];


    $primary_family_id =
        isset(
            $person[
                'primary_parent_family_id'
            ]
        )
            ? (string)
                $person[
                    'primary_parent_family_id'
                ]
            : '';


    if ( $primary_family_id === '' ) {
        return $result;
    }


    $provider =
        jfa_get_genealogy_provider(
            $person_data['provider_id']
        );


    if (
        ! $provider
        instanceof JFA_Genealogy_Provider_Interface
        || ! $provider->is_available()
    ) {
        return $result;
    }


    $family =
        $provider->get_family(
            $person_data['tree_id'],
            $primary_family_id
        );


    if ( ! is_array( $family ) ) {
        return $result;
    }


    $parent_1_id =
        isset( $family['parent_1_id'] )
            ? (string) $family['parent_1_id']
            : '';

    $parent_2_id =
        isset( $family['parent_2_id'] )
            ? (string) $family['parent_2_id']
            : '';


    if ( $parent_1_id !== '' ) {

        $result['parent_1'] =
            jfa_tree_get_published_profile(
                $person_data['tree_id'],
                $parent_1_id,
                $person_data['provider_id']
            );
    }


    if ( $parent_2_id !== '' ) {

        $result['parent_2'] =
            jfa_tree_get_published_profile(
                $person_data['tree_id'],
                $parent_2_id,
                $person_data['provider_id']
            );
    }


    return $result;
}


/**
 * Neutral etikett för en föräldrarelation i trädet.
 *
 * JFA skiljer på relationstyp och källsystemets
 * könade/source-specifika roller.
 */
function jfa_tree_parent_relation_label(
    $type
) {

    switch (
        sanitize_key(
            (string) $type
        )
    ) {

        case 'foster':
            return __(
                'Foster parent',
                'family-archive'
            );

        case 'adoptive':
            return __(
                'Adoptive parent',
                'family-archive'
            );

        case 'step':
            return __(
                'Stepparent',
                'family-archive'
            );

        case 'biological':
            return __(
                'Parent',
                'family-archive'
            );

        case 'other':
        case 'unknown':
        default:
            return __(
                'Parent',
                'family-archive'
            );
    }
}


/**
 * =========================================================
 * YTTERLIGARE FÖRÄLDRARELATIONER
 * =========================================================
 *
 * Primär famc används fortsatt för den genealogiska
 * anlinjen.
 *
 * Övriga föräldrafamiljer visas separat, exempelvis
 * foster-, adoptiv- och styvföräldrar.
 */
function jfa_tree_get_additional_parent_groups(
    $person_data
) {

    $result = array();


    if (
        ! is_array( $person_data )
        || empty( $person_data['provider_id'] )
        || empty( $person_data['tree_id'] )
        || empty(
            $person_data[
                'external_person_id'
            ]
        )
    ) {
        return $result;
    }


    $provider =
        jfa_get_genealogy_provider(
            $person_data['provider_id']
        );


    if (
        ! $provider
        instanceof JFA_Genealogy_Provider_Interface
        || ! $provider->is_available()
    ) {
        return $result;
    }


    $families =
        $provider->get_parent_families(
            $person_data['tree_id'],
            $person_data[
                'external_person_id'
            ]
        );


    foreach (
        (array) $families
        as $family
    ) {

        if ( ! is_array( $family ) ) {
            continue;
        }


        $family_id =
            isset( $family['external_id'] )
                ? (string)
                    $family['external_id']
                : '';


        if ( $family_id === '' ) {
            continue;
        }


        if ( ! empty( $family['is_primary'] ) ) {
            continue;
        }


        $type =
            jfa_get_parent_relation_type(
                $person_data['tree_id'],
                $person_data[
                    'external_person_id'
                ],
                $family_id
            );


        if ( $type !== '' ) {

            $labels =
                jfa_parent_relation_labels(
                    $type
                );

        } else {

            $labels = array(
                'heading_plural' =>
                    __(
                        'Additional parents',
                        'family-archive'
                    ),
            );
        }


        $parent_1_id =
            isset( $family['parent_1_id'] )
                ? (string)
                    $family['parent_1_id']
                : '';

        $parent_2_id =
            isset( $family['parent_2_id'] )
                ? (string)
                    $family['parent_2_id']
                : '';


        $parent_1 = null;
        $parent_2 = null;


        if ( $parent_1_id !== '' ) {

            $parent_1 =
                jfa_tree_get_published_profile(
                    $person_data['tree_id'],
                    $parent_1_id,
                    $person_data['provider_id']
                );
        }


        if ( $parent_2_id !== '' ) {

            $parent_2 =
                jfa_tree_get_published_profile(
                    $person_data['tree_id'],
                    $parent_2_id,
                    $person_data['provider_id']
                );
        }


        if (
            ! $parent_1
            && ! $parent_2
        ) {
            continue;
        }


        $result[] = array(
            'family_id' =>
                $family_id,

            'type' =>
                $type,

            'heading' =>
                $labels[
                    'heading_plural'
                ],

            'parent_1' =>
                $parent_1,

            'parent_2' =>
                $parent_2,

            'parent_1_label' =>
                jfa_tree_parent_relation_label(
                    $type
                ),

            'parent_2_label' =>
                jfa_tree_parent_relation_label(
                    $type
                ),
        );
    }


    return $result;
}


/**
 * =========================================================
 * GENERELLA FÖRÄLDRAGRENAR FÖR SLÄKTTRÄDET
 * =========================================================
 *
 * Varje känd förälder får en egen gren.
 *
 * Det gäller såväl:
 * - biologisk / primär förälder
 * - fosterförälder
 * - adoptivförälder
 * - styvförälder
 *
 * En saknad partner skapar INTE någon "Okänd"-ruta.
 */


function jfa_tree_make_parent_branch(
    $profile,
    $relation,
    $ancestor_parent_1_relation,
    $ancestor_parent_2_relation
) {

    if ( ! $profile ) {
        return null;
    }


    $parent_data =
        jfa_tree_person_data(
            $profile
        );


    $ancestors = array(
        'parent_1' => null,
        'parent_2' => null,
    );


    if ( $parent_data ) {

        $ancestors =
            jfa_tree_get_parent_profiles(
                $parent_data
            );
    }


    return array(

        'profile'  => $profile,
        'relation' => $relation,

        'ancestors' => array(

            'parent_1' => array(
                'profile' =>
                    $ancestors['parent_1'],
                'relation' =>
                    $ancestor_parent_1_relation,
            ),

            'parent_2' => array(
                'profile' =>
                    $ancestors['parent_2'],
                'relation' =>
                    $ancestor_parent_2_relation,
            ),
        ),
    );
}


function jfa_tree_get_parent_family_branches(
    $person_data
) {

    $result = array();


    /*
     * =====================================================
     * Primär föräldrafamilj.
     * =====================================================
     */

    $primary =
        jfa_tree_get_parent_profiles(
            $person_data
        );


    $primary_branches =
        array();


    if ( $primary['parent_1'] ) {

        $primary_branches[] =
            jfa_tree_make_parent_branch(
                $primary['parent_1'],
                __(
                    'Parent',
                    'family-archive'
                ),
                __(
                    'Grandparent',
                    'family-archive'
                ),
                __(
                    'Grandparent',
                    'family-archive'
                )
            );
    }


    if ( $primary['parent_2'] ) {

        $primary_branches[] =
            jfa_tree_make_parent_branch(
                $primary['parent_2'],
                __(
                    'Parent',
                    'family-archive'
                ),
                __(
                    'Grandparent',
                    'family-archive'
                ),
                __(
                    'Grandparent',
                    'family-archive'
                )
            );
    }


    if ( $primary_branches ) {

        $result[] = array(
            'type' =>
                'primary',

            'heading' =>
                __(
                    'Parents',
                    'family-archive'
                ),

            'parents' =>
                $primary_branches,
        );
    }


    /*
     * =====================================================
     * Foster-, adoptiv-, styv- osv.
     * =====================================================
     */

    $additional =
        jfa_tree_get_additional_parent_groups(
            $person_data
        );


    foreach (
        $additional
        as $group
    ) {

        $branches =
            array();


        if ( $group['parent_1'] ) {

            $relation =
                $group['parent_1_label'];

            $branches[] =
                jfa_tree_make_parent_branch(
                    $group['parent_1'],
                    $relation,
                    __(
                        'Grandparent',
                        'family-archive'
                    ),
                    __(
                        'Grandparent',
                        'family-archive'
                    )
                );
        }


        if ( $group['parent_2'] ) {

            $relation =
                $group['parent_2_label'];

            $branches[] =
                jfa_tree_make_parent_branch(
                    $group['parent_2'],
                    $relation,
                    __(
                        'Grandparent',
                        'family-archive'
                    ),
                    __(
                        'Grandparent',
                        'family-archive'
                    )
                );
        }


        if ( ! $branches ) {
            continue;
        }


        $result[] = array(
            'type' =>
                $group['type']
                    ? $group['type']
                    : 'other',

            'heading' =>
                $group['heading'],

            'parents' =>
                $branches,
        );
    }


    return $result;
}


/**
 * =========================================================
 * MOR- OCH FARFÖRÄLDRAR
 * =========================================================
 *
 * Fasta positioner:
 *
 * paternal_grandfather = farfar
 * paternal_grandmother = farmor
 * maternal_grandfather = morfar
 * maternal_grandmother = mormor
 */

function jfa_tree_get_grandparents(
    $person_data
) {

    $result = array(
        'parent_1_parent_1' => null,
        'parent_1_parent_2' => null,
        'parent_2_parent_1' => null,
        'parent_2_parent_2' => null,
    );


    $parents =
        jfa_tree_get_parent_profiles(
            $person_data
        );


    foreach (
        array(
            'parent_1',
            'parent_2',
        )
        as $parent_key
    ) {

        if (
            empty(
                $parents[
                    $parent_key
                ]
            )
        ) {
            continue;
        }


        $parent_data =
            jfa_tree_person_data(
                $parents[
                    $parent_key
                ]
            );


        if ( ! $parent_data ) {
            continue;
        }


        $parent_parents =
            jfa_tree_get_parent_profiles(
                $parent_data
            );


        $result[
            $parent_key
            . '_parent_1'
        ] =
            $parent_parents[
                'parent_1'
            ];


        $result[
            $parent_key
            . '_parent_2'
        ] =
            $parent_parents[
                'parent_2'
            ];
    }


    return $result;
}


/**
 * =========================================================
 * PARTNERS OCH BARN
 * =========================================================
 */

function jfa_tree_get_families(
    $person_data
) {

    $result = array();


    if (
        ! is_array( $person_data )
        || empty( $person_data['provider_id'] )
        || empty( $person_data['tree_id'] )
        || empty(
            $person_data[
                'external_person_id'
            ]
        )
    ) {
        return $result;
    }


    $provider =
        jfa_get_genealogy_provider(
            $person_data['provider_id']
        );


    if (
        ! $provider
        instanceof JFA_Genealogy_Provider_Interface
        || ! $provider->is_available()
    ) {
        return $result;
    }


    $tree_id =
        $person_data['tree_id'];

    $external_person_id =
        $person_data[
            'external_person_id'
        ];


    $families =
        $provider->get_spouse_families(
            $tree_id,
            $external_person_id
        );


    foreach (
        (array) $families
        as $family
    ) {

        if ( ! is_array( $family ) ) {
            continue;
        }


        $family_id =
            isset( $family['external_id'] )
                ? (string)
                    $family['external_id']
                : '';

        $parent_1_id =
            isset( $family['parent_1_id'] )
                ? (string)
                    $family['parent_1_id']
                : '';

        $parent_2_id =
            isset( $family['parent_2_id'] )
                ? (string)
                    $family['parent_2_id']
                : '';


        if (
            $parent_1_id
            === $external_person_id
        ) {

            $spouse_id =
                $parent_2_id;

        } elseif (
            $parent_2_id
            === $external_person_id
        ) {

            $spouse_id =
                $parent_1_id;

        } else {

            $spouse_id = '';
        }


        $spouse = null;


        if ( $spouse_id !== '' ) {

            $spouse =
                jfa_tree_get_published_profile(
                    $tree_id,
                    $spouse_id,
                    $person_data['provider_id']
                );
        }


        $children = array();


        if ( $family_id !== '' ) {

            $family_children =
                $provider->get_children(
                    $tree_id,
                    $family_id
                );


            foreach (
                (array) $family_children
                as $child
            ) {

                if ( ! is_array( $child ) ) {
                    continue;
                }


                $child_id =
                    isset(
                        $child[
                            'external_person_id'
                        ]
                    )
                        ? (string)
                            $child[
                                'external_person_id'
                            ]
                        : '';


                if ( $child_id === '' ) {
                    continue;
                }


                $child_profile =
                    jfa_tree_get_published_profile(
                        $tree_id,
                        $child_id,
                        $person_data['provider_id']
                    );


                if ( $child_profile ) {

                    $children[] =
                        $child_profile;
                }
            }
        }


        if (
            ! $spouse
            && ! $children
        ) {
            continue;
        }


        $result[] = array(
            'spouse' =>
                $spouse,

            'children' =>
                $children,
        );
    }


    return $result;
}



/**
 * Gör genealogiskt datum kompakt för släktträdet.
 *
 * Exempel:
 * 22 Dec 1926  -> 1926
 * 12 mars 2019 -> 2019
 *
 * Om inget fyrsiffrigt år hittas visas originalvärdet.
 */
function jfa_tree_year_from_date( $date ) {

    $date = trim(
        (string) $date
    );

    if ( ! $date ) {
        return '';
    }

    if (
        preg_match(
            '/\b(1[0-9]{3}|20[0-9]{2})\b/',
            $date,
            $matches
        )
    ) {
        return $matches[1];
    }

    return $date;
}


/**
 * =========================================================
 * PERSONKORT
 * =========================================================
 *
 * Hela huvudytan i kortet öppnar personprofilen.
 * Separat knapp byter startperson i släktträdet.
 */

function jfa_render_tree_person_card(
    $profile,
    $relation = '',
    $is_focus = false
) {

    if ( ! $profile ) {
        return;
    }

    $data =
        jfa_tree_person_data(
            $profile
        );

    if ( ! $data ) {
        return;
    }

    $person =
        $data['person'];

    $birth_year =
        jfa_tree_year_from_date(
            isset(
                $person['birth_date']
            )
                ? $person['birth_date']
                : ''
        );

    $death_year =
        jfa_tree_year_from_date(
            isset(
                $person['death_date']
            )
                ? $person['death_date']
                : ''
        );

    ?>

    <article
        class="jfa-tree-person<?php
            echo $is_focus
                ? ' jfa-tree-person-focus'
                : '';
        ?>"
    >

        <a
            href="<?php
                echo esc_url(
                    $data['profile_url']
                );
            ?>"
            class="jfa-tree-person-profile"
        >

            <div class="jfa-tree-person-photo">

                <?php if (
                    $data['portrait_url']
                ) : ?>

                    <img
                        src="<?php
                            echo esc_url(
                                $data['portrait_url']
                            );
                        ?>"
                        alt=""
                        loading="lazy"
                    >

                <?php else : ?>

                    <span
                        class="dashicons dashicons-admin-users"
                        aria-hidden="true"
                    ></span>

                <?php endif; ?>

            </div>


            <div class="jfa-tree-person-info">

                <?php if ( $relation ) : ?>

                    <div class="jfa-tree-relation">
                        <?php
                        echo esc_html(
                            $relation
                        );
                        ?>
                    </div>

                <?php endif; ?>


                <strong class="jfa-tree-person-name">

                    <?php
                    echo esc_html(
                        $data['name']
                    );
                    ?>

                </strong>


                <?php if (
                    $birth_year
                    || $death_year
                ) : ?>

                    <div class="jfa-tree-dates">

                        <?php

                        if ( $birth_year ) {
                            echo esc_html(
                                $birth_year
                            );
                        }

                        if (
                            $birth_year
                            && $death_year
                        ) {
                            echo '–';
                        }

                        if ( $death_year ) {
                            echo esc_html(
                                $death_year
                            );
                        }

                        ?>

                    </div>

                <?php endif; ?>

            </div>

        </a>


        <?php if ( ! $is_focus ) : ?>

            <a
                href="<?php
                    echo esc_url(
                        $data['tree_url']
                    );
                ?>"
                class="jfa-tree-set-start"
            >
                <?php
                esc_html_e(
                    'View from here',
                    'family-archive'
                );
                ?>
            </a>

        <?php endif; ?>

    </article>

    <?php
}


/**
 * Tom plats i trädet.
 *
 * Används för att bibehålla symmetrin när exempelvis
 * en morfar är okänd men mormor finns.
 */
function jfa_render_tree_empty_slot() {

    ?>

    <div
        class="jfa-tree-person jfa-tree-person-empty"
        aria-hidden="true"
    ></div>

    <?php
}
