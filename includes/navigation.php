<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * Registrera privat landningssida:
 *
 * /familjearkiv/
 */
function jfa_family_archive_rewrite() {

    add_rewrite_rule(
        jfa_get_route_pattern( 'archive' ),
        'index.php?jfa_family_archive=1',
        'top'
    );
}

add_action(
    'init',
    'jfa_family_archive_rewrite'
);


/**
 * Query variable.
 */
function jfa_family_archive_query_vars( $vars ) {

    $vars[] = 'jfa_family_archive';

    return $vars;
}

add_filter(
    'query_vars',
    'jfa_family_archive_query_vars'
);


/**
 * Är aktuell request familjearkivets landningssida?
 */
function jfa_is_family_archive_home() {

    return (bool) get_query_var(
        'jfa_family_archive'
    );
}


/**
 * Familjearkivets huvudentré.
 */
function jfa_family_archive_entry_url() {

    return jfa_get_route_url(
        'archive'
    );
}


/**
 * Familjearkivets startsida fungerar också som inloggningssida.
 */
function jfa_protect_family_archive_home() {

    if ( ! jfa_is_family_archive_home() ) {
        return;
    }

    return;
}

add_action(
    'template_redirect',
    'jfa_protect_family_archive_home',
    1
);


/**
 * Template för landningssidan.
 */
function jfa_family_archive_template( $template ) {

    if ( ! jfa_is_family_archive_home() ) {
        return $template;
    }

    $custom_template =
        dirname( __DIR__ )
        . '/templates/family-archive.php';

    if ( file_exists( $custom_template ) ) {
        return $custom_template;
    }

    return $template;
}

add_filter(
    'template_include',
    'jfa_family_archive_template'
);


/**
 * Kontrollera om aktuell sida är en privat JFA-sida.
 */
function jfa_is_private_archive_page() {

    if (
        is_singular(
            jfa_private_post_types()
        )
        || is_post_type_archive(
            jfa_private_post_types()
        )
        || jfa_is_family_archive_home()
    ) {
        return true;
    }

    if (
        function_exists(
            'jfa_is_archive_overview'
        )
        && jfa_is_archive_overview()
    ) {
        return true;
    }

    if (
        function_exists(
            'jfa_is_photo_overview'
        )
        && jfa_is_photo_overview()
    ) {
        return true;
    }

    if (
        function_exists(
            'jfa_is_album_overview'
        )
        && jfa_is_album_overview()
    ) {
        return true;
    }

    if (
        function_exists(
            'jfa_is_person_overview'
        )
        && jfa_is_person_overview()
    ) {
        return true;
    }

    if (
        function_exists(
            'jfa_is_tree_page'
        )
        && jfa_is_tree_page()
    ) {
        return true;
    }

    if (
        function_exists(
            'jfa_is_contribution_page'
        )
        && jfa_is_contribution_page()
    ) {
        return true;
    }

    return false;
}


/**
 * Lägg en tydlig body-klass på alla JFA-vyer så att den
 * gemensamma designen aldrig läcker ut till resten av WordPress.
 */
function jfa_archive_body_classes( $classes ) {

    if ( jfa_is_private_archive_page() ) {
        $classes[] = 'jfa-page';

        $classes[] = is_user_logged_in()
            ? 'jfa-page-logged-in'
            : 'jfa-page-logged-out';
    }

    return $classes;
}

add_filter(
    'body_class',
    'jfa_archive_body_classes'
);


/**
 * Kontrollera om en navigationslänk motsvarar aktuell request.
 */
function jfa_private_navigation_is_current( $url ) {

    $request_uri =
        isset( $_SERVER['REQUEST_URI'] )
            ? wp_unslash(
                $_SERVER['REQUEST_URI']
            )
            : '/';

    $request_path =
        wp_parse_url(
            $request_uri,
            PHP_URL_PATH
        );

    $item_path =
        wp_parse_url(
            $url,
            PHP_URL_PATH
        );

    if ( ! is_string( $request_path ) ) {
        $request_path = '/';
    }

    if ( ! is_string( $item_path ) ) {
        $item_path = '/';
    }

    $request_path = '/' . trim( $request_path, '/' );
    $item_path    = '/' . trim( $item_path, '/' );

    return $request_path === $item_path;
}


