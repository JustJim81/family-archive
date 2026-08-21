<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * Hämta alla publicerade arkivobjekt som är kopplade
 * till en viss personprofil.
 */
function jfa_get_person_archive_items( $person_post_id ) {

    $person_post_id = absint( $person_post_id );

    if ( ! $person_post_id ) {
        return array();
    }

    $query = new WP_Query(
        array(
            'post_type'      => 'jfa_archive',
            'post_status'    => 'publish',
            'posts_per_page' => -1,

            'meta_query' => array(
                array(
                    'key'     => '_jfa_archive_people',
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
        '_jfa_archive_date'
    );
}


/**
 * Skapa HTML för en persons arkivmaterial.
 */
function jfa_render_person_archive( $person_post_id ) {

    $archive_items =
        jfa_get_person_archive_items(
            $person_post_id
        );

    if ( empty( $archive_items ) ) {
        return '';
    }

    ob_start();
    ?>

    <section class="jfa-person-archive">

        <h2>
            <?php
            esc_html_e(
                'Archive material',
                'family-archive'
            );
            ?>
        </h2>

        <div class="jfa-person-archive-list">

            <?php foreach (
                $archive_items
                as $archive_item
            ) : ?>

                <?php

                $archive_id = $archive_item->ID;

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

                $document_types = get_the_terms(
                    $archive_id,
                    'jfa_document_type'
                );

                $meta_parts = array();

                if (
                    $document_types
                    && ! is_wp_error(
                        $document_types
                    )
                ) {
                    $meta_parts[] =
                        $document_types[0]->name;
                }

                if ( $date ) {
                    $meta_parts[] = $date;
                }

                if ( $place ) {
                    $meta_parts[] = $place;
                }

                ?>

                <article class="jfa-person-archive-item">

                    <h3>
                        <a href="<?php
                            echo esc_url(
                                get_permalink(
                                    $archive_id
                                )
                            );
                        ?>">
                            <?php
                            echo esc_html(
                                get_the_title(
                                    $archive_id
                                )
                            );
                            ?>
                        </a>
                    </h3>

                    <?php if ( $meta_parts ) : ?>

                        <p class="jfa-person-archive-meta">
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

                </article>

            <?php endforeach; ?>

        </div>

    </section>

    <?php

    return ob_get_clean();
}
