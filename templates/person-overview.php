<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

jfa_document_start();

jfa_output_private_navigation();

$search =
    jfa_person_overview_search();

$query =
    jfa_person_overview_query(
        $search
    );


/**
 * Kortöversikten visar årtal i stället för hela datum.
 * Fullständiga datum finns på respektive personsida.
 */
$jfa_person_overview_year =
    static function ( $date ) {

        $date = (string) $date;

        if (
            preg_match(
                '/\b(\d{4})\b/',
                $date,
                $matches
            )
        ) {
            return $matches[1];
        }

        return $date;
    };

?>

<main class="jfa-wrap jfa-person-overview">

    <header class="jfa-overview-header jfa-person-overview-header">

        <p class="jfa-section-kicker">
            <?php
            esc_html_e(
                'Explore the family',
                'family-archive'
            );
            ?>
        </p>

        <h1>
            <?php
            esc_html_e(
                'People',
                'family-archive'
            );
            ?>
        </h1>

        <p class="jfa-overview-intro">
            <?php
            esc_html_e(
                'Search people in the family tree and open a profile to explore photos, stories, family relationships, and archive material.',
                'family-archive'
            );
            ?>
        </p>

    </header>


    <form
        method="get"
        action="<?php
            echo esc_url(
                jfa_get_route_url( 'people' )
            );
        ?>"
        class="jfa-person-filters"
    >

        <div class="jfa-person-search-field">

            <label for="jfa_q">
                <?php
                esc_html_e(
                    'Search people',
                    'family-archive'
                );
                ?>
            </label>

            <input
                type="search"
                id="jfa_q"
                name="jfa_q"
                value="<?php
                    echo esc_attr(
                        $search
                    );
                ?>"
                placeholder="<?php
                    echo esc_attr__(
                        'Name',
                        'family-archive'
                    );
                ?>"
            >

        </div>


        <div class="jfa-person-filter-actions">

            <button
                type="submit"
                class="button"
            >
                <?php
                esc_html_e(
                    'Search',
                    'family-archive'
                );
                ?>
            </button>

            <?php if ( $search !== '' ) : ?>

                <a
                    href="<?php
                        echo esc_url(
                            jfa_get_route_url( 'people' )
                        );
                    ?>"
                >
                    <?php
                    esc_html_e(
                        'Clear',
                        'family-archive'
                    );
                    ?>
                </a>

            <?php endif; ?>

        </div>

    </form>


    <div class="jfa-person-result-bar">

        <p class="jfa-overview-result-count">

            <?php

            $found_people =
                (int) $query->found_posts;

            printf(
                esc_html(
                    /* translators: %s: number of people. */
                    _n(
                        '%s person',
                        '%s people',
                        $found_people,
                        'family-archive'
                    )
                ),
                esc_html(
                    number_format_i18n(
                        $found_people
                    )
                )
            );

            ?>

            <?php if ( $search !== '' ) : ?>
                <span class="jfa-search-context">
                    <?php
                    /*
                     * translators: %s: search query.
                     */
                    printf(
                        /* translators: %s: search query. */
                        esc_html__(
                            'matching “%s”',
                            'family-archive'
                        ),
                        esc_html(
                            $search
                        )
                    );
                    ?>
                </span>
            <?php endif; ?>

        </p>

    </div>


    <?php if ( $query->have_posts() ) : ?>

        <div class="jfa-person-overview-grid">

            <?php while (
                $query->have_posts()
            ) : ?>

                <?php

                $query->the_post();

                $post_id =
                    get_the_ID();

                $identity =
                    jfa_get_person_runtime_genealogy_identity(
                        $post_id
                    );

                $person = null;


                if ( is_array( $identity ) ) {

                    $provider =
                        jfa_get_genealogy_provider(
                            $identity['provider']
                        );


                    if (
                        $provider
                        instanceof
                            JFA_Genealogy_Provider_Interface
                        && $provider->is_available()
                    ) {

                        $person =
                            $provider->get_person(
                                $identity['tree_id'],
                                $identity[
                                    'external_person_id'
                                ]
                            );
                    }
                }


                $portrait_id =
                    get_post_thumbnail_id(
                        $post_id
                    );

                $portrait_url = '';

                if ( $portrait_id ) {

                    $portrait_url =
                        jfa_private_media_url(
                            $portrait_id,
                            false,
                            'medium'
                        );
                }

                ?>

                <article class="jfa-person-overview-card<?php
                    echo $portrait_url
                        ? ' has-portrait'
                        : ' no-portrait';
                ?>">

                    <a
                        href="<?php
                            echo esc_url(
                                get_permalink(
                                    $post_id
                                )
                            );
                        ?>"
                        class="jfa-person-overview-portrait"
                    >

                        <?php if (
                            $portrait_url
                        ) : ?>

                            <img
                                src="<?php
                                    echo esc_url(
                                        $portrait_url
                                    );
                                ?>"
                                alt="<?php
                                    echo esc_attr(
                                        get_the_title(
                                            $post_id
                                        )
                                    );
                                ?>"
                                loading="lazy"
                            >

                        <?php else : ?>

                            <span
                                class="dashicons dashicons-admin-users"
                                aria-hidden="true"
                            ></span>

                        <?php endif; ?>

                    </a>


                    <div class="jfa-person-overview-body">

                        <h2>

                            <a
                                href="<?php
                                    echo esc_url(
                                        get_permalink(
                                            $post_id
                                        )
                                    );
                                ?>"
                            >
                                <?php
                                echo esc_html(
                                    get_the_title(
                                        $post_id
                                    )
                                );
                                ?>
                            </a>

                        </h2>


                        <?php if ( $person ) : ?>

                                                        <?php if (
                                $person['birth_date']
                                || $person['death_date']
                            ) : ?>

                                <p class="jfa-person-overview-lifespan">

                                    <?php

                                    $birth_year =
                                        $jfa_person_overview_year(
                                            $person['birth_date']
                                        );

                                    $death_year =
                                        $jfa_person_overview_year(
                                            $person['death_date']
                                        );


                                    if ( $birth_year !== '' ) {
                                        echo esc_html(
                                            $birth_year
                                        );
                                    }

                                    if (
                                        $birth_year !== ''
                                        && $death_year !== ''
                                    ) {
                                        echo '–';
                                    }

                                    if ( $death_year !== '' ) {
                                        echo esc_html(
                                            $death_year
                                        );
                                    }

                                    ?>

                                </p>

                            <?php endif; ?>


                            <?php if (
                                $person['birth_place']
                            ) : ?>

                                <p class="jfa-person-overview-place">
                                    <span class="jfa-person-meta-label">
                                        <?php
                                        esc_html_e(
                                            'Birthplace',
                                            'family-archive'
                                        );
                                        ?>
                                    </span>
                                    <?php
                                    echo esc_html(
                                        $person['birth_place']
                                    );
                                    ?>
                                </p>

                            <?php endif; ?>

                        <?php endif; ?>

                        <span
                            class="jfa-person-overview-cta"
                            aria-hidden="true"
                        >
                            <?php
                            esc_html_e(
                                'View person',
                                'family-archive'
                            );
                            ?>
                            <span>→</span>
                        </span>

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
                if ( $search !== '' ) {

                    esc_html_e(
                        'No people match your search.',
                        'family-archive'
                    );

                } else {

                    esc_html_e(
                        'There are no active people to display.',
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