/**
 * Gemensam privat navigation.
 */
function jfa_render_private_navigation() {

    if ( ! jfa_user_can_view_private_archive() ) {
        return '';
    }

    $items = array(
        array(
            'label' => __(
                'Family Archive',
                'family-archive'
            ),
            'url'   => jfa_family_archive_entry_url(),
        ),
        array(
            'label' => __(
                'People',
                'family-archive'
            ),
            'url'   => jfa_get_route_url( 'people' ),
        ),
        array(
            'label' => __(
                'Photos',
                'family-archive'
            ),
            'url'   => jfa_get_route_url( 'photos' ),
        ),
        array(
            'label' => __(
                'Photo albums',
                'family-archive'
            ),
            'url'   => jfa_get_route_url( 'albums' ),
        ),
        array(
            'label' => __(
                'Archive',
                'family-archive'
            ),
            'url'   => jfa_get_route_url( 'documents' ),
        ),
        array(
            'label' => __(
                'Family tree',
                'family-archive'
            ),
            'url'   => jfa_get_route_url( 'tree' ),
        ),
    );

    if ( jfa_current_user_can_contribute() ) {
        $items[] = array(
            'label' => __(
                'Contribute',
                'family-archive'
            ),
            'url'   => jfa_get_route_url( 'contribute' ),
        );
    }

    $current_user = wp_get_current_user();

    ob_start();
    ?>

    <nav
        class="jfa-private-nav"
        aria-label="<?php
            echo esc_attr__(
                'Family archive main menu',
                'family-archive'
            );
        ?>"
    >
        <div class="jfa-private-nav-inner">

            <a
                class="jfa-private-nav-brand"
                href="<?php echo esc_url( jfa_family_archive_entry_url() ); ?>"
                aria-label="<?php
                    /* translators: %s: archive name. */
                    echo esc_attr(
                        sprintf(
                            __(
                                '%s – family archive home',
                                'family-archive'
                            ),
                            jfa_get_archive_name()
                        )
                    );
                ?>"
            >
                <svg
                    class="jfa-private-nav-mark"
                    viewBox="0 0 92 106"
                    aria-hidden="true"
                    focusable="false"
                >
                    <path
                        d="M46 7 C19 23 19 40 45 53 C71 66 72 83 46 99"
                        class="jfa-brand-helix-pink"
                    />
                    <path
                        d="M46 7 C73 23 73 40 47 53 C21 66 20 83 46 99"
                        class="jfa-brand-helix-teal"
                    />
                    <path d="M32 28 L60 28" class="jfa-brand-helix-rung" />
                    <path d="M28 43 L64 43" class="jfa-brand-helix-rung" />
                    <path d="M28 64 L64 64" class="jfa-brand-helix-rung" />
                    <path d="M32 79 L60 79" class="jfa-brand-helix-rung" />
                </svg>

                <span class="jfa-private-nav-wordmark">
                    <?php
                        echo esc_html(
                            jfa_get_archive_name()
                        );
                    ?>
                </span>
            </a>

            <button
                class="jfa-private-nav-toggle"
                type="button"
                aria-expanded="false"
                aria-controls="jfa-private-nav-panel"
            >
                <span class="jfa-private-nav-toggle-icon" aria-hidden="true">
                    <span></span>
                    <span></span>
                    <span></span>
                </span>
                <span>
                    <?php
                    esc_html_e(
                        'Menu',
                        'family-archive'
                    );
                    ?>
                </span>
            </button>

            <div
                class="jfa-private-nav-panel"
                id="jfa-private-nav-panel"
            >
                <div class="jfa-private-nav-links">

                    <?php foreach ( $items as $item ) : ?>

                        <?php
                        $is_current =
                            jfa_private_navigation_is_current(
                                $item['url']
                            );
                        ?>

                        <a
                            href="<?php echo esc_url( $item['url'] ); ?>"
                            <?php if ( $is_current ) : ?>
                                aria-current="page"
                            <?php endif; ?>
                        >
                            <?php echo esc_html( $item['label'] ); ?>
                        </a>

                    <?php endforeach; ?>

                </div>

                <div class="jfa-private-nav-user">
                    <span class="jfa-private-nav-user-name">
                        <?php echo esc_html( $current_user->display_name ); ?>
                    </span>

                    <a
                        class="jfa-private-nav-logout"
                        href="<?php
                            echo esc_url(
                                wp_logout_url(
                                    jfa_family_archive_entry_url()
                                )
                            );
                        ?>"
                    >
                        <?php
                        esc_html_e(
                            'Log out',
                            'family-archive'
                        );
                        ?>
                    </a>
                </div>
            </div>

        </div>
    </nav>

    <?php

    return ob_get_clean();
}


