<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * FOTOALBUMÖVERSIKT
 * =========================================================
 *
 * Privat översikt:
 *
 * /fotoalbum/
 */


/**
 * Rewrite.
 */
function jfa_album_overview_rewrite() {

    add_rewrite_rule(
        jfa_get_route_pattern( 'albums' ),
        'index.php?jfa_album_overview=1',
        'top'
    );
}

add_action(
    'init',
    'jfa_album_overview_rewrite'
);


/**
 * Query variable.
 */
function jfa_album_overview_query_vars( $vars ) {

    $vars[] = 'jfa_album_overview';

    return $vars;
}

add_filter(
    'query_vars',
    'jfa_album_overview_query_vars'
);


/**
 * Är aktuell request albumöversikten?
 */
function jfa_is_album_overview() {

    return (bool) get_query_var(
        'jfa_album_overview'
    );
}


/**
 * Skydda sidan.
 */
function jfa_protect_album_overview() {

    if ( ! jfa_is_album_overview() ) {
        return;
    }

    if (
        jfa_user_can_view_private_archive()
    ) {
        return;
    }

    wp_safe_redirect(
        wp_login_url(
            jfa_get_route_url( 'albums' )
        )
    );

    exit;
}

add_action(
    'template_redirect',
    'jfa_protect_album_overview',
    1
);


/**
 * Template.
 */
function jfa_album_overview_template(
    $template
) {

    if (
        ! jfa_is_album_overview()
    ) {
        return $template;
    }

    $custom_template =
        dirname( __DIR__ )
        . '/templates/album-overview.php';

    if (
        file_exists(
            $custom_template
        )
    ) {
        return $custom_template;
    }

    return $template;
}

add_filter(
    'template_include',
    'jfa_album_overview_template'
);


/**
 * CSS.
 */
function jfa_enqueue_album_overview_assets() {

    if (
        ! jfa_is_album_overview()
    ) {
        return;
    }

    $album_overview_css_path =
        dirname( __DIR__ )
        . '/assets/css/album-overview.css';

    wp_enqueue_style(
        'jfa-album-overview',
        plugins_url(
            '../assets/css/album-overview.css',
            __FILE__
        ),
        array(),
        file_exists( $album_overview_css_path )
            ? (string) filemtime(
                $album_overview_css_path
            )
            : JFA_VERSION
    );
}

add_action(
    'wp_enqueue_scripts',
    'jfa_enqueue_album_overview_assets'
);


/**
 * Noindex.
 */
function jfa_album_overview_robots(
    $robots
) {

    if (
        jfa_is_album_overview()
    ) {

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
    'jfa_album_overview_robots'
);
