<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

jfa_document_start();

jfa_output_private_navigation();

$post_id = get_the_ID();

$date = get_post_meta(
    $post_id,
    '_jfa_archive_date',
    true
);

$place = get_post_meta(
    $post_id,
    '_jfa_archive_place',
    true
);

$source = get_post_meta(
    $post_id,
    '_jfa_archive_source',
    true
);

$people = get_post_meta(
    $post_id,
    '_jfa_archive_people',
    true
);

$files = get_post_meta(
    $post_id,
    '_jfa_archive_files',
    true
);

$captions = get_post_meta(
    $post_id,
    '_jfa_archive_file_captions',
    true
);

if ( ! is_array( $people ) ) {
    $people = array();
}

if ( ! is_array( $files ) ) {
    $files = array();
}

if ( ! is_array( $captions ) ) {
    $captions = array();
}

$files = array_values(
    array_filter(
        array_map(
            'absint',
            $files
        )
    )
);

$document_types = get_the_terms(
    $post_id,
    'jfa_document_type'
);

$archive_download_url = '';
$single_pdf = false;

if ( $files ) {

    $single_pdf =
        count( $files ) === 1
        && get_post_mime_type(
            $files[0]
        ) === 'application/pdf';

    if ( $single_pdf ) {

        $archive_download_url =
            jfa_private_media_url(
                $files[0],
                true,
                'full'
            );

    } else {

        $archive_download_url =
            jfa_archive_download_url(
                $post_id
            );
    }
}

$description = trim(
    get_post_field(
        'post_content',
        $post_id
    )
);

$people =
    jfa_filter_published_person_post_ids(
        $people
    );

?>

