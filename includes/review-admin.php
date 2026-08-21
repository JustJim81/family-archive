<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * Lägg till granskningssidan under Familjearkiv.
 */
function jfa_review_admin_menu() {

    add_submenu_page(
        null,
        __(
            'Review requests',
            'family-archive'
        ),
        __(
            'Review requests',
            'family-archive'
        ),
        'jfa_moderate',
        'jfa-review',
        'jfa_review_admin_page'
    );
}

add_action(
    'admin_menu',
    'jfa_review_admin_menu',
    20
);


/**
 * Hämta alla objekt som väntar på granskning.
 */
function jfa_get_pending_review_posts() {

    return get_posts(
        array(
            'post_type' => jfa_reviewable_post_types(),

            'post_status' => array(
                'publish',
                'private',
                'draft',
            ),

            'posts_per_page' => -1,

            'meta_query' => array(
                array(
                    'key'   => '_jfa_review_status',
                    'value' => 'review',
                ),
            ),

            'meta_key' => '_jfa_review_requested_at',

            'orderby' => 'meta_value',

            'order' => 'DESC',
        )
    );
}


/**
 * Antal väntande granskningsärenden.
 */
function jfa_pending_review_count() {

    return count(
        jfa_get_pending_review_posts()
    );
}


/**
 * Hantera administratörens beslut.
 */
