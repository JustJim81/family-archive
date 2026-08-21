<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * LAGRING
 * =========================================================
 *
 * Relationsmärkningen tillhör JFA, inte den
 * genealogiska providern.
 *
 * Nyckel:
 * tree_id + external_person_id + external_family_id
 *
 * Själva hashformatet är oförändrat för att bevara
 * redan sparade relationsmärkningar.
 */

function jfa_parent_relation_key(
    $tree_id,
    $external_person_id,
    $external_family_id
) {

    return md5(
        (string) $tree_id
        . '|'
        . (string) $external_person_id
        . '|'
        . (string) $external_family_id
    );
}


function jfa_get_parent_relation_type(
    $tree_id,
    $external_person_id,
    $external_family_id
) {

    /*
     * Native-provider använder:
     *
     * tree_id            = jfa
     * external_person_id = personens JFA-UUID
     * external_family_id = familjens JFA-UUID
     *
     * Då ska relationsklassificeringen läsas ur
     * DB8, inte ur den gamla providerbundna optionen.
     */
    if (
        (string) $tree_id === 'jfa'
        && function_exists(
            'jfa_get_profile_post_by_native_id'
        )
    ) {

        $profile =
            jfa_get_profile_post_by_native_id(
                $external_person_id
            );


        if ( $profile instanceof WP_Post ) {

            return jfa_get_native_parent_family_relation_type(
                $profile->ID,
                $external_family_id
            );
        }
    }


    $relations = get_option(
        'jfa_parent_relations',
        array()
    );

    $key = jfa_parent_relation_key(
        $tree_id,
        $external_person_id,
        $external_family_id
    );

    return isset(
        $relations[ $key ]
    )
        ? sanitize_key(
            $relations[ $key ]
        )
        : '';
}


function jfa_set_parent_relation_type(
    $tree_id,
    $external_person_id,
    $external_family_id,
    $type
) {

    /*
     * Native-provider skriver direkt till DB8.
     *
     * Den gamla optionen används endast för äldre
     * importprovider-identiteter.
     */
    if (
        (string) $tree_id === 'jfa'
        && function_exists(
            'jfa_get_profile_post_by_native_id'
        )
    ) {

        $profile =
            jfa_get_profile_post_by_native_id(
                $external_person_id
            );


        if ( $profile instanceof WP_Post ) {

            return jfa_set_native_parent_family_relation_type(
                $profile->ID,
                $external_family_id,
                $type
            );
        }
    }


    $relations = get_option(
        'jfa_parent_relations',
        array()
    );

    $key = jfa_parent_relation_key(
        $tree_id,
        $external_person_id,
        $external_family_id
    );


    if ( $type === '' ) {

        unset(
            $relations[ $key ]
        );

    } else {

        $relations[ $key ] =
            sanitize_key(
                $type
            );
    }


    update_option(
        'jfa_parent_relations',
        $relations,
        false
    );
}


/**
 * =========================================================
 * ETIKETTER
 * =========================================================
 */

