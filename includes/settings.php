<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * GENERELLA INSTÄLLNINGAR
 * =========================================================
 */

/**
 * Standardinställningar för JFA.
 *
 * Slugs lagras redan här, även om befintliga rewrite-regler
 * kopplas över till dem i ett senare refaktoreringssteg.
 */
function jfa_default_settings() {

    return array(
        'archive_name' => 'Family Archive',

        'contributions_enabled' => 1,

        'slugs' => array(
            'archive'    => 'family-archive',
            'people'     => 'people',
            'photos'     => 'photos',
            'albums'     => 'albums',
            'documents'  => 'archive',
            'tree'       => 'family-tree',
            'contribute' => 'contribute',
        ),

        'content_slugs' => array(
            'person'        => 'person',
            'photo'         => 'photo',
            'album'         => 'album',
            'document'      => 'document',
            'document_type' => 'document-type',
        ),
    );
}


/**
 * Hämta samtliga JFA-inställningar med standardvärden.
 */
function jfa_get_settings() {

    $defaults = jfa_default_settings();

    $saved = get_option(
        'jfa_settings',
        array()
    );

    if ( ! is_array( $saved ) ) {
        $saved = array();
    }

    $settings = array_merge(
        $defaults,
        $saved
    );

    $saved_slugs =
        isset( $saved['slugs'] )
        && is_array( $saved['slugs'] )
            ? $saved['slugs']
            : array();

    $settings['slugs'] = array_merge(
        $defaults['slugs'],
        $saved_slugs
    );

    $saved_content_slugs =
        isset( $saved['content_slugs'] )
        && is_array( $saved['content_slugs'] )
            ? $saved['content_slugs']
            : array();

    $settings['content_slugs'] = array_merge(
        $defaults['content_slugs'],
        $saved_content_slugs
    );

    return $settings;
}


/**
 * Hämta en enkel inställning.
 */
function jfa_get_setting(
    $key,
    $fallback = null
) {

    $settings = jfa_get_settings();

    return array_key_exists(
        $key,
        $settings
    )
        ? $settings[ $key ]
        : $fallback;
}


/**
 * Arkivets användarsynliga namn.
 */
function jfa_get_archive_name() {

    $name = trim(
        (string) jfa_get_setting(
            'archive_name',
            'Family Archive'
        )
    );

    return $name !== ''
        ? $name
        : 'Family Archive';
}


/**
 * Genealogisk runtime-provider.
 *
 * Sedan DB13 använder Family Archive alltid sitt eget
 * native genealogy-lager.
 *
 * Funktionen behålls som intern API-gräns eftersom flera
 * delar av kärnan fortfarande arbetar genom provider-
 * interfacet.
 */
function jfa_get_genealogy_provider_id() {

    return 'native';
}


/**
 * Hämta en konfigurerad route-slug.
 */
function jfa_get_route_slug( $route ) {

    $route = sanitize_key( $route );

    $settings = jfa_get_settings();

    if (
        empty( $settings['slugs'][ $route ] )
    ) {
        return '';
    }

    return sanitize_title(
        $settings['slugs'][ $route ]
    );
}


/**
 * Hämta slug för ett enskilt innehållsobjekt.
 */
function jfa_get_content_slug( $type ) {

    $type = sanitize_key( $type );

    $settings = jfa_get_settings();

    if (
        empty(
            $settings['content_slugs'][ $type ]
        )
    ) {
        return '';
    }

    return sanitize_title(
        $settings['content_slugs'][ $type ]
    );
}


/**
 * Bygg rewrite-mönster till en konfigurerad JFA-route.
 */
function jfa_get_route_pattern( $route ) {

    $slug = jfa_get_route_slug( $route );

    if ( $slug === '' ) {
        return '';
    }

    return '^'
        . preg_quote( $slug, '#' )
        . '/?$';
}


/**
 * Använder WordPress snygga permalänkar?
 */
