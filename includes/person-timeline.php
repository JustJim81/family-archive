<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * PERSONTIDSLINJE
 * =========================================================
 */


/**
 * Skapa tidslinjeposter för en person.
 */
function jfa_get_person_timeline_items(
    $person_post_id,
    $person
) {

    $person_post_id =
        absint(
            $person_post_id
        );


    if (
        ! $person_post_id
        || ! $person
    ) {
        return array();
    }


    $items = array();


    /**
     * -----------------------------------------------------
     * FÖDELSE
     * -----------------------------------------------------
     */
    if ( ! empty( $person['birth_date'] ) ) {

        $items[] = array(
            'type'  => 'birth',
            'date'  => (string) $person['birth_date'],
            'year'  => jfa_chronology_year(
                $person['birth_date']
            ),
            'title' => __(
                'Born',
                'family-archive'
            ),
            'place' => ! empty(
                $person['birth_place']
            )
                ? (string) $person['birth_place']
                : '',
            'url'   => '',
            'post'  => null,
        );
    }


    /**
     * -----------------------------------------------------
     * FOTOGRAFIER
     * -----------------------------------------------------
     */
    $photos =
        jfa_get_person_photos(
            $person_post_id
        );


    foreach (
        (array) $photos
        as $photo
    ) {

        $date =
            get_post_meta(
                $photo->ID,
                '_jfa_photo_date',
                true
            );

        $place =
            get_post_meta(
                $photo->ID,
                '_jfa_photo_place',
                true
            );


        $items[] = array(
            'type'  => 'photo',
            'date'  => (string) $date,
            'year'  => jfa_chronology_year(
                $date
            ),
            'title' => get_the_title(
                $photo->ID
            ),
            'place' => (string) $place,
            'url'   => get_permalink(
                $photo->ID
            ),
            'post'  => $photo,
        );
    }


    /**
     * -----------------------------------------------------
     * ARKIVMATERIAL
     * -----------------------------------------------------
     */
    $archive_items =
        jfa_get_person_archive_items(
            $person_post_id
        );


    foreach (
        (array) $archive_items
        as $archive_item
    ) {

        $date =
            get_post_meta(
                $archive_item->ID,
                '_jfa_archive_date',
                true
            );

        $place =
            get_post_meta(
                $archive_item->ID,
                '_jfa_archive_place',
                true
            );


        $items[] = array(
            'type'  => 'archive',
            'date'  => (string) $date,
            'year'  => jfa_chronology_year(
                $date
            ),
            'title' => get_the_title(
                $archive_item->ID
            ),
            'place' => (string) $place,
            'url'   => get_permalink(
                $archive_item->ID
            ),
            'post'  => $archive_item,
        );
    }


    /**
     * -----------------------------------------------------
     * DÖD
     * -----------------------------------------------------
     */
    if ( ! empty( $person['death_date'] ) ) {

        $items[] = array(
            'type'  => 'death',
            'date'  => (string) $person['death_date'],
            'year'  => jfa_chronology_year(
                $person['death_date']
            ),
            'title' => __(
                'Died',
                'family-archive'
            ),
            'place' => ! empty(
                $person['death_place']
            )
                ? (string) $person['death_place']
                : '',
            'url'   => '',
            'post'  => null,
        );
    }


    /**
     * -----------------------------------------------------
     * SORTERING
     * -----------------------------------------------------
     *
     * Poster utan identifierbart år hamnar sist.
     */
    usort(
        $items,
        function ( $a, $b ) {

            $year_a =
                $a['year'];

            $year_b =
                $b['year'];


            if (
                $year_a === null
                && $year_b === null
            ) {
                return strcasecmp(
                    $a['title'],
                    $b['title']
                );
            }


            if ( $year_a === null ) {
                return 1;
            }

            if ( $year_b === null ) {
                return -1;
            }


            if ( $year_a === $year_b ) {

                return strcasecmp(
                    (string) $a['date'],
                    (string) $b['date']
                );
            }


            return $year_a <=> $year_b;
        }
    );


    return $items;
}


/**
 * Läsbar typetikett.
 */
function jfa_timeline_type_label(
    $type
) {

    switch ( $type ) {

        case 'birth':
            return __(
                'Life event',
                'family-archive'
            );

        case 'death':
            return __(
                'Life event',
                'family-archive'
            );

        case 'photo':
            return __(
                'Photo',
                'family-archive'
            );

        case 'archive':
            return __(
                'Archive material',
                'family-archive'
            );

        default:
            return '';
    }
}


/**
 * Rendera tidslinjen.
 */
function jfa_render_person_timeline(
    $person_post_id,
    $person
) {

    $items =
        jfa_get_person_timeline_items(
            $person_post_id,
            $person
        );


    if ( ! $items ) {
        return '';
    }


    ob_start();

    ?>

    <section class="jfa-card jfa-person-timeline">

        <h2>
            <?php
            esc_html_e(
                'Life and material',
                'family-archive'
            );
            ?>
        </h2>


        <div class="jfa-timeline">

            <?php foreach (
                $items
                as $item
            ) : ?>


                <article
                    class="
                        jfa-timeline-item
                        jfa-timeline-<?php
                            echo esc_attr(
                                $item['type']
                            );
                        ?>
                    "
                >

                    <p class="jfa-timeline-date">

                        <strong>
                            <?php
                            echo esc_html(
                                $item['date']
                                    !== ''
                                        ? $item['date']
                                        : __(
                                            'Unknown date',
                                            'family-archive'
                                        )
                            );
                            ?>
                        </strong>

                        <?php

                        $type_label =
                            jfa_timeline_type_label(
                                $item['type']
                            );

                        if ( $type_label !== '' ) :

                        ?>

                            ·
                            <?php
                            echo esc_html(
                                $type_label
                            );
                            ?>

                        <?php endif; ?>

                    </p>


                    <h3>

                        <?php if (
                            $item['url'] !== ''
                        ) : ?>

                            <a
                                href="<?php
                                    echo esc_url(
                                        $item['url']
                                    );
                                ?>"
                            >
                                <?php
                                echo esc_html(
                                    $item['title']
                                );
                                ?>
                            </a>

                        <?php else : ?>

                            <?php
                            echo esc_html(
                                $item['title']
                            );
                            ?>

                        <?php endif; ?>

                    </h3>


                    <?php if (
                        $item['place'] !== ''
                    ) : ?>

                        <p>
                            <?php
                            echo esc_html(
                                $item['place']
                            );
                            ?>
                        </p>

                    <?php endif; ?>


                </article>


            <?php endforeach; ?>

        </div>

    </section>

    <?php

    return ob_get_clean();
}
