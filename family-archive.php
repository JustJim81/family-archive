<?php
/**
 * Plugin Name: Family Archive
 * Description: Private family archive with genealogy, photos, documents, stories, and contributions.
 * Version: 0.6.0-rc1
 * Requires at least: 6.2
 * Requires PHP: 8.0
 * Author: Jimmi
 * Author URI: https://codeberg.org/Jimmi
 * Plugin URI: https://codeberg.org/Jimmi/family-archive
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: family-archive
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define(
    'JFA_VERSION',
    '0.6.0-rc1'
);

define(
    'JFA_DB_VERSION',
    '19'
);

define(
    'JFA_PLUGIN_FILE',
    __FILE__
);

require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/genealogy-provider.php';


require_once __DIR__ . '/includes/capabilities.php';
require_once __DIR__ . '/includes/person-names.php';
require_once __DIR__ . '/includes/native-relations.php';
require_once __DIR__ . '/includes/events.php';
require_once __DIR__ . '/includes/genealogy-imports.php';
require_once __DIR__ . '/includes/person-removal.php';
require_once __DIR__ . '/includes/material-provenance.php';
require_once __DIR__ . '/includes/photo-model.php';
require_once __DIR__ . '/includes/photo-folders.php';
require_once __DIR__ . '/includes/person-removal-admin.php';
require_once __DIR__ . '/includes/gedcom-reader.php';
require_once __DIR__ . '/includes/gedcom-normalizer.php';
require_once __DIR__ . '/includes/gedcom-import-planner.php';
require_once __DIR__ . '/includes/gedcom-person-writer.php';
require_once __DIR__ . '/includes/gedcom-name-writer.php';
require_once __DIR__ . '/includes/gedcom-relation-writer.php';
require_once __DIR__ . '/includes/gedcom-event-writer.php';
require_once __DIR__ . '/includes/gedcom-importer.php';
require_once __DIR__ . '/includes/installer.php';
require_once __DIR__ . '/includes/onboarding.php';
require_once __DIR__ . '/includes/parent-relations.php';
require_once __DIR__ . '/includes/persons.php';
require_once __DIR__ . '/includes/providers/class-jfa-native-genealogy-provider.php';
require_once __DIR__ . '/includes/person-overview.php';
require_once __DIR__ . '/includes/tree.php';
require_once __DIR__ . '/includes/chronology.php';
require_once __DIR__ . '/includes/archive.php';
require_once __DIR__ . '/includes/person-archive.php';
require_once __DIR__ . '/includes/person-timeline.php';
require_once __DIR__ . '/includes/photos.php';
require_once __DIR__ . '/includes/albums.php';
require_once __DIR__ . '/includes/album-overview.php';
require_once __DIR__ . '/includes/photo-overview.php';
require_once __DIR__ . '/includes/photo-manager-admin.php';
require_once __DIR__ . '/includes/photo-ingest-admin.php';
require_once __DIR__ . '/includes/document-manager-admin.php';
require_once __DIR__ . '/includes/document-ingest-admin.php';
require_once __DIR__ . '/includes/access.php';
require_once __DIR__ . '/includes/review.php';
require_once __DIR__ . '/includes/photo-identifications.php';
require_once __DIR__ . '/includes/photo-identifications-admin.php';
require_once __DIR__ . '/includes/stories.php';
require_once __DIR__ . '/includes/stories-admin.php';
require_once __DIR__ . '/includes/review-admin.php';
require_once __DIR__ . '/includes/gedcom-import-admin.php';
require_once __DIR__ . '/includes/users-admin.php';
require_once __DIR__ . '/includes/navigation.php';
require_once __DIR__ . '/includes/person-photos.php';
require_once __DIR__ . '/includes/photo-slugs.php';
require_once __DIR__ . '/includes/storage/class-jfa-protected-uploads-storage.php';
require_once __DIR__ . '/includes/storage/class-jfa-outside-webroot-storage.php';
require_once __DIR__ . '/includes/private-storage.php';
require_once __DIR__ . '/includes/private-media.php';
require_once __DIR__ . '/includes/archive-download.php';
require_once __DIR__ . '/includes/private-uploads.php';
require_once __DIR__ . '/includes/contributions.php';
require_once __DIR__ . '/includes/contributions-admin.php';
require_once __DIR__ . '/includes/contribution-page.php';
require_once __DIR__ . '/includes/archive-overview.php';
require_once __DIR__ . '/includes/admin-navigation.php';
require_once __DIR__ . '/includes/system-status-admin.php';
require_once __DIR__ . '/includes/system-health.php';

function jfa_admin_menu() {

    add_menu_page(
        __(
            'Family Archive',
            'family-archive'
        ),
        __(
            'Family Archive',
            'family-archive'
        ),
        'jfa_access_admin',
        'jfa-admin',
        'jfa_admin_page',
        'dashicons-groups',
        30
    );
}

add_action( 'admin_menu', 'jfa_admin_menu' );

function jfa_admin_page() {

    if (
        ! current_user_can(
            'jfa_access_admin'
        )
    ) {
        return;
    }


    $provider =
        jfa_get_current_genealogy_provider();

    $provider_name = '';
    $provider_available = false;


    if (
        $provider
        instanceof JFA_Genealogy_Provider_Interface
    ) {

        $provider_name = trim(
            (string) $provider->get_name()
        );


        if ( $provider_name === '' ) {

            $provider_name =
                (string) $provider->get_id();
        }


        $provider_available =
            $provider->is_available();
    }


    echo '<div class="wrap">';

    echo '<h1>';
    echo esc_html__(
        'Family Archive',
        'family-archive'
    );
    echo '</h1>';

    if (
        $provider
        instanceof JFA_Genealogy_Provider_Interface
    ) {

        echo '<p>';

        echo esc_html__(
            'Genealogy engine:',
            'family-archive'
        );

        echo ' <strong>';
        echo esc_html( $provider_name );
        echo '</strong> — ';


        if ( $provider_available ) {

            echo '<span style="color:#008a20;">';
            echo esc_html__(
                'Available',
                'family-archive'
            );
            echo '</span>';

        } else {

            echo '<span style="color:#b32d2e;">';
            echo esc_html__(
                'Not available',
                'family-archive'
            );
            echo '</span>';
        }

        echo '</p>';

    } else {

        echo '<div class="notice notice-warning inline"><p>';

        echo esc_html__(
            'The native genealogy engine is not available.',
            'family-archive'
        );

        echo '</p></div>';
    }


    echo '</div>';
}
function jfa_person_template( $template ) {

    if ( is_singular( 'jfa_person' ) ) {
        $custom_template =
            __DIR__ . '/templates/person.php';

        if ( file_exists( $custom_template ) ) {
            return $custom_template;
        }
    }

    return $template;
}

add_filter(
    'single_template',
    'jfa_person_template'
);
function jfa_enqueue_assets() {

    if ( is_singular( 'jfa_person' ) ) {
        $person_css_path =
            plugin_dir_path( __FILE__ )
            . 'assets/css/person.css';

        wp_enqueue_style(
            'jfa-person',
            plugins_url(
                'assets/css/person.css',
                __FILE__
            ),
            array(),
            file_exists( $person_css_path )
                ? (string) filemtime( $person_css_path )
                : JFA_VERSION
        );
    }
}

add_action(
    'wp_enqueue_scripts',
    'jfa_enqueue_assets'
);

/**
 * =========================================================
 * GEMENSAMMA FRONTENDFORMULÄR
 * Punkt 8G
 * =========================================================
 */