<main class="jfa-wrap jfa-archive-page">

    <a
        href="<?php
            echo esc_url(
                jfa_get_route_url( 'documents' )
            );
        ?>"
        class="jfa-archive-back"
    >
        <?php
        esc_html_e(
            '← All archive items',
            'family-archive'
        );
        ?>
    </a>


    <article class="jfa-archive-object">

        <header class="jfa-archive-header">

            <p class="jfa-archive-kicker">
                <?php
                esc_html_e(
                    'Archive item',
                    'family-archive'
                );
                ?>
            </p>

            <h1>
                <?php echo esc_html( get_the_title() ); ?>
            </h1>


            <?php if (
                $document_types
                && ! is_wp_error(
                    $document_types
                )
            ) : ?>

                <div class="jfa-archive-header-types">

                    <?php foreach (
                        $document_types
                        as $term
                    ) : ?>

                        <span class="jfa-archive-type-pill">
                            <?php
                            echo esc_html(
                                $term->name
                            );
                            ?>
                        </span>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>


            <?php if ( $date || $place ) : ?>

                <div class="jfa-archive-facts">

                    <?php if ( $date ) : ?>

                        <div class="jfa-archive-fact">

                            <span>
                                <?php
                                esc_html_e(
                                    'Date / period',
                                    'family-archive'
                                );
                                ?>
                            </span>

                            <strong>
                                <?php
                                echo esc_html(
                                    $date
                                );
                                ?>
                            </strong>

                        </div>

                    <?php endif; ?>


                    <?php if ( $place ) : ?>

                        <div class="jfa-archive-fact">

                            <span>
                                <?php
                                esc_html_e(
                                    'Place',
                                    'family-archive'
                                );
                                ?>
                            </span>

                            <strong>
                                <?php
                                echo esc_html(
                                    $place
                                );
                                ?>
                            </strong>

                        </div>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </header>


        <?php if ( $description !== '' ) : ?>

            <section
                class="
                    jfa-card
                    jfa-archive-description-card
                "
            >

                <h2>
                    <?php
                    esc_html_e(
                        'About this archive item',
                        'family-archive'
                    );
                    ?>
                </h2>

                <div class="jfa-archive-prose">

                    <?php
                    echo apply_filters(
                        'the_content',
                        $description
                    );
                    ?>

                </div>

            </section>

        <?php endif; ?>


        <?php if ( $archive_download_url ) : ?>

            <section
                class="
                    jfa-card
                    jfa-archive-download-all
                "
            >

                <div>

                    <h2>

                        <?php if ( $single_pdf ) : ?>

                            <?php
                            esc_html_e(
                                'Download PDF',
                                'family-archive'
                            );
                            ?>

                        <?php else : ?>

                            <?php
                            esc_html_e(
                                'Download the complete document',
                                'family-archive'
                            );
                            ?>

                        <?php endif; ?>

                    </h2>

                    <p>

                        <?php if ( $single_pdf ) : ?>

                            <?php
                            esc_html_e(
                                'Download the original PDF file directly.',
                                'family-archive'
                            );
                            ?>

                        <?php else : ?>

                            <?php
                            esc_html_e(
                                'Download all parts as a ZIP file in document order.',
                                'family-archive'
                            );
                            ?>

                        <?php endif; ?>

                    </p>

                </div>

                <a
                    href="<?php
                        echo esc_url(
                            $archive_download_url
                        );
                    ?>"
                    class="
                        button
                        jfa-archive-download-button
                    "
                >

                    <?php if ( $single_pdf ) : ?>

                        <?php
                        esc_html_e(
                            'Download PDF',
                            'family-archive'
                        );
                        ?>

                    <?php else : ?>

                        <?php
                        esc_html_e(
                            'Download the complete document',
                            'family-archive'
                        );
                        ?>

                    <?php endif; ?>

                </a>

            </section>

        <?php endif; ?>


        <?php if ( $files ) : ?>

            <section
                class="
                    jfa-card
                    jfa-archive-document-card
                "
            >

                <div class="jfa-archive-section-heading">

                    <div>

                        <p class="jfa-archive-section-kicker">

                            <?php if ( $single_pdf ) : ?>

                                <?php
                                esc_html_e(
                                    'PDF document',
                                    'family-archive'
                                );
                                ?>

                            <?php else : ?>

                                <?php
                                esc_html_e(
                                    'Document',
                                    'family-archive'
                                );
                                ?>

                            <?php endif; ?>

                        </p>

                        <h2>

                            <?php if ( $single_pdf ) : ?>

                                <?php
                                esc_html_e(
                                    'Read the document',
                                    'family-archive'
                                );
                                ?>

                            <?php else : ?>

                                <?php
                                esc_html_e(
                                    'Browse the parts',
                                    'family-archive'
                                );
                                ?>

                            <?php endif; ?>

                        </h2>

                    </div>

                    <?php if ( ! $single_pdf ) : ?>

                        <span class="jfa-archive-part-count">
                            <?php

                            $file_count =
                                count( $files );

                            printf(
                                esc_html(
                                    /* translators: %s: number of document parts. */
                                    _n(
                                        '%s part',
                                        '%s parts',
                                        $file_count,
                                        'family-archive'
                                    )
                                ),
                                esc_html(
                                    number_format_i18n(
                                        $file_count
                                    )
                                )
                            );

                            ?>
                        </span>

                    <?php endif; ?>

                </div>


                <div
                    class="jfa-document-viewer"
                    data-total="<?php
                        echo esc_attr(
                            count( $files )
                        );
                    ?>"
                >

                    <div class="jfa-document-stage">

                        <?php foreach (
                            $files
                            as $index => $attachment_id
                        ) : ?>

                            <?php

                            $mime = get_post_mime_type(
                                $attachment_id
                            );

                            $caption = isset(
                                $captions[ $attachment_id ]
                            )
                                ? $captions[ $attachment_id ]
                                : '';

                            $display_url =
                                jfa_private_media_url(
                                    $attachment_id,
                                    false,
                                    'large'
                                );

                            $full_url =
                                jfa_private_media_url(
                                    $attachment_id,
                                    false,
                                    'full'
                                );

                            $download_url =
                                jfa_private_media_url(
                                    $attachment_id,
                                    true,
                                    'full'
                                );

                            $title =
                                get_the_title(
                                    $attachment_id
                                );

                            if ( ! $title ) {

                                $title =
                                    sprintf(
                                        /* translators: %s: document part number. */
                                        __(
                                            'Part %s',
                                            'family-archive'
                                        ),
                                        number_format_i18n(
                                            $index + 1
                                        )
                                    );
                            }

                            $alt = get_post_meta(
                                $attachment_id,
                                '_wp_attachment_image_alt',
                                true
                            );

                            if ( ! $alt ) {
                                $alt = $caption
                                    ? $caption
                                    : $title;
                            }

                            ?>

                            <div
                                class="jfa-document-slide<?php
                                    echo $index === 0
                                        ? ' is-active'
                                        : '';
                                ?>"
                                data-index="<?php
                                    echo esc_attr(
                                        $index
                                    );
                                ?>"
                            >

                                <?php if (
                                    $mime
                                    && strpos(
                                        $mime,
                                        'image/'
                                    ) === 0
                                ) : ?>

                                    <a
                                        href="<?php
                                            echo esc_url(
                                                $full_url
                                            );
                                        ?>"
                                        target="_blank"
                                        rel="noopener"
                                        class="jfa-document-image-link"
                                    >

                                        <img
                                            src="<?php
                                                echo esc_url(
                                                    $display_url
                                                );
                                            ?>"
                                            alt="<?php
                                                echo esc_attr(
                                                    $alt
                                                );
                                            ?>"
                                            <?php
                                            if ( $index > 0 ) {
                                                echo 'loading="lazy"';
                                            }
                                            ?>
                                        >

                                    </a>


                                <?php elseif (
                                    $mime === 'application/pdf'
                                ) : ?>

                                    <div class="jfa-document-pdf">

                                        <iframe
                                            src="<?php
                                                echo esc_url(
                                                    $full_url
                                                );
                                            ?>"
                                            title="<?php
                                                echo esc_attr(
                                                    $title
                                                );
                                            ?>"
                                            loading="lazy"
                                        ></iframe>

                                    </div>


                                <?php elseif (
                                    $mime
                                    && strpos(
                                        $mime,
                                        'video/'
                                    ) === 0
                                ) : ?>

                                    <div class="jfa-document-video">

                                        <?php
                                        echo wp_video_shortcode(
                                            array(
                                                'src' => $full_url,
                                            )
                                        );
                                        ?>

                                    </div>


                                <?php else : ?>

                                    <div class="jfa-document-generic">

                                        <span
                                            class="
                                                dashicons
                                                dashicons-media-document
                                            "
                                            aria-hidden="true"
                                        ></span>

                                        <p>
                                            <?php
                                            echo esc_html(
                                                $title
                                            );
                                            ?>
                                        </p>

                                        <p>
                                            <a
                                                href="<?php
                                                    echo esc_url(
                                                        $full_url
                                                    );
                                                ?>"
                                                target="_blank"
                                                rel="noopener"
                                            >
                                                <?php
                                                esc_html_e(
                                                    'Open file',
                                                    'family-archive'
                                                );
                                                ?>
                                            </a>
                                        </p>

                                    </div>

                                <?php endif; ?>


                                <?php if ( $caption ) : ?>

                                    <p class="jfa-document-caption">
                                        <?php
                                        echo esc_html(
                                            $caption
                                        );
                                        ?>
                                    </p>

                                <?php endif; ?>


                                <?php if ( ! $single_pdf ) : ?>

                                    <p class="jfa-document-download">

                                        <a
                                            href="<?php
                                                echo esc_url(
                                                    $download_url
                                                );
                                            ?>"
                                            class="
                                                button
                                                jfa-archive-download-button
                                            "
                                        >
                                            <?php
                                            esc_html_e(
                                                'Download this part',
                                                'family-archive'
                                            );
                                            ?>
                                        </a>

                                    </p>

                                <?php endif; ?>

                            </div>

                        <?php endforeach; ?>

                    </div>


                    <?php if (
                        count( $files ) > 1
                    ) : ?>

                        <div class="jfa-document-controls">

                            <button
                                type="button"
                                class="
                                    jfa-page-prev
                                    jfa-document-nav-button
                                "
                                disabled
                            >
                                <?php
                                esc_html_e(
                                    '← Previous',
                                    'family-archive'
                                );
                                ?>
                            </button>

                            <span
                                class="jfa-page-status"
                                aria-live="polite"
                                aria-atomic="true"
                            >

                                <strong>
                                    <span class="jfa-current-page">
                                        1
                                    </span>
                                    <?php
                                    esc_html_e(
                                        'of',
                                        'family-archive'
                                    );
                                    ?>
                                    <?php
                                    echo esc_html(
                                        number_format_i18n(
                                            count( $files )
                                        )
                                    );
                                    ?>
                                </strong>

                            </span>

                            <button
                                type="button"
                                class="
                                    jfa-page-next
                                    jfa-document-nav-button
                                "
                            >
                                <?php
                                esc_html_e(
                                    'Next →',
                                    'family-archive'
                                );
                                ?>
                            </button>

                        </div>


                        <div class="jfa-document-thumbnails">

                            <?php foreach (
                                $files
                                as $index => $attachment_id
                            ) : ?>

                                <?php

                                $mime =
                                    get_post_mime_type(
                                        $attachment_id
                                    );

                                $caption = isset(
                                    $captions[ $attachment_id ]
                                )
                                    ? $captions[ $attachment_id ]
                                    : '';

                                $thumb_alt = $caption
                                    ? $caption
                                    : sprintf(
                                        /* translators: %s: document part number. */
                                        __(
                                            'Part %s',
                                            'family-archive'
                                        ),
                                        number_format_i18n(
                                            $index + 1
                                        )
                                    );

                                ?>

                                <button
                                    type="button"
                                    class="jfa-page-thumb<?php
                                        echo $index === 0
                                            ? ' is-active'
                                            : '';
                                    ?>"
                                    data-index="<?php
                                        echo esc_attr(
                                            $index
                                        );
                                    ?>"
                                    aria-label="<?php
                                        printf(
                                            /* translators: %s: document part number. */
                                            esc_attr__(
                                                'View part %s',
                                                'family-archive'
                                            ),
                                            esc_attr(
                                                number_format_i18n(
                                                    $index + 1
                                                )
                                            )
                                        );
                                    ?>"
                                    aria-current="<?php
                                        echo $index === 0
                                            ? 'true'
                                            : 'false';
                                    ?>"
                                >

                                    <?php if (
                                        $mime
                                        && strpos(
                                            $mime,
                                            'image/'
                                        ) === 0
                                    ) : ?>

                                        <?php

                                        $thumb_url =
                                            jfa_private_media_url(
                                                $attachment_id,
                                                false,
                                                'thumbnail'
                                            );

                                        ?>

                                        <img
                                            src="<?php
                                                echo esc_url(
                                                    $thumb_url
                                                );
                                            ?>"
                                            alt="<?php
                                                echo esc_attr(
                                                    $thumb_alt
                                                );
                                            ?>"
                                            loading="lazy"
                                        >

                                    <?php elseif (
                                        $mime === 'application/pdf'
                                    ) : ?>

                                        <span
                                            class="dashicons dashicons-pdf"
                                            aria-hidden="true"
                                        ></span>

                                    <?php elseif (
                                        $mime
                                        && strpos(
                                            $mime,
                                            'video/'
                                        ) === 0
                                    ) : ?>

                                        <span
                                            class="
                                                dashicons
                                                dashicons-video-alt3
                                            "
                                            aria-hidden="true"
                                        ></span>

                                    <?php else : ?>

                                        <span
                                            class="
                                                dashicons
                                                dashicons-media-document
                                            "
                                            aria-hidden="true"
                                        ></span>

                                    <?php endif; ?>

                                    <span>
                                        <?php
                                        echo esc_html(
                                            $index + 1
                                        );
                                        ?>
                                    </span>

                                </button>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                </div>

            </section>

        <?php endif; ?>


        <?php if ( $people ) : ?>

            <section
                class="
                    jfa-card
                    jfa-archive-people-card
                "
            >

                <h2>
                    <?php
                    esc_html_e(
                        'Related people',
                        'family-archive'
                    );
                    ?>
                </h2>

                <div class="jfa-archive-person-pills">

                    <?php foreach (
                        $people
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

                        <a
                            href="<?php
                                echo esc_url(
                                    get_permalink(
                                        $person_post_id
                                    )
                                );
                            ?>"
                            class="jfa-archive-person-pill"
                        >
                            <?php
                            echo esc_html(
                                get_the_title(
                                    $person_post_id
                                )
                            );
                            ?>
                        </a>

                    <?php endforeach; ?>

                </div>

            </section>

        <?php endif; ?>


        <div class="jfa-archive-info-grid">

            <?php if ( $source ) : ?>

                <section
                    class="
                        jfa-card
                        jfa-archive-info-card
                    "
                >

                    <p class="jfa-archive-info-label">
                        <?php
                        esc_html_e(
                            'Source',
                            'family-archive'
                        );
                        ?>
                    </p>

                    <h2>
                        <?php
                        esc_html_e(
                            'Source',
                            'family-archive'
                        );
                        ?>
                    </h2>

                    <p>
                        <?php
                        echo esc_html(
                            $source
                        );
                        ?>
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

                <section
                    class="
                        jfa-card
                        jfa-archive-info-card
                    "
                >

                    <p class="jfa-archive-info-label">
                        <?php
                        esc_html_e(
                            'Contribution',
                            'family-archive'
                        );
                        ?>
                    </p>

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

        </div>


        <?php
        jfa_render_review_request_form(
            $post_id
        );
        ?>

    </article>

</main>

<?php

jfa_document_end();
