<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * URL till nedladdning av ett helt arkivobjekt.
 *
 * En ensam PDF levereras direkt som originalfil.
 * Flerfiliga dokument levereras via ZIP-routen.
 */
function jfa_archive_download_url( $archive_id ) {

    $archive_id = absint( $archive_id );

    if ( ! $archive_id ) {
        return '';
    }

    $single_pdf_attachment_id =
        jfa_get_archive_single_pdf_attachment_id(
            $archive_id
        );

    if ( $single_pdf_attachment_id ) {

        return jfa_private_media_url(
            $single_pdf_attachment_id,
            true,
            'full'
        );
    }

    return jfa_get_internal_route_url(
        'archive-download/'
        . $archive_id,
        array(
            'jfa_archive_download' => $archive_id,
        )
    );
}


/**
 * Rewrite-regel.
 */
function jfa_archive_download_rewrite() {

    $base =
        preg_quote(
            jfa_get_internal_route_base(),
            '#'
        );

    add_rewrite_rule(
        '^'
        . $base
        . '/archive-download/([0-9]+)/?$',
        'index.php?jfa_archive_download=$matches[1]',
        'top'
    );
}

add_action(
    'init',
    'jfa_archive_download_rewrite'
);


/**
 * Query variable.
 */
function jfa_archive_download_query_vars( $vars ) {

    $vars[] = 'jfa_archive_download';

    return $vars;
}

add_filter(
    'query_vars',
    'jfa_archive_download_query_vars'
);


/**
 * Leverera ensam PDF direkt och flerfiliga dokument som ZIP.
 */
function jfa_serve_archive_download() {

    $archive_id = absint(
        get_query_var(
            'jfa_archive_download'
        )
    );

    if ( ! $archive_id ) {
        return;
    }

    if ( ! jfa_user_can_view_private_archive() ) {

        status_header( 403 );
        nocache_headers();

        esc_html_e(
            'You do not have permission to download this document.',
            'family-archive'
        );
        exit;
    }

    if (
        get_post_type( $archive_id ) !== 'jfa_archive'
        || get_post_status( $archive_id ) !== 'publish'
    ) {

        status_header( 404 );
        nocache_headers();

        esc_html_e(
            'The archive item could not be found.',
            'family-archive'
        );
        exit;
    }

    /*
     * Nedladdningsrouten ska följa exakt samma review-skydd
     * som visning av ett enskilt arkivobjekt.
     *
     * Administratörer får fortfarande åtkomst via
     * jfa_user_can_view_reviewable_post().
     */
    if (
        ! jfa_user_can_view_reviewable_post(
            $archive_id
        )
    ) {

        /*
         * Returnera 404 så att ett dolt arkivobjekt
         * inte avslöjas för en vanlig användare.
         */
        status_header( 404 );
        nocache_headers();

        esc_html_e(
            'The archive item could not be found.',
            'family-archive'
        );
        exit;
    }

    $files =
        jfa_get_archive_files(
            $archive_id
        );

    if ( empty( $files ) ) {

        status_header( 404 );
        nocache_headers();

        esc_html_e(
            'The archive item does not contain any files.',
            'family-archive'
        );
        exit;
    }

    /*
     * Äldre eller manuellt konstruerade länkar till
     * /archive-download/<id> ska inte kunna tvinga en
     * ensam PDF genom ZIP-flödet.
     */
    $single_pdf_attachment_id =
        jfa_get_archive_single_pdf_attachment_id(
            $archive_id
        );

    if ( $single_pdf_attachment_id ) {

        $download_url =
            jfa_private_media_url(
                $single_pdf_attachment_id,
                true,
                'full'
            );

        nocache_headers();

        if (
            $download_url === ''
            || ! wp_safe_redirect(
                $download_url
            )
        ) {

            status_header( 404 );

            esc_html_e(
                'The archive item could not be found.',
                'family-archive'
            );
            exit;
        }

        exit;
    }

    if ( ! class_exists( 'ZipArchive' ) ) {

        status_header( 500 );
        nocache_headers();

        esc_html_e(
            'ZIP support is not available on the server.',
            'family-archive'
        );
        exit;
    }

if ( ! function_exists( 'wp_tempnam' ) ) {
    require_once ABSPATH . 'wp-admin/includes/file.php';
}
    $tmp_file = wp_tempnam(
        'jfa-archive-' . $archive_id . '.zip'
    );

    if ( ! $tmp_file ) {

        status_header( 500 );
        nocache_headers();

        esc_html_e(
            'Could not create a temporary ZIP file.',
            'family-archive'
        );
        exit;
    }

    $zip = new ZipArchive();

    $opened = $zip->open(
        $tmp_file,
        ZipArchive::CREATE
        | ZipArchive::OVERWRITE
    );

    if ( $opened !== true ) {

        @unlink( $tmp_file );

        status_header( 500 );
        nocache_headers();

        esc_html_e(
            'Could not create the ZIP file.',
            'family-archive'
        );
        exit;
    }

    $added = 0;

    foreach ( $files as $index => $attachment_id ) {

        $attachment_id = absint(
            $attachment_id
        );

        if ( ! $attachment_id ) {
            continue;
        }

        $attachment =
            get_post(
                $attachment_id
            );

        if (
            ! $attachment
            || $attachment->post_type !== 'attachment'
            || absint(
                $attachment->post_parent
            ) !== $archive_id
        ) {
            continue;
        }

        /*
         * Återanvänd den centrala privata
         * attachment-behörighetskontrollen.
         */
        if (
            ! jfa_user_can_access_private_attachment(
                $attachment_id
            )
        ) {
            continue;
        }

        $path = get_attached_file(
            $attachment_id
        );

        if (
            ! $path
            || ! is_file( $path )
            || ! is_readable( $path )
        ) {
            continue;
        }

        $filename = basename(
            $path
        );

        /*
         * Lägg till delnummer framför filnamnet.
         * Exempel:
         * 001-Lars-o-Karin-01-scaled.jpg
         */
        $archive_filename =
            str_pad(
                (string) ( $index + 1 ),
                3,
                '0',
                STR_PAD_LEFT
            )
            . '-'
            . $filename;

        if (
            $zip->addFile(
                $path,
                $archive_filename
            )
        ) {
            $added++;
        }
    }

    $zip->close();

    if ( $added === 0 ) {

        @unlink( $tmp_file );

        status_header( 404 );
        nocache_headers();

        esc_html_e(
            'No available files could be added to the ZIP archive.',
            'family-archive'
        );
        exit;
    }

    $title = get_the_title(
        $archive_id
    );

    $slug = sanitize_title(
        $title
            ? $title
            : 'archive-item-' . $archive_id
    );

    $download_name =
        $slug . '.zip';

    nocache_headers();

    header(
        'Content-Type: application/zip'
    );

    header(
        'Content-Disposition: attachment; filename="' .
        $download_name .
        '"'
    );

    header(
        'Content-Length: ' .
        filesize( $tmp_file )
    );

    readfile(
        $tmp_file
    );

    @unlink(
        $tmp_file
    );

    exit;
}

add_action(
    'template_redirect',
    'jfa_serve_archive_download',
    0
);
