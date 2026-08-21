<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * Registrera den virtuella privata sidan:
 *
 * /arkivoversikt/
 */
function jfa_archive_overview_rewrite() {

    add_rewrite_rule(
        jfa_get_route_pattern( 'documents' ),
        'index.php?jfa_archive_overview=1',
        'top'
    );
}

add_action(
    'init',
    'jfa_archive_overview_rewrite'
);


/**
 * Query variable för arkivöversikten.
 */
function jfa_archive_overview_query_vars( $vars ) {

    $vars[] = 'jfa_archive_overview';

    return $vars;
}

add_filter(
    'query_vars',
    'jfa_archive_overview_query_vars'
);


/**
 * Är aktuell request arkivöversikten?
 */
function jfa_is_archive_overview() {

    return (bool) get_query_var(
        'jfa_archive_overview'
    );
}


/**
 * Arkivöversikten är privat.
 */
function jfa_protect_archive_overview() {

    if ( ! jfa_is_archive_overview() ) {
        return;
    }

    if ( jfa_user_can_view_private_archive() ) {
        return;
    }

    $current_url = jfa_get_route_url( 'documents' );

    wp_safe_redirect(
        wp_login_url(
            $current_url
        )
    );

    exit;
}

add_action(
    'template_redirect',
    'jfa_protect_archive_overview',
    1
);


/**
 * Använd pluginets egen template.
 */
function jfa_archive_overview_template( $template ) {

    if ( ! jfa_is_archive_overview() ) {
        return $template;
    }

    $custom_template =
        dirname( __DIR__ )
        . '/templates/archive-overview.php';

    if ( file_exists( $custom_template ) ) {
        return $custom_template;
    }

    return $template;
}

add_filter(
    'template_include',
    'jfa_archive_overview_template'
);


/**
 * CSS.
 */
function jfa_enqueue_archive_overview_assets() {

    if ( ! jfa_is_archive_overview() ) {
        return;
    }

    $archive_overview_css_path =
        dirname( __DIR__ )
        . '/assets/css/archive-overview.css';

    wp_enqueue_style(
        'jfa-archive-overview',
        plugins_url(
            '../assets/css/archive-overview.css',
            __FILE__
        ),
        array(),
        file_exists( $archive_overview_css_path )
            ? (string) filemtime(
                $archive_overview_css_path
            )
            : JFA_VERSION
    );
}

add_action(
    'wp_enqueue_scripts',
    'jfa_enqueue_archive_overview_assets'
);


/**
 * Noindex som extra skydd.
 */
function jfa_archive_overview_robots( $robots ) {

    if ( jfa_is_archive_overview() ) {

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
    'jfa_archive_overview_robots'
);

/**
 * Hämta filtervärden från URL.
 */
function jfa_archive_overview_filters() {

    return array(
        'search' => isset( $_GET['jfa_q'] )
            ? sanitize_text_field(
                wp_unslash(
                    $_GET['jfa_q']
                )
            )
            : '',

        'document_type' => isset(
            $_GET['jfa_document_type']
        )
            ? absint(
                $_GET['jfa_document_type']
            )
            : 0,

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
    );
}


/**
 * Bygg WP_Query för arkivöversikten.
 */
function jfa_archive_overview_query(
    $filters
) {

    $args = array(
        'post_type'      => 'jfa_archive',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    );

    /*
     * Fritext söker i WordPress titel/innehåll.
     */
    if ( ! empty( $filters['search'] ) ) {
        $args['s'] =
            $filters['search'];
    }


    /*
     * Dokumenttyp.
     */
    if (
        ! empty(
            $filters['document_type']
        )
    ) {

        $args['tax_query'] = array(
            array(
                'taxonomy' => 'jfa_document_type',
                'field'    => 'term_id',
                'terms'    => array(
                    $filters['document_type'],
                ),
            ),
        );
    }


    /*
     * Metadatafilter.
     */
    $meta_query = array();

    if (
        ! empty(
            $filters['person']
        )
    ) {

        /*
         * _jfa_archive_people är en serialiserad
         * array av heltals-ID:n.
         */
        $meta_query[] = array(
            'key'     => '_jfa_archive_people',
            'value'   =>
                'i:'
                . $filters['person']
                . ';',
            'compare' => 'LIKE',
        );
    }

    if (
        $filters['place'] !== ''
    ) {

        $meta_query[] = array(
            'key'     => '_jfa_archive_place',
            'value'   => $filters['place'],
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


/**
 * Hämta en representativ fil för kortet.
 *
 * Vi väljer första attachment i dokumentföljden.
 */
function jfa_archive_overview_first_file(
    $archive_id
) {

    $files = get_post_meta(
        $archive_id,
        '_jfa_archive_files',
        true
    );

    if (
        ! is_array( $files )
        || empty( $files )
    ) {
        return 0;
    }

    foreach ( $files as $attachment_id ) {

        $attachment_id =
            absint(
                $attachment_id
            );

        if ( $attachment_id ) {
            return $attachment_id;
        }
    }

    return 0;
}
