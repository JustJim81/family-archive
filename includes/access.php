<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * JFA-innehåll som kräver inloggning.
 */
function jfa_private_post_types() {

    return array(
        'jfa_person',
        'jfa_photo',
        'jfa_archive',
        'jfa_album',
    );
}


/**
 * Kontrollera om aktuell besökare får använda familjearkivet.
 *
 * Just nu räcker det att vara inloggad.
 * Senare kan vi ersätta detta med särskilda roller/capabilities.
 */
function jfa_user_can_view_private_archive() {

    if ( ! is_user_logged_in() ) {
        return false;
    }

    /*
     * JFA-administratörer har alltid tillgång.
     */
    if (
        jfa_current_user_can_access_admin()
    ) {
        return true;
    }

    /*
     * Vanliga familjemedlemmar använder JFA:s egen
     * visningsrättighet i stället för en WordPress-standardroll.
     */
    $user = wp_get_current_user();

    if (
        ! current_user_can(
            'jfa_view_archive'
        )
    ) {
        return false;
    }

    /*
     * Ett familjekonto kan inaktiveras utan att raderas.
     * Saknad meta räknas som aktiv för äldre konton.
     */
    if (
        function_exists(
            'jfa_user_account_is_enabled'
        )
        && ! jfa_user_account_is_enabled(
            $user->ID
        )
    ) {
        return false;
    }

    return true;
}


/**
 * Skydda enskilda sidor och arkiv för våra privata posttyper.
 */
function jfa_protect_private_content() {

    if ( jfa_user_can_view_private_archive() ) {
        return;
    }

    $private_types = jfa_private_post_types();

    if (
        is_singular( $private_types )
        || is_post_type_archive( $private_types )
    ) {

        $current_url = home_url(
            wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' )
        );

        wp_safe_redirect(
            wp_login_url( $current_url )
        );

        exit;
    }
}

add_action(
    'template_redirect',
    'jfa_protect_private_content',
    1
);


/**
 * Dölj en personprofil på frontend om personen inte längre
 * finns aktivt i external provider.
 *
 * Profilen raderas INTE. Den finns fortfarande kvar i
 * WordPress-admin tillsammans med berättelser, porträtt och
 * alla kopplingar till fotografier och arkivmaterial.
 */
function jfa_protect_unpublished_person_profile() {

    if ( ! is_singular( 'jfa_person' ) ) {
        return;
    }

    $post_id = get_queried_object_id();

    if ( ! $post_id ) {
        return;
    }

    if (
        jfa_is_person_profile_published(
            $post_id
        )
    ) {
        return;
    }

    /*
     * En opublicerad person beter sig som en sida som inte finns.
     */
    global $wp_query;

    if ( $wp_query ) {
        $wp_query->set_404();
    }

    status_header( 404 );
    nocache_headers();

    $template = get_404_template();

    if ( $template ) {
        include $template;
    } else {
        wp_die(
            __(
                'This person is not published in the family archive.',
                'family-archive'
            ),
            __(
                'Person unavailable',
                'family-archive'
            ),
            array(
                'response' => 404,
            )
        );
    }

    exit;
}

add_action(
    'template_redirect',
    'jfa_protect_unpublished_person_profile',
    2
);


/**
 * Hindra privata JFA-poster från att dyka upp i publika
 * WordPress-sökningar och andra vanliga frontend-frågor.
 */
function jfa_hide_private_content_from_public_queries( $query ) {

    if (
        is_admin()
        || jfa_user_can_view_private_archive()
        || ! $query->is_main_query()
    ) {
        return;
    }

    /*
     * Om en vanlig publik sökning görs begränsar vi den
     * till normala WordPress-inlägg och sidor.
     */
    if ( $query->is_search() ) {

        $query->set(
            'post_type',
            array(
                'post',
                'page',
            )
        );
    }
}

add_action(
    'pre_get_posts',
    'jfa_hide_private_content_from_public_queries'
);


/**
 * Stoppa REST API-åtkomst till privata JFA-poster
 * för användare som inte är inloggade.
 */
