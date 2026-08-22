<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * SYSTEM STATUS
 * =========================================================
 */

/**
 * Översätt interna health-ID:n till mänskliga namn.
 */
function jfa_system_status_health_name( $id ) {

    $names = array(
        'private_storage'     => 'Private storage',
        'uploads'             => 'WordPress uploads',
        'genealogy_provider'  => 'Genealogy provider',
        'people'              => 'People database',
        'media'               => 'Media archive',
        'permissions'         => 'Permissions',
        'database'            => 'Database',
    );


    return isset(
        $names[$id]
    )
        ? $names[$id]
        : $id;
}



/**
 * Skapa sammanfattning av health-kontroller.
 */
function jfa_system_status_health_summary( $checks ) {

    $summary = array(
        'ok'      => 0,
        'warning' => 0,
        'error'   => 0,
    );


    foreach (
        $checks
        as $check
    ) {

        if (
            isset(
                $summary[$check['status']]
            )
        ) {
            $summary[$check['status']]++;
        }
    }


    return $summary;
}



/**
 * Returnera CSS-klass för health-status.
 */
function jfa_system_status_health_class( $status ) {

    switch ( $status ) {

        case 'ok':
            return 'jfa-health-ok';

        case 'warning':
            return 'jfa-health-warning';

        case 'error':
            return 'jfa-health-error';

        default:
            return 'jfa-health-unknown';
    }
}



/**
 * Formatera booleska statusvärden för adminvisning.
 */
function jfa_system_status_format_boolean( $value ) {

    if ( $value === true ) {
        return '✓ Yes';
    }

    if ( $value === false ) {
        return '✕ No';
    }

    return '—';
}



/**
 * Ladda CSS endast på System Status-sidan.
 */
function jfa_system_status_admin_assets( $hook ) {

    if (
        ! isset( $_GET['page'] )
        || $_GET['page'] !== 'jfa-system-status'
    ) {
        return;
    }


    $css_path =
        plugin_dir_path( JFA_PLUGIN_FILE )
        . 'assets/css/system-status-admin.css';


    wp_enqueue_style(
        'jfa-system-status-admin',
        plugins_url(
            'assets/css/system-status-admin.css',
            JFA_PLUGIN_FILE
        ),
        array(),
        file_exists( $css_path )
            ? (string) filemtime( $css_path )
            : JFA_VERSION
    );
}

add_action(
    'admin_enqueue_scripts',
    'jfa_system_status_admin_assets'
);



/**
 * Visa systemstatus-sidan.
 */
function jfa_system_status_admin_page() {

    if (
        ! current_user_can(
            'jfa_access_admin'
        )
    ) {
        return;
    }


    $storage =
        jfa_private_storage_capabilities();


    echo '<div class="wrap">';


    echo '<h1>';
    echo esc_html__(
        'System Status',
        'family-archive'
    );
    echo '</h1>';


    echo '<h2>';
    echo esc_html__(
        'System Health',
        'family-archive'
    );
    echo '</h2>';


    $health_checks =
        jfa_get_system_health_checks();


    $health_summary =
        jfa_system_status_health_summary(
            $health_checks
        );


    echo '<p>';

    echo esc_html(
        sprintf(
            '%d OK, %d warning, %d error',
            $health_summary['ok'],
            $health_summary['warning'],
            $health_summary['error']
        )
    );

    echo '</p>';


    echo '<table class="widefat striped">';


    foreach (
        $health_checks
        as $check
    ) {

        echo '<tr class="'
            . esc_attr(
                jfa_system_status_health_class(
                    $check['status']
                )
            )
            . '">';

        echo '<td>'
            . esc_html(
                jfa_system_status_health_name(
                    $check['id']
                )
            )
            . '</td>';

        echo '<td>';

        echo esc_html(
            jfa_system_health_status_label(
                $check['status']
            )
        );

        echo '</td>';

        echo '<td>';

        echo esc_html(
            $check['message']
        );

        echo '</td>';

        echo '</tr>';
    }


    echo '</table>';


    echo '<h2>';
    echo esc_html__(
        'Installation',
        'family-archive'
    );
    echo '</h2>';


    echo '<table class="widefat striped">';

    foreach (
        array(
            'JFA version' =>
                JFA_VERSION,

            'Database version' =>
                JFA_DB_VERSION,

            'WordPress' =>
                get_bloginfo( 'version' ),

            'PHP' =>
                PHP_VERSION,
        )
        as $label => $value
    ) {

        echo '<tr>';

        echo '<td>'
            . esc_html( $label )
            . '</td>';

        echo '<td>'
            . esc_html( $value )
            . '</td>';

        echo '</tr>';
    }

    echo '</table>';



    echo '<h2>';
    echo esc_html__(
        'Private storage',
        'family-archive'
    );
    echo '</h2>';


    echo '<table class="widefat striped">';


    foreach (
        array(
            'strategy' =>
                'Strategy',

            'provider' =>
                'Provider',

            'description' =>
                'Description',

            'root' =>
                'Location',

            'writable' =>
                'Writable',

            'direct_access_blocked' =>
                'Direct access blocked',
        )
        as $key => $label
    ) {

        echo '<tr>';

        echo '<td>'
            . esc_html( $label )
            . '</td>';

        echo '<td>';


        if (
            ! isset(
                $storage[$key]
            )
        ) {
            echo '—';
        }

        elseif (
            is_bool(
                $storage[$key]
            )
        ) {

            echo esc_html(
                jfa_system_status_format_boolean(
                    $storage[$key]
                )
            );
        }

        else {

            echo esc_html(
                $storage[$key]
            );
        }


        echo '</td>';

        echo '</tr>';
    }


    echo '</table>';


    echo '</div>';
}