function jfa_parent_relation_labels(
    $type
) {

    switch ( $type ) {

        case 'foster':

            return array(
                'heading_single' =>
                    __(
                        'Foster parent',
                        'family-archive'
                    ),

                'heading_plural' =>
                    __(
                        'Foster parents',
                        'family-archive'
                    ),

                'father' =>
                    __(
                        'Foster father',
                        'family-archive'
                    ),

                'mother' =>
                    __(
                        'Foster mother',
                        'family-archive'
                    ),
            );


        case 'adoptive':

            return array(
                'heading_single' =>
                    __(
                        'Adoptive parent',
                        'family-archive'
                    ),

                'heading_plural' =>
                    __(
                        'Adoptive parents',
                        'family-archive'
                    ),

                'father' =>
                    __(
                        'Adoptive father',
                        'family-archive'
                    ),

                'mother' =>
                    __(
                        'Adoptive mother',
                        'family-archive'
                    ),
            );


        case 'step':

            return array(
                'heading_single' =>
                    __(
                        'Stepparent',
                        'family-archive'
                    ),

                'heading_plural' =>
                    __(
                        'Stepparents',
                        'family-archive'
                    ),

                'father' =>
                    __(
                        'Stepfather',
                        'family-archive'
                    ),

                'mother' =>
                    __(
                        'Stepmother',
                        'family-archive'
                    ),
            );


        case 'other':

            return array(
                'heading_single' =>
                    __(
                        'Other parent relationship',
                        'family-archive'
                    ),

                'heading_plural' =>
                    __(
                        'Other parent relationships',
                        'family-archive'
                    ),

                'father' =>
                    __(
                        'Parent',
                        'family-archive'
                    ),

                'mother' =>
                    __(
                        'Parent',
                        'family-archive'
                    ),
            );


        default:

            return array(
                'heading_single' =>
                    __(
                        'Additional parent relationship',
                        'family-archive'
                    ),

                'heading_plural' =>
                    __(
                        'Additional parent relationships',
                        'family-archive'
                    ),

                'father' =>
                    __(
                        'Father',
                        'family-archive'
                    ),

                'mother' =>
                    __(
                        'Mother',
                        'family-archive'
                    ),
            );
    }
}


/**
 * =========================================================
 * ADMINMENY
 * =========================================================
 */

function jfa_parent_relations_admin_menu() {

    add_submenu_page(
        null,
        __(
            'Parent relationships',
            'family-archive'
        ),
        __(
            'Parent relationships',
            'family-archive'
        ),
        'jfa_manage_people',
        'jfa-parent-relations',
        'jfa_parent_relations_admin_page'
    );
}

add_action(
    'admin_menu',
    'jfa_parent_relations_admin_menu',
    20
);


/**
 * =========================================================
 * SPARA
 * =========================================================
 */

function jfa_handle_parent_relation_save() {

    if (
        ! current_user_can(
            'jfa_manage_people'
        )
    ) {
        wp_die(
            esc_html__(
                'You do not have permission to perform this action.',
                'family-archive'
            )
        );
    }


    check_admin_referer(
        'jfa_parent_relation_save',
        'jfa_parent_relation_nonce'
    );


    $tree_id = isset(
        $_POST['jfa_tree_id']
    )
        ? sanitize_text_field(
            wp_unslash(
                $_POST['jfa_tree_id']
            )
        )
        : '';


    $external_person_id = isset(
        $_POST[
            'jfa_external_person_id'
        ]
    )
        ? sanitize_text_field(
            wp_unslash(
                $_POST[
                    'jfa_external_person_id'
                ]
            )
        )
        : '';


    $external_family_id = isset(
        $_POST[
            'jfa_external_family_id'
        ]
    )
        ? sanitize_text_field(
            wp_unslash(
                $_POST[
                    'jfa_external_family_id'
                ]
            )
        )
        : '';


    $type = isset(
        $_POST['jfa_relation_type']
    )
        ? sanitize_key(
            wp_unslash(
                $_POST['jfa_relation_type']
            )
        )
        : '';


    $allowed = array(
        '',
        'foster',
        'adoptive',
        'step',
        'other',
    );


    if (
        $tree_id === ''
        || $external_person_id === ''
        || $external_family_id === ''
        || ! in_array(
            $type,
            $allowed,
            true
        )
    ) {
        wp_die(
            esc_html__(
                'Invalid relationship details.',
                'family-archive'
            )
        );
    }


    jfa_set_parent_relation_type(
        $tree_id,
        $external_person_id,
        $external_family_id,
        $type
    );


    wp_safe_redirect(
        add_query_arg(
            array(
                'page' =>
                    'jfa-parent-relations',

                'jfa_result' =>
                    'saved',
            ),
            admin_url(
                'admin.php'
            )
        )
    );

    exit;
}

add_action(
    'admin_post_jfa_parent_relation_save',
    'jfa_handle_parent_relation_save'
);


/**
 * Hämta personer med fler än en föräldrafamilj
 * genom Family Archives genealogy-lager.
 */
