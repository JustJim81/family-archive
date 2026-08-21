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


    echo '<table class="widefat striped">';


    foreach (
        jfa_get_system_health_checks()
        as $check
    ) {

        echo '<tr>';

        echo '<td>'
            . esc_html(
                $check['id']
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
