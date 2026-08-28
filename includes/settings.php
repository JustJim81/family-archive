<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * GENERELLA INSTÄLLNINGAR
 * =========================================================
 */

/**
 * Standardinställningar för JFA.
 *
 * Slugs lagras redan här, även om befintliga rewrite-regler
 * kopplas över till dem i ett senare refaktoreringssteg.
 */
function jfa_default_settings() {

    return array(
        'archive_name' => 'Family Archive',

        /*
         * Archive Profile.
         *
         * Brandingbilder lagras som vanliga publika
         * WordPress-attachments. Privat släktmaterial får
         * aldrig användas direkt som logotyp eller favicon.
         */
        'logo_attachment_id' =>
            0,

        'favicon_attachment_id' =>
            0,

        /*
         * Ett litet semantiskt färglager ovanpå den
         * befintliga JFA-designen.
         *
         * Äldre CSS kan fortfarande ha egna färgvärden.
         * Dessa fem värden styr den gemensamma designbasen
         * och kan utökas i den större designfasen.
         */
        'colors' => array(
            'background' => '#f0eee9',
            'heading'    => '#1c1917',
            'primary'    => '#1f5c63',
            'secondary'  => '#c67b4a',
            'accent'     => '#8fa38a',
        ),

        /*
         * Startsidan använder JFA:s översatta standardtext
         * när fälten är tomma. Egen text lagras endast när
         * arkivadministratören uttryckligen skriver något.
         */
        'home_heading' =>
            '',

        'home_emphasis' =>
            '',

        'home_intro' =>
            '',

        /*
         * Ska Family Archive använda WordPress-webbplatsens
         * huvudadress som sin landningssida?
         *
         * Standard är wordpress för att ett plugin aldrig
         * automatiskt ska ta över en befintlig webbplats.
         * Onboarding kan senare be användaren välja aktivt.
         */
        'homepage_mode' =>
            'wordpress',

        'slugs' => array(
            'archive'    => 'family-archive',
            'people'     => 'people',
            'photos'     => 'photos',
            'albums'     => 'albums',
            'documents'  => 'archive',
            'tree'       => 'family-tree',
            'contribute' => 'contribute',
        ),

        'content_slugs' => array(
            'person'        => 'person',
            'photo'         => 'photo',
            'album'         => 'album',
            'document'      => 'document',
            'document_type' => 'document-type',
        ),
    );
}


/**
 * Hämta samtliga JFA-inställningar med standardvärden.
 */
function jfa_get_settings() {

    $defaults = jfa_default_settings();

    $saved = get_option(
        'jfa_settings',
        array()
    );

    if ( ! is_array( $saved ) ) {
        $saved = array();
    }

    $settings = array_merge(
        $defaults,
        $saved
    );


    $saved_colors =
        isset( $saved['colors'] )
        && is_array( $saved['colors'] )
            ? $saved['colors']
            : array();

    $settings['colors'] = array_merge(
        $defaults['colors'],
        $saved_colors
    );


    $saved_slugs =
        isset( $saved['slugs'] )
        && is_array( $saved['slugs'] )
            ? $saved['slugs']
            : array();

    $settings['slugs'] = array_merge(
        $defaults['slugs'],
        $saved_slugs
    );


    $saved_content_slugs =
        isset( $saved['content_slugs'] )
        && is_array( $saved['content_slugs'] )
            ? $saved['content_slugs']
            : array();

    $settings['content_slugs'] = array_merge(
        $defaults['content_slugs'],
        $saved_content_slugs
    );

    return $settings;
}


/**
 * Hämta en enkel inställning.
 */
function jfa_get_setting(
    $key,
    $fallback = null
) {

    $settings = jfa_get_settings();

    return array_key_exists(
        $key,
        $settings
    )
        ? $settings[ $key ]
        : $fallback;
}


/**
 * Arkivets användarsynliga namn.
 */
function jfa_get_archive_name() {

    $name = trim(
        (string) jfa_get_setting(
            'archive_name',
            'Family Archive'
        )
    );

    return $name !== ''
        ? $name
        : 'Family Archive';
}

/**
 * Hur Family Archive används på WordPress-webbplatsen.
 *
 * wordpress:
 *   WordPress behåller sin vanliga startsida och JFA ligger
 *   under sin konfigurerade archive-route.
 *
 * archive:
 *   Webbplatsens huvudadress renderar Family Archive utan
 *   att WordPress globala startsidesinställningar ändras.
 */
function jfa_get_homepage_mode() {

    $mode =
        sanitize_key(
            (string)
            jfa_get_setting(
                'homepage_mode',
                'wordpress'
            )
        );


    return in_array(
        $mode,
        array(
            'wordpress',
            'archive',
        ),
        true
    )
        ? $mode
        : 'wordpress';
}


/**
 * Ska webbplatsens huvudadress vara Family Archive?
 */
function jfa_archive_uses_site_home() {

    return
        jfa_get_homepage_mode()
        === 'archive';
}


/**
 * Redigerbar huvudtext på den inloggade arkivstartsidan.
 *
 * Ett tomt settingvärde betyder att JFA:s inbyggda,
 * översättningsbara standardtext ska användas.
 */
function jfa_get_homepage_text(
    $part
) {

    $parts =
        array(
            'heading' =>
                array(
                    'setting' =>
                        'home_heading',

                    'fallback' =>
                        __(
                            'Family history.',
                            'family-archive'
                        ),
                ),

            'emphasis' =>
                array(
                    'setting' =>
                        'home_emphasis',

                    'fallback' =>
                        __(
                            'Alive and close.',
                            'family-archive'
                        ),
                ),

            'intro' =>
                array(
                    'setting' =>
                        'home_intro',

                    'fallback' =>
                        __(
                            'Explore people, photos, documents, and family relationships — and discover stories that might otherwise be lost over time.',
                            'family-archive'
                        ),
                ),
        );


    if (
        ! isset(
            $parts[
                $part
            ]
        )
    ) {
        return '';
    }


    $value =
        trim(
            (string)
            jfa_get_setting(
                $parts[
                    $part
                ]['setting'],
                ''
            )
        );


    if ( $value !== '' ) {
        return $value;
    }


    return
        $parts[
            $part
        ]['fallback'];
}