function jfa_uses_pretty_permalinks() {

    return (string) get_option(
        'permalink_structure',
        ''
    ) !== '';
}


/**
 * Query-var för en publik JFA-route.
 *
 * Används som fallback när WordPress kör Plain permalinks.
 */
function jfa_get_route_query_var( $route ) {

    $route = sanitize_key( $route );

    $query_vars = array(
        'archive'    => 'jfa_family_archive',
        'people'     => 'jfa_person_overview',
        'photos'     => 'jfa_photo_overview',
        'albums'     => 'jfa_album_overview',
        'documents'  => 'jfa_archive_overview',
        'tree'       => 'jfa_tree',
        'contribute' => 'jfa_contribution_page',
    );

    return isset( $query_vars[ $route ] )
        ? $query_vars[ $route ]
        : '';
}


/**
 * Bygg URL till en konfigurerad JFA-route.
 */
function jfa_get_route_url( $route ) {

    $slug = jfa_get_route_slug( $route );

    if ( $slug === '' ) {
        return home_url( '/' );
    }

    if ( ! jfa_uses_pretty_permalinks() ) {

        $query_var =
            jfa_get_route_query_var(
                $route
            );

        if ( $query_var !== '' ) {
            return add_query_arg(
                $query_var,
                '1',
                home_url( '/' )
            );
        }
    }

    return home_url(
        '/' . trim( $slug, '/' ) . '/'
    );
}


/**
 * Bas-slug för interna skyddade JFA-routes.
 *
 * Dessa ligger under arkivets konfigurerade huvudroute.
 */
function jfa_get_internal_route_base() {

    return jfa_get_route_slug(
        'archive'
    );
}


/**
 * Bygg URL till en intern skyddad JFA-route.
 */
function jfa_get_internal_route_url(
    $path = '',
    $plain_query_args = array()
) {

    if ( ! jfa_uses_pretty_permalinks() ) {

        if ( ! empty( $plain_query_args ) ) {
            return add_query_arg(
                $plain_query_args,
                home_url( '/' )
            );
        }

        return home_url( '/' );
    }

    $base = jfa_get_internal_route_base();

    $segments = array_filter(
        array(
            trim( $base, '/' ),
            trim( (string) $path, '/' ),
        ),
        static function ( $segment ) {
            return $segment !== '';
        }
    );

    return home_url(
        '/' . implode( '/', $segments ) . '/'
    );
}


/**
 * Markera rewrite-regler för flush om route-slugs ändras.
 */
function jfa_mark_rewrite_flush_after_settings_update(
    $old_value,
    $new_value
) {

    $old_routes =
        is_array( $old_value )
            ? array(
                'slugs' =>
                    isset( $old_value['slugs'] )
                    && is_array( $old_value['slugs'] )
                        ? $old_value['slugs']
                        : array(),

                'content_slugs' =>
                    isset( $old_value['content_slugs'] )
                    && is_array( $old_value['content_slugs'] )
                        ? $old_value['content_slugs']
                        : array(),
            )
            : array();

    $new_routes =
        is_array( $new_value )
            ? array(
                'slugs' =>
                    isset( $new_value['slugs'] )
                    && is_array( $new_value['slugs'] )
                        ? $new_value['slugs']
                        : array(),

                'content_slugs' =>
                    isset( $new_value['content_slugs'] )
                    && is_array( $new_value['content_slugs'] )
                        ? $new_value['content_slugs']
                        : array(),
            )
            : array();

    if ( $old_routes !== $new_routes ) {

        update_option(
            'jfa_rewrite_flush_needed',
            1,
            false
        );
    }
}


add_action(
    'update_option_jfa_settings',
    'jfa_mark_rewrite_flush_after_settings_update',
    10,
    2
);


/**
 * Sanera settings-arrayen.
 */
