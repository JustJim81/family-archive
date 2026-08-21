<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * ROLLER OCH CAPABILITIES
 * =========================================================
 */


/**
 * Alla capabilities som JFA själv äger.
 */
function jfa_all_capabilities() {

    return array(
        'jfa_access_admin',
        'jfa_view_archive',
        'jfa_contribute',
        'jfa_manage_content',
        'jfa_manage_people',
        'jfa_moderate',
        'jfa_manage_users',
        'jfa_manage_settings',
    );
}


/**
 * Capabilities för en vanlig familjemedlem.
 */
function jfa_family_member_capabilities() {

    return array(
        'read'             => true,
        'jfa_view_archive' => true,
        'jfa_contribute'   => true,
    );
}


/**
 * Installera eller uppdatera JFA:s roller.
 *
 * Funktionen är idempotent och kan köras igen
 * vid framtida uppgraderingar.
 */
function jfa_install_roles_and_capabilities() {

    $role = get_role(
        'jfa_family_member'
    );


    if ( ! $role ) {

        add_role(
            'jfa_family_member',
            'Family Archive Member',
            jfa_family_member_capabilities()
        );

        $role = get_role(
            'jfa_family_member'
        );
    }


    if ( $role ) {

        foreach (
            jfa_family_member_capabilities()
            as $capability => $grant
        ) {

            if ( $grant ) {
                $role->add_cap(
                    $capability
                );
            }
        }
    }


    /*
     * Administratörer får samtliga JFA-rättigheter.
     */
    $administrator = get_role(
        'administrator'
    );


    if ( $administrator ) {

        foreach (
            jfa_all_capabilities()
            as $capability
        ) {
            $administrator->add_cap(
                $capability
            );
        }
    }
}


/**
 * Central hjälpfunktion för visningsrättighet.
 */
function jfa_current_user_can_view_archive() {

    return current_user_can(
        'jfa_view_archive'
    );
}


/**
 * Central hjälpfunktion för bidragsrättighet.
 */
function jfa_current_user_can_contribute() {

    return current_user_can(
        'jfa_contribute'
    );
}


/**
 * Har aktuell användare någon administrativ JFA-rättighet?
 *
 * Används för gemensamma beteenden som wp-admin och admin bar.
 * Den ersätter inte de mer specifika capability-kontrollerna.
 */
function jfa_current_user_can_access_admin() {

    $capabilities = array(
        'jfa_access_admin',
        'jfa_manage_content',
        'jfa_manage_people',
        'jfa_moderate',
        'jfa_manage_users',
        'jfa_manage_settings',
    );

    foreach ( $capabilities as $capability ) {

        if (
            current_user_can(
                $capability
            )
        ) {
            return true;
        }
    }

    return false;
}