/**
 * Fysisk sökväg till JFA:s neutrala standardmärke.
 */
function jfa_get_default_archive_mark_path() {

    return
        dirname( __DIR__ )
        . '/assets/images/default-archive-mark.png';
}


/**
 * Publik URL till JFA:s neutrala standardmärke.
 *
 * Märket följer med pluginet och används när installationen
 * inte har valt en egen logotyp eller favicon.
 */
function jfa_get_default_archive_mark_url() {

    $path =
        jfa_get_default_archive_mark_path();


    if (
        ! is_file(
            $path
        )
    ) {
        return '';
    }


    return plugins_url(
        'assets/images/default-archive-mark.png',
        dirname( __DIR__ )
        . '/family-archive.php'
    );
}


/**
 * Är ett attachment lämpligt som publik brandingbild?
 *
 * Archive Profile får aldrig exponera ett privat JFA-
 * attachment genom en vanlig publik bild-URL.
 *
 * @return int 0 om attachmentet inte kan användas.
 */
function jfa_archive_profile_public_image_attachment_id(
    $attachment_id
) {

    $attachment_id =
        absint(
            $attachment_id
        );


    if (
        ! $attachment_id
        || get_post_type(
            $attachment_id
        ) !== 'attachment'
        || ! wp_attachment_is_image(
            $attachment_id
        )
    ) {
        return 0;
    }


    if (
        function_exists(
            'jfa_attachment_is_private'
        )
        && jfa_attachment_is_private(
            $attachment_id
        )
    ) {
        return 0;
    }


    return $attachment_id;
}


/**
 * Arkivets konfigurerade logotyp.
 */
function jfa_get_archive_logo_attachment_id() {

    return jfa_archive_profile_public_image_attachment_id(
        jfa_get_setting(
            'logo_attachment_id',
            0
        )
    );
}


/**
 * Publik URL till arkivets logotyp.
 */
function jfa_get_archive_logo_url(
    $size = 'full'
) {

    $attachment_id =
        jfa_get_archive_logo_attachment_id();


    if ( ! $attachment_id ) {
        return '';
    }


    $url =
        wp_get_attachment_image_url(
            $attachment_id,
            $size
        );


    return is_string( $url )
        ? $url
        : '';
}


/**
 * Rendera arkivets visuella märke.
 *
 * Om Archive Profile har en publik logotyp används den.
 * Annars används JFA:s neutrala helix som fallback.
 *
 * Märket är dekorativt eftersom arkivnamnet eller länkens
 * aria-label redan bär den tillgängliga textidentiteten.
 */
function jfa_get_archive_brand_mark_html(
    $class = '',
    $args = array()
) {

    $args =
        wp_parse_args(
            $args,
            array(
                'size' =>
                    'medium_large',
            )
        );


    $classes =
        array(
            'jfa-archive-brand-mark',
        );


    foreach (
        preg_split(
            '/\s+/',
            trim(
                (string) $class
            )
        )
        as $class_name
    ) {

        $class_name =
            sanitize_html_class(
                $class_name
            );


        if ( $class_name !== '' ) {

            $classes[] =
                $class_name;
        }
    }


    $classes =
        array_values(
            array_unique(
                $classes
            )
        );


    $attachment_id =
        jfa_get_archive_logo_attachment_id();


    if ( $attachment_id ) {

        $logo_classes =
            $classes;

        $logo_classes[] =
            'jfa-archive-brand-logo';


        $html =
            wp_get_attachment_image(
                $attachment_id,
                $args['size'],
                false,
                array(
                    'class' =>
                        implode(
                            ' ',
                            array_values(
                                array_unique(
                                    $logo_classes
                                )
                            )
                        ),

                    'alt' =>
                        '',

                    'aria-hidden' =>
                        'true',

                    'loading' =>
                        'eager',

                    'decoding' =>
                        'async',
                )
            );


        if (
            is_string(
                $html
            )
            && $html !== ''
        ) {

            return $html;
        }
    }


    $default_url =
        jfa_get_default_archive_mark_url();


    if ( $default_url !== '' ) {

        $default_classes =
            $classes;

        $default_classes[] =
            'jfa-archive-brand-logo';

        $default_classes[] =
            'jfa-archive-brand-default';


        return
            '<img src="'
            . esc_url(
                $default_url
            )
            . '" class="'
            . esc_attr(
                implode(
                    ' ',
                    array_values(
                        array_unique(
                            $default_classes
                        )
                    )
                )
            )
            . '" alt=""'
            . ' aria-hidden="true"'
            . ' loading="eager"'
            . ' decoding="async">';
    }


    $class_attribute =
        esc_attr(
            implode(
                ' ',
                $classes
            )
        );


    return
        '<svg class="'
        . $class_attribute
        . '" viewBox="0 0 92 106"'
        . ' aria-hidden="true"'
        . ' focusable="false">'
        . '<path d="M46 7 C19 23 19 40 45 53 C71 66 72 83 46 99"'
        . ' class="jfa-brand-helix-pink" />'
        . '<path d="M46 7 C73 23 73 40 47 53 C21 66 20 83 46 99"'
        . ' class="jfa-brand-helix-teal" />'
        . '<path d="M32 28 L60 28" class="jfa-brand-helix-rung" />'
        . '<path d="M28 43 L64 43" class="jfa-brand-helix-rung" />'
        . '<path d="M28 64 L64 64" class="jfa-brand-helix-rung" />'
        . '<path d="M32 79 L60 79" class="jfa-brand-helix-rung" />'
        . '</svg>';
}


/**
 * Arkivets konfigurerade favicon.
 */
function jfa_get_archive_favicon_attachment_id() {

    return jfa_archive_profile_public_image_attachment_id(
        jfa_get_setting(
            'favicon_attachment_id',
            0
        )
    );
}


/**
 * Publik URL till arkivets favicon.
 */