function jfa_sanitize_settings( $input ) {

    $defaults = jfa_default_settings();

    if ( ! is_array( $input ) ) {
        return $defaults;
    }


    $output = $defaults;


    if ( isset( $input['archive_name'] ) ) {

        $name = sanitize_text_field(
            wp_unslash(
                $input['archive_name']
            )
        );

        if ( $name !== '' ) {
            $output['archive_name'] = $name;
        }
    }


    $output['contributions_enabled'] =
        ! empty(
            $input['contributions_enabled']
        )
            ? 1
            : 0;


    $input_slugs =
        isset( $input['slugs'] )
        && is_array( $input['slugs'] )
            ? $input['slugs']
            : array();


    foreach (
        array_keys( $defaults['slugs'] )
        as $route
    ) {

        if (
            ! isset(
                $input_slugs[ $route ]
            )
        ) {
            continue;
        }

        $slug = sanitize_title(
            wp_unslash(
                $input_slugs[ $route ]
            )
        );

        if ( $slug !== '' ) {
            $output['slugs'][ $route ] =
                $slug;
        }
    }


    $input_content_slugs =
        isset( $input['content_slugs'] )
        && is_array( $input['content_slugs'] )
            ? $input['content_slugs']
            : array();


    foreach (
        array_keys( $defaults['content_slugs'] )
        as $type
    ) {

        if (
            ! isset(
                $input_content_slugs[ $type ]
            )
        ) {
            continue;
        }

        $slug = sanitize_title(
            wp_unslash(
                $input_content_slugs[ $type ]
            )
        );

        if ( $slug !== '' ) {
            $output['content_slugs'][ $type ] =
                $slug;
        }
    }


    return $output;
}


/**
 * Registrera optionen genom WordPress Settings API.
 */
function jfa_register_settings() {

    register_setting(
        'jfa_settings_group',
        'jfa_settings',
        array(
            'type'              => 'array',
            'sanitize_callback' =>
                'jfa_sanitize_settings',
            'default'           =>
                jfa_default_settings(),
        )
    );
}

add_action(
    'admin_init',
    'jfa_register_settings'
);


/**
 * Lägg till inställningssidan i JFA-admin.
 */
function jfa_settings_admin_menu() {

    add_submenu_page(
        'jfa-admin',
        __(
            'Settings',
            'family-archive'
        ),
        __(
            'Settings',
            'family-archive'
        ),
        'jfa_manage_settings',
        'jfa-settings',
        'jfa_settings_admin_page'
    );
}

add_action(
    'admin_menu',
    'jfa_settings_admin_menu',
    90
);


/**
 * Rendera inställningssidan.
 */