function jfa_enqueue_form_assets() {

    $use_forms =
        is_singular(
            array(
                'jfa_person',
                'jfa_photo',
                'jfa_archive',
            )
        );

    if (
        function_exists(
            'jfa_is_contribution_page'
        )
        && jfa_is_contribution_page()
    ) {
        $use_forms = true;
    }

    if ( ! $use_forms ) {
        return;
    }

    $forms_css_path =
        plugin_dir_path( __FILE__ )
        . 'assets/css/forms.css';

    wp_enqueue_style(
        'jfa-forms',
        plugins_url(
            'assets/css/forms.css',
            __FILE__
        ),
        array(),
        file_exists( $forms_css_path )
            ? (string) filemtime(
                $forms_css_path
            )
            : JFA_VERSION
    );
}

add_action(
    'wp_enqueue_scripts',
    'jfa_enqueue_form_assets',
    50
);


function jfa_archive_template( $template ) {

    if ( is_singular( 'jfa_archive' ) ) {

        $custom_template =
            __DIR__ . '/templates/archive.php';

        if ( file_exists( $custom_template ) ) {
            return $custom_template;
        }
    }

    return $template;
}

add_filter(
    'single_template',
    'jfa_archive_template'
);
function jfa_enqueue_archive_assets() {

    if ( ! is_singular( 'jfa_archive' ) ) {
        return;
    }

    $archive_css_path =
        __DIR__
        . '/assets/css/archive.css';

    $archive_viewer_js_path =
        __DIR__
        . '/assets/js/archive-viewer.js';

    wp_enqueue_style(
        'jfa-archive',
        plugins_url(
            'assets/css/archive.css',
            __FILE__
        ),
        array(),
        file_exists( $archive_css_path )
            ? (string) filemtime(
                $archive_css_path
            )
            : JFA_VERSION
    );

    wp_enqueue_script(
        'jfa-archive-viewer',
        plugins_url(
            'assets/js/archive-viewer.js',
            __FILE__
        ),
        array(),
        file_exists( $archive_viewer_js_path )
            ? (string) filemtime(
                $archive_viewer_js_path
            )
            : JFA_VERSION,
        true
    );
}

