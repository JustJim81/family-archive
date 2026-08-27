<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * PRIVAT LAGRING
 * =========================================================
 *
 * Central abstraktion för var JFA:s privata filer lagras.
 *
 * Första implementationen använder fortfarande den befintliga
 * katalogen under WordPress uploads. Övrig kod ska däremot inte
 * behöva känna till den fysiska sökvägen.
 */


/**
 * Relativ rot under WordPress uploads.
 *
 * Inledande snedstreck behövs när värdet används av upload_dir.
 */
function jfa_private_storage_relative_root() {

    $provider =
        jfa_get_private_storage_provider();


    return $provider->get_relative_root();
}


/**
 * Absolut sökväg till den privata lagringsroten.
 */
function jfa_private_storage_root() {

    $provider =
        jfa_get_private_storage_provider();


    return $provider->get_root();
}


/**
 * Publik URL-bas som motsvarar lagringsroten.
 *
 * Den används endast för att testa om webbservern verkligen
 * blockerar direkt åtkomst. JFA-frontend ska fortsatt använda
 * den skyddade privata media-routen.
 */
function jfa_private_storage_url_base() {

    $provider =
        jfa_get_private_storage_provider();


    return $provider->get_url_base();
}


/**
 * Aktiv lagringsstrategi.
 *
 * Detta är avsiktligt en egen funktion så att vi senare kan
 * införa exempelvis lagring utanför webbroten utan att övrig
 * JFA-kod behöver skrivas om.
 */
function jfa_private_storage_strategy() {

    /*
     * Server-/containerkonfiguration får ange strategin
     * innan WordPress laddar pluginet.
     *
     * Det är särskilt viktigt för outside_webroot eftersom
     * storage-provider kan behöva väljas redan under init.
     *
     * Om konstanten inte finns används den persistenta
     * WordPress-optionen precis som tidigare.
     */
    $configured_strategy =
        defined(
            'JFA_PRIVATE_STORAGE_STRATEGY'
        )
            ? constant(
                'JFA_PRIVATE_STORAGE_STRATEGY'
            )
            : get_option(
                'jfa_private_storage_strategy',
                'protected_uploads'
            );


    $strategy =
        sanitize_key(
            (string)
            $configured_strategy
        );

    $allowed =
        array(
            'protected_uploads',
            'outside_webroot',
        );

    if (
        ! in_array(
            $strategy,
            $allowed,
            true
        )
    ) {
        return 'protected_uploads';
    }

    return $strategy;
}



/**
 * Hämta aktiv storage-provider.
 *
 * Providern väljs utifrån aktiv lagringsstrategi.
 */
function jfa_get_private_storage_provider() {

    static $provider = null;


    if ( $provider !== null ) {
        return $provider;
    }


    switch (
        jfa_private_storage_strategy()
    ) {

        case 'protected_uploads':

            $provider =
                new JFA_Protected_Uploads_Storage();

            break;


        case 'outside_webroot':

            $provider =
                new JFA_Outside_Webroot_Storage();

            break;


        default:

            $provider =
                new JFA_Protected_Uploads_Storage();

            break;
    }


    return $provider;
}


/**
 * Beskrivning av aktiv lagringsstrategi.
 *
 * Används i adminstatus och onboarding.
 */

/**
 * Är en sökväg absolut?
 */
function jfa_private_storage_path_is_absolute(
    $path
) {

    $path =
        wp_normalize_path(
            trim(
                (string) $path
            )
        );


    if ( $path === '' ) {
        return false;
    }


    return (
        strpos(
            $path,
            '/'
        ) === 0
        || preg_match(
            '#^[A-Za-z]:/#',
            $path
        ) === 1
    );
}


/**
 * Normalisera en befintlig sökväg så långt det är möjligt.
 */