function jfa_protect_rest_api( $result, $server, $request ) {

    $route = $request->get_route();


    /*
     * Användarregistret behöver inte vara publikt.
     *
     * Inte heller vanliga familjekonton behöver kunna
     * lista WordPress-användare via REST API.
     * Endast administratörer tillåts.
     */
    if (
        strpos(
            $route,
            '/wp/v2/users'
        ) === 0
        && ! current_user_can(
            'jfa_manage_users'
        )
    ) {

        return new WP_Error(
            'jfa_private_users',
            __(
                'You do not have permission to list users.',
                'family-archive'
            ),
            array(
                'status' => 403,
            )
        );
    }


    if ( jfa_user_can_view_private_archive() ) {
        return $result;
    }

    /*
     * Skydda våra nuvarande REST-sluggar.
     * Personprofiler kan fortfarande vara REST-aktiverade
     * från tidigare version av pluginet.
     */
    if (
        strpos( $route, '/wp/v2/jfa_person' ) !== false
        || strpos( $route, '/wp/v2/jfa_photo' ) !== false
        || strpos( $route, '/wp/v2/jfa_archive' ) !== false
        || strpos( $route, '/wp/v2/jfa_album' ) !== false
    ) {

        return new WP_Error(
            'jfa_private_content',
            __(
                'You must be logged in to access the family archive.',
                'family-archive'
            ),
            array(
                'status' => 401,
            )
        );
    }

    return $result;
}

add_filter(
    'rest_pre_dispatch',
    'jfa_protect_rest_api',
    10,
    3
);
/**
 * Lägg robots-direktiv på privat JFA-innehåll.
 * Detta är defense-in-depth; inloggningen är det egentliga skyddet.
 */
