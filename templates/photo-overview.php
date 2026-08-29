<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

jfa_document_start();

jfa_output_private_navigation();

$filters =
    jfa_photo_overview_filters();

$query =
    jfa_photo_overview_query(
        $filters
    );

$has_active_filters =
    $filters['search'] !== ''
    || ! empty( $filters['person'] )
    || $filters['place'] !== ''
    || $filters['date'] !== '';

/*
 * Sedan DB11 representeras en persons synlighet enbart av
 * WordPress post_status. Legacy active-meta används inte
 * längre i runtime.
 */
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

<main class="jfa-wrap jfa-photo-overview">

    <header class="jfa-overview-header">

        <p class="jfa-section-kicker">
            <?php esc_html_e( 'Explore the photo archive', 'family-archive' ); ?>
        </p>

        <h1>
            <?php esc_html_e( 'Photos', 'family-archive' ); ?>
        </h1>

        <p class="jfa-overview-intro">
            <?php
            esc_html_e(
                'Browse photos, places, and people from the family archive.',
                'family-archive'
            );
            ?>
        </p>

    </header>


    <form
        method="get"
        action="<?php
            echo esc_url(
                jfa_get_route_url( 'photos' )
            );
        ?>"
        class="jfa-photo-filters"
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


        <div class="jfa-filter-field">

            <label for="jfa_date">
                <?php esc_html_e( 'Date / period', 'family-archive' ); ?>
            </label>

            <input
                type="text"
                id="jfa_date"
                name="jfa_date"
                value="<?php
                    echo esc_attr(
                        $filters['date']
                    );
                ?>"
                placeholder="<?php echo esc_attr__( 'Example: 1953', 'family-archive' ); ?>"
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
                            jfa_get_route_url( 'photos' )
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

        $found_photos =
            (int) $query->found_posts;

        printf(
            esc_html(
                /* translators: %s: number of photos. */
                _n(
                    '%s photo',
                    '%s photos',
                    $found_photos,
                    'family-archive'
                )
            ),
            esc_html(
                number_format_i18n(
                    $found_photos
                )
            )
        );

        ?>

    </div>


    <?php if ( $query->have_posts() ) : ?>

        <div class="jfa-photo-overview-grid">

            <?php while (
                $query->have_posts()
            ) : ?>

                <?php

                $query->the_post();

                $photo_id =
                    get_the_ID();

                $thumbnail_id =
                    get_post_thumbnail_id(
                        $photo_id
                    );

                $date = get_post_meta(
                    $photo_id,
                    '_jfa_photo_date',
                    true
                );

                $place = get_post_meta(
                    $photo_id,
                    '_jfa_photo_place',
                    true
                );

                $source = get_post_meta(
                    $photo_id,
                    '_jfa_photo_source',
                    true
                );

                $photo_people =
                    get_post_meta(
                        $photo_id,
                        '_jfa_photo_people',
                        true
                    );

                if (
                    ! is_array(
                        $photo_people
                    )
                ) {
                    $photo_people =
                        array();
                }

                $photo_related_people =
                    get_post_meta(
                        $photo_id,
                        '_jfa_photo_related_people',
                        true
                    );

                if (
                    ! is_array(
                        $photo_related_people
                    )
                ) {
                    $photo_related_people =
                        array();
                }

                ?>

                <article class="jfa-photo-overview-card">


                    <a
                        href="<?php
                            echo esc_url(
                                get_permalink(
                                    $photo_id
                                )
                            );
                        ?>"
                        class="jfa-photo-overview-image"
                    >

                        <?php if (
                            $thumbnail_id
                        ) : ?>

                            <img
                                src="<?php
                                    echo esc_url(
                                        jfa_private_media_url(
                                            $thumbnail_id,
                                            false,
                                            'medium'
                                        )
                                    );
                                ?>"
                                alt="<?php
                                    echo esc_attr(
                                        get_the_title(
                                            $photo_id
                                        )
                                    );
                                ?>"
                                loading="lazy"
                            >

                        <?php else : ?>

                            <span
                                class="dashicons dashicons-format-image"
                                aria-hidden="true"
                            ></span>

                        <?php endif; ?>

                    </a>


                    <div class="jfa-photo-overview-body">

                        <h2>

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

                        </h2>


                        <?php if (
                            $date || $place
                        ) : ?>

                            <p class="jfa-photo-overview-meta">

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


                        <?php

                        $photo_people =
                            jfa_filter_published_person_post_ids(
                                $photo_people
                            );

                        $photo_related_people =
                            jfa_filter_published_person_post_ids(
                                $photo_related_people
                            );

                        ?>

                        <?php if (
                            $photo_people
                        ) : ?>

                            <div class="jfa-photo-overview-people">

                                <strong>
                                    <?php esc_html_e( 'People in photo:', 'family-archive' ); ?>
                                </strong>

                                <ul>

                                    <?php foreach (
                                        $photo_people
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

                                        <li>

                                            <a
                                                href="<?php
                                                    echo esc_url(
                                                        get_permalink(
                                                            $person_id
                                                        )
                                                    );
                                                ?>"
                                            >
                                                <?php
                                                echo esc_html(
                                                    get_the_title(
                                                        $person_id
                                                    )
                                                );
                                                ?>
                                            </a>

                                        </li>

                                    <?php endforeach; ?>

                                </ul>

                            </div>

                        <?php endif; ?>



                        <?php if (
                            $photo_related_people
                        ) : ?>

                            <div class="jfa-photo-overview-people">

                                <strong>
                                    <?php
                                    esc_html_e(
                                        'Related people:',
                                        'family-archive'
                                    );
                                    ?>
                                </strong>

                                <ul>

                                    <?php foreach (
                                        $photo_related_people
                                        as $person_id
                                    ) : ?>

                                        <?php
                                        $person_id =
                                            absint(
                                                $person_id
                                            );

                                        if ( ! $person_id ) {
                                            continue;
                                        }
                                        ?>

                                        <li>

                                            <a
                                                href="<?php
                                                    echo esc_url(
                                                        get_permalink(
                                                            $person_id
                                                        )
                                                    );
                                                ?>"
                                            >
                                                <?php
                                                echo esc_html(
                                                    get_the_title(
                                                        $person_id
                                                    )
                                                );
                                                ?>
                                            </a>

                                        </li>

                                    <?php endforeach; ?>

                                </ul>

                            </div>

                        <?php endif; ?>


                        <?php if ( $source ) : ?>

                            <p class="jfa-photo-overview-source">

                                <strong>
                                    <?php esc_html_e( 'Source:', 'family-archive' ); ?>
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
                        'No photos match the current filters.',
                        'family-archive'
                    );

                } else {

                    esc_html_e(
                        'No photos found',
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
