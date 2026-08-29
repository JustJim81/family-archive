<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * Hämta publicerade fotografier kopplade till en person.
 */
function jfa_get_person_photos( $person_post_id ) {

    $person_post_id = absint( $person_post_id );

    if ( ! $person_post_id ) {
        return array();
    }

    $query = new WP_Query(
        array(
            'post_type'      => 'jfa_photo',
            'post_status'    => 'publish',
            'posts_per_page' => -1,

            'meta_query' => array(
                'relation' => 'OR',

                array(
                    'key'     => '_jfa_photo_people',
                    'value'   => 'i:' . $person_post_id . ';',
                    'compare' => 'LIKE',
                ),

                array(
                    'key'     => '_jfa_photo_related_people',
                    'value'   => 'i:' . $person_post_id . ';',
                    'compare' => 'LIKE',
                ),
            ),

            'orderby' => 'date',
            'order'   => 'DESC',
        )
    );

    return jfa_sort_posts_chronologically(
        $query->posts,
        '_jfa_photo_date'
    );
}


/**
 * Rendera fotografier på personsidan.
 */
function jfa_render_person_photos( $person_post_id ) {

    $photos = jfa_get_person_photos(
        $person_post_id
    );

    if ( empty( $photos ) ) {
        return '';
    }


    /*
     * Bara fotografier som faktiskt har en bild
     * kan visas i bildgalleriet.
     */
    $valid_photos = array();

    foreach ( $photos as $photo ) {

        $thumbnail_id = get_post_thumbnail_id(
            $photo->ID
        );

        if ( ! $thumbnail_id ) {
            continue;
        }

        $valid_photos[] = array(
            'post'         => $photo,
            'thumbnail_id' => $thumbnail_id,
        );
    }


    if ( empty( $valid_photos ) ) {
        return '';
    }


    /*
     * Personsidan ska inte bli oöverskådlig när
     * en person har många fotografier.
     *
     * Alla fotografier är fortfarande tillgängliga
     * via fotoöversikten.
     */
    $total_photos =
        count(
            $valid_photos
        );

    $display_photos =
        array_slice(
            $valid_photos,
            0,
            6
        );


    ob_start();

    ?>

    <section class="jfa-card jfa-person-photos">

        <h2>
            <?php
            esc_html_e(
                'Photos',
                'family-archive'
            );
            ?>
        </h2>

        <div class="jfa-photo-grid">

            <?php foreach (
                $display_photos
                as $photo_data
            ) : ?>

                <?php

                $photo =
                    $photo_data['post'];

                $photo_id =
                    $photo->ID;

                $thumbnail_id =
                    $photo_data['thumbnail_id'];


                $image_url =
                    jfa_private_media_url(
                        $thumbnail_id,
                        false,
                        'medium'
                    );


                $date =
                    get_post_meta(
                        $photo_id,
                        '_jfa_photo_date',
                        true
                    );

                $place =
                    get_post_meta(
                        $photo_id,
                        '_jfa_photo_place',
                        true
                    );


                $meta_parts =
                    array();

                if ( $date ) {
                    $meta_parts[] =
                        sprintf(
                            /* translators: %s: photo date or time period. */
                            __(
                                'Date: %s',
                                'family-archive'
                            ),
                            $date
                        );
                }

                if ( $place ) {
                    $meta_parts[] =
                        sprintf(
                            /* translators: %s: photo place. */
                            __(
                                'Place: %s',
                                'family-archive'
                            ),
                            $place
                        );
                }


                $alt =
                    get_post_meta(
                        $thumbnail_id,
                        '_wp_attachment_image_alt',
                        true
                    );

                if ( ! $alt ) {

                    $alt =
                        get_the_title(
                            $photo_id
                        );
                }

                ?>

                <article class="jfa-photo-card">

                    <a
                        href="<?php
                            echo esc_url(
                                get_permalink(
                                    $photo_id
                                )
                            );
                        ?>"
                        class="jfa-photo-card-image"
                    >

                        <img
                            src="<?php
                                echo esc_url(
                                    $image_url
                                );
                            ?>"
                            alt="<?php
                                echo esc_attr(
                                    $alt
                                );
                            ?>"
                            loading="lazy"
                        >

                    </a>


                    <div class="jfa-photo-card-info">

                        <h3>

                            <a
                                href="<?php
                                    echo esc_url(
                                        get_permalink(
                                            $photo_id
                                        )
                                    );
                                ?>"
                            >
                                <?php
                                echo esc_html(
                                    get_the_title(
                                        $photo_id
                                    )
                                );
                                ?>
                            </a>

                        </h3>


                        <?php if (
                            $meta_parts
                        ) : ?>

                            <p>
                                <?php
                                echo esc_html(
                                    implode(
                                        ' · ',
                                        $meta_parts
                                    )
                                );
                                ?>
                            </p>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>


        <?php if (
            $total_photos > 6
        ) : ?>

            <p class="jfa-person-photos-more">

                <a
                    href="<?php
                        echo esc_url(
                            add_query_arg(
                                'jfa_person',
                                $person_post_id,
                                jfa_get_route_url( 'photos' )
                            )
                        );
                    ?>"
                    class="button"
                >
                    <?php
                    esc_html_e(
                        'View all photos',
                        'family-archive'
                    );
                    ?>
                    (<?php
                    echo esc_html(
                        $total_photos
                    );
                    ?>)
                </a>

            </p>

        <?php endif; ?>

    </section>

    <?php

    return ob_get_clean();
}
