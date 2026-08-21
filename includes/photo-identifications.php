<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * POSTTYP
 * =========================================================
 *
 * Identifieringsförslag lagras separat från fotografiet.
 * De visas inte publikt och kan inte öppnas på frontend.
 */

function jfa_register_photo_identification_post_type() {

    register_post_type(
        'jfa_identification',
        array(
            'labels' => array(
                'name'          => __(
                    'Identification suggestions',
                    'family-archive'
                ),
                'singular_name' => __(
                    'Identification suggestion',
                    'family-archive'
                ),
            ),

            'public'              => false,
            'publicly_queryable'  => false,
            'show_ui'             => false,
            'show_in_menu'        => false,
            'show_in_rest'        => false,
            'exclude_from_search' => true,
            'rewrite'             => false,
            'query_var'           => false,
            'supports'            => array(),
        )
    );
}

add_action(
    'init',
    'jfa_register_photo_identification_post_type'
);


/**
 * =========================================================
 * SKAPA FÖRSLAG
 * =========================================================
 */

function jfa_create_photo_identification(
    $photo_id,
    $suggested_name,
    $comment,
    $user_id = 0
) {

    $photo_id = absint(
        $photo_id
    );

    $user_id = $user_id
        ? absint( $user_id )
        : get_current_user_id();


    if (
        ! $photo_id
        || get_post_type( $photo_id )
            !== 'jfa_photo'
    ) {

        return new WP_Error(
            'jfa_invalid_photo',
            __(
                'The photo could not be found.',
                'family-archive'
            )
        );
    }


    if ( ! $user_id ) {

        return new WP_Error(
            'jfa_not_logged_in',
            __(
                'You must be logged in.',
                'family-archive'
            )
        );
    }


    /*
     * Inaktiverade familjekonton ska inte kunna
     * lämna förslag även om en gammal session skulle
     * råka finnas kvar.
     */
    if (
        function_exists(
            'jfa_user_account_is_enabled'
        )
        && ! jfa_user_account_is_enabled(
            $user_id
        )
    ) {

        return new WP_Error(
            'jfa_account_disabled',
            __(
                'The account is disabled.',
                'family-archive'
            )
        );
    }


    $suggested_name =
        sanitize_text_field(
            $suggested_name
        );

    $comment =
        sanitize_textarea_field(
            $comment
        );


    if ( $suggested_name === '' ) {

        return new WP_Error(
            'jfa_missing_name',
            __(
                'Enter who you think the person is.',
                'family-archive'
            )
        );
    }


    $photo =
        get_post(
            $photo_id
        );


    $user =
        get_userdata(
            $user_id
        );


    $title = sprintf(
        '%s – %s',
        $photo
            ? $photo->post_title
            : __(
                'Photo',
                'family-archive'
            ),
        $suggested_name
    );


    $identification_id =
        wp_insert_post(
            array(
                'post_type'   => 'jfa_identification',
                'post_status' => 'publish',
                'post_title'  => $title,
            ),
            true
        );


    if (
        is_wp_error(
            $identification_id
        )
        || ! $identification_id
    ) {

        return new WP_Error(
            'jfa_identification_error',
            __(
                'The suggestion could not be saved.',
                'family-archive'
            )
        );
    }


    update_post_meta(
        $identification_id,
        '_jfa_identification_photo_id',
        $photo_id
    );

    update_post_meta(
        $identification_id,
        '_jfa_identification_name',
        $suggested_name
    );

    update_post_meta(
        $identification_id,
        '_jfa_identification_comment',
        $comment
    );

    update_post_meta(
        $identification_id,
        '_jfa_identification_user_id',
        $user_id
    );

    update_post_meta(
        $identification_id,
        '_jfa_identification_user_name',
        $user
            ? $user->display_name
            : ''
    );

    update_post_meta(
        $identification_id,
        '_jfa_identification_created_at',
        current_time(
            'mysql'
        )
    );

    update_post_meta(
        $identification_id,
        '_jfa_identification_status',
        'pending'
    );


    return $identification_id;
}


/**
 * =========================================================
 * HANTERA FORMULÄR
 * =========================================================
 */

