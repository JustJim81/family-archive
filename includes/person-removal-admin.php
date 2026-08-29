<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * PERSON REMOVAL ADMIN
 * =========================================================
 *
 * All normal borttagning av jfa_person ska gå via
 * jfa_remove_person_from_archive().
 *
 * WordPress vanliga Trash/Delete-länkar döljs därför från
 * admin-UI:t.
 */


/**
 * URL till säker granskningssida före borttagning.
 */
function jfa_person_removal_review_url(
    $person_post_id,
    $extra_args = array()
) {

    $person_post_id =
        absint(
            $person_post_id
        );


    if (
        ! $person_post_id
        || get_post_type(
            $person_post_id
        ) !== 'jfa_person'
    ) {
        return '';
    }


    $args =
        array_merge(
            array(
                'page' =>
                    'jfa-remove-person',

                'person_id' =>
                    $person_post_id,
            ),
            is_array( $extra_args )
                ? $extra_args
                : array()
        );


    $url =
        add_query_arg(
            $args,
            admin_url(
                'admin.php'
            )
        );


    return wp_nonce_url(
        $url,
        'jfa_review_person_removal_'
            . $person_post_id,
        'jfa_remove_review_nonce'
    );
}


/**
 * Dold admin-sida för bekräftelsen.
 */
function jfa_person_removal_admin_menu() {

    add_submenu_page(
        null,
        __(
            'Remove person from archive',
            'family-archive'
        ),
        __(
            'Remove person from archive',
            'family-archive'
        ),
        'jfa_manage_people',
        'jfa-remove-person',
        'jfa_person_removal_confirmation_page'
    );
}

add_action(
    'admin_menu',
    'jfa_person_removal_admin_menu',
    20
);


/**
 * Etiketter för materialreferenser.
 */
function jfa_person_removal_reference_labels() {

    return array(
        'photos' =>
            __(
                'Photographs',
                'family-archive'
            ),

        'archive_items' =>
            __(
                'Documents and archive items',
                'family-archive'
            ),

        'album_images' =>
            __(
                'Album image identifications',
                'family-archive'
            ),

        'stories' =>
            __(
                'Stories',
                'family-archive'
            ),

        'photo_identifications' =>
            __(
                'Photo identification decisions',
                'family-archive'
            ),
    );
}


/**
 * Metabox på personredigeringen.
 *
 * Själva borttagningen sker aldrig här direkt.
 */
function jfa_person_removal_add_meta_box() {

    if (
        ! current_user_can(
            'jfa_manage_people'
        )
    ) {
        return;
    }


    add_meta_box(
        'jfa-person-removal',
        __(
            'Archive membership',
            'family-archive'
        ),
        'jfa_person_removal_meta_box',
        'jfa_person',
        'side',
        'low'
    );
}

add_action(
    'add_meta_boxes_jfa_person',
    'jfa_person_removal_add_meta_box'
);


/**
 * Rendera metabox.
 */
function jfa_person_removal_meta_box(
    $post
) {

    $person_post_id =
        absint(
            $post->ID
        );


    if (
        ! $person_post_id
        || $post->post_status
            === 'auto-draft'
    ) {

        echo '<p>';

        esc_html_e(
            'Save the person before managing archive membership.',
            'family-archive'
        );

        echo '</p>';

        return;
    }


    $references =
        jfa_get_person_archive_references(
            $person_post_id
        );

    $reference_count =
        jfa_count_person_archive_references(
            $references
        );


    if ( $reference_count > 0 ) {

        echo '<p>';

        printf(
            esc_html(
                /* translators: %d: Number of archive items connected to the person. */
                _n(
                    'This person is connected to %d archive item.',
                    'This person is connected to %d archive items.',
                    $reference_count,
                    'family-archive'
                )
            ),
            absint(
                $reference_count
            )
        );

        echo '</p>';


        echo '<p class="description">';

        esc_html_e(
            'Archive material must be reviewed before the person can be removed.',
            'family-archive'
        );

        echo '</p>';

    } else {

        echo '<p>';

        esc_html_e(
            'This person can be removed from the family archive.',
            'family-archive'
        );

        echo '</p>';
    }


    $url =
        jfa_person_removal_review_url(
            $person_post_id
        );


    if ( $url !== '' ) {

        echo '<p>';

        echo '<a class="button button-secondary" href="'
            . esc_url( $url )
            . '">';

        esc_html_e(
            'Review removal',
            'family-archive'
        );

        echo '</a>';

        echo '</p>';
    }
}


