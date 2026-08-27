<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * OUTSIDE WEBROOT STORAGE
 * =========================================================
 *
 * Privat JFA-lagring i en fysisk katalog som inte ligger
 * under webbserverns document root.
 *
 * Sökvägen kan i första hand anges genom:
 *
 * define(
 *     'JFA_PRIVATE_STORAGE_PATH',
 *     '/absolute/path/to/private/storage'
 * );
 *
 * Ett framtida onboardingflöde kan även använda optionen
 * jfa_private_storage_path.
 */
class JFA_Outside_Webroot_Storage {


    /**
     * Absolut sökväg till privat lagringsrot.
     */
    public function get_root() {

        $path = '';


        if (
            defined(
                'JFA_PRIVATE_STORAGE_PATH'
            )
        ) {

            $path =
                (string)
                constant(
                    'JFA_PRIVATE_STORAGE_PATH'
                );
        }


        if ( trim( $path ) === '' ) {

            $path =
                (string)
                get_option(
                    'jfa_private_storage_path',
                    ''
                );
        }


        $path =
            trim(
                $path
            );


        if ( $path === '' ) {
            return '';
        }


        return untrailingslashit(
            wp_normalize_path(
                $path
            )
        );
    }


    /**
     * Outside-webroot använder inte en relativ rot
     * under vanliga WordPress uploads.
     */
    public function get_relative_root() {

        return '';
    }


    /**
     * Det finns avsiktligt ingen publik URL till lagringsroten.
     */
    public function get_url_base() {

        return '';
    }


    /**
     * Mänsklig beskrivning.
     */
    public function get_description() {

        return __(
            'Storage outside the web root',
            'family-archive'
        );
    }


    /**
     * Provider-ID.
     */
    public function get_id() {

        return 'outside_webroot';
    }
}