add_action(
    'wp_enqueue_scripts',
    'jfa_enqueue_archive_assets'
);
function jfa_photo_template( $template ) {

    if ( is_singular( 'jfa_photo' ) ) {

        $custom_template =
            __DIR__ . '/templates/photo.php';

        if ( file_exists( $custom_template ) ) {
            return $custom_template;
        }
    }

    return $template;
}

add_filter(
    'single_template',
    'jfa_photo_template'
);
function jfa_enqueue_photo_assets() {

    if ( ! is_singular( 'jfa_photo' ) ) {
        return;
    }

    $photo_css_path =
        plugin_dir_path( __FILE__ )
        . 'assets/css/photo.css';

    wp_enqueue_style(
        'jfa-photo',
        plugins_url(
            'assets/css/photo.css',
            __FILE__
        ),
        array(),
        file_exists( $photo_css_path )
            ? (string) filemtime(
                $photo_css_path
            )
            : JFA_VERSION
    );
}

add_action(
    'wp_enqueue_scripts',
    'jfa_enqueue_photo_assets'
);


/**
 * =========================================================
 * FOTOALBUM FRONTEND
 * =========================================================
 */

function jfa_album_template( $template ) {

    if ( is_singular( 'jfa_album' ) ) {

        $custom_template =
            __DIR__
            . '/templates/album.php';

        if (
            file_exists(
                $custom_template
            )
        ) {
            return $custom_template;
        }
    }

    return $template;
}

add_filter(
    'single_template',
    'jfa_album_template'
);


function jfa_enqueue_album_assets() {

    if (
        ! is_singular(
            'jfa_album'
        )
    ) {
        return;
    }

    $album_css_path =
        plugin_dir_path( __FILE__ )
        . 'assets/css/album.css';

    $album_js_path =
        plugin_dir_path( __FILE__ )
        . 'assets/js/album-viewer.js';

    wp_enqueue_style(
        'jfa-album',
        plugins_url(
            'assets/css/album.css',
            __FILE__
        ),
        array(),
        file_exists( $album_css_path )
            ? (string) filemtime(
                $album_css_path
            )
            : JFA_VERSION
    );

    wp_enqueue_script(
        'jfa-album-viewer',
        plugins_url(
            'assets/js/album-viewer.js',
            __FILE__
        ),
        array(),
        file_exists( $album_js_path )
            ? (string) filemtime(
                $album_js_path
            )
            : JFA_VERSION,
        true
    );

    wp_localize_script(
        'jfa-album-viewer',
        'jfaAlbumViewer',
        array(
            'strings' => array(
                'counterFormat' =>
                    /* translators: 1: current image number, 2: total number of images. */
                    __(
                        '%1$d of %2$d',
                        'family-archive'
                    ),

                'peopleLabel' =>
                    __(
                        'People:',
                        'family-archive'
                    ),
            ),
        )
    );
}

add_action(
    'wp_enqueue_scripts',
    'jfa_enqueue_album_assets'
);
