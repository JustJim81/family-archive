<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * Registrera den privata sidan:
 *
 * /fotooversikt/
 */
function jfa_photo_overview_rewrite() {

    add_rewrite_rule(
        jfa_get_route_pattern( 'photos' ),
        'index.php?jfa_photo_overview=1',
        'top'
    );
}

add_action(
    'init',
    'jfa_photo_overview_rewrite'
);


/**
 * Query variable.
 */
function jfa_photo_overview_query_vars( $vars ) {

    $vars[] = 'jfa_photo_overview';

    return $vars;
}

add_filter(
    'query_vars',
    'jfa_photo_overview_query_vars'
);


/**
 * Är aktuell sida fotoöversikten?
 */
function jfa_is_photo_overview() {

    return (bool) get_query_var(
        'jfa_photo_overview'
    );
}


/**
 * Se till att WordPress inte behandlar den egna routen
 * som en 404-sida.
 */
function jfa_photo_overview_fix_query_status() {

    if ( ! jfa_is_photo_overview() ) {
        return;
    }

    global $wp_query;

    if ( $wp_query ) {

        $wp_query->is_404 = false;
        $wp_query->is_page = true;
    }

    status_header( 200 );
}

add_action(
    'template_redirect',
    'jfa_photo_overview_fix_query_status',
    0
);


/**
 * Dokumenttitel för fotoöversikten.
 */
function jfa_photo_overview_document_title(
    $title
) {

    if ( ! jfa_is_photo_overview() ) {
        return $title;
    }

    return __(
        'Photos',
        'family-archive'
    );
}

add_filter(
    'pre_get_document_title',
    'jfa_photo_overview_document_title'
);


/**
 * Skydda fotoöversikten.
 */
function jfa_protect_photo_overview() {

    if ( ! jfa_is_photo_overview() ) {
        return;
    }

    if ( jfa_user_can_view_private_archive() ) {
        return;
    }

    wp_safe_redirect(
        wp_login_url(
            jfa_get_route_url( 'photos' )
        )
    );

    exit;
}

add_action(
    'template_redirect',
    'jfa_protect_photo_overview',
    1
);


/**
 * Template.
 */
function jfa_photo_overview_template( $template ) {

    if ( ! jfa_is_photo_overview() ) {
        return $template;
    }

    $custom_template =
        dirname( __DIR__ )
        . '/templates/photo-overview.php';

    if ( file_exists( $custom_template ) ) {
        return $custom_template;
    }

    return $template;
}

add_filter(
    'template_include',
    'jfa_photo_overview_template'
);


/**
 * CSS.
 */
function jfa_enqueue_photo_overview_assets() {

    if ( ! jfa_is_photo_overview() ) {
        return;
    }

    $photo_overview_css_path =
        dirname( __DIR__ )
        . '/assets/css/photo-overview.css';

    wp_enqueue_style(
        'jfa-photo-overview',
        plugins_url(
            '../assets/css/photo-overview.css',
            __FILE__
        ),
        array(),
        file_exists( $photo_overview_css_path )
            ? (string) filemtime(
                $photo_overview_css_path
            )
            : JFA_VERSION
    );
}

add_action(
    'wp_enqueue_scripts',
    'jfa_enqueue_photo_overview_assets'
);


/**
 * Noindex.
 */
function jfa_photo_overview_robots( $robots ) {

    if ( jfa_is_photo_overview() ) {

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
    'jfa_photo_overview_robots'
);

/**
 * Filtervärden från URL.
 */
function jfa_photo_overview_filters() {

    return array(

        'search' => isset(
            $_GET['jfa_q']
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_GET['jfa_q']
                )
            )
            : '',

        'person' => isset(
            $_GET['jfa_person']
        )
            ? absint(
                $_GET['jfa_person']
            )
            : 0,

        'place' => isset(
            $_GET['jfa_place']
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_GET['jfa_place']
                )
            )
            : '',

        'date' => isset(
            $_GET['jfa_date']
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_GET['jfa_date']
                )
            )
            : '',
    );
}


/**
 * Bygg WP_Query.
 */
function jfa_photo_overview_query(
    $filters
) {

    $args = array(
        'post_type'      => 'jfa_photo',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    );

    if ( ! empty( $filters['search'] ) ) {

        $args['s'] =
            $filters['search'];
    }


    $meta_query = array();


    if (
        ! empty(
            $filters['person']
        )
    ) {

        $meta_query[] = array(
            'relation' => 'OR',

            array(
                'key'     => '_jfa_photo_people',
                'value'   =>
                    'i:'
                    . $filters['person']
                    . ';',
                'compare' => 'LIKE',
            ),

            array(
                'key'     => '_jfa_photo_related_people',
                'value'   =>
                    'i:'
                    . $filters['person']
                    . ';',
                'compare' => 'LIKE',
            ),
        );
    }


    if (
        $filters['place'] !== ''
    ) {

        $meta_query[] = array(
            'key'     => '_jfa_photo_place',
            'value'   => $filters['place'],
            'compare' => 'LIKE',
        );
    }


    if (
        $filters['date'] !== ''
    ) {

        $meta_query[] = array(
            'key'     => '_jfa_photo_date',
            'value'   => $filters['date'],
            'compare' => 'LIKE',
        );
    }


    if ( $meta_query ) {

        if ( count( $meta_query ) > 1 ) {
            $meta_query['relation'] = 'AND';
        }

        $args['meta_query'] =
            $meta_query;
    }


    return new WP_Query(
        $args
    );
}