function jfa_handle_photo_identification() {

    if ( ! jfa_user_can_view_private_archive() ) {

        wp_die(
            __(
                'You do not have permission to use the family archive.',
                'family-archive'
            ),
            __(
                'Access denied',
                'family-archive'
            ),
            array(
                'response' => 403,
            )
        );
    }


    $photo_id = isset(
        $_POST['jfa_identification_photo_id']
    )
        ? absint(
            $_POST[
                'jfa_identification_photo_id'
            ]
        )
        : 0;


    if (
        ! $photo_id
        || ! isset(
            $_POST['jfa_identification_nonce']
        )
        || ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST[
                        'jfa_identification_nonce'
                    ]
                )
            ),
            'jfa_photo_identification_'
            . $photo_id
        )
    ) {

        wp_die(
            __(
                'The suggestion could not be verified.',
                'family-archive'
            ),
            __(
                'Invalid request',
                'family-archive'
            ),
            array(
                'response' => 403,
            )
        );
    }


    /*
     * Användaren måste även få se fotografiet.
     */
    if (
        function_exists(
            'jfa_user_can_view_reviewable_post'
        )
        && ! jfa_user_can_view_reviewable_post(
            $photo_id
        )
    ) {

        wp_die(
            __(
                'The photo is not available.',
                'family-archive'
            ),
            __(
                'Not available',
                'family-archive'
            ),
            array(
                'response' => 404,
            )
        );
    }


    $suggested_name = isset(
        $_POST['jfa_identification_name']
    )
        ? sanitize_text_field(
            wp_unslash(
                $_POST[
                    'jfa_identification_name'
                ]
            )
        )
        : '';


    $comment = isset(
        $_POST['jfa_identification_comment']
    )
        ? sanitize_textarea_field(
            wp_unslash(
                $_POST[
                    'jfa_identification_comment'
                ]
            )
        )
        : '';


    $result =
        jfa_create_photo_identification(
            $photo_id,
            $suggested_name,
            $comment,
            get_current_user_id()
        );


    if ( is_wp_error( $result ) ) {

        wp_die(
            esc_html(
                $result->get_error_message()
            ),
            __(
                'The suggestion could not be submitted.',
                'family-archive'
            ),
            array(
                'response' => 400,
            )
        );
    }


    /*
     * Tillbaka till samma fotografi.
     */
    wp_safe_redirect(
        add_query_arg(
            'jfa_identification_sent',
            '1',
            get_permalink(
                $photo_id
            )
        )
    );

    exit;
}

add_action(
    'admin_post_jfa_photo_identification',
    'jfa_handle_photo_identification'
);


/**
 * =========================================================
 * FRONTENDFORMULÄR
 * =========================================================
 */

function jfa_render_photo_identification_form(
    $photo_id
) {

    $photo_id = absint(
        $photo_id
    );


    if (
        ! $photo_id
        || ! jfa_user_can_view_private_archive()
        || jfa_current_user_can_access_admin()
        || get_post_type(
            $photo_id
        ) !== 'jfa_photo'
    ) {
        return;
    }


    if (
        function_exists(
            'jfa_get_review_status'
        )
        && jfa_get_review_status(
            $photo_id
        ) !== 'published'
    ) {
        return;
    }


    $sent =
        isset(
            $_GET['jfa_identification_sent']
        )
        && $_GET[
            'jfa_identification_sent'
        ] === '1';

    ?>

    <section
        class="jfa-card jfa-identification-form"
    >

        <h2>
            <?php
            esc_html_e(
                'Help identify people',
                'family-archive'
            );
            ?>
        </h2>


        <?php if ( $sent ) : ?>

            <p>
                <strong>
                    <?php
                    esc_html_e(
                        'Thank you! Your identification suggestion has been submitted.',
                        'family-archive'
                    );
                    ?>
                </strong>
            </p>

            <p>
                <?php
                esc_html_e(
                    'The suggestion will be reviewed before any information is changed in the archive.',
                    'family-archive'
                );
                ?>
            </p>

        <?php else : ?>

            <p>
                <?php
                esc_html_e(
                    'Do you recognize someone in the photo? Submit a suggestion. The information will be reviewed before it is added to the archive.',
                    'family-archive'
                );
                ?>
            </p>


            <form
                class="jfa-form"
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
                    value="jfa_photo_identification"
                >

                <input
                    type="hidden"
                    name="jfa_identification_photo_id"
                    value="<?php
                        echo esc_attr(
                            $photo_id
                        );
                    ?>"
                >


                <?php

                wp_nonce_field(
                    'jfa_photo_identification_'
                    . $photo_id,
                    'jfa_identification_nonce'
                );

                ?>


                <p>

                    <label
                        for="jfa_identification_name_<?php
                            echo esc_attr(
                                $photo_id
                            );
                        ?>"
                    >

                        <strong>
                            <?php
                            esc_html_e(
                                'Who do you think this person is?',
                                'family-archive'
                            );
                            ?>
                        </strong>

                    </label>

                    <br>

                    <input
                        type="text"
                        id="jfa_identification_name_<?php
                            echo esc_attr(
                                $photo_id
                            );
                        ?>"
                        name="jfa_identification_name"
                        required
                        class="widefat"
                        placeholder="<?php
                            echo esc_attr__(
                                'Example: Anna Anderson',
                                'family-archive'
                            );
                        ?>"
                    >

                </p>


                <p>

                    <label
                        for="jfa_identification_comment_<?php
                            echo esc_attr(
                                $photo_id
                            );
                        ?>"
                    >

                        <strong>
                            <?php
                            esc_html_e(
                                'Comment',
                                'family-archive'
                            );
                            ?>
                        </strong>

                    </label>

                    <br>

                    <textarea
                        id="jfa_identification_comment_<?php
                            echo esc_attr(
                                $photo_id
                            );
                        ?>"
                        name="jfa_identification_comment"
                        rows="4"
                        class="widefat"
                        placeholder="<?php
                            echo esc_attr__(
                                'Example: I think this is Elsa on the far left. I recognize her from another photo.',
                                'family-archive'
                            );
                        ?>"
                    ></textarea>

                </p>


                <p>

                    <button
                        type="submit"
                        class="button"
                    >
                        <?php
                        esc_html_e(
                            'Submit identification suggestion',
                            'family-archive'
                        );
                        ?>
                    </button>

                </p>

            </form>

        <?php endif; ?>

    </section>

    <?php
}
