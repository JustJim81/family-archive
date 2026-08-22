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
     * Active storage location
     */
    $storage_root =
        jfa_get_private_storage_provider()->get_root();


    if (
        empty(
            $storage_root
        )
        || ! is_dir(
            $storage_root
        )
    ) {

        $checks[] = array(
            'id'      => 'uploads',
            'status'  => 'error',
            'message' => 'Private storage directory is missing.',
        );

    } elseif (
        ! is_writable(
            $storage_root
        )
    ) {

        $checks[] = array(
            'id'      => 'uploads',
            'status'  => 'warning',
            'message' => 'Private storage directory is not writable.',
        );

    } else {

        $checks[] = array(
            'id'      => 'uploads',
            'status'  => 'ok',
            'message' => 'Private storage directory is available.',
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
     * People database
     */
    if (
        ! post_type_exists(
            'jfa_person'
        )
    ) {

        $checks[] = array(
            'id'      => 'people',
            'status'  => 'error',
            'message' => 'People database is unavailable.',
        );

    } else {

        $people_count =
            wp_count_posts(
                'jfa_person'
            );

        $published =
            isset(
                $people_count->publish
            )
            ? (int) $people_count->publish
            : 0;


        if (
            $published === 0
        ) {

            $checks[] = array(
                'id'      => 'people',
                'status'  => 'warning',
                'message' => 'No people have been imported yet.',
            );

        } else {

            $checks[] = array(
                'id'      => 'people',
                'status'  => 'ok',
                'message' =>
                    'People database contains '
                    . $published
                    . ' people.',
            );
        }
    }



    /*
     * Media archive
     */
    $media_types =
        array(
            'jfa_photo',
            'jfa_album',
            'jfa_archive',
        );

    $missing_media_type = false;

    foreach (
        $media_types
        as $type
    ) {

        if (
            ! post_type_exists(
                $type
            )
        ) {
            $missing_media_type = true;
            break;
        }
    }


    if (
        $missing_media_type
    ) {

        $checks[] = array(
            'id'      => 'media',
            'status'  => 'error',
            'message' => 'Media archive is unavailable.',
        );

    } else {

        $photos =
            wp_count_posts(
                'jfa_photo'
            );

        $photo_count =
            isset(
                $photos->publish
            )
            ? (int) $photos->publish
            : 0;


        if (
            $photo_count === 0
        ) {

            $checks[] = array(
                'id'      => 'media',
                'status'  => 'warning',
                'message' => 'No photos have been uploaded yet.',
            );

        } else {

            $checks[] = array(
                'id'      => 'media',
                'status'  => 'ok',
                'message' =>
                    'Photo archive contains '
                    . $photo_count
                    . ' photos.',
            );
        }
    }



    /*
     * Permissions
     */
    $capability =
        'jfa_access_admin';


    $roles =
        wp_roles();


    $capability_registered = false;


    if (
        $roles
        instanceof WP_Roles
    ) {

        foreach (
            $roles->roles
            as $role
        ) {

            if (
                isset(
                    $role['capabilities'][$capability]
                )
                && $role['capabilities'][$capability]
            ) {
                $capability_registered = true;
                break;
            }
        }
    }


    if (
        ! $capability_registered
    ) {

        $checks[] = array(
            'id'      => 'permissions',
            'status'  => 'error',
            'message' => 'JFA administration capability is not registered.',
        );

    } else {

        $users =
            get_users(
                array(
                    'meta_key' => $capability,
                )
            );


        $admin_users = 0;


        foreach (
            get_users()
            as $user
        ) {

            if (
                user_can(
                    $user->ID,
                    $capability
                )
            ) {
                $admin_users++;
            }
        }


        if (
            $admin_users === 0
        ) {

            $checks[] = array(
                'id'      => 'permissions',
                'status'  => 'warning',
                'message' => 'No users have JFA administration capability.',
            );

        } else {

            $checks[] = array(
                'id'      => 'permissions',
                'status'  => 'ok',
                'message' =>
                    'JFA permissions are registered with '
                    . $admin_users
                    . ' administrator(s).',
            );
        }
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
