<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * Tillåtna WordPress-bildstorlekar genom den privata routen.
 */
function jfa_private_media_allowed_sizes() {

    return array(
        'full',
        'thumbnail',
        'medium',
        'medium_large',
        'large',
    );
}


/**
 * Skapa skyddad URL till ett privat attachment.
 *
 * $size används endast för visning.
 * Vid download=true skickas originalfilen.
 */
function jfa_private_media_url(
    $attachment_id,
    $download = false,
    $size = 'full'
) {

    $attachment_id = absint(
        $attachment_id
    );

    if ( ! $attachment_id ) {
        return '';
    }

    $allowed_sizes =
        jfa_private_media_allowed_sizes();

    if (
        ! in_array(
            $size,
            $allowed_sizes,
            true
        )
    ) {
        $size = 'full';
    }

    $url = jfa_get_internal_route_url(
        'media/'
        . $attachment_id
        . '/'
        . $size,
        array(
            'jfa_media_id'   => $attachment_id,
            'jfa_media_size' => $size,
        )
    );

    if ( $download ) {
        $url = add_query_arg(
            'download',
            '1',
            $url
        );
    }

    return $url;
}


/**
 * Rewrite-regler för privat media.
 *
 * Både den gamla URL-formen:
 * /familjearkiv/media/122/
 *
 * och den nya:
 * /familjearkiv/media/122/thumbnail/
 *
 * stöds.
 */
function jfa_private_media_rewrite() {

    $base =
        preg_quote(
            jfa_get_internal_route_base(),
            '#'
        );

    add_rewrite_rule(
        '^'
        . $base
        . '/media/([0-9]+)/(thumbnail|medium|medium_large|large|full)/?$',
        'index.php?jfa_media_id=$matches[1]&jfa_media_size=$matches[2]',
        'top'
    );

    add_rewrite_rule(
        '^'
        . $base
        . '/media/([0-9]+)/?$',
        'index.php?jfa_media_id=$matches[1]&jfa_media_size=full',
        'top'
    );
}

add_action(
    'init',
    'jfa_private_media_rewrite'
);


/**
 * Query variables.
 */
function jfa_private_media_query_vars( $vars ) {

    $vars[] = 'jfa_media_id';
    $vars[] = 'jfa_media_size';

    return $vars;
}

add_filter(
    'query_vars',
    'jfa_private_media_query_vars'
);


/**
 * Kontrollera att en sökväg verkligen ligger
 * under jfa-private.
 */
function jfa_path_is_private( $path ) {

    if ( ! $path ) {
        return false;
    }

    $storage_root =
        jfa_private_storage_root();

    if ( $storage_root === '' ) {
        return false;
    }

    $private_root =
        trailingslashit(
            $storage_root
        );

    $real_path = realpath(
        $path
    );

    $real_root = realpath(
        $private_root
    );

    if (
        ! $real_path
        || ! $real_root
    ) {
        return false;
    }

    $real_root =
        trailingslashit(
            $real_root
        );

    return strpos(
        $real_path,
        $real_root
    ) === 0;
}


/**
 * Kontrollera om attachmentets huvudfil är privat.
 */
function jfa_attachment_is_private(
    $attachment_id
) {

    $path = get_attached_file(
        $attachment_id
    );

    return jfa_path_is_private(
        $path
    );
}


/**
 * Kontrollera om aktuell användare får läsa
 * ett specifikt privat attachment.
 *
 * Grundprincip:
 *
 * - Administratör får alltid läsa privata JFA-filer.
 * - Vanlig familjemedlem måste ha JFA-behörighet.
 * - Filen måste höra till ett känt, publicerat JFA-objekt.
 * - Foto/arkiv under granskning eller dolt nekas.
 * - Opublicerade personer nekas.
 * - Pending bidrag, orphan attachments och okända parents nekas.
 *
 * Default deny.
 */
function jfa_user_can_access_private_attachment(
    $attachment_id
) {

    $attachment_id =
        absint(
            $attachment_id
        );

    if (
        ! $attachment_id
        || ! jfa_attachment_is_private(
            $attachment_id
        )
    ) {
        return false;
    }


    /*
     * Administratörer behöver kunna se även material
     * som är under granskning eller ännu inte publicerat.
     */
    if (
        jfa_current_user_can_access_admin()
    ) {
        return true;
    }


    if (
        ! jfa_user_can_view_private_archive()
    ) {
        return false;
    }


    $attachment =
        get_post(
            $attachment_id
        );

    if (
        ! $attachment
        || $attachment->post_type !== 'attachment'
    ) {
        return false;
    }


    $parent_id =
        absint(
            $attachment->post_parent
        );

    if ( ! $parent_id ) {
        return false;
    }


    $parent_type =
        get_post_type(
            $parent_id
        );

    $parent_status =
        get_post_status(
            $parent_id
        );


    /*
     * Vanliga familjemedlemmar får aldrig läsa filer
     * från draft, private, trash eller andra opublicerade
     * JFA-objekt.
     */
    if ( $parent_status !== 'publish' ) {
        return false;
    }


    switch ( $parent_type ) {

        /*
         * Personporträtt.
         */
        case 'jfa_person':

            if (
                ! function_exists(
                    'jfa_is_person_profile_published'
                )
                || ! jfa_is_person_profile_published(
                    $parent_id
                )
            ) {
                return false;
            }

            return true;


        /*
         * Vanliga fotografier.
         */
        case 'jfa_photo':

            if (
                ! function_exists(
                    'jfa_user_can_view_reviewable_post'
                )
                || ! jfa_user_can_view_reviewable_post(
                    $parent_id
                )
            ) {
                return false;
            }

            return true;


        /*
         * Arkivmaterial.
         */
        case 'jfa_archive':

            if (
                ! function_exists(
                    'jfa_user_can_view_reviewable_post'
                )
                || ! jfa_user_can_view_reviewable_post(
                    $parent_id
                )
            ) {
                return false;
            }

            return true;


        /*
         * Fotoalbum är privata men har inget separat
         * review-flöde i nuvarande version.
         */
        case 'jfa_album':
            return true;


        /*
         * jfa_contribution och alla andra typer
         * nekas uttryckligen genom default deny.
         */
        default:
            return false;
    }
}


