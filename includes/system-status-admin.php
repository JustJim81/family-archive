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
        'Installation',
        'family-archive'
    );
    echo '</h2>';


    echo '<table class="widefat striped">';

    echo '<tr>';
    echo '<td>JFA version</td>';
    echo '<td>'
        . esc_html( JFA_VERSION )
        . '</td>';
    echo '</tr>';

    echo '<tr>';
    echo '<td>Database version</td>';
    echo '<td>'
        . esc_html( JFA_DB_VERSION )
        . '</td>';
    echo '</tr>';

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

            echo $storage[$key]
                ? '✓ Yes'
                : '✕ No';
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
