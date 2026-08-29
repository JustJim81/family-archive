<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

jfa_document_start();

jfa_output_private_navigation();

$post_id = get_the_ID();

$identity =
    jfa_get_person_runtime_genealogy_identity(
        $post_id
    );


if ( ! is_array( $identity ) ) {

    echo '<main class="jfa-wrap jfa-person-page"><p>';
    esc_html_e(
        'The person’s genealogy identity could not be found.',
        'family-archive'
    );
    echo '</p></main>';

    jfa_document_end();

    return;
}


$provider_id =
    sanitize_key(
        (string) $identity['provider']
    );

$tree_id =
    (string) $identity['tree_id'];

$external_person_id =
    (string)
        $identity[
            'external_person_id'
        ];


/**
 * =========================================================
 * PERSONDATA
 * =========================================================
 */

$provider =
    jfa_get_genealogy_provider(
        $provider_id
    );


if (
    ! $provider
    instanceof JFA_Genealogy_Provider_Interface
    || ! $provider->is_available()
) {

    echo '<main class="jfa-wrap jfa-person-page"><p>';
    esc_html_e(
        'The genealogy provider is not available.',
        'family-archive'
    );
    echo '</p></main>';

    jfa_document_end();

    return;
}


$person =
    $provider->get_person(
        $tree_id,
        $external_person_id
    );


if ( ! is_array( $person ) ) {

    echo '<main class="jfa-wrap jfa-person-page"><p>';
    esc_html_e(
        'The person could not be found.',
        'family-archive'
    );
    echo '</p></main>';

    jfa_document_end();

    return;
}


$name_record =
    $provider->get_primary_name(
        $tree_id,
        $external_person_id
    );


    $jfa_preferred_name =
        jfa_get_preferred_person_display_title(
            $post_id
        );


    if ( $jfa_preferred_name !== '' ) {

        $name_record = array(
            'first_name' =>
                $jfa_preferred_name,

            'last_name' =>
                '',
        );
    }


if ( is_array( $name_record ) ) {

    $name = trim(
        (
            isset(
                $name_record['first_name']
            )
                ? (string)
                    $name_record['first_name']
                : ''
        )
        . ' '
        . (
            isset(
                $name_record['last_name']
            )
                ? (string)
                    $name_record['last_name']
                : ''
        )
    );

} else {

    $name = trim(
        (
            isset( $person['first_name'] )
                ? (string)
                    $person['first_name']
                : ''
        )
        . ' '
        . (
            isset( $person['last_name'] )
                ? (string)
                    $person['last_name']
                : ''
        )
    );
}


$birth_date =
    isset( $person['birth_date'] )
        ? (string) $person['birth_date']
        : '';

$death_date =
    isset( $person['death_date'] )
        ? (string) $person['death_date']
        : '';

$birth_place =
    isset( $person['birth_place'] )
        ? (string) $person['birth_place']
        : '';

$death_place =
    isset( $person['death_place'] )
        ? (string) $person['death_place']
        : '';


/**
 * =========================================================
 * FÖRÄLDRAR
 * =========================================================
 *
 * Providern kan koppla en person till flera
 * föräldrafamiljer.
 *
 * Endast aktiva/synliga JFA-personer visas.
 */

$visible_parent_families = array();

$parent_families =
    $provider->get_parent_families(
        $tree_id,
        $external_person_id
    );


/*
 * Primärfamiljen först.
 */
usort(
    $parent_families,
    static function ( $a, $b ) {

        $a_primary =
            is_array( $a )
            && ! empty( $a['is_primary'] );

        $b_primary =
            is_array( $b )
            && ! empty( $b['is_primary'] );


        if ( $a_primary === $b_primary ) {
            return 0;
        }


        return $a_primary
            ? -1
            : 1;
    }
);