function jfa_get_archive_favicon_url() {

    $attachment_id =
        jfa_get_archive_favicon_attachment_id();


    if ( ! $attachment_id ) {
        return '';
    }


    $url =
        wp_get_attachment_image_url(
            $attachment_id,
            'full'
        );


    return is_string( $url )
        ? $url
        : '';
}


/**
 * Normaliserade profilfärger.
 */
function jfa_get_archive_profile_colors() {

    $defaults =
        jfa_default_settings();

    $settings =
        jfa_get_settings();

    $colors =
        isset( $settings['colors'] )
        && is_array(
            $settings['colors']
        )
            ? $settings['colors']
            : array();


    $result =
        array();


    foreach (
        $defaults['colors']
        as $key => $default
    ) {

        $candidate =
            isset( $colors[ $key ] )
                ? sanitize_hex_color(
                    $colors[ $key ]
                )
                : null;


        $result[ $key ] =
            $candidate
                ? strtolower(
                    $candidate
                )
                : $default;
    }


    return $result;
}


/**
 * CSS-override för JFA:s gemensamma designvariabler.
 */
function jfa_get_archive_profile_css() {

    $defaults =
        jfa_default_settings();

    $colors =
        jfa_get_archive_profile_colors();


    $declarations =
        array(
            '--jfa-cream: '
                . $colors['background'],

            '--jfa-navy: '
                . $colors['heading'],

            '--jfa-pink: '
                . $colors['primary'],

            '--jfa-purple: '
                . $colors['secondary'],

            '--jfa-teal: '
                . $colors['accent'],
        );


    /*
     * Behåll de exakta befintliga dark-varianterna när
     * standardprofilen används. Vid egna accentfärger får
     * webbläsaren skapa en närliggande mörk variant.
     */
    if (
        $colors['primary']
        !== $defaults['colors']['primary']
    ) {

        $declarations[] =
            '--jfa-pink-dark: '
            . 'color-mix(in srgb, '
            . $colors['primary']
            . ' 82%, black)';
    }


    if (
        $colors['accent']
        !== $defaults['colors']['accent']
    ) {

        $declarations[] =
            '--jfa-teal-dark: '
            . 'color-mix(in srgb, '
            . $colors['accent']
            . ' 82%, black)';
    }


    return
        'body.jfa-page {'
        . implode(
            ';',
            $declarations
        )
        . ';}';
}


/**
 * Lägg Archive Profile ovanpå jfa-base.
 */
function jfa_enqueue_archive_profile_styles() {

    if (
        ! function_exists(
            'jfa_is_private_archive_page'
        )
        || ! jfa_is_private_archive_page()
        || ! wp_style_is(
            'jfa-base',
            'enqueued'
        )
    ) {
        return;
    }


    wp_add_inline_style(
        'jfa-base',
        jfa_get_archive_profile_css()
    );
}

add_action(
    'wp_enqueue_scripts',
    'jfa_enqueue_archive_profile_styles',
    30
);


/**
 * JFA-specifik favicon.
 *
 * WordPress-sajtens globala site icon ändras inte. Det gör
 * Archive Profile portabelt och oberoende av aktivt tema.
 */
function jfa_render_archive_profile_favicon() {

    if (
        ! function_exists(
            'jfa_is_private_archive_page'
        )
        || ! jfa_is_private_archive_page()
    ) {
        return;
    }


    $attachment_id =
        jfa_get_archive_favicon_attachment_id();


    if ( $attachment_id ) {

        $url =
            jfa_get_archive_favicon_url();

        $mime =
            get_post_mime_type(
                $attachment_id
            );

    } else {

        $url =
            jfa_get_default_archive_mark_url();

        $mime =
            'image/png';
    }


    if ( $url === '' ) {
        return;
    }


    echo '<link rel="icon" href="'
        . esc_url( $url )
        . '"';


    if (
        is_string(
            $mime
        )
        && $mime !== ''
    ) {

        echo ' type="'
            . esc_attr( $mime )
            . '"';
    }


    echo '>'
        . "\n";
}

add_action(
    'wp_head',
    'jfa_render_archive_profile_favicon',
    2
);



/**
 * Genealogisk runtime-provider.
 *
 * Sedan DB13 använder Family Archive alltid sitt eget
 * native genealogy-lager.
 *
 * Funktionen behålls som intern API-gräns eftersom flera
 * delar av kärnan fortfarande arbetar genom provider-
 * interfacet.
 */
function jfa_get_genealogy_provider_id() {

    return 'native';
}


/**
 * Hämta en konfigurerad route-slug.
 */
function jfa_get_route_slug( $route ) {

    $route = sanitize_key( $route );

    $settings = jfa_get_settings();

    if (
        empty( $settings['slugs'][ $route ] )
    ) {
        return '';
    }

    return sanitize_title(
        $settings['slugs'][ $route ]
    );
}


/**
 * Hämta slug för ett enskilt innehållsobjekt.
 */
function jfa_get_content_slug( $type ) {

    $type = sanitize_key( $type );

    $settings = jfa_get_settings();

    if (
        empty(
            $settings['content_slugs'][ $type ]
        )
    ) {
        return '';
    }

    return sanitize_title(
        $settings['content_slugs'][ $type ]
    );
}


/**
 * Bygg rewrite-mönster till en konfigurerad JFA-route.
 */
function jfa_get_route_pattern( $route ) {

    $slug = jfa_get_route_slug( $route );

    if ( $slug === '' ) {
        return '';
    }

    return '^'
        . preg_quote( $slug, '#' )
        . '/?$';
}


/**
 * Använder WordPress snygga permalänkar?
 */
function jfa_uses_pretty_permalinks() {

    return (string) get_option(
        'permalink_structure',
        ''
    ) !== '';
}


/**
 * Query-var för en publik JFA-route.
 *
 * Används som fallback när WordPress kör Plain permalinks.
 */
