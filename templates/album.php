<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

jfa_document_start();

jfa_output_private_navigation();

$post_id = get_the_ID();

$date = get_post_meta(
    $post_id,
    '_jfa_album_date',
    true
);

$place = get_post_meta(
    $post_id,
    '_jfa_album_place',
    true
);

$source = get_post_meta(
    $post_id,
    '_jfa_album_source',
    true
);

$images = get_post_meta(
    $post_id,
    '_jfa_album_images',
    true
);

if ( ! is_array( $images ) ) {
    $images = array();
}

$valid_images = array();

foreach ( $images as $attachment_id ) {

    $attachment_id = absint(
        $attachment_id
    );

    if ( ! $attachment_id ) {
        continue;
    }

    $mime = get_post_mime_type(
        $attachment_id
    );

    if (
        ! $mime
        || strpos(
            $mime,
            'image/'
        ) !== 0
    ) {
        continue;
    }

    if (
        function_exists(
            'jfa_attachment_is_private'
        )
        && ! jfa_attachment_is_private(
            $attachment_id
        )
    ) {
        continue;
    }

    $valid_images[] =
        $attachment_id;
}

$image_count =
    count(
        $valid_images
    );

?>

<main class="jfa-wrap jfa-album-page">

    <a
        class="jfa-back-link"
        href="<?php echo esc_url( jfa_get_route_url( 'albums' ) ); ?>"
    >
        <?php
        esc_html_e(
            '← All photo albums',
            'family-archive'
        );
        ?>
    </a>

    <article class="jfa-album-single">

        <header class="jfa-album-header">

            <p class="jfa-section-kicker">
                <?php
                esc_html_e(
                    'Photo album',
                    'family-archive'
                );
                ?>
            </p>

            <h1>
                <?php
                echo esc_html(
                    get_the_title()
                );
                ?>
            </h1>

            <?php

            $meta_parts = array();

            if ( $date ) {
                $meta_parts[] = $date;
            }

            if ( $place ) {
                $meta_parts[] = $place;
            }

            ?>

            <?php if ( $meta_parts ) : ?>

                <p class="jfa-album-meta">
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

            <?php if (
                trim(
                    (string) get_the_content()
                ) !== ''
            ) : ?>

                <div class="jfa-album-description">

                    <?php
                    echo apply_filters(
                        'the_content',
                        get_the_content()
                    );
                    ?>

                </div>

            <?php endif; ?>

            <?php if ( $source ) : ?>

                <p class="jfa-album-source">

                    <strong>
                        <?php
                        esc_html_e(
                            'Source:',
                            'family-archive'
                        );
                        ?>
                    </strong>

                    <?php
                    echo esc_html(
                        $source
                    );
                    ?>

                </p>

            <?php endif; ?>

            <p class="jfa-album-count">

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

        </header>

        <?php if ( $valid_images ) : ?>

            <?php

            $first_id =
                $valid_images[0];

            $first_large =
                jfa_private_media_url(
                    $first_id,
                    false,
                    'large'
                );

            $first_original =
                jfa_private_media_url(
                    $first_id,
                    true,
                    'full'
                );

            $first_alt =
                get_post_meta(
                    $first_id,
                    '_wp_attachment_image_alt',
                    true
                );

            if ( ! $first_alt ) {
                $first_alt =
                    get_the_title(
                        $first_id
                    );
            }

            if ( ! $first_alt ) {
                $first_alt =
                    get_the_title(
                        $post_id
                    );
            }

            ?>

            <section
                class="jfa-album-viewer"
                data-count="<?php
                    echo esc_attr(
                        $image_count
                    );
                ?>"
            >

                <div class="jfa-album-main">

                    <img
                        id="jfa-album-main-image"
                        src="<?php
                            echo esc_url(
                                $first_large
                            );
                        ?>"
                        alt="<?php
                            echo esc_attr(
                                $first_alt
                            );
                        ?>"
                    >

                </div>

                <div class="jfa-album-controls">

                    <button
                        type="button"
                        class="button"
                        id="jfa-album-prev"
                    >
                        <?php
                        esc_html_e(
                            '← Previous',
                            'family-archive'
                        );
                        ?>
                    </button>

                    <span
                        id="jfa-album-counter"
                        aria-live="polite"
                    >
                        <?php
                        /*
                         * translators: %s: total number of images in the album.
                         */
                        printf(
                            /* translators: %s: total number of images in the album. */
                            esc_html__(
                                '1 of %s',
                                'family-archive'
                            ),
                            esc_html(
                                number_format_i18n(
                                    $image_count
                                )
                            )
                        );
                        ?>
                    </span>

                    <button
                        type="button"
                        class="button"
                        id="jfa-album-next"
                    >
                        <?php
                        esc_html_e(
                            'Next →',
                            'family-archive'
                        );
                        ?>
                    </button>

                </div>

                <div
                    id="jfa-album-people"
                    class="jfa-album-people"
                    hidden
                ></div>


                <p class="jfa-album-download">

                    <a
                        id="jfa-album-original"
                        href="<?php
                            echo esc_url(
                                $first_original
                            );
                        ?>"
                    >
                        <?php
                        esc_html_e(
                            'Download original',
                            'family-archive'
                        );
                        ?>
                    </a>

                </p>

                <div
                    class="jfa-album-thumbnails"
                    aria-label="<?php
                        echo esc_attr__(
                            'Images in this album',
                            'family-archive'
                        );
                    ?>"
                >

                    <?php foreach (
                        $valid_images
                        as $index => $attachment_id
                    ) : ?>

                        <?php

                        $thumbnail_url =
                            jfa_private_media_url(
                                $attachment_id,
                                false,
                                'thumbnail'
                            );

                        $large_url =
                            jfa_private_media_url(
                                $attachment_id,
                                false,
                                'large'
                            );

                        $original_url =
                            jfa_private_media_url(
                                $attachment_id,
                                true,
                                'full'
                            );


                        $image_alt =
                            get_post_meta(
                                $attachment_id,
                                '_wp_attachment_image_alt',
                                true
                            );

                        if ( ! $image_alt ) {
                            $image_alt =
                                get_the_title(
                                    $attachment_id
                                );
                        }

                        if ( ! $image_alt ) {
                            $image_alt =
                                get_the_title(
                                    $post_id
                                );
                        }


                        $people_ids =
                            get_post_meta(
                                $attachment_id,
                                '_jfa_album_people',
                                true
                            );

                        if ( ! is_array( $people_ids ) ) {
                            $people_ids = array();
                        }

                        $people_ids =
                            jfa_filter_active_person_post_ids(
                                $people_ids
                            );


                        $people_data =
                            array();

                        foreach (
                            $people_ids
                            as $person_post_id
                        ) {

                            $person_post_id =
                                absint(
                                    $person_post_id
                                );

                            if ( ! $person_post_id ) {
                                continue;
                            }

                            $people_data[] =
                                array(
                                    'name' =>
                                        get_the_title(
                                            $person_post_id
                                        ),
                                    'url' =>
                                        get_permalink(
                                            $person_post_id
                                        ),
                                );
                        }


                        $people_json =
                            wp_json_encode(
                                $people_data
                            );

                        ?>

                        <button
                            type="button"
                            class="jfa-album-thumbnail<?php
                                echo $index === 0
                                    ? ' is-active'
                                    : '';
                            ?>"
                            data-index="<?php
                                echo esc_attr(
                                    $index
                                );
                            ?>"
                            data-large="<?php
                                echo esc_url(
                                    $large_url
                                );
                            ?>"
                            data-original="<?php
                                echo esc_url(
                                    $original_url
                                );
                            ?>"
                            data-alt="<?php
                                echo esc_attr(
                                    $image_alt
                                );
                            ?>"
                            data-people="<?php
                                echo esc_attr(
                                    $people_json
                                );
                            ?>"
                            aria-label="<?php
                                printf(
                                    /* translators: %s: image number. */
                                    esc_attr__(
                                        'View image %s',
                                        'family-archive'
                                    ),
                                    esc_attr(
                                        number_format_i18n(
                                            $index + 1
                                        )
                                    )
                                );
                            ?>"
                        >

                            <span class="jfa-album-thumb-number">
                                <?php
                                echo esc_html(
                                    $index + 1
                                );
                                ?>
                            </span>

                            <img
                                src="<?php
                                    echo esc_url(
                                        $thumbnail_url
                                    );
                                ?>"
                                alt=""
                                loading="lazy"
                            >

                        </button>

                    <?php endforeach; ?>

                </div>

            </section>

        <?php else : ?>

            <p>
                <?php
                esc_html_e(
                    'This album does not contain any images yet.',
                    'family-archive'
                );
                ?>
            </p>

        <?php endif; ?>

    </article>

</main>

<?php

jfa_document_end();