/**
 * Lägg till säker borttagningslänk i personlistan.
 *
 * Samtidigt tas WordPress Trash/Delete bort därifrån.
 */
function jfa_person_removal_row_actions(
    $actions,
    $post
) {

    if (
        ! $post instanceof WP_Post
        || $post->post_type
            !== 'jfa_person'
    ) {
        return $actions;
    }


    unset(
        $actions['trash'],
        $actions['delete']
    );


    if (
        current_user_can(
            'jfa_manage_people'
        )
    ) {

        $url =
            jfa_person_removal_review_url(
                $post->ID
            );


        if ( $url !== '' ) {

            $actions[
                'jfa_remove_from_archive'
            ] =
                '<a href="'
                . esc_url( $url )
                . '">'
                . esc_html__(
                    'Remove from archive',
                    'family-archive'
                )
                . '</a>';
        }
    }


    return $actions;
}

add_filter(
    'post_row_actions',
    'jfa_person_removal_row_actions',
    20,
    2
);


/**
 * Ta bort Trash/Delete från bulk actions.
 */
function jfa_person_removal_bulk_actions(
    $actions
) {

    unset(
        $actions['trash'],
        $actions['delete']
    );


    return $actions;
}

add_filter(
    'bulk_actions-edit-jfa_person',
    'jfa_person_removal_bulk_actions'
);


/**
 * Dölj WordPress vanliga delete/trash-länk även i
 * standard-submitboxen.
 *
 * Detta påverkar endast länken i admin-UI:t.
 * Intern kod som wp_delete_post() använder påverkas inte.
 */
function jfa_person_removal_hide_default_delete_link(
    $delete_link,
    $post_id,
    $force_delete
) {

    unset( $force_delete );


    if (
        get_post_type(
            $post_id
        ) === 'jfa_person'
    ) {
        return '';
    }


    return $delete_link;
}

add_filter(
    'get_delete_post_link',
    'jfa_person_removal_hide_default_delete_link',
    20,
    3
);


/**
 * Rendera materialöversikt.
 */
function jfa_person_removal_reference_table(
    $references
) {

    $labels =
        jfa_person_removal_reference_labels();


    echo '<table class="widefat striped">';
    echo '<tbody>';


    foreach (
        $labels
        as $key => $label
    ) {

        $count =
            count(
                (array)
                    (
                        $references[
                            $key
                        ]
                        ?? array()
                    )
            );


        echo '<tr>';

        echo '<th>';
        echo esc_html(
            $label
        );
        echo '</th>';

        echo '<td>';
        echo esc_html(
            (string)
                $count
        );
        echo '</td>';

        echo '</tr>';
    }


    echo '</tbody>';
    echo '</table>';
}


/**
 * Rendera sparade importidentiteter.
 */
function jfa_person_removal_source_list(
    $person_post_id
) {

    $links =
        jfa_get_person_source_links(
            $person_post_id
        );


    if ( ! $links ) {

        echo '<p>';

        esc_html_e(
            'This person has no linked import identity. No import exclusion is required.',
            'family-archive'
        );

        echo '</p>';

        return;
    }


    echo '<ul>';


    foreach (
        $links
        as $link
    ) {

        $source =
            jfa_get_import_source_by_id(
                absint(
                    $link[
                        'import_source_id'
                    ]
                    ?? 0
                )
            );


        $label =
            is_array( $source )
                ? trim(
                    (string)
                        (
                            $source[
                                'label'
                            ]
                            ?? ''
                        )
                )
                : '';


        if ( $label === '' ) {

            $label =
                __(
                    'Import source',
                    'family-archive'
                );
        }


        $source_person_id =
            trim(
                (string)
                    (
                        $link[
                            'source_person_id'
                        ]
                        ?? ''
                    )
            );


        echo '<li>';

        echo '<strong>';
        echo esc_html(
            $label
        );
        echo '</strong>';


        if (
            $source_person_id
            !== ''
        ) {

            echo ' &mdash; <code>';
            echo esc_html(
                $source_person_id
            );
            echo '</code>';
        }


        echo '</li>';
    }


    echo '</ul>';


    echo '<p class="description">';

    esc_html_e(
        'Family Archive will remember these source identities as excluded so that the person is not recreated automatically by a later import from the same source.',
        'family-archive'
    );

    echo '</p>';
}