function jfa_get_route_query_var( $route ) {

    $route = sanitize_key( $route );

    $query_vars = array(
        'archive'    => 'jfa_family_archive',
        'people'     => 'jfa_person_overview',
        'photos'     => 'jfa_photo_overview',
        'albums'     => 'jfa_album_overview',
        'documents'  => 'jfa_archive_overview',
        'tree'       => 'jfa_tree',
        'contribute' => 'jfa_contribution_page',
    );

    return isset( $query_vars[ $route ] )
        ? $query_vars[ $route ]
        : '';
}


/**
 * Bygg URL till en konfigurerad JFA-route.
 */
function jfa_get_standalone_route_url(
    $route
) {

    $route =
        sanitize_key(
            $route
        );


    $slug =
        jfa_get_route_slug(
            $route
        );


    if ( $slug === '' ) {
        return home_url(
            '/'
        );
    }


    if (
        ! jfa_uses_pretty_permalinks()
    ) {

        $query_var =
            jfa_get_route_query_var(
                $route
            );


        if ( $query_var !== '' ) {

            return add_query_arg(
                $query_var,
                '1',
                home_url(
                    '/'
                )
            );
        }
    }


    return home_url(
        '/'
        . trim(
            $slug,
            '/'
        )
        . '/'
    );
}


/**
 * Bygg den URL som ska användas för en JFA-route i den
 * aktuella konfigurationen.
 *
 * Archive-routen använder webbplatsens root när
 * homepage_mode=archive. Alla andra routes, och archive i
 * wordpress-läge, använder sin vanliga fristående route.
 */
function jfa_get_route_url(
    $route
) {

    $route =
        sanitize_key(
            $route
        );


    if (
        $route === 'archive'
        && jfa_archive_uses_site_home()
    ) {
        return home_url(
            '/'
        );
    }


    return jfa_get_standalone_route_url(
        $route
    );
}


/**
 * Bas-slug för interna skyddade JFA-routes.
 *
 * Dessa ligger under arkivets konfigurerade huvudroute.
 */
function jfa_get_internal_route_base() {

    return jfa_get_route_slug(
        'archive'
    );
}


/**
 * Bygg URL till en intern skyddad JFA-route.
 */
function jfa_get_internal_route_url(
    $path = '',
    $plain_query_args = array()
) {

    if ( ! jfa_uses_pretty_permalinks() ) {

        if ( ! empty( $plain_query_args ) ) {
            return add_query_arg(
                $plain_query_args,
                home_url( '/' )
            );
        }

        return home_url( '/' );
    }

    $base = jfa_get_internal_route_base();

    $segments = array_filter(
        array(
            trim( $base, '/' ),
            trim( (string) $path, '/' ),
        ),
        static function ( $segment ) {
            return $segment !== '';
        }
    );

    return home_url(
        '/' . implode( '/', $segments ) . '/'
    );
}


/**
 * Markera rewrite-regler för flush om route-slugs ändras.
 */
function jfa_mark_rewrite_flush_after_settings_update(
    $old_value,
    $new_value
) {

    $old_routes =
        is_array( $old_value )
            ? array(
                'slugs' =>
                    isset( $old_value['slugs'] )
                    && is_array( $old_value['slugs'] )
                        ? $old_value['slugs']
                        : array(),

                'content_slugs' =>
                    isset( $old_value['content_slugs'] )
                    && is_array( $old_value['content_slugs'] )
                        ? $old_value['content_slugs']
                        : array(),
            )
            : array();

    $new_routes =
        is_array( $new_value )
            ? array(
                'slugs' =>
                    isset( $new_value['slugs'] )
                    && is_array( $new_value['slugs'] )
                        ? $new_value['slugs']
                        : array(),

                'content_slugs' =>
                    isset( $new_value['content_slugs'] )
                    && is_array( $new_value['content_slugs'] )
                        ? $new_value['content_slugs']
                        : array(),
            )
            : array();

    if ( $old_routes !== $new_routes ) {

        update_option(
            'jfa_rewrite_flush_needed',
            1,
            false
        );
    }
}


add_action(
    'update_option_jfa_settings',
    'jfa_mark_rewrite_flush_after_settings_update',
    10,
    2
);


/**
 * Sanera settings-arrayen.
 */
function jfa_sanitize_settings( $input ) {

    $defaults = jfa_default_settings();

    if ( ! is_array( $input ) ) {
        return $defaults;
    }


    $output = $defaults;


    if ( isset( $input['archive_name'] ) ) {

        $name = sanitize_text_field(
            wp_unslash(
                $input['archive_name']
            )
        );

        if ( $name !== '' ) {
            $output['archive_name'] = $name;
        }
    }


    $homepage_mode =
        isset(
            $input['homepage_mode']
        )
            ? sanitize_key(
                wp_unslash(
                    $input['homepage_mode']
                )
            )
            : $defaults[
                'homepage_mode'
            ];


    $output['homepage_mode'] =
        in_array(
            $homepage_mode,
            array(
                'wordpress',
                'archive',
            ),
            true
        )
            ? $homepage_mode
            : $defaults[
                'homepage_mode'
            ];


    foreach (
        array(
            'logo_attachment_id',
            'favicon_attachment_id',
        )
        as $attachment_setting
    ) {

        $candidate =
            isset(
                $input[
                    $attachment_setting
                ]
            )
                ? absint(
                    $input[
                        $attachment_setting
                    ]
                )
                : 0;


        $output[
            $attachment_setting
        ] =
            jfa_archive_profile_public_image_attachment_id(
                $candidate
            );
    }


    $input_colors =
        isset( $input['colors'] )
        && is_array( $input['colors'] )
            ? $input['colors']
            : array();


    foreach (
        array_keys(
            $defaults['colors']
        )
        as $color_key
    ) {

        if (
            ! isset(
                $input_colors[
                    $color_key
                ]
            )
        ) {
            continue;
        }


        $color =
            sanitize_hex_color(
                wp_unslash(
                    $input_colors[
                        $color_key
                    ]
                )
            );


        if ( $color ) {

            $output['colors'][
                $color_key
            ] =
                strtolower(
                    $color
                );
        }
    }


    foreach (
        array(
            'home_heading',
            'home_emphasis',
        )
        as $home_text_setting
    ) {

        $output[
            $home_text_setting
        ] =
            isset(
                $input[
                    $home_text_setting
                ]
            )
                ? sanitize_text_field(
                    wp_unslash(
                        $input[
                            $home_text_setting
                        ]
                    )
                )
                : '';
    }


    $output['home_intro'] =
        isset(
            $input['home_intro']
        )
            ? sanitize_textarea_field(
                wp_unslash(
                    $input['home_intro']
                )
            )
            : '';


    $input_slugs =
        isset( $input['slugs'] )
        && is_array( $input['slugs'] )
            ? $input['slugs']
            : array();


    foreach (
        array_keys( $defaults['slugs'] )
        as $route
    ) {

        if (
            ! isset(
                $input_slugs[ $route ]
            )
        ) {
            continue;
        }

        $slug = sanitize_title(
            wp_unslash(
                $input_slugs[ $route ]
            )
        );

        if ( $slug !== '' ) {
            $output['slugs'][ $route ] =
                $slug;
        }
    }


    $input_content_slugs =
        isset( $input['content_slugs'] )
        && is_array( $input['content_slugs'] )
            ? $input['content_slugs']
            : array();


    foreach (
        array_keys(
            $defaults['content_slugs']
        )
        as $type
    ) {

        if (
            ! isset(
                $input_content_slugs[ $type ]
            )
        ) {
            continue;
        }

        $slug = sanitize_title(
            wp_unslash(
                $input_content_slugs[ $type ]
            )
        );

        if ( $slug !== '' ) {
            $output['content_slugs'][ $type ] =
                $slug;
        }
    }


    return $output;
}


