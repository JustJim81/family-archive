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
