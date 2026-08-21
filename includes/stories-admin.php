<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * MENY
 * =========================================================
 */

function jfa_stories_admin_menu() {

    add_submenu_page(
        null,
        __(
            'Story submissions',
            'family-archive'
        ),
        __(
            'Story submissions',
            'family-archive'
        ),
        'jfa_moderate',
        'jfa-stories',
        'jfa_stories_admin_page'
    );
}

add_action(
    'admin_menu',
    'jfa_stories_admin_menu',
    20
);


/**
 * =========================================================
 * HÄMTA BERÄTTELSER
 * =========================================================
 */

function jfa_get_stories(
    $status = ''
) {

    $args = array(
        'post_type'      => 'jfa_story',
        'post_status'    => 'any',
        'posts_per_page' => -1,
        'meta_key'       => '_jfa_story_created_at',
        'orderby'        => 'meta_value',
        'order'          => 'DESC',
    );


    if ( $status !== '' ) {

        $args['meta_query'] = array(
            array(
                'key'   => '_jfa_story_status',
                'value' => sanitize_key(
                    $status
                ),
            ),
        );
    }


    return get_posts(
        $args
    );
}


/**
 * Antal väntande berättelseförslag.
 */
function jfa_pending_story_count() {

    return count(
        jfa_get_stories(
            'pending'
        )
    );
}


/**
 * Statusetikett.
 */
function jfa_story_status_label(
    $status
) {

    switch ( $status ) {

        case 'approved':
            return __(
                'Approved',
                'family-archive'
            );

        case 'rejected':
            return __(
                'Rejected',
                'family-archive'
            );

        case 'pending':
        default:
            return __(
                'Pending',
                'family-archive'
            );
    }
}


/**
 * =========================================================
 * BESLUT
 * =========================================================
 */

function jfa_handle_story_admin_action() {

    if (
        ! current_user_can(
            'jfa_moderate'
        )
    ) {

        wp_die(
            esc_html__(
                'You do not have permission to perform this action.',
                'family-archive'
            )
        );
    }


    $story_id =
        isset(
            $_POST['jfa_story_id']
        )
            ? absint(
                $_POST['jfa_story_id']
            )
            : 0;


    $decision =
        isset(
            $_POST['jfa_story_decision']
        )
            ? sanitize_key(
                wp_unslash(
                    $_POST['jfa_story_decision']
                )
            )
            : '';


    if (
        ! $story_id
        || get_post_type(
            $story_id
        ) !== 'jfa_story'
    ) {

        wp_die(
            esc_html__(
                'Invalid story submission.',
                'family-archive'
            )
        );
    }


    check_admin_referer(
        'jfa_story_admin_'
        . $story_id,
        'jfa_story_admin_nonce'
    );


    /*
     * Radering är tillåten oavsett tidigare status.
     */
    if (
        $decision === 'delete'
    ) {

        $deleted =
            wp_delete_post(
                $story_id,
                true
            );


        if ( ! $deleted ) {

            wp_die(
                esc_html__(
                    'The story could not be deleted.',
                    'family-archive'
                )
            );
        }


        wp_safe_redirect(
            add_query_arg(
                array(
                    'page'       => 'jfa-stories',
                    'jfa_result' => 'deleted',
                ),
                admin_url(
                    'admin.php'
                )
            )
        );

        exit;
    }


    /*
     * Godkänn/Avvisa får bara användas
     * på väntande berättelser.
     */
    $current_status =
        get_post_meta(
            $story_id,
            '_jfa_story_status',
            true
        );


    if (
        $current_status !== 'pending'
    ) {

        wp_safe_redirect(
            add_query_arg(
                array(
                    'page'       => 'jfa-stories',
                    'jfa_result' => 'already',
                ),
                admin_url(
                    'admin.php'
                )
            )
        );

        exit;
    }


    if (
        $decision === 'approve'
    ) {

        $status =
            'approved';

        $message =
            'approved';

    } elseif (
        $decision === 'reject'
    ) {

        $status =
            'rejected';

        $message =
            'rejected';

    } else {

        wp_die(
            esc_html__(
                'Invalid decision.',
                'family-archive'
            )
        );
    }


    update_post_meta(
        $story_id,
        '_jfa_story_status',
        $status
    );

    update_post_meta(
        $story_id,
        '_jfa_story_reviewed_by',
        get_current_user_id()
    );

    update_post_meta(
        $story_id,
        '_jfa_story_reviewed_at',
        current_time(
            'mysql'
        )
    );


    wp_safe_redirect(
        add_query_arg(
            array(
                'page'       => 'jfa-stories',
                'jfa_result' => $message,
            ),
            admin_url(
                'admin.php'
            )
        )
    );

    exit;
}

