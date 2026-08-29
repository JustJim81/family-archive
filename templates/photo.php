<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

jfa_document_start();

jfa_output_private_navigation();

$post_id = get_the_ID();

$date = get_post_meta(
    $post_id,
    '_jfa_photo_date',
    true
);

$place = get_post_meta(
    $post_id,
    '_jfa_photo_place',
    true
);

$source = get_post_meta(
    $post_id,
    '_jfa_photo_source',
    true
);

$people = get_post_meta(
    $post_id,
    '_jfa_photo_people',
    true
);

$related_people = get_post_meta(
    $post_id,
    '_jfa_photo_related_people',
    true
);

if ( ! is_array( $people ) ) {
    $people = array();
}

if ( ! is_array( $related_people ) ) {
    $related_people = array();
}

$description = trim(
    get_post_field(
        'post_content',
        $post_id
    )
);

?>

<main class="jfa-wrap jfa-photo-page">

    <a
        class="jfa-back-link"
        href="<?php echo esc_url( jfa_get_route_url( 'photos' ) ); ?>"
    >
        <?php
        esc_html_e(
            '← All photos',
            'family-archive'
        );
        ?>
    </a>

    <article class="jfa-photo-single">

        <header class="jfa-photo-header">

            <p class="jfa-section-kicker">
                <?php
                esc_html_e(
                    'Photo',
                    'family-archive'
                );
                ?>
            </p>

            <h1>
                <?php echo esc_html( get_the_title() ); ?>
            </h1>

            <?php

            $meta_parts = array();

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

            ?>

            <?php if ( $meta_parts ) : ?>

                <p class="jfa-photo-meta">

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

        </header>


        <?php if ( has_post_thumbnail( $post_id ) ) : ?>

            <?php

            $thumbnail_id = get_post_thumbnail_id(
                $post_id
            );

            /*
             * Fotografisidan visar large.
             * Klick på bilden ger full.
             * Nedladdning ger verkligt original.
             */
            $large_url =
                jfa_private_media_url(
                    $thumbnail_id,
                    false,
                    'large'
                );

            $full_url =
                jfa_private_media_url(
                    $thumbnail_id,
                    false,
                    'full'
                );

            $download_url =
                jfa_private_media_url(
                    $thumbnail_id,
                    true,
                    'full'
                );

            $attachment_alt = get_post_meta(
                $thumbnail_id,
                '_wp_attachment_image_alt',
                true
            );

            if ( ! $attachment_alt ) {
                $attachment_alt =
                    get_the_title(
                        $post_id
                    );
            }

            ?>

            <section class="jfa-photo-main-image">

                <a
                    href="<?php echo esc_url( $full_url ); ?>"
                    target="_blank"
                    rel="noopener"
                >

                    <img
                        src="<?php echo esc_url( $large_url ); ?>"
                        alt="<?php echo esc_attr( $attachment_alt ); ?>"
                    >

                </a>

                <p class="jfa-photo-download">

                    <a
                        href="<?php echo esc_url( $download_url ); ?>"
                        class="button"
                    >
                        <?php
                        esc_html_e(
                            'Download original',
                            'family-archive'
                        );
                        ?>
                    </a>

                </p>

            </section>

        <?php endif; ?>


        <?php if ( $description !== '' ) : ?>

            <section class="jfa-card">

                <h2>
                    <?php
                    esc_html_e(
                        'About this photo',
                        'family-archive'
                    );
                    ?>
                </h2>

                <div class="jfa-photo-description">

                    <?php
                    echo apply_filters(
                        'the_content',
                        $description
                    );
                    ?>

                </div>

            </section>

        <?php endif; ?>


        <?php

        $people =
            jfa_filter_published_person_post_ids(
                $people
            );

        $related_people =
            jfa_filter_published_person_post_ids(
                $related_people
            );

        ?>

        <?php if ( $people ) : ?>

            <section class="jfa-card">

                <h2>
                    <?php
                    esc_html_e(
                        'People in this photo',
                        'family-archive'
                    );
                    ?>
                </h2>

                <ul>

                    <?php foreach ( $people as $person_post_id ) : ?>

                        <?php

                        $person_post_id =
                            absint(
                                $person_post_id
                            );

                        if ( ! $person_post_id ) {
                            continue;
                        }

                        ?>

                        <li>

                            <a
                                href="<?php
                                    echo esc_url(
                                        get_permalink(
                                            $person_post_id
                                        )
                                    );
                                ?>"
                            >
                                <?php
                                echo esc_html(
                                    get_the_title(
                                        $person_post_id
                                    )
                                );
                                ?>
                            </a>

                        </li>

                    <?php endforeach; ?>

                </ul>

            </section>

        <?php endif; ?>



        <?php if ( $related_people ) : ?>

            <section class="jfa-card">

                <h2>
                    <?php
                    esc_html_e(
                        'Related people',
                        'family-archive'
                    );
                    ?>
                </h2>

                <ul>

                    <?php foreach (
                        $related_people
                        as $person_post_id
                    ) : ?>

                        <?php
                        $person_post_id =
                            absint(
                                $person_post_id
                            );

                        if ( ! $person_post_id ) {
                            continue;
                        }
                        ?>

                        <li>

                            <a
                                href="<?php
                                    echo esc_url(
                                        get_permalink(
                                            $person_post_id
                                        )
                                    );
                                ?>"
                            >
                                <?php
                                echo esc_html(
                                    get_the_title(
                                        $person_post_id
                                    )
                                );
                                ?>
                            </a>

                        </li>

                    <?php endforeach; ?>

                </ul>

            </section>

        <?php endif; ?>


        <?php if ( $source ) : ?>

            <section class="jfa-card">

                <h2>
                    <?php
                    esc_html_e(
                        'Source',
                        'family-archive'
                    );
                    ?>
                </h2>

                <p>
                    <?php echo esc_html( $source ); ?>
                </p>

            </section>

        <?php endif; ?>


        <?php

        $contributed_by =
            get_post_meta(
                $post_id,
                '_jfa_contributed_by_name',
                true
            );

        ?>

        <?php if ( $contributed_by ) : ?>

            <section class="jfa-card">

                <h2>
                    <?php
                    esc_html_e(
                        'Contributed by',
                        'family-archive'
                    );
                    ?>
                </h2>

                <p>
                    <?php
                    echo esc_html(
                        $contributed_by
                    );
                    ?>
                </p>

            </section>

        <?php endif; ?>

    <?php
jfa_render_photo_identification_form(
    $post_id
);

jfa_render_review_request_form(
    $post_id
);
?>

</article>

</main>

<?php

jfa_document_end();