function jfa_private_storage_canonical_path(
    $path
) {

    $path =
        wp_normalize_path(
            trim(
                (string) $path
            )
        );


    if ( $path === '' ) {
        return '';
    }


    /*
     * Normalisera sökvägen lexikalt innan realpath används.
     *
     * realpath() returnerar false för en fil som ännu inte
     * finns. Utan denna normalisering kan exempelvis
     *
     * /root/storage/../escape.txt
     *
     * annars fortfarande se ut som om den ligger under
     * storage-rooten vid en enkel prefixkontroll.
     */
    $prefix =
        '';

    $remainder =
        $path;


    if (
        preg_match(
            '#^[A-Za-z]:/#',
            $path
        ) === 1
    ) {

        $prefix =
            substr(
                $path,
                0,
                2
            )
            . '/';

        $remainder =
            substr(
                $path,
                3
            );

    } elseif (
        strpos(
            $path,
            '//'
        ) === 0
    ) {

        /*
         * UNC-sökväg efter wp_normalize_path().
         */
        $prefix =
            '//';

        $remainder =
            ltrim(
                $path,
                '/'
            );

    } elseif (
        strpos(
            $path,
            '/'
        ) === 0
    ) {

        $prefix =
            '/';

        $remainder =
            ltrim(
                $path,
                '/'
            );
    }


    $parts =
        array();


    foreach (
        explode(
            '/',
            $remainder
        )
        as $part
    ) {

        if (
            $part === ''
            || $part === '.'
        ) {
            continue;
        }


        if ( $part === '..' ) {

            if (
                $parts
                && end(
                    $parts
                ) !== '..'
            ) {

                array_pop(
                    $parts
                );

                continue;
            }


            /*
             * En absolut sökväg får aldrig traversera
             * ovanför sitt filesystem-root.
             */
            if ( $prefix !== '' ) {
                return '';
            }


            $parts[] =
                '..';

            continue;
        }


        $parts[] =
            $part;
    }


    if ( $prefix !== '' ) {

        $path =
            $prefix
            . implode(
                '/',
                $parts
            );

    } else {

        $path =
            implode(
                '/',
                $parts
            );
    }


    if ( $path === '' ) {
        return '';
    }


    /*
     * Om hela sökvägen redan finns kan realpath lösa
     * samtliga symlänkar direkt.
     */
    $real =
        realpath(
            $path
        );


    if ( $real !== false ) {

        return wp_normalize_path(
            $real
        );
    }


    /*
     * För en ännu icke-existerande slutfil går vi upp till
     * den djupaste existerande föräldern. realpath() på den
     * föräldern löser eventuella symlänkar innan den
     * återstående relativa delen läggs tillbaka.
     *
     * Därmed kan exempelvis:
     *
     * /storage/link-to-outside/new.jpg
     *
     * inte passera rootkontrollen bara för att new.jpg ännu
     * inte finns.
     */
    if (
        ! jfa_private_storage_path_is_absolute(
            $path
        )
    ) {

        return $path;
    }


    $tail =
        array();

    $probe =
        $path;


    while (
        $probe !== ''
        && ! file_exists(
            $probe
        )
        && ! is_link(
            $probe
        )
    ) {

        $name =
            basename(
                $probe
            );

        $parent =
            wp_normalize_path(
                dirname(
                    $probe
                )
            );


        if (
            $name === ''
            || $name === '.'
            || $name === '..'
            || $parent === ''
            || $parent === $probe
        ) {
            break;
        }


        array_unshift(
            $tail,
            $name
        );

        $probe =
            $parent;
    }


    $real =
        realpath(
            $probe
        );


    /*
     * En absolut sökväg vars existerande förälder inte kan
     * canonicaliseras hanteras fail-closed.
     */
    if ( $real === false ) {
        return '';
    }


    $real =
        wp_normalize_path(
            $real
        );


    if ( ! $tail ) {
        return $real;
    }


    $candidate =
        trailingslashit(
            $real
        )
        . implode(
            '/',
            $tail
        );


    /*
     * Den återstående delen innehåller inte längre några
     * symlänkar eftersom probe var den djupaste
     * existerande sökvägen. Normalisera ändå separatorer
     * och avslutande slash konsekvent.
     */
    return untrailingslashit(
        wp_normalize_path(
            $candidate
        )
    );
}


/**
 * Ligger sökvägen utanför kända webbrot-kataloger?
 *
 * Kontrollerar både WordPress ABSPATH och den document root
 * som webbservern rapporterar när sådan finns.
 */