add_action(
    'admin_post_jfa_story_admin_action',
    'jfa_handle_story_admin_action'
);


/**
 * =========================================================
 * ADMINSIDA
 * =========================================================
 */

function jfa_stories_admin_page() {

    if (
        ! current_user_can(
            'jfa_moderate'
        )
    ) {
        return;
    }


    $result =
        isset(
            $_GET['jfa_result']
        )
            ? sanitize_key(
                wp_unslash(
                    $_GET['jfa_result']
                )
            )
            : '';


    $stories =
        jfa_get_stories();

    ?>

    <div class="wrap">

        <h1>
            <?php
            esc_html_e(
                'Story submissions',
                'family-archive'
            );
            ?>
        </h1>


        <?php if (
            $result === 'approved'
        ) : ?>

            <div
                class="notice notice-success is-dismissible"
            >
                <p>
                    <?php
                    esc_html_e(
                        'The story has been approved.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>

        <?php elseif (
            $result === 'rejected'
        ) : ?>

            <div
                class="notice notice-success is-dismissible"
            >
                <p>
                    <?php
                    esc_html_e(
                        'The story has been rejected. The submission has been retained for history.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>

        <?php elseif (
            $result === 'deleted'
        ) : ?>

            <div
                class="notice notice-success is-dismissible"
            >
                <p>
                    <?php
                    esc_html_e(
                        'The story has been deleted.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>

        <?php elseif (
            $result === 'already'
        ) : ?>

            <div
                class="notice notice-warning is-dismissible"
            >
                <p>
                    <?php
                    esc_html_e(
                        'The story had already been reviewed.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>

        <?php endif; ?>


        <p>
            <?php
            esc_html_e(
                'Memories and stories submitted by family members are shown here.',
                'family-archive'
            );
            ?>
        </p>

        <p>
            <?php
            esc_html_e(
                'Only approved stories are shown on the person page.',
                'family-archive'
            );
            ?>
        </p>


        <?php if (
            ! $stories
        ) : ?>

            <div
                class="notice notice-info inline"
            >
                <p>
                    <?php
                    esc_html_e(
                        'There are no story submissions.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>

        <?php else : ?>


            <?php foreach (
                $stories
                as $story
            ) : ?>


                <?php

                $person_id =
                    absint(
                        get_post_meta(
                            $story->ID,
                            '_jfa_story_person_id',
                            true
                        )
                    );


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


                $created_at =
                    get_post_meta(
                        $story->ID,
                        '_jfa_story_created_at',
                        true
                    );


                $status =
                    get_post_meta(
                        $story->ID,
                        '_jfa_story_status',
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


                $person =
                    $person_id
                        ? get_post(
                            $person_id
                        )
                        : null;

                ?>


                <div
                    class="postbox"
                    style="
                        padding:16px;
                        margin-top:16px;
                    "
                >

                    <h2
                        style="
                            margin-top:0;
                        "
                    >
                        <?php
                        echo esc_html(
                            $story->post_title
                        );
                        ?>
                    </h2>


                    <table class="widefat striped">

                        <tbody>

                            <tr>

                                <th style="width:180px;">
                                    <?php
                                    esc_html_e(
                                        'Person',
                                        'family-archive'
                                    );
                                    ?>
                                </th>

                                <td>

                                    <?php if (
                                        $person
                                        && $person->post_type
                                            === 'jfa_person'
                                    ) : ?>

                                        <a
                                            href="<?php
                                                echo esc_url(
                                                    get_permalink(
                                                        $person_id
                                                    )
                                                );
                                            ?>"
                                            target="_blank"
                                            rel="noopener"
                                        >
                                            <?php
                                            echo esc_html(
                                                get_the_title(
                                                    $person_id
                                                )
                                            );
                                            ?>
                                        </a>

                                    <?php else : ?>

                                        <em>
                                            <?php
                                            esc_html_e(
                                                'The person no longer exists.',
                                                'family-archive'
                                            );
                                            ?>
                                        </em>

                                    <?php endif; ?>

                                </td>

                            </tr>


                            <tr>

                                <th>
                                    <?php
                                    esc_html_e(
                                        'Type',
                                        'family-archive'
                                    );
                                    ?>
                                </th>

                                <td>
                                    <?php
                                    echo esc_html(
                                        jfa_story_type_label(
                                            $type
                                        )
                                    );
                                    ?>
                                </td>

                            </tr>


                            <tr>

                                <th>
                                    <?php
                                    esc_html_e(
                                        'Source',
                                        'family-archive'
                                    );
                                    ?>
                                </th>

                                <td>

                                    <?php if (
                                        trim(
                                            (string) $original_source
                                        ) !== ''
                                    ) : ?>

                                        <?php
                                        echo esc_html(
                                            $original_source
                                        );
                                        ?>

                                    <?php else : ?>

                                        —

                                    <?php endif; ?>

                                </td>

                            </tr>


                            <tr>

                                <th>
                                    <?php
                                    esc_html_e(
                                        'Submitted by',
                                        'family-archive'
                                    );
                                    ?>
                                </th>

                                <td>
                                    <?php
                                    echo esc_html(
                                        $user_name
                                            ?: __(
                                                'Unknown user',
                                                'family-archive'
                                            )
                                    );
                                    ?>
                                </td>

                            </tr>


                            <tr>

                                <th>
                                    <?php
                                    esc_html_e(
                                        'Time',
                                        'family-archive'
                                    );
                                    ?>
                                </th>

                                <td>
                                    <?php
                                    echo esc_html(
                                        $created_at
                                    );
                                    ?>
                                </td>

                            </tr>


                            <tr>

                                <th>
                                    <?php
                                    esc_html_e(
                                        'Status',
                                        'family-archive'
                                    );
                                    ?>
                                </th>

                                <td>
                                    <strong>
                                        <?php
                                        echo esc_html(
                                            jfa_story_status_label(
                                                $status
                                            )
                                        );
                                        ?>
                                    </strong>
                                </td>

                            </tr>

                        </tbody>

                    </table>


                    <h3>
                        <?php
                        esc_html_e(
                            'Story',
                            'family-archive'
                        );
                        ?>
                    </h3>


                    <div
                        style="
                            max-width:900px;
                            padding:14px;
                            background:#fff;
                            border:1px solid #dcdcde;
                        "
                    >

                        <?php
                        echo wp_kses_post(
                            wpautop(
                                $story->post_content
                            )
                        );
                        ?>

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
                        style="
                            margin-top:16px;
                        "
                    >

                        <input
                            type="hidden"
                            name="action"
                            value="jfa_story_admin_action"
                        >

                        <input
                            type="hidden"
                            name="jfa_story_id"
                            value="<?php
                                echo esc_attr(
                                    $story->ID
                                );
                            ?>"
                        >


                        <?php

                        wp_nonce_field(
                            'jfa_story_admin_'
                            . $story->ID,
                            'jfa_story_admin_nonce'
                        );

                        ?>


                        <?php if (
                            $status === 'pending'
                        ) : ?>

                            <button
                                type="submit"
                                name="jfa_story_decision"
                                value="approve"
                                class="button button-primary"
                            >
                                <?php
                                esc_html_e(
                                    'Approve',
                                    'family-archive'
                                );
                                ?>
                            </button>


                            <button
                                type="submit"
                                name="jfa_story_decision"
                                value="reject"
                                class="button"
                                onclick="return confirm(
                                    '<?php
                                    echo esc_js(
                                        __(
                                            'Do you want to reject this story?',
                                            'family-archive'
                                        )
                                    );
                                    ?>'
                                );"
                            >
                                <?php
                                esc_html_e(
                                    'Reject',
                                    'family-archive'
                                );
                                ?>
                            </button>

                        <?php endif; ?>


                        <button
                            type="submit"
                            name="jfa_story_decision"
                            value="delete"
                            class="button"
                            style="
                                color:#b32d2e;
                                border-color:#b32d2e;
                            "
                            onclick="return confirm(
                                '<?php
                                echo esc_js(
                                    __(
                                        'Are you sure you want to delete this story? This cannot be undone.',
                                        'family-archive'
                                    )
                                );
                                ?>'
                            );"
                        >
                            <?php
                            esc_html_e(
                                'Delete',
                                'family-archive'
                            );
                            ?>
                        </button>

                    </form>


                </div>


            <?php endforeach; ?>


        <?php endif; ?>

    </div>

    <?php
}