function jfa_handle_review_admin_action() {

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

    $post_id = isset(
        $_POST['jfa_review_post_id']
    )
        ? absint(
            $_POST['jfa_review_post_id']
        )
        : 0;

    $decision = isset(
        $_POST['jfa_review_decision']
    )
        ? sanitize_key(
            wp_unslash(
                $_POST['jfa_review_decision']
            )
        )
        : '';

    if (
        ! $post_id
        || ! isset(
            $_POST['jfa_review_admin_nonce']
        )
        || ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST['jfa_review_admin_nonce']
                )
            ),
            'jfa_review_admin_' . $post_id
        )
    ) {
        wp_die(
            esc_html__(
                'The request could not be verified.',
                'family-archive'
            )
        );
    }

    if (
        ! in_array(
            get_post_type(
                $post_id
            ),
            jfa_reviewable_post_types(),
            true
        )
    ) {
        wp_die(
            esc_html__(
                'Invalid material.',
                'family-archive'
            )
        );
    }


    if (
        $decision === 'publish'
    ) {

        $result =
            jfa_publish_reviewable_post(
                $post_id
            );

        $message =
            'published';

    } elseif (
        $decision === 'hide'
    ) {

        $result =
            jfa_hide_reviewable_post(
                $post_id
            );

        $message =
            'hidden';

    } else {

        wp_die(
            esc_html__(
                'Invalid decision.',
                'family-archive'
            )
        );
    }


    if (
        is_wp_error(
            $result
        )
    ) {
        wp_die(
            esc_html(
                $result->get_error_message()
            )
        );
    }


    wp_safe_redirect(
        add_query_arg(
            array(
                'page'       => 'jfa-review',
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
    'admin_post_jfa_review_admin_action',
    'jfa_handle_review_admin_action'
);


/**
 * Adminsidan.
 */
function jfa_review_admin_page() {

    if (
        ! current_user_can(
            'jfa_moderate'
        )
    ) {
        return;
    }


    $result = isset(
        $_GET['jfa_result']
    )
        ? sanitize_key(
            wp_unslash(
                $_GET['jfa_result']
            )
        )
        : '';


    $items =
        jfa_get_pending_review_posts();

    ?>

    <div class="wrap">

        <h1>
            <?php
            esc_html_e(
                'Review requests',
                'family-archive'
            );
            ?>
        </h1>


        <?php if (
            $result === 'published'
        ) : ?>

            <div
                class="notice notice-success is-dismissible"
            >
                <p>
                    <?php
                    esc_html_e(
                        'The material has been republished.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>

        <?php elseif (
            $result === 'hidden'
        ) : ?>

            <div
                class="notice notice-success is-dismissible"
            >
                <p>
                    <?php
                    esc_html_e(
                        'The material remains hidden. Nothing has been deleted.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>

        <?php endif; ?>


        <p>
            <?php
            esc_html_e(
                'Photos and archive material submitted for review are shown here.',
                'family-archive'
            );
            ?>
        </p>


        <?php if ( ! $items ) : ?>

            <div
                class="notice notice-info inline"
            >
                <p>
                    <?php
                    esc_html_e(
                        'There are no pending review requests.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>

        <?php else : ?>

            <table
                class="widefat striped"
            >

                <thead>

                    <tr>
                        <th><?php esc_html_e( 'Material', 'family-archive' ); ?></th>
                        <th><?php esc_html_e( 'Type', 'family-archive' ); ?></th>
                        <th><?php esc_html_e( 'Requested by', 'family-archive' ); ?></th>
                        <th><?php esc_html_e( 'Time', 'family-archive' ); ?></th>
                        <th><?php esc_html_e( 'Reason', 'family-archive' ); ?></th>
                        <th><?php esc_html_e( 'Actions', 'family-archive' ); ?></th>
                    </tr>

                </thead>


                <tbody>

                    <?php foreach (
                        $items
                        as $item
                    ) : ?>

                        <?php

                        $requested_by =
                            absint(
                                get_post_meta(
                                    $item->ID,
                                    '_jfa_review_requested_by',
                                    true
                                )
                            );

                        $requested_at =
                            get_post_meta(
                                $item->ID,
                                '_jfa_review_requested_at',
                                true
                            );

                        $reason =
                            get_post_meta(
                                $item->ID,
                                '_jfa_review_reason',
                                true
                            );


                        $user =
                            $requested_by
                                ? get_userdata(
                                    $requested_by
                                )
                                : false;


                        if ( $user ) {

                            $requester =
                                $user->display_name
                                . ' ('
                                . $user->user_login
                                . ')';

                        } else {

                            $requester =
                                __(
                                    'Unknown user',
                                    'family-archive'
                                );
                        }


                        if (
                            get_post_type(
                                $item->ID
                            ) === 'jfa_photo'
                        ) {

                            $type_label =
                                __(
                                    'Photo',
                                    'family-archive'
                                );

                        } else {

                            $type_label =
                                __(
                                    'Archive material',
                                    'family-archive'
                                );
                        }

                        ?>

                        <tr>

                            <td>

                                <strong>
                                    <?php
                                    echo esc_html(
                                        get_the_title(
                                            $item->ID
                                        )
                                    );
                                    ?>
                                </strong>

                            </td>


                            <td>
                                <?php
                                echo esc_html(
                                    $type_label
                                );
                                ?>
                            </td>


                            <td>
                                <?php
                                echo esc_html(
                                    $requester
                                );
                                ?>
                            </td>


                            <td>
                                <?php
                                echo esc_html(
                                    $requested_at
                                );
                                ?>
                            </td>


                            <td>

                                <?php
                                echo nl2br(
                                    esc_html(
                                        $reason
                                    )
                                );
                                ?>

                            </td>


                            <td>

                                <p>

                                    <a
                                        href="<?php
                                            echo esc_url(
                                                get_permalink(
                                                    $item->ID
                                                )
                                            );
                                        ?>"
                                        class="button"
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        <?php
                                        esc_html_e(
                                            'View material',
                                            'family-archive'
                                        );
                                        ?>
                                    </a>

                                </p>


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
                                        value="jfa_review_admin_action"
                                    >

                                    <input
                                        type="hidden"
                                        name="jfa_review_post_id"
                                        value="<?php
                                            echo esc_attr(
                                                $item->ID
                                            );
                                        ?>"
                                    >

                                    <?php
                                    wp_nonce_field(
                                        'jfa_review_admin_' . $item->ID,
                                        'jfa_review_admin_nonce'
                                    );
                                    ?>


                                    <p>

                                        <button
                                            type="submit"
                                            name="jfa_review_decision"
                                            value="publish"
                                            class="button button-primary"
                                        >
                                            <?php
                                            esc_html_e(
                                                'Republish',
                                                'family-archive'
                                            );
                                            ?>
                                        </button>

                                    </p>


                                    <p>

                                        <button
                                            type="submit"
                                            name="jfa_review_decision"
                                            value="hide"
                                            class="button"
                                        >
                                            <?php
                                            esc_html_e(
                                                'Keep hidden',
                                                'family-archive'
                                            );
                                            ?>
                                        </button>

                                    </p>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php endif; ?>

    </div>

    <?php
}


/**
 * Visa antal väntande ärenden i adminmenyn.
 */
function jfa_review_admin_menu_badge() {

    global $submenu;

    if (
        ! isset(
            $submenu['jfa-admin']
        )
    ) {
        return;
    }

    $count =
        jfa_pending_review_count();

    if ( $count < 1 ) {
        return;
    }


    foreach (
        $submenu['jfa-admin']
        as &$item
    ) {

        if (
            isset(
                $item[2]
            )
            && $item[2] === 'jfa-review'
        ) {

            $item[0] .=
                ' <span class="awaiting-mod">'
                . absint(
                    $count
                )
                . '</span>';

            break;
        }
    }

    unset(
        $item
    );
}

add_action(
    'admin_menu',
    'jfa_review_admin_menu_badge',
    999
);