function jfa_private_robots( $robots ) {

    if (
        is_singular( jfa_private_post_types() )
        || is_post_type_archive( jfa_private_post_types() )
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
    'jfa_private_robots'
);


/**
 * Ta bort privata JFA-posttyper ur WordPress sitemap.
 */
function jfa_filter_sitemap_post_types( $post_types ) {

    foreach ( jfa_private_post_types() as $post_type ) {
        unset( $post_types[ $post_type ] );
    }

    return $post_types;
}

add_filter(
    'wp_sitemaps_post_types',
    'jfa_filter_sitemap_post_types'
);


/**
 * Lägg även Disallow-rader i WordPress virtuella robots.txt.
 * Detta är kompletterande, inte säkerhet.
 */
function jfa_private_robots_txt(
    $output,
    $public
) {

    $paths = array();

    $route_keys = array(
        'archive',
        'people',
        'photos',
        'albums',
        'documents',
        'tree',
        'contribute',
    );

    foreach ( $route_keys as $route ) {

        $slug = jfa_get_route_slug(
            $route
        );

        if ( $slug !== '' ) {
            $paths[] = $slug;
        }
    }


    $content_types = array(
        'person',
        'photo',
        'album',
        'document',
        'document_type',
    );

    foreach (
        $content_types
        as $type
    ) {

        $slug = jfa_get_content_slug(
            $type
        );

        if ( $slug !== '' ) {
            $paths[] = $slug;
        }
    }


    $paths = array_values(
        array_unique(
            array_filter(
                $paths
            )
        )
    );


    $home_path =
        wp_parse_url(
            home_url( '/' ),
            PHP_URL_PATH
        );

    $home_path =
        is_string( $home_path )
            ? trim(
                $home_path,
                '/'
            )
            : '';


    if (
        $output !== ''
        && substr( $output, -1 ) !== "\n"
    ) {
        $output .= "\n";
    }


    foreach ( $paths as $slug ) {

        $path = '/';

        if ( $home_path !== '' ) {
            $path .=
                $home_path
                . '/';
        }

        $path .=
            trim(
                $slug,
                '/'
            )
            . '/';

        $output .=
            'Disallow: '
            . $path
            . "\n";
    }


    return $output;
}

add_filter(
    'robots_txt',
    'jfa_private_robots_txt',
    10,
    2
);


/**
 * Håll vanliga familjearkivsanvändare borta från WordPress-admin.
 *
 * Administratörer har fortsatt full åtkomst.
 *
 * admin-post.php undantas eftersom JFA använder den för bland
 * annat "Begär granskning".
 * AJAX undantas också så att WordPress-funktioner inte bryts.
 */
function jfa_restrict_wp_admin_for_archive_users() {

    if (
        ! is_user_logged_in()
        || jfa_current_user_can_access_admin()
    ) {
        return;
    }

    if (
        defined( 'DOING_AJAX' )
        && DOING_AJAX
    ) {
        return;
    }

    global $pagenow;

    if (
        $pagenow === 'admin-post.php'
        || $pagenow === 'admin-ajax.php'
    ) {
        return;
    }

    wp_safe_redirect(
        jfa_get_route_url( 'archive' )
    );

    exit;
}

add_action(
    'admin_init',
    'jfa_restrict_wp_admin_for_archive_users'
);


/**
 * Dölj WordPress svarta adminrad för vanliga
 * familjearkivsanvändare.
 *
 * Administratörer behåller den.
 */
function jfa_hide_admin_bar_for_archive_users(
    $show
) {

    if (
        is_user_logged_in()
        && ! jfa_current_user_can_access_admin()
    ) {
        return false;
    }

    return $show;
}

add_filter(
    'show_admin_bar',
    'jfa_hide_admin_bar_for_archive_users'
);


/**
 * =========================================================
 * DÖLJ WORDPRESS FÖRFATTARARKIV
 * =========================================================
 *
 * Familjearkivet använder inte publika författarsidor.
 *
 * Detta hindrar bland annat:
 *
 *   /?author=1
 *   /author/anvandarnamn/
 *
 * från att användas för att kartlägga WordPress-konton.
 */
function jfa_disable_public_author_archives() {

    if ( ! is_author() ) {
        return;
    }

    global $wp_query;

    if ( $wp_query ) {
        $wp_query->set_404();
    }

    status_header( 404 );
    nocache_headers();

    $template =
        get_404_template();

    if ( $template ) {

        include $template;

    } else {

        wp_die(
            __(
                'The page does not exist.',
                'family-archive'
            ),
            __(
                'Page not found',
                'family-archive'
            ),
            array(
                'response' => 404,
            )
        );
    }

    exit;
}

add_action(
    'template_redirect',
    'jfa_disable_public_author_archives',
    0
);


/**
 * =========================================================
 * LOGIN RATE LIMITING
 * =========================================================
 *
 * Skyddar både wp-login.php och Familjearkivets egen
 * inloggning eftersom båda går genom WordPress autentisering.
 *
 * Nuvarande policy:
 * - max 8 misslyckade försök
 * - per IP-adress
 * - under 15 minuter
 *
 * OBS:
 * Vid framtida reverse proxy måste REMOTE_ADDR granskas så
 * att vi använder rätt klient-IP utan att lita blint på
 * spoofbara forwarding-headers.
 */

function jfa_login_rate_limit_key() {

    $ip =
        isset( $_SERVER['REMOTE_ADDR'] )
            ? sanitize_text_field(
                wp_unslash(
                    $_SERVER['REMOTE_ADDR']
                )
            )
            : 'unknown';

    return 'jfa_login_fail_'
        . md5( $ip );
}


function jfa_login_rate_limit_check(
    $user,
    $username,
    $password
) {

    /*
     * Tomma loginförsök behöver inte räknas.
     */
    if (
        $username === ''
        || $password === ''
    ) {
        return $user;
    }


    $attempts =
        (int) get_transient(
            jfa_login_rate_limit_key()
        );


    if ( $attempts >= 8 ) {

        return new WP_Error(
            'jfa_login_rate_limited',
            __(
                'Too many failed login attempts. Please try again in about 15 minutes.',
                'family-archive'
            )
        );
    }


    return $user;
}

add_filter(
    'authenticate',
    'jfa_login_rate_limit_check',
    100,
    3
);


/**
 * Registrera ett misslyckat försök.
 */
function jfa_login_rate_limit_failed(
    $username,
    $error
) {

    /*
     * När spärren redan är aktiv ska varje request
     * inte förlänga spärrtiden ytterligare.
     */
    if (
        is_wp_error( $error )
        && in_array(
            'jfa_login_rate_limited',
            $error->get_error_codes(),
            true
        )
    ) {
        return;
    }


    $key =
        jfa_login_rate_limit_key();

    $attempts =
        (int) get_transient(
            $key
        );

    $attempts++;

    set_transient(
        $key,
        $attempts,
        15 * MINUTE_IN_SECONDS
    );
}

add_action(
    'wp_login_failed',
    'jfa_login_rate_limit_failed',
    10,
    2
);


/**
 * En lyckad inloggning nollställer räknaren
 * för aktuell IP.
 */
function jfa_login_rate_limit_success(
    $user_login,
    $user
) {

    delete_transient(
        jfa_login_rate_limit_key()
    );
}

add_action(
    'wp_login',
    'jfa_login_rate_limit_success',
    10,
    2
);