foreach (
    (array) $parent_families
    as $parent_family
) {

    if ( ! is_array( $parent_family ) ) {
        continue;
    }


    $family_id =
        isset(
            $parent_family['external_id']
        )
            ? (string)
                $parent_family['external_id']
            : '';


    if ( $family_id === '' ) {
        continue;
    }


    $parent_1_id =
        isset(
            $parent_family['parent_1_id']
        )
            ? (string)
                $parent_family['parent_1_id']
            : '';

    $parent_2_id =
        isset(
            $parent_family['parent_2_id']
        )
            ? (string)
                $parent_family['parent_2_id']
            : '';


    $visible_father = null;
    $visible_mother = null;


    if ( $parent_1_id !== '' ) {

        $father_profile =
            jfa_get_published_person_profile_by_genealogy_id(
                $tree_id,
                $parent_1_id,
                $provider_id
            );


        if ( $father_profile ) {

            $father_name =
                $provider->get_primary_name(
                    $tree_id,
                    $parent_1_id
                );


    $jfa_preferred_name =
        jfa_get_preferred_person_display_title(
            $father_profile->ID
        );


    if ( $jfa_preferred_name !== '' ) {

        $father_name = array(
            'first_name' =>
                $jfa_preferred_name,

            'last_name' =>
                '',
        );
    }


            if ( is_array( $father_name ) ) {

                $visible_father = array(
                    'name' => trim(
                        (
                            isset(
                                $father_name[
                                    'first_name'
                                ]
                            )
                                ? (string)
                                    $father_name[
                                        'first_name'
                                    ]
                                : ''
                        )
                        . ' '
                        . (
                            isset(
                                $father_name[
                                    'last_name'
                                ]
                            )
                                ? (string)
                                    $father_name[
                                        'last_name'
                                    ]
                                : ''
                        )
                    ),

                    'url' =>
                        get_permalink(
                            $father_profile->ID
                        ),
                );
            }
        }
    }


    if ( $parent_2_id !== '' ) {

        $mother_profile =
            jfa_get_published_person_profile_by_genealogy_id(
                $tree_id,
                $parent_2_id,
                $provider_id
            );


        if ( $mother_profile ) {

            $mother_name =
                $provider->get_primary_name(
                    $tree_id,
                    $parent_2_id
                );


    $jfa_preferred_name =
        jfa_get_preferred_person_display_title(
            $mother_profile->ID
        );


    if ( $jfa_preferred_name !== '' ) {

        $mother_name = array(
            'first_name' =>
                $jfa_preferred_name,

            'last_name' =>
                '',
        );
    }


            if ( is_array( $mother_name ) ) {

                $visible_mother = array(
                    'name' => trim(
                        (
                            isset(
                                $mother_name[
                                    'first_name'
                                ]
                            )
                                ? (string)
                                    $mother_name[
                                        'first_name'
                                    ]
                                : ''
                        )
                        . ' '
                        . (
                            isset(
                                $mother_name[
                                    'last_name'
                                ]
                            )
                                ? (string)
                                    $mother_name[
                                        'last_name'
                                    ]
                                : ''
                        )
                    ),

                    'url' =>
                        get_permalink(
                            $mother_profile->ID
                        ),
                );
            }
        }
    }


    if (
        ! $visible_father
        && ! $visible_mother
    ) {
        continue;
    }


    $visible_parent_families[] = array(
        'family_id' =>
            $family_id,

        'primary' =>
            ! empty(
                $parent_family['is_primary']
            ),

        'relation_type' =>
            jfa_get_parent_relation_type(
                $tree_id,
                $external_person_id,
                $family_id
            ),

        'father' =>
            $visible_father,

        'mother' =>
            $visible_mother,
    );
}


/**
 * =========================================================
 * PARTNERS OCH BARN
 * =========================================================
 *
 * En familj visas bara om minst en synlig partner
 * eller ett synligt barn återstår.
 */

$visible_families = array();

$families =
    $provider->get_spouse_families(
        $tree_id,
        $external_person_id
    );


