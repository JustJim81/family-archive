<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * Privat personöversikt:
 *
 * /personoversikt/
 */
function jfa_person_overview_rewrite() {

    add_rewrite_rule(
        jfa_get_route_pattern( 'people' ),
        'index.php?jfa_person_overview=1',
        'top'
    );
}

add_action(
    'init',
    'jfa_person_overview_rewrite'
);


/**
 * Query variable.
 */
function jfa_person_overview_query_vars( $vars ) {

    $vars[] = 'jfa_person_overview';

    return $vars;
}

add_filter(
    'query_vars',
    'jfa_person_overview_query_vars'
);


/**
 * Är aktuell sida personöversikten?
 */
function jfa_is_person_overview() {

    return (bool) get_query_var(
        'jfa_person_overview'
    );
}


/**
 * Skydda översikten.
 */
function jfa_protect_person_overview() {

    if ( ! jfa_is_person_overview() ) {
        return;
    }

    if ( jfa_user_can_view_private_archive() ) {
        return;
    }

    wp_safe_redirect(
        wp_login_url(
            jfa_get_route_url( 'people' )
        )
    );

    exit;
}

add_action(
    'template_redirect',
    'jfa_protect_person_overview',
    1
);


/**
 * Template.
 */
function jfa_person_overview_template( $template ) {

    if ( ! jfa_is_person_overview() ) {
        return $template;
    }

    $custom_template =
        dirname( __DIR__ )
        . '/templates/person-overview.php';

    if ( file_exists( $custom_template ) ) {
        return $custom_template;
    }

    return $template;
}

add_filter(
    'template_include',
    'jfa_person_overview_template'
);


/**
 * CSS.
 */
function jfa_enqueue_person_overview_assets() {

    if ( ! jfa_is_person_overview() ) {
        return;
    }

    $person_overview_css_path =
        dirname( __DIR__ )
        . '/assets/css/person-overview.css';

    wp_enqueue_style(
        'jfa-person-overview',
        plugins_url(
            '../assets/css/person-overview.css',
            __FILE__
        ),
        array(),
        file_exists( $person_overview_css_path )
            ? (string) filemtime(
                $person_overview_css_path
            )
            : JFA_VERSION
    );
}

add_action(
    'wp_enqueue_scripts',
    'jfa_enqueue_person_overview_assets'
);


/**
 * Noindex.
 */
function jfa_person_overview_robots( $robots ) {

    if ( jfa_is_person_overview() ) {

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
    'jfa_person_overview_robots'
);

/**
 * Hämta sökning.
 */
function jfa_person_overview_search() {

    return isset( $_GET['jfa_q'] )
        ? sanitize_text_field(
            wp_unslash(
                $_GET['jfa_q']
            )
        )
        : '';
}


/**
 * Hämta personer.
 */
function jfa_person_overview_query(
    $search = ''
) {

    $args = array(
        'post_type'      => 'jfa_person',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    );

    if ( $search !== '' ) {
        $args['s'] = $search;
    }

    return new WP_Query(
        $args
    );
}
