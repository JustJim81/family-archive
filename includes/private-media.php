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
 * Lös fysisk attachment-sökväg för outside-webroot.
 *
 * WordPress sparar normalt _wp_attached_file relativt den
 * upload-bas som var aktiv när filen laddades upp. När den
 * basen ligger utanför vanliga wp-content/uploads måste JFA
 * återkoppla den relativa nyckeln till aktuell storage-root.
 */
/**
 * Avgör om ett attachment ägs av ett privat JFA-objekt.
 *
 * Normalfallet är WordPress post_parent. Äldre personporträtt
 * kan däremot vara parentlösa attachments som ägs genom
 * _thumbnail_id på en JFA-post.
 *
 * Funktionen använder endast explicita JFA-relationer och
 * avgör inte privatitet utifrån filnamn eller katalognamn.
 */
function jfa_attachment_has_private_jfa_owner(
    $attachment_id
) {

    $attachment_id =
        absint(
            $attachment_id
        );


    if ( ! $attachment_id ) {
        return false;
    }


    $attachment =
        get_post(
            $attachment_id
        );


    if (
        ! $attachment
        || $attachment->post_type
            !== 'attachment'
    ) {
        return false;
    }


    $owner_types =
        array(
            'jfa_person',
            'jfa_photo',
            'jfa_archive',
            'jfa_album',
            'jfa_contribution',
        );


    $parent_id =
        absint(
            $attachment->post_parent
        );


    if (
        $parent_id
        && in_array(
            get_post_type(
                $parent_id
            ),
            $owner_types,
            true
        )
    ) {
        return true;
    }


    /*
     * Legacy/förväntat WordPress-fall:
     * featured image kan vara parentlös men ändå explicit
     * ägas av ett JFA-objekt genom _thumbnail_id.
     */
    global $wpdb;


    $thumbnail_owner_id =
        $wpdb->get_var(
            $wpdb->prepare(
                "SELECT pm.post_id
                 FROM {$wpdb->postmeta} pm
                 INNER JOIN {$wpdb->posts} p
                    ON p.ID = pm.post_id
                 WHERE pm.meta_key = '_thumbnail_id'
                   AND pm.meta_value = %s
                   AND p.post_type IN (
                       'jfa_person',
                       'jfa_photo',
                       'jfa_archive',
                       'jfa_album',
                       'jfa_contribution'
                   )
                 LIMIT 1",
                (string)
                $attachment_id
            )
        );


    return (
        absint(
            $thumbnail_owner_id
        )
        > 0
    );
}


function jfa_resolve_outside_webroot_attached_file(
    $file,
    $attachment_id
) {

    if (
        jfa_private_storage_strategy()
        !== 'outside_webroot'
    ) {
        return $file;
    }


    $attachment_id =
        absint(
            $attachment_id
        );


    if ( ! $attachment_id ) {
        return $file;
    }


    $attachment =
        get_post(
            $attachment_id
        );


    if (
        ! $attachment
        || $attachment->post_type
            !== 'attachment'
    ) {
        return $file;
    }


    if (
        ! jfa_attachment_has_private_jfa_owner(
            $attachment_id
        )
    ) {
        return $file;
    }


    $stored =
        get_post_meta(
            $attachment_id,
            '_wp_attached_file',
            true
        );


    $key =
        jfa_private_storage_normalize_attachment_key(
            $stored
        );


    if ( $key === '' ) {
        return $file;
    }


    $candidate =
        wp_normalize_path(
            trailingslashit(
                jfa_private_storage_root()
            )
            . $key
        );


    if (
        ! jfa_private_storage_path_is_within_root(
            $candidate
        )
    ) {
        return $file;
    }


    /*
     * Returnera outside-webroot-kandidaten när den finns.
     *
     * Under en kontrollerad migrering får en ännu ej kopierad
     * fil däremot falla tillbaka till WordPress ursprungliga
     * sökväg. Strategieskifte görs först efter att separat
     * verifiering har bekräftat att hela target-setet finns.
     */
    if (
        file_exists(
            $candidate
        )
    ) {
        return $candidate;
    }


    return $file;
}

add_filter(
    'get_attached_file',
    'jfa_resolve_outside_webroot_attached_file',
    10,
    2
);


