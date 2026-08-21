<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * KRONOLOGI
 * =========================================================
 *
 * Familjearkivets datumfält är medvetet fritext:
 *
 * 1953
 * ca 1980
 * sommaren 1958
 * januari 1996
 * 1927–1933
 *
 * För sortering använder vi första fyrsiffriga årtalet.
 */


/**
 * Hämta första rimliga årtal ur en datumtext.
 *
 * Returnerar heltal eller null.
 */
function jfa_chronology_year( $date ) {

    $date = trim(
        (string) $date
    );

    if ( $date === '' ) {
        return null;
    }


    if (
        preg_match(
            '/\b(1[0-9]{3}|20[0-9]{2})\b/',
            $date,
            $matches
        )
    ) {
        return (int) $matches[1];
    }


    return null;
}


/**
 * Sortera WordPress-poster efter ett datumfält.
 *
 * Äldst först.
 * Poster utan identifierbart år hamnar sist.
 */
function jfa_sort_posts_chronologically(
    $posts,
    $meta_key
) {

    if (
        ! is_array( $posts )
        || count( $posts ) < 2
    ) {
        return $posts;
    }


    usort(
        $posts,
        function ( $a, $b ) use ( $meta_key ) {

            $date_a =
                get_post_meta(
                    $a->ID,
                    $meta_key,
                    true
                );

            $date_b =
                get_post_meta(
                    $b->ID,
                    $meta_key,
                    true
                );


            $year_a =
                jfa_chronology_year(
                    $date_a
                );

            $year_b =
                jfa_chronology_year(
                    $date_b
                );


            /*
             * Båda saknar år:
             * sortera stabilt efter titel.
             */
            if (
                $year_a === null
                && $year_b === null
            ) {
                return strcasecmp(
                    $a->post_title,
                    $b->post_title
                );
            }


            /*
             * Saknat år hamnar sist.
             */
            if ( $year_a === null ) {
                return 1;
            }

            if ( $year_b === null ) {
                return -1;
            }


            /*
             * Samma år:
             * använd den ursprungliga datumtexten
             * och sedan titeln som sekundär sortering.
             */
            if ( $year_a === $year_b ) {

                $date_compare =
                    strcasecmp(
                        (string) $date_a,
                        (string) $date_b
                    );

                if ( $date_compare !== 0 ) {
                    return $date_compare;
                }


                return strcasecmp(
                    $a->post_title,
                    $b->post_title
                );
            }


            return $year_a <=> $year_b;
        }
    );


    return $posts;
}
