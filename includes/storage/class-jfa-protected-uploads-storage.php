<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * PROTECTED UPLOADS STORAGE
 * =========================================================
 *
 * Första JFA storage provider.
 *
 * Representerar nuvarande lagring under WordPress uploads.
 */
class JFA_Protected_Uploads_Storage {


    /**
     * Absolut sökväg till privat lagringsrot.
     */
    public function get_root() {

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
        . '/jfa-private';
    }


    /**
     * Relativ rot under WordPress uploads.
     */
    public function get_relative_root() {

        return '/jfa-private';
    }



    /**
     * URL-bas som motsvarar privat lagringsrot.
     */
    public function get_url_base() {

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
        . '/jfa-private';
    }



    /**
     * Mänsklig beskrivning av storage-providern.
     */
    public function get_description() {

        return 'Protected WordPress uploads';
    }



    /**
     * Provider-ID.
     */
    public function get_id() {

        return 'protected_uploads';
    }
}