function jfa_private_storage_root_is_outside_webroot(
    $root = null
) {

    if ( $root === null ) {

        $root =
            jfa_private_storage_root();
    }


    $root =
        jfa_private_storage_canonical_path(
            $root
        );


    if (
        $root === ''
        || ! jfa_private_storage_path_is_absolute(
            $root
        )
    ) {
        return false;
    }


    $web_roots =
        array(
            ABSPATH,
            WP_CONTENT_DIR,
        );


    if (
        isset(
            $_SERVER['DOCUMENT_ROOT']
        )
        && trim(
            (string)
            $_SERVER['DOCUMENT_ROOT']
        ) !== ''
    ) {

        $web_roots[] =
            (string)
            $_SERVER['DOCUMENT_ROOT'];
    }


    foreach (
        $web_roots
        as $web_root
    ) {

        $web_root =
            jfa_private_storage_canonical_path(
                $web_root
            );


        if ( $web_root === '' ) {
            continue;
        }


        /*
         * Windows-filsystem är normalt case-insensitive.
         */
        $root_compare =
            DIRECTORY_SEPARATOR === '\\'
                ? strtolower(
                    $root
                )
                : $root;

        $web_compare =
            DIRECTORY_SEPARATOR === '\\'
                ? strtolower(
                    $web_root
                )
                : $web_root;


        /*
         * Storage-root får varken:
         *
         * - vara samma katalog som webbroten,
         * - ligga UNDER webbroten,
         * - eller vara en FÖRÄLDER till webbroten.
         *
         * Det sista villkoret gör exempelvis /var/www,
         * /var och / ogiltiga när ABSPATH är
         * /var/www/html.
         */
        if (
            $root_compare === $web_compare
            || strpos(
                trailingslashit(
                    $root_compare
                ),
                trailingslashit(
                    $web_compare
                )
            ) === 0
            || strpos(
                trailingslashit(
                    $web_compare
                ),
                trailingslashit(
                    $root_compare
                )
            ) === 0
        ) {
            return false;
        }
    }


    return true;
}


/**
 * Ligger en filväg inom den aktiva privata lagringsroten?
 *
 * Detta är en lexikal kontroll och används även innan en
 * nyuppladdad fil hunnit få ett realpath-värde.
 */
function jfa_private_storage_path_is_within_root(
    $path
) {

    $root =
        jfa_private_storage_canonical_path(
            jfa_private_storage_root()
        );


    $path =
        jfa_private_storage_canonical_path(
            $path
        );


    if (
        $root === ''
        || $path === ''
        || ! jfa_private_storage_path_is_absolute(
            $root
        )
        || ! jfa_private_storage_path_is_absolute(
            $path
        )
    ) {
        return false;
    }


    $root_compare =
        DIRECTORY_SEPARATOR === '\\'
            ? strtolower(
                $root
            )
            : $root;

    $path_compare =
        DIRECTORY_SEPARATOR === '\\'
            ? strtolower(
                $path
            )
            : $path;


    return (
        $path_compare === $root_compare
        || strpos(
            trailingslashit(
                $path_compare
            ),
            trailingslashit(
                $root_compare
            )
        ) === 0
    );
}


/**
 * Normalisera WordPress _wp_attached_file till en sökvägsnyckel
 * relativt JFA:s privata storage-root.
 *
 * Historiska protected_uploads-attachments har metadata som:
 *
 *   jfa-private/fotografier/example.jpg
 *
 * Outside-webroot-attachments använder i stället:
 *
 *   fotografier/example.jpg
 *
 * Båda formerna ska därför lösas mot samma privata storage-root.
 *
 * Absoluta sökvägar, traversal och okända toppkataloger nekas.
 */