/**
 * Hämta rätt fil på disken för önskad bildstorlek.
 *
 * Om storleken saknas faller vi tillbaka till huvudfilen.
 */
function jfa_private_media_file(
    $attachment_id,
    $size = 'full'
) {

    $attachment_id = absint(
        $attachment_id
    );

    if ( ! $attachment_id ) {
        return false;
    }

    $main_file = get_attached_file(
        $attachment_id
    );

    if (
        ! $main_file
        || ! jfa_path_is_private(
            $main_file
        )
    ) {
        return false;
    }

    if ( $size === 'full' ) {
        return $main_file;
    }

    $metadata =
        wp_get_attachment_metadata(
            $attachment_id
        );

    if (
        ! is_array( $metadata )
        || empty(
            $metadata['sizes'][ $size ]['file']
        )
    ) {
        return $main_file;
    }

    $size_file =
        trailingslashit(
            dirname( $main_file )
        )
        . $metadata['sizes'][ $size ]['file'];

    if (
        is_file( $size_file )
        && jfa_path_is_private(
            $size_file
        )
    ) {
        return $size_file;
    }

    return $main_file;
}


/**
 * Hämta verklig originalbild för nedladdning när
 * WordPress har skapat en "-scaled"-version.
 *
 * Om original_image saknas används attachmentets huvudfil.
 */
function jfa_private_media_original_file(
    $attachment_id
) {

    $main_file = get_attached_file(
        $attachment_id
    );

    if (
        ! $main_file
        || ! jfa_path_is_private(
            $main_file
        )
    ) {
        return false;
    }

    $metadata =
        wp_get_attachment_metadata(
            $attachment_id
        );

    if (
        is_array( $metadata )
        && ! empty(
            $metadata['original_image']
        )
    ) {

        $original_file =
            trailingslashit(
                dirname( $main_file )
            )
            . basename(
                $metadata['original_image']
            );

        if (
            is_file( $original_file )
            && jfa_path_is_private(
                $original_file
            )
        ) {
            return $original_file;
        }
    }

    return $main_file;
}


/**
 * Leverera privat media först efter
 * behörighetskontroll.
 */
function jfa_serve_private_media() {

    $attachment_id = absint(
        get_query_var(
            'jfa_media_id'
        )
    );

    if ( ! $attachment_id ) {
        return;
    }

    if ( ! jfa_user_can_view_private_archive() ) {

        status_header( 403 );
        nocache_headers();

        esc_html_e(
            'You do not have permission to access this file.',
            'family-archive'
        );
        exit;
    }

    if (
        ! jfa_user_can_access_private_attachment(
            $attachment_id
        )
    ) {

        /*
         * Använd 404 här även när filen finns.
         *
         * En vanlig användare ska inte kunna avgöra
         * om ett nekat attachment-ID motsvarar en
         * verklig privat fil.
         */
        status_header( 404 );
        nocache_headers();

        esc_html_e(
            'The file could not be found.',
            'family-archive'
        );
        exit;
    }

    $download =
        isset( $_GET['download'] )
        && $_GET['download'] === '1';

    if ( $download ) {

        /*
         * Vid nedladdning försöker vi lämna ut
         * det verkliga ursprungliga exemplaret.
         */
        $path =
            jfa_private_media_original_file(
                $attachment_id
            );

    } else {

        $size = sanitize_key(
            get_query_var(
                'jfa_media_size'
            )
        );

        $allowed_sizes =
            jfa_private_media_allowed_sizes();

        if (
            ! in_array(
                $size,
                $allowed_sizes,
                true
            )
        ) {
            $size = 'full';
        }

        $path =
            jfa_private_media_file(
                $attachment_id,
                $size
            );
    }

    if (
        ! $path
        || ! is_file( $path )
        || ! is_readable( $path )
    ) {

        status_header( 404 );
        nocache_headers();

        esc_html_e(
            'The file could not be found.',
            'family-archive'
        );
        exit;
    }

    /*
     * MIME-typen för thumbnail-filen är normalt
     * densamma som attachmentets MIME-typ.
     */
    $mime =
        get_post_mime_type(
            $attachment_id
        );

    if ( ! $mime ) {
        $mime =
            'application/octet-stream';
    }

    $filename = basename(
        $path
    );

    nocache_headers();

    header(
        'Content-Type: ' . $mime
    );

    header(
        'Content-Length: '
        . filesize( $path )
    );

    if ( $download ) {

        header(
            'Content-Disposition: attachment; filename="'
            . rawurlencode(
                $filename
            )
            . '"'
        );

    } else {

        header(
            'Content-Disposition: inline; filename="'
            . rawurlencode(
                $filename
            )
            . '"'
        );
    }

    readfile(
        $path
    );

    exit;
}

add_action(
    'template_redirect',
    'jfa_serve_private_media',
    0
);
