<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

jfa_document_start();

jfa_output_private_navigation();


$profiles =
    jfa_tree_active_profiles();

$selected =
    jfa_tree_selected_profile();


/*
 * Om ingen person valts använder vi
 * första aktiva profil som start.
 */
if (
    ! $selected
    && $profiles
) {
    $selected =
        $profiles[0];
}


$person_data = $selected
    ? jfa_tree_person_data(
        $selected
    )
    : null;

?>

<main class="jfa-wrap jfa-tree-page">


    <header class="jfa-tree-header">

        <p class="jfa-tree-kicker">
            <?php
            esc_html_e(
                'EXPLORE THE FAMILY',
                'family-archive'
            );
            ?>
        </p>

        <h1>
            <?php
            esc_html_e(
                'Family tree',
                'family-archive'
            );
            ?>
        </h1>

        <p>
            <?php
            esc_html_e(
                'Choose a starting person and navigate through family relationships. Click a person card to open their profile.',
                'family-archive'
            );
            ?>

            <?php
            /*
             * translators: %s: the "View from here" action.
             */
            printf(
                /* translators: %s: the "View from here" action. */
                esc_html__(
                    'Use %s to change the perspective in the tree.',
                    'family-archive'
                ),
                '<strong>'
                . esc_html__(
                    'View from here',
                    'family-archive'
                )
                . '</strong>'
            );
            ?>
        </p>

    </header>


    <form
        method="get"
        action="<?php
            echo esc_url(
                jfa_get_route_url( 'tree' )
            );
        ?>"
        class="jfa-tree-selector"
    >

        <label for="jfa-tree-person">
            <?php
            esc_html_e(
                'Choose starting person',
                'family-archive'
            );
            ?>
        </label>

        <select
            id="jfa-tree-person"
            name="person"
        >

            <?php foreach (
                $profiles
                as $profile
            ) : ?>

                <option
                    value="<?php
                        echo esc_attr(
                            $profile->ID
                        );
                    ?>"
                    <?php
                    selected(
                        $selected
                            ? $selected->ID
                            : 0,
                        $profile->ID
                    );
                    ?>
                >
                    <?php
                    echo esc_html(
                        $profile->post_title
                    );
                    ?>
                </option>

            <?php endforeach; ?>

        </select>


        <button
            type="submit"
            class="button"
        >
            <?php
            esc_html_e(
                'View',
                'family-archive'
            );
            ?>
        </button>

    </form>


    <?php if ( $person_data ) : ?>

        <?php

        $parent_families =
            jfa_tree_get_parent_family_branches(
                $person_data
            );


        $parent_branch_count = 0;

        $has_parent_ancestors =
            false;


        foreach (
            $parent_families
            as $parent_family
        ) {

            $parent_branch_count +=
                count(
                    $parent_family['parents']
                );


            foreach (
                $parent_family['parents']
                as $parent_branch
            ) {

                if (
                    ! empty(
                        $parent_branch[
                            'ancestors'
                        ]['parent_1']['profile']
                    )
                    || ! empty(
                        $parent_branch[
                            'ancestors'
                        ]['parent_2']['profile']
                    )
                ) {
                    $has_parent_ancestors =
                        true;
                }
            }
        }


        $families =
            jfa_tree_get_families(
                $person_data
            );

        ?>


        <div class="jfa-tree-chart">


            <?php if (
                $has_parent_ancestors
            ) : ?>


                <!-- ========================================
                     FÖRÄLDRARS FÖRÄLDRAR
                     ======================================== -->

                <div class="jfa-tree-generation-label">

                    <strong>
                        <?php
                        esc_html_e(
                            'Grandparents',
                            'family-archive'
                        );
                        ?>
                    </strong>

                    <span>
                        <?php
                        esc_html_e(
                            'Generation −2',
                            'family-archive'
                        );
                        ?>
                    </span>

                </div>


                <section
                    class="
                        jfa-tree-generation
                        jfa-tree-lineage-grandparents
                    "
                    style="
                        --parent-branch-count:
                        <?php
                        echo esc_attr(
                            max(
                                1,
                                $parent_branch_count
                            )
                        );
                        ?>;
                    "
                >


                    <?php foreach (
                        $parent_families
                        as $parent_family
                    ) : ?>

                        <?php

                        $family_span =
                            count(
                                $parent_family[
                                    'parents'
                                ]
                            );

                        ?>


                        <div
                            class="
                                jfa-tree-lineage-family
                                jfa-tree-lineage-family-<?php
                                    echo esc_attr(
                                        $parent_family[
                                            'type'
                                        ]
                                    );
                                ?>
                            "
                            style="
                                --family-span:
                                <?php
                                echo esc_attr(
                                    max(
                                        1,
                                        $family_span
                                    )
                                );
                                ?>;
                            "
                        >


                            <?php foreach (
                                $parent_family['parents']
                                as $parent_branch
                            ) : ?>

                                <?php

                                $known_ancestors =
                                    array();


                                foreach (
                                    array(
                                        'parent_1',
                                        'parent_2',
                                    )
                                    as $ancestor_key
                                ) {

                                    $ancestor =
                                        $parent_branch[
                                            'ancestors'
                                        ][
                                            $ancestor_key
                                        ];

                                    if (
                                        ! empty(
                                            $ancestor[
                                                'profile'
                                            ]
                                        )
                                    ) {
                                        $known_ancestors[] =
                                            $ancestor;
                                    }
                                }


                                $ancestor_count =
                                    count(
                                        $known_ancestors
                                    );

                                ?>


                                <div
                                    class="
                                        jfa-tree-ancestor-branch
                                        has-<?php
                                            echo esc_attr(
                                                $ancestor_count
                                            );
                                        ?>-ancestors
                                    "
                                >


                                    <?php if (
                                        $known_ancestors
                                    ) : ?>

                                        <div class="jfa-tree-ancestor-pair">

                                            <?php foreach (
                                                $known_ancestors
                                                as $ancestor
                                            ) : ?>

                                                <div
                                                    class="
                                                        jfa-tree-ancestor-slot
                                                    "
                                                >

                                                    <?php
                                                    jfa_render_tree_person_card(
                                                        $ancestor[
                                                            'profile'
                                                        ],
                                                        $ancestor[
                                                            'relation'
                                                        ]
                                                    );
                                                    ?>

                                                </div>

                                            <?php endforeach; ?>

                                        </div>

                                    <?php endif; ?>


                                </div>

                            <?php endforeach; ?>


                        </div>

                    <?php endforeach; ?>


                </section>


            <?php endif; ?>


            <!-- ========================================
                 FÖRÄLDRAR
                 ======================================== -->

            <div class="jfa-tree-generation-label">

                <strong>
                    <?php
                    esc_html_e(
                        'Parents',
                        'family-archive'
                    );
                    ?>
                </strong>

                <span>
                    <?php
                    esc_html_e(
                        'Generation −1',
                        'family-archive'
                    );
                    ?>
                </span>

            </div>


            <section
                class="
                    jfa-tree-generation
                    jfa-tree-lineage-parents
                    <?php
                    echo count(
                        $parent_families
                    ) > 1
                        ? 'has-multiple-parent-families'
                        : 'has-single-parent-family';
                    ?>
                "
                style="
                    --parent-branch-count:
                    <?php
                    echo esc_attr(
                        max(
                            1,
                            $parent_branch_count
                        )
                    );
                    ?>;
                "
            >


                <?php foreach (
                    $parent_families
                    as $parent_family
                ) : ?>

                    <?php

                    $family_span =
                        count(
                            $parent_family[
                                'parents'
                            ]
                        );

                    ?>


                    <div
                        class="
                            jfa-tree-lineage-family
                            jfa-tree-lineage-parent-family
                            jfa-tree-lineage-family-<?php
                                echo esc_attr(
                                    $parent_family[
                                        'type'
                                    ]
                                );
                            ?>
                            has-<?php
                                echo esc_attr(
                                    $family_span
                                );
                            ?>-parents
                        "
                        style="
                            --family-span:
                            <?php
                            echo esc_attr(
                                max(
                                    1,
                                    $family_span
                                )
                            );
                            ?>;
                        "
                    >


                        <?php foreach (
                            $parent_family['parents']
                            as $parent_branch
                        ) : ?>

                            <?php

                            $branch_has_ancestors =
                                ! empty(
                                    $parent_branch[
                                        'ancestors'
                                    ]['parent_1']['profile']
                                )
                                || ! empty(
                                    $parent_branch[
                                        'ancestors'
                                    ]['parent_2']['profile']
                                );

                            ?>


                            <div
                                class="
                                    jfa-tree-lineage-parent-branch
                                    <?php
                                    echo $branch_has_ancestors
                                        ? 'has-ancestors'
                                        : '';
                                    ?>
                                "
                            >

                                <?php
                                jfa_render_tree_person_card(
                                    $parent_branch[
                                        'profile'
                                    ],
                                    $parent_branch[
                                        'relation'
                                    ]
                                );
                                ?>

                            </div>

                        <?php endforeach; ?>


                    </div>

                <?php endforeach; ?>


            </section>


            <!-- ========================================
                 STARTPERSON + PARTNER
                 ======================================== -->

            <div class="jfa-tree-generation-label">

                <strong>
                    <?php
                    esc_html_e(
                        'Starting person',
                        'family-archive'
                    );
                    ?>
                </strong>

                <span>
                    <?php
                    esc_html_e(
                        'Generation 0',
                        'family-archive'
                    );
                    ?>
                </span>

            </div>


            <section class="jfa-tree-generation jfa-tree-focus-generation">

                <div class="jfa-tree-focus-family">

                    <div class="jfa-tree-focus-person">

                        <?php
                        jfa_render_tree_person_card(
                            $selected,
                            __(
                                'Starting person',
                                'family-archive'
                            ),
                            true
                        );
                        ?>

                    </div>


                    <?php if ( $families ) : ?>

                        <div class="jfa-tree-partners">

                            <?php foreach (
                                $families
                                as $family
                            ) : ?>

                                <?php if (
                                    $family['spouse']
                                ) : ?>

                                    <div class="jfa-tree-partner-pair">

                                        <span
                                            class="jfa-tree-couple-symbol"
                                            aria-hidden="true"
                                        >
                                            ─
                                        </span>

                                        <?php
                                        jfa_render_tree_person_card(
                                            $family['spouse'],
                                            __(
                                                'Partner',
                                                'family-archive'
                                            )
                                        );
                                        ?>

                                    </div>

                                <?php endif; ?>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                </div>

            </section>


            <!-- ========================================
                 BARN
                 ======================================== -->

            <?php

            $has_children = false;

            foreach (
                $families
                as $family
            ) {

                if (
                    ! empty(
                        $family['children']
                    )
                ) {
                    $has_children = true;
                    break;
                }
            }

            ?>


            <?php if ( $has_children ) : ?>

                <div class="jfa-tree-generation-label">

                    <strong>
                        <?php
                        esc_html_e(
                            'Children',
                            'family-archive'
                        );
                        ?>
                    </strong>

                    <span>
                        <?php
                        esc_html_e(
                            'Generation +1',
                            'family-archive'
                        );
                        ?>
                    </span>

                </div>


                <section class="jfa-tree-generation jfa-tree-children">

                    <?php foreach (
                        $families
                        as $family_index => $family
                    ) : ?>

                        <?php if (
                            empty(
                                $family['children']
                            )
                        ) {
                            continue;
                        }
                        ?>

                        <div class="jfa-tree-child-family">

                            <?php if (
                                count( $families ) > 1
                                && $family['spouse']
                            ) : ?>

                                <div class="jfa-tree-child-family-label">

                                    <?php
                                    /*
                                     * translators: %s: partner name.
                                     */
                                    printf(
                                        /* translators: %s: partner name. */
                                        esc_html__(
                                            'Children with %s',
                                            'family-archive'
                                        ),
                                        esc_html(
                                            get_the_title(
                                                $family[
                                                    'spouse'
                                                ]->ID
                                            )
                                        )
                                    );
                                    ?>

                                </div>

                            <?php endif; ?>


                            <div class="jfa-tree-children-row">

                                <?php foreach (
                                    $family['children']
                                    as $child
                                ) : ?>

                                    <?php
                                    jfa_render_tree_person_card(
                                        $child,
                                        __(
                                            'Child',
                                            'family-archive'
                                        )
                                    );
                                    ?>

                                <?php endforeach; ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </section>

            <?php endif; ?>


        </div>


        <aside class="jfa-tree-help">

            <strong>
                <?php
                esc_html_e(
                    'How to navigate:',
                    'family-archive'
                );
                ?>
            </strong>

            <p>
                <?php
                /*
                 * translators: %s: the "View from here" action.
                 */
                printf(
                    /* translators: %s: the "View from here" action. */
                    esc_html__(
                        'Click a person card to open their profile with stories, photos, and archive material. Click %s to center the family tree on that person.',
                        'family-archive'
                    ),
                    '<strong>'
                    . esc_html__(
                        'View from here',
                        'family-archive'
                    )
                    . '</strong>'
                );
                ?>
            </p>

        </aside>


    <?php else : ?>

        <p>
            <?php
            esc_html_e(
                'There are no active people to display.',
                'family-archive'
            );
            ?>
        </p>

    <?php endif; ?>

</main>

<?php

jfa_document_end();