foreach (
    (array) $families
    as $family
) {

    if ( ! is_array( $family ) ) {
        continue;
    }


    $visible_spouse = null;
    $visible_children = array();


    $family_id =
        isset( $family['external_id'] )
            ? (string)
                $family['external_id']
            : '';

    $parent_1_id =
        isset( $family['parent_1_id'] )
            ? (string)
                $family['parent_1_id']
            : '';

    $parent_2_id =
        isset( $family['parent_2_id'] )
            ? (string)
                $family['parent_2_id']
            : '';


    if (
        $parent_1_id
        === $external_person_id
    ) {

        $spouse_id =
            $parent_2_id;

    } elseif (
        $parent_2_id
        === $external_person_id
    ) {

        $spouse_id =
            $parent_1_id;

    } else {

        $spouse_id = '';
    }


    if ( $spouse_id !== '' ) {

        $spouse_profile =
            jfa_get_published_person_profile_by_genealogy_id(
                $tree_id,
                $spouse_id,
                $provider_id
            );


        if ( $spouse_profile ) {

            $spouse_name =
                $provider->get_primary_name(
                    $tree_id,
                    $spouse_id
                );


    $jfa_preferred_name =
        jfa_get_preferred_person_display_title(
            $spouse_profile->ID
        );


    if ( $jfa_preferred_name !== '' ) {

        $spouse_name = array(
            'first_name' =>
                $jfa_preferred_name,

            'last_name' =>
                '',
        );
    }


            if ( is_array( $spouse_name ) ) {

                $visible_spouse = array(
                    'name' => trim(
                        (
                            isset(
                                $spouse_name[
                                    'first_name'
                                ]
                            )
                                ? (string)
                                    $spouse_name[
                                        'first_name'
                                    ]
                                : ''
                        )
                        . ' '
                        . (
                            isset(
                                $spouse_name[
                                    'last_name'
                                ]
                            )
                                ? (string)
                                    $spouse_name[
                                        'last_name'
                                    ]
                                : ''
                        )
                    ),

                    'url' =>
                        get_permalink(
                            $spouse_profile->ID
                        ),
                );
            }
        }
    }


    if ( $family_id !== '' ) {

        $children =
            $provider->get_children(
                $tree_id,
                $family_id
            );


        foreach (
            (array) $children
            as $child
        ) {

            if ( ! is_array( $child ) ) {
                continue;
            }


            $child_id =
                isset(
                    $child[
                        'external_person_id'
                    ]
                )
                    ? (string)
                        $child[
                            'external_person_id'
                        ]
                    : '';


            if ( $child_id === '' ) {
                continue;
            }


            $child_profile =
                jfa_get_published_person_profile_by_genealogy_id(
                    $tree_id,
                    $child_id,
                    $provider_id
                );


            if ( ! $child_profile ) {
                continue;
            }


            $child_name =
                $provider->get_primary_name(
                    $tree_id,
                    $child_id
                );


    $jfa_preferred_name =
        jfa_get_preferred_person_display_title(
            $child_profile->ID
        );


    if ( $jfa_preferred_name !== '' ) {

        $child_name = array(
            'first_name' =>
                $jfa_preferred_name,

            'last_name' =>
                '',
        );
    }


            if ( ! is_array( $child_name ) ) {
                continue;
            }


            $visible_children[] = array(
                'name' => trim(
                    (
                        isset(
                            $child_name[
                                'first_name'
                            ]
                        )
                            ? (string)
                                $child_name[
                                    'first_name'
                                ]
                            : ''
                    )
                    . ' '
                    . (
                        isset(
                            $child_name[
                                'last_name'
                            ]
                        )
                            ? (string)
                                $child_name[
                                    'last_name'
                                ]
                            : ''
                    )
                ),

                'url' =>
                    get_permalink(
                        $child_profile->ID
                    ),
            );
        }
    }


    if (
        ! $visible_spouse
        && ! $visible_children
    ) {
        continue;
    }


    $visible_families[] = array(
        'spouse' =>
            $visible_spouse,

        'children' =>
            $visible_children,
    );
}


/**
 * =========================================================
 * BERÄTTELSE OCH PORTRÄTT
 * =========================================================
 */

$biography = trim(
    get_post_field(
        'post_content',
        $post_id
    )
);


$portrait_id = get_post_thumbnail_id(
    $post_id
);

$has_portrait = (bool) $portrait_id;

$portrait_url = '';

if ( $has_portrait ) {

    $portrait_url = jfa_private_media_url(
        $portrait_id,
        false,
        'large'
    );
}


$portrait_alt = '';

if ( $portrait_id ) {

    $portrait_alt = get_post_meta(
        $portrait_id,
        '_wp_attachment_image_alt',
        true
    );

    if ( ! $portrait_alt ) {
        $portrait_alt = $name;
    }
}

?>