function jfa_get_people_with_multiple_parent_families() {

    $provider =
        jfa_get_current_genealogy_provider();


    if (
        ! $provider
        instanceof JFA_Genealogy_Provider_Interface
        || ! $provider->is_available()
    ) {

        return new WP_Error(
            'jfa_genealogy_provider_unavailable',
            __(
                'The genealogy data layer is not available.',
                'family-archive'
            )
        );
    }


    $people =
        $provider->get_people();


    if ( ! is_array( $people ) ) {
        return array();
    }


    $matches = array();


    foreach ( $people as $person ) {

        if ( ! is_array( $person ) ) {
            continue;
        }


        $tree_id =
            isset( $person['tree_id'] )
                ? (string)
                    $person['tree_id']
                : '';

        $external_person_id =
            isset( $person['external_id'] )
                ? (string)
                    $person['external_id']
                : '';


        if (
            $tree_id === ''
            || $external_person_id === ''
        ) {
            continue;
        }


        $families =
            $provider->get_parent_families(
                $tree_id,
                $external_person_id
            );


        if (
            ! is_array( $families )
            || count( $families ) <= 1
        ) {
            continue;
        }


        $person['parent_families'] =
            $families;

        $matches[] = $person;
    }


    usort(
        $matches,
        static function ( $a, $b ) {

            $last_compare =
                strcasecmp(
                    isset( $a['last_name'] )
                        ? (string) $a['last_name']
                        : '',
                    isset( $b['last_name'] )
                        ? (string) $b['last_name']
                        : ''
                );


            if ( $last_compare !== 0 ) {
                return $last_compare;
            }


            return strcasecmp(
                isset( $a['first_name'] )
                    ? (string) $a['first_name']
                    : '',
                isset( $b['first_name'] )
                    ? (string) $b['first_name']
                    : ''
            );
        }
    );


    return $matches;
}


/**
 * =========================================================
 * ADMINVY
 * =========================================================
 */

