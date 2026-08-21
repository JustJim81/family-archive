<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

jfa_document_start();

jfa_output_private_navigation();

$albums = get_posts(
    array(
        'post_type'      => 'jfa_album',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    )
);

?>

<main class="jfa-wrap jfa-album-overview">

    <header class="jfa-overview-header">

        <p class="jfa-section-kicker">
            <?php
            esc_html_e(
                'Browse the collections',
                'family-archive'
            );
            ?>
        </p>

        <h1>
            <?php
            esc_html_e(
                'Photo albums',
                'family-archive'
            );
            ?>
        </h1>

        <p class="jfa-overview-intro">
            <?php
            esc_html_e(
                'Browse albums, photo series, and slide collections from the family archive.',
                'family-archive'
            );
            ?>
        </p>

    </header>


    <?php if ( $albums ) : ?>

        <div class="jfa-album-overview-grid">

            <?php foreach (
                $albums
                as $album
            ) : ?>

                <?php

                $album_id =
                    $album->ID;

                $date =
                    get_post_meta(
                        $album_id,
                        '_jfa_album_date',
                        true
                    );

                $place =
                    get_post_meta(
                        $album_id,
                        '_jfa_album_place',
                        true
                    );

                $images =
                    get_post_meta(
                        $album_id,
                        '_jfa_album_images',
                        true
                    );

                if ( ! is_array( $images ) ) {
                    $images = array();
                }

                $images =
                    array_values(
                        array_filter(
                            array_map(
                                'absint',
                                $images
                            )
                        )
                    );

                $image_count =
                    count(
                        $images
                    );

                $cover_id =
                    get_post_thumbnail_id(
                        $album_id
                    );

                if (
                    ! $cover_id
                    && $images
                ) {
                    $cover_id =
                        $images[0];
                }

                ?>

                <article class="jfa-album-overview-card">

                    <a
                        href="<?php
                            echo esc_url(
                                get_permalink(
                                    $album_id
                                )
                            );
                        ?>"
                        class="jfa-album-overview-image"
                    >

                        <span class="jfa-album-cover-count">
                            <?php

                            printf(
                                esc_html(
                                    /* translators: %s: number of images. */
                                    _n(
                                        '%s image',
                                        '%s images',
                                        $image_count,
                                        'family-archive'
                                    )
                                ),
                                esc_html(
                                    number_format_i18n(
                                        $image_count
                                    )
                                )
                            );

                            ?>
                        </span>

                        <?php if ( $cover_id ) : ?>

                            <img
                                src="<?php
                                    echo esc_url(
                                        jfa_private_media_url(
                                            $cover_id,
                                            false,
                                            'medium'
                                        )
                                    );
                                ?>"
                                alt="<?php
                                    echo esc_attr(
                                        get_the_title(
                                            $album_id
                                        )
                                    );
                                ?>"
                                loading="lazy"
                            >

                        <?php else : ?>

                            <span
                                class="dashicons dashicons-images-alt2"
                                aria-hidden="true"
                            ></span>

                        <?php endif; ?>

                    </a>


                    <div class="jfa-album-overview-body">

                        <h2>

                            <a
                                href="<?php
                                    echo esc_url(
                                        get_permalink(
                                            $album_id
                                        )
                                    );
                                ?>"
                            >
                                <?php
                                echo esc_html(
                                    get_the_title(
                                        $album_id
                                    )
                                );
                                ?>
                            </a>

                        </h2>


                        <?php if (
                            $date || $place
                        ) : ?>

                            <p class="jfa-album-overview-meta">

                                <?php

                                $meta_parts =
                                    array();

                                if ( $date ) {
                                    $meta_parts[] =
                                        $date;
                                }

                                if ( $place ) {
                                    $meta_parts[] =
                                        $place;
                                }

                                echo esc_html(
                                    implode(
                                        ' · ',
                                        $meta_parts
                                    )
                                );

                                ?>

                            </p>

                        <?php endif; ?>


                        <p class="jfa-album-overview-count">

                            <?php

                            printf(
                                esc_html(
                                    /* translators: %s: number of images. */
                                    _n(
                                        '%s image',
                                        '%s images',
                                        $image_count,
                                        'family-archive'
                                    )
                                ),
                                esc_html(
                                    number_format_i18n(
                                        $image_count
                                    )
                                )
                            );

                            ?>

                        </p>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php else : ?>

        <div class="jfa-overview-empty">

            <p>
                <?php
                esc_html_e(
                    'There are no photo albums yet.',
                    'family-archive'
                );
                ?>
            </p>

        </div>

    <?php endif; ?>

</main>

<?php

jfa_document_end();