/**
 * Samla alla fysiska filer som hör till ett attachment i
 * outside-webroot storage.
 *
 * WordPress kärna begränsar sin vanliga filradering till
 * wp_upload_dir()['basedir']. Det är avsiktligt otillräckligt
 * för JFA:s separata private-storage-root.
 *
 * Därför tar JFA själv ansvar för filer som:
 *
 * 1. tillhör ett privat JFA-attachment,
 * 2. faktiskt ligger inom aktiv private-storage-root,
 * 3. används av outside_webroot-strategin.
 *
 * Inga sökvägar utanför storage-root accepteras.
 *
 * @return string[]
 */
function jfa_outside_webroot_attachment_files(
    $attachment_id
) {

    $attachment_id =
        absint(
            $attachment_id
        );


    if (
        ! $attachment_id
        || jfa_private_storage_strategy()
            !== 'outside_webroot'
    ) {
        return array();
    }


    $attachment =
        get_post(
            $attachment_id
        );


    if (
        ! $attachment
        || $attachment->post_type
            !== 'attachment'
    ) {
        return array();
    }


    if (
        ! jfa_attachment_has_private_jfa_owner(
            $attachment_id
        )
    ) {
        return array();
    }


    $main_file =
        get_attached_file(
            $attachment_id
        );


    if (
        ! is_string(
            $main_file
        )
        || $main_file === ''
        || ! jfa_private_storage_path_is_within_root(
            $main_file
        )
    ) {
        return array();
    }


    $main_file =
        wp_normalize_path(
            $main_file
        );


    $directory =
        wp_normalize_path(
            dirname(
                $main_file
            )
        );


    $files =
        array(
            $main_file,
        );


    $metadata =
        wp_get_attachment_metadata(
            $attachment_id
        );


    if (
        is_array(
            $metadata
        )
    ) {

        if (
            ! empty(
                $metadata['original_image']
            )
        ) {

            $files[] =
                trailingslashit(
                    $directory
                )
                . basename(
                    (string)
                    $metadata[
                        'original_image'
                    ]
                );
        }


        if (
            ! empty(
                $metadata['sizes']
            )
            && is_array(
                $metadata['sizes']
            )
        ) {

            foreach (
                $metadata['sizes']
                as $size
            ) {

                if (
                    ! is_array(
                        $size
                    )
                    || empty(
                        $size['file']
                    )
                ) {
                    continue;
                }


                $files[] =
                    trailingslashit(
                        $directory
                    )
                    . basename(
                        (string)
                        $size['file']
                    );
            }
        }
    }


    $backup_sizes =
        get_post_meta(
            $attachment_id,
            '_wp_attachment_backup_sizes',
            true
        );


    if (
        is_array(
            $backup_sizes
        )
    ) {

        foreach (
            $backup_sizes
            as $backup
        ) {

            if (
                ! is_array(
                    $backup
                )
                || empty(
                    $backup['file']
                )
            ) {
                continue;
            }


            $files[] =
                trailingslashit(
                    $directory
                )
                . basename(
                    (string)
                    $backup['file']
                );
        }
    }


    $files =
        array_values(
            array_unique(
                array_filter(
                    array_map(
                        'wp_normalize_path',
                        $files
                    )
                )
            )
        );


    return array_values(
        array_filter(
            $files,
            static function ( $file ) {

                return (
                    jfa_private_storage_path_is_within_root(
                        $file
                    )
                );
            }
        )
    );
}


/**
 * Radera outside-webroot-filer innan WordPress tar bort
 * attachmentets metadata.
 *
 * WordPress kommer därefter själv försöka sin normala
 * cleanup. Att filerna redan är borta är ofarligt.
 */
function jfa_delete_outside_webroot_attachment_files(
    $attachment_id
) {

    if (
        jfa_private_storage_strategy()
        !== 'outside_webroot'
    ) {
        return;
    }


    $files =
        jfa_outside_webroot_attachment_files(
            $attachment_id
        );


    foreach (
        $files
        as $file
    ) {

        if (
            ! file_exists(
                $file
            )
            && ! is_link(
                $file
            )
        ) {
            continue;
        }


        /*
         * Kontrollera root igen om någon filter/hook hunnit
         * påverka omgivande tillstånd.
         */
        if (
            ! jfa_private_storage_path_is_within_root(
                $file
            )
        ) {
            continue;
        }


        wp_delete_file(
            $file
        );
    }
}

add_action(
    'delete_attachment',
    'jfa_delete_outside_webroot_attachment_files',
    5
);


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