function jfa_parent_relations_admin_page() {

    if (
        ! current_user_can(
            'jfa_manage_people'
        )
    ) {
        return;
    }


    $provider =
        jfa_get_current_genealogy_provider();

    $people_result =
        jfa_get_people_with_multiple_parent_families();

    $provider_error =
        is_wp_error(
            $people_result
        );

    $people =
        $provider_error
            ? array()
            : $people_result;


    $saved =
        isset(
            $_GET['jfa_result']
        )
        && sanitize_key(
            wp_unslash(
                $_GET['jfa_result']
            )
        ) === 'saved';

    ?>

    <div class="wrap">

        <h1>
            <?php
            esc_html_e(
                'Parent relationships',
                'family-archive'
            );
            ?>
        </h1>

        <p>
            <?php
            esc_html_e(
                'You can classify additional parent families here, such as foster or adoptive families. The family connections themselves are managed by Family Archive.',
                'family-archive'
            );
            ?>
        </p>


        <?php if ( $saved ) : ?>

            <div
                class="notice notice-success is-dismissible"
            >
                <p>
                    <?php
                    esc_html_e(
                        'The relationship type has been saved.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>

        <?php endif; ?>


        <?php if ( $provider_error ) : ?>

            <div
                class="notice notice-error inline"
            >
                <p>
                    <?php
                    echo esc_html(
                        $people_result
                            ->get_error_message()
                    );
                    ?>
                </p>
            </div>

        <?php elseif ( ! $people ) : ?>

            <div
                class="notice notice-info inline"
            >
                <p>
                    <?php
                    esc_html_e(
                        'There are no people with multiple parent families.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>

        <?php endif; ?>


        <?php foreach (
            (array) $people
            as $person
        ) : ?>

            <?php

            if ( ! is_array( $person ) ) {
                continue;
            }


            $tree_id =
                isset( $person['tree_id'] )
                    ? (string)
                        $person['tree_id']
                    : '';

            $external_person_id =
                isset(
                    $person['external_id']
                )
                    ? (string)
                        $person['external_id']
                    : '';


            if (
                $tree_id === ''
                || $external_person_id === ''
            ) {
                continue;
            }


            $first_name =
                isset( $person['first_name'] )
                    ? (string)
                        $person['first_name']
                    : '';

            $last_name =
                isset( $person['last_name'] )
                    ? (string)
                        $person['last_name']
                    : '';

            $name = trim(
                $first_name
                . ' '
                . $last_name
            );

            if ( $name === '' ) {
                $name = $external_person_id;
            }


            $families =
                isset(
                    $person[
                        'parent_families'
                    ]
                )
                && is_array(
                    $person[
                        'parent_families'
                    ]
                )
                    ? $person[
                        'parent_families'
                    ]
                    : array();

            ?>

            <div class="postbox">

                <div class="postbox-header">

                    <h2>
                        <?php
                        echo esc_html(
                            $name
                        );
                        ?>
                    </h2>

                </div>


                <div class="inside">

                    <?php foreach (
                        $families
                        as $family
                    ) : ?>

                        <?php

                        if ( ! is_array( $family ) ) {
                            continue;
                        }


                        $external_family_id =
                            isset(
                                $family[
                                    'external_id'
                                ]
                            )
                                ? (string)
                                    $family[
                                        'external_id'
                                    ]
                                : '';


                        if (
                            $external_family_id === ''
                        ) {
                            continue;
                        }


                        $is_primary =
                            ! empty(
                                $family[
                                    'is_primary'
                                ]
                            );


                        $parent_1_id =
                            isset(
                                $family[
                                    'parent_1_id'
                                ]
                            )
                                ? (string)
                                    $family[
                                        'parent_1_id'
                                    ]
                                : '';

                        $parent_2_id =
                            isset(
                                $family[
                                    'parent_2_id'
                                ]
                            )
                                ? (string)
                                    $family[
                                        'parent_2_id'
                                    ]
                                : '';


                        $parent_1_name = '';

                        if (
                            $parent_1_id !== ''
                            && $provider
                            instanceof
                                JFA_Genealogy_Provider_Interface
                        ) {

                            $parent_1 =
                                $provider
                                    ->get_primary_name(
                                        $tree_id,
                                        $parent_1_id
                                    );

                            if (
                                is_array(
                                    $parent_1
                                )
                            ) {

                                $parent_1_name =
                                    trim(
                                        (
                                            isset(
                                                $parent_1[
                                                    'first_name'
                                                ]
                                            )
                                                ? (string)
                                                    $parent_1[
                                                        'first_name'
                                                    ]
                                                : ''
                                        )
                                        . ' '
                                        . (
                                            isset(
                                                $parent_1[
                                                    'last_name'
                                                ]
                                            )
                                                ? (string)
                                                    $parent_1[
                                                        'last_name'
                                                    ]
                                                : ''
                                        )
                                    );
                            }
                        }


                        $parent_2_name = '';

                        if (
                            $parent_2_id !== ''
                            && $provider
                            instanceof
                                JFA_Genealogy_Provider_Interface
                        ) {

                            $parent_2 =
                                $provider
                                    ->get_primary_name(
                                        $tree_id,
                                        $parent_2_id
                                    );

                            if (
                                is_array(
                                    $parent_2
                                )
                            ) {

                                $parent_2_name =
                                    trim(
                                        (
                                            isset(
                                                $parent_2[
                                                    'first_name'
                                                ]
                                            )
                                                ? (string)
                                                    $parent_2[
                                                        'first_name'
                                                    ]
                                                : ''
                                        )
                                        . ' '
                                        . (
                                            isset(
                                                $parent_2[
                                                    'last_name'
                                                ]
                                            )
                                                ? (string)
                                                    $parent_2[
                                                        'last_name'
                                                    ]
                                                : ''
                                        )
                                    );
                            }
                        }


                        $current =
                            jfa_get_parent_relation_type(
                                $tree_id,
                                $external_person_id,
                                $external_family_id
                            );

                        ?>

                        <div
                            style="
                                border-top:1px solid #ddd;
                                padding:14px 0;
                            "
                        >

                            <p>

                                <strong>
                                    <?php
                                    esc_html_e(
                                        'Family',
                                        'family-archive'
                                    );
                                    ?>
                                    <?php
                                    echo esc_html(
                                        $external_family_id
                                    );
                                    ?>
                                </strong>

                                <?php if (
                                    $is_primary
                                ) : ?>

                                    —
                                    <?php
                                    esc_html_e(
                                        'Primary parent family',
                                        'family-archive'
                                    );
                                    ?>

                                <?php endif; ?>

                            </p>


                            <?php if (
                                $parent_1_name !== ''
                            ) : ?>

                                <p>
                                    <?php
                                    esc_html_e(
                                        'Parent 1:',
                                        'family-archive'
                                    );
                                    ?>
                                    <?php
                                    echo esc_html(
                                        $parent_1_name
                                    );
                                    ?>
                                </p>

                            <?php endif; ?>


                            <?php if (
                                $parent_2_name !== ''
                            ) : ?>

                                <p>
                                    <?php
                                    esc_html_e(
                                        'Parent 2:',
                                        'family-archive'
                                    );
                                    ?>
                                    <?php
                                    echo esc_html(
                                        $parent_2_name
                                    );
                                    ?>
                                </p>

                            <?php endif; ?>


                            <?php if (
                                ! $is_primary
                            ) : ?>

                                <form
                                    method="post"
                                    action="<?php
                                        echo esc_url(
                                            admin_url(
                                                'admin-post.php'
                                            )
                                        );
                                    ?>"
                                >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="jfa_parent_relation_save"
                                    >

                                    <input
                                        type="hidden"
                                        name="jfa_tree_id"
                                        value="<?php
                                            echo esc_attr(
                                                $tree_id
                                            );
                                        ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="jfa_external_person_id"
                                        value="<?php
                                            echo esc_attr(
                                                $external_person_id
                                            );
                                        ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="jfa_external_family_id"
                                        value="<?php
                                            echo esc_attr(
                                                $external_family_id
                                            );
                                        ?>"
                                    >


                                    <?php
                                    wp_nonce_field(
                                        'jfa_parent_relation_save',
                                        'jfa_parent_relation_nonce'
                                    );
                                    ?>


                                    <label>

                                        <strong>
                                            <?php
                                            esc_html_e(
                                                'Relationship type:',
                                                'family-archive'
                                            );
                                            ?>
                                        </strong>

                                        <select
                                            name="jfa_relation_type"
                                        >

                                            <option
                                                value=""
                                                <?php
                                                selected(
                                                    $current,
                                                    ''
                                                );
                                                ?>
                                            >
                                                <?php
                                                esc_html_e(
                                                    'Not specified',
                                                    'family-archive'
                                                );
                                                ?>
                                            </option>

                                            <option
                                                value="foster"
                                                <?php
                                                selected(
                                                    $current,
                                                    'foster'
                                                );
                                                ?>
                                            >
                                                <?php
                                                esc_html_e(
                                                    'Foster',
                                                    'family-archive'
                                                );
                                                ?>
                                            </option>

                                            <option
                                                value="adoptive"
                                                <?php
                                                selected(
                                                    $current,
                                                    'adoptive'
                                                );
                                                ?>
                                            >
                                                <?php
                                                esc_html_e(
                                                    'Adoptive',
                                                    'family-archive'
                                                );
                                                ?>
                                            </option>

                                            <option
                                                value="step"
                                                <?php
                                                selected(
                                                    $current,
                                                    'step'
                                                );
                                                ?>
                                            >
                                                <?php
                                                esc_html_e(
                                                    'Stepparent',
                                                    'family-archive'
                                                );
                                                ?>
                                            </option>

                                            <option
                                                value="other"
                                                <?php
                                                selected(
                                                    $current,
                                                    'other'
                                                );
                                                ?>
                                            >
                                                <?php
                                                esc_html_e(
                                                    'Other',
                                                    'family-archive'
                                                );
                                                ?>
                                            </option>

                                        </select>


                                        <?php
                                        submit_button(
                                            __(
                                                'Save',
                                                'family-archive'
                                            ),
                                            'secondary',
                                            'submit',
                                            false
                                        );
                                        ?>

                                    </label>

                                </form>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

    <?php
}
