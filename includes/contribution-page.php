<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * BIDRA MED MATERIAL - FRONTENDSIDA
 * =========================================================
 */


/**
 * Rewrite:
 *
 * /bidra-med-material/
 */
function jfa_contribution_rewrite() {

    add_rewrite_rule(
        jfa_get_route_pattern( 'contribute' ),
        'index.php?jfa_contribution_page=1',
        'top'
    );
}

add_action(
    'init',
    'jfa_contribution_rewrite'
);


/**
 * Query variable.
 */
function jfa_contribution_query_vars( $vars ) {

    $vars[] = 'jfa_contribution_page';

    return $vars;
}

add_filter(
    'query_vars',
    'jfa_contribution_query_vars'
);


/**
 * Är aktuell sida Bidra med material?
 */
function jfa_is_contribution_page() {

    return (bool) get_query_var(
        'jfa_contribution_page'
    );
}


/**
 * Sidan är privat.
 */
function jfa_protect_contribution_page() {

    if ( ! jfa_is_contribution_page() ) {
        return;
    }

    if (
        jfa_user_can_view_private_archive()
        && jfa_current_user_can_contribute()
    ) {
        return;
    }

    wp_safe_redirect(
        jfa_get_route_url( 'archive' )
    );

    exit;
}

add_action(
    'template_redirect',
    'jfa_protect_contribution_page',
    2
);


/**
 * Template.
 */
function jfa_contribution_template( $template ) {

    if ( ! jfa_is_contribution_page() ) {
        return $template;
    }

    $custom_template =
        dirname( __DIR__ )
        . '/templates/contribution.php';

    if ( file_exists( $custom_template ) ) {
        return $custom_template;
    }

    return $template;
}

add_filter(
    'template_include',
    'jfa_contribution_template'
);
