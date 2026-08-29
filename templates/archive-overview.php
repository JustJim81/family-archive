<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

jfa_document_start();

jfa_output_private_navigation();

$filters =
    jfa_archive_overview_filters();

$query =
    jfa_archive_overview_query(
        $filters
    );

$has_active_filters =
    $filters['search'] !== ''
    || ! empty( $filters['document_type'] )
    || ! empty( $filters['person'] )
    || $filters['place'] !== '';

$document_types = get_terms(
    array(
        'taxonomy'   => 'jfa_document_type',
        'hide_empty' => false,
        'orderby'    => 'name',
        'order'      => 'ASC',
    )
);

$people = get_posts(
    array(
        'post_type'      => 'jfa_person',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    )
);

?>

<main class="jfa-wrap jfa-archive-overview">

    <header class="jfa-overview-header">

        <p class="jfa-overview-kicker">
            <?php
            esc_html_e(
                'Explore the archive',
                'family-archive'
            );
            ?>
        </p>

        <h1>
            <?php
            esc_html_e(
                'Archive',
                'family-archive'
            );
            ?>
        </h1>

        <p class="jfa-overview-intro">
            <?php
            esc_html_e(
                'Documents, records, newspaper material, and other items from the family archive.',
                'family-archive'
            );
            ?>
        </p>

    </header>


    <form
        method="get"
        action="<?php
            echo esc_url(
                jfa_get_route_url( 'documents' )
            );
        ?>"
        class="jfa-archive-filters"
    >

        <div class="jfa-filter-field">

            <label for="jfa_q">
                <?php esc_html_e( 'Search', 'family-archive' ); ?>
            </label>

            <input
                type="search"
                id="jfa_q"
                name="jfa_q"
                value="<?php
                    echo esc_attr(
                        $filters['search']
                    );
                ?>"
                placeholder="<?php echo esc_attr__( 'Title or text', 'family-archive' ); ?>"
            >

        </div>


        <div class="jfa-filter-field">

            <label for="jfa_document_type">
                <?php esc_html_e( 'Document type', 'family-archive' ); ?>
            </label>

            <select
                id="jfa_document_type"
                name="jfa_document_type"
            >

                <option value="0">
                    <?php esc_html_e( 'All document types', 'family-archive' ); ?>
                </option>

                <?php if (
                    ! is_wp_error(
                        $document_types
                    )
                ) : ?>

                    <?php foreach (
                        $document_types
                        as $term
                    ) : ?>

                        <option
                            value="<?php
                                echo esc_attr(
                                    $term->term_id
                                );
                            ?>"
                            <?php
                            selected(
                                $filters[
                                    'document_type'
                                ],
                                $term->term_id
                            );
                            ?>
                        >
                            <?php
                            echo esc_html(
                                $term->name
                            );
                            ?>
                        </option>

                    <?php endforeach; ?>

                <?php endif; ?>

            </select>

        </div>


        <div class="jfa-filter-field">

            <label for="jfa_person">
                <?php esc_html_e( 'Person', 'family-archive' ); ?>
            </label>

            <select
                id="jfa_person"
                name="jfa_person"
            >

                <option value="0">
                    <?php esc_html_e( 'All people', 'family-archive' ); ?>
                </option>

                <?php foreach (
                    $people
                    as $person
                ) : ?>

                    <?php

                    if (
                        function_exists(
                            'jfa_is_person_profile_active'
                        )
                        && ! jfa_is_person_profile_active(
                            $person->ID
                        )
                    ) {
                        continue;
                    }

                    ?>

                    <option
                        value="<?php
                            echo esc_attr(
                                $person->ID
                            );
                        ?>"
                        <?php
                        selected(
                            $filters['person'],
                            $person->ID
                        );
                        ?>
                    >
                        <?php
                        echo esc_html(
                            $person->post_title
                        );
                        ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>


        <div class="jfa-filter-field">

            <label for="jfa_place">
                <?php esc_html_e( 'Place', 'family-archive' ); ?>
            </label>

            <input
                type="text"
                id="jfa_place"
                name="jfa_place"
                value="<?php
                    echo esc_attr(
                        $filters['place']
                    );
                ?>"
                placeholder="<?php echo esc_attr__( 'Example: London', 'family-archive' ); ?>"
            >

        </div>


        <div class="jfa-filter-actions">

            <button
                type="submit"
                class="button"
            >
                <?php esc_html_e( 'Filter', 'family-archive' ); ?>
            </button>

            <?php if ( $has_active_filters ) : ?>

                <a
                    href="<?php
                        echo esc_url(
                            jfa_get_route_url( 'documents' )
                        );
                    ?>"
                    class="jfa-filter-reset"
                >
                    <?php esc_html_e( 'Clear filters', 'family-archive' ); ?>
                </a>

            <?php endif; ?>

        </div>

    </form>


    <div class="jfa-overview-result-count">

        <?php

        $found_archive_items =
            (int) $query->found_posts;

        printf(
            esc_html(
                /* translators: %s: number of archive items. */
                _n(
                    '%s archive item',
                    '%s archive items',
                    $found_archive_items,
                    'family-archive'
                )
            ),
            esc_html(
                number_format_i18n(
                    $found_archive_items
                )
            )
        );

        ?>

    </div>


    <?php if ( $query->have_posts() ) : ?>

        <div class="jfa-archive-grid">

            <?php while (
                $query->have_posts()
            ) : ?>

                <?php

                $query->the_post();

                $archive_id =
                    get_the_ID();

                $date = get_post_meta(
                    $archive_id,
                    '_jfa_archive_date',
                    true
                );

                $place = get_post_meta(
                    $archive_id,
                    '_jfa_archive_place',
                    true
                );

                $source = get_post_meta(
                    $archive_id,
                    '_jfa_archive_source',
                    true
                );

                $archive_people =
                    get_post_meta(
                        $archive_id,
                        '_jfa_archive_people',
                        true
                    );

                if (
                    ! is_array(
                        $archive_people
                    )
                ) {
                    $archive_people =
                        array();
                }

                $archive_people =
                    jfa_filter_published_person_post_ids(
                        $archive_people
                    );

                $files = get_post_meta(
                    $archive_id,
                    '_jfa_archive_files',
                    true
                );

                if (
                    ! is_array( $files )
                ) {
                    $files = array();
                }

                $terms = get_the_terms(
                    $archive_id,
                    'jfa_document_type'
                );

                $first_file =
                    jfa_archive_overview_first_file(
                        $archive_id
                    );

                $first_mime =
                    $first_file
                        ? get_post_mime_type(
                            $first_file
                        )
                        : '';

                $file_count =
                    count(
                        $files
                    );

                $single_pdf =
                    jfa_get_archive_single_pdf_attachment_id(
                        $archive_id
                    ) > 0;

                ?>

                <article class="jfa-archive-card">

                    <a
                        href="<?php
                            echo esc_url(
                                get_permalink(
                                    $archive_id
                                )
                            );
                        ?>"
                        class="jfa-archive-card-preview"
                    >

                        <?php if (
                            $first_file
                            && $first_mime
                            && strpos(
                                $first_mime,
                                'image/'
                            ) === 0
                        ) : ?>

                            <img
                                src="<?php
                                    echo esc_url(
                                        jfa_private_media_url(
                                            $first_file,
                                            false,
                                            'medium'
                                        )
                                    );
                                ?>"
                                alt=""
                                loading="lazy"
                            >

                        <?php elseif (
                            $first_mime ===
                            'application/pdf'
                        ) : ?>

                            <span
                                class="dashicons dashicons-pdf"
                                aria-hidden="true"
                            ></span>

                        <?php else : ?>

                            <span
                                class="dashicons dashicons-archive"
                                aria-hidden="true"
                            ></span>

                        <?php endif; ?>


                        <span class="jfa-archive-card-file-badge">
                            <?php

                            if ( $single_pdf ) {

                                echo esc_html(
                                    'PDF'
                                );

                            } else {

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
                            }

                            ?>
                        </span>

                    </a>


                    <div class="jfa-archive-card-body">

                        <?php if (
                            $terms
                            && ! is_wp_error(
                                $terms
                            )
                        ) : ?>

                            <div class="jfa-archive-card-types">

                                <?php foreach (
                                    $terms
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


                        <h2>

                            <a
                                href="<?php
                                    echo esc_url(
                                        get_permalink(
                                            $archive_id
                                        )
                                    );
                                ?>"
                            >
                                <?php
                                echo esc_html(
                                    get_the_title(
                                        $archive_id
                                    )
                                );
                                ?>
                            </a>

                        </h2>


                        <?php if (
                            $date || $place
                        ) : ?>

                            <p class="jfa-archive-card-meta">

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


                        <?php if (
                            $archive_people
                        ) : ?>

                            <div class="jfa-archive-card-people">

                                <span class="jfa-archive-card-label">
                                    <?php
                                    esc_html_e(
                                        'RELATED PEOPLE',
                                        'family-archive'
                                    );
                                    ?>
                                </span>

                                <div class="jfa-archive-person-pills">

                                    <?php foreach (
                                        $archive_people
                                        as $person_id
                                    ) : ?>

                                        <?php

                                        $person_id =
                                            absint(
                                                $person_id
                                            );

                                        if (
                                            ! $person_id
                                        ) {
                                            continue;
                                        }

                                        ?>

                                        <a
                                            href="<?php
                                                echo esc_url(
                                                    get_permalink(
                                                        $person_id
                                                    )
                                                );
                                            ?>"
                                            class="jfa-archive-person-pill"
                                        >
                                            <?php
                                            echo esc_html(
                                                get_the_title(
                                                    $person_id
                                                )
                                            );
                                            ?>
                                        </a>

                                    <?php endforeach; ?>

                                </div>

                            </div>

                        <?php endif; ?>


                        <?php if ( $source ) : ?>

                            <p class="jfa-archive-card-source">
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

                    </div>

                </article>

            <?php endwhile; ?>

        </div>

        <?php
        wp_reset_postdata();
        ?>


    <?php else : ?>

        <div class="jfa-overview-empty">

            <p>
                <?php
                if ( $has_active_filters ) {

                    esc_html_e(
                        'No archive items match the current filters.',
                        'family-archive'
                    );

                } else {

                    esc_html_e(
                        'No archive items found',
                        'family-archive'
                    );
                }
                ?>
            </p>

        </div>

    <?php endif; ?>

</main>

<?php

jfa_document_end();