/**
 * Registrera optionen genom WordPress Settings API.
 */
function jfa_register_settings() {

    register_setting(
        'jfa_settings_group',
        'jfa_settings',
        array(
            'type'              => 'array',
            'sanitize_callback' =>
                'jfa_sanitize_settings',
            'default'           =>
                jfa_default_settings(),
        )
    );
}

add_action(
    'admin_init',
    'jfa_register_settings'
);


/**
 * Privata JFA-attachments som aldrig får erbjudas som
 * publik Archive Profile-branding.
 *
 * Funktionen körs bara för den särskilda branding-pickern.
 *
 * @return int[]
 */
function jfa_archive_profile_private_attachment_ids() {

    $attachment_ids =
        get_posts(
            array(
                'post_type' =>
                    'attachment',

                'post_status' =>
                    'inherit',

                'posts_per_page' =>
                    -1,

                'fields' =>
                    'ids',

                'orderby' =>
                    'ID',

                'order' =>
                    'ASC',

                'no_found_rows' =>
                    true,
            )
        );


    $private_ids =
        array();


    foreach (
        $attachment_ids
        as $attachment_id
    ) {

        $attachment_id =
            absint(
                $attachment_id
            );


        if (
            ! $attachment_id
            || ! function_exists(
                'jfa_attachment_is_private'
            )
            || ! jfa_attachment_is_private(
                $attachment_id
            )
        ) {
            continue;
        }


        $private_ids[] =
            $attachment_id;
    }


    return array_values(
        array_unique(
            $private_ids
        )
    );
}


/**
 * Filtrera Media Library endast när Archive Profile ber om
 * publika brandingbilder.
 */
function jfa_archive_profile_media_query_args(
    $query
) {

    if (
        ! current_user_can(
            'jfa_manage_settings'
        )
    ) {
        return $query;
    }


    $request_query =
        isset( $_REQUEST['query'] )
        && is_array(
            $_REQUEST['query']
        )
            ? wp_unslash(
                $_REQUEST['query']
            )
            : array();


    if (
        empty(
            $request_query[
                'jfa_archive_profile_public'
            ]
        )
    ) {
        return $query;
    }


    /*
     * Den egna flaggan används bara för routing av denna
     * filterlogik och ska inte skickas vidare som WP_Query-
     * argument.
     */
    unset(
        $query[
            'jfa_archive_profile_public'
        ]
    );


    $private_ids =
        jfa_archive_profile_private_attachment_ids();


    if ( ! $private_ids ) {
        return $query;
    }


    $excluded =
        isset( $query['post__not_in'] )
        && is_array(
            $query['post__not_in']
        )
            ? array_map(
                'absint',
                $query['post__not_in']
            )
            : array();


    $query['post__not_in'] =
        array_values(
            array_unique(
                array_merge(
                    $excluded,
                    $private_ids
                )
            )
        );


    return $query;
}

add_filter(
    'ajax_query_attachments_args',
    'jfa_archive_profile_media_query_args',
    20
);


/**
 * Assets för Archive Profile på settings-sidan.
 */
function jfa_settings_admin_assets(
    $hook_suffix
) {

    unset(
        $hook_suffix
    );


    $page =
        isset( $_GET['page'] )
            ? sanitize_key(
                wp_unslash(
                    $_GET['page']
                )
            )
            : '';


    if ( $page !== 'jfa-settings' ) {
        return;
    }


    wp_enqueue_media();


    $css_path =
        dirname( __DIR__ )
        . '/assets/css/settings-admin.css';

    $js_path =
        dirname( __DIR__ )
        . '/assets/js/settings-admin.js';


    wp_enqueue_style(
        'jfa-settings-admin',
        plugins_url(
            '../assets/css/settings-admin.css',
            __FILE__
        ),
        array(),
        file_exists( $css_path )
            ? (string)
                filemtime(
                    $css_path
                )
            : JFA_VERSION
    );


    wp_enqueue_script(
        'jfa-settings-admin',
        plugins_url(
            '../assets/js/settings-admin.js',
            __FILE__
        ),
        array(
            'jquery',
        ),
        file_exists( $js_path )
            ? (string)
                filemtime(
                    $js_path
                )
            : JFA_VERSION,
        true
    );
}

add_action(
    'admin_enqueue_scripts',
    'jfa_settings_admin_assets',
    20
);


/**
 * Lägg till inställningssidan i JFA-admin.
 */
