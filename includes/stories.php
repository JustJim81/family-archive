<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * BERÄTTELSER OCH MINNEN
 * =========================================================
 *
 * Bidrag från familjemedlemmar lagras som egna objekt.
 *
 * De ändrar aldrig external provider eller personprofilens egen text.
 * Ett bidrag måste godkännas innan det visas publikt.
 */


/**
 * Registrera intern posttyp.
 */
function jfa_register_story_post_type() {

    register_post_type(
        'jfa_story',
        array(
            'labels' => array(
                'name'          => __(
                    'Memories and stories',
                    'family-archive'
                ),
                'singular_name' => __(
                    'Memory or story',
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

            /*
             * Själva berättelsen sparas i post_content.
             * Rubriken sparas i post_title.
             */
            'supports' => array(
                'title',
                'editor',
            ),
        )
    );
}

add_action(
    'init',
    'jfa_register_story_post_type'
);


/**
 * Tillåtna berättelsetyper.
 */
function jfa_story_types() {

    return array(
        'own_memory' =>
            __(
                'Own memory',
                'family-archive'
            ),

        'told_to_me' =>
            __(
                'Told to me',
                'family-archive'
            ),

        'family_story' =>
            __(
                'Family story',
                'family-archive'
            ),
    );
}


/**
 * Läsbart namn för berättelsetyp.
 */
function jfa_story_type_label( $type ) {

    $types =
        jfa_story_types();

    return isset( $types[ $type ] )
        ? $types[ $type ]
        : __(
            'Story',
            'family-archive'
        );
}


/**
 * =========================================================
 * SKAPA BIDRAG
 * =========================================================
 */

function jfa_create_story(
    $person_id,
    $title,
    $content,
    $type,
    $original_source = '',
    $user_id = 0
) {

    $person_id =
        absint( $person_id );

    $user_id =
        $user_id
            ? absint( $user_id )
            : get_current_user_id();


    /*
     * Personen måste vara en riktig och publicerad
     * JFA-person.
     */
    if (
        ! $person_id
        || get_post_type( $person_id )
            !== 'jfa_person'
        || ! function_exists(
            'jfa_is_person_profile_published'
        )
        || ! jfa_is_person_profile_published(
            $person_id
        )
    ) {

        return new WP_Error(
            'jfa_invalid_story_person',
            __(
                'The person could not be found.',
                'family-archive'
            )
        );
    }


    if ( ! $user_id ) {

        return new WP_Error(
            'jfa_story_not_logged_in',
            __(
                'You must be logged in.',
                'family-archive'
            )
        );
    }


    /*
     * Samma kontroll som för andra
     * familjebidrag.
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
            'jfa_story_account_disabled',
            __(
                'The account is disabled.',
                'family-archive'
            )
        );
    }


    $title =
        sanitize_text_field(
            $title
        );

    $content =
        wp_kses_post(
            $content
        );

    $type =
        sanitize_key(
            $type
        );

    $original_source =
        sanitize_text_field(
            $original_source
        );


    if ( $title === '' ) {

        return new WP_Error(
            'jfa_story_missing_title',
            __(
                'Enter a title.',
                'family-archive'
            )
        );
    }


    if (
        trim(
            wp_strip_all_tags(
                $content
            )
        ) === ''
    ) {

        return new WP_Error(
            'jfa_story_missing_content',
            __(
                'Write the story or memory.',
                'family-archive'
            )
        );
    }


    $types =
        jfa_story_types();

    if (
        ! isset(
            $types[ $type ]
        )
    ) {

        return new WP_Error(
            'jfa_story_invalid_type',
            __(
                'Choose the type of story.',
                'family-archive'
            )
        );
    }


    /*
     * Om uppgiften är "Berättat för mig"
     * vill vi veta vem den ursprungligen kommer från.
     */
    if (
        $type === 'told_to_me'
        && $original_source === ''
    ) {

        return new WP_Error(
            'jfa_story_missing_source',
            __(
                'Enter who told you this.',
                'family-archive'
            )
        );
    }


    $user =
        get_userdata(
            $user_id
        );


    $story_id =
        wp_insert_post(
            array(
                'post_type'    => 'jfa_story',
                'post_status'  => 'publish',
                'post_title'   => $title,
                'post_content' => $content,
            ),
            true
        );


    if (
        is_wp_error( $story_id )
        || ! $story_id
    ) {

        return new WP_Error(
            'jfa_story_save_error',
            __(
                'The story could not be saved.',
                'family-archive'
            )
        );
    }


    update_post_meta(
        $story_id,
        '_jfa_story_person_id',
        $person_id
    );

    update_post_meta(
        $story_id,
        '_jfa_story_type',
        $type
    );

    update_post_meta(
        $story_id,
        '_jfa_story_original_source',
        $original_source
    );

    update_post_meta(
        $story_id,
        '_jfa_story_user_id',
        $user_id
    );

    /*
     * Vi sparar även namnet vid inskickning.
     * Då finns proveniensen kvar även om
     * användarkontot senare tas bort.
     */
    update_post_meta(
        $story_id,
        '_jfa_story_user_name',
        $user
            ? $user->display_name
            : ''
    );

    update_post_meta(
        $story_id,
        '_jfa_story_created_at',
        current_time( 'mysql' )
    );

    update_post_meta(
        $story_id,
        '_jfa_story_status',
        'pending'
    );


    return $story_id;
}


/**
 * =========================================================
 * HANTERA INSKICKAT FORMULÄR
 * =========================================================
 */

function jfa_handle_story_submission() {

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


    $person_id =
        isset(
            $_POST['jfa_story_person_id']
        )
            ? absint(
                $_POST['jfa_story_person_id']
            )
            : 0;


    if (
        ! $person_id
        || ! isset(
            $_POST['jfa_story_nonce']
        )
        || ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST['jfa_story_nonce']
                )
            ),
            'jfa_story_submission_'
            . $person_id
        )
    ) {

        wp_die(
            __(
                'The contribution could not be verified.',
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


    $title =
        isset( $_POST['jfa_story_title'] )
            ? sanitize_text_field(
                wp_unslash(
                    $_POST['jfa_story_title']
                )
            )
            : '';


    $content =
        isset( $_POST['jfa_story_content'] )
            ? wp_kses_post(
                wp_unslash(
                    $_POST['jfa_story_content']
                )
            )
            : '';


    $type =
        isset( $_POST['jfa_story_type'] )
            ? sanitize_key(
                wp_unslash(
                    $_POST['jfa_story_type']
                )
            )
            : '';


    $original_source =
        isset(
            $_POST['jfa_story_original_source']
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_POST[
                        'jfa_story_original_source'
                    ]
                )
            )
            : '';


    $result =
        jfa_create_story(
            $person_id,
            $title,
            $content,
            $type,
            $original_source,
            get_current_user_id()
        );


    if ( is_wp_error( $result ) ) {

        wp_die(
            esc_html(
                $result->get_error_message()
            ),
            __(
                'The contribution could not be submitted.',
                'family-archive'
            ),
            array(
                'response' => 400,
            )
        );
    }


    wp_safe_redirect(
        add_query_arg(
            'jfa_story_sent',
            '1',
            get_permalink(
                $person_id
            )
        )
    );

    exit;
}

add_action(
    'admin_post_jfa_story_submission',
    'jfa_handle_story_submission'
);


/**
 * =========================================================
 * FORMULÄR PÅ PERSONSIDAN
 * =========================================================
 */

function jfa_render_story_submission_form(
    $person_id
) {

    $person_id =
        absint( $person_id );


    /*
     * Precis som identifieringsförslagen:
     * familjemedlemmar bidrar, admin hanterar.
     */
    if (
        ! $person_id
        || ! jfa_user_can_view_private_archive()
        || jfa_current_user_can_access_admin()
        || get_post_type(
            $person_id
        ) !== 'jfa_person'
        || ! function_exists(
            'jfa_is_person_profile_published'
        )
        || ! jfa_is_person_profile_published(
            $person_id
        )
    ) {
        return;
    }


    $sent =
        isset(
            $_GET['jfa_story_sent']
        )
        && $_GET['jfa_story_sent'] === '1';


    ?>

    <section class="jfa-card jfa-story-form">

        <h2>
            <?php
            esc_html_e(
                'Share a memory',
                'family-archive'
            );
            ?>
        </h2>


        <?php if ( $sent ) : ?>

            <p>
                <strong>
                    <?php
                    esc_html_e(
                        'Thank you! Your contribution has been submitted.',
                        'family-archive'
                    );
                    ?>
                </strong>
            </p>

            <p>
                <?php
                esc_html_e(
                    'The story will be reviewed before it is published in the family archive.',
                    'family-archive'
                );
                ?>
            </p>

        <?php else : ?>

            <p>
                <?php
                esc_html_e(
                    'Do you have a memory or story about this person? Feel free to share it.',
                    'family-archive'
                );
                ?>
            </p>

            <p>
                <?php
                esc_html_e(
                    'The contribution will be reviewed before it is published.',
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
                    value="jfa_story_submission"
                >

                <input
                    type="hidden"
                    name="jfa_story_person_id"
                    value="<?php
                        echo esc_attr(
                            $person_id
                        );
                    ?>"
                >


                <?php

                wp_nonce_field(
                    'jfa_story_submission_'
                    . $person_id,
                    'jfa_story_nonce'
                );

                ?>


                <p>

                    <label for="jfa_story_title">
                        <strong>
                            <?php esc_html_e( 'Title', 'family-archive' ); ?>
                        </strong>
                    </label>

                    <br>

                    <input
                        type="text"
                        id="jfa_story_title"
                        name="jfa_story_title"
                        required
                        class="widefat"
                        placeholder="<?php
                            echo esc_attr__(
                                'Example: Summers with Grandma',
                                'family-archive'
                            );
                        ?>"
                    >

                </p>


                <p>

                    <label for="jfa_story_type">
                        <strong>
                            <?php
                            esc_html_e(
                                'What kind of story is this?',
                                'family-archive'
                            );
                            ?>
                        </strong>
                    </label>

                    <br>

                    <select
                        id="jfa_story_type"
                        name="jfa_story_type"
                        required
                    >

                        <option value="">
                            <?php
                            esc_html_e(
                                '— Select —',
                                'family-archive'
                            );
                            ?>
                        </option>

                        <?php foreach (
                            jfa_story_types()
                            as $value => $label
                        ) : ?>

                            <option
                                value="<?php
                                    echo esc_attr(
                                        $value
                                    );
                                ?>"
                            >
                                <?php
                                echo esc_html(
                                    $label
                                );
                                ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </p>


                <p>

                    <label for="jfa_story_original_source">
                        <strong>
                            <?php
                            esc_html_e(
                                'Who did this information come from?',
                                'family-archive'
                            );
                            ?>
                        </strong>
                    </label>

                    <br>

                    <input
                        type="text"
                        id="jfa_story_original_source"
                        name="jfa_story_original_source"
                        class="widefat"
                        placeholder="<?php
                            echo esc_attr__(
                                'Example: My mother, Eva Anderson',
                                'family-archive'
                            );
                        ?>"
                    >

                    <small>
                        <?php
                        esc_html_e(
                            'Mainly needed if someone else told you this.',
                            'family-archive'
                        );
                        ?>
                    </small>

                </p>


                <p>

                    <label for="jfa_story_content">
                        <strong>
                            <?php esc_html_e( 'Story', 'family-archive' ); ?>
                        </strong>
                    </label>

                    <br>

                    <textarea
                        id="jfa_story_content"
                        name="jfa_story_content"
                        rows="8"
                        required
                        class="widefat"
                        placeholder="<?php
                            echo esc_attr__(
                                'Write your memory or story here...',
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
                            'Submit story',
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


/**
 * =========================================================
 * VISA GODKÄNDA BERÄTTELSER PÅ PERSONSIDAN
 * =========================================================
 */


/**
 * Hämta endast godkända berättelser för en viss person.
 */
function jfa_get_approved_stories_for_person(
    $person_id
) {

    $person_id =
        absint(
            $person_id
        );


    if ( ! $person_id ) {
        return array();
    }


    return get_posts(
        array(
            'post_type'      => 'jfa_story',
            'post_status'    => 'publish',
            'posts_per_page' => -1,

            'meta_query' => array(
                'relation' => 'AND',

                array(
                    'key'     => '_jfa_story_person_id',
                    'value'   => $person_id,
                    'compare' => '=',
                    'type'    => 'NUMERIC',
                ),

                array(
                    'key'     => '_jfa_story_status',
                    'value'   => 'approved',
                    'compare' => '=',
                ),
            ),

            'meta_key' => '_jfa_story_created_at',
            'orderby'  => 'meta_value',
            'order'    => 'ASC',
        )
    );
}


/**
 * Rendera godkända berättelser för personen.
 */
function jfa_render_approved_stories(
    $person_id
) {

    $stories =
        jfa_get_approved_stories_for_person(
            $person_id
        );


    if ( ! $stories ) {
        return;
    }

    ?>

    <section class="jfa-card jfa-stories">

        <h2>
            <?php
            esc_html_e(
                'Memories and stories',
                'family-archive'
            );
            ?>
        </h2>


        <?php foreach (
            $stories
            as $story
        ) : ?>


            <?php

            $type =
                get_post_meta(
                    $story->ID,
                    '_jfa_story_type',
                    true
                );


            $original_source =
                get_post_meta(
                    $story->ID,
                    '_jfa_story_original_source',
                    true
                );


            $user_id =
                absint(
                    get_post_meta(
                        $story->ID,
                        '_jfa_story_user_id',
                        true
                    )
                );


            $stored_user_name =
                get_post_meta(
                    $story->ID,
                    '_jfa_story_user_name',
                    true
                );


            $user =
                $user_id
                    ? get_userdata(
                        $user_id
                    )
                    : false;


            $user_name =
                $user
                    ? $user->display_name
                    : $stored_user_name;


            $type_label =
                jfa_story_type_label(
                    $type
                );

            ?>


            <article class="jfa-story">

                <h3>
                    <?php
                    echo esc_html(
                        $story->post_title
                    );
                    ?>
                </h3>


                <p class="jfa-story-meta">

                    <em>

                        <?php
                        echo esc_html(
                            $type_label
                        );
                        ?>


                        <?php if (
                            $user_name
                        ) : ?>

                            <?php
                            echo esc_html(
                                sprintf(
                                    /* translators: %s: story submitter display name. */
                                    __(
                                        '· submitted by %s',
                                        'family-archive'
                                    ),
                                    $user_name
                                )
                            );
                            ?>

                        <?php endif; ?>


                        <?php if (
                            trim(
                                (string) $original_source
                            ) !== ''
                        ) : ?>

                            <?php
                            echo esc_html(
                                sprintf(
                                    /* translators: %s: original source of the story. */
                                    __(
                                        '· information from %s',
                                        'family-archive'
                                    ),
                                    $original_source
                                )
                            );
                            ?>

                        <?php endif; ?>

                    </em>

                </p>


                <div class="jfa-story-content">

                    <?php
                    echo apply_filters(
                        'the_content',
                        $story->post_content
                    );
                    ?>

                </div>

            </article>


        <?php endforeach; ?>

    </section>

    <?php
}