/**
 * Skriv ut navigationen exakt en gång.
 */
function jfa_output_private_navigation() {

    static $rendered = false;

    if ( $rendered ) {
        return;
    }

    if ( ! jfa_user_can_view_private_archive() ) {
        return;
    }

    if ( ! jfa_is_private_archive_page() ) {
        return;
    }

    $rendered = true;

    echo jfa_render_private_navigation();
}


add_action(
    'wp_body_open',
    'jfa_output_private_navigation'
);


/**
 * Gemensam design, navigation och mobilmeny.
 */
function jfa_enqueue_navigation_assets() {

    if ( ! jfa_is_private_archive_page() ) {
        return;
    }

    $base_css_path =
        plugin_dir_path( __FILE__ )
        . '../assets/css/jfa-base.css';

    $navigation_css_path =
        plugin_dir_path( __FILE__ )
        . '../assets/css/navigation.css';

    $navigation_js_path =
        plugin_dir_path( __FILE__ )
        . '../assets/js/navigation.js';


    wp_enqueue_style(
        'jfa-base',
        plugins_url(
            '../assets/css/jfa-base.css',
            __FILE__
        ),
        array(),
        file_exists( $base_css_path )
            ? (string) filemtime(
                $base_css_path
            )
            : JFA_VERSION
    );

    wp_enqueue_style(
        'jfa-navigation',
        plugins_url(
            '../assets/css/navigation.css',
            __FILE__
        ),
        array( 'jfa-base' ),
        file_exists( $navigation_css_path )
            ? (string) filemtime(
                $navigation_css_path
            )
            : JFA_VERSION
    );

    if ( jfa_user_can_view_private_archive() ) {
        wp_enqueue_script(
            'jfa-navigation',
            plugins_url(
                '../assets/js/navigation.js',
                __FILE__
            ),
            array(),
            file_exists( $navigation_js_path )
                ? (string) filemtime(
                    $navigation_js_path
                )
                : JFA_VERSION,
            true
        );
    }
}

add_action(
    'wp_enqueue_scripts',
    'jfa_enqueue_navigation_assets'
);


/**
 * Noindex för familjearkivets startsida.
 */
function jfa_family_archive_robots( $robots ) {

    if ( jfa_is_family_archive_home() ) {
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
    'jfa_family_archive_robots'
);

/**
 * =========================================================
 * GEMENSAMT JFA-SIDSKAL
 * =========================================================
 *
 * JFA använder WordPress motor och hooks, men inte
 * WordPress-temats visuella header och footer.
 */

function jfa_document_start() {

    ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >
    <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>

<?php

    wp_body_open();
}


function jfa_document_end() {

    wp_footer();

    ?>

</body>
</html>

<?php
}
