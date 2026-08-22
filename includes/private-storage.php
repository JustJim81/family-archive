<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * PRIVAT LAGRING
 * =========================================================
 *
 * Central abstraktion för var JFA:s privata filer lagras.
 *
 * Första implementationen använder fortfarande den befintliga
 * katalogen under WordPress uploads. Övrig kod ska däremot inte
 * behöva känna till den fysiska sökvägen.
 */


/**
 * Relativ rot under WordPress uploads.
 *
 * Inledande snedstreck behövs när värdet används av upload_dir.
 */
function jfa_private_storage_relative_root() {

    return '/jfa-private';
}


/**
 * Absolut sökväg till den privata lagringsroten.
 */
function jfa_private_storage_root() {

    $uploads =
        wp_get_upload_dir();

    if (
        empty(
            $uploads['basedir']
        )
    ) {
        return '';
    }

    return untrailingslashit(
        $uploads['basedir']
    )
        . jfa_private_storage_relative_root();
}


/**
 * Publik URL-bas som motsvarar lagringsroten.
 *
 * Den används endast för att testa om webbservern verkligen
 * blockerar direkt åtkomst. JFA-frontend ska fortsatt använda
 * den skyddade privata media-routen.
 */
function jfa_private_storage_url_base() {

    $uploads =
        wp_get_upload_dir();

    if (
        empty(
            $uploads['baseurl']
        )
    ) {
        return '';
    }

    return untrailingslashit(
        $uploads['baseurl']
    )
        . jfa_private_storage_relative_root();
}


/**
 * Aktiv lagringsstrategi.
 *
 * Detta är avsiktligt en egen funktion så att vi senare kan
 * införa exempelvis lagring utanför webbroten utan att övrig
 * JFA-kod behöver skrivas om.
 */
function jfa_private_storage_strategy() {

    $strategy =
        sanitize_key(
            (string) get_option(
                'jfa_private_storage_strategy',
                'protected_uploads'
            )
        );

    $allowed =
        array(
            'protected_uploads',
        );

    if (
        ! in_array(
            $strategy,
            $allowed,
            true
        )
    ) {
        return 'protected_uploads';
    }

    return $strategy;
}



/**
 * Hämta aktiv storage-provider.
 *
 * Första implementationen använder alltid
 * protected uploads.
 */
function jfa_get_private_storage_provider() {

    static $provider = null;


    if (
        $provider instanceof JFA_Protected_Uploads_Storage
    ) {
        return $provider;
    }


    $provider =
        new JFA_Protected_Uploads_Storage();


    return $provider;
}


/**
 * Beskrivning av aktiv lagringsstrategi.
 *
 * Används i adminstatus och onboarding.
 */
function jfa_private_storage_description() {

    switch (
        jfa_private_storage_strategy()
    ) {

        case 'protected_uploads':
            return __(
                'Protected WordPress uploads',
                'family-archive'
            );

        default:
            return __(
                'Unknown private storage strategy',
                'family-archive'
            );
    }
}


/**
 * Kräver strategin att webbservern blockerar direktåtkomst?
 *
 * En framtida outside_webroot-strategi behöver inte detta.
 */
function jfa_private_storage_requires_http_protection() {

    return (
        jfa_private_storage_strategy()
        === 'protected_uploads'
    );
}


/**
 * Kontrollera om aktuell strategi har verifierat
 * blockering av direkt webbåtkomst.
 */
function jfa_private_storage_has_direct_access_block() {

    if (
        ! function_exists(
            'jfa_get_private_upload_protection_status'
        )
    ) {
        return null;
    }

    $status =
        jfa_get_private_upload_protection_status();

    if (
        empty(
            $status['status']
        )
    ) {
        return null;
    }

    if (
        $status['status'] === 'protected'
    ) {
        return true;
    }

    if (
        $status['status'] === 'exposed'
    ) {
        return false;
    }

    return null;
}


/**
 * Samlad information om privat lagring.
 *
 * Detta är det framtida API:t för adminstatus,
 * onboarding och diagnostik.
 */
function jfa_private_storage_capabilities() {

    return array(
        'strategy' =>
            jfa_private_storage_strategy(),

        'description' =>
            jfa_private_storage_description(),

        'root' =>
            jfa_private_storage_root(),

        'writable' =>
            jfa_private_storage_is_writable(),

        'requires_http_protection' =>
            jfa_private_storage_requires_http_protection(),

        'direct_access_blocked' =>
            jfa_private_storage_has_direct_access_block(),
    );
}


/**
 * Kan WordPress-processen skriva till den privata lagringsroten?
 */
function jfa_private_storage_is_writable() {

    $root =
        jfa_private_storage_root();

    return (
        $root !== ''
        && is_dir( $root )
        && is_writable( $root )
    );
}
