<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * SYSTEM HEALTH
 * =========================================================
 */


/**
 * Samla JFA:s systemkontroller.
 */

/**
 * Formatera health-status för adminvisning.
 */
function jfa_system_health_status_label( $status ) {

    switch ( $status ) {

        case 'ok':
            return '✓ OK';

        case 'warning':
            return '⚠ Warning';

        case 'error':
            return '✕ Error';

        default:
            return '—';
    }
}


function jfa_get_system_health_checks() {

    $checks = array();


    /*
     * Privat lagring
     */
    $storage =
        jfa_private_storage_capabilities();


    if (
        empty(
            $storage['writable']
        )
    ) {

        $checks[] = array(
            'id'      => 'private_storage',
            'status'  => 'error',
            'message' => 'Private storage is not writable.',
        );

    } elseif (
        isset(
            $storage['direct_access_blocked']
        )
        && $storage['direct_access_blocked'] === false
    ) {

        $checks[] = array(
            'id'      => 'private_storage',
            'status'  => 'warning',
            'message' => 'Private storage protection could not be verified.',
        );

    } else {

        $checks[] = array(
            'id'      => 'private_storage',
            'status'  => 'ok',
            'message' => 'Private storage is protected.',
        );
    }


    /*
     * WordPress uploads
     */
    $uploads =
        wp_get_upload_dir();


    if (
        empty(
            $uploads['basedir']
        )
        || ! is_dir(
            $uploads['basedir']
        )
    ) {

        $checks[] = array(
            'id'      => 'uploads',
            'status'  => 'error',
            'message' => 'WordPress uploads directory is missing.',
        );

    } elseif (
        ! is_writable(
            $uploads['basedir']
        )
    ) {

        $checks[] = array(
            'id'      => 'uploads',
            'status'  => 'warning',
            'message' => 'WordPress uploads directory is not writable.',
        );

    } else {

        $checks[] = array(
            'id'      => 'uploads',
            'status'  => 'ok',
            'message' => 'WordPress uploads directory is available.',
        );
    }



    /*
     * Genealogy provider
     */
    $provider =
        jfa_get_current_genealogy_provider();


    if (
        ! $provider
        instanceof JFA_Genealogy_Provider_Interface
    ) {

        $checks[] = array(
            'id'      => 'genealogy_provider',
            'status'  => 'warning',
            'message' => 'No genealogy provider is available.',
        );

    } elseif (
        ! $provider->is_available()
    ) {

        $checks[] = array(
            'id'      => 'genealogy_provider',
            'status'  => 'warning',
            'message' => 'Genealogy provider is loaded but unavailable.',
        );

    } else {

        $checks[] = array(
            'id'      => 'genealogy_provider',
            'status'  => 'ok',
            'message' => 'Genealogy provider is available.',
        );
    }



    /*
     * Databasversion
     */
    $installed =
        (string) get_option(
            'jfa_db_version',
            '0'
        );


    if (
        version_compare(
            $installed,
            JFA_DB_VERSION,
            '<'
        )
    ) {

        $checks[] = array(
            'id'      => 'database',
            'status'  => 'warning',
            'message' => 'Database upgrade is required.',
        );

    } else {

        $checks[] = array(
            'id'      => 'database',
            'status'  => 'ok',
            'message' => 'Database version is current.',
        );
    }


    return $checks;
}