function jfa_settings_admin_menu() {

    add_submenu_page(
        'jfa-admin',
        __(
            'Settings',
            'family-archive'
        ),
        __(
            'Settings',
            'family-archive'
        ),
        'jfa_manage_settings',
        'jfa-settings',
        'jfa_settings_admin_page'
    );
}

add_action(
    'admin_menu',
    'jfa_settings_admin_menu',
    90
);


/**
 * Rendera inställningssidan.
 */
function jfa_settings_admin_page() {

    if (
        ! current_user_can(
            'jfa_manage_settings'
        )
    ) {
        return;
    }

    $settings = jfa_get_settings();


    $logo_attachment_id =
        jfa_get_archive_logo_attachment_id();

    $logo_url =
        jfa_get_archive_logo_url(
            'medium'
        );


    $favicon_attachment_id =
        jfa_get_archive_favicon_attachment_id();

    $favicon_url =
        jfa_get_archive_favicon_url();


    $profile_colors =
        jfa_get_archive_profile_colors();


    $profile_color_labels =
        array(
            'background' =>
                __(
                    'Background',
                    'family-archive'
                ),

            'heading' =>
                __(
                    'Headings',
                    'family-archive'
                ),

            'primary' =>
                __(
                    'Primary accent',
                    'family-archive'
                ),

            'secondary' =>
                __(
                    'Secondary accent',
                    'family-archive'
                ),

            'accent' =>
                __(
                    'Supporting accent',
                    'family-archive'
                ),
        );


    $slug_labels = array(
        'archive' =>
            __(
                'Archive home',
                'family-archive'
            ),

        'people' =>
            __(
                'People',
                'family-archive'
            ),

        'photos' =>
            __(
                'Photos',
                'family-archive'
            ),

        'albums' =>
            __(
                'Albums',
                'family-archive'
            ),

        'documents' =>
            __(
                'Documents',
                'family-archive'
            ),

        'tree' =>
            __(
                'Family tree',
                'family-archive'
            ),

        'contribute' =>
            __(
                'Contribute',
                'family-archive'
            ),
    );


    $content_slug_labels = array(
        'person' =>
            __(
                'Person',
                'family-archive'
            ),

        'photo' =>
            __(
                'Photo',
                'family-archive'
            ),

        'album' =>
            __(
                'Album',
                'family-archive'
            ),

        'document' =>
            __(
                'Document',
                'family-archive'
            ),

        'document_type' =>
            __(
                'Document type',
                'family-archive'
            ),
    );

    ?>

    <div class="wrap">

        <h1><?php
            esc_html_e(
                'Family Archive Settings',
                'family-archive'
            );
        ?></h1>

        <form
            method="post"
            action="options.php"
        >

            <?php
            settings_fields(
                'jfa_settings_group'
            );
            ?>

            <h2>
                <?php
                esc_html_e(
                    'Archive profile',
                    'family-archive'
                );
                ?>
            </h2>

            <p>
                <?php
                esc_html_e(
                    'Configure the archive name and visual identity. Branding images are public WordPress media and must not contain private family material.',
                    'family-archive'
                );
                ?>
            </p>

            <table class="form-table" role="presentation">

                <tr>
                    <th scope="row">
                        <label for="jfa_archive_name">
                            <?php
                                esc_html_e(
                                    'Archive name',
                                    'family-archive'
                                );
                            ?>
                        </label>
                    </th>

                    <td>
                        <input
                            id="jfa_archive_name"
                            class="regular-text"
                            type="text"
                            name="jfa_settings[archive_name]"
                            value="<?php
                                echo esc_attr(
                                    $settings['archive_name']
                                );
                            ?>"
                        >
                    </td>
                </tr>


                <tr>
                    <th scope="row">
                        <?php
                        esc_html_e(
                            'Logo',
                            'family-archive'
                        );
                        ?>
                    </th>

                    <td>
                        <div
                            class="jfa-profile-media-control"
                            data-jfa-media-control
                            data-jfa-media-title="<?php
                                echo esc_attr__(
                                    'Choose archive logo',
                                    'family-archive'
                                );
                            ?>"
                            data-jfa-media-button="<?php
                                echo esc_attr__(
                                    'Use as archive logo',
                                    'family-archive'
                                );
                            ?>"
                        >
                            <input
                                type="hidden"
                                id="jfa_logo_attachment_id"
                                name="jfa_settings[logo_attachment_id]"
                                value="<?php
                                    echo esc_attr(
                                        $logo_attachment_id
                                    );
                                ?>"
                                data-jfa-media-id
                            >

                            <div
                                class="jfa-profile-media-preview"
                                data-jfa-media-preview
                                <?php
                                if ( $logo_url === '' ) {
                                    echo 'hidden';
                                }
                                ?>
                            >
                                <?php if ( $logo_url !== '' ) : ?>
                                    <img
                                        src="<?php
                                            echo esc_url(
                                                $logo_url
                                            );
                                        ?>"
                                        alt=""
                                    >
                                <?php endif; ?>
                            </div>

                            <button
                                type="button"
                                class="button button-secondary"
                                data-jfa-media-select
                            >
                                <?php
                                esc_html_e(
                                    'Choose logo',
                                    'family-archive'
                                );
                                ?>
                            </button>

                            <button
                                type="button"
                                class="button button-link-delete"
                                data-jfa-media-remove
                                <?php
                                if ( ! $logo_attachment_id ) {
                                    echo 'hidden';
                                }
                                ?>
                            >
                                <?php
                                esc_html_e(
                                    'Remove logo',
                                    'family-archive'
                                );
                                ?>
                            </button>
                        </div>

                        <p class="description">
                            <?php
                            esc_html_e(
                                'Displayed by Family Archive instead of the built-in archive mark when configured.',
                                'family-archive'
                            );
                            ?>
                        </p>
                    </td>
                </tr>


                <tr>
                    <th scope="row">
                        <?php
                        esc_html_e(
                            'Favicon',
                            'family-archive'
                        );
                        ?>
                    </th>

                    <td>
                        <div
                            class="jfa-profile-media-control"
                            data-jfa-media-control
                            data-jfa-media-title="<?php
                                echo esc_attr__(
                                    'Choose archive favicon',
                                    'family-archive'
                                );
                            ?>"
                            data-jfa-media-button="<?php
                                echo esc_attr__(
                                    'Use as archive favicon',
                                    'family-archive'
                                );
                            ?>"
                        >
                            <input
                                type="hidden"
                                id="jfa_favicon_attachment_id"
                                name="jfa_settings[favicon_attachment_id]"
                                value="<?php
                                    echo esc_attr(
                                        $favicon_attachment_id
                                    );
                                ?>"
                                data-jfa-media-id
                            >

                            <div
                                class="jfa-profile-media-preview"
                                data-jfa-media-preview
                                <?php
                                if ( $favicon_url === '' ) {
                                    echo 'hidden';
                                }
                                ?>
                            >
                                <?php if ( $favicon_url !== '' ) : ?>
                                    <img
                                        src="<?php
                                            echo esc_url(
                                                $favicon_url
                                            );
                                        ?>"
                                        alt=""
                                    >
                                <?php endif; ?>
                            </div>

                            <button
                                type="button"
                                class="button button-secondary"
                                data-jfa-media-select
                            >
                                <?php
                                esc_html_e(
                                    'Choose favicon',
                                    'family-archive'
                                );
                                ?>
                            </button>

                            <button
                                type="button"
                                class="button button-link-delete"
                                data-jfa-media-remove
                                <?php
                                if (
                                    ! $favicon_attachment_id
                                ) {
                                    echo 'hidden';
                                }
                                ?>
                            >
                                <?php
                                esc_html_e(
                                    'Remove favicon',
                                    'family-archive'
                                );
                                ?>
                            </button>
                        </div>

                        <p class="description">
                            <?php
                            esc_html_e(
                                'Used in the browser tab on Family Archive pages without changing the WordPress site icon.',
                                'family-archive'
                            );
                            ?>
                        </p>
                    </td>
                </tr>


                <tr>
                    <th scope="row">
                        <?php
                        esc_html_e(
                            'Colours',
                            'family-archive'
                        );
                        ?>
                    </th>

                    <td>
                        <div class="jfa-profile-colors">

                            <?php foreach (
                                $profile_color_labels
                                as $color_key => $label
                            ) : ?>

                                <div class="jfa-profile-color">

                                    <input
                                        type="color"
                                        id="jfa_profile_color_picker_<?php
                                            echo esc_attr(
                                                $color_key
                                            );
                                        ?>"
                                        value="<?php
                                            echo esc_attr(
                                                $profile_colors[
                                                    $color_key
                                                ]
                                            );
                                        ?>"
                                        aria-label="<?php
                                            echo esc_attr(
                                                $label
                                            );
                                        ?>"
                                        data-jfa-color-picker
                                    >

                                    <div class="jfa-profile-color-fields">

                                        <label
                                            for="jfa_profile_color_<?php
                                                echo esc_attr(
                                                    $color_key
                                                );
                                            ?>"
                                        >
                                            <?php
                                            echo esc_html(
                                                $label
                                            );
                                            ?>
                                        </label>

                                        <input
                                            type="text"
                                            id="jfa_profile_color_<?php
                                                echo esc_attr(
                                                    $color_key
                                                );
                                            ?>"
                                            class="regular-text code"
                                            name="jfa_settings[colors][<?php
                                                echo esc_attr(
                                                    $color_key
                                                );
                                            ?>]"
                                            value="<?php
                                                echo esc_attr(
                                                    $profile_colors[
                                                        $color_key
                                                    ]
                                                );
                                            ?>"
                                            maxlength="7"
                                            pattern="#[0-9A-Fa-f]{6}"
                                            placeholder="#FFFFFF"
                                            spellcheck="false"
                                            autocomplete="off"
                                            data-jfa-color-text
                                        >

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                        <p class="description">
                            <?php
                            esc_html_e(
                                'These colours control the common Family Archive design variables. Some older views still use fixed colours and will be migrated later.',
                                'family-archive'
                            );
                            ?>
                        </p>
                    </td>
                </tr>

            </table>


            <h2>
                <?php
                esc_html_e(
                    'Website homepage',
                    'family-archive'
                );
                ?>
            </h2>

            <p>
                <?php
                esc_html_e(
                    'Choose whether Family Archive should be the main website or remain a separate section of the WordPress site.',
                    'family-archive'
                );
                ?>
            </p>

            <table class="form-table" role="presentation">

                <tr>
                    <th scope="row">
                        <?php
                        esc_html_e(
                            'Homepage behaviour',
                            'family-archive'
                        );
                        ?>
                    </th>

                    <td>

                        <fieldset>

                            <label>

                                <input
                                    type="radio"
                                    name="jfa_settings[homepage_mode]"
                                    value="archive"
                                    <?php
                                    checked(
                                        jfa_get_homepage_mode(),
                                        'archive'
                                    );
                                    ?>
                                >

                                <strong>
                                    <?php
                                    esc_html_e(
                                        'Use Family Archive as the website homepage',
                                        'family-archive'
                                    );
                                    ?>
                                </strong>

                            </label>

                            <p class="description">
                                <?php
                                esc_html_e(
                                    'Visitors to the main website address see Family Archive. Existing WordPress homepage settings are preserved and return unchanged if this option is later disabled.',
                                    'family-archive'
                                );
                                ?>
                            </p>


                            <br>


                            <label>

                                <input
                                    type="radio"
                                    name="jfa_settings[homepage_mode]"
                                    value="wordpress"
                                    <?php
                                    checked(
                                        jfa_get_homepage_mode(),
                                        'wordpress'
                                    );
                                    ?>
                                >

                                <strong>
                                    <?php
                                    esc_html_e(
                                        'Keep the existing WordPress homepage',
                                        'family-archive'
                                    );
                                    ?>
                                </strong>

                            </label>

                            <p class="description">
                                <?php
                                printf(
                                    /* translators: %s: URL to the standalone Family Archive page. */
                                    esc_html__(
                                        'Family Archive remains available at %s.',
                                        'family-archive'
                                    ),
                                    esc_html(
                                        jfa_get_standalone_route_url(
                                        'archive'
                                    )
                                    )
                                );
                                ?>
                            </p>

                        </fieldset>

                    </td>
                </tr>

            </table>


            <h2>
                <?php
                esc_html_e(
                    'Homepage text',
                    'family-archive'
                );
                ?>
            </h2>

            <p>
                <?php
                esc_html_e(
                    'Customize the main introduction on the signed-in archive homepage. Leave a field blank to use Family Archive’s translated default text.',
                    'family-archive'
                );
                ?>
            </p>

            <table class="form-table" role="presentation">

                <tr>
                    <th scope="row">
                        <label for="jfa_home_heading">
                            <?php
                            esc_html_e(
                                'Main heading',
                                'family-archive'
                            );
                            ?>
                        </label>
                    </th>

                    <td>
                        <input
                            id="jfa_home_heading"
                            class="regular-text"
                            type="text"
                            name="jfa_settings[home_heading]"
                            value="<?php
                                echo esc_attr(
                                    isset(
                                        $settings[
                                            'home_heading'
                                        ]
                                    )
                                        ? $settings[
                                            'home_heading'
                                        ]
                                        : ''
                                );
                            ?>"
                            placeholder="<?php
                                echo esc_attr(
                                    jfa_get_homepage_text(
                                        'heading'
                                    )
                                );
                            ?>"
                        >
                    </td>
                </tr>


                <tr>
                    <th scope="row">
                        <label for="jfa_home_emphasis">
                            <?php
                            esc_html_e(
                                'Emphasized line',
                                'family-archive'
                            );
                            ?>
                        </label>
                    </th>

                    <td>
                        <input
                            id="jfa_home_emphasis"
                            class="regular-text"
                            type="text"
                            name="jfa_settings[home_emphasis]"
                            value="<?php
                                echo esc_attr(
                                    isset(
                                        $settings[
                                            'home_emphasis'
                                        ]
                                    )
                                        ? $settings[
                                            'home_emphasis'
                                        ]
                                        : ''
                                );
                            ?>"
                            placeholder="<?php
                                echo esc_attr(
                                    jfa_get_homepage_text(
                                        'emphasis'
                                    )
                                );
                            ?>"
                        >
                    </td>
                </tr>


                <tr>
                    <th scope="row">
                        <label for="jfa_home_intro">
                            <?php
                            esc_html_e(
                                'Introduction',
                                'family-archive'
                            );
                            ?>
                        </label>
                    </th>

                    <td>
                        <textarea
                            id="jfa_home_intro"
                            class="large-text"
                            name="jfa_settings[home_intro]"
                            rows="4"
                            placeholder="<?php
                                echo esc_attr(
                                    jfa_get_homepage_text(
                                        'intro'
                                    )
                                );
                            ?>"
                        ><?php
                            echo esc_textarea(
                                isset(
                                    $settings[
                                        'home_intro'
                                    ]
                                )
                                    ? $settings[
                                        'home_intro'
                                    ]
                                    : ''
                            );
                        ?></textarea>

                        <p class="description">
                            <?php
                            esc_html_e(
                                'Only this introductory homepage text is configurable in this release. Navigation, buttons, section headings, and other interface text remain part of Family Archive.',
                                'family-archive'
                            );
                            ?>
                        </p>
                    </td>
                </tr>

            </table>


            <h2><?php
                esc_html_e(
                    'Routes',
                    'family-archive'
                );
            ?></h2>

            <p>
                <?php
                    esc_html_e(
                        'These slugs control the public archive routes.',
                        'family-archive'
                    );
                ?>
            </p>

            <table class="form-table" role="presentation">

                <?php
                foreach (
                    $slug_labels
                    as $route => $label
                ) :
                    ?>

                    <tr>
                        <th scope="row">

                            <label
                                for="jfa_slug_<?php
                                    echo esc_attr(
                                        $route
                                    );
                                ?>"
                            >
                                <?php
                                echo esc_html(
                                    $label
                                );
                                ?>
                            </label>

                        </th>

                        <td>

                            <input
                                id="jfa_slug_<?php
                                    echo esc_attr(
                                        $route
                                    );
                                ?>"
                                class="regular-text"
                                type="text"
                                name="jfa_settings[slugs][<?php
                                    echo esc_attr(
                                        $route
                                    );
                                ?>]"
                                value="<?php
                                    echo esc_attr(
                                        $settings[
                                            'slugs'
                                        ][
                                            $route
                                        ]
                                    );
                                ?>"
                            >

                        </td>
                    </tr>

                <?php endforeach; ?>

            </table>

            <h2><?php
                esc_html_e(
                    'Content URLs',
                    'family-archive'
                );
            ?></h2>

            <p>
                URL bases for individual archive items.
                Keep these different from the overview routes above.
            </p>

            <table class="form-table" role="presentation">

                <?php
                foreach (
                    $content_slug_labels
                    as $type => $label
                ) :
                    ?>

                    <tr>
                        <th scope="row">

                            <label
                                for="jfa_content_slug_<?php
                                    echo esc_attr(
                                        $type
                                    );
                                ?>"
                            >
                                <?php
                                echo esc_html(
                                    $label
                                );
                                ?>
                            </label>

                        </th>

                        <td>

                            <input
                                id="jfa_content_slug_<?php
                                    echo esc_attr(
                                        $type
                                    );
                                ?>"
                                class="regular-text"
                                type="text"
                                name="jfa_settings[content_slugs][<?php
                                    echo esc_attr(
                                        $type
                                    );
                                ?>]"
                                value="<?php
                                    echo esc_attr(
                                        $settings[
                                            'content_slugs'
                                        ][
                                            $type
                                        ]
                                    );
                                ?>"
                            >

                        </td>
                    </tr>

                <?php endforeach; ?>

            </table>

            <?php submit_button(); ?>

        </form>

    </div>

    <?php
}