<main class="jfa-wrap">

    <article class="jfa-person">


        <!-- =================================================
             PERSONHUVUD
             ================================================= -->

        <div class="jfa-profile-toolbar">

            <a
                href="<?php
                    echo esc_url(
                        jfa_get_route_url( 'people' )
                    );
                ?>"
                class="jfa-profile-back"
            >
                <span aria-hidden="true">←</span>
                <?php
                esc_html_e(
                    'All people',
                    'family-archive'
                );
                ?>
            </a>

        </div>


        <header class="jfa-hero<?php
            echo $has_portrait
                ? ''
                : ' jfa-hero-no-portrait';
        ?>">

            <?php if ( $has_portrait ) : ?>

                <div class="jfa-portrait">

                    <img
                        src="<?php
                            echo esc_url(
                                $portrait_url
                            );
                        ?>"
                        alt="<?php
                            echo esc_attr(
                                $portrait_alt
                            );
                        ?>"
                    >

                </div>

            <?php endif; ?>


            <div class="jfa-hero-info">

                <p class="jfa-profile-kicker">
                    <?php
                    esc_html_e(
                        'Person profile',
                        'family-archive'
                    );
                    ?>
                </p>

                <h1>
                    <?php
                    echo esc_html(
                        $name
                    );
                    ?>
                </h1>


                <?php if (
                    $birth_date
                    || $death_date
                ) : ?>

                    <p class="jfa-lifespan">

                        <?php

                        if ( $birth_date ) {

                            echo esc_html(
                                $birth_date
                            );
                        }


                        if (
                            $birth_date
                            && $death_date
                        ) {

                            echo ' – ';
                        }


                        if ( $death_date ) {

                            echo esc_html(
                                $death_date
                            );
                        }

                        ?>

                    </p>

                <?php endif; ?>


                <?php if (
                    $birth_place
                    || $death_place
                ) : ?>

                    <div class="jfa-person-facts">

                        <?php if (
                            $birth_place
                        ) : ?>

                            <div class="jfa-person-fact">

                                <span class="jfa-person-fact-label">
                                    <?php
                                    esc_html_e(
                                        'Born',
                                        'family-archive'
                                    );
                                    ?>
                                </span>

                                <span>
                                    <?php
                                    echo esc_html(
                                        $birth_place
                                    );
                                    ?>
                                </span>

                            </div>

                        <?php endif; ?>


                        <?php if (
                            $death_place
                        ) : ?>

                            <div class="jfa-person-fact">

                                <span class="jfa-person-fact-label">
                                    <?php
                                    esc_html_e(
                                        'Died',
                                        'family-archive'
                                    );
                                    ?>
                                </span>

                                <span>
                                    <?php
                                    echo esc_html(
                                        $death_place
                                    );
                                    ?>
                                </span>

                            </div>

                        <?php endif; ?>

                    </div>

                <?php endif; ?>

            </div>

        </header>


        <!-- =================================================
             FÖRÄLDRAR
             ================================================= -->

        <?php if (
            $visible_parent_families
        ) : ?>


            <?php foreach (
                $visible_parent_families
                as $parent_group
            ) : ?>

                <?php

                $parent_labels =
                    jfa_parent_relation_labels(
                        $parent_group[
                            'relation_type'
                        ]
                    );

                $has_two_parents = (
                    $parent_group['father']
                    && $parent_group['mother']
                );

                ?>

                <section class="jfa-card jfa-relations-card">

                    <h2>

                        <?php if (
                            $parent_group['primary']
                        ) : ?>

                            <?php
                            esc_html_e(
                                'Parents',
                                'family-archive'
                            );
                            ?>

                        <?php else : ?>

                            <?php

                            echo esc_html(
                                $has_two_parents
                                    ? $parent_labels[
                                        'heading_plural'
                                    ]
                                    : $parent_labels[
                                        'heading_single'
                                    ]
                            );

                            ?>

                        <?php endif; ?>

                    </h2>


                    <?php if (
                        $parent_group['father']
                    ) : ?>

                        <p>

                            <strong>
                                <?php

                                echo esc_html(
                                    $parent_group['primary']
                                        ? __(
                                            'Father:',
                                            'family-archive'
                                        )
                                        : $parent_labels[
                                            'father'
                                        ] . ':'
                                );

                                ?>
                            </strong>

                            <a
                                href="<?php
                                    echo esc_url(
                                        $parent_group[
                                            'father'
                                        ]['url']
                                    );
                                ?>"
                            >
                                <?php
                                echo esc_html(
                                    $parent_group[
                                        'father'
                                    ]['name']
                                );
                                ?>
                            </a>

                        </p>

                    <?php endif; ?>


                    <?php if (
                        $parent_group['mother']
                    ) : ?>

                        <p>

                            <strong>
                                <?php

                                echo esc_html(
                                    $parent_group['primary']
                                        ? __(
                                            'Mother:',
                                            'family-archive'
                                        )
                                        : $parent_labels[
                                            'mother'
                                        ] . ':'
                                );

                                ?>
                            </strong>

                            <a
                                href="<?php
                                    echo esc_url(
                                        $parent_group[
                                            'mother'
                                        ]['url']
                                    );
                                ?>"
                            >
                                <?php
                                echo esc_html(
                                    $parent_group[
                                        'mother'
                                    ]['name']
                                );
                                ?>
                            </a>

                        </p>

                    <?php endif; ?>

                </section>

            <?php endforeach; ?>


        <?php endif; ?>


        <!-- =================================================
             FAMILJ
             ================================================= -->

        <?php if (
            $visible_families
        ) : ?>

            <section class="jfa-card jfa-relations-card" id="familj">

                <h2>
                    <?php
                    esc_html_e(
                        'Family',
                        'family-archive'
                    );
                    ?>
                </h2>


                <?php foreach (
                    $visible_families
                    as $family
                ) : ?>


                    <?php if (
                        $family['spouse']
                    ) : ?>

                        <p>

                            <strong>
                                <?php
                                esc_html_e(
                                    'Partner:',
                                    'family-archive'
                                );
                                ?>
                            </strong>

                            <a
                                href="<?php
                                    echo esc_url(
                                        $family[
                                            'spouse'
                                        ]['url']
                                    );
                                ?>"
                            >
                                <?php
                                echo esc_html(
                                    $family[
                                        'spouse'
                                    ]['name']
                                );
                                ?>
                            </a>

                        </p>

                    <?php endif; ?>


                    <?php if (
                        $family['children']
                    ) : ?>

                        <strong>
                            <?php
                            esc_html_e(
                                'Children:',
                                'family-archive'
                            );
                            ?>
                        </strong>

                        <ul>

                            <?php foreach (
                                $family['children']
                                as $child
                            ) : ?>

                                <li>

                                    <a
                                        href="<?php
                                            echo esc_url(
                                                $child['url']
                                            );
                                        ?>"
                                    >
                                        <?php
                                        echo esc_html(
                                            $child['name']
                                        );
                                        ?>
                                    </a>

                                </li>

                            <?php endforeach; ?>

                        </ul>

                    <?php endif; ?>


                <?php endforeach; ?>

            </section>

        <?php endif; ?>


        <!-- =================================================
             TIDSLINJE
             ================================================= -->

        <?php

        $timeline_html =
            jfa_render_person_timeline(
                $post_id,
                $person
            );

        if ( $timeline_html ) {
            echo $timeline_html;
        }

        ?>


        <!-- =================================================
             BERÄTTELSE
             ================================================= -->

        <?php if (
            $biography !== ''
        ) : ?>

            <section class="jfa-card jfa-biography-card" id="berattelse">

                <h2>
                    <?php
                    esc_html_e(
                        'Story',
                        'family-archive'
                    );
                    ?>
                </h2>

                <div class="jfa-biography">

                    <?php
                    echo apply_filters(
                        'the_content',
                        $biography
                    );
                    ?>

                </div>

            </section>

        <?php endif; ?>


        <!-- =================================================
             MINNEN OCH BERÄTTELSER
             ================================================= -->

        <?php

        jfa_render_approved_stories(
            $post_id
        );

        jfa_render_story_submission_form(
            $post_id
        );

        ?>



<!-- =================================================
             FOTOGRAFIER
             ================================================= -->

        <?php

        $photos_html =
            jfa_render_person_photos(
                $post_id
            );

        if ( $photos_html ) {
            echo $photos_html;
        }

        ?>


        <!-- =================================================
             ARKIVMATERIAL
             ================================================= -->

        <?php

        $archive_html =
            jfa_render_person_archive(
                $post_id
            );

        if ( $archive_html ) {
            echo $archive_html;
        }

        ?>


        <!-- =================================================
             SLÄKTTRÄD
             ================================================= -->

        <section class="jfa-card jfa-tree-link-card" id="slakttrad">

            <h2>
                <?php
                esc_html_e(
                    'Family tree',
                    'family-archive'
                );
                ?>
            </h2>

            <p>

                <a
                    href="<?php
                        echo esc_url(
                            add_query_arg(
                                'person',
                                $post_id,
                                jfa_get_route_url( 'tree' )
                            )
                        );
                    ?>"
                    class="button"
                >
                    <?php
                    esc_html_e(
                        'View person in family tree',
                        'family-archive'
                    );
                    ?>
                </a>

            </p>

        </section>


    </article>

</main>

<?php

jfa_document_end();