function jfa_settings_admin_page() {

    if (
        ! current_user_can(
            'jfa_manage_settings'
        )
    ) {
        return;
    }

    $settings = jfa_get_settings();

    $slug_labels = array(
        'archive' =>
            __(
                'Archive home',
                'family-archive'
            ),

        'people' =>
            __(
                'People',
                'family-archive'
            ),

        'photos' =>
            __(
                'Photos',
                'family-archive'
            ),

        'albums' =>
            __(
                'Albums',
                'family-archive'
            ),

        'documents' =>
            __(
                'Documents',
                'family-archive'
            ),

        'tree' =>
            __(
                'Family tree',
                'family-archive'
            ),

        'contribute' =>
            __(
                'Contribute',
                'family-archive'
            ),
    );


    $content_slug_labels = array(
        'person' =>
            __(
                'Person',
                'family-archive'
            ),

        'photo' =>
            __(
                'Photo',
                'family-archive'
            ),

        'album' =>
            __(
                'Album',
                'family-archive'
            ),

        'document' =>
            __(
                'Document',
                'family-archive'
            ),

        'document_type' =>
            __(
                'Document type',
                'family-archive'
            ),
    );

    ?>

    <div class="wrap">

        <h1><?php
            esc_html_e(
                'Family Archive Settings',
                'family-archive'
            );
        ?></h1>

        <form
            method="post"
            action="options.php"
        >

            <?php
            settings_fields(
                'jfa_settings_group'
            );
            ?>

            <table class="form-table" role="presentation">

                <tr>
                    <th scope="row">
                        <label for="jfa_archive_name">
                            <?php
                                esc_html_e(
                                    'Archive name',
                                    'family-archive'
                                );
                            ?>
                        </label>
                    </th>

                    <td>
                        <input
                            id="jfa_archive_name"
                            class="regular-text"
                            type="text"
                            name="jfa_settings[archive_name]"
                            value="<?php
                                echo esc_attr(
                                    $settings['archive_name']
                                );
                            ?>"
                        >
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <?php
                            esc_html_e(
                                'Contributions',
                                'family-archive'
                            );
                        ?>
                    </th>

                    <td>
                        <label>
                            <input
                                type="checkbox"
                                name="jfa_settings[contributions_enabled]"
                                value="1"
                                <?php
                                checked(
                                    ! empty(
                                        $settings[
                                            'contributions_enabled'
                                        ]
                                    )
                                );
                                ?>
                            >
                            <?php
                                esc_html_e(
                                    'Allow family members to submit material.',
                                    'family-archive'
                                );
                            ?>
                        </label>
                    </td>
                </tr>

            </table>


            <h2><?php
                esc_html_e(
                    'Routes',
                    'family-archive'
                );
            ?></h2>

            <p>
                <?php
                    esc_html_e(
                        'These slugs control the public archive routes.',
                        'family-archive'
                    );
                ?>
            </p>

            <table class="form-table" role="presentation">

                <?php
                foreach (
                    $slug_labels
                    as $route => $label
                ) :
                    ?>

                    <tr>
                        <th scope="row">

                            <label
                                for="jfa_slug_<?php
                                    echo esc_attr(
                                        $route
                                    );
                                ?>"
                            >
                                <?php
                                echo esc_html(
                                    $label
                                );
                                ?>
                            </label>

                        </th>

                        <td>

                            <input
                                id="jfa_slug_<?php
                                    echo esc_attr(
                                        $route
                                    );
                                ?>"
                                class="regular-text"
                                type="text"
                                name="jfa_settings[slugs][<?php
                                    echo esc_attr(
                                        $route
                                    );
                                ?>]"
                                value="<?php
                                    echo esc_attr(
                                        $settings[
                                            'slugs'
                                        ][
                                            $route
                                        ]
                                    );
                                ?>"
                            >

                        </td>
                    </tr>

                <?php endforeach; ?>

            </table>

            <h2><?php
                esc_html_e(
                    'Content URLs',
                    'family-archive'
                );
            ?></h2>

            <p>
                URL bases for individual archive items.
                Keep these different from the overview routes above.
            </p>

            <table class="form-table" role="presentation">

                <?php
                foreach (
                    $content_slug_labels
                    as $type => $label
                ) :
                    ?>

                    <tr>
                        <th scope="row">

                            <label
                                for="jfa_content_slug_<?php
                                    echo esc_attr(
                                        $type
                                    );
                                ?>"
                            >
                                <?php
                                echo esc_html(
                                    $label
                                );
                                ?>
                            </label>

                        </th>

                        <td>

                            <input
                                id="jfa_content_slug_<?php
                                    echo esc_attr(
                                        $type
                                    );
                                ?>"
                                class="regular-text"
                                type="text"
                                name="jfa_settings[content_slugs][<?php
                                    echo esc_attr(
                                        $type
                                    );
                                ?>]"
                                value="<?php
                                    echo esc_attr(
                                        $settings[
                                            'content_slugs'
                                        ][
                                            $type
                                        ]
                                    );
                                ?>"
                            >

                        </td>
                    </tr>

                <?php endforeach; ?>

            </table>

            <?php submit_button(); ?>

        </form>

    </div>

    <?php
}