/**
 * Bekräftelsesida.
 */
function jfa_person_removal_confirmation_page() {

    if (
        ! current_user_can(
            'jfa_manage_people'
        )
    ) {

        wp_die(
            esc_html__(
                'You do not have permission to perform this action.',
                'family-archive'
            )
        );
    }


    $person_post_id =
        isset(
            $_GET['person_id']
        )
            ? absint(
                $_GET[
                    'person_id'
                ]
            )
            : 0;


    $nonce =
        isset(
            $_GET[
                'jfa_remove_review_nonce'
            ]
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_GET[
                        'jfa_remove_review_nonce'
                    ]
                )
            )
            : '';


    if (
        ! $person_post_id
        || ! wp_verify_nonce(
            $nonce,
            'jfa_review_person_removal_'
                . $person_post_id
        )
    ) {

        wp_die(
            esc_html__(
                'The request could not be verified.',
                'family-archive'
            )
        );
    }


    $person =
        get_post(
            $person_post_id
        );


    if (
        ! $person
        || $person->post_type
            !== 'jfa_person'
    ) {

        wp_die(
            esc_html__(
                'The person could not be found.',
                'family-archive'
            )
        );
    }


    $references =
        jfa_get_person_archive_references(
            $person_post_id
        );

    $reference_count =
        jfa_count_person_archive_references(
            $references
        );


    $error =
        isset(
            $_GET[
                'jfa_remove_error'
            ]
        )
            ? sanitize_key(
                wp_unslash(
                    $_GET[
                        'jfa_remove_error'
                    ]
                )
            )
            : '';


    ?>
    <div class="wrap">

        <h1>
            <?php
            esc_html_e(
                'Remove person from archive',
                'family-archive'
            );
            ?>
        </h1>


        <h2>
            <?php
            echo esc_html(
                get_the_title(
                    $person_post_id
                )
            );
            ?>
        </h2>


        <?php if (
            $error ===
                'material-changed'
        ) : ?>

            <div
                class="notice notice-error inline"
            >
                <p>
                    <?php
                    esc_html_e(
                        'Archive material was added or changed after the confirmation page was opened. Review the references again before removing this person.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>

        <?php endif; ?>


        <h2>
            <?php
            esc_html_e(
                'Archive material',
                'family-archive'
            );
            ?>
        </h2>


        <?php
        jfa_person_removal_reference_table(
            $references
        );
        ?>


        <h2>
            <?php
            esc_html_e(
                'Import identities',
                'family-archive'
            );
            ?>
        </h2>


        <?php
        jfa_person_removal_source_list(
            $person_post_id
        );
        ?>


        <?php if (
            $reference_count > 0
        ) : ?>

            <div
                class="notice notice-warning inline"
            >
                <p>
                    <strong>
                        <?php
                        esc_html_e(
                            'This person cannot be removed yet.',
                            'family-archive'
                        );
                        ?>
                    </strong>
                </p>

                <p>
                    <?php
                    esc_html_e(
                        'The person is still connected to archive material. Move or remove those person associations first; Family Archive will not detach or delete material automatically.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>

        <?php else : ?>

            <div
                class="notice notice-warning inline"
            >
                <p>
                    <strong>
                        <?php
                        esc_html_e(
                            'This action permanently removes the person profile and its genealogical links from Family Archive.',
                            'family-archive'
                        );
                        ?>
                    </strong>
                </p>

                <p>
                    <?php
                    esc_html_e(
                        'If the person came from an import source, that source identity will be remembered as excluded so that a later reimport does not recreate the person automatically.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>


            <form
                method="post"
                action="<?php
                    echo esc_url(
                        admin_url(
                            'admin-post.php'
                        )
                    );
                ?>"
            >

                <input
                    type="hidden"
                    name="action"
                    value="jfa_remove_person_from_archive"
                >

                <input
                    type="hidden"
                    name="person_id"
                    value="<?php
                        echo esc_attr(
                            $person_post_id
                        );
                    ?>"
                >

                <?php
                wp_nonce_field(
                    'jfa_remove_person_'
                        . $person_post_id,
                    'jfa_remove_person_nonce'
                );
                ?>


                <p>
                    <a
                        class="button button-secondary"
                        href="<?php
                            echo esc_url(
                                get_edit_post_link(
                                    $person_post_id,
                                    'raw'
                                )
                            );
                        ?>"
                    >
                        <?php
                        esc_html_e(
                            'Cancel',
                            'family-archive'
                        );
                        ?>
                    </a>

                    <button
                        type="submit"
                        name="submit"
                        class="button button-primary"
                    >
                        <?php
                        esc_html_e(
                            'Remove from archive',
                            'family-archive'
                        );
                        ?>
                    </button>
                </p>

            </form>

        <?php endif; ?>

    </div>
    <?php
}


/**
 * Genomför bekräftad borttagning.
 */
function jfa_handle_remove_person_from_archive() {

    if (
        ! current_user_can(
            'jfa_manage_people'
        )
    ) {

        wp_die(
            esc_html__(
                'You do not have permission to perform this action.',
                'family-archive'
            )
        );
    }


    $person_post_id =
        isset(
            $_POST[
                'person_id'
            ]
        )
            ? absint(
                $_POST[
                    'person_id'
                ]
            )
            : 0;


    if ( ! $person_post_id ) {

        wp_die(
            esc_html__(
                'Invalid person.',
                'family-archive'
            )
        );
    }


    $nonce =
        isset(
            $_POST[
                'jfa_remove_person_nonce'
            ]
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_POST[
                        'jfa_remove_person_nonce'
                    ]
                )
            )
            : '';


    if (
        ! wp_verify_nonce(
            $nonce,
            'jfa_remove_person_'
                . $person_post_id
        )
    ) {

        wp_die(
            esc_html__(
                'The request could not be verified.',
                'family-archive'
            )
        );
    }


    $result =
        jfa_remove_person_from_archive(
            $person_post_id
        );


    if ( is_wp_error( $result ) ) {

        if (
            $result->get_error_code()
            ===
            'jfa_person_removal_has_archive_material'
        ) {

            $url =
                jfa_person_removal_review_url(
                    $person_post_id,
                    array(
                        'jfa_remove_error' =>
                            'material-changed',
                    )
                );


            wp_safe_redirect(
                $url
            );

            exit;
        }


        wp_die(
            esc_html(
                $result
                    ->get_error_message()
            )
        );
    }


    wp_safe_redirect(
        add_query_arg(
            array(
                'post_type' =>
                    'jfa_person',

                'jfa_person_removed' =>
                    1,
            ),
            admin_url(
                'edit.php'
            )
        )
    );

    exit;
}

add_action(
    'admin_post_jfa_remove_person_from_archive',
    'jfa_handle_remove_person_from_archive'
);


/**
 * Bekräftelse efter lyckad removal.
 */
function jfa_person_removal_admin_notice() {

    if (
        ! current_user_can(
            'jfa_manage_people'
        )
        || empty(
            $_GET[
                'jfa_person_removed'
            ]
        )
    ) {
        return;
    }


    $post_type =
        isset(
            $_GET[
                'post_type'
            ]
        )
            ? sanitize_key(
                wp_unslash(
                    $_GET[
                        'post_type'
                    ]
                )
            )
            : '';


    if (
        $post_type
        !== 'jfa_person'
    ) {
        return;
    }


    ?>
    <div
        class="notice notice-success is-dismissible"
    >
        <p>
            <?php
            esc_html_e(
                'The person has been removed from Family Archive.',
                'family-archive'
            );
            ?>
        </p>
    </div>
    <?php
}

add_action(
    'admin_notices',
    'jfa_person_removal_admin_notice'
);