function jfa_private_storage_normalize_attachment_key(
    $stored
) {

    $stored =
        wp_normalize_path(
            trim(
                (string) $stored
            )
        );


    if ( $stored === '' ) {
        return '';
    }


    /*
     * Attachment-meta ska vara relativ. Acceptera inte
     * Unix- eller Windows-absoluta sökvägar.
     */
    if (
        strpos(
            $stored,
            '/'
        ) === 0
        || preg_match(
            '#^[A-Za-z]:/#',
            $stored
        ) === 1
    ) {
        return '';
    }


    $stored =
        ltrim(
            $stored,
            '/'
        );


    /*
     * Legacy protected_uploads-prefix.
     */
    if (
        strpos(
            $stored,
            'jfa-private/'
        ) === 0
    ) {

        $stored =
            substr(
                $stored,
                strlen(
                    'jfa-private/'
                )
            );
    }


    $stored =
        ltrim(
            wp_normalize_path(
                $stored
            ),
            '/'
        );


    if ( $stored === '' ) {
        return '';
    }


    $parts =
        explode(
            '/',
            $stored
        );


    if (
        in_array(
            '..',
            $parts,
            true
        )
        || in_array(
            '.',
            $parts,
            true
        )
    ) {
        return '';
    }


    $top =
        sanitize_key(
            (string)
            $parts[0]
        );


    if (
        ! in_array(
            $top,
            array(
                'personer',
                'fotografier',
                'arkiv',
                'fotoalbum',
                'inskickat',
            ),
            true
        )
    ) {
        return '';
    }


    return implode(
        '/',
        $parts
    );
}


/**
 * Relativ upload-subdir för ett privat materialslag.
 *
 * Protected uploads måste behålla den historiska
 * /jfa-private-prefixen. Outside-webroot har redan
 * privat lagringsrot och behöver därför bara materialmappen.
 */
function jfa_private_storage_upload_subdir(
    $directory
) {

    $directory =
        sanitize_key(
            (string)
            $directory
        );


    $allowed =
        array(
            'personer',
            'fotografier',
            'arkiv',
            'fotoalbum',
            'inskickat',
        );


    if (
        ! in_array(
            $directory,
            $allowed,
            true
        )
    ) {
        return '';
    }


    if (
        jfa_private_storage_strategy()
        === 'protected_uploads'
    ) {

        return '/jfa-private/'
            . $directory;
    }


    return '/'
        . $directory;
}


function jfa_private_storage_description() {

    $provider =
        jfa_get_private_storage_provider();


    return $provider->get_description();
}


/**
 * Kräver strategin att webbservern blockerar direktåtkomst?
 *
 * En framtida outside_webroot-strategi behöver inte detta.
 */
function jfa_private_storage_requires_http_protection() {

    return (
        jfa_private_storage_strategy()
        === 'protected_uploads'
    );
}


/**
 * Kontrollera om aktuell strategi har verifierat
 * blockering av direkt webbåtkomst.
 */
function jfa_private_storage_has_direct_access_block() {

    if (
        ! jfa_private_storage_requires_http_protection()
    ) {

        return jfa_private_storage_root_is_outside_webroot()
            ? true
            : null;
    }


    if (
        ! function_exists(
            'jfa_get_private_upload_protection_status'
        )
    ) {
        return null;
    }

    $status =
        jfa_get_private_upload_protection_status();

    if (
        empty(
            $status['status']
        )
    ) {
        return null;
    }

    if (
        $status['status'] === 'protected'
    ) {
        return true;
    }

    if (
        $status['status'] === 'exposed'
    ) {
        return false;
    }

    return null;
}


/**
 * Samlad information om privat lagring.
 *
 * Detta är det framtida API:t för adminstatus,
 * onboarding och diagnostik.
 */
function jfa_private_storage_capabilities() {

    return array(
        'strategy' =>
            jfa_private_storage_strategy(),

        'provider' =>
            jfa_get_private_storage_provider()->get_id(),

        'description' =>
            jfa_private_storage_description(),

        'root' =>
            jfa_private_storage_root(),

        'writable' =>
            jfa_private_storage_is_writable(),

        'outside_webroot' =>
            jfa_private_storage_root_is_outside_webroot(),

        'requires_http_protection' =>
            jfa_private_storage_requires_http_protection(),

        'direct_access_blocked' =>
            jfa_private_storage_has_direct_access_block(),
    );
}


/**
 * Kan WordPress-processen skriva till den privata lagringsroten?
 */
function jfa_private_storage_is_writable() {

    $root =
        jfa_private_storage_root();

    return (
        $root !== ''
        && is_dir( $root )
        && is_writable( $root )
    );
}
